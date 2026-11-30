<?php

require_once __DIR__ . '/BaseController.php';

class ProfileController extends BaseController
{
    public function index(): void
    {
        $me = $this->findUserById(self::currentUserId());
        $errors = [];
        $old = $this->fieldsOf($me);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, $me->getId()) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'UPDATE users SET username=:username, email=:email, nom=:nom, prenom=:prenom, telephone=:tel, gouvernorat=:gouv, langue=:langue WHERE id=:id'
                )->execute([
                    'username' => $old['username'], 'email' => $old['email'], 'nom' => $old['nom'] ?: null, 'prenom' => $old['prenom'] ?: null,
                    'tel' => $old['telephone'] ?: null, 'gouv' => $old['gouvernorat'] ?: null, 'langue' => $old['langue'], 'id' => $me->getId(),
                ]);
                $_SESSION['username'] = $old['username'];
                $this->audit('profile_update', $old['username']);
                flash('success', 'Votre profil a été mis à jour.');
                redirect('profil');
            }
        }
        $this->show($me, $old, $errors, []);
    }

    public function password(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('profil');
        }
        $me = $this->findUserById(self::currentUserId());
        $errors = [];
        $cur = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        if (!$this->csrfOk($_POST)) {
            $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
        } elseif (!password_verify($cur, $me->getPassword())) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($new !== (string) ($_POST['new_password_confirm'] ?? '')) {
            $errors[] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        } elseif (password_verify($new, $me->getPassword())) {
            $errors[] = 'Le nouveau mot de passe doit être différent de l\'actuel.';
        }
        if (!$errors) {
            $this->db->prepare('UPDATE users SET password = :p WHERE id = :id')
                ->execute(['p' => password_hash($new, PASSWORD_DEFAULT), 'id' => $me->getId()]);
            session_regenerate_id(true);       // changement de privilège sensible : nouvel identifiant de session
            $this->audit('password_change', $me->getUsername());
            flash('success', 'Mot de passe modifié.');
            redirect('profil');
        }
        $this->show($me, $this->fieldsOf($me), [], $errors);
    }

    private function show(UserModel $me, array $old, array $errors, array $pwdErrors): void
    {
        $this->render('profile/index', [
            'title' => 'Mon profil', 'me' => $me, 'old' => $old, 'errors' => $errors,
            'pwdErrors' => $pwdErrors,
            'govs' => tn_governorates(),
        ], 'app');
    }

    private function posted(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
        return ['username' => $t('username'), 'email' => $t('email'), 'nom' => $t('nom'), 'prenom' => $t('prenom'),
                'telephone' => $t('telephone'), 'gouvernorat' => $t('gouvernorat'), 'langue' => $t('langue')];
    }

    private function fieldsOf(UserModel $u): array
    {
        return ['username' => $u->getUsername(), 'email' => $u->getEmail(), 'nom' => $u->getNom(), 'prenom' => $u->getPrenom(),
                'telephone' => $u->getTelephone(), 'gouvernorat' => $u->getGouvernorat(), 'langue' => $u->getLangue()];
    }

    private function validate(array $d, int $selfId): array
    {
        $e = [];
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $d['username'])) { $e[] = 'Nom d\'utilisateur : 3 à 50 caractères (lettres, chiffres, _ ou -).'; }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) { $e[] = 'Adresse e-mail invalide.'; }
        if (!in_array($d['langue'], ['fr', 'ar'], true)) { $e[] = 'Langue invalide.'; }
        if ($d['gouvernorat'] !== '' && !in_array($d['gouvernorat'], tn_governorates(), true)) { $e[] = 'Gouvernorat invalide.'; }
        if (!preg_match('/^.{0,80}$/us', $d['nom']) || !preg_match('/^.{0,80}$/us', $d['prenom'])) { $e[] = 'Nom ou prénom trop long (80 max).'; }
        if ($d['telephone'] !== '' && !preg_match('/^[0-9+\s().\-]{6,30}$/', $d['telephone'])) { $e[] = 'Numéro de téléphone invalide.'; }
        if (!$e) {
            $s = $this->db->prepare('SELECT id FROM users WHERE (email = :e OR username = :u) AND id <> :id LIMIT 1');
            $s->execute(['e' => $d['email'], 'u' => $d['username'], 'id' => $selfId]);
            if ($s->fetch()) { $e[] = 'Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.'; }
        }
        return $e;
    }
}
