<?php

require_once __DIR__ . '/ObservationBaseController.php';
require_once __DIR__ . '/PhotoUpload.php';

class ObservationController extends ObservationBaseController
{
    private const PER_PAGE_CHOICES = [10, 20, 50];
    private const SORTS = ['date' => 'o.dateObservation', 'culture' => 'c.nom', 'statut' => 'o.statut'];

    
    public function index(): void
    {
        $per = (int) ($_GET['per'] ?? 10);
        $sort = $this->texte($_GET, 'sort');
        $statut = $this->texte($_GET, 'statut');
        $f = [
            'q' => substr($this->texte($_GET, 'q'), 0, 100),
            'statut' => isset(ObservationModel::STATUTS[$statut]) ? $statut : '',
            'sort' => isset(self::SORTS[$sort]) ? $sort : 'date',
            'dir' => $this->texte($_GET, 'dir') === 'asc' ? 'asc' : 'desc',
            'per' => in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10,
        ];

        $c = ['1 = 1'];
        $p = [];
        if (!self::can('observations.view_all')) {
            $c[] = 'e.user_id = :moi';
            $p['moi'] = self::currentUserId();
        }
        if ($f['q'] !== '') {
            $c[] = '(o.description LIKE :q1 OR o.symptomes LIKE :q2 OR c.nom LIKE :q3 OR p.nom LIKE :q4)';
            $like = $this->motif($f['q']);
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if ($f['statut'] !== '') {
            $c[] = 'o.statut = :s';
            $p['s'] = $f['statut'];
        }
        $where = ' WHERE ' . implode(' AND ', $c);

        $st = $this->db->prepare('SELECT COUNT(*)' . self::FROM_OBSERVATION . $where);
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);

        $sql = self::SELECT_OBSERVATION . self::FROM_OBSERVATION . $where
            . ' ORDER BY ' . self::SORTS[$f['sort']] . ($f['dir'] === 'asc' ? ' ASC' : ' DESC') . ', o.idObservation DESC'
            . ' LIMIT ' . $f['per'] . ' OFFSET ' . (($page - 1) * $f['per']);
        $st = $this->db->prepare($sql);
        $st->execute($p);
        $items = array_map(fn(array $r) => ObservationModel::fromArray($r), $st->fetchAll());

        $this->render('observations/index', [
            'title' => self::can('observations.view_all') ? 'Observations' : 'Mes observations',
            'items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f,
            'query' => array_filter($f), 'perChoices' => self::PER_PAGE_CHOICES,
        ], 'app');
    }

    // ---------------------------------------------------------------- READ : détail + ses conseils (jointure)
    public function show(): void
    {
        $o = $this->observationOr404((int) ($_GET['id'] ?? 0));
        $st = $this->db->prepare(
            "SELECT k.*, COALESCE(NULLIF(TRIM(CONCAT_WS(' ', a.prenom, a.nom)), ''), a.username) AS auteur_nom
             FROM conseils k JOIN users a ON a.id = k.idUtilisateur
             WHERE k.idObservation = :id ORDER BY k.dateConseil, k.idConseil"
        );
        $st->execute(['id' => $o->getIdObservation()]);
        $this->render('observations/show', [
            'title' => 'Observation n° ' . $o->getIdObservation(), 'o' => $o,
            'conseils' => array_map(fn(array $r) => ConseilModel::fromArray($r), $st->fetchAll()),
        ], 'app');
    }

    /** La photo n'est jamais servie directement : on vérifie d'abord le droit d'accès. */
    public function photo(): void
    {
        $o = $this->observationOr404((int) ($_GET['id'] ?? 0));
        if ($o->getPhoto() === null || !is_file(PhotoUpload::chemin($o->getPhoto()))) {
            $this->introuvable('Photo introuvable');
        }
        $chemin = PhotoUpload::chemin($o->getPhoto());
        header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($chemin));
        header('Content-Length: ' . filesize($chemin));
        readfile($chemin);
        exit;
    }

    // ---------------------------------------------------------------- CREATE
    public function create(): void
    {
        $old = ['idParcelleCulture' => '', 'dateObservation' => date('Y-m-d'), 'description' => '', 'symptomes' => ''];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie($_POST);
            [$errors, $culture] = $this->csrfOk($_POST)
                ? $this->valider($old, $_FILES['photo'] ?? null, null)
                : [['Jeton de sécurité invalide. Veuillez réessayer.'], null];
            if (!$errors) {
                $photo = PhotoUpload::fourni($_FILES['photo'] ?? null) ? PhotoUpload::enregistrer($_FILES['photo']) : null;
                // Le statut n'est jamais saisi : la colonne prend sa valeur par défaut « en_attente ».
                $this->db->prepare(
                    'INSERT INTO observations (dateObservation, description, photo, symptomes, idParcelleCulture, idUtilisateur)
                     VALUES (:d, :de, :ph, :s, :pc, :u)'
                )->execute([
                    'd' => $old['dateObservation'], 'de' => $old['description'], 'ph' => $photo, 's' => $old['symptomes'],
                    'pc' => $culture['id'], 'u' => $culture['proprietaire_id'],
                ]);
                $id = (int) $this->db->lastInsertId();
                $this->audit('observation_create', 'observation #' . $id);
                flash('success', 'Observation enregistrée. Un spécialiste pourra vous conseiller.');
                redirect('observation_show', ['id' => $id]);
            }
        }
        $this->formulaire(null, $old, $errors);
    }

    // ---------------------------------------------------------------- UPDATE
    public function edit(): void
    {
        $o = $this->observationOr404((int) ($_GET['id'] ?? 0));
        $this->exigerDroitModification($o);
        $old = [
            'idParcelleCulture' => (string) $o->getIdParcelleCulture(), 'dateObservation' => $o->getDateObservation(),
            'description' => $o->getDescription(), 'symptomes' => $o->getSymptomes(),
        ];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie($_POST);
            [$errors, $culture] = $this->csrfOk($_POST)
                ? $this->valider($old, $_FILES['photo'] ?? null, $o)
                : [['Jeton de sécurité invalide. Veuillez réessayer.'], null];
            if (!$errors) {
                $photo = $o->getPhoto();
                if (PhotoUpload::fourni($_FILES['photo'] ?? null)) {
                    $photo = PhotoUpload::enregistrer($_FILES['photo']);
                } elseif (isset($_POST['supprimer_photo'])) {
                    $photo = null;
                }
                $this->db->prepare(
                    'UPDATE observations SET dateObservation = :d, description = :de, photo = :ph, symptomes = :s,
                            idParcelleCulture = :pc, idUtilisateur = :u WHERE idObservation = :id'
                )->execute([
                    'd' => $old['dateObservation'], 'de' => $old['description'], 'ph' => $photo, 's' => $old['symptomes'],
                    'pc' => $culture['id'], 'u' => $culture['proprietaire_id'], 'id' => $o->getIdObservation(),
                ]);
                if ($photo !== $o->getPhoto()) {
                    PhotoUpload::supprimer($o->getPhoto());
                }
                $this->audit('observation_update', 'observation #' . $o->getIdObservation());
                flash('success', 'Observation mise à jour.');
                redirect('observation_show', ['id' => $o->getIdObservation()]);
            }
        }
        $this->formulaire($o, $old, $errors);
    }

    // ---------------------------------------------------------------- DELETE
    public function delete(): void
    {
        $this->exigerPost('observations');
        $o = $this->observationOr404((int) ($_POST['id'] ?? 0));
        $this->exigerDroitModification($o);
        // Les conseils liés sont supprimés par la clé étrangère (ON DELETE CASCADE).
        $this->db->prepare('DELETE FROM observations WHERE idObservation = :id')->execute(['id' => $o->getIdObservation()]);
        PhotoUpload::supprimer($o->getPhoto());
        $this->audit('observation_delete', 'observation #' . $o->getIdObservation());
        flash('success', 'Observation supprimée.');
        redirect('observations');
    }

    // ---------------------------------------------------------------- Cycle de vie
    public function close(): void
    {
        $this->exigerPost('observations');
        $o = $this->observationOr404((int) ($_POST['id'] ?? 0));
        if (!$o->peutEtreCloturee()) {
            flash('error', 'Seule une observation ayant reçu au moins un conseil peut être clôturée.');
        } else {
            $this->db->prepare("UPDATE observations SET statut = 'cloturee' WHERE idObservation = :id")
                ->execute(['id' => $o->getIdObservation()]);
            $this->audit('observation_close', 'observation #' . $o->getIdObservation());
            flash('success', 'Observation clôturée.');
        }
        redirect('observation_show', ['id' => $o->getIdObservation()]);
    }

    public function reopen(): void
    {
        $this->exigerPost('observations');
        $o = $this->observationOr404((int) ($_POST['id'] ?? 0));
        if ($o->getStatut() === 'cloturee') {
            $this->db->prepare("UPDATE observations SET statut = 'en_attente' WHERE idObservation = :id")
                ->execute(['id' => $o->getIdObservation()]);
            $this->synchroniserStatut($o->getIdObservation());
            $this->audit('observation_reopen', 'observation #' . $o->getIdObservation());
            flash('success', 'Observation rouverte.');
        }
        redirect('observation_show', ['id' => $o->getIdObservation()]);
    }

    // ---------------------------------------------------------------- Outils
    private function exigerDroitModification(ObservationModel $o): void
    {
        if (!self::can('observations.manage_all') && !$o->modifiableParAgriculteur()) {
            flash('error', 'Cette observation a déjà été traitée : elle ne peut plus être modifiée ni supprimée.');
            redirect('observation_show', ['id' => $o->getIdObservation()]);
        }
    }

    /** Cultures proposées : celles « en cours » (les siennes pour un agriculteur) + la culture actuelle. */
    private function culturesDisponibles(?int $actuelle = null): array
    {
        $sql = "SELECT pc.id, pc.date_semis, c.nom AS culture_nom, p.nom AS parcelle_nom, e.nom AS exploitation_nom,
                       e.user_id AS proprietaire_id,
                       COALESCE(NULLIF(TRIM(CONCAT_WS(' ', u.prenom, u.nom)), ''), u.username) AS proprietaire_nom
                FROM parcelle_cultures pc
                JOIN cultures c      ON c.id = pc.culture_id
                JOIN parcelles p     ON p.id = pc.parcelle_id
                JOIN exploitations e ON e.id = p.exploitation_id
                JOIN users u         ON u.id = e.user_id
                WHERE (pc.statut = 'en_cours' OR pc.id = :actuelle)";
        $params = ['actuelle' => $actuelle ?? 0];
        if (!self::can('observations.manage_all')) {
            $sql .= ' AND e.user_id = :moi';
            $params['moi'] = self::currentUserId();
        }
        $st = $this->db->prepare($sql . ' ORDER BY e.nom, p.nom, c.nom');
        $st->execute($params);
        return $st->fetchAll();
    }

    private function saisie(array $p): array
    {
        return [
            'idParcelleCulture' => $this->texte($p, 'idParcelleCulture'), 'dateObservation' => $this->texte($p, 'dateObservation'),
            'description' => $this->texte($p, 'description'), 'symptomes' => $this->texte($p, 'symptomes'),
        ];
    }

    /**
     * Contrôle de saisie + règles métiers (côté serveur).
     * @return array{0: string[], 1: ?array} [erreurs, culture choisie]
     */
    private function valider(array $d, ?array $photo, ?ObservationModel $existante): array
    {
        $erreurs = [];
        // La culture doit exister, être « en cours » et appartenir à l'agriculteur.
        $culture = null;
        foreach ($this->culturesDisponibles($existante?->getIdParcelleCulture()) as $c) {
            if ($d['idParcelleCulture'] === (string) $c['id']) {
                $culture = $c;
            }
        }
        if ($culture === null) {
            $erreurs[] = 'Veuillez choisir une de vos cultures en cours.';
        }
        // Cohérence de la date.
        $date = $d['dateObservation'];
        if (!ObservationModel::dateExiste($date)) {
            $erreurs[] = 'Date d\'observation invalide (format AAAA-MM-JJ).';
        } elseif ($date > date('Y-m-d')) {
            $erreurs[] = 'La date d\'observation ne peut pas être dans le futur.';
        } elseif ($culture !== null && $date < $culture['date_semis']) {
            $erreurs[] = 'La date d\'observation ne peut pas précéder le semis (' . $culture['date_semis'] . ').';
        } elseif ($existante !== null && $existante->getNbConseils() > 0) {
            $st = $this->db->prepare('SELECT DATE(MIN(dateConseil)) FROM conseils WHERE idObservation = :id');
            $st->execute(['id' => $existante->getIdObservation()]);
            $premier = (string) $st->fetchColumn();
            if ($date > $premier) {
                $erreurs[] = 'La date d\'observation ne peut pas dépasser celle du premier conseil (' . $premier . ').';
            }
        }
        $erreurs[] = $this->controlerTexte($d['description'], 'Description', 10, 1000);
        $erreurs[] = $this->controlerTexte($d['symptomes'], 'Symptômes', 5, 500);
        $erreurs = array_merge(array_values(array_filter($erreurs)), PhotoUpload::valider($photo));

        // Pas deux fois la même observation (même culture, même jour, mêmes symptômes).
        if (!$erreurs) {
            $st = $this->db->prepare(
                'SELECT 1 FROM observations WHERE idParcelleCulture = :pc AND dateObservation = :d AND symptomes = :s AND idObservation <> :id LIMIT 1'
            );
            $st->execute(['pc' => $culture['id'], 'd' => $date, 's' => $d['symptomes'], 'id' => $existante?->getIdObservation() ?? 0]);
            if ($st->fetchColumn()) {
                $erreurs[] = 'Cette observation a déjà été déclarée pour cette culture à cette date.';
            }
        }
        return [$erreurs, $culture];
    }

    private function formulaire(?ObservationModel $o, array $old, array $errors): void
    {
        $this->render('observations/form', [
            'title' => $o ? 'Modifier l\'observation' : 'Nouvelle observation', 'o' => $o, 'old' => $old, 'errors' => $errors,
            'cultures' => $this->culturesDisponibles($o?->getIdParcelleCulture()),
        ], 'app');
    }
}
