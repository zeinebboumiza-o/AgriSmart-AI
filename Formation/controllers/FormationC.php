<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/formations_helpers.php';
require_once __DIR__ . '/../core/FormationRecommender.php';
require_once __DIR__ . '/../core/FormationNotifier.php';

/**
 * Espace agriculteur du module « Formations agricoles » :
 * catalogue, recommandations, détail, inscription, « Mes formations », annulation.
 */
class FormationC extends BaseController
{
    private const PER_PAGE = 9;
    private const SORTS = ['date' => 'Date (la plus proche)', 'popularite' => 'Popularité', 'recent' => 'Ajoutées récemment'];
    private const DISPOS = ['ouverte' => 'Inscriptions ouvertes', 'bientot' => 'Bientôt disponibles', 'complete' => 'Complètes'];

    /** SELECT de base : formations publiées avec places occupées, popularité et inscription de l'utilisateur courant. */
    private function baseSelect(): string
    {
        return "SELECT f.*,
                  (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id = f.id AND i.statut IN ('en_attente','confirmee')) AS reserved,
                  (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id = f.id AND i.statut <> 'annulee') AS popularite,
                  (SELECT i.statut FROM inscriptions_formations i WHERE i.formation_id = f.id AND i.user_id = :me) AS mon_statut
                FROM formations f
                WHERE f.statut_publication = 'publiee' AND f.archived_at IS NULL";
    }

    private function introuvable(): void
    {
        http_response_code(404);
        echo '404 - Page introuvable';
        exit;
    }

    // ------------------------------------------------------------------ catalogue
    public function home(): void
    {
        $me = self::currentUserId();
        $g = $_GET;
        $s = fn($k) => is_string($g[$k] ?? null) ? trim($g[$k]) : '';
        $date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $s($k)) && strtotime($s($k)) !== false ? $s($k) : '';
        $f = [
            'q' => substr($s('q'), 0, 100),
            'categorie' => isset(fm_categories()[$s('categorie')]) ? $s('categorie') : '',
            'niveau' => isset(fm_levels()[$s('niveau')]) ? $s('niveau') : '',
            'dispo' => isset(self::DISPOS[$s('dispo')]) ? $s('dispo') : '',
            'du' => $date('du'), 'au' => $date('au'),
            'tri' => isset(self::SORTS[$s('tri')]) ? $s('tri') : 'date',
            'page' => max(1, (int) ($g['page'] ?? 1)),
        ];
        $c = ['t.date_fin >= NOW()'];
        $p = ['me' => $me];
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $c[] = '(t.titre LIKE :q1 OR t.description_courte LIKE :q2 OR t.description_detaillee LIKE :q3 OR t.formateur LIKE :q4 OR t.lieu LIKE :q5)';
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like];
        }
        if ($f['categorie'] !== '') { $c[] = 't.categorie = :cat'; $p['cat'] = $f['categorie']; }
        if ($f['niveau'] !== '') { $c[] = 't.niveau = :niv'; $p['niv'] = $f['niveau']; }
        if ($f['du'] !== '') { $c[] = 't.date_debut >= :du'; $p['du'] = $f['du'] . ' 00:00:00'; }
        if ($f['au'] !== '') { $c[] = 't.date_debut <= :au'; $p['au'] = $f['au'] . ' 23:59:59'; }
        if ($f['dispo'] === 'ouverte') {
            $c[] = 't.inscriptions_ouvertes = 1 AND (t.ouverture_inscriptions_le IS NULL OR t.ouverture_inscriptions_le <= NOW()) AND t.date_debut > NOW() AND t.reserved < t.capacite_max';
        } elseif ($f['dispo'] === 'bientot') {
            $c[] = 't.ouverture_inscriptions_le > NOW()';
        } elseif ($f['dispo'] === 'complete') {
            $c[] = 't.reserved >= t.capacite_max';
        }
        $order = ['date' => 't.date_debut ASC', 'popularite' => 't.popularite DESC, t.date_debut ASC', 'recent' => 't.created_at DESC'][$f['tri']];
        $wrapped = 'SELECT t.* FROM (' . $this->baseSelect() . ') t WHERE ' . implode(' AND ', $c);

        $st = $this->db->prepare('SELECT COUNT(*) FROM (' . $wrapped . ') x');
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($f['page'], $pages);
        $st = $this->db->prepare($wrapped . ' ORDER BY ' . $order . ', t.id ASC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE));
        $st->execute($p);
        $items = $st->fetchAll();

        $filtered = $f['q'] !== '' || $f['categorie'] !== '' || $f['niveau'] !== '' || $f['dispo'] !== '' || $f['du'] !== '' || $f['au'] !== '';

        // Indicateurs personnels (valeurs réelles)
        $k = $this->db->prepare(
            "SELECT
               (SELECT COUNT(*) FROM formations WHERE statut_publication = 'publiee' AND archived_at IS NULL AND date_fin >= NOW()) AS disponibles,
               (SELECT COUNT(*) FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id WHERE i.user_id = :a AND i.statut = 'confirmee' AND f.date_fin < NOW()) AS suivies,
               (SELECT COUNT(*) FROM inscriptions_formations WHERE user_id = :b AND statut <> 'annulee') AS inscriptions"
        );
        $k->execute(['a' => $me, 'b' => $me]);
        $kpi = $k->fetch();
        $nx = $this->db->prepare(
            "SELECT f.id, f.titre, f.date_debut, f.lieu FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id
             WHERE i.user_id = :u AND i.statut = 'confirmee' AND f.date_fin >= NOW() ORDER BY f.date_debut ASC LIMIT 1"
        );
        $nx->execute(['u' => $me]);
        $kpi['prochaine'] = $nx->fetch() ?: null;

        // Recommandations personnalisées (uniquement sans filtre actif, pour garder le catalogue lisible)
        $recos = [];
        $profile = (new FormationRecommender($this->db))->profile($me);
        if (!$filtered && $page === 1) {
            $all = $this->db->prepare('SELECT t.* FROM (' . $this->baseSelect() . ') t WHERE t.date_fin >= NOW() AND t.date_debut > NOW() AND t.mon_statut IS NULL');
            $all->execute(['me' => $me]);
            $rows = $all->fetchAll();
            $scores = (new FormationRecommender($this->db))->score($rows, $profile);
            uasort($scores, fn($a, $b) => $b['score'] <=> $a['score']);
            $byId = [];
            foreach ($rows as $r) { $byId[(int) $r['id']] = $r; }
            foreach (array_slice($scores, 0, 3, true) as $id => $sc) {
                $recos[] = $byId[$id] + ['reasons' => $sc['reasons'], 'score' => $sc['score']];
            }
        }

        $this->render('formations/index', [
            'title' => 'Formations agricoles', 'space' => 'farmer', 'extraCss' => ['formations.css'], 'extraJs' => ['formations.js'],
            'items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f, 'filtered' => $filtered,
            'query' => array_filter(array_diff_key($f, ['page' => 1]), fn($v, $k) => $v !== '' && !($k === 'tri' && $v === 'date'), ARRAY_FILTER_USE_BOTH),
            'kpi' => $kpi, 'recos' => $recos, 'profile' => $profile,
            'sorts' => self::SORTS, 'dispos' => self::DISPOS, 'hasParcelles' => route_exists('parcelles'),
            'firstName' => ($u = $this->findUserById($me)) ? ($u->getPrenom() ?: $u->getUsername()) : '',
        ], 'app');
    }

    // ------------------------------------------------------------------ détail
    /** Formation publiée, ou (lecture seule) formation dépubliée/archivée dans laquelle l'utilisateur est déjà inscrit. */
    private function publishedOr404(int $id): array
    {
        $sql = str_replace("WHERE f.statut_publication = 'publiee' AND f.archived_at IS NULL", "WHERE ((f.statut_publication = 'publiee' AND f.archived_at IS NULL) OR EXISTS (SELECT 1 FROM inscriptions_formations h WHERE h.formation_id = f.id AND h.user_id = :me2))", $this->baseSelect());
        $st = $this->db->prepare($sql . ' AND f.id = :id');
        $st->execute(['me' => self::currentUserId(), 'me2' => self::currentUserId(), 'id' => $id]);
        $f = $st->fetch();
        if (!$f) {
            $this->introuvable();
        }
        return $f;
    }

    public function show(): void
    {
        $f = $this->publishedOr404((int) ($_GET['id'] ?? 0));
        $me = self::currentUserId();
        $insc = $this->myInscription((int) $f['id'], $me);

        $cult = $this->db->prepare('SELECT c.nom FROM formation_cultures fc JOIN cultures c ON c.id = fc.culture_id WHERE fc.formation_id = :f ORDER BY c.nom');
        $cult->execute(['f' => $f['id']]);

        $rec = new FormationRecommender($this->db);
        $why = $rec->score([$f], $rec->profile($me))[(int) $f['id']]['reasons'] ?? [];

        $sim = $this->db->prepare($this->baseSelect() . ' AND f.id <> :id AND f.date_fin >= NOW() AND f.categorie = :c ORDER BY f.date_debut LIMIT 3');
        $sim->execute(['me' => $me, 'id' => $f['id'], 'c' => $f['categorie']]);

        $this->render('formations/show', [
            'title' => $f['titre'], 'space' => 'farmer', 'extraCss' => ['formations.css'], 'extraJs' => ['formations.js'],
            'f' => $f, 'insc' => $insc, 'cultures' => $cult->fetchAll(PDO::FETCH_COLUMN), 'why' => $why, 'similar' => $sim->fetchAll(),
        ], 'app');
    }

    private function myInscription(int $formationId, int $userId): ?array
    {
        $st = $this->db->prepare('SELECT * FROM inscriptions_formations WHERE formation_id = :f AND user_id = :u');
        $st->execute(['f' => $formationId, 'u' => $userId]);
        return $st->fetch() ?: null;
    }

    // ------------------------------------------------------------------ inscription
    public function register(): void
    {
        $f = $this->publishedOr404((int) ($_GET['id'] ?? $_POST['formation_id'] ?? 0));
        $me = self::currentUserId();
        $user = $this->findUserById($me);
        $insc = $this->myInscription((int) $f['id'], $me);

        if ($insc && in_array($insc['statut'], ['en_attente', 'confirmee'], true)) {
            flash('info', 'Vous êtes déjà inscrit(e) à cette formation.');
            redirect('mes_formations');
        }
        $etat = fm_etat($f);
        $blocked = null;
        if ($insc && $insc['statut'] === 'refusee') {
            $blocked = 'Votre précédente demande pour cette formation n\'a pas été retenue : vous ne pouvez pas la renouveler.';
        } elseif (!$etat[3]) {
            $blocked = $etat[0] === 'complete' ? 'Cette formation est complète : il n\'y a plus de place disponible.' : 'Les inscriptions ne sont pas ouvertes pour cette formation (' . mb_strtolower($etat[1]) . ').';
        }

        $ex = $this->db->prepare('SELECT id, nom, gouvernorat FROM exploitations WHERE user_id = :u ORDER BY nom');
        $ex->execute(['u' => $me]);
        $exploitations = $ex->fetchAll();
        $pa = $this->db->prepare(
            "SELECT p.id, p.nom, p.exploitation_id, p.surface_ha FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id
             WHERE e.user_id = :u AND p.statut <> 'archivee' ORDER BY p.nom"
        );
        $pa->execute(['u' => $me]);
        $parcelles = $pa->fetchAll();

        $phoneOk = SmsGateway::normalize($user->getTelephone()) !== null;
        $emailOk = filter_var($user->getEmail(), FILTER_VALIDATE_EMAIL) !== false;
        $old = ['exploitation_id' => '', 'parcelle_id' => '', 'motivation' => '', 'telephone' => ''];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$blocked) {
            $old = [
                'exploitation_id' => (string) (int) ($_POST['exploitation_id'] ?? 0), 'parcelle_id' => (string) (int) ($_POST['parcelle_id'] ?? 0),
                'motivation' => substr(trim((string) ($_POST['motivation'] ?? '')), 0, 600), 'telephone' => trim((string) ($_POST['telephone'] ?? '')),
            ];
            $errors = $this->validateRegistration($f, $old, $emailOk, $phoneOk, $exploitations, $parcelles, $_POST);
            if (!$errors) {
                $result = $this->saveRegistration($f, $old, $phoneOk ? null : SmsGateway::normalize($old['telephone']));
                if (is_int($result)) {
                    $this->audit('formation_inscription', $f['titre']);
                    $this->afterRequest($result, $f, $user);
                    redirect('formation_success', ['id' => $result]);
                }
                $errors[] = $result;
            }
        }

        $this->render('formations/register', [
            'title' => 'Inscription : ' . $f['titre'], 'space' => 'farmer', 'extraCss' => ['formations.css'], 'extraJs' => ['formations.js'],
            'f' => $f, 'user' => $user, 'exploitations' => $exploitations, 'parcelles' => $parcelles, 'old' => $old, 'errors' => $errors,
            'blocked' => $blocked, 'phoneOk' => $phoneOk, 'emailOk' => $emailOk, 'reactivation' => $insc && $insc['statut'] === 'annulee',
        ], 'app');
    }

    private function validateRegistration(array $f, array $old, bool $emailOk, bool $phoneOk, array $expl, array $parc, array $post): array
    {
        $e = [];
        if (!$this->csrfOk($post)) {
            return ['Jeton de sécurité invalide. Veuillez recharger la page et réessayer.'];
        }
        if (!$emailOk) {
            $e[] = 'L\'adresse e-mail de votre compte est invalide : ' . (route_exists('profil') ? 'corrigez-la dans « Mon profil »' : 'demandez à l\'administrateur de la corriger') . ' pour recevoir vos confirmations.';
        }
        if (!$phoneOk && SmsGateway::normalize($old['telephone']) === null) {
            $e[] = 'Numéro de téléphone mobile invalide : saisissez 8 chiffres commençant par 2, 4, 5 ou 9 (ex. 22 123 456).';
        }
        $eid = (int) $old['exploitation_id'];
        $pid = (int) $old['parcelle_id'];
        $exIds = array_map('intval', array_column($expl, 'id'));
        if ($eid > 0 && !in_array($eid, $exIds, true)) {
            $e[] = 'Exploitation invalide.';
        }
        if ((int) $f['exige_exploitation'] === 1 && $eid <= 0) {
            $e[] = 'Cette formation nécessite de choisir l\'exploitation concernée.';
        }
        if ($pid > 0) {
            $ok = false;
            foreach ($parc as $p) {
                if ((int) $p['id'] === $pid && (int) $p['exploitation_id'] === $eid) { $ok = true; }
            }
            if (!$ok) { $e[] = 'La parcelle choisie n\'appartient pas à l\'exploitation sélectionnée.'; }
        }
        if (str_len($old['motivation']) > 600) {
            $e[] = 'Votre message est limité à 600 caractères.';
        }
        if (($post['confirm'] ?? '') !== '1') {
            $e[] = 'Veuillez confirmer votre demande avant de l\'envoyer.';
        }
        return $e;
    }

    /** @return int|string identifiant de l'inscription, ou message d'erreur */
    private function saveRegistration(array $f, array $d, ?string $newPhone)
    {
        $me = self::currentUserId();
        try {
            $this->db->beginTransaction();
            // Verrou sur la formation : deux inscriptions simultanées ne peuvent pas dépasser la capacité.
            $lock = $this->db->prepare('SELECT * FROM formations WHERE id = :id AND statut_publication = \'publiee\' AND archived_at IS NULL FOR UPDATE');
            $lock->execute(['id' => $f['id']]);
            $fresh = $lock->fetch();
            if (!$fresh) {
                $this->db->rollBack();
                return 'Cette formation n\'est plus disponible.';
            }
            $cnt = $this->db->prepare("SELECT COUNT(*) FROM inscriptions_formations WHERE formation_id = :f AND statut IN ('en_attente','confirmee')");
            $cnt->execute(['f' => $f['id']]);
            $fresh['reserved'] = (int) $cnt->fetchColumn();
            $etat = fm_etat($fresh);
            if (!$etat[3]) {
                $this->db->rollBack();
                return $etat[0] === 'complete' ? 'Désolé, la dernière place vient d\'être prise : cette formation est maintenant complète.' : 'Les inscriptions ne sont plus ouvertes pour cette formation.';
            }
            $ex = $this->db->prepare('SELECT id, statut FROM inscriptions_formations WHERE formation_id = :f AND user_id = :u FOR UPDATE');
            $ex->execute(['f' => $f['id'], 'u' => $me]);
            $row = $ex->fetch();
            $params = [
                'e' => (int) $d['exploitation_id'] > 0 ? (int) $d['exploitation_id'] : null,
                'p' => (int) $d['parcelle_id'] > 0 ? (int) $d['parcelle_id'] : null,
                'm' => $d['motivation'] !== '' ? $d['motivation'] : null,
            ];
            if ($row) {
                if ($row['statut'] !== 'annulee') {
                    $this->db->rollBack();
                    return 'Vous avez déjà une demande pour cette formation.';
                }
                $this->db->prepare(
                    "UPDATE inscriptions_formations SET statut = 'en_attente', cycle = cycle + 1, exploitation_id = :e, parcelle_id = :p, motivation = :m,
                            motif_refus = NULL, traite_par = NULL, traite_le = NULL, annule_le = NULL, created_at = NOW() WHERE id = :id"
                )->execute($params + ['id' => $row['id']]);
                $id = (int) $row['id'];
            } else {
                $this->db->prepare(
                    'INSERT INTO inscriptions_formations (formation_id, user_id, exploitation_id, parcelle_id, motivation) VALUES (:f, :u, :e, :p, :m)'
                )->execute($params + ['f' => $f['id'], 'u' => $me]);
                $id = (int) $this->db->lastInsertId();
            }
            if ($newPhone !== null) {
                $this->db->prepare('UPDATE users SET telephone = :t WHERE id = :u')->execute(['t' => $newPhone, 'u' => $me]);
            }
            $this->db->commit();
            return $id;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            return $e->getCode() === '23000' ? 'Vous êtes déjà inscrit(e) à cette formation.' : 'Une erreur technique est survenue. Veuillez réessayer.';
        }
    }

    /** Après enregistrement : alertes in-app + notifications SMS/e-mail (un échec d'envoi ne bloque jamais l'inscription). */
    private function afterRequest(int $inscId, array $f, Utilisateur $user): void
    {
        $this->notify($user->getId(), 'systeme', 'Demande d\'inscription reçue', '« ' . $f['titre'] . ' » : votre demande est en attente de validation.', url('mes_formations'));
        foreach ($this->db->query("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
            $this->notify((int) $adminId, 'systeme', 'Nouvelle demande d\'inscription', $user->getFullName() . ' souhaite suivre « ' . $f['titre'] . ' ».', url('admin_inscription', ['id' => $inscId]));
        }
        (new FormationNotifier($this->db))->dispatch($inscId, 'demande_recue');
    }

    public function success(): void
    {
        $st = $this->db->prepare(
            'SELECT i.id AS insc_id, i.statut AS insc_statut, i.created_at AS insc_date, f.*,
                    (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id = f.id AND x.statut IN (\'en_attente\',\'confirmee\')) AS reserved
             FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id WHERE i.id = :id AND i.user_id = :u'
        );
        $st->execute(['id' => (int) ($_GET['id'] ?? 0), 'u' => self::currentUserId()]);
        $r = $st->fetch();
        if (!$r) {
            $this->introuvable();
        }
        $n = $this->db->prepare("SELECT canal, statut FROM notifications_formations WHERE inscription_id = :i AND evenement = 'demande_recue'");
        $n->execute(['i' => $r['insc_id']]);
        $this->render('formations/success', [
            'title' => 'Demande envoyée', 'space' => 'farmer', 'extraCss' => ['formations.css'], 'extraJs' => ['formations.js'],
            'f' => $r, 'notifs' => array_column($n->fetchAll(), 'statut', 'canal'),
        ], 'app');
    }

    // ------------------------------------------------------------------ mes formations
    public function mine(): void
    {
        $st = $this->db->prepare(
            "SELECT f.*, i.id AS insc_id, i.statut AS insc_statut, i.created_at AS insc_date, i.motif_refus, i.cycle,
                    e.nom AS expl_nom, p.nom AS parc_nom,
                    (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id = f.id AND x.statut IN ('en_attente','confirmee')) AS reserved
             FROM inscriptions_formations i
             JOIN formations f ON f.id = i.formation_id
             LEFT JOIN exploitations e ON e.id = i.exploitation_id
             LEFT JOIN parcelles p ON p.id = i.parcelle_id
             WHERE i.user_id = :u ORDER BY f.date_debut DESC"
        );
        $st->execute(['u' => self::currentUserId()]);
        $now = time();
        $groups = ['a_venir' => [], 'en_attente' => [], 'terminee' => [], 'refusee' => [], 'annulee' => []];
        foreach ($st->fetchAll() as $r) {
            $key = $r['insc_statut'] === 'confirmee' ? (fm_ts($r['date_fin']) < $now ? 'terminee' : 'a_venir') : $r['insc_statut'];
            $groups[$key][] = $r;
        }
        usort($groups['a_venir'], fn($a, $b) => fm_ts($a['date_debut']) <=> fm_ts($b['date_debut']));
        $filtre = is_string($_GET['statut'] ?? null) && isset($groups[$_GET['statut']]) ? $_GET['statut'] : '';
        $this->render('formations/mine', [
            'title' => 'Mes formations', 'space' => 'farmer', 'extraCss' => ['formations.css'], 'extraJs' => ['formations.js'],
            'groups' => $groups, 'filtre' => $filtre, 'total' => array_sum(array_map('count', $groups)),
        ], 'app');
    }

    public function cancel(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('mes_formations');
        }
        $me = self::currentUserId();
        $id = (int) ($_POST['id'] ?? 0);
        $st = $this->db->prepare('SELECT i.*, f.titre, f.date_debut, f.annulation_limite_jours FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id WHERE i.id = :id AND i.user_id = :u');
        $st->execute(['id' => $id, 'u' => $me]);
        $r = $st->fetch();
        if (!$r) {
            $this->introuvable();
        }
        if (!fm_can_cancel($r, $r)) {
            flash('error', 'Cette inscription ne peut plus être annulée en ligne (délai dépassé ou statut actuel). Contactez l\'administration.');
            redirect('mes_formations');
        }
        $up = $this->db->prepare("UPDATE inscriptions_formations SET statut = 'annulee', annule_le = NOW() WHERE id = :id AND user_id = :u AND statut IN ('en_attente','confirmee')");
        $up->execute(['id' => $id, 'u' => $me]);
        if ($up->rowCount() === 1) {
            $this->audit('formation_annulation', $r['titre']);
            $this->notify($me, 'systeme', 'Inscription annulée', '« ' . $r['titre'] . ' » : votre inscription a été annulée.', url('mes_formations'));
            foreach ($this->db->query("SELECT id FROM users WHERE role = 'admin' AND statut = 'actif'")->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
                $this->notify((int) $adminId, 'systeme', 'Inscription annulée par l\'agriculteur', '« ' . $r['titre'] . ' » : une place s\'est libérée.', url('admin_inscription', ['id' => $id]));
            }
            (new FormationNotifier($this->db))->dispatch($id, 'annulation');
            flash('success', 'Votre inscription à « ' . $r['titre'] . ' » a été annulée. La place est libérée pour un autre agriculteur.');
        }
        redirect('mes_formations');
    }

    // ------------------------------------------------------------------ image de couverture
    public function cover(): void
    {
        $st = $this->db->prepare('SELECT image, statut_publication, archived_at FROM formations WHERE id = :id');
        $st->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $r = $st->fetch();
        $isAdmin = BaseController::currentRole() === 'admin';
        $public = $r && $r['statut_publication'] === 'publiee' && $r['archived_at'] === null;
        if (!$r || !$r['image'] || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $r['image']) || !($public || $isAdmin)) {
            $this->introuvable();
        }
        $path = __DIR__ . '/../uploads/formations/' . $r['image'];
        if (!is_file($path)) {
            $this->introuvable();
        }
        $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        header('Content-Type: ' . $types[pathinfo($path, PATHINFO_EXTENSION)]);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=86400');
        readfile($path);
        exit;
    }
}
