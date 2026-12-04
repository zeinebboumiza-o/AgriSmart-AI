<?php
require_once __DIR__ . '/../core/BaseController.php';

class AuthC extends BaseController
{
    private const MAX_FAILS_PER_IP = 8;

    public const LOGIN_ROLES = ['agriculteur' => 'Agriculteur', 'specialiste' => 'Expert', 'admin' => 'Administrateur'];

    private function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :e OR username = :u LIMIT 1');
        $stmt->execute(['e' => $email, 'u' => $username]);
        return (bool) $stmt->fetch();
    }

    private function usernameFromEmail(string $email): string
    {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9_\-]+/', '_', strstr($email, '@', true) ?: 'agri'));
        $base = substr(trim($base, '_-'), 0, 40);
        if (strlen($base) < 3) {
            $base = str_pad($base, 3, '0');
        }
        $st = $this->db->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
        $candidate = $base;
        for ($i = 2; $i < 1000; $i++) {
            $st->execute(['u' => $candidate]);
            if (!$st->fetch()) {
                return $candidate;
            }
            $candidate = $base . $i;
        }
        return $base . bin2hex(random_bytes(3));
    }

    private function findByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
        $stmt->execute(['e' => $email]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    private function insertUser(Utilisateur $u): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, statut, nom, prenom, gouvernorat)
             VALUES (:username, :email, :password, :role, :statut, :nom, :prenom, :gouv)'
        );
        return $stmt->execute([
            'username' => $u->getUsername(), 'email' => $u->getEmail(), 'password' => $u->getPassword(),
            'role' => $u->getRole(), 'statut' => $u->getStatut() ?: 'actif', 'nom' => $u->getNom() ?: null, 'prenom' => $u->getPrenom() ?: null,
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

    public function register(): void
    {
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->handleRegister($_POST);
            $str = fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
            $old = [
                'username' => $str('username'), 'email' => $str('email'),
                'nom' => $str('nom'), 'prenom' => $str('prenom'), 'gouvernorat' => $str('gouvernorat'), 'nom_complet' => $str('nom_complet'),
                'account_type' => $str('account_type') === 'specialiste' ? 'specialiste' : 'agriculteur',
                'specialite' => $str('specialite'), 'annees_experience' => $str('annees_experience'),
                'zone_gouvernorat' => $str('zone_gouvernorat'), 'bio' => $str('bio'),
            ];
            if (empty($errors)) {
                redirect('login', ['registered' => $old['account_type'] === 'specialiste' ? 'expert' : 1]);
            }
        } elseif (($_GET['type'] ?? '') === 'expert') {
            $old['account_type'] = 'specialiste';
        }
        require_once __DIR__ . '/SpecialistC.php';
        $this->render('auth/register', [
            'errors' => $errors, 'old' => $old, 'title' => 'Créer un compte',
            'specialites' => SpecialistC::SPECIALITES,
        ], 'public');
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

        $nomComplet = is_string($post['nom_complet'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $post['nom_complet'])) : '';
        if ($nomComplet !== '' && $nom === '' && $prenom === '') {
            if (!preg_match('/^.{1,160}$/us', $nomComplet)) {
                $errors[] = 'Nom complet trop long.';
            }
            $parts = explode(' ', $nomComplet, 2);
            $prenom = $parts[0];
            $nom = $parts[1] ?? '';
        }
        if ($username === '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $username = $this->usernameFromEmail($email);
        }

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
        if (!preg_match('/^.{0,80}$/us', $nom) || !preg_match('/^.{0,80}$/us', $prenom)) {
            $errors[] = 'Nom ou prénom trop long.';
        }
        if ($gouv !== '' && !in_array($gouv, tn_governorates(), true)) {
            $errors[] = 'Gouvernorat invalide.';
        }

        $isExpert = ($post['account_type'] ?? '') === 'specialiste';
        $pro = [];
        if ($isExpert) {
            require_once __DIR__ . '/SpecialistC.php';
            $t = fn($k) => is_string($post[$k] ?? null) ? trim($post[$k]) : '';
            $pro = ['specialite' => $t('specialite'), 'annees' => $t('annees_experience'), 'zone' => $t('zone_gouvernorat'), 'bio' => $t('bio')];
            if (!in_array($pro['specialite'], SpecialistC::SPECIALITES, true)) {
                $errors[] = 'Veuillez choisir votre spécialité dans la liste.';
            }
            if (!ctype_digit($pro['annees']) || (int) $pro['annees'] > 60) {
                $errors[] = 'Années d\'expérience : un nombre entre 0 et 60.';
            }
            if ($pro['zone'] !== '' && !in_array($pro['zone'], tn_governorates(), true)) {
                $errors[] = 'Zone d\'intervention invalide.';
            }
            if (str_len($pro['bio']) > 600) {
                $errors[] = 'Présentation : 600 caractères maximum.';
            }
        }
        if ($errors) {
            return $errors;
        }
        if ($this->existsByEmailOrUsername($email, $username)) {
            return ['Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.'];
        }
        $user = new Utilisateur();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));

        $user->setRole($isExpert ? 'specialiste' : 'agriculteur');
        $user->setStatut($isExpert ? 'suspendu' : 'actif');
        $user->setNom($nom);
        $user->setPrenom($prenom);
        $user->setGouvernorat($gouv);
        try {
            if (!$this->insertUser($user)) {
                $errors[] = 'Une erreur est survenue lors de la création du compte.';
            }
            $newId = (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            $errors[] = 'Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.';
        }
        if (!$errors) {
            $this->audit($isExpert ? 'register_expert' : 'register', $username, null);
            if ($isExpert) {
                $this->db->prepare('INSERT INTO specialiste_profils (user_id, specialite, annees_experience, zone_gouvernorat, bio, disponible) VALUES (:u,:s,:a,:z,:b,0)')
                    ->execute(['u' => $newId, 's' => $pro['specialite'], 'a' => (int) $pro['annees'],
                               'z' => $pro['zone'] !== '' ? $pro['zone'] : null, 'b' => $pro['bio'] !== '' ? $pro['bio'] : null]);
                foreach ($this->db->query("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
                    $this->notify((int) $adminId, 'systeme', 'Nouvelle inscription d\'expert à valider',
                        trim($prenom . ' ' . $nom) . ' (' . $pro['specialite'] . ') attend votre validation.', 'admin_experts');
                }
            }
        }
        return $errors;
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
            return ['Veuillez choisir votre profil : Agriculteur, Expert ou Administrateur.'];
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
            if ($user->getRole() === 'specialiste' && $user->getLastLoginAt() === '') {
                return ['Votre compte expert est en attente de validation par un administrateur. Vous recevrez l\'accès dès sa validation.'];
            }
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
                $sent = true;
            }
        }
        $this->render('auth/forgot', ['errors' => $errors, 'sent' => $sent, 'title' => 'Mot de passe oublié'], 'public');
    }

    private function sendResetMail(Utilisateur $user, string $link): void
    {
        $line = sprintf("[%s] Reset pour %s : %s\n", date('c'), $user->getEmail(), $link);
        file_put_contents(__DIR__ . '/../storage/logs/mail.log', $line, FILE_APPEND | LOCK_EX);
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
