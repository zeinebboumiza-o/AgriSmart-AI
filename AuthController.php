<?php

require_once __DIR__ . '/BaseController.php';

class AuthController extends BaseController
{
    private const MAX_FAILS_PER_IP = 8;      
   
    private function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :e OR username = :u LIMIT 1');
        $stmt->execute(['e' => $email, 'u' => $username]);
        return (bool) $stmt->fetch();
    }

    private function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
        $stmt->execute(['e' => $email]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    private function insertUser(UserModel $u): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, nom, prenom, gouvernorat)
             VALUES (:username, :email, :password, :role, :nom, :prenom, :gouv)'
        );
        return $stmt->execute([
            'username' => $u->getUsername(), 'email' => $u->getEmail(), 'password' => $u->getPassword(),
            'role' => $u->getRole(), 'nom' => $u->getNom() ?: null, 'prenom' => $u->getPrenom() ?: null,
            'gouv' => $u->getGouvernorat() ?: null,
        ]);
    }

    private function tooManyFailures(): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM audit_log WHERE action = 'login_failed' AND ip = :ip AND created_at > (NOW() - INTERVAL 10 MINUTE)"
        );
        $stmt->execute(['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
        return (int) $stmt->fetchColumn() >= self::MAX_FAILS_PER_IP;
    }

    // ---------------- REGISTER ----------------
    public function register(): void
    {
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->handleRegister($_POST);
            $old = [
                'username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '',
                'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'gouvernorat' => $_POST['gouvernorat'] ?? '',
            ];
            if (empty($errors)) {
                redirect('login', ['registered' => 1]);
            }
        }
        $this->render('auth/register', ['errors' => $errors, 'old' => $old, 'title' => 'Créer un compte'], 'public');
    }

    private function handleRegister(array $post): array
    {
        $errors = [];
        if (!$this->csrfOk($post)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }
        $username = trim($post['username'] ?? '');
        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        $nom = trim($post['nom'] ?? '');
        $prenom = trim($post['prenom'] ?? '');
        $gouv = trim($post['gouvernorat'] ?? '');

        if ($username === '' || $email === '' || $password === '') {
            $errors[] = 'Tous les champs obligatoires doivent être remplis.';
        }
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = 'Le nom d\'utilisateur doit contenir 3 à 50 caractères (lettres, chiffres, _ ou -).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== ($post['password_confirm'] ?? '')) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }
        if (!preg_match('/^.{0,80}$/us', $nom) || !preg_match('/^.{0,80}$/us', $prenom)) {   // sans dépendance mbstring
            $errors[] = 'Nom ou prénom trop long.';
        }
        if ($gouv !== '' && !in_array($gouv, tn_governorates(), true)) {
            $errors[] = 'Gouvernorat invalide.';
        }
        if ($errors) {
            return $errors;
        }
        if ($this->existsByEmailOrUsername($email, $username)) {
            return ['Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.'];
        }
        $user = new UserModel();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));   // hachage bcrypt
        $user->setRole('agriculteur');          // rôle FORCÉ : aucune auto-promotion possible
        $user->setNom($nom);
        $user->setPrenom($prenom);
        $user->setGouvernorat($gouv);
        try {
            if (!$this->insertUser($user)) {
                $errors[] = 'Une erreur est survenue lors de la création du compte.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.';
        }
        if (!$errors) {
            $this->audit('register', $username, null);
        }
        return $errors;
    }

    // ---------------- LOGIN ----------------
    public function login(): void
    {
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->handleLogin($_POST);
            if (empty($errors)) {
                redirect(home_action_for_role($_SESSION['role']));
            }
        }
        $this->render('auth/login', ['errors' => $errors, 'title' => 'Connexion'], 'public');
    }

    private function handleLogin(array $post): array
    {
        if (!$this->csrfOk($post)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }
        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        if ($email === '' || $password === '') {
            return ['Veuillez saisir votre e-mail et votre mot de passe.'];
        }
        if ($this->tooManyFailures()) {
            return ['Trop de tentatives échouées. Réessayez dans quelques minutes.'];
        }
        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user->getPassword())) {
            $this->audit('login_failed', substr($email, 0, 100), null);
            return ['E-mail ou mot de passe incorrect.'];           // message volontairement générique
        }
        if (!$user->isActive()) {
            return ['Ce compte est suspendu. Contactez l\'administrateur.'];
        }
        session_regenerate_id(true);                                  // anti fixation de session
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole();                         // copié depuis la BD, jamais choisi par le visiteur
        $_SESSION['last_activity'] = time();
        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $user->getId()]);
        $this->audit('login', $user->getUsername(), $user->getId());
        return [];
    }

    // ---------------- LOGOUT ----------------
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

    // ---------------- MOT DE PASSE OUBLIE ----------------
    public function forgot(): void
    {
        $errors = [];
        $sent = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->csrfOk($_POST)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $user = $this->findByEmail(trim($_POST['email'] ?? ''));
                if ($user && $user->isActive()) {
                    $token = bin2hex(random_bytes(32));
                    $this->db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:u, :h, (NOW() + INTERVAL 1 HOUR))')
                        ->execute(['u' => $user->getId(), 'h' => hash('sha256', $token)]);
                    $this->sendResetMail($user, absolute_reset_link($token));
                    $this->audit('password_reset_requested', $user->getUsername(), $user->getId());
                }
                $sent = true;       // réponse identique que le compte existe ou non (pas d'énumération)
            }
        }
        $this->render('auth/forgot', ['errors' => $errors, 'sent' => $sent, 'title' => 'Mot de passe oublié'], 'public');
    }

    private function sendResetMail(UserModel $user, string $link): void
    {
        // Pas de serveur SMTP sous XAMPP : le lien est écrit dans le journal (mail_mode = 'log').
        $line = sprintf("[%s] Reset pour %s : %s\n", date('c'), $user->getEmail(), $link);
        file_put_contents(__DIR__ . '/../models/logs/mail.log', $line, FILE_APPEND | LOCK_EX);
    }

    public function reset(): void
    {
        $token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
        $stmt = $this->db->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = :h AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
        $stmt->execute(['h' => hash('sha256', $token)]);
        $row = $stmt->fetch();
        $errors = [];
        if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $pwd = $_POST['password'] ?? '';
            if (!$this->csrfOk($_POST)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } elseif (strlen($pwd) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif ($pwd !== ($_POST['password_confirm'] ?? '')) {
                $errors[] = 'Les mots de passe ne correspondent pas.';
            } else {
                $this->db->prepare('UPDATE users SET password = :p WHERE id = :id')
                    ->execute(['p' => password_hash($pwd, PASSWORD_DEFAULT), 'id' => $row['user_id']]);
                $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id')->execute(['id' => $row['id']]);
                $this->audit('password_reset_done', null, (int) $row['user_id']);
                flash('success', 'Mot de passe mis à jour. Vous pouvez vous connecter.');
                redirect('login');
            }
        }
        $this->render('auth/reset', ['valid' => (bool) $row, 'token' => $token, 'errors' => $errors, 'title' => 'Nouveau mot de passe'], 'public');
    }
}

function absolute_reset_link(string $token): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('reset', ['token' => $token]);
}
