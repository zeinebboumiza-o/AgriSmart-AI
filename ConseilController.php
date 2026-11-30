<?php

require_once __DIR__ . '/ObservationBaseController.php';

class ConseilController extends ObservationBaseController
{
    private const PER_PAGE = 10;

    
    public function index(): void
    {
        $type = $this->texte($_GET, 'type');
        $f = [
            'q' => substr($this->texte($_GET, 'q'), 0, 100),
            'type' => isset(ConseilModel::TYPES[$type]) ? $type : '',
        ];
        $c = ['1 = 1'];
        $p = [];
        if (!self::can('conseils.manage_all')) {
            // spécialiste : ses conseils ; agriculteur : les conseils reçus sur ses parcelles
            $c[] = self::can('conseils.add') ? 'k.idUtilisateur = :moi' : 'e.user_id = :moi';
            $p['moi'] = self::currentUserId();
        }
        if ($f['q'] !== '') {
            $c[] = '(k.contenu LIKE :q1 OR o.symptomes LIKE :q2 OR c.nom LIKE :q3)';
            $like = $this->motif($f['q']);
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if ($f['type'] !== '') {
            $c[] = 'k.typeConseil = :t';
            $p['t'] = $f['type'];
        }
        $from = ' FROM conseils k
            JOIN observations o       ON o.idObservation = k.idObservation
            JOIN parcelle_cultures pc ON pc.id = o.idParcelleCulture
            JOIN cultures c           ON c.id  = pc.culture_id
            JOIN parcelles p          ON p.id  = pc.parcelle_id
            JOIN exploitations e      ON e.id  = p.exploitation_id
            JOIN users a              ON a.id  = k.idUtilisateur
            WHERE ' . implode(' AND ', $c);

        $st = $this->db->prepare('SELECT COUNT(*)' . $from);
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);

        $st = $this->db->prepare(
            "SELECT k.*, o.symptomes, o.dateObservation, o.statut AS statut_observation, c.nom AS culture_nom, p.nom AS parcelle_nom,
                    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', a.prenom, a.nom)), ''), a.username) AS auteur_nom
             $from ORDER BY k.dateConseil DESC, k.idConseil DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $st->execute($p);

        $this->render('conseils/index', [
            'title' => self::can('conseils.manage_all') ? 'Conseils' : (self::can('conseils.add') ? 'Mes conseils' : 'Conseils reçus'),
            'items' => array_map(fn(array $r) => ConseilModel::fromArray($r), $st->fetchAll()),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f, 'query' => array_filter($f),
        ], 'app');
    }

    // ---------------------------------------------------------------- CREATE
    public function create(): void
    {
        $old = ['idObservation' => (string) (int) ($_GET['observation'] ?? 0), 'typeConseil' => '', 'contenu' => ''];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'idObservation' => $this->texte($_POST, 'idObservation'), 'typeConseil' => $this->texte($_POST, 'typeConseil'),
                'contenu' => $this->texte($_POST, 'contenu'),
            ];
            $errors = $this->csrfOk($_POST) ? $this->valider($old, 0) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $o = $this->observationOr404((int) $old['idObservation']);
                // Transaction : on verrouille l'observation pour qu'elle ne soit pas clôturée pendant l'ajout.
                $this->db->beginTransaction();
                $st = $this->db->prepare('SELECT statut FROM observations WHERE idObservation = :id FOR UPDATE');
                $st->execute(['id' => $o->getIdObservation()]);
                if ($st->fetchColumn() === 'cloturee') {
                    $this->db->rollBack();
                    $errors = ['Cette observation est clôturée : elle n\'accepte plus de conseil.'];
                } else {
                    // La date du conseil est fixée par le serveur : elle ne peut pas être falsifiée.
                    $this->db->prepare(
                        'INSERT INTO conseils (contenu, dateConseil, typeConseil, idObservation, idUtilisateur)
                         VALUES (:c, :d, :t, :o, :u)'
                    )->execute([
                        'c' => $old['contenu'], 'd' => date('Y-m-d H:i:s'), 't' => $old['typeConseil'],
                        'o' => $o->getIdObservation(), 'u' => self::currentUserId(),
                    ]);
                    $this->synchroniserStatut($o->getIdObservation());
                    $this->notify($o->getProprietaireId(), 'diagnostic', 'Nouveau conseil reçu',
                        'Observation n° ' . $o->getIdObservation() . ' (' . $o->getCultureNom() . ').', 'conseils');
                    $this->audit('conseil_create', 'observation #' . $o->getIdObservation());
                    $this->db->commit();
                    flash('success', 'Conseil ajouté. L\'agriculteur a été notifié.');
                    redirect('observation_show', ['id' => $o->getIdObservation()]);
                }
            }
        }
        $this->formulaire(null, $old, $errors);
    }

    // ---------------------------------------------------------------- UPDATE
    public function edit(): void
    {
        $k = $this->conseilGerableOr404((int) ($_GET['id'] ?? 0));
        $old = ['idObservation' => (string) $k->getIdObservation(), 'typeConseil' => $k->getTypeConseil(), 'contenu' => $k->getContenu()];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // L'observation d'un conseil existant ne change pas : on ignore toute valeur envoyée.
            $old['typeConseil'] = $this->texte($_POST, 'typeConseil');
            $old['contenu'] = $this->texte($_POST, 'contenu');
            $errors = $this->csrfOk($_POST) ? $this->valider($old, $k->getIdConseil()) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare('UPDATE conseils SET contenu = :c, typeConseil = :t WHERE idConseil = :id')
                    ->execute(['c' => $old['contenu'], 't' => $old['typeConseil'], 'id' => $k->getIdConseil()]);
                $this->audit('conseil_update', 'conseil #' . $k->getIdConseil());
                flash('success', 'Conseil mis à jour.');
                redirect('observation_show', ['id' => $k->getIdObservation()]);
            }
        }
        $this->formulaire($k, $old, $errors);
    }

    // ---------------------------------------------------------------- DELETE
    public function delete(): void
    {
        $this->exigerPost('conseils');
        $k = $this->conseilGerableOr404((int) ($_POST['id'] ?? 0));
        $this->db->prepare('DELETE FROM conseils WHERE idConseil = :id')->execute(['id' => $k->getIdConseil()]);
        $this->synchroniserStatut($k->getIdObservation());   // plus aucun conseil : retour « en attente »
        $this->audit('conseil_delete', 'conseil #' . $k->getIdConseil());
        flash('success', 'Conseil supprimé.');
        redirect('observation_show', ['id' => $k->getIdObservation()]);
    }

    // ---------------------------------------------------------------- Outils
    /** Conseil que l'utilisateur a le droit de gérer, sur une observation non clôturée. */
    private function conseilGerableOr404(int $id): ConseilModel
    {
        $st = $this->db->prepare(
            'SELECT k.*, o.statut AS statut_observation FROM conseils k
             JOIN observations o ON o.idObservation = k.idObservation WHERE k.idConseil = :id'
        );
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        $k = $row ? ConseilModel::fromArray($row) : null;
        if ($k === null || !$k->gerablePar(self::currentUserId(), self::can('conseils.manage_all'))) {
            $this->introuvable('Conseil introuvable');
        }
        if ($k->getStatutObservation() === 'cloturee') {
            flash('error', 'Observation clôturée : ses conseils ne peuvent plus être modifiés ni supprimés.');
            redirect('observation_show', ['id' => $k->getIdObservation()]);
        }
        return $k;
    }

    /** Contrôle de saisie + règles métiers (côté serveur). @return string[] */
    private function valider(array $d, int $idConseil): array
    {
        $erreurs = [];
        $st = $this->db->prepare('SELECT statut FROM observations WHERE idObservation = :id');
        $st->execute(['id' => ctype_digit($d['idObservation']) ? (int) $d['idObservation'] : 0]);
        $statut = $st->fetchColumn();
        if ($statut === false) {
            $erreurs[] = 'Veuillez choisir une observation existante.';
        } elseif ($statut === 'cloturee') {
            $erreurs[] = 'Cette observation est clôturée : elle n\'accepte plus de conseil.';
        }
        if (!isset(ConseilModel::TYPES[$d['typeConseil']])) {
            $erreurs[] = 'Veuillez choisir un type de conseil.';
        }
        $erreurs[] = $this->controlerTexte($d['contenu'], 'Contenu', 20, 2000);
        $erreurs = array_values(array_filter($erreurs));

        if (!$erreurs) {   // pas deux fois le même conseil sur une observation
            $st = $this->db->prepare('SELECT 1 FROM conseils WHERE idObservation = :o AND contenu = :c AND idConseil <> :id LIMIT 1');
            $st->execute(['o' => (int) $d['idObservation'], 'c' => $d['contenu'], 'id' => $idConseil]);
            if ($st->fetchColumn()) {
                $erreurs[] = 'Ce conseil a déjà été donné pour cette observation.';
            }
        }
        return $erreurs;
    }

    private function formulaire(?ConseilModel $k, array $old, array $errors): void
    {
        $observations = $this->db->query(
            self::SELECT_OBSERVATION . self::FROM_OBSERVATION . " WHERE o.statut <> 'cloturee' ORDER BY o.dateObservation DESC, o.idObservation DESC"
        )->fetchAll();
        $this->render('conseils/form', [
            'title' => $k ? 'Modifier le conseil' : 'Nouveau conseil', 'k' => $k, 'old' => $old, 'errors' => $errors,
            'observations' => array_map(fn(array $r) => ObservationModel::fromArray($r), $observations),
        ], 'app');
    }
}
