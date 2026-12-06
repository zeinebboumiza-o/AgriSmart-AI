
<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/Intrant.php';
require_once __DIR__ . '/../models/Stock.php';

class StockC extends BaseController
{
    private const PER_PAGE_CHOICES = [10, 20, 50];
    private const SORTS = [
        'intrant' => 'i.nom_intrant',
        'exploitation' => 'e.nom',
        'quantite' => 's.quantite_disponible',
        'maj' => 's.date_mise_a_jour'
    ];
    private const STATUTS = ['normal', 'faible', 'rupture', 'alerte'];
    private const QTE_REGEX = '/^\d{1,9}(\.\d{1,2})?$/';
    private const QTE_MAX = 999999999.99;

    private const SELECT = 'SELECT s.*, i.nom_intrant, i.categorie, i.unite,
        e.nom AS exploitation_nom
        FROM stocks s
        JOIN intrants i ON i.id_intrant = s.id_intrant
        JOIN exploitations e ON e.id = s.id_exploitation';

    public function adminDashboard(): void
    {
        $db = config::getConnexion();
        $st = $db->query('SELECT COUNT(*) FROM intrants');
        $nbIntrants = (int) $st->fetchColumn();

        $st = $db->query(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(s.quantite_disponible = 0), 0) AS ruptures,
                    COALESCE(SUM(s.quantite_disponible > 0
                        AND s.quantite_disponible <= s.seuil_alerte), 0) AS faibles
             FROM stocks s'
        );
        $kpi = $st->fetch();

        $st = $db->query(
            self::SELECT . '
             WHERE s.quantite_disponible <= s.seuil_alerte
             ORDER BY (s.quantite_disponible = 0) DESC,
                      s.date_mise_a_jour DESC,
                      s.id_stock ASC
             LIMIT 20'
        );

        $alertes = array_map(
            fn(array $r) => Stock::fromArray($r),
            $st->fetchAll()
        );

        $st = $db->query(
            'SELECT e.id, e.nom, e.gouvernorat,
                    COUNT(s.id_stock) AS nb_stocks,
                    COALESCE(SUM(s.quantite_disponible <= s.seuil_alerte), 0) AS nb_alertes
             FROM exploitations e
             LEFT JOIN stocks s ON s.id_exploitation = e.id
             GROUP BY e.id, e.nom, e.gouvernorat
             ORDER BY e.nom'
        );

        $this->render('stocks/dashboard', [
            'title' => 'Gestion des stocks',
            'space' => 'admin',
            'stkTab' => 'dashboard',
            'extraCss' => ['stocks.css'],
            'nbIntrants' => $nbIntrants,
            'nbStocks' => (int) $kpi['total'],
            'nbFaibles' => (int) $kpi['faibles'],
            'nbRuptures' => (int) $kpi['ruptures'],
            'alertes' => $alertes,
            'parExploitation' => $st->fetchAll(),
        ], 'app');
    }

    public function adminIndex(): void
    {
        $db = config::getConnexion();
        $st = $db->query('SELECT id, nom FROM exploitations ORDER BY nom');
        $exploitations = $st->fetchAll();

        $f = $this->readFilters($_GET, array_column($exploitations, 'id'));

        $conditions = [];
        $params = [];

        if ($f['q'] !== '') {
            $conditions[] = 'i.nom_intrant LIKE :q';
            $params['q'] = '%' . str_replace(
                ['\\', '%', '_'],
                ['\\\\', '\\%', '\\_'],
                $f['q']
            ) . '%';
        }

        if ($f['exploitation'] > 0) {
            $conditions[] = 's.id_exploitation = :ex';
            $params['ex'] = $f['exploitation'];
        }

        $conditions = array_merge($conditions, match ($f['statut']) {
            'rupture' => ['s.quantite_disponible = 0'],
            'faible' => [
                's.quantite_disponible > 0',
                's.quantite_disponible <= s.seuil_alerte'
            ],
            'normal' => ['s.quantite_disponible > s.seuil_alerte'],
            'alerte' => ['s.quantite_disponible <= s.seuil_alerte'],
            default => [],
        });

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $from = 'FROM stocks s
                 JOIN intrants i ON i.id_intrant = s.id_intrant
                 JOIN exploitations e ON e.id = s.id_exploitation';

        $st = $db->prepare("SELECT COUNT(*) $from $where");
        $st->execute($params);
        $total = (int) $st->fetchColumn();

        $st = $db->query(
            'SELECT COALESCE(SUM(s.quantite_disponible = 0), 0) AS ruptures,
                    COALESCE(SUM(s.quantite_disponible > 0
                        AND s.quantite_disponible <= s.seuil_alerte), 0) AS faibles
             FROM stocks s'
        );
        $al = $st->fetch();

        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        $offset = ($page - 1) * $f['per'];

        $col = self::SORTS[$f['sort']];
        $dir = $f['dir'] === 'asc' ? 'ASC' : 'DESC';

        $st = $db->prepare(
            self::SELECT . " $where
             ORDER BY $col $dir, s.id_stock ASC
             LIMIT " . (int) $f['per'] . ' OFFSET ' . (int) $offset
        );

        $st->execute($params);

        $items = array_map(
            fn(array $r) => Stock::fromArray($r),
            $st->fetchAll()
        );

        $this->render('stocks/index', [
            'title' => 'Tous les stocks',
            'space' => 'admin',
            'stkTab' => 'stocks',
            'extraCss' => ['stocks.css'],
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'filters' => $f,
            'perChoices' => self::PER_PAGE_CHOICES,
            'query' => $this->queryParams($f),
            'exploitations' => $exploitations,
            'nbRuptures' => (int) $al['ruptures'],
            'nbFaibles' => (int) $al['faibles'],
        ], 'app');
    }

    public function dashboard(): void
    {
        $db = config::getConnexion();
        $u = self::currentUserId();

        $st = $db->prepare(
            'SELECT COUNT(*) FROM intrants WHERE user_id = :u'
        );
        $st->execute(['u' => $u]);
        $nbIntrants = (int) $st->fetchColumn();

        $st = $db->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(s.quantite_disponible = 0), 0) AS ruptures,
                    COALESCE(SUM(s.quantite_disponible > 0
                        AND s.quantite_disponible <= s.seuil_alerte), 0) AS faibles
             FROM stocks s
             JOIN exploitations e ON e.id = s.id_exploitation
             WHERE e.user_id = :u'
        );
        $st->execute(['u' => $u]);
        $kpi = $st->fetch();

        $st = $db->prepare(
            self::SELECT . '
             WHERE e.user_id = :u
             AND s.quantite_disponible <= s.seuil_alerte
             ORDER BY (s.quantite_disponible = 0) DESC,
                      s.date_mise_a_jour DESC,
                      s.id_stock ASC
             LIMIT 20'
        );
        $st->execute(['u' => $u]);

        $alertes = array_map(
            fn(array $r) => Stock::fromArray($r),
            $st->fetchAll()
        );

        $st = $db->prepare(
            'SELECT e.id, e.nom, e.gouvernorat,
                    COUNT(s.id_stock) AS nb_stocks,
                    COALESCE(SUM(s.quantite_disponible <= s.seuil_alerte), 0) AS nb_alertes
             FROM exploitations e
             LEFT JOIN stocks s ON s.id_exploitation = e.id
             WHERE e.user_id = :u
             GROUP BY e.id, e.nom, e.gouvernorat
             ORDER BY e.nom'
        );
        $st->execute(['u' => $u]);

        $this->render('stocks/dashboard', [
            'title' => 'Gestion des stocks',
            'space' => 'farmer',
            'stkTab' => 'dashboard',
            'extraCss' => ['stocks.css'],
            'nbIntrants' => $nbIntrants,
            'nbStocks' => (int) $kpi['total'],
            'nbFaibles' => (int) $kpi['faibles'],
            'nbRuptures' => (int) $kpi['ruptures'],
            'alertes' => $alertes,
            'parExploitation' => $st->fetchAll(),
        ], 'app');
    }

    public function index(): void
    {
        $db = config::getConnexion();
        $u = self::currentUserId();
        $exploitations = $this->ownExploitations();

        $f = $this->readFilters($_GET, array_column($exploitations, 'id'));

        $conditions = ['e.user_id = :u'];
        $params = ['u' => $u];

        if ($f['q'] !== '') {
            $conditions[] = 'i.nom_intrant LIKE :q';
            $params['q'] = '%' . str_replace(
                ['\\', '%', '_'],
                ['\\\\', '\\%', '\\_'],
                $f['q']
            ) . '%';
        }

        if ($f['exploitation'] > 0) {
            $conditions[] = 's.id_exploitation = :ex';
            $params['ex'] = $f['exploitation'];
        }

        $conditions = array_merge($conditions, match ($f['statut']) {
            'rupture' => ['s.quantite_disponible = 0'],
            'faible' => [
                's.quantite_disponible > 0',
                's.quantite_disponible <= s.seuil_alerte'
            ],
            'normal' => ['s.quantite_disponible > s.seuil_alerte'],
            'alerte' => ['s.quantite_disponible <= s.seuil_alerte'],
            default => [],
        });

        $where = 'WHERE ' . implode(' AND ', $conditions);

        $from = 'FROM stocks s
                 JOIN intrants i ON i.id_intrant = s.id_intrant
                 JOIN exploitations e ON e.id = s.id_exploitation';

        $st = $db->prepare("SELECT COUNT(*) $from $where");
        $st->execute($params);
        $total = (int) $st->fetchColumn();

        $st = $db->prepare(
            'SELECT COALESCE(SUM(s.quantite_disponible = 0), 0) AS ruptures,
                    COALESCE(SUM(s.quantite_disponible > 0
                        AND s.quantite_disponible <= s.seuil_alerte), 0) AS faibles
             FROM stocks s
             JOIN exploitations e ON e.id = s.id_exploitation
             WHERE e.user_id = :u'
        );
        $st->execute(['u' => $u]);
        $al = $st->fetch();

        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        $offset = ($page - 1) * $f['per'];

        $col = self::SORTS[$f['sort']];
        $dir = $f['dir'] === 'asc' ? 'ASC' : 'DESC';

        $st = $db->prepare(
            self::SELECT . " $where
             ORDER BY $col $dir, s.id_stock ASC
             LIMIT " . (int) $f['per'] . ' OFFSET ' . (int) $offset
        );
        $st->execute($params);

        $items = array_map(
            fn(array $r) => Stock::fromArray($r),
            $st->fetchAll()
        );

        $this->render('stocks/index', [
            'title' => 'Stocks par exploitation',
            'space' => 'farmer',
            'stkTab' => 'stocks',
            'extraCss' => ['stocks.css'],
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'filters' => $f,
            'perChoices' => self::PER_PAGE_CHOICES,
            'query' => $this->queryParams($f),
            'exploitations' => $exploitations,
            'nbRuptures' => (int) $al['ruptures'],
            'nbFaibles' => (int) $al['faibles'],
        ], 'app');
    }

    public function create(): void
    {
        $db = config::getConnexion();
        $errors = [];

        $old = [
            'id_exploitation' => '',
            'id_intrant' => '',
            'quantite_disponible' => '',
            'seuil_alerte' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);

            $errors = $this->csrfOk($_POST)
                ? $this->validate($old, true)
                : ['Jeton de sécurité invalide. Veuillez réessayer.'];

            if (!$errors) {
                try {
                    $ex = $this->ownedExploitation((int) $old['id_exploitation']);
                    $in = $this->ownedIntrant((int) $old['id_intrant']);

                    if (!$ex || !$in) {
                        throw new RuntimeException('Exploitation ou intrant introuvable.');
                    }

                    $db->prepare(
                        'INSERT INTO stocks
                         (id_exploitation, id_intrant, quantite_disponible,
                          seuil_alerte, date_mise_a_jour)
                         VALUES (:ex, :i, :q, :t, NOW())'
                    )->execute([
                        'ex' => (int) $old['id_exploitation'],
                        'i' => (int) $old['id_intrant'],
                        'q' => $old['quantite_disponible'],
                        't' => $old['seuil_alerte']
                    ]);

                    $this->alertIfWorse(
                        Stock::NORMAL,
                        (float) $old['quantite_disponible'],
                        (float) $old['seuil_alerte'],
                        $in['nom_intrant'],
                        $ex['nom'],
                        $in['unite']
                    );

                    $this->audit('stock_create', $in['nom_intrant'] . ' / ' . $ex['nom']);

                    flash('success', 'Stock enregistré avec succès.');
                    redirect('stocks');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }

                    $errors[] = 'Un stock existe déjà pour cet intrant dans cette exploitation.';
                }
            }
        } else {
            $ex = (int) ($_GET['exploitation'] ?? 0);
            $in = (int) ($_GET['intrant'] ?? 0);

            $old['id_exploitation'] =
                $ex > 0 && $this->ownedExploitation($ex) ? (string) $ex : '';

            $old['id_intrant'] =
                $in > 0 && $this->ownedIntrant($in) ? (string) $in : '';
        }

        $this->form(null, $old, $errors);
    }

    public function edit(): void
    {
        $db = config::getConnexion();
        $s = $this->ownedStock((int) ($_GET['id'] ?? 0));

        $errors = [];

        $old = [
            'quantite_disponible' => $this->plain($s->getQuantite()),
            'seuil_alerte' => $this->plain($s->getSeuil())
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);

            $errors = $this->csrfOk($_POST)
                ? $this->validate($old, false)
                : ['Jeton de sécurité invalide. Veuillez réessayer.'];

            if (!$errors) {
                $db->prepare(
                    'UPDATE stocks s
                     JOIN exploitations e ON e.id = s.id_exploitation
                     SET s.quantite_disponible = :q,
                         s.seuil_alerte = :t,
                         s.date_mise_a_jour = NOW()
                     WHERE s.id_stock = :id AND e.user_id = :u'
                )->execute([
                    'q' => $old['quantite_disponible'],
                    't' => $old['seuil_alerte'],
                    'id' => $s->getId(),
                    'u' => self::currentUserId()
                ]);

                $this->alertIfWorse(
                    $s->getStatut(),
                    (float) $old['quantite_disponible'],
                    (float) $old['seuil_alerte'],
                    $s->getIntrantNom(),
                    $s->getExploitationNom(),
                    $s->getUnite()
                );

                $this->audit(
                    'stock_update',
                    $s->getIntrantNom() . ' / ' . $s->getExploitationNom()
                );

                flash('success', 'Stock mis à jour.');
                redirect('stocks');
            }
        }

        $this->form($s, $old, $errors);
    }

    public function adjust(): void
    {
        $db = config::getConnexion();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('stocks');
        }

        if (!$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide.');
            redirect('stocks');
        }

        $s = $this->ownedStock((int) ($_POST['id'] ?? 0));

        $ajout = $this->num(
            is_string($_POST['ajout'] ?? null)
                ? trim($_POST['ajout'])
                : ''
        );

        if (
            preg_match(self::QTE_REGEX, $ajout) !== 1
            || (float) $ajout <= 0
        ) {
            flash('error', 'La quantité doit être strictement positive.');
            redirect('stocks');
        }

        $st = $db->prepare(
            'UPDATE stocks s
             JOIN exploitations e ON e.id = s.id_exploitation
             SET s.quantite_disponible = s.quantite_disponible + :a1,
                 s.date_mise_a_jour = NOW()
             WHERE s.id_stock = :id
             AND e.user_id = :u
             AND s.quantite_disponible + :a2 <= ' . self::QTE_MAX
        );

        $st->execute([
            'a1' => $ajout,
            'a2' => $ajout,
            'id' => $s->getId(),
            'u' => self::currentUserId()
        ]);

        if ($st->rowCount() === 0) {
            flash('error', 'Quantité trop élevée.');
            redirect('stocks');
        }

        $this->audit(
            'stock_adjust',
            $s->getIntrantNom() . ' / ' . $s->getExploitationNom() . ' +' . $ajout
        );

        flash('success', 'Quantité ajoutée au stock.');
        redirect('stocks');
    }

    public function delete(): void
    {
        $db = config::getConnexion();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('stocks');
        }

        if (!$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide.');
            redirect('stocks');
        }

        $s = $this->ownedStock((int) ($_POST['id'] ?? 0));

        $db->prepare(
            'DELETE s FROM stocks s
             JOIN exploitations e ON e.id = s.id_exploitation
             WHERE s.id_stock = :id AND e.user_id = :u'
        )->execute([
            'id' => $s->getId(),
            'u' => self::currentUserId()
        ]);

        $this->audit(
            'stock_delete',
            $s->getIntrantNom() . ' / ' . $s->getExploitationNom()
        );

        flash('success', 'Stock supprimé.');
        redirect('stocks');
    }

    private function ownedStock(int $id): Stock
    {
        $db = config::getConnexion();
        $st = $db->prepare(
            self::SELECT . ' WHERE s.id_stock = :id AND e.user_id = :u LIMIT 1'
        );

        $st->execute([
            'id' => $id,
            'u' => self::currentUserId()
        ]);

        $row = $st->fetch();

        if (!$row) {
            http_response_code(404);
            die('404 - Stock introuvable');
        }

        return Stock::fromArray($row);
    }

    private function ownedExploitation(int $id): ?array
    {
        $db = config::getConnexion();
        $st = $db->prepare(
            'SELECT id, nom FROM exploitations
             WHERE id = :id AND user_id = :u LIMIT 1'
        );

        $st->execute([
            'id' => $id,
            'u' => self::currentUserId()
        ]);

        return $st->fetch() ?: null;
    }

    private function ownedIntrant(int $id): ?array
    {
        $db = config::getConnexion();
        $st = $db->prepare(
            'SELECT id_intrant, nom_intrant, unite
             FROM intrants
             WHERE id_intrant = :id AND user_id = :u LIMIT 1'
        );

        $st->execute([
            'id' => $id,
            'u' => self::currentUserId()
        ]);

        return $st->fetch() ?: null;
    }

    private function ownExploitations(): array
    {
        $db = config::getConnexion();
        $st = $db->prepare(
            'SELECT id, nom FROM exploitations
             WHERE user_id = :u ORDER BY nom'
        );

        $st->execute(['u' => self::currentUserId()]);

        return $st->fetchAll();
    }

    private function ownIntrants(): array
    {
        $db = config::getConnexion();
        $st = $db->prepare(
            'SELECT id_intrant, nom_intrant, unite, categorie
             FROM intrants
             WHERE user_id = :u ORDER BY nom_intrant'
        );

        $st->execute(['u' => self::currentUserId()]);

        return $st->fetchAll();
    }

    private function form(?Stock $s, array $old, array $errors): void
    {
        $this->render('stocks/form', [
            'title' => $s ? 'Modifier le stock' : 'Nouveau stock',
            'space' => 'farmer',
            'stkTab' => 'stocks',
            'extraCss' => ['stocks.css'],
            'x' => $s,
            'old' => $old,
            'errors' => $errors,
            'exploitations' => $s ? [] : $this->ownExploitations(),
            'intrants' => $s ? [] : $this->ownIntrants(),
        ], 'app');
    }

    private function readFilters(array $g, array $exploitationIds): array
    {
        $s = fn($k) => is_string($g[$k] ?? null) ? trim($g[$k]) : '';

        $per = (int) ($g['per'] ?? 10);
        $sort = $s('sort');
        $ex = (int) $s('exploitation');

        return [
            'q' => substr($s('q'), 0, 100),
            'exploitation' => in_array(
                $ex,
                array_map('intval', $exploitationIds),
                true
            ) ? $ex : 0,
            'statut' => in_array($s('statut'), self::STATUTS, true)
                ? $s('statut') : '',
            'sort' => isset(self::SORTS[$sort]) ? $sort : 'maj',
            'dir' => $s('dir') === 'asc' ? 'asc' : 'desc',
            'per' => in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10,
            'page' => max(1, (int) ($g['page'] ?? 1)),
        ];
    }

    private function queryParams(array $f): array
    {
        $q = $f;

        unset($q['page']);

        if ($q['exploitation'] === 0) {
            unset($q['exploitation']);
        }

        if ($q['sort'] === 'maj' && $q['dir'] === 'desc') {
            unset($q['sort'], $q['dir']);
        }

        if ($q['per'] === 10) {
            unset($q['per']);
        }

        return $q;
    }

    private function num(string $v): string
    {
        return str_replace(
            ',',
            '.',
            (string) preg_replace('/[\s\x{00A0}]+/u', '', $v)
        );
    }

    private function plain(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }

    private function posted(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null)
            ? trim($p[$k]) : '';

        return [
            'id_exploitation' => $t('id_exploitation'),
            'id_intrant' => $t('id_intrant'),
            'quantite_disponible' => $this->num($t('quantite_disponible')),
            'seuil_alerte' => $this->num($t('seuil_alerte')),
        ];
    }

    private function validate(array $d, bool $isCreate): array
    {
        $db = config::getConnexion();
        $errors = [];

        if ($isCreate) {
            $ex = ctype_digit($d['id_exploitation'] ?? '')
                ? (int) $d['id_exploitation'] : 0;

            $in = ctype_digit($d['id_intrant'] ?? '')
                ? (int) $d['id_intrant'] : 0;

            if ($ex === 0 || !$this->ownedExploitation($ex)) {
                $errors[] = 'Veuillez choisir une de vos exploitations.';
            }

            if ($in === 0 || !$this->ownedIntrant($in)) {
                $errors[] = 'Veuillez choisir un de vos intrants.';
            }

            if (!$errors) {
                $st = $db->prepare(
                    'SELECT id_stock FROM stocks
                     WHERE id_exploitation = :ex
                     AND id_intrant = :i LIMIT 1'
                );

                $st->execute(['ex' => $ex, 'i' => $in]);

                if ($st->fetch()) {
                    $errors[] = 'Un stock existe déjà pour cet intrant dans cette exploitation.';
                }
            }
        }

        foreach ([
            'quantite_disponible' => 'La quantité disponible',
            'seuil_alerte' => 'Le seuil d\'alerte'
        ] as $k => $label) {
            if ($d[$k] === '' || !is_numeric($d[$k])) {
                $errors[] = $label . ' est obligatoire et doit être un nombre.';
            } elseif (
                preg_match(self::QTE_REGEX, $d[$k]) !== 1
                || (float) $d[$k] > self::QTE_MAX
            ) {
                $errors[] = $label . ' doit être un nombre valide avec 2 décimales maximum.';
            }
        }

        return $errors;
    }

    private function alertIfWorse(
        string $before,
        float $quantite,
        float $seuil,
        string $intrant,
        string $exploitation,
        string $unite
    ): void {
        $after = Stock::computeStatut($quantite, $seuil);

        if (Stock::gravite($after) <= Stock::gravite($before)) {
            return;
        }

        $titre = ($after === Stock::RUPTURE
            ? 'Rupture de stock : '
            : 'Stock faible : ') . $intrant;

        $msg = $exploitation . ' · '
            . qty_fr($quantite) . ' ' . $unite
            . ' disponible(s), seuil d\'alerte '
            . qty_fr($seuil) . ' ' . $unite . '.';

        $this->notify(
            self::currentUserId(),
            'systeme',
            $titre,
            $msg,
            'stocks'
        );
    }
}
