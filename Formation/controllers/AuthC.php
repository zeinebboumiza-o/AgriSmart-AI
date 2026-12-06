<?php
require_once __DIR__ . '/../core/BaseController.php';

/**
 * Authentification locale du module Formations (connexion / déconnexion).
 * Reprend la logique de AuthC d'AgriSmart AI : CSRF, limitation des échecs par IP (journal d'audit), profil choisi vérifié contre le rôle du compte,
 * régénération de l'identifiant de session. L'inscription publique, la réinitialisation du mot de passe et les comptes experts restent
 * du ressort du projet principal : les comptes du module sont ceux de database/install.sql et database/demo_data.sql.
 */
class AuthC extends BaseController
{
    private const MAX_FAILS_PER_IP = 8;

    public const LOGIN_ROLES = ['agriculteur' => 'Agriculteur', 'admin' => 'Administrateur'];

    private function findByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
        $stmt->execute(['e' => $email]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    private function tooManyFailures(): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM audit_log WHERE action = 'login_failed' AND ip = :ip AND created_at > (NOW() - INTERVAL 10 MINUTE)"
        );
        $stmt->execute(['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
        return (int) $stmt->fetchColumn() >= self::MAX_FAILS_PER_IP;
    }

    public function login(): void
    {
        $errors = [];
        $old = ['email' => '', 'role' => (string) ($_GET['role'] ?? 'agriculteur')];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->handleLogin($_POST);
            if (empty($errors)) {
                redirect(home_action_for_role($_SESSION['role']));
            }
            $old = ['email' => is_string($_POST['email'] ?? null) ? $_POST['email'] : '', 'role' => is_string($_POST['role'] ?? null) ? $_POST['role'] : ''];
        }
        if (!isset(self::LOGIN_ROLES[$old['role']])) {
            $old['role'] = 'agriculteur';
        }
        $this->render('auth/login', ['errors' => $errors, 'old' => $old, 'roles' => self::LOGIN_ROLES, 'title' => 'Connexion'], 'public');
    }

    private function handleLogin(array $post): array
    {
        if (!$this->csrfOk($post)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }
        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        $wanted = is_string($post['role'] ?? null) ? $post['role'] : '';
        if ($email === '' || $password === '') {
            return ['Veuillez saisir votre e-mail et votre mot de passe.'];
        }
        if (!isset(self::LOGIN_ROLES[$wanted])) {
            return ['Veuillez choisir votre profil : Agriculteur ou Administrateur.'];
        }
        if ($this->tooManyFailures()) {
            return ['Trop de tentatives échouées. Réessayez dans quelques minutes.'];
        }
        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user->getPassword())) {
            $this->audit('login_failed', substr($email, 0, 100), null);
            return ['E-mail ou mot de passe incorrect.'];
        }
        if (!$user->isActive()) {
            return ['Ce compte est suspendu. Contactez l\'administrateur.'];
        }

        if ($user->getRole() !== $wanted) {
            $this->audit('login_role_mismatch', $user->getUsername() . ' -> ' . $wanted, $user->getId());
            return ['Ce compte n\'est pas un compte « ' . self::LOGIN_ROLES[$wanted] . ' ». Sélectionnez le profil « '
                . (self::LOGIN_ROLES[$user->getRole()] ?? $user->getRole()) . ' » pour vous connecter.'];
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();
        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $user->getId()]);
        $this->audit('login', $user->getUsername(), $user->getId());
        return [];
    }

    public function logout(): void
    {
        if (self::isAuthenticated()) {
            $this->audit('logout', $_SESSION['username'] ?? null);
        }
        self::destroySession();
        session_start();
        flash('success', 'Vous avez été déconnecté.');
        redirect('login');
    }
}
