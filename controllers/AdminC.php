<?php
require_once __DIR__ . '/../core/BaseController.php';

class AdminC extends BaseController
{
    private const PER_PAGE = 15;

    private function scalar(string $sql, array $p = []): float
    {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (float) $st->fetchColumn();
    }

    private function s(string $k): string
    {
        return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
    }

    private function like(string $q): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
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

    public function exploitations(): void
    {
        $f = [
            'q' => substr($this->s('q'), 0, 100),
            'gouvernorat' => in_array($this->s('gouvernorat'), tn_governorates(), true) ? $this->s('gouvernorat') : '',
            'sort' => in_array($this->s('sort'), ['nom', 'superficie', 'recent'], true) ? $this->s('sort') : 'recent',
        ];
        $c = ['1=1'];
        $p = [];
        if ($f['q'] !== '') {
            $l = $this->like($f['q']);
            $c[] = '(e.nom LIKE :q1 OR e.localite LIKE :q2 OR u.nom LIKE :q3 OR u.prenom LIKE :q4 OR u.username LIKE :q5)';
            $p += ['q1' => $l, 'q2' => $l, 'q3' => $l, 'q4' => $l, 'q5' => $l];
        }
        if ($f['gouvernorat'] !== '') { $c[] = 'e.gouvernorat = :g'; $p['g'] = $f['gouvernorat']; }
        $where = implode(' AND ', $c);
        $from = "FROM exploitations e JOIN users u ON u.id = e.user_id WHERE $where";
        $st = $this->db->prepare("SELECT COUNT(*), COALESCE(SUM(e.superficie_ha),0) $from");
        $st->execute($p);
        [$total, $surface] = $st->fetch(PDO::FETCH_NUM);
        $total = (int) $total;
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $order = ['nom' => 'e.nom ASC', 'superficie' => 'e.superficie_ha DESC', 'recent' => 'e.id DESC'][$f['sort']];
        $st = $this->db->prepare(
            "SELECT e.id, e.nom, e.gouvernorat, e.localite, e.superficie_ha, e.created_at, u.id AS owner_id, u.prenom, u.nom AS owner_nom, u.username,
                    (SELECT COUNT(*) FROM parcelles pc WHERE pc.exploitation_id = e.id) AS nb_parcelles
             $from ORDER BY $order LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $st->execute($p);
        $byGov = $this->db->query('SELECT gouvernorat, COUNT(*) n FROM exploitations GROUP BY gouvernorat ORDER BY n DESC LIMIT 6')->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->render('admin/exploitations', [
            'title' => 'Gestion des exploitations', 'space' => 'admin', 'rows' => $st->fetchAll(), 'total' => $total,
            'surface' => (float) $surface, 'page' => $page, 'pages' => $pages, 'filters' => $f, 'query' => array_filter($f + ['sort' => '']),
            'govs' => tn_governorates(), 'byGov' => $byGov,
            'farmers' => (int) $this->scalar('SELECT COUNT(DISTINCT user_id) FROM exploitations'),
        ], 'app');
    }

    public function exploitation(): void
    {
        $st = $this->db->prepare(
            'SELECT e.*, u.id AS owner_id, u.username, u.prenom, u.nom AS owner_nom, u.email, u.telephone, u.statut
             FROM exploitations e JOIN users u ON u.id = e.user_id WHERE e.id = :id LIMIT 1'
        );
        $st->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $x = $st->fetch();
        if (!$x) {
            http_response_code(404);
            die('404 - Exploitation introuvable');
        }
        $st = $this->db->prepare('SELECT nom, surface_ha, type_sol, source_eau, methode_irrigation, statut FROM parcelles WHERE exploitation_id = :id ORDER BY nom');
        $st->execute(['id' => $x['id']]);
        $parcelles = $st->fetchAll();
        $st = $this->db->prepare('SELECT id, sujet, statut, created_at FROM consultations WHERE exploitation_id = :id ORDER BY id DESC LIMIT 10');
        $st->execute(['id' => $x['id']]);
        $this->render('admin/exploitation', [
            'title' => $x['nom'], 'space' => 'admin', 'x' => $x, 'parcelles' => $parcelles, 'consultations' => $st->fetchAll(),
        ], 'app');
    }

    public function experts(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePostCsrf();
            $id = (int) ($_POST['id'] ?? 0);
            $u = $this->findUserById($id);
            if ($u && $u->getRole() === 'specialiste' && !$u->isActive() && ($_POST['op'] ?? '') === 'approve') {
                $this->db->prepare("UPDATE users SET statut = 'actif' WHERE id = :id")->execute(['id' => $id]);
                $this->db->prepare('UPDATE specialiste_profils SET disponible = 1 WHERE user_id = :id')->execute(['id' => $id]);
                $this->notify($id, 'systeme', 'Votre compte expert est validé', 'Bienvenue sur AgriSmart AI : vous pouvez désormais répondre aux demandes des agriculteurs.', 'specialist');
                $this->audit('expert_approve', $u->getUsername());
                flash('success', 'Compte expert « ' . $u->getUsername() . ' » validé et activé.');
            } else {
                flash('error', 'Action impossible sur ce compte.');
            }
            redirect('admin_experts', array_filter(['tab' => is_string($_POST['tab'] ?? null) ? $_POST['tab'] : '']));
        }
        $tab = in_array($this->s('tab'), ['attente', 'actifs', 'suspendus'], true) ? $this->s('tab') : '';
        $q = substr($this->s('q'), 0, 100);
        $c = ["u.role = 'specialiste'"];
        $p = [];
        if ($tab === 'attente') { $c[] = "u.statut = 'suspendu' AND u.last_login_at IS NULL"; }
        if ($tab === 'actifs') { $c[] = "u.statut = 'actif'"; }
        if ($tab === 'suspendus') { $c[] = "u.statut = 'suspendu' AND u.last_login_at IS NOT NULL"; }
        if ($q !== '') {
            $l = $this->like($q);
            $c[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.username LIKE :q3 OR sp.specialite LIKE :q4)';
            $p += ['q1' => $l, 'q2' => $l, 'q3' => $l, 'q4' => $l];
        }
        $st = $this->db->prepare(
            'SELECT u.id, u.username, u.email, u.prenom, u.nom, u.statut, u.last_login_at, u.created_at,
                    sp.specialite, sp.annees_experience, sp.zone_gouvernorat, sp.disponible,
                    (SELECT COUNT(*) FROM consultations c WHERE c.specialiste_id = u.id) AS nb_consult,
                    (SELECT COUNT(*) FROM consultations c2 WHERE c2.specialiste_id = u.id AND c2.statut IN (\'repondue\',\'cloturee\')) AS nb_repondues
             FROM users u LEFT JOIN specialiste_profils sp ON sp.user_id = u.id
             WHERE ' . implode(' AND ', $c) . ' ORDER BY (u.statut = \'suspendu\' AND u.last_login_at IS NULL) DESC, u.id DESC LIMIT 200'
        );
        $st->execute($p);
        $this->render('admin/experts', [
            'title' => 'Gestion des experts', 'space' => 'admin', 'rows' => $st->fetchAll(), 'tab' => $tab, 'q' => $q,
            'counts' => [
                'total' => (int) $this->scalar("SELECT COUNT(*) FROM users WHERE role = 'specialiste'"),
                'actifs' => (int) $this->scalar("SELECT COUNT(*) FROM users WHERE role = 'specialiste' AND statut = 'actif'"),
                'attente' => (int) $this->scalar("SELECT COUNT(*) FROM users WHERE role = 'specialiste' AND statut = 'suspendu' AND last_login_at IS NULL"),
                'dispo' => (int) $this->scalar("SELECT COUNT(*) FROM users u JOIN specialiste_profils sp ON sp.user_id = u.id WHERE u.role = 'specialiste' AND u.statut = 'actif' AND sp.disponible = 1"),
            ],
        ], 'app');
    }

    public function consultations(): void
    {
        $statut = in_array($this->s('statut'), ['en_attente', 'en_cours', 'repondue', 'cloturee'], true) ? $this->s('statut') : '';
        $cat = isset(consultation_categories()[$this->s('categorie')]) ? $this->s('categorie') : '';
        $q = substr($this->s('q'), 0, 100);
        $c = ['1=1'];
        $p = [];
        if ($statut !== '') { $c[] = 'c.statut = :s'; $p['s'] = $statut; }
        if ($cat !== '') { $c[] = 'c.categorie = :c'; $p['c'] = $cat; }
        if ($q !== '') { $c[] = 'c.sujet LIKE :q'; $p['q'] = $this->like($q); }
        $where = implode(' AND ', $c);
        $st = $this->db->prepare("SELECT COUNT(*) FROM consultations c WHERE $where");
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $st = $this->db->prepare(
            "SELECT c.id, c.sujet, c.categorie, c.priorite, c.statut, c.created_at, c.repondue_le,
                    a.prenom, a.nom, a.username, s.prenom AS sp_prenom, s.nom AS sp_nom, s.username AS sp_username
             FROM consultations c JOIN users a ON a.id = c.agriculteur_id LEFT JOIN users s ON s.id = c.specialiste_id
             WHERE $where ORDER BY c.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $st->execute($p);
        $counts = $this->db->query('SELECT statut, COUNT(*) FROM consultations GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR)
            + ['en_attente' => 0, 'en_cours' => 0, 'repondue' => 0, 'cloturee' => 0];

        $delays = array_map(fn($r) => (strtotime($r['repondue_le']) - strtotime($r['created_at'])) / 3600,
            $this->db->query('SELECT created_at, repondue_le FROM consultations WHERE repondue_le IS NOT NULL')->fetchAll());
        $this->render('admin/consultations', [
            'title' => 'Demandes & consultations', 'space' => 'admin', 'rows' => $st->fetchAll(), 'total' => $total,
            'page' => $page, 'pages' => $pages, 'statut' => $statut, 'categorie' => $cat, 'q' => $q,
            'query' => array_filter(['statut' => $statut, 'categorie' => $cat, 'q' => $q]), 'counts' => $counts,
            'avgDelay' => $delays ? array_sum($delays) / count($delays) : null,
        ], 'app');
    }

    public function consultation(): void
    {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePostCsrf();
            $sp = (int) ($_POST['specialiste_id'] ?? 0);
            $ok = $this->scalar("SELECT COUNT(*) FROM users WHERE id = :id AND role = 'specialiste' AND statut = 'actif'", ['id' => $sp]) > 0;
            $st = $this->db->prepare("UPDATE consultations SET specialiste_id = :s WHERE id = :id AND statut IN ('en_attente','en_cours')");
            if ($ok && $st->execute(['s' => $sp, 'id' => $id]) && $st->rowCount() === 1) {
                $this->notify($sp, 'systeme', 'Une demande vous a été attribuée', 'Attribuée par l\'administration (demande #' . $id . ').', 'expert_requests');
                $this->audit('consultation_assign', '#' . $id . ' -> ' . $sp);
                flash('success', 'Demande attribuée à l\'expert.');
            } else {
                flash('error', 'Attribution impossible (expert inactif ou demande déjà traitée).');
            }
            redirect('admin_consultation', ['id' => $id]);
        }
        $st = $this->db->prepare(
            'SELECT c.*, a.prenom, a.nom, a.username, a.gouvernorat, s.prenom AS sp_prenom, s.nom AS sp_nom, s.username AS sp_username,
                    e.nom AS exploitation_nom, e.id AS exploitation_ref
             FROM consultations c JOIN users a ON a.id = c.agriculteur_id LEFT JOIN users s ON s.id = c.specialiste_id
             LEFT JOIN exploitations e ON e.id = c.exploitation_id WHERE c.id = :id LIMIT 1'
        );
        $st->execute(['id' => $id]);
        $c = $st->fetch();
        if (!$c) {
            http_response_code(404);
            die('404 - Demande introuvable');
        }
        $experts = $this->db->query("SELECT u.id, u.prenom, u.nom, u.username, sp.specialite FROM users u LEFT JOIN specialiste_profils sp ON sp.user_id = u.id WHERE u.role = 'specialiste' AND u.statut = 'actif' ORDER BY u.nom")->fetchAll();
        $this->render('admin/consultation', ['title' => 'Demande #' . $c['id'], 'space' => 'admin', 'c' => $c, 'experts' => $experts], 'app');
    }

    public function alerts(): void
    {
        $niveau = in_array($this->s('niveau'), ['info', 'attention', 'danger'], true) ? $this->s('niveau') : '';
        $st = $this->db->prepare(
            'SELECT a.*, e.nom AS exploitation_nom, e.gouvernorat, u.prenom, u.nom, u.username
             FROM alertes_meteo a JOIN exploitations e ON e.id = a.exploitation_id JOIN users u ON u.id = e.user_id'
            . ($niveau !== '' ? ' WHERE a.niveau = :n' : '') . ' ORDER BY a.date_alerte DESC, a.id DESC LIMIT 100'
        );
        $st->execute($niveau !== '' ? ['n' => $niveau] : []);
        $sent = $this->db->query(
            "SELECT l.cible, l.created_at, u.username FROM audit_log l LEFT JOIN users u ON u.id = l.user_id
             WHERE l.action = 'notification_broadcast' ORDER BY l.id DESC LIMIT 8"
        )->fetchAll();
        $this->render('admin/alerts', [
            'title' => 'Gestion des alertes', 'space' => 'admin', 'alertes' => $st->fetchAll(), 'niveau' => $niveau, 'sent' => $sent,
            'byLevel' => $this->db->query('SELECT niveau, COUNT(*) FROM alertes_meteo GROUP BY niveau')->fetchAll(PDO::FETCH_KEY_PAIR) + ['info' => 0, 'attention' => 0, 'danger' => 0],
            'unreadAll' => (int) $this->scalar('SELECT COUNT(*) FROM notifications WHERE lu = 0'),
            'old' => $_SESSION['broadcast_old'] ?? [], 'bErrors' => $_SESSION['broadcast_errors'] ?? [],
        ], 'app');
        unset($_SESSION['broadcast_old'], $_SESSION['broadcast_errors']);
    }

    public function broadcast(): void
    {
        $this->requirePostCsrf();
        $t = fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        $d = ['cible' => $t('cible'), 'type' => $t('type'), 'titre' => $t('titre'), 'message' => $t('message')];
        $errors = [];
        if (!in_array($d['cible'], ['tous', 'agriculteur', 'specialiste', 'admin'], true)) { $errors[] = 'Destinataires invalides.'; }
        if (!in_array($d['type'], ['systeme', 'meteo', 'irrigation'], true)) { $errors[] = 'Type invalide.'; }
        if (str_len($d['titre']) < 3 || str_len($d['titre']) > 150) { $errors[] = 'Le titre doit contenir entre 3 et 150 caractères.'; }
        if (str_len($d['message']) > 500) { $errors[] = 'Le message est limité à 500 caractères.'; }
        if ($errors) {
            $_SESSION['broadcast_old'] = $d;
            $_SESSION['broadcast_errors'] = $errors;
            redirect('admin_alerts');
        }
        $sql = "SELECT id FROM users WHERE statut = 'actif'" . ($d['cible'] !== 'tous' ? ' AND role = :r' : '');
        $st = $this->db->prepare($sql);
        $st->execute($d['cible'] !== 'tous' ? ['r' => $d['cible']] : []);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        $this->db->beginTransaction();
        foreach ($ids as $uid) {
            $this->notify((int) $uid, $d['type'], $d['titre'], $d['message'] !== '' ? $d['message'] : null);
        }
        $this->db->commit();
        $label = ['tous' => 'tous les comptes', 'agriculteur' => 'agriculteurs', 'specialiste' => 'experts', 'admin' => 'administrateurs'][$d['cible']];
        $this->audit('notification_broadcast', substr($d['titre'], 0, 80) . ' → ' . $label . ' (' . count($ids) . ')');
        flash('success', 'Notification envoyée à ' . count($ids) . ' compte(s) (' . $label . ').');
        redirect('admin_alerts');
    }

    public function reports(): void
    {
        $months = last_months(12);
        $from = array_key_first($months) . '-01';
        $series = function (string $sql) use ($months, $from): array {
            $st = $this->db->prepare($sql);
            $st->execute(['f' => $from]);
            $raw = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            return array_map(fn($k) => (int) ($raw[$k] ?? 0), array_keys($months));
        };
        $regAgri = $series("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM users WHERE role='agriculteur' AND created_at >= :f GROUP BY m");
        $regSpec = $series("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM users WHERE role='specialiste' AND created_at >= :f GROUP BY m");
        $logins = $series("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM audit_log WHERE action='login' AND created_at >= :f GROUP BY m");
        $cons = $series("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM consultations WHERE created_at >= :f GROUP BY m");
        $surfGov = $this->db->query('SELECT gouvernorat, SUM(superficie_ha) FROM exploitations GROUP BY gouvernorat ORDER BY 2 DESC LIMIT 8')->fetchAll(PDO::FETCH_KEY_PAIR);
        $roles = $this->db->query('SELECT role, COUNT(*) FROM users GROUP BY role')->fetchAll(PDO::FETCH_KEY_PAIR);
        $consCat = $this->db->query('SELECT categorie, COUNT(*) FROM consultations GROUP BY categorie ORDER BY 2 DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
        $actions = $this->db->query('SELECT action, COUNT(*) FROM audit_log GROUP BY action ORDER BY 2 DESC LIMIT 8')->fetchAll(PDO::FETCH_KEY_PAIR);
        $audit = $this->db->query('SELECT l.action, l.cible, l.ip, l.created_at, u.username FROM audit_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 15')->fetchAll();
        $this->render('admin/reports', [
            'title' => 'Rapports & statistiques', 'space' => 'admin', 'months' => array_values($months),
            'regAgri' => $regAgri, 'regSpec' => $regSpec, 'logins' => $logins, 'cons' => $cons,
            'surfGov' => $surfGov, 'roles' => $roles, 'consCat' => $consCat, 'actions' => $actions, 'audit' => $audit,
            'kpi' => [
                'users' => (int) $this->scalar('SELECT COUNT(*) FROM users'),
                'surface' => $this->scalar('SELECT COALESCE(SUM(superficie_ha),0) FROM exploitations'),
                'logins30' => (int) $this->scalar("SELECT COUNT(*) FROM audit_log WHERE action='login' AND created_at >= :d", ['d' => date('Y-m-d H:i:s', strtotime('-30 days'))]),
                'consult' => (int) $this->scalar('SELECT COUNT(*) FROM consultations'),
            ],
        ], 'app');
    }

    public function settings(): void
    {
        $rows = $this->db->query('SELECT cle, valeur, description, statut_valeur FROM parametres ORDER BY cle')->fetchAll();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePostCsrf();
            $in = is_array($_POST['valeurs'] ?? null) ? $_POST['valeurs'] : [];
            $changes = [];
            foreach ($rows as $r) {
                if (!isset($in[$r['cle']]) || !is_string($in[$r['cle']])) { continue; }
                $v = trim($in[$r['cle']]);
                if ($v === (string) $r['valeur']) { continue; }
                if ($v === '' || str_len($v) > 255) { $errors[] = '« ' . $r['cle'] . ' » : valeur obligatoire (255 caractères max.).'; continue; }
                if ($r['cle'] === 'diagnostic_mode' && !in_array($v, ['demo', 'ia'], true)) { $errors[] = '« diagnostic_mode » : demo ou ia.'; continue; }
                if ($r['cle'] !== 'diagnostic_mode' && is_numeric((string) $r['valeur'])) {
                    $num = str_replace(',', '.', $v);
                    if (!is_numeric($num) || (float) $num < 0) { $errors[] = '« ' . $r['cle'] . ' » : nombre positif attendu.'; continue; }
                    if (str_starts_with($r['cle'], 'seuil_') && (float) $num > 1.5) { $errors[] = '« ' . $r['cle'] . ' » : ratio entre 0 et 1,5.'; continue; }
                    $v = $num;
                }
                $changes[$r['cle']] = $v;
            }
            if (!$errors) {
                $st = $this->db->prepare('UPDATE parametres SET valeur = :v WHERE cle = :k');
                foreach ($changes as $k => $v) {
                    $st->execute(['v' => $v, 'k' => $k]);
                    $this->audit('setting_update', $k . ' = ' . substr($v, 0, 60));
                }
                flash('success', $changes ? count($changes) . ' paramètre(s) mis à jour.' : 'Aucune modification.');
                redirect('admin_settings');
            }
        }
        $this->render('admin/settings', ['title' => 'Paramètres de la plateforme', 'space' => 'admin', 'rows' => $rows, 'errors' => $errors], 'app');
    }
}
