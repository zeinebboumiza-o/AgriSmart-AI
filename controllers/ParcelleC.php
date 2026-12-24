<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/Parcelle.php';
require_once __DIR__ . '/../models/Culture.php';
require_once __DIR__ . '/../models/ParcelleCulture.php';
require_once __DIR__ . '/../models/Irrigation.php';

/** Module M2 : parcelles de l'agriculteur et association Parcelle ↔ ParcelleCulture ↔ Culture. */
class ParcelleC extends BaseController
{
    // 9addeh men parcelle todhher fi kol page: 10 wala 20 wala 50.
    private const PER_PAGE_CHOICES = [10, 20, 50];
    /** Colonnes triables : clé de l'URL => colonne SQL (liste fermée, aucune saisie n'entre dans ORDER BY). */
    // El colonnes elli najmou nrattbou bihom kahaw, bech 7ad ma ynajem ydakhel 7aja men 3andou fel ORDER BY.
    private const SORTS = [
        'nom' => 'p.nom', 'exploitation' => 'e.nom', 'surface' => 'p.surface_ha', 'sol' => 'CAST(p.type_sol AS CHAR)',
        'methode' => 'CAST(p.methode_irrigation AS CHAR)', 'cultures' => 'nb_cultures', 'statut' => 'CAST(p.statut AS CHAR)',
    ];
    private const SELECT = 'SELECT p.*, e.nom AS exploitation_nom,
        (SELECT COUNT(*) FROM parcelle_cultures pc WHERE pc.parcelle_id = p.id AND pc.statut = \'en_cours\') AS nb_cultures,
        (SELECT COALESCE(SUM(pc.surface_ha),0) FROM parcelle_cultures pc WHERE pc.parcelle_id = p.id AND pc.statut = \'en_cours\') AS surface_cultivee
        FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id';

    /* ---------- Parcelles ---------- */

    // El page mta3 liste el parcelles: recherche avancée + tri + pagination + statistiques mta3 el surface.
    public function index(): void
    {
        $exploitations = $this->exploitations();
        $cultures = $this->culturesUtilisees();
        $f = $this->readFilters($_GET, array_column($exploitations, 'id'), array_column($cultures, 'id'));
        [$where, $p] = $this->buildWhere($f);

        // Statistiques calculées sur toutes les parcelles filtrées (pas seulement la page affichée).
        // Ne7sbou el 3dad wel surfaces mta3 el parcelles el kol elli tal3ou fel recherche, mouch ken elli fel page hedhi.
        $st = $this->db->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(x.surface_ha),0) AS surface, COALESCE(SUM(x.surface_cultivee),0) AS cultivee
            FROM (' . self::SELECT . " $where) x");
        $st->execute($p);
        $stats = $st->fetch();
        $total = (int) $stats['total'];

        // 9addeh men page = el parcelles el kol ÷ 9addeh n7ottou fel page.
        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        // El tri: el colonne elli khtarneha, w ba3d el sens (ASC mel sghir lel kbir, DESC mel kbir lel sghir).
        $col = self::SORTS[$f['sort']];
        $dir = $f['dir'] === 'desc' ? 'DESC' : 'ASC';
        $st = $this->db->prepare(self::SELECT . " $where ORDER BY $col $dir, p.id ASC LIMIT " . (int) $f['per'] . ' OFFSET ' . (($page - 1) * $f['per']));
        $st->execute($p);
        $this->render('parcelles/index', [
            'title' => 'Mes parcelles', 'space' => 'farmer',
            'items' => array_map(fn(array $r) => Parcelle::fromArray($r), $st->fetchAll()),
            'total' => $total, 'surface' => (float) $stats['surface'], 'cultivee' => (float) $stats['cultivee'],
            'page' => $page, 'pages' => $pages, 'filters' => $f, 'perChoices' => self::PER_PAGE_CHOICES,
            'exploitations' => $exploitations, 'cultures' => $cultures, 'query' => $this->queryParams($f),
        ], 'app');
    }

    /** Exporte en CSV (Excel) toutes les parcelles correspondant aux filtres et au tri de la liste. */
    // Thabbat el liste fi fichier CSV yet7all bel Excel, b nafs el filtres w nafs el tri.
    public function export(): void
    {
        $f = $this->readFilters($_GET, array_column($this->exploitations(), 'id'), array_column($this->culturesUtilisees(), 'id'));
        [$where, $p] = $this->buildWhere($f);
        $dir = $f['dir'] === 'desc' ? 'DESC' : 'ASC';
        $st = $this->db->prepare(self::SELECT . " $where ORDER BY " . self::SORTS[$f['sort']] . " $dir, p.id ASC");
        $st->execute($p);
        $parcelles = array_map(fn(array $r) => Parcelle::fromArray($r), $st->fetchAll());
        $cultures = $this->nomsCulturesParParcelle();

        // N9oulou lel navigateur rahou hedha fichier yethabbat, mouch page.
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="parcelles_' . date('Y-m-d') . '.csv"');
        // Un texte commençant par = + - @ serait exécuté comme une formule par Excel : on le neutralise avec une apostrophe.
        $texte = fn(string $v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        $nombre = fn(float $v) => number_format($v, 2, ',', '');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // Marque UTF-8 : Excel affiche correctement les accents.
        fputcsv($out, ['Parcelle', 'Exploitation', 'Surface (ha)', 'Surface cultivée (ha)', 'Surface libre (ha)', 'Type de sol', 'Source d\'eau',
            'Méthode d\'irrigation', 'Cultures en cours', 'Statut'], ';', '"', '');
        // Kol parcelle 3andha ligne fel fichier.
        foreach ($parcelles as $x) {
            fputcsv($out, [$texte($x->getNom()), $texte($x->getExploitationNom()), $nombre($x->getSurfaceHa()), $nombre($x->getSurfaceCultivee()),
                $nombre($x->getSurfaceLibre()), $x->getTypeSolLabel(), $x->getSourceEauLabel(), $x->getMethodeLabel(),
                $texte(implode(', ', $cultures[$x->getId()] ?? [])), $x->getStatutLabel()], ';', '"', '');
        }
        fclose($out);
        exit;
    }

    /** Noms des cultures en cours, regroupés par parcelle (jointure Parcelle ↔ ParcelleCulture ↔ Culture). */
    // Asemi el cultures elli mazrou3in tawa fi kol parcelle (bel jointure).
    private function nomsCulturesParParcelle(): array
    {
        $st = $this->db->prepare(
            'SELECT DISTINCT p.id, c.nom FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id
             JOIN parcelle_cultures pc ON pc.parcelle_id = p.id JOIN cultures c ON c.id = pc.culture_id
             WHERE e.user_id = :u AND pc.statut = \'en_cours\' ORDER BY c.nom'
        );
        $st->execute(['u' => self::currentUserId()]);
        return $st->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    }

    /** Lit les filtres de l'URL : toute valeur inconnue est ignorée. */
    // Ta9ra el filtres mel URL, w ay 7aja ma ta3refhech ma tekhouhech.
    private function readFilters(array $g, array $exploitationIds, array $cultureIds): array
    {
        $s = fn($k) => is_string($g[$k] ?? null) ? trim($g[$k]) : '';
        $choix = fn($k, array $liste) => isset($liste[$s($k)]) ? $s($k) : '';
        $id = fn($k, array $ids) => in_array((int) $s($k), array_map('intval', $ids), true) ? (string) (int) $s($k) : '';
        $nombre = function ($k) use ($s) {
            $v = str_replace(',', '.', $s($k));
            return is_numeric($v) && (float) $v >= 0 ? $v : '';
        };
        $per = (int) $s('per');
        return [
            'q' => mb_substr($s('q'), 0, 100),
            'statut' => $choix('statut', Parcelle::STATUTS),
            'exploitation' => $id('exploitation', $exploitationIds),
            'culture' => $id('culture', $cultureIds),
            'sol' => $choix('sol', Parcelle::TYPES_SOL),
            'eau' => $choix('eau', Parcelle::SOURCES_EAU),
            'methode' => $choix('methode', Parcelle::METHODES),
            'smin' => $nombre('smin'),
            'smax' => $nombre('smax'),
            'libre' => $s('libre') === '1' ? '1' : '',
            'sort' => isset(self::SORTS[$s('sort')]) ? $s('sort') : 'nom',
            'dir' => $s('dir') === 'desc' ? 'desc' : 'asc',
            'per' => in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10,
            'page' => max(1, (int) $s('page')),
        ];
    }

    /** Construit le WHERE (requête préparée) à partir des filtres validés. */
    // Trakkeb el WHERE 3la 7sab el filtres. El valeurs yet3addew b prepare/execute bech ne7miw rwe7na mel SQL injection.
    private function buildWhere(array $f): array
    {
        // Kol felleh ychouf ken el parcelles mta3ou.
        $c = ['e.user_id = :u'];
        $p = ['u' => self::currentUserId()];
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $c[] = '(p.nom LIKE :q1 OR e.nom LIKE :q2)';
            $p += ['q1' => $like, 'q2' => $like];
        }
        $colonnes = ['statut' => 'p.statut', 'exploitation' => 'p.exploitation_id', 'sol' => 'p.type_sol', 'eau' => 'p.source_eau', 'methode' => 'p.methode_irrigation'];
        foreach ($colonnes as $k => $col) {
            if ($f[$k] !== '') { $c[] = "$col = :$k"; $p[$k] = $f[$k]; }
        }
        if ($f['smin'] !== '') { $c[] = 'p.surface_ha >= :smin'; $p['smin'] = $f['smin']; }
        if ($f['smax'] !== '') { $c[] = 'p.surface_ha <= :smax'; $p['smax'] = $f['smax']; }
        // El parcelles elli mazrou3a fihom el culture hedhi tawa (bel table de jointure parcelle_cultures).
        if ($f['culture'] !== '') {
            $c[] = 'EXISTS (SELECT 1 FROM parcelle_cultures pc WHERE pc.parcelle_id = p.id AND pc.culture_id = :culture AND pc.statut = \'en_cours\')';
            $p['culture'] = $f['culture'];
        }
        // El parcelles elli mazelet fihom blasa fergha: el surface el kol akber mel surface cultivée.
        if ($f['libre'] === '1') {
            $c[] = 'p.surface_ha > (SELECT COALESCE(SUM(pc.surface_ha),0) FROM parcelle_cultures pc WHERE pc.parcelle_id = p.id AND pc.statut = \'en_cours\')';
        }
        return ['WHERE ' . implode(' AND ', $c), $p];
    }

    /** Filtres à conserver dans les liens de tri et de pagination. */
    // Tkhalli el filtres fi blasethom ki na3mlou tri wala nbaddlou el page.
    private function queryParams(array $f): array
    {
        unset($f['page']);
        if ($f['sort'] === 'nom' && $f['dir'] === 'asc') { unset($f['sort'], $f['dir']); }
        if ($f['per'] === 10) { unset($f['per']); }
        return array_filter($f, fn($v) => $v !== '');
    }

    /** Cultures en cours sur les parcelles de l'agriculteur (jointure Parcelle ↔ ParcelleCulture ↔ Culture), pour le filtre. */
    // El cultures elli 3and el felleh tawa, bech n3ammrou bihom el liste mta3 el filtre (jointure Parcelle ↔ ParcelleCulture ↔ Culture).
    private function culturesUtilisees(): array
    {
        $st = $this->db->prepare(
            'SELECT DISTINCT c.id, c.nom FROM cultures c JOIN parcelle_cultures pc ON pc.culture_id = c.id
             JOIN parcelles p ON p.id = pc.parcelle_id JOIN exploitations e ON e.id = p.exploitation_id
             WHERE e.user_id = :u AND pc.statut = \'en_cours\' ORDER BY c.nom'
        );
        $st->execute(['u' => self::currentUserId()]);
        return $st->fetchAll();
    }

    public function show(): void
    {
        $parcelle = $this->ownedParcelle((int) ($_GET['id'] ?? 0));
        $st = $this->db->prepare(
            'SELECT pc.*, c.nom AS culture_nom, c.besoin_eau_m3_ha_saison FROM parcelle_cultures pc
             JOIN cultures c ON c.id = pc.culture_id WHERE pc.parcelle_id = :p ORDER BY pc.statut = \'en_cours\' DESC, pc.date_semis DESC'
        );
        $st->execute(['p' => $parcelle->getId()]);
        $cultures = array_map(fn(array $r) => ParcelleCulture::fromArray($r), $st->fetchAll());
        $besoin = 0.0;
        foreach ($cultures as $pc) {
            if ($pc->getStatut() === 'en_cours') { $besoin += $pc->getBesoinEauTotal(); }
        }
        $st = $this->db->prepare(
            'SELECT i.*, c.nom AS culture_nom FROM irrigations i
             LEFT JOIN parcelle_cultures pc ON pc.id = i.parcelle_culture_id LEFT JOIN cultures c ON c.id = pc.culture_id
             WHERE i.parcelle_id = :p ORDER BY i.date_irrigation DESC, i.id DESC LIMIT 8'
        );
        $st->execute(['p' => $parcelle->getId()]);
        $st2 = $this->db->prepare('SELECT COALESCE(SUM(volume_m3),0) FROM irrigations WHERE parcelle_id = :p AND type = \'realisee\'');
        $st2->execute(['p' => $parcelle->getId()]);
        $this->render('parcelles/show', [
            'title' => $parcelle->getNom(), 'space' => 'farmer', 'parcelle' => $parcelle, 'cultures' => $cultures,
            'irrigations' => array_map(fn(array $r) => Irrigation::fromArray($r), $st->fetchAll()),
            'besoinSaison' => $besoin, 'apportTotal' => (float) $st2->fetchColumn(),
        ], 'app');
    }

    public function create(): void
    {
        $old = ['exploitation_id' => (string) ($_GET['exploitation'] ?? ''), 'nom' => '', 'surface_ha' => '', 'type_sol' => 'limoneux',
            'source_eau' => 'puits', 'methode_irrigation' => 'goutte_a_goutte', 'latitude' => '', 'longitude' => '', 'statut' => 'active'];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, 0) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'INSERT INTO parcelles (exploitation_id, nom, surface_ha, type_sol, source_eau, methode_irrigation, latitude, longitude, statut)
                     VALUES (:e,:n,:s,:t,:w,:m,:la,:lo,:st)'
                )->execute($this->params($old));
                // Nekhdhou el id mta3 el parcelle 9bal audit(), 5ater audit() tzid ligne okhra wel id yetbaddel (hedha 3lech kenet totla3 404).
                $id = (int) $this->db->lastInsertId(); // À lire avant audit(), qui insère aussi une ligne.
                $this->audit('parcelle_create', $old['nom']);
                flash('success', 'Parcelle « ' . $old['nom'] . ' » ajoutée.');
                redirect('parcelle_show', ['id' => $id]);
            }
        }
        $this->form(null, $old, $errors);
    }

    public function edit(): void
    {
        $x = $this->ownedParcelle((int) ($_GET['id'] ?? 0));
        $old = ['exploitation_id' => (string) $x->getExploitationId(), 'nom' => $x->getNom(), 'surface_ha' => (string) $x->getSurfaceHa(),
            'type_sol' => $x->getTypeSol(), 'source_eau' => $x->getSourceEau(), 'methode_irrigation' => $x->getMethodeIrrigation(),
            'latitude' => (string) $x->getLatitude(), 'longitude' => (string) $x->getLongitude(), 'statut' => $x->getStatut()];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, $x->getId()) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors && (float) $old['surface_ha'] < $x->getSurfaceCultivee()) {
                $errors[] = 'La surface ne peut pas être inférieure à la surface déjà cultivée (' . num_fr($x->getSurfaceCultivee(), 2) . ' ha).';
            }
            if (!$errors) {
                $this->db->prepare(
                    'UPDATE parcelles SET exploitation_id=:e, nom=:n, surface_ha=:s, type_sol=:t, source_eau=:w, methode_irrigation=:m,
                     latitude=:la, longitude=:lo, statut=:st WHERE id=:id'
                )->execute($this->params($old) + ['id' => $x->getId()]);
                $this->audit('parcelle_update', $old['nom']);
                flash('success', 'Parcelle mise à jour.');
                redirect('parcelle_show', ['id' => $x->getId()]);
            }
        }
        $this->form($x, $old, $errors);
    }

    public function delete(): void
    {
        $x = $this->postedOwnedParcelle();
        $this->db->prepare('DELETE FROM parcelles WHERE id = :id')->execute(['id' => $x->getId()]);
        $this->audit('parcelle_delete', $x->getNom());
        flash('success', 'Parcelle « ' . $x->getNom() . ' » supprimée (cultures et irrigations associées comprises).');
        redirect('parcelles');
    }

    /* ---------- Cultures d'une parcelle (ParcelleCulture) ---------- */

    public function cultureAdd(): void
    {
        $parcelle = $this->ownedParcelle((int) ($_GET['parcelle'] ?? 0));
        $old = ['culture_id' => '', 'surface_ha' => '', 'date_semis' => date('Y-m-d'), 'date_recolte_prevue' => '', 'stade' => 'installation', 'statut' => 'en_cours'];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->postedPc($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validatePc($old, $parcelle, 0) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'INSERT INTO parcelle_cultures (parcelle_id, culture_id, surface_ha, date_semis, date_recolte_prevue, stade, statut)
                     VALUES (:p,:c,:s,:d,:r,:st,:su)'
                )->execute($this->paramsPc($old) + ['p' => $parcelle->getId()]);
                $this->audit('parcelle_culture_add', $parcelle->getNom());
                flash('success', 'Culture associée à la parcelle.');
                redirect('parcelle_show', ['id' => $parcelle->getId()]);
            }
        }
        $this->pcForm($parcelle, null, $old, $errors);
    }

    public function cultureEdit(): void
    {
        $pc = $this->ownedPc((int) ($_GET['id'] ?? 0));
        $parcelle = $this->ownedParcelle($pc->getParcelleId());
        $old = ['culture_id' => (string) $pc->getCultureId(), 'surface_ha' => (string) $pc->getSurfaceHa(), 'date_semis' => $pc->getDateSemis(),
            'date_recolte_prevue' => (string) $pc->getDateRecoltePrevue(), 'stade' => $pc->getStade(), 'statut' => $pc->getStatut()];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->postedPc($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validatePc($old, $parcelle, $pc->getId(), $pc->getCultureId()) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'UPDATE parcelle_cultures SET culture_id=:c, surface_ha=:s, date_semis=:d, date_recolte_prevue=:r, stade=:st, statut=:su WHERE id=:id'
                )->execute($this->paramsPc($old) + ['id' => $pc->getId()]);
                $this->audit('parcelle_culture_update', $parcelle->getNom());
                flash('success', 'Culture de la parcelle mise à jour.');
                redirect('parcelle_show', ['id' => $parcelle->getId()]);
            }
        }
        $this->pcForm($parcelle, $pc, $old, $errors);
    }

    public function cultureDelete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('parcelles');
        }
        $pc = $this->ownedPc((int) ($_POST['id'] ?? 0));
        $this->db->prepare('DELETE FROM parcelle_cultures WHERE id = :id')->execute(['id' => $pc->getId()]);
        $this->audit('parcelle_culture_delete', $pc->getCultureNom());
        flash('success', 'Culture retirée de la parcelle.');
        redirect('parcelle_show', ['id' => $pc->getParcelleId()]);
    }

    /* ---------- Accès et rendu ---------- */

    private function ownedParcelle(int $id): Parcelle
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE p.id = :id AND e.user_id = :u LIMIT 1');
        $st->execute(['id' => $id, 'u' => self::currentUserId()]);
        $row = $st->fetch();
        if (!$row) {
            http_response_code(404);
            die('404 - Parcelle introuvable');
        }
        return Parcelle::fromArray($row);
    }

    private function postedOwnedParcelle(): Parcelle
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('parcelles');
        }
        return $this->ownedParcelle((int) ($_POST['id'] ?? 0));
    }

    private function ownedPc(int $id): ParcelleCulture
    {
        $st = $this->db->prepare(
            'SELECT pc.*, c.nom AS culture_nom, c.besoin_eau_m3_ha_saison FROM parcelle_cultures pc
             JOIN cultures c ON c.id = pc.culture_id JOIN parcelles p ON p.id = pc.parcelle_id
             JOIN exploitations e ON e.id = p.exploitation_id WHERE pc.id = :id AND e.user_id = :u LIMIT 1'
        );
        $st->execute(['id' => $id, 'u' => self::currentUserId()]);
        $row = $st->fetch();
        if (!$row) {
            http_response_code(404);
            die('404 - Culture de parcelle introuvable');
        }
        return ParcelleCulture::fromArray($row);
    }

    private function exploitations(): array
    {
        $st = $this->db->prepare('SELECT id, nom FROM exploitations WHERE user_id = :u ORDER BY nom');
        $st->execute(['u' => self::currentUserId()]);
        return $st->fetchAll();
    }

    private function form(?Parcelle $x, array $old, array $errors): void
    {
        $this->render('parcelles/form', [
            'title' => $x ? 'Modifier la parcelle' : 'Nouvelle parcelle', 'space' => 'farmer',
            'x' => $x, 'old' => $old, 'errors' => $errors, 'exploitations' => $this->exploitations(),
        ], 'app');
    }

    private function pcForm(Parcelle $parcelle, ?ParcelleCulture $pc, array $old, array $errors): void
    {
        // Cultures actives + celle déjà installée sur la parcelle, même si l'admin l'a désactivée depuis.
        // El cultures actives + el culture elli deja fel parcelle, 7atta ken el admin désactivaha.
        $st = $this->db->prepare('SELECT * FROM cultures WHERE actif = 1 OR id = :id ORDER BY nom');
        $st->execute(['id' => $pc ? $pc->getCultureId() : 0]);
        $cultures = array_map(fn(array $r) => Culture::fromArray($r), $st->fetchAll());
        $this->render('parcelles/culture_form', [
            'title' => $pc ? 'Modifier la culture' : 'Associer une culture', 'space' => 'farmer',
            'parcelle' => $parcelle, 'pc' => $pc, 'old' => $old, 'errors' => $errors, 'cultures' => $cultures,
        ], 'app');
    }

    /* ---------- Lecture, validation, paramètres ---------- */

    private function posted(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
        return ['exploitation_id' => $t('exploitation_id'), 'nom' => $t('nom'), 'surface_ha' => str_replace(',', '.', $t('surface_ha')),
            'type_sol' => $t('type_sol'), 'source_eau' => $t('source_eau'), 'methode_irrigation' => $t('methode_irrigation'),
            'latitude' => str_replace(',', '.', $t('latitude')), 'longitude' => str_replace(',', '.', $t('longitude')), 'statut' => $t('statut')];
    }

    private function params(array $d): array
    {
        return ['e' => (int) $d['exploitation_id'], 'n' => $d['nom'], 's' => $d['surface_ha'], 't' => $d['type_sol'], 'w' => $d['source_eau'],
            'm' => $d['methode_irrigation'], 'la' => $d['latitude'] !== '' ? $d['latitude'] : null,
            'lo' => $d['longitude'] !== '' ? $d['longitude'] : null, 'st' => $d['statut']];
    }

    private function validate(array $d, int $selfId): array
    {
        $e = [];
        $st = $this->db->prepare('SELECT COUNT(*) FROM exploitations WHERE id = :id AND user_id = :u');
        $st->execute(['id' => (int) $d['exploitation_id'], 'u' => self::currentUserId()]);
        if (!(int) $st->fetchColumn()) { $e[] = 'Veuillez choisir une de vos exploitations.'; }
        if (str_len($d['nom']) < 2 || str_len($d['nom']) > 120) { $e[] = 'Le nom doit contenir de 2 à 120 caractères.'; }
        if (!is_numeric($d['surface_ha']) || (float) $d['surface_ha'] <= 0 || (float) $d['surface_ha'] > 100000) { $e[] = 'La surface doit être un nombre positif (en hectares).'; }
        if (!isset(Parcelle::TYPES_SOL[$d['type_sol']])) { $e[] = 'Type de sol invalide.'; }
        if (!isset(Parcelle::SOURCES_EAU[$d['source_eau']])) { $e[] = 'Source d\'eau invalide.'; }
        if (!isset(Parcelle::METHODES[$d['methode_irrigation']])) { $e[] = 'Méthode d\'irrigation invalide.'; }
        if (!isset(Parcelle::STATUTS[$d['statut']])) { $e[] = 'Statut invalide.'; }
        if ($d['latitude'] !== '' && (!is_numeric($d['latitude']) || abs((float) $d['latitude']) > 90)) { $e[] = 'Latitude invalide (-90 à 90).'; }
        if ($d['longitude'] !== '' && (!is_numeric($d['longitude']) || abs((float) $d['longitude']) > 180)) { $e[] = 'Longitude invalide (-180 à 180).'; }
        if (!$e) {
            $s = $this->db->prepare('SELECT id FROM parcelles WHERE exploitation_id = :e AND nom = :n AND id <> :id LIMIT 1');
            $s->execute(['e' => (int) $d['exploitation_id'], 'n' => $d['nom'], 'id' => $selfId]);
            if ($s->fetch()) { $e[] = 'Cette exploitation possède déjà une parcelle portant ce nom.'; }
        }
        return $e;
    }

    private function postedPc(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
        return ['culture_id' => $t('culture_id'), 'surface_ha' => str_replace(',', '.', $t('surface_ha')), 'date_semis' => $t('date_semis'),
            'date_recolte_prevue' => $t('date_recolte_prevue'), 'stade' => $t('stade'), 'statut' => $t('statut')];
    }

    private function paramsPc(array $d): array
    {
        return ['c' => (int) $d['culture_id'], 's' => $d['surface_ha'], 'd' => $d['date_semis'],
            'r' => $d['date_recolte_prevue'] !== '' ? $d['date_recolte_prevue'] : null, 'st' => $d['stade'], 'su' => $d['statut']];
    }

    private function validDate(string $d): bool
    {
        $x = DateTime::createFromFormat('Y-m-d', $d);
        return $x && $x->format('Y-m-d') === $d;
    }

    private function validatePc(array $d, Parcelle $parcelle, int $selfId, int $cultureActuelle = 0): array
    {
        $e = [];
        // Une culture désactivée est refusée, sauf si elle est déjà installée ici (pour pouvoir la marquer « récoltée »).
        // Culture désactivée ma tet9belch, ken ma ykounch deja mazrou3a houni (bech najmou n7ottouha « récoltée »).
        $st = $this->db->prepare('SELECT COUNT(*) FROM cultures WHERE id = :id AND (actif = 1 OR id = :actuelle)');
        $st->execute(['id' => (int) $d['culture_id'], 'actuelle' => $cultureActuelle]);
        if (!(int) $st->fetchColumn()) { $e[] = 'Veuillez choisir une culture du catalogue.'; }
        if (!is_numeric($d['surface_ha']) || (float) $d['surface_ha'] <= 0) { $e[] = 'La surface cultivée doit être un nombre positif.'; }
        if (!$this->validDate($d['date_semis'])) { $e[] = 'Date de semis invalide.'; }
        if ($d['date_recolte_prevue'] !== '' && !$this->validDate($d['date_recolte_prevue'])) { $e[] = 'Date de récolte prévue invalide.'; }
        if (!$e && $d['date_recolte_prevue'] !== '' && $d['date_recolte_prevue'] < $d['date_semis']) { $e[] = 'La récolte prévue ne peut pas précéder le semis.'; }
        if (!isset(ParcelleCulture::STADES[$d['stade']])) { $e[] = 'Stade invalide.'; }
        if (!isset(ParcelleCulture::STATUTS[$d['statut']])) { $e[] = 'Statut invalide.'; }
        if (!$e && $d['statut'] === 'en_cours') {
            $s = $this->db->prepare('SELECT COALESCE(SUM(surface_ha),0) FROM parcelle_cultures WHERE parcelle_id = :p AND statut = \'en_cours\' AND id <> :id');
            $s->execute(['p' => $parcelle->getId(), 'id' => $selfId]);
            $libre = $parcelle->getSurfaceHa() - (float) $s->fetchColumn();
            if ((float) $d['surface_ha'] > $libre + 0.0001) {
                $e[] = 'Surface insuffisante : il reste ' . num_fr(max(0, $libre), 2) . ' ha disponibles sur cette parcelle.';
            }
        }
        return $e;
    }
}
