<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/formations_helpers.php';
require_once __DIR__ . '/../core/FormationStats.php';
require_once __DIR__ . '/../core/FormationNotifier.php';

/** Espace administrateur du module « Formations agricoles ». */
class FormationAdminC extends BaseController
{
    private const PER_PAGE_CHOICES = [10, 20, 50];
    private const DIR_IMG = __DIR__ . '/../uploads/formations/';

    private function assets(): array
    {
        return ['extraCss' => ['formations.css'], 'extraJs' => ['formations.js'], 'space' => 'admin'];
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo '404 - Page introuvable';
        exit;
    }

    private function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

    private function requirePost(string $back): void
    {
        if (!$this->isPost() || !$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect($back);
        }
    }

    private function s(array $a, string $k, int $max = 100): string
    {
        return is_string($a[$k] ?? null) ? substr(trim($a[$k]), 0, $max) : '';
    }

    private function like(string $q): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    }

    // =============================================================== dashboard
    public function dashboard(): void
    {
        $st = new FormationStats($this->db);
        $per = FormationStats::period($_GET);
        $k = $st->kpis($per);
        $charts = [
            'evolution' => $st->evolution($per), 'popularite' => $st->popularite($per), 'geo' => $st->geographie($per),
            'statuts' => $st->statuts($per), 'remplissage' => $st->remplissage($per), 'domaines' => $st->domaines($per),
        ];
        $this->render('admin/formations/dashboard', $this->assets() + [
            'title' => 'Dashboard formations', 'per' => $per, 'k' => $k, 'charts' => $charts, 'insights' => $st->insights($per, $k),
            'exportQuery' => array_filter(['periode' => $per['code'], 'du' => $per['du'], 'au' => $per['au']]),
        ], 'app');
    }

    public function stats(): void
    {
        $st = new FormationStats($this->db);
        $per = FormationStats::period($_GET);
        $this->render('admin/formations/stats', $this->assets() + [
            'title' => 'Statistiques & rapports', 'per' => $per, 'k' => $st->kpis($per), 'parFormation' => $st->parFormation($per), 'parMois' => $st->parMois($per),
            'exportQuery' => array_filter(['periode' => $per['code'], 'du' => $per['du'], 'au' => $per['au']]),
        ], 'app');
    }

    // =============================================================== gestion des formations
    public function gestion(): void
    {
        $q = $this->s($_GET, 'q');
        $cat = isset(fm_categories()[$this->s($_GET, 'categorie')]) ? $this->s($_GET, 'categorie') : '';
        $etat = in_array($this->s($_GET, 'etat'), ['publiee', 'brouillon', 'terminee', 'archivee'], true) ? $this->s($_GET, 'etat') : '';
        $per = (int) ($_GET['per'] ?? 10);
        $per = in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10;

        $c = []; $p = [];
        if ($etat === 'archivee') { $c[] = 'f.archived_at IS NOT NULL'; } else { $c[] = 'f.archived_at IS NULL'; }
        if ($etat === 'publiee') { $c[] = "f.statut_publication = 'publiee'"; }
        if ($etat === 'brouillon') { $c[] = "f.statut_publication = 'brouillon'"; }
        if ($etat === 'terminee') { $c[] = 'f.date_fin < NOW()'; }
        if ($cat !== '') { $c[] = 'f.categorie = :cat'; $p['cat'] = $cat; }
        if ($q !== '') {
            $c[] = '(f.titre LIKE :q1 OR f.lieu LIKE :q2 OR f.formateur LIKE :q3)';
            $p += ['q1' => $this->like($q), 'q2' => $this->like($q), 'q3' => $this->like($q)];
        }
        $where = 'WHERE ' . implode(' AND ', $c);
        $cnt = $this->db->prepare("SELECT COUNT(*) FROM formations f $where");
        $cnt->execute($p);
        $total = (int) $cnt->fetchColumn();
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $st = $this->db->prepare(
            "SELECT f.*,
                (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id=f.id AND i.statut IN ('en_attente','confirmee')) AS reserved,
                (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id=f.id AND i.statut='en_attente') AS nb_attente,
                (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id=f.id AND i.statut='confirmee') AS nb_confirmees
             FROM formations f $where ORDER BY f.date_debut DESC, f.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
        );
        $st->execute($p);
        $this->render('admin/formations/gestion', $this->assets() + [
            'title' => 'Gestion des formations', 'items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filters' => ['q' => $q, 'categorie' => $cat, 'etat' => $etat, 'per' => $per],
            'query' => array_filter(['q' => $q, 'categorie' => $cat, 'etat' => $etat, 'per' => $per === 10 ? '' : $per]),
            'perChoices' => self::PER_PAGE_CHOICES,
        ], 'app');
    }

    private function formationOr404(int $id): array
    {
        $st = $this->db->prepare(
            "SELECT f.*, (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id=f.id AND i.statut IN ('en_attente','confirmee')) AS reserved,
                    (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id=f.id) AS nb_total
             FROM formations f WHERE f.id = :id"
        );
        $st->execute(['id' => $id]);
        $f = $st->fetch();
        if (!$f) { $this->notFound(); }
        return $f;
    }

    private function blank(): array
    {
        $d = date('Y-m-d\T09:00', strtotime('+14 day'));
        return [
            'titre' => '', 'description_courte' => '', 'description_detaillee' => '', 'categorie' => '', 'objectifs' => '', 'programme' => '',
            'public_cible' => '', 'niveau' => 'debutant', 'date_debut' => $d, 'date_fin' => date('Y-m-d\T17:00', strtotime($d)), 'duree_heures' => '7',
            'lieu' => '', 'gouvernorat' => '', 'formateur' => '', 'capacite_max' => '25', 'conditions' => '', 'statut_publication' => 'brouillon',
            'inscriptions_ouvertes' => '1', 'ouverture_inscriptions_le' => '', 'annulation_limite_jours' => '2', 'exige_exploitation' => '0',
            'sols_cibles' => [], 'irrigations_cibles' => [], 'cultures' => [], 'image' => '',
        ];
    }

    public function create(): void { $this->editor(null); }

    public function edit(): void { $this->editor($this->formationOr404((int) ($_GET['id'] ?? 0))); }

    private function editor(?array $f): void
    {
        $errors = [];
        $old = $this->blank();
        if ($f) {
            foreach ($old as $k => $_) {
                if (in_array($k, ['sols_cibles', 'irrigations_cibles', 'cultures'], true)) { continue; }
                $old[$k] = (string) ($f[$k] ?? '');
            }
            $old['date_debut'] = date('Y-m-d\TH:i', strtotime($f['date_debut']));
            $old['date_fin'] = date('Y-m-d\TH:i', strtotime($f['date_fin']));
            $old['ouverture_inscriptions_le'] = $f['ouverture_inscriptions_le'] ? date('Y-m-d\TH:i', strtotime($f['ouverture_inscriptions_le'])) : '';
            $old['sols_cibles'] = array_filter(explode(',', (string) $f['sols_cibles']));
            $old['irrigations_cibles'] = array_filter(explode(',', (string) $f['irrigations_cibles']));
            $cu = $this->db->prepare('SELECT culture_id FROM formation_cultures WHERE formation_id = :f');
            $cu->execute(['f' => $f['id']]);
            $old['cultures'] = array_map('intval', $cu->fetchAll(PDO::FETCH_COLUMN));
        }
        if ($this->isPost()) {
            $old = $this->readForm($_POST) + ['image' => $f['image'] ?? ''];
            $errors = $this->csrfOk($_POST) ? $this->validateForm($old, $f) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            $newImage = null;
            if (!$errors && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $res = $this->storeImage($_FILES['image']);
                is_string($res) && str_starts_with($res, 'ERR:') ? $errors[] = substr($res, 4) : $newImage = $res;
            }
            if (!$errors) {
                $this->save($f, $old, $newImage, !empty($_POST['remove_image']));
            }
            $old['image'] = $f['image'] ?? '';
        }
        $cultures = $this->db->query('SELECT id, nom FROM cultures WHERE actif = 1 ORDER BY nom')->fetchAll();
        $this->render('admin/formations/form', $this->assets() + [
            'title' => $f ? 'Modifier la formation' : 'Nouvelle formation', 'f' => $f, 'old' => $old, 'errors' => $errors, 'cultures' => $cultures, 'govs' => tn_governorates(),
        ], 'app');
    }

    private function readForm(array $post): array
    {
        $t = fn($k, $m = 255) => $this->s($post, $k, $m);
        $long = fn($k, $m) => is_string($post[$k] ?? null) ? substr(trim(str_replace("\r\n", "\n", $post[$k])), 0, $m) : '';
        $arr = fn($k) => is_array($post[$k] ?? null) ? array_values(array_filter($post[$k], 'is_string')) : [];
        return [
            'titre' => $t('titre', 150), 'description_courte' => $t('description_courte', 255), 'description_detaillee' => $long('description_detaillee', 8000),
            'categorie' => $t('categorie', 30), 'objectifs' => $long('objectifs', 3000), 'programme' => $long('programme', 4000), 'public_cible' => $t('public_cible', 255),
            'niveau' => $t('niveau', 20), 'date_debut' => $t('date_debut', 20), 'date_fin' => $t('date_fin', 20), 'duree_heures' => $t('duree_heures', 5),
            'lieu' => $t('lieu', 160), 'gouvernorat' => $t('gouvernorat', 60), 'formateur' => $t('formateur', 120), 'capacite_max' => $t('capacite_max', 5),
            'conditions' => $long('conditions', 2000), 'statut_publication' => $t('statut_publication', 10), 'inscriptions_ouvertes' => !empty($post['inscriptions_ouvertes']) ? '1' : '0',
            'ouverture_inscriptions_le' => $t('ouverture_inscriptions_le', 20), 'annulation_limite_jours' => $t('annulation_limite_jours', 3),
            'exige_exploitation' => !empty($post['exige_exploitation']) ? '1' : '0',
            'sols_cibles' => array_values(array_intersect($arr('sols_cibles'), ['sableux', 'limoneux', 'argileux', 'calcaire'])),
            'irrigations_cibles' => array_values(array_intersect($arr('irrigations_cibles'), ['goutte_a_goutte', 'aspersion', 'gravitaire', 'aucune'])),
            'cultures' => array_values(array_unique(array_map('intval', $arr('cultures')))),
        ];
    }

    private function dt(string $v): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}$/', $v) || ($ts = strtotime(str_replace('T', ' ', $v))) === false) { return null; }
        return date('Y-m-d H:i:00', $ts);
    }

    private function validateForm(array $d, ?array $f): array
    {
        $e = [];
        if (str_len($d['titre']) < 5) { $e[] = 'Le titre doit contenir au moins 5 caractères.'; }
        if (str_len($d['description_courte']) < 10) { $e[] = 'La description courte doit contenir au moins 10 caractères (elle apparaît sur les cartes).'; }
        if (!isset(fm_categories()[$d['categorie']])) { $e[] = 'Choisissez une catégorie agricole.'; }
        if (!isset(fm_levels()[$d['niveau']])) { $e[] = 'Niveau invalide.'; }
        $a = $this->dt($d['date_debut']); $b = $this->dt($d['date_fin']);
        if (!$a || !$b) {
            $e[] = 'Les dates de début et de fin sont obligatoires.';
        } else {
            if ($b < $a) { $e[] = 'La date de fin ne peut pas précéder la date de début.'; }
            if (!$f && strtotime($a) < time()) { $e[] = 'La date de début d\'une nouvelle formation doit être dans le futur.'; }
        }
        if (!ctype_digit($d['duree_heures']) || (int) $d['duree_heures'] < 1 || (int) $d['duree_heures'] > 500) { $e[] = 'La durée doit être comprise entre 1 et 500 heures.'; }
        if (str_len($d['lieu']) < 2) { $e[] = 'Le lieu est obligatoire.'; }
        if ($d['gouvernorat'] !== '' && !in_array($d['gouvernorat'], tn_governorates(), true)) { $e[] = 'Gouvernorat invalide.'; }
        if (!ctype_digit($d['capacite_max']) || (int) $d['capacite_max'] < 1 || (int) $d['capacite_max'] > 2000) {
            $e[] = 'La capacité maximale doit être comprise entre 1 et 2000 participants.';
        } elseif ($f && (int) $d['capacite_max'] < (int) $f['reserved']) {
            $e[] = 'La capacité ne peut pas être inférieure au nombre de places déjà occupées (' . (int) $f['reserved'] . ').';
        }
        if (!in_array($d['statut_publication'], ['brouillon', 'publiee'], true)) { $e[] = 'Statut de publication invalide.'; }
        if ($d['ouverture_inscriptions_le'] !== '') {
            $o = $this->dt($d['ouverture_inscriptions_le']);
            if (!$o) { $e[] = 'Date d\'ouverture des inscriptions invalide.'; } elseif ($a && $o > $a) { $e[] = 'L\'ouverture des inscriptions doit précéder le début de la formation.'; }
        }
        if (!ctype_digit($d['annulation_limite_jours']) || (int) $d['annulation_limite_jours'] > 60) { $e[] = 'Le délai d\'annulation doit être compris entre 0 et 60 jours.'; }
        if (count(fm_lines($d['objectifs'])) > 20 || count(fm_lines($d['programme'])) > 30) { $e[] = 'Trop de lignes dans les objectifs (20 max) ou le programme (30 max).'; }
        if ($d['statut_publication'] === 'publiee') {
            if (str_len($d['description_detaillee']) < 30) { $e[] = 'Pour publier, rédigez la description détaillée (30 caractères minimum).'; }
            if (!fm_lines($d['objectifs'])) { $e[] = 'Pour publier, renseignez au moins un objectif pédagogique.'; }
            if (!fm_lines($d['programme'])) { $e[] = 'Pour publier, renseignez le programme détaillé.'; }
        }
        if ($d['cultures']) {
            $in = implode(',', array_fill(0, count($d['cultures']), '?'));
            $st = $this->db->prepare("SELECT COUNT(*) FROM cultures WHERE id IN ($in)");
            $st->execute($d['cultures']);
            if ((int) $st->fetchColumn() !== count($d['cultures'])) { $e[] = 'Culture ciblée invalide.'; }
        }
        return $e;
    }

    /** @return string|null nom de fichier, ou « ERR:message » */
    private function storeImage(array $file)
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return 'ERR:Le téléversement de l\'image a échoué (code ' . (int) $file['error'] . ').';
        }
        if ($file['size'] > 3 * 1024 * 1024) { return 'ERR:L\'image dépasse 3 Mo.'; }
        if (!is_uploaded_file($file['tmp_name'])) { return 'ERR:Fichier invalide.'; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        $info = @getimagesize($file['tmp_name']);
        if (!$ext || !$info || $info[0] < 200 || $info[1] < 120 || $info[0] > 8000 || $info[1] > 8000) {
            return 'ERR:Image invalide : formats JPG, PNG ou WebP, au moins 200×120 px.';
        }
        if (!is_dir(self::DIR_IMG)) { @mkdir(self::DIR_IMG, 0755, true); }
        $name = bin2hex(random_bytes(16));
        // Ré-encodage via GD (neutralise tout contenu exécutable caché dans le fichier), quand l'extension est disponible.
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
            if ($src) {
                $w = imagesx($src); $h = imagesy($src);
                $nw = min(1400, $w); $nh = (int) round($h * $nw / $w);
                $dst = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                $ok = imagejpeg($dst, self::DIR_IMG . $name . '.jpg', 84);
                imagedestroy($src); imagedestroy($dst);
                return $ok ? $name . '.jpg' : 'ERR:Impossible d\'enregistrer l\'image.';
            }
        }
        return move_uploaded_file($file['tmp_name'], self::DIR_IMG . $name . '.' . $ext) ? $name . '.' . $ext : 'ERR:Impossible d\'enregistrer l\'image.';
    }

    private function dropImage(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) && is_file(self::DIR_IMG . $name)) {
            @unlink(self::DIR_IMG . $name);
        }
    }

    private function save(?array $f, array $d, ?string $newImage, bool $removeImage): void
    {
        $image = $f['image'] ?? null;
        if ($newImage) { $image = $newImage; } elseif ($removeImage) { $image = null; }
        $p = [
            'titre' => $d['titre'], 'dc' => $d['description_courte'], 'dd' => $d['description_detaillee'] ?: null, 'cat' => $d['categorie'],
            'obj' => $d['objectifs'] ?: null, 'prog' => $d['programme'] ?: null, 'pub' => $d['public_cible'] ?: null, 'niv' => $d['niveau'],
            'd1' => $this->dt($d['date_debut']), 'd2' => $this->dt($d['date_fin']), 'h' => (int) $d['duree_heures'], 'lieu' => $d['lieu'],
            'gov' => $d['gouvernorat'] ?: null, 'form' => $d['formateur'] ?: null, 'cap' => (int) $d['capacite_max'], 'img' => $image,
            'cond' => $d['conditions'] ?: null, 'sp' => $d['statut_publication'], 'io' => (int) $d['inscriptions_ouvertes'],
            'ol' => $d['ouverture_inscriptions_le'] !== '' ? $this->dt($d['ouverture_inscriptions_le']) : null, 'al' => (int) $d['annulation_limite_jours'],
            'ee' => (int) $d['exige_exploitation'], 'sols' => $d['sols_cibles'] ? implode(',', $d['sols_cibles']) : null,
            'irr' => $d['irrigations_cibles'] ? implode(',', $d['irrigations_cibles']) : null,
        ];
        $this->db->beginTransaction();
        try {
            if ($f) {
                $this->db->prepare(
                    'UPDATE formations SET titre=:titre, description_courte=:dc, description_detaillee=:dd, categorie=:cat, objectifs=:obj, programme=:prog, public_cible=:pub,
                        niveau=:niv, date_debut=:d1, date_fin=:d2, duree_heures=:h, lieu=:lieu, gouvernorat=:gov, formateur=:form, capacite_max=:cap, image=:img, conditions=:cond,
                        statut_publication=:sp, inscriptions_ouvertes=:io, ouverture_inscriptions_le=:ol, annulation_limite_jours=:al, exige_exploitation=:ee, sols_cibles=:sols, irrigations_cibles=:irr
                     WHERE id = :id'
                )->execute($p + ['id' => $f['id']]);
                $id = (int) $f['id'];
            } else {
                $this->db->prepare(
                    'INSERT INTO formations (titre, description_courte, description_detaillee, categorie, objectifs, programme, public_cible, niveau, date_debut, date_fin, duree_heures, lieu,
                        gouvernorat, formateur, capacite_max, image, conditions, statut_publication, inscriptions_ouvertes, ouverture_inscriptions_le, annulation_limite_jours, exige_exploitation,
                        sols_cibles, irrigations_cibles, created_by)
                     VALUES (:titre,:dc,:dd,:cat,:obj,:prog,:pub,:niv,:d1,:d2,:h,:lieu,:gov,:form,:cap,:img,:cond,:sp,:io,:ol,:al,:ee,:sols,:irr,:by)'
                )->execute($p + ['by' => self::currentUserId()]);
                $id = (int) $this->db->lastInsertId();
            }
            $this->db->prepare('DELETE FROM formation_cultures WHERE formation_id = :f')->execute(['f' => $id]);
            foreach ($d['cultures'] as $cid) {
                $this->db->prepare('INSERT INTO formation_cultures (formation_id, culture_id) VALUES (:f, :c)')->execute(['f' => $id, 'c' => $cid]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            if ($newImage) { $this->dropImage($newImage); }
            flash('error', 'Enregistrement impossible : erreur technique.');
            redirect($f ? 'admin_formation_edit' : 'admin_formation_create', $f ? ['id' => $f['id']] : []);
        }
        if (($newImage || $removeImage) && !empty($f['image'])) { $this->dropImage($f['image']); }

        $msg = $f ? 'Formation « ' . $d['titre'] . ' » mise à jour.' : 'Formation « ' . $d['titre'] . ' » créée' . ($d['statut_publication'] === 'publiee' ? ' et publiée : elle est visible dans le catalogue des agriculteurs.' : ' en brouillon (non visible des agriculteurs).');
        if ($f && ($f['date_debut'] !== $p['d1'] || $f['date_fin'] !== $p['d2'] || $f['lieu'] !== $p['lieu'])) {
            $us = $this->db->prepare("SELECT user_id FROM inscriptions_formations WHERE formation_id = :f AND statut IN ('en_attente','confirmee')");
            $us->execute(['f' => $id]);
            $n = 0;
            foreach ($us->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                $this->notify((int) $uid, 'systeme', 'Formation modifiée', 'La date ou le lieu de « ' . $d['titre'] . ' » a changé. Consultez les nouvelles informations.', url('mes_formations'));
                $n++;
            }
            if ($n) { $msg .= ' Les ' . $n . ' inscrit(s) ont été prévenus dans l\'application du changement de date ou de lieu.'; }
        }
        $this->audit($f ? 'formation_update' : 'formation_create', $d['titre']);
        flash('success', $msg);
        redirect('admin_formations_gestion');
    }

    public function delete(): void
    {
        $this->requirePost('admin_formations_gestion');
        $f = $this->formationOr404((int) ($_POST['id'] ?? 0));
        $ended = strtotime($f['date_fin']) < time();
        if ((int) $f['nb_total'] === 0) {
            $this->db->prepare('DELETE FROM formations WHERE id = :id')->execute(['id' => $f['id']]);
            $this->dropImage($f['image']);
            $this->audit('formation_delete', $f['titre']);
            flash('success', 'Formation « ' . $f['titre'] . ' » supprimée définitivement (aucune inscription n\'était liée).');
        } elseif ((int) $f['reserved'] > 0 && !$ended) {
            flash('error', 'Suppression impossible : ' . (int) $f['reserved'] . ' inscription(s) en attente ou confirmée(s). Traitez-les d\'abord (refus ou annulation), ou dépubliez la formation pour la masquer.');
        } else {
            $this->db->prepare("UPDATE formations SET archived_at = NOW(), statut_publication = 'brouillon' WHERE id = :id")->execute(['id' => $f['id']]);
            $this->audit('formation_archive', $f['titre']);
            flash('success', 'Formation « ' . $f['titre'] . ' » archivée : retirée du catalogue, mais son historique d\'inscriptions et ses statistiques sont conservés.');
        }
        redirect('admin_formations_gestion');
    }

    public function togglePublish(): void
    {
        $this->requirePost('admin_formations_gestion');
        $f = $this->formationOr404((int) ($_POST['id'] ?? 0));
        if ($f['archived_at']) { $this->notFound(); }
        if ($f['statut_publication'] === 'brouillon') {
            if (str_len((string) $f['description_detaillee']) < 30 || !fm_lines($f['objectifs']) || !fm_lines($f['programme'])) {
                flash('error', 'Pour publier, complétez d\'abord la description détaillée, les objectifs et le programme (bouton Modifier).');
                redirect('admin_formations_gestion');
            }
            $new = 'publiee';
        } else {
            $new = 'brouillon';
        }
        $this->db->prepare('UPDATE formations SET statut_publication = :s WHERE id = :id')->execute(['s' => $new, 'id' => $f['id']]);
        $this->audit($new === 'publiee' ? 'formation_publish' : 'formation_unpublish', $f['titre']);
        flash('success', $new === 'publiee' ? '« ' . $f['titre'] . ' » est publiée et visible des agriculteurs.' : '« ' . $f['titre'] . ' » est dépubliée. Les inscriptions existantes sont conservées.');
        redirect('admin_formations_gestion');
    }

    public function toggleOpen(): void
    {
        $this->requirePost('admin_formations_gestion');
        $f = $this->formationOr404((int) ($_POST['id'] ?? 0));
        $new = $f['inscriptions_ouvertes'] ? 0 : 1;
        $this->db->prepare('UPDATE formations SET inscriptions_ouvertes = :o WHERE id = :id')->execute(['o' => $new, 'id' => $f['id']]);
        $this->audit($new ? 'formation_open' : 'formation_close', $f['titre']);
        flash('success', $new ? 'Inscriptions rouvertes pour « ' . $f['titre'] . ' ».' : 'Inscriptions fermées pour « ' . $f['titre'] . ' ».');
        redirect('admin_formations_gestion');
    }

    // =============================================================== inscriptions
    private const INSC_SORTS = ['date' => 'i.created_at', 'nom' => 'u.nom', 'formation' => 'f.titre', 'statut' => 'i.statut', 'gouvernorat' => 'u.gouvernorat'];

    private function inscFilters(array $g): array
    {
        $per = (int) ($g['per'] ?? 10);
        $sort = $this->s($g, 'sort');
        $d = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->s($g, $k, 10)) ? $this->s($g, $k, 10) : '';
        return [
            'q' => $this->s($g, 'q'), 'formation' => max(0, (int) ($g['formation'] ?? 0)),
            'gouvernorat' => in_array($this->s($g, 'gouvernorat'), tn_governorates(), true) ? $this->s($g, 'gouvernorat') : '',
            'statut' => isset(fm_insc_statuts()[$this->s($g, 'statut')]) ? $this->s($g, 'statut') : '',
            'du' => $d('du'), 'au' => $d('au'),
            'sort' => isset(self::INSC_SORTS[$sort]) ? $sort : 'date', 'dir' => $this->s($g, 'dir') === 'asc' ? 'asc' : 'desc',
            'per' => in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10, 'page' => max(1, (int) ($g['page'] ?? 1)),
        ];
    }

    private function inscWhere(array $f): array
    {
        $c = ['1=1']; $p = [];
        if ($f['q'] !== '') {
            $like = $this->like($f['q']);
            $c[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.username LIKE :q3 OR u.email LIKE :q4 OR u.telephone LIKE :q5 OR f.titre LIKE :q6 OR CONCAT(u.prenom, \' \', u.nom) LIKE :q7)';
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like, 'q6' => $like, 'q7' => $like];
        }
        if ($f['formation'] > 0) { $c[] = 'i.formation_id = :fo'; $p['fo'] = $f['formation']; }
        if ($f['gouvernorat'] !== '') { $c[] = 'u.gouvernorat = :go'; $p['go'] = $f['gouvernorat']; }
        if ($f['statut'] !== '') { $c[] = 'i.statut = :st'; $p['st'] = $f['statut']; }
        if ($f['du'] !== '') { $c[] = 'i.created_at >= :du'; $p['du'] = $f['du'] . ' 00:00:00'; }
        if ($f['au'] !== '') { $c[] = 'i.created_at <= :au'; $p['au'] = $f['au'] . ' 23:59:59'; }
        return ['WHERE ' . implode(' AND ', $c), $p];
    }

    private const INSC_FROM = 'FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id JOIN users u ON u.id = i.user_id LEFT JOIN exploitations e ON e.id = i.exploitation_id';

    public function inscriptions(): void
    {
        $f = $this->inscFilters($_GET);
        [$where, $p] = $this->inscWhere($f);
        $cnt = $this->db->prepare('SELECT COUNT(*) ' . self::INSC_FROM . ' ' . $where);
        $cnt->execute($p);
        $total = (int) $cnt->fetchColumn();
        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        $dir = $f['dir'] === 'asc' ? 'ASC' : 'DESC';
        $st = $this->db->prepare(
            'SELECT i.id, i.statut, i.created_at, i.formation_id, f.titre, f.categorie, u.id AS uid, u.nom, u.prenom, u.username, u.email, u.telephone, u.gouvernorat, e.nom AS expl_nom '
            . self::INSC_FROM . ' ' . $where . ' ORDER BY ' . self::INSC_SORTS[$f['sort']] . " $dir, i.id DESC LIMIT " . $f['per'] . ' OFFSET ' . (($page - 1) * $f['per'])
        );
        $st->execute($p);
        $counts = $this->db->query("SELECT statut, COUNT(*) FROM inscriptions_formations GROUP BY statut")->fetchAll(PDO::FETCH_KEY_PAIR);
        $q = $f; unset($q['page']);
        if ($q['sort'] === 'date' && $q['dir'] === 'desc') { unset($q['sort'], $q['dir']); }
        if ($q['per'] === 10) { unset($q['per']); }
        $this->render('admin/formations/inscriptions', $this->assets() + [
            'title' => 'Inscriptions', 'items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f,
            'query' => array_filter($q, fn($v) => $v !== '' && $v !== 0), 'counts' => $counts, 'perChoices' => self::PER_PAGE_CHOICES, 'govs' => tn_governorates(),
            'formations' => $this->db->query('SELECT id, titre FROM formations WHERE archived_at IS NULL ORDER BY date_debut DESC')->fetchAll(),
        ], 'app');
    }

    public function inscription(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $st = $this->db->prepare(
            'SELECT i.*, f.titre, f.categorie, f.date_debut, f.date_fin, f.lieu, f.capacite_max, f.duree_heures, f.annulation_limite_jours, f.archived_at, f.statut_publication, f.inscriptions_ouvertes, f.ouverture_inscriptions_le,
                    u.nom, u.prenom, u.username, u.email, u.telephone, u.gouvernorat, u.created_at AS user_since,
                    e.nom AS expl_nom, e.gouvernorat AS expl_gouv, e.superficie_ha, p.nom AS parc_nom, p.type_sol, p.methode_irrigation, p.surface_ha,
                    t.prenom AS t_prenom, t.nom AS t_nom, t.username AS t_username,
                    (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id = f.id AND x.statut IN (\'en_attente\',\'confirmee\')) AS reserved
             FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id JOIN users u ON u.id = i.user_id
             LEFT JOIN exploitations e ON e.id = i.exploitation_id LEFT JOIN parcelles p ON p.id = i.parcelle_id LEFT JOIN users t ON t.id = i.traite_par
             WHERE i.id = :id'
        );
        $st->execute(['id' => $id]);
        $r = $st->fetch();
        if (!$r) { $this->notFound(); }
        $cultures = [];
        if ($r['parcelle_id']) {
            $c = $this->db->prepare("SELECT c.nom FROM parcelle_cultures pc JOIN cultures c ON c.id = pc.culture_id WHERE pc.parcelle_id = :p AND pc.statut = 'en_cours'");
            $c->execute(['p' => $r['parcelle_id']]);
            $cultures = $c->fetchAll(PDO::FETCH_COLUMN);
        }
        $n = $this->db->prepare('SELECT * FROM notifications_formations WHERE inscription_id = :i ORDER BY id DESC');
        $n->execute(['i' => $id]);
        $others = $this->db->prepare("SELECT i.id, i.statut, f.titre, f.date_debut FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id WHERE i.user_id = :u AND i.id <> :i ORDER BY f.date_debut DESC LIMIT 5");
        $others->execute(['u' => $r['user_id'], 'i' => $id]);
        $this->audit('formation_inscription_view', '#' . $id);
        $this->render('admin/formations/inscription', $this->assets() + [
            'title' => 'Inscription #' . $id, 'r' => $r, 'cultures' => $cultures, 'notifs' => $n->fetchAll(), 'others' => $others->fetchAll(), 'channels' => (new FormationNotifier($this->db))->channels(),
        ], 'app');
    }

    public function decide(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requirePost('admin_inscriptions');
        $decision = $this->s($_POST, 'decision', 12);
        $motif = $this->s($_POST, 'motif', 255);
        $map = ['confirmer' => ['confirmee', 'confirmation', 'inscription_confirm'], 'refuser' => ['refusee', 'refus', 'inscription_refuse'], 'annuler' => ['annulee', 'annulation', 'inscription_cancel_admin']];
        if (!isset($map[$decision])) { $this->notFound(); }
        [$new, $event, $audit] = $map[$decision];

        $this->db->beginTransaction();
        $st = $this->db->prepare('SELECT i.*, f.titre, f.date_fin FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id WHERE i.id = :id FOR UPDATE');
        $st->execute(['id' => $id]);
        $r = $st->fetch();
        if (!$r) { $this->db->rollBack(); $this->notFound(); }
        $allowed = ['confirmer' => ['en_attente'], 'refuser' => ['en_attente'], 'annuler' => ['en_attente', 'confirmee']][$decision];
        if (!in_array($r['statut'], $allowed, true)) {
            $this->db->rollBack();
            flash('error', 'Cette inscription est déjà « ' . mb_strtolower(fm_insc_label($r['statut'])) . ' » : action impossible.');
            redirect('admin_inscription', ['id' => $id]);
        }
        $this->db->prepare(
            'UPDATE inscriptions_formations SET statut = :s, traite_par = :a, traite_le = NOW(), motif_refus = :m, annule_le = ' . ($new === 'annulee' ? 'NOW()' : 'NULL') . ' WHERE id = :id'
        )->execute(['s' => $new, 'a' => self::currentUserId(), 'm' => $decision === 'refuser' && $motif !== '' ? $motif : null, 'id' => $id]);
        $this->db->commit();

        $this->audit($audit, $r['titre'] . ' #' . $id);
        $label = ['confirmee' => 'confirmée', 'refusee' => 'refusée', 'annulee' => 'annulée'][$new];
        $this->notify((int) $r['user_id'], 'systeme', 'Inscription ' . $label, '« ' . $r['titre'] . ' » : votre inscription est ' . $label . '.', url('mes_formations'));
        $res = (new FormationNotifier($this->db))->dispatch($id, $event);
        $txt = ['envoye' => 'envoyé', 'echoue' => 'échec (voir l\'historique)', 'doublon_ignore' => 'déjà envoyé'];
        flash(in_array('echoue', $res, true) ? 'warn' : 'success', 'Inscription ' . $label . '. E-mail : ' . ($txt[$res['email'] ?? ''] ?? '—') . ' · SMS : ' . ($txt[$res['sms'] ?? ''] ?? '—') . '.');
        redirect('admin_inscription', ['id' => $id]);
    }

    // =============================================================== exports CSV (compatibles Excel)
    public function export(): void
    {
        $type = $this->s($_GET, 'type', 20);
        $rows = []; $head = []; $name = 'export';
        if ($type === 'inscriptions' || $type === 'participants') {
            $f = $this->inscFilters($_GET);
            if ($type === 'participants') { $f['statut'] = 'confirmee'; }
            [$where, $p] = $this->inscWhere($f);
            $st = $this->db->prepare(
                'SELECT u.nom, u.prenom, f.titre, u.telephone, u.email, u.gouvernorat, e.nom AS expl, i.created_at, i.statut ' . self::INSC_FROM . ' ' . $where . ' ORDER BY f.titre, u.nom LIMIT 20000'
            );
            $st->execute($p);
            $head = ['Nom', 'Prénom', 'Formation', 'Téléphone', 'E-mail', 'Gouvernorat', 'Exploitation', 'Date d\'inscription', 'Statut'];
            foreach ($st->fetchAll() as $r) {
                $rows[] = [$r['nom'], $r['prenom'], $r['titre'], $r['telephone'], $r['email'], $r['gouvernorat'], $r['expl'], $r['created_at'], fm_insc_label($r['statut'])];
            }
            $name = $type === 'participants' ? 'participants' : 'inscriptions';
        } elseif ($type === 'formations') {
            $per = FormationStats::period($_GET);
            $head = ['Formation', 'Domaine', 'Niveau', 'Début', 'Fin', 'Lieu', 'Capacité', 'Inscriptions', 'En attente', 'Confirmées', 'Refusées', 'Annulées', 'Taux de remplissage (%)'];
            foreach ((new FormationStats($this->db))->parFormation($per) as $r) {
                $rows[] = [$r['titre'], fm_cat_label($r['categorie']), fm_level_label($r['niveau']), $r['date_debut'], $r['date_fin'], $r['lieu'], $r['capacite_max'], $r['total'], $r['attente'], $r['confirmees'], $r['refusees'], $r['annulees'],
                    round(min(100, ($r['attente'] + $r['confirmees']) / max(1, $r['capacite_max']) * 100), 1)];
            }
            $name = 'rapport_formations';
        } elseif ($type === 'periode') {
            $per = FormationStats::period($_GET);
            $head = ['Mois', 'Inscriptions', 'En attente', 'Confirmées', 'Refusées', 'Annulées'];
            foreach ((new FormationStats($this->db))->parMois($per) as $r) {
                $rows[] = [$r['mois'], $r['total'], $r['attente'], $r['confirmees'], $r['refusees'], $r['annulees']];
            }
            $name = 'rapport_periode';
        } else {
            $this->notFound();
        }
        $this->audit('formation_export', $type);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="agrismart_' . $name . '_' . date('Ymd_His') . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $head, ';');
        foreach ($rows as $r) { fputcsv($out, array_map('fm_csv_cell', $r), ';'); }
        fclose($out);
        exit;
    }

    // =============================================================== historique des notifications
    public function notifs(): void
    {
        $g = $_GET;
        $f = [
            'canal' => in_array($this->s($g, 'canal'), ['email', 'sms'], true) ? $this->s($g, 'canal') : '',
            'statut' => in_array($this->s($g, 'statut'), ['envoye', 'en_attente', 'echoue'], true) ? $this->s($g, 'statut') : '',
            'evenement' => isset(fm_events()[$this->s($g, 'evenement')]) ? $this->s($g, 'evenement') : '', 'q' => $this->s($g, 'q'),
        ];
        $c = ['1=1']; $p = [];
        foreach (['canal' => 'n.canal', 'statut' => 'n.statut', 'evenement' => 'n.evenement'] as $k => $col) {
            if ($f[$k] !== '') { $c[] = "$col = :$k"; $p[$k] = $f[$k]; }
        }
        if ($f['q'] !== '') {
            $like = $this->like($f['q']);
            $c[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.email LIKE :q3 OR u.telephone LIKE :q4 OR fo.titre LIKE :q5)';
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like];
        }
        $from = 'FROM notifications_formations n JOIN users u ON u.id = n.user_id JOIN inscriptions_formations i ON i.id = n.inscription_id JOIN formations fo ON fo.id = i.formation_id WHERE ' . implode(' AND ', $c);
        $cnt = $this->db->prepare("SELECT COUNT(*) $from");
        $cnt->execute($p);
        $total = (int) $cnt->fetchColumn();
        $pages = max(1, (int) ceil($total / 20));
        $page = min(max(1, (int) ($g['page'] ?? 1)), $pages);
        $st = $this->db->prepare("SELECT n.*, u.nom, u.prenom, u.username, u.email, u.telephone, fo.titre, i.id AS insc_id $from ORDER BY n.id DESC LIMIT 20 OFFSET " . (($page - 1) * 20));
        $st->execute($p);
        $sum = $this->db->query("SELECT statut, COUNT(*) FROM notifications_formations GROUP BY statut")->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->render('admin/formations/notifs', $this->assets() + [
            'title' => 'Notifications', 'items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f,
            'query' => array_filter($f, fn($v) => $v !== ''), 'sum' => $sum, 'channels' => (new FormationNotifier($this->db))->channels(),
            'maxAttempts' => (require __DIR__ . '/../config/notifications.php')['max_attempts'],
        ], 'app');
    }

    public function notifRetry(): void
    {
        $this->requirePost('admin_formations_notifs');
        $id = (int) ($_POST['id'] ?? 0);
        $r = (new FormationNotifier($this->db))->retry($id);
        $this->audit('formation_notif_retry', '#' . $id);
        flash($r === 'envoye' ? 'success' : 'error', $r === 'envoye' ? 'Notification envoyée.' : 'Envoi non abouti : consultez le motif dans l\'historique (le nombre maximal de tentatives est peut-être atteint).');
        redirect('admin_formations_notifs', array_filter(['statut' => $this->s($_POST, 'back_statut', 12)]));
    }

    public function notifRetryAll(): void
    {
        $this->requirePost('admin_formations_notifs');
        $r = (new FormationNotifier($this->db))->retryFailed();
        $this->audit('formation_notif_retry_all', json_encode($r));
        flash($r['echoue'] > 0 ? 'warn' : 'success', $r['envoye'] . ' notification(s) envoyée(s), ' . $r['echoue'] . ' encore en échec.');
        redirect('admin_formations_notifs');
    }
}
