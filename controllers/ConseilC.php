<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/Conseil.php';
require_once __DIR__ . '/ObservationC.php';

class ConseilC extends BaseController
{
    public const DELAI_RETOUR_JOURS = 3;
    public const SEUIL_EPROUVE = 3;

    public function listeConseils($idObservation)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'SELECT cs.*, u.nom AS expert_nom, u.prenom AS expert_prenom, u.username AS expert_username, u.role AS auteur_role,
                        sp.specialite, o.parcelle_culture_id, pc.culture_id
                 FROM conseils cs
                 JOIN users u ON u.id = cs.user_id
                 JOIN observations o ON o.id = cs.observation_id
                 JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
                 LEFT JOIN specialiste_profils sp ON sp.user_id = cs.user_id
                 WHERE cs.observation_id = :idObservation
                 ORDER BY cs.date_conseil ASC, cs.id ASC'
            );
            $req->bindValue(':idObservation', (int) $idObservation, PDO::PARAM_INT);
            $req->execute();
            return $req->fetchAll();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function recupererConseil($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'SELECT cs.*, o.statut AS statut_observation, o.user_id AS agriculteur_id, o.date_observation, c.nom AS culture
                 FROM conseils cs
                 JOIN observations o ON o.id = cs.observation_id
                 JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
                 JOIN cultures c ON c.id = pc.culture_id
                 WHERE cs.id = :id'
            );
            $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $req->execute();
            $ligne = $req->fetch();
            return $ligne ?: null;
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function ajouterConseil(Conseil $c)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'INSERT INTO conseils (contenu, date_conseil, type_conseil, observation_id, user_id)
                 VALUES (:contenu, :dateConseil, :typeConseil, :idObservation, :idUtilisateur)'
            );
            $req->bindValue(':contenu', $c->getContenu());
            $req->bindValue(':dateConseil', $c->getDateConseil());
            $req->bindValue(':typeConseil', $c->getTypeConseil());
            $req->bindValue(':idObservation', $c->getIdObservation(), PDO::PARAM_INT);
            $req->bindValue(':idUtilisateur', $c->getIdUtilisateur(), PDO::PARAM_INT);
            $req->execute();
            return (int) $db->lastInsertId();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function modifierConseil(Conseil $c, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'UPDATE conseils SET contenu = :contenu, type_conseil = :typeConseil
                 WHERE id = :id AND user_id = :idUtilisateur AND date_retour IS NULL'
            );
            $req->bindValue(':contenu', $c->getContenu());
            $req->bindValue(':typeConseil', $c->getTypeConseil());
            $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $req->bindValue(':idUtilisateur', $c->getIdUtilisateur(), PDO::PARAM_INT);
            $req->execute();
            return $req->rowCount();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function supprimerConseil($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM conseils WHERE id = :id');
            $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $req->execute();
            return $req->rowCount();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function enregistrerRetour(Conseil $c, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare(
                'UPDATE conseils SET applique = :applique, efficacite = :efficacite, commentaire_retour = :commentaire, date_retour = :dateRetour
                 WHERE id = :id AND date_retour IS NULL'
            );
            $req->bindValue(':applique', $c->getApplique(), PDO::PARAM_INT);
            $req->bindValue(':efficacite', $c->getEfficacite(), $c->getEfficacite() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $req->bindValue(':commentaire', $c->getCommentaireRetour(), $c->getCommentaireRetour() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $req->bindValue(':dateRetour', $c->getDateRetour());
            $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $req->execute();
            return $req->rowCount();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function listeConseilsAvecObservation($idExpert, $idObservation = null)
    {
        $db = config::getConnexion();
        $sql = 'SELECT cs.id, cs.contenu, cs.date_conseil, cs.type_conseil, cs.efficacite, cs.applique, cs.date_retour,
                       o.id AS observation_id, o.date_observation, o.statut AS statut_observation, o.symptomes,
                       c.nom AS culture, p.nom AS parcelle
                FROM conseils cs
                INNER JOIN observations o ON o.id = cs.observation_id
                INNER JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
                INNER JOIN cultures c ON c.id = pc.culture_id
                INNER JOIN parcelles p ON p.id = pc.parcelle_id
                WHERE cs.user_id = :idExpert';
        if ($idObservation) {
            $sql .= ' AND cs.observation_id = :idObservation';
        }
        $sql .= ' ORDER BY cs.date_conseil DESC';
        try {
            $req = $db->prepare($sql);
            $req->bindValue(':idExpert', (int) $idExpert, PDO::PARAM_INT);
            if ($idObservation) {
                $req->bindValue(':idObservation', (int) $idObservation, PDO::PARAM_INT);
            }
            $req->execute();
            return $req->fetchAll();
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function listeObservationsPourSelect($seulementNonResolues = true)
    {
        $db = config::getConnexion();
        try {
            $req = $db->query(
                'SELECT o.id, o.date_observation, o.statut, c.nom AS culture, p.nom AS parcelle,
                        u.nom AS agri_nom, u.prenom AS agri_prenom, u.username AS agri_username
                 FROM observations o
                 INNER JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
                 INNER JOIN cultures c ON c.id = pc.culture_id
                 INNER JOIN parcelles p ON p.id = pc.parcelle_id
                 INNER JOIN users u ON u.id = o.user_id'
                . ($seulementNonResolues ? " WHERE o.statut <> 'resolue'" : '') . '
                 ORDER BY o.date_observation DESC, o.id DESC'
            );
            $res = [];
            foreach ($req->fetchAll() as $l) {
                $res[(int) $l['id']] = $l;
            }
            return $res;
        } catch (PDOException $e) {
            $this->erreurBD($e);
        }
    }

    public function index()
    {
        $idObservation = ctype_digit((string) ($_GET['observation'] ?? '')) ? (int) $_GET['observation'] : 0;
        $this->render('conseils/index', [
            'title' => 'Mes conseils', 'space' => 'specialist',
            'liste' => $this->listeConseilsAvecObservation(self::currentUserId(), $idObservation ?: null),
            'observations' => $this->listeObservationsPourSelect(false), 'idObservation' => $idObservation,
        ], 'app');
    }

    public function add()
    {
        $observations = $this->listeObservationsPourSelect(true);
        $old = ['observation_id' => (string) (int) ($_GET['observation'] ?? 0), 'contenu' => '', 'type_conseil' => ''];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireSaisie($_POST) + ['observation_id' => (string) ($_POST['observation_id'] ?? '')];
            if (!$this->csrfOk($_POST)) {
                $erreurs['general'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                if (!ctype_digit($old['observation_id']) || !isset($observations[(int) $old['observation_id']])) {
                    $erreurs['observation_id'] = 'Choisissez une observation dans la liste.';
                }
                $erreurs += $this->validerConseil($old);
                if (!$erreurs) {
                    $obs = (new ObservationC())->recupererObservation((int) $old['observation_id']);
                    $refus = $this->peutConseiller($obs, self::currentUserId());
                    if ($refus !== null) {
                        $erreurs['general'] = $refus;
                    }
                }
                if (!$erreurs) {
                    $c = new Conseil($old['contenu'], date('Y-m-d H:i:s'), $old['type_conseil'], (int) $obs['id'], self::currentUserId());
                    $id = $this->ajouterConseil($c);
                    (new ObservationC())->recalculerStatut($obs['id']);
                    $this->notify((int) $obs['user_id'], 'diagnostic', 'Nouveau conseil pour votre ' . strtolower($obs['culture']),
                        'Un expert a répondu à votre observation du ' . date('d/m/Y', strtotime($obs['date_observation'])) . ' (' . $obs['parcelle'] . ').', 'observations');
                    $this->audit('conseil_create', 'conseil #' . $id . ' / observation #' . $obs['id']);
                    flash('success', 'Conseil ajouté : l\'agriculteur a été notifié.');
                    redirect('mes_conseils');
                }
            }
        }
        $this->render('conseils/add', [
            'title' => 'Ajouter un conseil', 'space' => 'specialist', 'observations' => $observations,
            'old' => $old, 'erreurs' => $erreurs, 'types' => Conseil::TYPES,
        ], 'app');
    }

    private function erreurBD(PDOException $e)
    {
        error_log('[conseils] ' . $e->getMessage());
        http_response_code(500);
        die('Erreur : opération impossible sur la base de données.');
    }

    public function adminCreate()
    {
        $this->create('admin_observation', 'admin_observations');
    }

    public function create($pageRetour = 'expert_observation', $listeRetour = 'expert_observations')
    {
        $this->exigerPostValide($listeRetour);
        $oc = new ObservationC();
        $obs = $oc->recupererObservation((int) ($_POST['observation_id'] ?? 0));
        if (!$obs) {
            $this->introuvable();
        }
        $d = $this->lireSaisie($_POST);
        $erreurs = [];
        $refus = $this->peutConseiller($obs, self::currentUserId());
        if ($refus !== null) {
            $erreurs['general'] = $refus;
        }
        $erreurs += $this->validerConseil($d);
        $maintenant = date('Y-m-d H:i:s');
        if (!$erreurs && substr($maintenant, 0, 10) < $obs['date_observation']) {
            $erreurs['general'] = 'La date du conseil ne peut pas précéder celle de l\'observation.';
        }
        if ($erreurs) {
            $_SESSION['conseil_draft'] = ['id' => (int) $obs['id'], 'contenu' => $d['contenu'], 'type_conseil' => $d['type_conseil'], 'erreurs' => $erreurs];
            redirect($pageRetour, ['id' => $obs['id']]);
        }
        $c = new Conseil($d['contenu'], $maintenant, $d['type_conseil'], (int) $obs['id'], self::currentUserId());
        $id = $this->ajouterConseil($c);
        $oc->recalculerStatut($obs['id']);
        $this->notify((int) $obs['user_id'], 'diagnostic', 'Nouveau conseil pour votre ' . strtolower($obs['culture']),
            'Un expert a répondu à votre observation du ' . date('d/m/Y', strtotime($obs['date_observation'])) . ' (' . $obs['parcelle'] . ').', 'observations');
        $this->audit('conseil_create', 'conseil #' . $id . ' / observation #' . $obs['id']);
        flash('success', 'Conseil envoyé : l\'agriculteur a été notifié.');
        redirect($pageRetour, ['id' => $obs['id']]);
    }

    public function adminEdit()
    {
        $c = $this->recupererConseil((int) ($_GET['id'] ?? 0));
        if (!$c) {
            $this->introuvable();
        }
        $this->edit($c, 'admin_observation', 'admin');
    }

    public function edit($c = null, $pageRetour = 'expert_observation', $espace = 'specialist')
    {
        $c = $c ?? $this->conseilDeLExpert((int) ($_GET['id'] ?? 0));
        if ($c['date_retour'] !== null) {
            flash('error', 'L\'agriculteur a déjà donné son retour sur ce conseil : il ne peut plus être modifié.');
            redirect($pageRetour, ['id' => $c['observation_id']]);
        }
        $old = ['contenu' => $c['contenu'], 'type_conseil' => $c['type_conseil']];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireSaisie($_POST);
            $erreurs = $this->csrfOk($_POST) ? $this->validerConseil($old) : ['general' => 'Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$erreurs) {
                $maj = new Conseil($old['contenu'], $c['date_conseil'], $old['type_conseil'], (int) $c['observation_id'], (int) $c['user_id'], (int) $c['id']);
                $this->modifierConseil($maj, $c['id']);
                $this->audit('conseil_update', 'conseil #' . $c['id']);
                flash('success', 'Conseil modifié.');
                redirect($pageRetour, ['id' => $c['observation_id']]);
            }
        }
        $action = $espace === 'admin' ? 'admin_conseil_edit' : 'conseil_edit';
        $this->render('conseils/form', [
            'title' => $espace === 'admin' ? 'Modifier le conseil' : 'Modifier mon conseil', 'space' => $espace, 'c' => $c, 'old' => $old, 'erreurs' => $erreurs,
            'types' => Conseil::TYPES, 'formAction' => url($action, ['id' => $c['id']]), 'retourUrl' => url($pageRetour, ['id' => $c['observation_id']]),
        ], 'app');
    }

    public function delete()
    {
        $this->exigerPostValide('expert_observations');
        $c = $this->conseilDeLExpert((int) ($_POST['id'] ?? 0));
        $depuisListe = ($_POST['retour'] ?? '') === 'mes_conseils';
        if ($c['date_retour'] !== null) {
            flash('error', 'Suppression impossible : l\'agriculteur a déjà donné son retour sur ce conseil.');
            $depuisListe ? redirect('mes_conseils') : redirect('expert_observation', ['id' => $c['observation_id']]);
        }
        $this->supprimerConseil($c['id']);
        (new ObservationC())->recalculerStatut($c['observation_id']);
        $this->audit('conseil_delete', 'conseil #' . $c['id']);
        flash('success', 'Conseil supprimé.');
        $depuisListe ? redirect('mes_conseils') : redirect('expert_observation', ['id' => $c['observation_id']]);
    }

    public function expertStats()
    {
        $me = self::currentUserId();
        $this->render('conseils/expert_stats', [
            'title' => 'Efficacité de mes conseils', 'space' => 'specialist',
            'global' => $this->statistiquesGlobales($me), 'parType' => $this->statistiquesParType($me),
            'eprouves' => $this->listeConseilsEprouves($me), 'derniersRetours' => $this->derniersRetours($me),
            'seuil' => self::SEUIL_EPROUVE,
        ], 'app');
    }

    public function retour()
    {
        $this->exigerPostValide('observations');
        $c = $this->recupererConseil((int) ($_POST['id'] ?? 0));
        if (!$c || (int) $c['agriculteur_id'] !== self::currentUserId()) {
            $this->introuvable();
        }
        $erreur = null;
        $applique = (string) ($_POST['applique'] ?? '');
        $efficacite = is_string($_POST['efficacite'] ?? null) ? $_POST['efficacite'] : '';
        $commentaire = is_string($_POST['commentaire_retour'] ?? null) ? trim($_POST['commentaire_retour']) : '';
        if ($c['date_retour'] !== null) {
            $erreur = 'Vous avez déjà donné votre retour sur ce conseil (une seule fois par conseil).';
        } elseif (time() < strtotime($c['date_conseil']) + self::DELAI_RETOUR_JOURS * 86400) {
            $erreur = 'Laissez le temps d\'appliquer le conseil : retour possible à partir du '
                . date('d/m/Y à H:i', strtotime($c['date_conseil']) + self::DELAI_RETOUR_JOURS * 86400) . '.';
        } elseif ($applique !== '1' && $applique !== '0') {
            $erreur = 'Indiquez si vous avez appliqué le conseil.';
        } elseif ($applique === '1' && !isset(Conseil::EFFICACITES[$efficacite])) {
            $erreur = 'Indiquez le résultat obtenu (efficace, partiel ou inefficace).';
        } elseif ($applique === '1' && $efficacite === 'inefficace' && str_len($commentaire) < 5) {
            $erreur = 'Expliquez en quelques mots ce qui n\'a pas fonctionné : l\'expert en aura besoin pour vous proposer autre chose.';
        } elseif (str_len($commentaire) > 500) {
            $erreur = 'Commentaire : 500 caractères maximum.';
        }
        if ($erreur) {
            flash('error', $erreur);
            redirect('observation_show', ['id' => $c['observation_id']]);
        }
        $r = new Conseil($c['contenu'], $c['date_conseil'], $c['type_conseil'], (int) $c['observation_id'], (int) $c['user_id'], (int) $c['id']);
        $r->setApplique((int) $applique);
        $r->setEfficacite($applique === '1' ? $efficacite : null);
        $r->setCommentaireRetour($commentaire !== '' ? $commentaire : null);
        $r->setDateRetour(date('Y-m-d H:i:s'));
        $this->enregistrerRetour($r, $c['id']);

        [$avant, $apres] = (new ObservationC())->recalculerStatut($c['observation_id']);
        $resultat = $applique === '1' ? Conseil::EFFICACITES[$efficacite] : 'non appliqué';
        $msg = 'Retour sur votre conseil (observation du ' . date('d/m/Y', strtotime($c['date_observation'])) . ') : ' . strtolower($resultat) . '.';
        if ($avant !== 'ouverte' && $apres === 'ouverte') {
            $msg .= ' L\'observation est ROUVERTE : un nouveau conseil est attendu.';
        }
        $this->notify((int) $c['user_id'], 'diagnostic', 'Retour de l\'agriculteur : ' . strtolower($resultat), $msg, 'expert_observations');
        $this->audit('conseil_retour', 'conseil #' . $c['id'] . ' : ' . ($applique === '1' ? $efficacite : 'non_applique'));
        if ($apres === 'resolue' && $avant !== 'resolue') {
            flash('success', 'Merci ! Problème résolu : l\'observation est clôturée.');
        } elseif ($apres === 'ouverte' && $avant !== 'ouverte') {
            flash('success', 'Merci. L\'observation est rouverte et l\'expert a été prévenu.');
        } else {
            flash('success', 'Merci pour votre retour.');
        }
        redirect('observation_show', ['id' => $c['observation_id']]);
    }

    public function adminDelete()
    {
        $this->exigerPostValide('admin_observations');
        $c = $this->recupererConseil((int) ($_POST['id'] ?? 0));
        if (!$c) {
            $this->introuvable();
        }
        $this->supprimerConseil($c['id']);
        (new ObservationC())->recalculerStatut($c['observation_id']);
        $this->audit('admin_conseil_delete', 'conseil #' . $c['id']);
        $this->notify((int) $c['user_id'], 'systeme', 'Un de vos conseils a été retiré par l\'administration',
            'Conseil du ' . date('d/m/Y', strtotime($c['date_conseil'])) . ' sur une observation de ' . strtolower($c['culture']) . '.', 'expert_observations');
        flash('success', 'Conseil #' . (int) $c['id'] . ' supprimé.');
        redirect('admin_observation', ['id' => $c['observation_id']]);
    }

    public function stats()
    {
        $this->render('admin/sante_stats', [
            'title' => 'Efficacité des conseils', 'space' => 'admin',
            'global' => $this->statistiquesGlobales(), 'parExpert' => $this->statistiquesParExpert(),
            'parType' => $this->statistiquesParType(), 'eprouves' => $this->listeConseilsEprouves(),
            'seuil' => self::SEUIL_EPROUVE,
        ], 'app');
    }

    private function colonnesStats()
    {
        return "COUNT(*) AS nb_conseils,
                COALESCE(SUM(cs.date_retour IS NOT NULL), 0) AS nb_retours,
                COALESCE(SUM(cs.applique = 1), 0) AS nb_appliques,
                COALESCE(SUM(cs.efficacite = 'efficace'), 0) AS nb_efficaces,
                COALESCE(SUM(cs.efficacite = 'partiel'), 0) AS nb_partiels,
                COALESCE(SUM(cs.efficacite = 'inefficace'), 0) AS nb_inefficaces";
    }

    private function ajouterTaux(array $l)
    {
        $l['taux'] = (int) $l['nb_appliques'] > 0 ? round(100 * $l['nb_efficaces'] / $l['nb_appliques']) : null;
        return $l;
    }

    public function statistiquesGlobales($idExpert = null)
    {
        $db = config::getConnexion();
        $sql = 'SELECT ' . $this->colonnesStats() . ' FROM conseils cs' . ($idExpert ? ' WHERE cs.user_id = :e' : '');
        $req = $db->prepare($sql);
        $req->execute($idExpert ? ['e' => (int) $idExpert] : []);
        $l = $this->ajouterTaux($req->fetch());

        $req = $db->prepare("SELECT COUNT(DISTINCT cs.observation_id) FROM conseils cs WHERE cs.efficacite = 'inefficace'" . ($idExpert ? ' AND cs.user_id = :e' : ''));
        $req->execute($idExpert ? ['e' => (int) $idExpert] : []);
        $l['nb_reouvertures'] = (int) $req->fetchColumn();
        return $l;
    }

    public function statistiquesParExpert()
    {
        $db = config::getConnexion();
        $req = $db->query(
            'SELECT u.id, u.nom, u.prenom, u.username, sp.specialite, ' . $this->colonnesStats() . '
             FROM conseils cs JOIN users u ON u.id = cs.user_id LEFT JOIN specialiste_profils sp ON sp.user_id = u.id
             WHERE u.role = \'specialiste\'
             GROUP BY u.id, u.nom, u.prenom, u.username, sp.specialite
             ORDER BY nb_efficaces DESC, nb_conseils DESC'
        );
        return array_map(fn($l) => $this->ajouterTaux($l), $req->fetchAll());
    }

    public function statistiquesParType($idExpert = null)
    {
        $db = config::getConnexion();
        $req = $db->prepare(
            'SELECT cs.type_conseil, ' . $this->colonnesStats() . ' FROM conseils cs'
            . ($idExpert ? ' WHERE cs.user_id = :e' : '') . ' GROUP BY cs.type_conseil'
        );
        $req->execute($idExpert ? ['e' => (int) $idExpert] : []);
        $parType = [];
        foreach ($req->fetchAll() as $l) {
            $parType[$l['type_conseil']] = $this->ajouterTaux($l);
        }
        return $parType;
    }

    public function tauxEfficaciteExpert($idExpert)
    {
        $g = $this->statistiquesGlobales($idExpert);
        return ['taux' => $g['taux'], 'nb' => (int) $g['nb_appliques']];
    }

    public function listeConseilsEprouves($idExpert = null)
    {
        $db = config::getConnexion();
        $req = $db->prepare(
            "SELECT cs.type_conseil, c.id AS culture_id, c.nom AS culture, COUNT(*) AS nb_efficaces
             FROM conseils cs
             JOIN observations o ON o.id = cs.observation_id
             JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
             JOIN cultures c ON c.id = pc.culture_id
             WHERE cs.efficacite = 'efficace'" . ($idExpert ? ' AND cs.user_id = :e' : '') . '
             GROUP BY cs.type_conseil, c.id, c.nom
             HAVING COUNT(*) >= :seuil
             ORDER BY nb_efficaces DESC'
        );
        $req->bindValue(':seuil', self::SEUIL_EPROUVE, PDO::PARAM_INT);
        if ($idExpert) {
            $req->bindValue(':e', (int) $idExpert, PDO::PARAM_INT);
        }
        $req->execute();
        return $req->fetchAll();
    }

    public function conseilsEprouves()
    {
        $cles = [];
        foreach ($this->listeConseilsEprouves() as $l) {
            $cles[$l['type_conseil'] . '|' . $l['culture_id']] = true;
        }
        return $cles;
    }

    private function derniersRetours($idExpert)
    {
        $db = config::getConnexion();
        $req = $db->prepare(
            'SELECT cs.id, cs.type_conseil, cs.efficacite, cs.applique, cs.commentaire_retour, cs.date_retour, cs.observation_id, c.nom AS culture
             FROM conseils cs
             JOIN observations o ON o.id = cs.observation_id
             JOIN parcelle_cultures pc ON pc.id = o.parcelle_culture_id
             JOIN cultures c ON c.id = pc.culture_id
             WHERE cs.user_id = :e AND cs.date_retour IS NOT NULL
             ORDER BY cs.date_retour DESC LIMIT 8'
        );
        $req->execute(['e' => (int) $idExpert]);
        return $req->fetchAll();
    }

    public function peutConseiller(array $obs, $idExpert)
    {
        if ($obs['statut'] === 'resolue') {
            return 'Cette observation est résolue : elle n\'attend plus de conseil.';
        }
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COUNT(*) FROM conseils WHERE observation_id = :o AND user_id = :e AND date_retour IS NULL');
        $req->execute(['o' => (int) $obs['id'], 'e' => (int) $idExpert]);
        if ((int) $req->fetchColumn() > 0) {
            return 'Vous avez déjà un conseil en attente du retour de l\'agriculteur : modifiez-le plutôt que d\'en ajouter un autre.';
        }
        return null;
    }

    private function validerConseil(array $d)
    {
        $e = [];
        $long = str_len($d['contenu']);
        if ($long < 20 || $long > 2000) {
            $e['contenu'] = 'Le conseil doit contenir de 20 à 2000 caractères (actuellement ' . $long . ').';
        }
        if (!isset(Conseil::TYPES[$d['type_conseil']])) {
            $e['type_conseil'] = 'Choisissez un type de conseil dans la liste.';
        }
        return $e;
    }

    private function conseilDeLExpert($id)
    {
        $c = $this->recupererConseil($id);
        if (!$c || (int) $c['user_id'] !== self::currentUserId()) {
            $this->introuvable();
        }
        return $c;
    }

    private function lireSaisie(array $p)
    {
        return [
            'contenu' => is_string($p['contenu'] ?? null) ? trim($p['contenu']) : '',
            'type_conseil' => is_string($p['type_conseil'] ?? null) ? $p['type_conseil'] : '',
        ];
    }

    private function exigerPostValide($retour)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect($retour);
        }
        if (!$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect($retour);
        }
    }

    private function introuvable()
    {
        http_response_code(404);
        die('404 - Conseil ou observation introuvable');
    }
}
?>
