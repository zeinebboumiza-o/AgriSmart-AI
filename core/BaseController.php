<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/helpers.php';

abstract class BaseController
{
    protected PDO $db;
    private static array $permCache = [];

    public function __construct()
    {
        $this->db = config::getConnexion();
    }

    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function currentRole(): ?string
    {
        return self::isAuthenticated() ? ($_SESSION['role'] ?? null) : null;
    }

    public static function currentUserId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            redirect('login');
        }
        $stmt = config::getConnexion()->prepare('SELECT role, statut FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => self::currentUserId()]);
        $row = $stmt->fetch();
        if (!$row || $row['statut'] !== 'actif') {
            self::destroySession();
            session_start();
            flash('error', 'Votre session n\'est plus valide ou votre compte est suspendu.');
            redirect('login');
        }
        $_SESSION['role'] = $row['role'];
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireAuth();
        if (!in_array($_SESSION['role'] ?? null, $roles, true)) {
            http_response_code(403);
            die('Accès refusé : vous n\'avez pas les permissions requises.');
        }
    }

    public static function can(string $permission): bool
    {
        if (!self::isAuthenticated()) {
            return false;
        }
        $role = $_SESSION['role'] ?? '';
        if (!isset(self::$permCache[$role])) {
            $stmt = config::getConnexion()->prepare(
                'SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role = :r'
            );
            $stmt->execute(['r' => $role]);
            self::$permCache[$role] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        return in_array($permission, self::$permCache[$role], true);
    }

    public static function requirePermission(string $permission): void
    {
        self::requireAuth();
        if (!self::can($permission)) {
            http_response_code(403);
            die('Accès refusé : permission « ' . htmlspecialchars($permission, ENT_QUOTES, 'UTF-8') . ' » requise.');
        }
    }

    protected static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    protected function csrfOk(array $post): bool
    {
        return $this->verifyCsrfToken($post['csrf_token'] ?? null);
    }

    protected function audit(string $action, ?string $cible = null, ?int $userId = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO audit_log (user_id, action, cible, ip) VALUES (:u, :a, :c, :ip)');
        $stmt->execute([
            'u' => $userId ?? (self::currentUserId() ?: null),
            'a' => $action, 'c' => $cible, 'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    protected function notify(int $userId, string $type, string $titre, ?string $message = null, ?string $lien = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (:u,:t,:ti,:m,:l)');
        $stmt->execute(['u' => $userId, 't' => $type, 'ti' => $titre, 'm' => $message, 'l' => $lien]);
    }

    protected function unreadNotifications(): int
    {
        if (!self::isAuthenticated()) {
            return 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND lu = 0');
        $stmt->execute(['u' => self::currentUserId()]);
        return (int) $stmt->fetchColumn();
    }

    public function findUserById(int $id): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    protected function navBadges(): array
    {
        return $this->navBadgesConsultations() + $this->navBadgesSante();
    }

    private function navBadgesSante(): array
    {
        $role = $_SESSION['role'] ?? '';
        try {
            if ($role === 'specialiste' || $role === 'admin') {
                $n = (int) $this->db->query("SELECT COUNT(*) FROM observations WHERE statut = 'ouverte'")->fetchColumn();
                return [$role === 'admin' ? 'admin_observations' : 'expert_observations' => $n];
            }
            if ($role === 'agriculteur') {
                $st = $this->db->prepare("SELECT COUNT(*) FROM observations WHERE user_id = :u AND statut = 'conseillee'");
                $st->execute(['u' => self::currentUserId()]);
                return ['observations' => (int) $st->fetchColumn()];
            }
        } catch (PDOException $e) {
        }
        return [];
    }

    private function navBadgesConsultations(): array
    {
        $role = $_SESSION['role'] ?? '';
        try {
            if ($role === 'admin') {
                return [
                    'admin_experts' => (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role='specialiste' AND statut='suspendu' AND last_login_at IS NULL")->fetchColumn(),
                    'admin_consultations' => (int) $this->db->query("SELECT COUNT(*) FROM consultations WHERE statut='en_attente'")->fetchColumn(),
                ];
            }
            if ($role === 'specialiste') {
                $st = $this->db->prepare("SELECT COUNT(*) FROM consultations WHERE statut IN ('en_attente','en_cours') AND (specialiste_id IS NULL OR specialiste_id = :u)");
                $st->execute(['u' => self::currentUserId()]);
                return ['expert_requests' => (int) $st->fetchColumn()];
            }
            if ($role === 'agriculteur') {
                $st = $this->db->prepare("SELECT COUNT(*) FROM consultations WHERE agriculteur_id = :u AND statut = 'repondue'");
                $st->execute(['u' => self::currentUserId()]);
                return ['consultations' => (int) $st->fetchColumn()];
            }
        } catch (PDOException $e) {
        }
        return [];
    }

    protected function render(string $view, array $data = [], string $layout = 'public'): void
    {
        $data['csrfToken'] = $this->getCsrfToken();
        $data['flashes']   = flash();
        if ($layout === 'app') {
            $data['currentUser'] = $this->findUserById(self::currentUserId());
            $data['unread']      = $this->unreadNotifications();
            $data['space']       = $data['space'] ?? space_for_role($_SESSION['role'] ?? 'agriculteur');
            $data['navBadges']   = $this->navBadges();
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../views/' . $view . '.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layouts/' . $layout . '.php';
    }
}
