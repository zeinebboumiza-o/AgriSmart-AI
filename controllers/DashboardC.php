<?php
require_once __DIR__ . '/../core/BaseController.php';

class DashboardC extends BaseController
{
    private function scalar(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function num(string $sql, array $params = []): float
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }

    private function rows(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function monthly(string $sql, array $months, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute(['f' => array_key_first($months) . '-01'] + $params);
        $raw = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map(fn($k) => (float) ($raw[$k] ?? 0), array_keys($months));
    }

    public function farmer(): void
    {
        $uid = self::currentUserId();
        $u = ['u' => $uid];
        $stats = [
            'exploitations' => $this->scalar('SELECT COUNT(*) FROM exploitations WHERE user_id = :u', $u),
            'parcelles' => $this->scalar('SELECT COUNT(*) FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id WHERE e.user_id = :u', $u),
            'surface' => $this->num('SELECT COALESCE(SUM(p.surface_ha),0) FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id WHERE e.user_id = :u', $u),
            'surface_declaree' => $this->num('SELECT COALESCE(SUM(superficie_ha),0) FROM exploitations WHERE user_id = :u', $u),
            'demandes' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE agriculteur_id = :u AND statut IN ('en_attente','en_cours')", $u),
            'reponses' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE agriculteur_id = :u AND statut = 'repondue'", $u),
        ];
        $exploitations = $this->rows(
            'SELECT e.id, e.nom, e.gouvernorat, e.localite, e.superficie_ha,
                    (SELECT COUNT(*) FROM parcelles p WHERE p.exploitation_id = e.id) AS nb_parcelles
             FROM exploitations e WHERE e.user_id = :u ORDER BY e.superficie_ha DESC, e.id DESC LIMIT 6', $u);
        $months = last_months(6);
        $irrigation = $this->monthly(
            "SELECT DATE_FORMAT(i.date_irrigation,'%Y-%m') m, SUM(i.volume_m3) FROM irrigations i
             JOIN parcelles p ON p.id = i.parcelle_id JOIN exploitations e ON e.id = p.exploitation_id
             WHERE e.user_id = :u AND i.type = 'realisee' AND i.date_irrigation >= :f GROUP BY m", $months, $u);
        $alertes = $this->rows(
            'SELECT a.type, a.niveau, a.message, a.date_alerte, e.nom AS exploitation FROM alertes_meteo a
             JOIN exploitations e ON e.id = a.exploitation_id WHERE e.user_id = :u AND a.date_alerte >= :d
             ORDER BY a.date_alerte DESC LIMIT 4', $u + ['d' => date('Y-m-d', strtotime('-7 days'))]);
        $notifs = $this->rows('SELECT type, titre, message, created_at, lu FROM notifications WHERE user_id = :u ORDER BY id DESC LIMIT 5', $u);
        $consultations = $this->rows(
            'SELECT c.id, c.sujet, c.statut, c.created_at, s.prenom AS sp_prenom, s.nom AS sp_nom FROM consultations c
             LEFT JOIN users s ON s.id = c.specialiste_id WHERE c.agriculteur_id = :u ORDER BY c.id DESC LIMIT 3', $u);
        $experts = $this->scalar("SELECT COUNT(*) FROM users u JOIN specialiste_profils sp ON sp.user_id = u.id WHERE u.role='specialiste' AND u.statut='actif' AND sp.disponible = 1");
        $this->render('front/dashboard', [
            'title' => 'Mon exploitation', 'stats' => $stats, 'space' => 'farmer', 'exploitations' => $exploitations,
            'notifs' => $notifs, 'alertes' => $alertes, 'consultations' => $consultations, 'experts' => $experts,
            'months' => array_values($months), 'irrigation' => $irrigation,
        ], 'app');
    }

    public function admin(): void
    {
        $month0 = date('Y-m-01 00:00:00');
        $d30 = date('Y-m-d H:i:s', strtotime('-30 days'));
        $stats = [
            'users' => $this->scalar('SELECT COUNT(*) FROM users'),
            'users_new' => $this->scalar('SELECT COUNT(*) FROM users WHERE created_at >= :d', ['d' => $month0]),
            'agriculteurs' => $this->scalar("SELECT COUNT(*) FROM users WHERE role='agriculteur'"),
            'specialistes' => $this->scalar("SELECT COUNT(*) FROM users WHERE role='specialiste' AND statut='actif'"),
            'experts_attente' => $this->scalar("SELECT COUNT(*) FROM users WHERE role='specialiste' AND statut='suspendu' AND last_login_at IS NULL"),
            'admins' => $this->scalar("SELECT COUNT(*) FROM users WHERE role='admin'"),
            'suspendus' => $this->scalar("SELECT COUNT(*) FROM users WHERE statut='suspendu'"),
            'exploitations' => $this->scalar('SELECT COUNT(*) FROM exploitations'),
            'exploitations_new' => $this->scalar('SELECT COUNT(*) FROM exploitations WHERE created_at >= :d', ['d' => $d30]),
            'surface' => $this->num('SELECT COALESCE(SUM(superficie_ha),0) FROM exploitations'),
            'parcelles' => $this->scalar('SELECT COUNT(*) FROM parcelles'),
            'diagnostics' => $this->scalar('SELECT COUNT(*) FROM diagnostics'),
            'cons_attente' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE statut = 'en_attente'"),
            'cons_total' => $this->scalar('SELECT COUNT(*) FROM consultations'),
        ];
        $months = last_months(6);
        $activity = [
            ['name' => 'Inscriptions', 'color' => '#245a33', 'values' => $this->monthly("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM users WHERE created_at >= :f GROUP BY m", $months)],
            ['name' => 'Connexions', 'color' => '#a5c56b', 'values' => $this->monthly("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM audit_log WHERE action = 'login' AND created_at >= :f GROUP BY m", $months)],
            ['name' => 'Demandes d\'avis', 'color' => '#e6a91f', 'values' => $this->monthly("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM consultations WHERE created_at >= :f GROUP BY m", $months)],
        ];

        $cultures = $this->db->query("SELECT c.categorie, COUNT(*) n FROM parcelle_cultures pc JOIN cultures c ON c.id = pc.culture_id WHERE pc.statut = 'en_cours' GROUP BY c.categorie ORDER BY n DESC")->fetchAll(PDO::FETCH_KEY_PAIR);
        if ($cultures) {
            $repartition = ['title' => 'Répartition des cultures', 'center' => 'cultures', 'data' => array_combine(array_map('ucfirst', array_keys($cultures)), array_map('intval', $cultures))];
        } else {
            $byGov = $this->db->query('SELECT gouvernorat, COUNT(*) n FROM exploitations GROUP BY gouvernorat ORDER BY n DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
            $top = array_slice($byGov, 0, 4, true);
            if (count($byGov) > 4) { $top['Autres'] = array_sum(array_slice($byGov, 4)); }
            $repartition = ['title' => 'Exploitations par gouvernorat', 'center' => 'exploitations', 'data' => array_map('intval', $top)];
        }
        $recent = $this->db->query('SELECT id, username, email, prenom, nom, role, statut, gouvernorat, created_at, last_login_at FROM users ORDER BY id DESC LIMIT 6')->fetchAll();
        $audit = $this->db->query('SELECT l.action, l.cible, l.created_at, u.username, u.role FROM audit_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 7')->fetchAll();
        $notifs = $this->rows('SELECT type, titre, message, created_at, lu FROM notifications WHERE user_id = :u ORDER BY id DESC LIMIT 4', ['u' => self::currentUserId()]);
        $byRegion = $this->db->query("SELECT COALESCE(NULLIF(gouvernorat,''),'N/R') g, COUNT(*) n FROM users WHERE role='agriculteur' GROUP BY g ORDER BY n DESC LIMIT 6")->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->render('admin/dashboard', [
            'title' => 'Tableau de bord', 'stats' => $stats, 'recent' => $recent, 'byRegion' => $byRegion, 'space' => 'admin',
            'months' => array_values($months), 'activity' => $activity, 'repartition' => $repartition, 'audit' => $audit, 'notifs' => $notifs,
        ], 'app');
    }

    public function specialist(): void
    {
        $me = self::currentUserId();
        $m = ['me' => $me];
        $stats = [
            'attente' => $this->scalar("SELECT COUNT(*) FROM diagnostics WHERE statut = 'avis_demande'"),
            'valides' => $this->scalar("SELECT COUNT(*) FROM diagnostics WHERE specialiste_id = :u AND statut IN ('valide','corrige')", ['u' => $me]),
            'total' => $this->scalar('SELECT COUNT(*) FROM diagnostics'),
            'ouvertes' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE statut = 'en_attente' AND (specialiste_id IS NULL OR specialiste_id = :me)", $m),
            'en_cours' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE statut = 'en_cours' AND specialiste_id = :me", $m),
            'repondues' => $this->scalar("SELECT COUNT(*) FROM consultations WHERE statut IN ('repondue','cloturee') AND specialiste_id = :me", $m),
            'suivis' => $this->scalar('SELECT COUNT(DISTINCT agriculteur_id) FROM consultations WHERE specialiste_id = :me', $m),
        ];
        $stats['agriculteurs'] = $this->scalar("SELECT COUNT(*) FROM users WHERE role='agriculteur' AND statut='actif'");
        $stats['exploitations'] = $this->scalar('SELECT COUNT(*) FROM exploitations');
        $months = last_months(6);
        $activity = [
            ['name' => 'Réponses envoyées', 'color' => '#245a33', 'values' => $this->monthly("SELECT DATE_FORMAT(repondue_le,'%Y-%m') m, COUNT(*) FROM consultations WHERE specialiste_id = :me AND repondue_le >= :f GROUP BY m", $months, $m)],
            ['name' => 'Demandes reçues', 'color' => '#e6a91f', 'values' => $this->monthly("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) FROM consultations WHERE (specialiste_id = :me OR specialiste_id IS NULL) AND created_at >= :f GROUP BY m", $months, $m)],
        ];
        $byCat = [];
        foreach ($this->rows('SELECT categorie, COUNT(*) n FROM consultations WHERE specialiste_id = :me GROUP BY categorie ORDER BY n DESC', $m) as $r) {
            $byCat[consultation_categories()[$r['categorie']] ?? $r['categorie']] = (int) $r['n'];
        }
        $queue = $this->rows(
            "SELECT c.id, c.sujet, c.categorie, c.priorite, c.statut, c.created_at, c.specialiste_id, u.prenom, u.nom, u.username, u.gouvernorat, e.nom AS exploitation_nom
             FROM consultations c JOIN users u ON u.id = c.agriculteur_id LEFT JOIN exploitations e ON e.id = c.exploitation_id
             WHERE c.statut IN ('en_attente','en_cours') AND (c.specialiste_id IS NULL OR c.specialiste_id = :me)
             ORDER BY (c.priorite = 'urgente') DESC, c.id DESC LIMIT 5", $m);
        $notifs = $this->rows('SELECT type, titre, message, created_at, lu FROM notifications WHERE user_id = :u ORDER BY id DESC LIMIT 4', ['u' => $me]);
        $profil = $this->db->prepare('SELECT specialite, annees_experience, zone_gouvernorat, disponible FROM specialiste_profils WHERE user_id = :u');
        $profil->execute(['u' => $me]);
        $this->render('admin/specialist', [
            'title' => 'Espace expert', 'stats' => $stats, 'space' => 'specialist', 'profil' => $profil->fetch() ?: null,
            'months' => array_values($months), 'activity' => $activity, 'byCat' => $byCat, 'queue' => $queue, 'notifs' => $notifs,
        ], 'app');
    }
}
