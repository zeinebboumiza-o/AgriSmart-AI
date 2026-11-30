<?php

require_once __DIR__ . '/BaseController.php';

class NotificationController extends BaseController
{
    private const TYPES = ['irrigation', 'meteo', 'diagnostic', 'systeme', 'finance'];
    private const PER_PAGE = 10;

    public function index(): void
    {
        $g = $_GET;
        $filter = is_string($g['filter'] ?? null) && $g['filter'] === 'unread' ? 'unread' : 'all';
        $type = is_string($g['type'] ?? null) && in_array($g['type'], self::TYPES, true) ? $g['type'] : '';
        $c = ['user_id = :u'];
        $p = ['u' => self::currentUserId()];
        if ($filter === 'unread') { $c[] = 'lu = 0'; }
        if ($type !== '') { $c[] = 'type = :t'; $p['t'] = $type; }
        $where = 'WHERE ' . implode(' AND ', $c);

        $st = $this->db->prepare("SELECT COUNT(*) FROM notifications $where");
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($g['page'] ?? 1)), $pages);

        $st = $this->db->prepare("SELECT * FROM notifications $where ORDER BY id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE));
        $st->execute($p);

        $this->render('notifications/index', [
            'title' => 'Notifications', 'items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filter' => $filter, 'type' => $type, 'types' => self::TYPES,
            'query' => array_filter(['filter' => $filter === 'unread' ? 'unread' : '', 'type' => $type]),
        ], 'app');
    }

    /** Marque une notification comme lue puis ouvre son lien interne (s'il existe et est valide). */
    public function read(): void
    {
        $this->guardPost();
        $id = (int) ($_POST['id'] ?? 0);
        $st = $this->db->prepare('SELECT lien FROM notifications WHERE id = :id AND user_id = :u LIMIT 1');
        $st->execute(['id' => $id, 'u' => self::currentUserId()]);
        $row = $st->fetch();
        if ($row) {
            $this->db->prepare('UPDATE notifications SET lu = 1 WHERE id = :id AND user_id = :u')
                ->execute(['id' => $id, 'u' => self::currentUserId()]);
            // Redirection uniquement vers une action interne existante (jamais d'URL externe : pas de redirection ouverte).
            if (!empty($row['lien']) && preg_match('/^[a-z_]{2,40}$/', (string) $row['lien']) && route_exists((string) $row['lien'])) {
                redirect((string) $row['lien']);
            }
        }
        redirect('notifications');
    }

    public function readAll(): void
    {
        $this->guardPost();
        $this->db->prepare('UPDATE notifications SET lu = 1 WHERE user_id = :u AND lu = 0')->execute(['u' => self::currentUserId()]);
        flash('success', 'Toutes les notifications sont marquées comme lues.');
        redirect('notifications');
    }

    public function delete(): void
    {
        $this->guardPost();
        $this->db->prepare('DELETE FROM notifications WHERE id = :id AND user_id = :u')
            ->execute(['id' => (int) ($_POST['id'] ?? 0), 'u' => self::currentUserId()]);
        redirect('notifications');
    }

    private function guardPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('notifications');
        }
        if (!$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('notifications');
        }
    }
}
