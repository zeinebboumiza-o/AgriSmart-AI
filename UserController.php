<?php

require_once __DIR__ . '/BaseController.php';

class UserController extends BaseController
{
    private const ROLES = ['agriculteur', 'specialiste', 'admin'];
    private const STATUTS = ['actif', 'suspendu'];
    private const PER_PAGE_CHOICES = [10, 20, 50];
    /** Liste blanche tri : clé d'URL => colonne SQL (jamais de concaténation d'une saisie). */
    private const SORTS = [
        'id' => 'id', 'username' => 'username', 'email' => 'email', 'role' => 'role',
        'statut' => 'statut', 'created_at' => 'created_at', 'last_login_at' => 'last_login_at',
    ];

    public function index(): void
    {
        $f = $this->readFilters($_GET);
        [$where, $params] = $this->buildWhere($f);

        $count = $this->db->prepare("SELECT COUNT(*) FROM users $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        $offset = ($page - 1) * $f['per'];

        // $col et $dir viennent d'une liste blanche ; LIMIT/OFFSET sont des entiers castés.
        $col = self::SORTS[$f['sort']];
        $dir = $f['dir'] === 'asc' ? 'ASC' : 'DESC';
        $sql = "SELECT * FROM users $where ORDER BY $col $dir, id ASC LIMIT " . (int) $f['per'] . ' OFFSET ' . (int) $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $users = array_map(fn(array $r) => UserModel::fromArray($r), $stmt->fetchAll());

        $this->render('users/index', [
            'title' => 'Utilisateurs', 'space' => 'admin',
            'users' => $users, 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f,
            'perChoices' => self::PER_PAGE_CHOICES, 'roles' => self::ROLES, 'statuts' => self::STATUTS,
            'govs' => tn_governorates(), 'me' => self::currentUserId(),
            'query' => $this->queryParams($f),
        ], 'app');
    }

    /** Nettoie et valide les filtres GET (valeurs hors liste ignorées). */
    private function readFilters(array $g): array
    {
        $s = fn($k) => is_string($g[$k] ?? null) ? trim($g[$k]) : '';
        $date = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : '';
        $per = (int) ($g['per'] ?? 10);
        $sort = $s('sort');
        return [
            'q' => substr($s('q'), 0, 100),
            'role' => in_array($s('role'), self::ROLES, true) ? $s('role') : '',
            'statut' => in_array($s('statut'), self::STATUTS, true) ? $s('statut') : '',
            'gouvernorat' => in_array($s('gouvernorat'), tn_governorates(), true) ? $s('gouvernorat') : '',
            'from' => $date($s('from')),
            'to' => $date($s('to')),
            'never' => $s('never') === '1' ? '1' : '',          // comptes jamais connectés
            'sort' => isset(self::SORTS[$sort]) ? $sort : 'id',
            'dir' => $s('dir') === 'desc' ? 'desc' : 'asc',
            'per' => in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10,
            'page' => max(1, (int) ($g['page'] ?? 1)),
        ];
    }

    private function buildWhere(array $f): array
    {
        $c = [];
        $p = [];
        if ($f['q'] !== '') {
            // un placeholder nommé par occurrence (requêtes préparées natives : pas de réutilisation)
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $c[] = '(username LIKE :q1 OR email LIKE :q2 OR nom LIKE :q3 OR prenom LIKE :q4 OR telephone LIKE :q5)';
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) {
                $p[$k] = $like;
            }
        }
        foreach (['role', 'statut', 'gouvernorat'] as $k) {
            if ($f[$k] !== '') {
                $c[] = "$k = :$k";
                $p[$k] = $f[$k];
            }
        }
        if ($f['from'] !== '') {
            $c[] = 'created_at >= :dfrom';
            $p['dfrom'] = $f['from'] . ' 00:00:00';
        }
        if ($f['to'] !== '') {
            $c[] = 'created_at <= :dto';
            $p['dto'] = $f['to'] . ' 23:59:59';
        }
        if ($f['never'] === '1') {
            $c[] = 'last_login_at IS NULL';
        }
        return [$c ? 'WHERE ' . implode(' AND ', $c) : '', $p];
    }

    /** Paramètres d'URL à conserver d'une page à l'autre (sans page). */
    private function queryParams(array $f): array
    {
        $q = $f;
        unset($q['page']);
        if ($q['sort'] === 'id' && $q['dir'] === 'asc') { unset($q['sort'], $q['dir']); }
        if ($q['per'] === 10) { unset($q['per']); }
        return $q;
    }

    // ======================================================================
    // TÂCHE 2 : CONSULTER un profil (vue détaillée admin)
    // ======================================================================
    public function show(): void
    {
        $target = $this->targetUser();
        $id = $target->getId();
        $nb = $this->db->prepare('SELECT COUNT(*) FROM exploitations WHERE user_id = :u');
        $nb->execute(['u' => $id]);
        $h = $this->db->prepare('SELECT action, cible, ip, created_at FROM audit_log WHERE user_id = :u ORDER BY id DESC LIMIT 10');
        $h->execute(['u' => $id]);
        $this->render('users/show', [
            'title' => 'Profil de ' . $target->getUsername(), 'space' => 'admin', 'target' => $target,
            'nbExploitations' => (int) $nb->fetchColumn(), 'history' => $h->fetchAll(),
            'isLastAdmin' => $this->isLastActiveAdmin($target), 'me' => self::currentUserId(),
        ], 'app');
    }

    // ======================================================================
    // TÂCHE 1 : CRUD  (Create)
    // ======================================================================
    public function create(): void
    {
        $errors = [];
        $old = ['role' => 'agriculteur', 'statut' => 'actif', 'langue' => 'fr'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->postedFields($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, null, true) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $stmt = $this->db->prepare(
                    'INSERT INTO users (username,email,password,role,statut,nom,prenom,telephone,gouvernorat,langue)
                     VALUES (:username,:email,:password,:role,:statut,:nom,:prenom,:tel,:gouv,:langue)'
                );
                $stmt->execute([
                    'username' => $old['username'], 'email' => $old['email'],
                    'password' => password_hash((string) ($_POST['password'] ?? ''), PASSWORD_DEFAULT),   // hachage
                    'role' => $old['role'], 'statut' => $old['statut'],
                    'nom' => $old['nom'] ?: null, 'prenom' => $old['prenom'] ?: null,
                    'tel' => $old['telephone'] ?: null, 'gouv' => $old['gouvernorat'] ?: null, 'langue' => $old['langue'],
                ]);
                $newId = (int) $this->db->lastInsertId();
                $this->audit('user_create', $old['username'] . ' (' . $old['role'] . ')');
                flash('success', 'Compte « ' . $old['username'] . ' » créé.');
                redirect('user_show', ['id' => $newId]);
            }
        }
        $this->renderForm('Nouvel utilisateur', null, $old, $errors);
    }

    // ======================================================================
    // TÂCHE 1 : CRUD  (Update)
    // ======================================================================
    public function edit(): void
    {
        $target = $this->targetUser();
        $errors = [];
        $old = $this->fieldsOf($target);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->postedFields($_POST);
            $newPwd = (string) ($_POST['password'] ?? '');
            $errors = $this->csrfOk($_POST) ? $this->validate($old, $target->getId(), false) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors && $newPwd !== '' && strlen($newPwd) < 8) {
                $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            }
            // Garde-fous : on ne retire pas le dernier admin actif, ni son propre accès.
            if (!$errors && $this->isLastActiveAdmin($target) && ($old['role'] !== 'admin' || $old['statut'] !== 'actif')) {
                $errors[] = 'Impossible : c\'est le dernier administrateur actif (rôle et statut ne peuvent pas être retirés).';
            }
            if (!$errors && $target->getId() === self::currentUserId() && $old['statut'] !== 'actif') {
                $errors[] = 'Vous ne pouvez pas désactiver votre propre compte.';
            }
            if (!$errors) {
                $sql = 'UPDATE users SET username=:username, email=:email, role=:role, statut=:statut, nom=:nom, prenom=:prenom,
                        telephone=:tel, gouvernorat=:gouv, langue=:langue' . ($newPwd !== '' ? ', password=:pwd' : '') . ' WHERE id=:id';
                $params = [
                    'username' => $old['username'], 'email' => $old['email'], 'role' => $old['role'], 'statut' => $old['statut'],
                    'nom' => $old['nom'] ?: null, 'prenom' => $old['prenom'] ?: null, 'tel' => $old['telephone'] ?: null,
                    'gouv' => $old['gouvernorat'] ?: null, 'langue' => $old['langue'], 'id' => $target->getId(),
                ];
                if ($newPwd !== '') {
                    $params['pwd'] = password_hash($newPwd, PASSWORD_DEFAULT);
                }
                $this->db->prepare($sql)->execute($params);
                $this->audit('user_update', $old['username']);
                if ($old['role'] !== $target->getRole()) {
                    $this->audit('role_change', $old['username'] . ' : ' . $target->getRole() . ' -> ' . $old['role']);
                    $this->notify($target->getId(), 'systeme', 'Votre rôle a été modifié', 'Nouveau rôle : ' . role_label($old['role']) . '.');
                }
                if ($newPwd !== '') {
                    $this->audit('password_reset_by_admin', $old['username']);
                }
                flash('success', 'Compte mis à jour.');
                redirect('user_show', ['id' => $target->getId()]);
            }
        }
        $this->renderForm('Modifier « ' . $target->getUsername() . ' »', $target, $old, $errors);
    }

    // ======================================================================
    // TÂCHE 1 : CRUD  (Delete) : POST + CSRF obligatoires
    // ======================================================================
    public function delete(): void
    {
        $this->requirePost();
        $target = $this->targetUser('post');
        if ($target->getId() === self::currentUserId()) {
            flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            redirect('users');
        }
        if ($this->isLastActiveAdmin($target)) {
            flash('error', 'Impossible de supprimer le dernier administrateur actif.');
            redirect('users');
        }
        $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $target->getId()]);
        // Les conseils d'un auteur supprimé disparaissent (cascade) : les observations sans conseil redeviennent « en attente ».
        $this->db->exec("UPDATE observations o SET o.statut = 'en_attente' WHERE o.statut = 'conseillee'
                         AND NOT EXISTS (SELECT 1 FROM conseils k WHERE k.idObservation = o.idObservation)");
        $this->audit('user_delete', $target->getUsername() . ' (' . $target->getRole() . ')');
        flash('success', 'Compte « ' . $target->getUsername() . ' » supprimé.');
        redirect('users');
    }

    // ======================================================================
    // TÂCHE 5 : ACTIVATION / DÉSACTIVATION : POST + CSRF obligatoires
    // ======================================================================
    public function toggle(): void
    {
        $this->requirePost();
        $target = $this->targetUser('post');
        $to = $target->isActive() ? 'suspendu' : 'actif';
        if ($to === 'suspendu') {
            if ($target->getId() === self::currentUserId()) {
                flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
                redirect('users');
            }
            if ($this->isLastActiveAdmin($target)) {
                flash('error', 'Impossible de désactiver le dernier administrateur actif.');
                redirect('users');
            }
        }
        $this->db->prepare('UPDATE users SET statut = :s WHERE id = :id')->execute(['s' => $to, 'id' => $target->getId()]);
        $this->audit($to === 'actif' ? 'user_activate' : 'user_deactivate', $target->getUsername());
        if ($to === 'actif') {
            $this->notify($target->getId(), 'systeme', 'Votre compte a été réactivé', 'Vous pouvez de nouveau utiliser la plateforme.');
        }
        // Un compte désactivé est éjecté à sa prochaine requête (BaseController::requireAuth relit le statut en base).
        flash('success', 'Compte « ' . $target->getUsername() . ' » ' . ($to === 'actif' ? 'activé.' : 'désactivé : il ne peut plus se connecter.'));
        $back = (string) ($_POST['back'] ?? '');
        if ($back === 'show') {
            redirect('user_show', ['id' => $target->getId()]);
        }
        header('Location: ' . $this->safeListUrl((string) ($_POST['return'] ?? '')));
        exit;
    }

    // ======================================================================
    // Utilitaires internes
    // ======================================================================
    private function requirePost(): void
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

    /** Charge l'utilisateur ciblé (?id= ou POST id) ou répond 404. */
    private function targetUser(string $from = 'get'): UserModel
    {
        $raw = $from === 'post' ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? 0);
        $id = filter_var($raw, FILTER_VALIDATE_INT);
        $u = $id ? $this->findUserById((int) $id) : null;
        if (!$u) {
            http_response_code(404);
            die('Utilisateur introuvable.');
        }
        return $u;
    }

    /** Vrai si $u est administrateur actif ET qu'aucun autre admin actif n'existe. */
    private function isLastActiveAdmin(UserModel $u): bool
    {
        if ($u->getRole() !== 'admin' || !$u->isActive()) {
            return false;
        }
        $s = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role='admin' AND statut='actif' AND id <> :id");
        $s->execute(['id' => $u->getId()]);
        return (int) $s->fetchColumn() === 0;
    }

    /** Redirection de retour restreinte à la liste interne (pas de open-redirect). */
    private function safeListUrl(string $qs): string
    {
        parse_str(ltrim($qs, '?'), $params);
        $keep = array_intersect_key($params, array_flip(['q', 'role', 'statut', 'gouvernorat', 'from', 'to', 'never', 'sort', 'dir', 'per', 'page']));
        return url('users', array_map('strval', array_filter($keep, 'is_scalar')));
    }

    private function postedFields(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
        return [
            'username' => $t('username'), 'email' => $t('email'), 'role' => $t('role'), 'statut' => $t('statut'),
            'nom' => $t('nom'), 'prenom' => $t('prenom'), 'telephone' => $t('telephone'),
            'gouvernorat' => $t('gouvernorat'), 'langue' => $t('langue'),
        ];
    }

    private function fieldsOf(UserModel $u): array
    {
        return [
            'username' => $u->getUsername(), 'email' => $u->getEmail(), 'role' => $u->getRole(), 'statut' => $u->getStatut(),
            'nom' => $u->getNom(), 'prenom' => $u->getPrenom(), 'telephone' => $u->getTelephone(),
            'gouvernorat' => $u->getGouvernorat(), 'langue' => $u->getLangue(),
        ];
    }

    /** Validation serveur commune création/modification. */
    private function validate(array $d, ?int $ignoreId, bool $pwdRequired): array
    {
        $e = [];
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $d['username'])) {
            $e[] = 'Nom d\'utilisateur : 3 à 50 caractères (lettres, chiffres, _ ou -).';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) {
            $e[] = 'Adresse e-mail invalide.';
        }
        if (!in_array($d['role'], self::ROLES, true)) { $e[] = 'Rôle invalide.'; }
        if (!in_array($d['statut'], self::STATUTS, true)) { $e[] = 'Statut invalide.'; }
        if (!in_array($d['langue'], ['fr', 'ar'], true)) { $e[] = 'Langue invalide.'; }
        if ($d['gouvernorat'] !== '' && !in_array($d['gouvernorat'], tn_governorates(), true)) { $e[] = 'Gouvernorat invalide.'; }
        if (!preg_match('/^.{0,80}$/us', $d['nom']) || !preg_match('/^.{0,80}$/us', $d['prenom'])) { $e[] = 'Nom ou prénom trop long (80 max).'; }
        if ($d['telephone'] !== '' && !preg_match('/^[0-9+\s().\-]{6,30}$/', $d['telephone'])) { $e[] = 'Numéro de téléphone invalide.'; }
        if ($pwdRequired) {
            $pwd = (string) ($_POST['password'] ?? '');
            if (strlen($pwd) < 8) { $e[] = 'Le mot de passe doit contenir au moins 8 caractères.'; }
            if ($pwd !== (string) ($_POST['password_confirm'] ?? '')) { $e[] = 'Les mots de passe ne correspondent pas.'; }
        }
        if (!$e) {
            $s = $this->db->prepare('SELECT id FROM users WHERE (email = :e OR username = :u) AND id <> :id LIMIT 1');
            $s->execute(['e' => $d['email'], 'u' => $d['username'], 'id' => $ignoreId ?? 0]);
            if ($s->fetch()) { $e[] = 'Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.'; }
        }
        return $e;
    }

    private function renderForm(string $title, ?UserModel $target, array $old, array $errors): void
    {
        $this->render('users/form', [
            'title' => $title, 'space' => 'admin', 'target' => $target, 'old' => $old, 'errors' => $errors,
            'roles' => self::ROLES, 'statuts' => self::STATUTS, 'govs' => tn_governorates(), 'me' => self::currentUserId(),
        ], 'app');
    }
}
