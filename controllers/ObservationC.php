<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/Observation.php';

class ObservationC extends BaseController
{
    public const PAR_PAGE = 10;
    public const PHOTO_MAX_OCTETS = 2097152;
    public const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const DOSSIER_PHOTOS = __DIR__ . '/../uploads/observations/';

    private function construireRequete(array $filtres, array &$params): string
    {
        $sql = ' FROM observations o
                 JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
                 JOIN cultures c ON c.id = pc.culture_id
                 JOIN parcelles p ON p.id = pc.parcelle_id
                 JOIN exploitations ex ON ex.id = p.exploitation_id
                 JOIN users u ON u.id = o.user_id
                 WHERE 1 = 1';
        if (!empty($filtres['idUtilisateur'])) {
            $sql .= ' AND o.user_id = :idUtilisateur';
            $params['idUtilisateur'] = (int) $filtres['idUtilisateur'];
        }
        if (!empty($filtres['statut'])) {
            $sql .= ' AND o.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }
        if (!empty($filtres['culture'])) {
            $sql .= ' AND c.id = :culture';
            $params['culture'] = (int) $filtres['culture'];
        }
        if (!empty($filtres['gouvernorat'])) {
            $sql .= ' AND ex.gouvernorat = :gouvernorat';
            $params['gouvernorat'] = $filtres['gouvernorat'];
        }
        if (!empty($filtres['symptome'])) {
            $sql .= ' AND FIND_IN_SET(:symptome, o.symptomes) > 0';
            $params['symptome'] = $filtres['symptome'];
        }
        if (!empty($filtres['du'])) {
            $sql .= ' AND o.date_observation >= :du';
            $params['du'] = $filtres['du'];
        }
        if (!empty($filtres['au'])) {
            $sql .= ' AND o.date_observation <= :au';
            $params['au'] = $filtres['au'];
        }
        if (!empty($filtres['q'])) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtres['q']) . '%';
            $sql .= ' AND (o.description LIKE :q1 OR p.nom LIKE :q2 OR u.nom LIKE :q3 OR u.prenom LIKE :q4)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        return $sql;
    }

    public function listeObservations(array $filtres = [], $limite = self::PAR_PAGE, $decalage = 0)
    {
        $db = config::getConnexion();
        $params = [];
        $sql = 'SELECT o.*, c.id AS culture_id, c.nom AS culture, p.nom AS parcelle, ex.nom AS exploitation, ex.gouvernorat,
                       u.nom AS agri_nom, u.prenom AS agri_prenom, u.username AS agri_username,
                       (SELECT COUNT(*) FROM conseils cs WHERE cs.observation_id = o.id) AS nb_conseils'
             . $this->construireRequete($filtres, $params)
             . ' ORDER BY o.date_observation DESC, o.id DESC LIMIT ' . (int) $limite . ' OFFSET ' . (int) $decalage;
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function compterObservations(array $filtres = [])
    {
        $db = config::getConnexion();
        $params = [];
        try {
            $req = $db->prepare('SELECT COUNT(*)' . $this->construireRequete($filtres, $params));
            $req->execute($params);
            return (int) $req->fetchColumn();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function compterParStatut($idUtilisateur = null)
    {
        $db = config::getConnexion();
        $res = ['ouverte' => 0, 'conseillee' => 0, 'resolue' => 0];
        try {
            $sql = 'SELECT statut, COUNT(*) AS n FROM observations';
            if ($idUtilisateur !== null) {
                $sql .= ' WHERE user_id = :u';
            }
            $req = $db->prepare($sql . ' GROUP BY statut');
            $req->execute($idUtilisateur !== null ? ['u' => (int) $idUtilisateur] : []);
            foreach ($req->fetchAll() as $l) {
                $res[$l['statut']] = (int) $l['n'];
            }
            return $res;
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function recupererObservation($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'SELECT o.*, c.id AS culture_id, c.nom AS culture, pc.date_semis, pc.stade, pc.statut AS statut_culture,
                        p.nom AS parcelle, ex.nom AS exploitation, ex.gouvernorat,
                        u.nom AS agri_nom, u.prenom AS agri_prenom, u.username AS agri_username,
                        (SELECT COUNT(*) FROM conseils cs WHERE cs.observation_id = o.id) AS nb_conseils
                 FROM observations o
                 JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
                 JOIN cultures c ON c.id = pc.culture_id
                 JOIN parcelles p ON p.id = pc.parcelle_id
                 JOIN exploitations ex ON ex.id = p.exploitation_id
                 JOIN users u ON u.id = o.user_id
                 WHERE o.id = :id'
            );
            $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $req->execute();
            $ligne = $req->fetch();
            return $ligne ?: null;
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function ajouterObservation(Observation $o)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'INSERT INTO observations (date_observation, description, photo, symptomes, statut, parcelle_culture_id, user_id)
                 VALUES (:dateObservation, :description, :photo, :symptomes, :statut, :idParcelleCulture, :idUtilisateur)'
            );
            $req->bindValue(':dateObservation', $o->getDateObservation());
            $req->bindValue(':description', $o->getDescription());
            $req->bindValue(':photo', $o->getPhoto());
            $req->bindValue(':symptomes', $o->getSymptomesTexte());
            $req->bindValue(':statut', $o->getStatut());
            $req->bindValue(':idParcelleCulture', $o->getIdParcelleCulture(), PDO::PARAM_INT);
            $req->bindValue(':idUtilisateur', $o->getIdUtilisateur(), PDO::PARAM_INT);
            $req->execute();
            return (int) $db->lastInsertId();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function modifierObservation(Observation $o, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'UPDATE observations SET date_observation = :dateObservation, description = :description, photo = :photo,
                        symptomes = :symptomes, parcelle_culture_id = :idParcelleCulture
                 WHERE id = :id AND user_id = :idUtilisateur'
            );
            $req->bindValue(':dateObservation', $o->getDateObservation());
            $req->bindValue(':description', $o->getDescription());
            $req->bindValue(':photo', $o->getPhoto());
            $req->bindValue(':symptomes', $o->getSymptomesTexte());
            $req->bindValue(':idParcelleCulture', $o->getIdParcelleCulture(), PDO::PARAM_INT);
            $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $req->bindValue(':idUtilisateur', $o->getIdUtilisateur(), PDO::PARAM_INT);
            $req->execute();
            return $req->rowCount();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function supprimerObservation($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM observations WHERE id = :id');
            $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $req->execute();
            return $req->rowCount();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function recalculerStatut($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                "SELECT o.statut,
                        COUNT(c.id) AS nb,
                        COALESCE(SUM(c.efficacite = 'efficace'), 0) AS nb_efficaces,
                        COALESCE(SUM(c.date_retour IS NULL), 0) AS nb_sans_retour,
                        COALESCE(SUM(c.efficacite = 'inefficace'), 0) AS nb_inefficaces
                 FROM observations o LEFT JOIN conseils c ON c.observation_id = o.id
                 WHERE o.id = :id GROUP BY o.id, o.statut"
            );
            $req->execute(['id' => (int) $id]);
            $s = $req->fetch();
            if (!$s) {
                return [null, null];
            }
            if ((int) $s['nb_efficaces'] > 0) {
                $nouveau = 'resolue';
            } elseif ((int) $s['nb'] === 0) {
                $nouveau = 'ouverte';
            } elseif ((int) $s['nb_sans_retour'] > 0) {
                $nouveau = 'conseillee';
            } elseif ((int) $s['nb_inefficaces'] > 0) {
                $nouveau = 'ouverte';
            } else {
                $nouveau = 'conseillee';
            }
            if ($nouveau !== $s['statut']) {
                $maj = $db->prepare('UPDATE observations SET statut = :statut WHERE id = :id');
                $maj->execute(['statut' => $nouveau, 'id' => (int) $id]);
            }
            return [$s['statut'], $nouveau];
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function culturesEnCours($idUtilisateur = null)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                "SELECT pc.id, pc.date_semis, pc.stade, c.nom AS culture, p.nom AS parcelle, ex.nom AS exploitation,
                        ex.user_id, u.nom AS agri_nom, u.prenom AS agri_prenom, u.username AS agri_username
                 FROM parcelle_cultures pc
                 JOIN cultures c ON c.id = pc.culture_id
                 JOIN parcelles p ON p.id = pc.parcelle_id
                 JOIN exploitations ex ON ex.id = p.exploitation_id
                 JOIN users u ON u.id = ex.user_id
                 WHERE pc.statut = 'en_cours'" . ($idUtilisateur !== null ? ' AND ex.user_id = :u' : '') . "
                 ORDER BY u.nom, ex.nom, p.nom, c.nom"
            );
            $req->execute($idUtilisateur !== null ? ['u' => (int) $idUtilisateur] : []);
            $res = [];
            foreach ($req->fetchAll() as $l) {
                $res[(int) $l['id']] = $l;
            }
            return $res;
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function listeCultures()
    {
        $db = config::getConnexion();
        try {
            return $db->query('SELECT id, nom FROM cultures ORDER BY nom')->fetchAll();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public const MOTS_CLES_SYMPTOMES = [
        'taches_feuilles'   => ['tache'],
        'jaunissement'      => ['jaun'],
        'fletrissement'     => ['fletri', 'enroul'],
        'pourriture'        => ['pourri'],
        'moisissure'        => ['duvet', 'feutrage', 'poudreux', 'moisi'],
        'insectes'          => ['insecte', 'ravageur', 'puceron'],
        'deformation'       => ['enroul', 'deform'],
        'chute_feuilles'    => ['chute'],
        'retard_croissance' => ['croissance'],
        'autre'             => [],
    ];

    public const SYMPTOMES_URGENTS = ['pourriture', 'insectes', 'fletrissement', 'moisissure'];

    private function normaliser($texte)
    {
        $texte = mb_strtolower((string) $texte, 'UTF-8');
        return strtr($texte, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i',
                              'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe']);
    }

    public const MOTS_IGNORES = ['avec', 'dans', 'pour', 'plus', 'sont', 'cette', 'depuis', 'quelques', 'certaines', 'certains',
        'feuille', 'feuilles', 'plant', 'plants', 'plante', 'plantes', 'parcelle', 'apres', 'avant', 'tres', 'beaucoup',
        'comme', 'encore', 'toute', 'toutes', 'tous', 'leur', 'leurs', 'aussi', 'jours', 'semaine', 'rang'];

    private function motsImportants($texte)
    {
        $mots = [];
        foreach (preg_split('/[^a-z]+/', $texte, -1, PREG_SPLIT_NO_EMPTY) as $mot) {
            if (strlen($mot) >= 4 && !in_array($mot, self::MOTS_IGNORES, true)) {
                $mots[] = strlen($mot) > 6 ? substr($mot, 0, 6) : $mot;
            }
        }
        return array_values(array_unique($mots));
    }

    public function listeMaladiesAvecTraitements()
    {
        $db = config::getConnexion();
        try {
            $req = $db->query(
                'SELECT m.id, m.nom, m.type_cause, m.symptomes, m.description,
                        t.libelle AS traitement, t.type AS type_traitement, t.precautions
                 FROM maladies m
                 LEFT JOIN traitements t ON t.maladie_id = m.id
                 WHERE m.actif = 1
                 ORDER BY m.id, t.id'
            );
            $maladies = [];
            foreach ($req->fetchAll() as $l) {
                $id = (int) $l['id'];
                if (!isset($maladies[$id])) {
                    $maladies[$id] = ['id' => $id, 'nom' => $l['nom'], 'type_cause' => $l['type_cause'],
                        'symptomes' => $l['symptomes'], 'description' => $l['description'], 'traitements' => []];
                }
                if ($l['traitement'] !== null) {
                    $maladies[$id]['traitements'][] = ['libelle' => $l['traitement'], 'type' => $l['type_traitement'], 'precautions' => $l['precautions']];
                }
            }
            return $maladies;
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function prediagnostic(array $obs)
    {
        $symptomes = $this->symptomesEnTableau($obs['symptomes']);
        $description = $this->normaliser($obs['description']);
        $culture = $this->normaliser(trim($obs['culture']));
        $motsDescription = $this->motsImportants($description);
        $toutesCultures = array_map(fn($c) => $this->normaliser($c['nom']), $this->listeCultures());

        $resultats = [];
        foreach ($this->listeMaladiesAvecTraitements() as $m) {
            $texteMaladie = $this->normaliser($m['nom'] . ' ' . $m['symptomes'] . ' ' . $m['description']);
            $score = 0;
            $raisons = [];
            foreach ($symptomes as $code) {
                foreach (self::MOTS_CLES_SYMPTOMES[$code] ?? [] as $mot) {
                    if (str_contains($texteMaladie, $mot)) {
                        $score += 2;
                        $raisons[] = Observation::SYMPTOMES[$code];
                        break;
                    }
                }
            }
            if ($score === 0) {
                continue;
            }
            $culturesCitees = array_filter($toutesCultures, fn($c) => preg_match('/\b' . preg_quote($c, '/') . 's?\b/u', $texteMaladie));
            if ($culturesCitees && !in_array($culture, $culturesCitees, true)) {
                continue;
            }
            if ($culturesCitees) {
                $score += 2;
                $raisons[] = 'culture concernée : ' . $obs['culture'];
            }
            $communs = [];
            foreach ($motsDescription as $mot) {
                if (str_contains($texteMaladie, $mot) && count($communs) < 3) {
                    $communs[] = $mot;
                }
            }
            if ($communs) {
                $score += count($communs);
                $raisons[] = 'description proche (' . implode(', ', $communs) . '…)';
            }
            $m['score'] = $score;
            $m['raisons'] = array_values(array_unique($raisons));
            $resultats[] = $m;
        }

        usort($resultats, fn($a, $b) => $b['score'] <=> $a['score']);
        $resultats = array_slice($resultats, 0, 3);
        $total = array_sum(array_column($resultats, 'score'));
        foreach ($resultats as $i => $r) {
            $resultats[$i]['pourcentage'] = $total > 0 ? (int) round(100 * $r['score'] / $total) : 0;
        }

        $urgente = count(array_intersect($symptomes, self::SYMPTOMES_URGENTS)) > 0 || count($symptomes) >= 3;
        return ['maladies' => $resultats, 'priorite' => $urgente ? 'urgente' : 'normale'];
    }

    private function erreurBD(PDOException $e)
    {
        error_log('[observations] ' . $e->getMessage());
        http_response_code(500);
        die('Erreur : opération impossible sur la base de données.');
    }

    public function index()
    {
        $f = $this->lireFiltres($_GET);
        $filtres = $f + ['idUtilisateur' => self::currentUserId()];
        $total = $this->compterObservations($filtres);
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($f['page'], $pages);
        $this->render('observations/index', [
            'title' => 'Santé des cultures', 'space' => 'farmer',
            'liste' => $this->listeObservations($filtres, self::PAR_PAGE, ($page - 1) * self::PAR_PAGE),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'filtres' => $f, 'query' => $this->filtresUrl($f),
            'compteurs' => $this->compterParStatut(self::currentUserId()),
            'cultures' => $this->listeCultures(), 'nbCulturesEnCours' => count($this->culturesEnCours(self::currentUserId())),
        ], 'app');
    }

    public function show()
    {
        $obs = $this->observationDeLAgriculteur((int) ($_GET['id'] ?? 0));
        require_once __DIR__ . '/ConseilC.php';
        $cc = new ConseilC();
        $conseils = $cc->listeConseils($obs['id']);
        $taux = [];
        foreach ($conseils as $c) {
            $taux[(int) $c['user_id']] ??= $cc->tauxEfficaciteExpert((int) $c['user_id']);
        }
        $this->render('observations/show', [
            'title' => 'Observation du ' . date('d/m/Y', strtotime($obs['date_observation'])), 'space' => 'farmer',
            'obs' => $obs, 'conseils' => $conseils, 'taux' => $taux, 'eprouves' => $cc->conseilsEprouves(),
            'modifiable' => $this->estModifiable($obs), 'delaiRetour' => ConseilC::DELAI_RETOUR_JOURS,
            'prediag' => $this->prediagnostic($obs),
        ], 'app');
    }

    public function create()
    {
        $cultures = $this->culturesEnCours(self::currentUserId());
        $old = ['parcelle_culture_id' => (string) (int) ($_GET['culture'] ?? 0), 'date_observation' => date('Y-m-d'), 'description' => '', 'symptomes' => []];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireSaisie($_POST);
            if (!$this->csrfOk($_POST)) {
                $erreurs['general'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $erreurs = $this->validerObservation($old, $cultures, 0);
                [$photo, $errPhoto] = $erreurs ? [null, null] : $this->traiterPhoto();
                if ($errPhoto) {
                    $erreurs['photo'] = $errPhoto;
                }
                if (!$erreurs) {
                    $o = new Observation($old['date_observation'], $old['description'], $photo, $old['symptomes'],
                        'ouverte', (int) $old['parcelle_culture_id'], self::currentUserId());
                    $id = $this->ajouterObservation($o);
                    $this->audit('observation_create', 'observation #' . $id);
                    flash('success', 'Observation enregistrée. Les experts peuvent maintenant vous conseiller.');
                    redirect('observation_show', ['id' => $id]);
                }
            }
        }
        $this->formulaire(null, $old, $erreurs, $cultures);
    }

    public function edit()
    {
        $obs = $this->observationDeLAgriculteur((int) ($_GET['id'] ?? $_POST['id'] ?? 0));
        if (!$this->estModifiable($obs)) {
            flash('error', 'Cette observation a déjà reçu un conseil : elle ne peut plus être modifiée.');
            redirect('observation_show', ['id' => $obs['id']]);
        }
        $cultures = $this->culturesEnCours(self::currentUserId());
        $old = [
            'parcelle_culture_id' => (string) $obs['parcelle_culture_id'], 'date_observation' => $obs['date_observation'],
            'description' => $obs['description'], 'symptomes' => $this->symptomesEnTableau($obs['symptomes']),
        ];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireSaisie($_POST);
            if (!$this->csrfOk($_POST)) {
                $erreurs['general'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $erreurs = $this->validerObservation($old, $cultures, (int) $obs['id']);
                [$photo, $errPhoto] = $erreurs ? [null, null] : $this->traiterPhoto();
                if ($errPhoto) {
                    $erreurs['photo'] = $errPhoto;
                }
                if (!$erreurs) {
                    $anciennePhoto = $obs['photo'];
                    if ($photo === null && empty($_POST['retirer_photo'])) {
                        $photo = $anciennePhoto;
                    }
                    $o = new Observation($old['date_observation'], $old['description'], $photo, $old['symptomes'],
                        $obs['statut'], (int) $old['parcelle_culture_id'], self::currentUserId(), (int) $obs['id']);
                    $this->modifierObservation($o, $obs['id']);
                    if ($anciennePhoto && $anciennePhoto !== $photo) {
                        $this->effacerPhoto($anciennePhoto);
                    }
                    $this->audit('observation_update', 'observation #' . $obs['id']);
                    flash('success', 'Observation mise à jour.');
                    redirect('observation_show', ['id' => $obs['id']]);
                }
            }
        }
        $this->formulaire($obs, $old, $erreurs, $cultures);
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('observations');
        }
        if (!$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('observations');
        }
        $obs = $this->observationDeLAgriculteur((int) ($_POST['id'] ?? 0));
        if (!$this->estModifiable($obs)) {
            flash('error', 'Suppression impossible : cette observation a déjà reçu ' . (int) $obs['nb_conseils'] . ' conseil(s).');
            redirect('observation_show', ['id' => $obs['id']]);
        }
        $this->supprimerObservation($obs['id']);
        $this->effacerPhoto($obs['photo']);
        $this->audit('observation_delete', 'observation #' . $obs['id']);
        flash('success', 'Observation supprimée.');
        redirect('observations');
    }

    public function expertIndex()
    {
        $f = $this->lireFiltres($_GET);
        $total = $this->compterObservations($f);
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($f['page'], $pages);
        $this->render('observations/expert_index', [
            'title' => 'Observations des cultures', 'space' => 'specialist',
            'liste' => $this->listeObservations($f, self::PAR_PAGE, ($page - 1) * self::PAR_PAGE),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'filtres' => $f, 'query' => $this->filtresUrl($f),
            'compteurs' => $this->compterParStatut(), 'cultures' => $this->listeCultures(), 'govs' => tn_governorates(),
        ], 'app');
    }

    public function expertShow()
    {
        $obs = $this->recupererObservation((int) ($_GET['id'] ?? 0));
        if (!$obs) {
            $this->introuvable();
        }
        require_once __DIR__ . '/ConseilC.php';
        $cc = new ConseilC();
        $conseils = $cc->listeConseils($obs['id']);
        $draft = (($_SESSION['conseil_draft']['id'] ?? 0) === (int) $obs['id']) ? $_SESSION['conseil_draft'] : ['contenu' => '', 'type_conseil' => '', 'erreurs' => []];
        unset($_SESSION['conseil_draft']);
        $this->render('observations/expert_show', [
            'title' => 'Observation #' . (int) $obs['id'], 'space' => 'specialist',
            'obs' => $obs, 'conseils' => $conseils, 'eprouves' => $cc->conseilsEprouves(),
            'peutConseiller' => $cc->peutConseiller($obs, self::currentUserId()) === null,
            'raisonRefus' => $cc->peutConseiller($obs, self::currentUserId()), 'draft' => $draft,
            'prediag' => $this->prediagnostic($obs),
        ], 'app');
    }

    public function adminIndex()
    {
        $f = $this->lireFiltres($_GET);
        $total = $this->compterObservations($f);
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($f['page'], $pages);
        $db = config::getConnexion();
        $nbConseils = (int) $db->query('SELECT COUNT(*) FROM conseils')->fetchColumn();
        $this->render('admin/observations', [
            'title' => 'Santé des cultures', 'space' => 'admin',
            'liste' => $this->listeObservations($f, self::PAR_PAGE, ($page - 1) * self::PAR_PAGE),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'filtres' => $f, 'query' => $this->filtresUrl($f),
            'compteurs' => $this->compterParStatut(), 'nbConseils' => $nbConseils,
            'cultures' => $this->listeCultures(), 'govs' => tn_governorates(),
        ], 'app');
    }

    public function adminShow()
    {
        $obs = $this->recupererObservation((int) ($_GET['id'] ?? 0));
        if (!$obs) {
            $this->introuvable();
        }
        require_once __DIR__ . '/ConseilC.php';
        $cc = new ConseilC();
        $draft = (($_SESSION['conseil_draft']['id'] ?? 0) === (int) $obs['id']) ? $_SESSION['conseil_draft'] : ['contenu' => '', 'type_conseil' => '', 'erreurs' => []];
        unset($_SESSION['conseil_draft']);
        $refus = $cc->peutConseiller($obs, self::currentUserId());
        $this->render('admin/observation', [
            'title' => 'Observation #' . (int) $obs['id'], 'space' => 'admin',
            'obs' => $obs, 'conseils' => $cc->listeConseils($obs['id']), 'eprouves' => $cc->conseilsEprouves(),
            'peutConseiller' => $refus === null, 'raisonRefus' => $refus, 'draft' => $draft,
            'prediag' => $this->prediagnostic($obs),
        ], 'app');
    }

    public function adminCreate()
    {
        $cultures = $this->culturesEnCours();
        $old = ['parcelle_culture_id' => '', 'date_observation' => date('Y-m-d'), 'description' => '', 'symptomes' => []];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireSaisie($_POST);
            if (!$this->csrfOk($_POST)) {
                $erreurs['general'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $erreurs = $this->validerObservation($old, $cultures, 0);
                [$photo, $errPhoto] = $erreurs ? [null, null] : $this->traiterPhoto();
                if ($errPhoto) {
                    $erreurs['photo'] = $errPhoto;
                }
                if (!$erreurs) {
                    $proprietaire = (int) $cultures[(int) $old['parcelle_culture_id']]['user_id'];
                    $o = new Observation($old['date_observation'], $old['description'], $photo, $old['symptomes'],
                        'ouverte', (int) $old['parcelle_culture_id'], $proprietaire);
                    $id = $this->ajouterObservation($o);
                    $this->audit('admin_observation_create', 'observation #' . $id);
                    $this->notify($proprietaire, 'diagnostic', 'Observation ajoutée par l\'administration',
                        'Une observation a été enregistrée pour votre culture le ' . date('d/m/Y', strtotime($old['date_observation'])) . '.', 'observations');
                    flash('success', 'Observation #' . $id . ' créée.');
                    redirect('admin_observation', ['id' => $id]);
                }
            }
        }
        $this->formulaire(null, $old, $erreurs, $cultures, true);
    }

    public function adminEdit()
    {
        $obs = $this->recupererObservation((int) ($_GET['id'] ?? 0));
        if (!$obs) {
            $this->introuvable();
        }
        $cultures = $this->culturesEnCours((int) $obs['user_id']);
        $old = [
            'parcelle_culture_id' => (string) $obs['parcelle_culture_id'], 'date_observation' => $obs['date_observation'],
            'description' => $obs['description'], 'symptomes' => $this->symptomesEnTableau($obs['symptomes']),
        ];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireSaisie($_POST);
            if (!$this->csrfOk($_POST)) {
                $erreurs['general'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $erreurs = $this->validerObservation($old, $cultures, (int) $obs['id']);
                [$photo, $errPhoto] = $erreurs ? [null, null] : $this->traiterPhoto();
                if ($errPhoto) {
                    $erreurs['photo'] = $errPhoto;
                }
                if (!$erreurs) {
                    $anciennePhoto = $obs['photo'];
                    if ($photo === null && empty($_POST['retirer_photo'])) {
                        $photo = $anciennePhoto;
                    }
                    $o = new Observation($old['date_observation'], $old['description'], $photo, $old['symptomes'],
                        $obs['statut'], (int) $old['parcelle_culture_id'], (int) $obs['user_id'], (int) $obs['id']);
                    $this->modifierObservation($o, $obs['id']);
                    if ($anciennePhoto && $anciennePhoto !== $photo) {
                        $this->effacerPhoto($anciennePhoto);
                    }
                    $this->audit('admin_observation_update', 'observation #' . $obs['id']);
                    flash('success', 'Observation mise à jour.');
                    redirect('admin_observation', ['id' => $obs['id']]);
                }
            }
        }
        $this->formulaire($obs, $old, $erreurs, $cultures, true);
    }

    public function adminDelete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('admin_observations');
        }
        $obs = $this->recupererObservation((int) ($_POST['id'] ?? 0));
        if (!$obs) {
            $this->introuvable();
        }
        $this->supprimerObservation($obs['id']);
        $this->effacerPhoto($obs['photo']);
        $this->audit('admin_observation_delete', 'observation #' . $obs['id']);
        $this->notify((int) $obs['user_id'], 'diagnostic', 'Observation supprimée par l\'administration',
            'Votre observation du ' . date('d/m/Y', strtotime($obs['date_observation'])) . ' (' . $obs['culture'] . ') a été retirée.', 'observations');
        flash('success', 'Observation #' . (int) $obs['id'] . ' et ses conseils supprimés.');
        redirect('admin_observations');
    }

    public function photo()
    {
        $obs = $this->recupererObservation((int) ($_GET['id'] ?? 0));
        $role = $_SESSION['role'] ?? '';
        $autorise = $obs && ($role === 'admin' || $role === 'specialiste' || (int) $obs['user_id'] === self::currentUserId());
        if (!$autorise || !$obs['photo'] || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $obs['photo'])) {
            $this->introuvable();
        }
        $chemin = self::DOSSIER_PHOTOS . $obs['photo'];
        if (!is_file($chemin)) {
            $this->introuvable();
        }
        $types = array_flip(self::PHOTO_TYPES);
        header('Content-Type: ' . $types[pathinfo($chemin, PATHINFO_EXTENSION)]);
        header('Content-Length: ' . filesize($chemin));
        header('Cache-Control: private, max-age=3600');
        readfile($chemin);
        exit;
    }

    private function observationDeLAgriculteur($id)
    {
        $obs = $this->recupererObservation($id);
        if (!$obs || (int) $obs['user_id'] !== self::currentUserId()) {
            $this->introuvable();
        }
        return $obs;
    }

    public function estModifiable(array $obs)
    {
        return $obs['statut'] === 'ouverte' && (int) $obs['nb_conseils'] === 0;
    }

    private function validerObservation(array $d, array $cultures, $idExclu)
    {
        $e = [];
        $idPc = (int) $d['parcelle_culture_id'];

        if (!isset($cultures[$idPc])) {
            $e['parcelle_culture_id'] = 'Choisissez une de vos cultures en cours (une culture récoltée ou abandonnée ne peut pas être observée).';
        }

        $date = DateTime::createFromFormat('!Y-m-d', $d['date_observation']);
        if (!$date || $date->format('Y-m-d') !== $d['date_observation']) {
            $e['date_observation'] = 'Date invalide (format attendu : AAAA-MM-JJ).';
        } elseif ($d['date_observation'] > date('Y-m-d')) {
            $e['date_observation'] = 'La date d\'observation ne peut pas être dans le futur.';
        } elseif (isset($cultures[$idPc]) && $d['date_observation'] < $cultures[$idPc]['date_semis']) {
            $e['date_observation'] = 'La date d\'observation ne peut pas précéder le semis de cette culture ('
                . date('d/m/Y', strtotime($cultures[$idPc]['date_semis'])) . ').';
        }

        $long = str_len($d['description']);
        if ($long < 10 || $long > 1000) {
            $e['description'] = 'La description doit contenir de 10 à 1000 caractères (actuellement ' . $long . ').';
        }
        if (!$d['symptomes']) {
            $e['symptomes'] = 'Cochez au moins un symptôme.';
        } elseif (array_diff($d['symptomes'], array_keys(Observation::SYMPTOMES))) {
            $e['symptomes'] = 'Symptôme inconnu : utilisez uniquement la liste proposée.';
        }

        if (!$e) {
            $db = config::getConnexion();
            $req = $db->prepare('SELECT id FROM observations WHERE parcelle_culture_id = :pc AND date_observation = :d AND id <> :id LIMIT 1');
            $req->execute(['pc' => $idPc, 'd' => $d['date_observation'], 'id' => (int) $idExclu]);
            if ($req->fetch()) {
                $e['date_observation'] = 'Vous avez déjà une observation pour cette culture à cette date : modifiez-la plutôt que d\'en créer une autre.';
            }
        }
        return $e;
    }

    private function traiterPhoto()
    {
        $f = $_FILES['photo'] ?? null;
        if (!$f || !isset($f['error']) || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > self::PHOTO_MAX_OCTETS) {
            return [null, 'La photo dépasse 2 Mo.'];
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return [null, 'Échec de l\'envoi de la photo. Réessayez.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) {
            return [null, 'Format refusé : seules les images JPG, PNG ou WEBP sont acceptées.'];
        }
        if (!is_dir(self::DOSSIER_PHOTOS) && !mkdir(self::DOSSIER_PHOTOS, 0755, true)) {
            return [null, 'Dossier des photos inaccessible.'];
        }
        $nom = bin2hex(random_bytes(16)) . '.' . self::PHOTO_TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], self::DOSSIER_PHOTOS . $nom)) {
            return [null, 'Impossible d\'enregistrer la photo.'];
        }
        return [$nom, null];
    }

    private function effacerPhoto($nom)
    {
        if ($nom && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nom) && is_file(self::DOSSIER_PHOTOS . $nom)) {
            @unlink(self::DOSSIER_PHOTOS . $nom);
        }
    }

    private function formulaire($obs, array $old, array $erreurs, array $cultures, $admin = false)
    {
        if ($admin) {
            $action = $obs ? url('admin_observation_edit', ['id' => $obs['id']]) : url('admin_observation_create');
            $annuler = $obs ? url('admin_observation', ['id' => $obs['id']]) : url('admin_observations');
        } else {
            $action = $obs ? url('observation_edit', ['id' => $obs['id']]) : url('observation_create');
            $annuler = $obs ? url('observation_show', ['id' => $obs['id']]) : url('observations');
        }
        $this->render('observations/form', [
            'title' => $obs ? 'Modifier l\'observation' : 'Nouvelle observation', 'space' => $admin ? 'admin' : 'farmer',
            'obs' => $obs, 'old' => $old, 'erreurs' => $erreurs, 'cultures' => $cultures, 'avecAgriculteur' => $admin,
            'formAction' => $action, 'annulerUrl' => $annuler,
            'symptomesListe' => Observation::SYMPTOMES, 'photoMax' => self::PHOTO_MAX_OCTETS,
        ], 'app');
    }

    private function lireSaisie(array $p)
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
        $sym = is_array($p['symptomes'] ?? null) ? array_values(array_unique(array_filter($p['symptomes'], 'is_string'))) : [];
        return [
            'parcelle_culture_id' => $t('parcelle_culture_id'), 'date_observation' => $t('date_observation'),
            'description' => $t('description'), 'symptomes' => $sym,
        ];
    }

    private function lireFiltres(array $g)
    {
        $s = fn($k) => is_string($g[$k] ?? null) ? trim($g[$k]) : '';
        $date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $s($k)) ? $s($k) : '';
        return [
            'q' => substr($s('q'), 0, 100),
            'statut' => isset(Observation::STATUTS[$s('statut')]) ? $s('statut') : '',
            'culture' => ctype_digit($s('culture')) ? $s('culture') : '',
            'gouvernorat' => in_array($s('gouvernorat'), tn_governorates(), true) ? $s('gouvernorat') : '',
            'symptome' => isset(Observation::SYMPTOMES[$s('symptome')]) ? $s('symptome') : '',
            'du' => $date('du'), 'au' => $date('au'),
            'page' => max(1, (int) ($g['page'] ?? 1)),
        ];
    }

    private function filtresUrl(array $f)
    {
        unset($f['page']);
        return array_filter($f, fn($v) => $v !== '');
    }

    public function symptomesEnTableau($texte)
    {
        return $texte === '' || $texte === null ? [] : explode(',', $texte);
    }

    private function introuvable()
    {
        http_response_code(404);
        die('404 - Observation introuvable');
    }
}
?>
