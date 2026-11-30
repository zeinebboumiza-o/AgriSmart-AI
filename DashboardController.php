<?php

require_once __DIR__ . '/BaseController.php';

class DashboardController extends BaseController
{
    private function scalar(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Espace agriculteur (Front Office). */
    public function farmer(): void
    {
        $uid = self::currentUserId();
        $stats = [
            'exploitations' => $this->scalar('SELECT COUNT(*) FROM exploitations WHERE user_id = :u', ['u' => $uid]),
            'parcelles' => $this->scalar('SELECT COUNT(*) FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id WHERE e.user_id = :u', ['u' => $uid]),
            'surface' => (float) $this->scalar('SELECT COALESCE(SUM(p.surface_ha),0) FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id WHERE e.user_id = :u', ['u' => $uid]),
        ];
        $st = $this->db->prepare('SELECT id, nom, gouvernorat, superficie_ha FROM exploitations WHERE user_id = :u ORDER BY id DESC LIMIT 4');
        $st->execute(['u' => $uid]);
        $exploitations = $st->fetchAll();
        $st = $this->db->prepare('SELECT titre, message, created_at, lu FROM notifications WHERE user_id = :u ORDER BY id DESC LIMIT 4');
        $st->execute(['u' => $uid]);
        $this->render('front/dashboard', [
            'title' => 'Mon exploitation', 'stats' => $stats, 'space' => 'farmer',
            'exploitations' => $exploitations, 'notifs' => $st->fetchAll(),
        ], 'app');
    }

    /** Back Office administrateur. */
    public function admin(): void
    {
        $stats = [
            'users' => $this->scalar('SELECT COUNT(*) FROM users'),
            'agriculteurs' => $this->scalar("SELECT COUNT(*) FROM users WHERE role='agriculteur'"),
            'specialistes' => $this->scalar("SELECT COUNT(*) FROM users WHERE role='specialiste'"),
            'admins' => $this->scalar("SELECT COUNT(*) FROM users WHERE role='admin'"),
            'suspendus' => $this->scalar("SELECT COUNT(*) FROM users WHERE statut='suspendu'"),
            'exploitations' => $this->scalar('SELECT COUNT(*) FROM exploitations'),
            'parcelles' => $this->scalar('SELECT COUNT(*) FROM parcelles'),
            'diagnostics' => $this->scalar('SELECT COUNT(*) FROM diagnostics'),
        ];
        $recent = $this->db->query('SELECT username, email, role, statut, gouvernorat, created_at FROM users ORDER BY id DESC LIMIT 5')->fetchAll();
        $byRegion = $this->db->query("SELECT COALESCE(NULLIF(gouvernorat,''),'N/R') g, COUNT(*) n FROM users WHERE role='agriculteur' GROUP BY g ORDER BY n DESC LIMIT 6")->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->render('admin/dashboard', ['title' => 'Tableau de bord', 'stats' => $stats, 'recent' => $recent, 'byRegion' => $byRegion, 'space' => 'admin'], 'app');
    }

    /** Espace spécialiste (aucun droit d'administration). */
    public function specialist(): void
    {
        $stats = [
            'attente' => $this->scalar("SELECT COUNT(*) FROM diagnostics WHERE statut = 'avis_demande'"),
            'valides' => $this->scalar("SELECT COUNT(*) FROM diagnostics WHERE specialiste_id = :u AND statut IN ('valide','corrige')", ['u' => self::currentUserId()]),
            'total' => $this->scalar('SELECT COUNT(*) FROM diagnostics'),
        ];
        $stats['agriculteurs'] = $this->scalar("SELECT COUNT(*) FROM users WHERE role='agriculteur' AND statut='actif'");
        $stats['exploitations'] = $this->scalar('SELECT COUNT(*) FROM exploitations');
        $profil = $this->db->prepare('SELECT specialite, zone_gouvernorat, disponible FROM specialiste_profils WHERE user_id = :u');
        $profil->execute(['u' => self::currentUserId()]);
        $this->render('admin/specialist', ['title' => 'Espace spécialiste', 'stats' => $stats, 'space' => 'specialist', 'profil' => $profil->fetch() ?: null], 'app');
    }
}
