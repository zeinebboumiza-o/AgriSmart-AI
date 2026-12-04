<?php
require_once __DIR__ . '/../core/BaseController.php';

class ConsultationC extends BaseController
{
    private const STATUTS = ['en_attente', 'en_cours', 'repondue', 'cloturee'];
    private const PER_PAGE = 12;

    public function farmerIndex(): void
    {
        $uid = self::currentUserId();
        $statut = in_array($_GET['statut'] ?? '', self::STATUTS, true) ? $_GET['statut'] : '';
        $sql = 'SELECT c.*, e.nom AS exploitation_nom, u.prenom AS sp_prenom, u.nom AS sp_nom, u.username AS sp_username
                FROM consultations c
                LEFT JOIN exploitations e ON e.id = c.exploitation_id
                LEFT JOIN users u ON u.id = c.specialiste_id
                WHERE c.agriculteur_id = :u' . ($statut !== '' ? ' AND c.statut = :s' : '') . ' ORDER BY c.id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($statut !== '' ? ['u' => $uid, 's' => $statut] : ['u' => $uid]);
        $this->render('consultations/farmer_index', [
            'title' => 'Mes demandes d\'avis', 'space' => 'farmer', 'rows' => $st->fetchAll(),
            'counts' => $this->countsBy('agriculteur_id = :u', ['u' => $uid]), 'statut' => $statut,
        ], 'app');
    }

    public function farmerCreate(): void
    {
        $uid = self::currentUserId();
        $exploitations = $this->myExploitations($uid);
        $experts = $this->activeExperts();
        $old = [
            'specialiste_id' => (string) (int) ($_GET['expert'] ?? 0), 'exploitation_id' => '', 'categorie' => 'autre',
            'priorite' => 'normale', 'sujet' => '', 'message' => '',
        ];
        if ($old['specialiste_id'] === '0') { $old['specialiste_id'] = ''; }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $t = fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
            $old = [
                'specialiste_id' => $t('specialiste_id'), 'exploitation_id' => $t('exploitation_id'), 'categorie' => $t('categorie'),
                'priorite' => $t('priorite'), 'sujet' => $t('sujet'), 'message' => $t('message'),
            ];
            if (!$this->csrfOk($_POST)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                if (!isset(consultation_categories()[$old['categorie']])) { $errors[] = 'Veuillez choisir une catégorie.'; }
                if (!in_array($old['priorite'], ['normale', 'urgente'], true)) { $errors[] = 'Priorité invalide.'; }
                if (str_len($old['sujet']) < 5 || str_len($old['sujet']) > 150) { $errors[] = 'Le sujet doit contenir entre 5 et 150 caractères.'; }
                if (str_len($old['message']) < 10 || str_len($old['message']) > 3000) { $errors[] = 'Le message doit contenir entre 10 et 3 000 caractères.'; }
                if ($old['exploitation_id'] !== '' && !isset($exploitations[(int) $old['exploitation_id']])) { $errors[] = 'Exploitation invalide.'; }
                if ($old['specialiste_id'] !== '' && !isset($experts[(int) $old['specialiste_id']])) { $errors[] = 'Cet expert n\'est pas disponible.'; }
            }
            if (!$errors) {
                $this->db->prepare(
                    'INSERT INTO consultations (agriculteur_id, specialiste_id, exploitation_id, categorie, priorite, sujet, message)
                     VALUES (:a, :s, :e, :c, :p, :su, :m)'
                )->execute([
                    'a' => $uid, 's' => $old['specialiste_id'] !== '' ? (int) $old['specialiste_id'] : null,
                    'e' => $old['exploitation_id'] !== '' ? (int) $old['exploitation_id'] : null,
                    'c' => $old['categorie'], 'p' => $old['priorite'], 'su' => $old['sujet'], 'm' => $old['message'],
                ]);
                $id = (int) $this->db->lastInsertId();
                $targets = $old['specialiste_id'] !== '' ? [(int) $old['specialiste_id']] : array_keys($experts);
                foreach ($targets as $sp) {
                    $this->notify($sp, 'systeme', ($old['priorite'] === 'urgente' ? 'Demande URGENTE : ' : 'Nouvelle demande : ') . $old['sujet'],
                        'Un agriculteur sollicite votre avis (' . consultation_categories()[$old['categorie']] . ').', 'expert_requests');
                }
                $this->audit('consultation_create', '#' . $id);
                flash('success', 'Votre demande a été envoyée. Vous serez notifié dès qu\'un expert y répondra.');
                redirect('consultation_show', ['id' => $id]);
            }
        }
        $this->render('consultations/farmer_form', [
            'title' => 'Demander l\'avis d\'un expert', 'space' => 'farmer', 'old' => $old, 'errors' => $errors,
            'exploitations' => $exploitations, 'experts' => $experts,
        ], 'app');
    }

    public function farmerShow(): void
    {
        $c = $this->loadFor('c.agriculteur_id = :u', ['u' => self::currentUserId()], (int) ($_GET['id'] ?? 0));
        $this->render('consultations/farmer_show', ['title' => 'Demande #' . $c['id'], 'space' => 'farmer', 'c' => $c], 'app');
    }

    public function farmerClose(): void
    {
        $this->requirePostCsrf();
        $c = $this->loadFor('c.agriculteur_id = :u', ['u' => self::currentUserId()], (int) ($_POST['id'] ?? 0));
        if ($c['statut'] !== 'cloturee') {
            $this->db->prepare("UPDATE consultations SET statut = 'cloturee' WHERE id = :id")->execute(['id' => $c['id']]);
            if ($c['specialiste_id']) {
                $this->notify((int) $c['specialiste_id'], 'systeme', 'Consultation clôturée : ' . $c['sujet'], 'L\'agriculteur a clôturé la demande.', 'expert_history');
            }
            $this->audit('consultation_close', '#' . $c['id']);
            flash('success', 'Demande clôturée. Merci pour votre retour.');
        }
        redirect('consultation_show', ['id' => $c['id']]);
    }

    public function expertIndex(): void
    {
        $me = self::currentUserId();
        $tab = in_array($_GET['tab'] ?? '', ['ouvertes', 'miennes', 'toutes'], true) ? $_GET['tab'] : 'toutes';
        $q = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 100) : '';
        $cat = is_string($_GET['categorie'] ?? null) && isset(consultation_categories()[$_GET['categorie']]) ? $_GET['categorie'] : '';
        $c = ['(c.specialiste_id IS NULL OR c.specialiste_id = :me)'];
        $p = ['me' => $me];
        if ($tab === 'ouvertes') { $c[] = "c.statut = 'en_attente'"; }
        elseif ($tab === 'miennes') { $c[] = "c.specialiste_id = :me2 AND c.statut IN ('en_attente','en_cours')"; $p['me2'] = $me; }
        else { $c[] = "c.statut IN ('en_attente','en_cours')"; }
        if ($q !== '') { $c[] = '(c.sujet LIKE :q1 OR c.message LIKE :q2)'; $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%'; $p += ['q1' => $like, 'q2' => $like]; }
        if ($cat !== '') { $c[] = 'c.categorie = :cat'; $p['cat'] = $cat; }
        $where = implode(' AND ', $c);
        $st = $this->db->prepare("SELECT COUNT(*) FROM consultations c WHERE $where");
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $st = $this->db->prepare(
            "SELECT c.*, u.prenom, u.nom, u.username, u.gouvernorat, e.nom AS exploitation_nom, e.superficie_ha
             FROM consultations c JOIN users u ON u.id = c.agriculteur_id LEFT JOIN exploitations e ON e.id = c.exploitation_id
             WHERE $where ORDER BY (c.priorite = 'urgente') DESC, c.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $st->execute($p);
        $this->render('consultations/expert_index', [
            'title' => 'Demandes des agriculteurs', 'space' => 'specialist', 'rows' => $st->fetchAll(), 'tab' => $tab,
            'q' => $q, 'categorie' => $cat, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'query' => array_filter(['tab' => $tab !== 'toutes' ? $tab : '', 'q' => $q, 'categorie' => $cat]),
            'counts' => [
                'ouvertes' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE statut = 'en_attente' AND (specialiste_id IS NULL OR specialiste_id = :me)", ['me' => $me]),
                'miennes' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE specialiste_id = :me AND statut IN ('en_attente','en_cours')", ['me' => $me]),
            ],
        ], 'app');
    }

    public function expertShow(): void
    {
        $me = self::currentUserId();
        $c = $this->loadFor('(c.specialiste_id IS NULL OR c.specialiste_id = :me)', ['me' => $me], (int) ($_GET['id'] ?? 0));

        $st = $this->db->prepare(
            'SELECT e.id, e.nom, e.gouvernorat, e.localite, e.superficie_ha, e.description,
                    (SELECT COUNT(*) FROM parcelles p WHERE p.exploitation_id = e.id) AS nb_parcelles
             FROM exploitations e WHERE e.user_id = :u ORDER BY e.nom'
        );
        $st->execute(['u' => $c['agriculteur_id']]);
        $farms = $st->fetchAll();
        $st = $this->db->prepare('SELECT COUNT(*) FROM consultations WHERE agriculteur_id = :u AND specialiste_id = :me AND id <> :id');
        $st->execute(['u' => $c['agriculteur_id'], 'me' => $me, 'id' => $c['id']]);
        $this->audit('consultation_view', '#' . $c['id']);
        $this->render('consultations/expert_show', [
            'title' => 'Demande #' . $c['id'], 'space' => 'specialist', 'c' => $c, 'farms' => $farms,
            'previous' => (int) $st->fetchColumn(), 'canAct' => $c['statut'] !== 'cloturee',
        ], 'app');
    }

    public function expertTake(): void
    {
        $this->requirePostCsrf();
        $me = self::currentUserId();
        $c = $this->loadFor('(c.specialiste_id IS NULL OR c.specialiste_id = :me)', ['me' => $me], (int) ($_POST['id'] ?? 0));
        if ($c['statut'] === 'en_attente') {
            $st = $this->db->prepare("UPDATE consultations SET specialiste_id = :me, statut = 'en_cours' WHERE id = :id AND statut = 'en_attente' AND (specialiste_id IS NULL OR specialiste_id = :me2)");
            $st->execute(['me' => $me, 'me2' => $me, 'id' => $c['id']]);
            if ($st->rowCount() === 1) {
                $this->notify((int) $c['agriculteur_id'], 'systeme', 'Un expert a pris en charge votre demande', $c['sujet'], 'consultations');
                $this->audit('consultation_take', '#' . $c['id']);
                flash('success', 'Demande prise en charge : elle apparaît désormais dans « Mes demandes ».');
            } else {
                flash('error', 'Cette demande vient d\'être prise en charge par un autre expert.');
            }
        }
        redirect('expert_request', ['id' => $c['id']]);
    }

    public function expertReply(): void
    {
        $this->requirePostCsrf();
        $me = self::currentUserId();
        $c = $this->loadFor('(c.specialiste_id IS NULL OR c.specialiste_id = :me)', ['me' => $me], (int) ($_POST['id'] ?? 0));
        $rep = is_string($_POST['reponse'] ?? null) ? trim($_POST['reponse']) : '';
        $reco = is_string($_POST['recommandations'] ?? null) ? trim($_POST['recommandations']) : '';
        if ($c['statut'] === 'cloturee') {
            flash('error', 'Cette demande est clôturée.');
        } elseif (str_len($rep) < 10 || str_len($rep) > 5000) {
            flash('error', 'La réponse doit contenir entre 10 et 5 000 caractères.');
            $_SESSION['reply_draft'] = ['id' => $c['id'], 'reponse' => $rep, 'recommandations' => $reco];
        } elseif (str_len($reco) > 3000) {
            flash('error', 'Les recommandations sont limitées à 3 000 caractères.');
            $_SESSION['reply_draft'] = ['id' => $c['id'], 'reponse' => $rep, 'recommandations' => $reco];
        } else {
            $this->db->prepare(
                "UPDATE consultations SET specialiste_id = :me, reponse = :r, recommandations = :rc, statut = 'repondue', repondue_le = NOW()
                 WHERE id = :id AND (specialiste_id IS NULL OR specialiste_id = :me2)"
            )->execute(['me' => $me, 'me2' => $me, 'r' => $rep, 'rc' => $reco !== '' ? $reco : null, 'id' => $c['id']]);
            $this->notify((int) $c['agriculteur_id'], 'systeme', 'Un expert a répondu à votre demande', $c['sujet'], 'consultations');
            $this->audit('consultation_reply', '#' . $c['id']);
            flash('success', 'Votre réponse a été envoyée à l\'agriculteur.');
        }
        redirect('expert_request', ['id' => $c['id']]);
    }

    public function expertHistory(): void
    {
        $me = self::currentUserId();
        $st = $this->db->prepare(
            "SELECT c.*, u.prenom, u.nom, u.username, u.gouvernorat, e.nom AS exploitation_nom
             FROM consultations c JOIN users u ON u.id = c.agriculteur_id LEFT JOIN exploitations e ON e.id = c.exploitation_id
             WHERE c.specialiste_id = :me AND c.statut IN ('repondue','cloturee') ORDER BY c.repondue_le DESC, c.id DESC LIMIT 200"
        );
        $st->execute(['me' => $me]);
        $rows = $st->fetchAll();
        $this->render('consultations/expert_history', [
            'title' => 'Historique des interventions', 'space' => 'specialist', 'rows' => $rows,
            'farmers' => count(array_unique(array_column($rows, 'agriculteur_id'))),
            'byCat' => array_count_values(array_column($rows, 'categorie')),
        ], 'app');
    }

    private function scalar(string $sql, array $p = []): int
    {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    private function countsBy(string $where, array $p): array
    {
        $st = $this->db->prepare("SELECT statut, COUNT(*) n FROM consultations WHERE $where GROUP BY statut");
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys(self::STATUTS, 0);
    }

    private function loadFor(string $cond, array $p, int $id): array
    {
        $st = $this->db->prepare(
            "SELECT c.*, u.prenom, u.nom, u.username, u.gouvernorat,
                    s.prenom AS sp_prenom, s.nom AS sp_nom, s.username AS sp_username, sp.specialite AS sp_specialite,
                    e.nom AS exploitation_nom, e.gouvernorat AS exploitation_gouv, e.localite AS exploitation_localite, e.superficie_ha
             FROM consultations c
             JOIN users u ON u.id = c.agriculteur_id
             LEFT JOIN users s ON s.id = c.specialiste_id
             LEFT JOIN specialiste_profils sp ON sp.user_id = c.specialiste_id
             LEFT JOIN exploitations e ON e.id = c.exploitation_id
             WHERE c.id = :id AND $cond LIMIT 1"
        );
        $st->execute(['id' => $id] + $p);
        $row = $st->fetch();
        if (!$row) {
            http_response_code(404);
            die('404 - Demande introuvable');
        }
        return $row;
    }

    private function myExploitations(int $uid): array
    {
        $st = $this->db->prepare('SELECT id, nom, gouvernorat FROM exploitations WHERE user_id = :u ORDER BY nom');
        $st->execute(['u' => $uid]);
        $out = [];
        foreach ($st->fetchAll() as $r) { $out[(int) $r['id']] = $r; }
        return $out;
    }

    private function activeExperts(): array
    {
        $rows = $this->db->query(
            "SELECT u.id, u.prenom, u.nom, u.username, sp.specialite, sp.zone_gouvernorat
             FROM users u JOIN specialiste_profils sp ON sp.user_id = u.id
             WHERE u.role = 'specialiste' AND u.statut = 'actif' AND sp.disponible = 1 ORDER BY sp.specialite, u.nom"
        )->fetchAll();
        $out = [];
        foreach ($rows as $r) { $out[(int) $r['id']] = $r; }
        return $out;
    }

    private function requirePostCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Méthode non autorisée.');
        }
        if (!$this->csrfOk($_POST)) {
            http_response_code(403);
            die('Jeton de sécurité invalide.');
        }
    }
}
