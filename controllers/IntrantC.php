<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/Intrant.php';

class IntrantC extends BaseController
{
    private const PER_PAGE_CHOICES = [10, 20, 50];
    private const SORTS = ['nom' => 'i.nom_intrant', 'categorie' => 'i.categorie', 'unite' => 'i.unite', 'created_at' => 'i.created_at'];

    public function index(): void
    {
        $db = config::getConnexion();
        $f = $this->readFilters($_GET);
        $c = ['i.user_id = :u'];
        $p = ['u' => self::currentUserId()];
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $c[] = 'i.nom_intrant LIKE :q';
            $p['q'] = $like;
        }
        if ($f['categorie'] !== '') {
            $c[] = 'i.categorie = :cat';
            $p['cat'] = $f['categorie'];
        }
        $where = 'WHERE ' . implode(' AND ', $c);

        $st = $db->prepare("SELECT COUNT(*) FROM intrants i $where");
        $st->execute($p);
        $total = (int) $st->fetchColumn();

        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        $offset = ($page - 1) * $f['per'];
        $col = self::SORTS[$f['sort']];
        $dir = $f['dir'] === 'asc' ? 'ASC' : 'DESC';
        $sql = "SELECT i.*, (SELECT COUNT(*) FROM stocks s WHERE s.id_intrant = i.id_intrant) AS nb_stocks
                FROM intrants i $where ORDER BY $col $dir, i.id_intrant ASC LIMIT " . (int) $f['per'] . ' OFFSET ' . (int) $offset;
        $st = $db->prepare($sql);
        $st->execute($p);
        $items = array_map(fn(array $r) => Intrant::fromArray($r), $st->fetchAll());

        $this->render('stocks/intrants', [
            'title' => 'Intrants agricoles', 'space' => 'farmer', 'stkTab' => 'intrants', 'extraCss' => ['stocks.css'],
            'items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f,
            'perChoices' => self::PER_PAGE_CHOICES, 'query' => $this->queryParams($f),
        ], 'app');
    }

    public function adminIndex(): void
    {
        $db = config::getConnexion();
        $f = $this->readFilters($_GET);
        $c = [];
        $p = [];
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $c[] = 'i.nom_intrant LIKE :q';
            $p['q'] = $like;
        }
        if ($f['categorie'] !== '') {
            $c[] = 'i.categorie = :cat';
            $p['cat'] = $f['categorie'];
        }
        $where = $c ? 'WHERE ' . implode(' AND ', $c) : '';

        $st = $db->prepare("SELECT COUNT(*) FROM intrants i $where");
        $st->execute($p);
        $total = (int) $st->fetchColumn();

        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        $offset = ($page - 1) * $f['per'];
        $col = self::SORTS[$f['sort']];
        $dir = $f['dir'] === 'asc' ? 'ASC' : 'DESC';
        $sql = "SELECT i.*, (SELECT COUNT(*) FROM stocks s WHERE s.id_intrant = i.id_intrant) AS nb_stocks
                FROM intrants i $where ORDER BY $col $dir, i.id_intrant ASC LIMIT " . (int) $f['per'] . ' OFFSET ' . (int) $offset;
        $st = $db->prepare($sql);
        $st->execute($p);
        $items = array_map(fn(array $r) => Intrant::fromArray($r), $st->fetchAll());

        $this->render('stocks/intrants', [
            'title' => 'Intrants agricoles', 'space' => 'admin', 'stkTab' => 'intrants', 'extraCss' => ['stocks.css'],
            'items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f,
            'perChoices' => self::PER_PAGE_CHOICES, 'query' => $this->queryParams($f),
        ], 'app');
    }

    public function create(): void
    {
        $db = config::getConnexion();
        $errors = [];
        $old = ['nom_intrant' => '', 'categorie' => '', 'unite' => '', 'description' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, 0) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                try {
                    $db->prepare(
                        'INSERT INTO intrants (user_id, nom_intrant, categorie, unite, description) VALUES (:u,:n,:c,:un,:d)'
                    )->execute($this->params($old) + ['u' => self::currentUserId()]);
                    $this->audit('intrant_create', $old['nom_intrant']);
                    flash('success', 'Intrant « ' . $old['nom_intrant'] . ' » ajouté.');
                    redirect('intrants');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') { throw $e; }
                    $errors[] = 'Vous avez déjà un intrant portant ce nom.';
                }
            }
        }
        $this->form(null, $old, $errors);
    }

    public function edit(): void
    {
        $db = config::getConnexion();
        $x = $this->ownedOr404((int) ($_GET['id'] ?? 0));
        $errors = [];
        $old = ['nom_intrant' => $x->getNom(), 'categorie' => $x->getCategorie(), 'unite' => $x->getUnite(), 'description' => $x->getDescription()];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, $x->getId()) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                try {
                    $db->prepare(
                        'UPDATE intrants SET nom_intrant=:n, categorie=:c, unite=:un, description=:d WHERE id_intrant=:id AND user_id=:u'
                    )->execute($this->params($old) + ['id' => $x->getId(), 'u' => self::currentUserId()]);
                    $this->audit('intrant_update', $old['nom_intrant']);
                    flash('success', 'Intrant mis à jour.');
                    redirect('intrants');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') { throw $e; }
                    $errors[] = 'Vous avez déjà un intrant portant ce nom.';
                }
            }
        }
        $this->form($x, $old, $errors);
    }

    public function delete(): void
    {
        $db = config::getConnexion();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('intrants');
        }
        if (!$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('intrants');
        }
        $x = $this->ownedOr404((int) ($_POST['id'] ?? 0));
        if ($x->getNbStocks() > 0) {
            flash('error', 'Impossible de supprimer « ' . $x->getNom() . ' » : il est utilisé dans ' . $x->getNbStocks() . ' stock(s). Supprimez d\'abord ces stocks.');
            redirect('intrants');
        }
        $db->prepare('DELETE FROM intrants WHERE id_intrant = :id AND user_id = :u')
            ->execute(['id' => $x->getId(), 'u' => self::currentUserId()]);
        $this->audit('intrant_delete', $x->getNom());
        flash('success', 'Intrant « ' . $x->getNom() . ' » supprimé.');
        redirect('intrants');
    }

    private function ownedOr404(int $id): Intrant
    {
        $db = config::getConnexion();
        $st = $db->prepare(
            'SELECT i.*, (SELECT COUNT(*) FROM stocks s WHERE s.id_intrant = i.id_intrant) AS nb_stocks
             FROM intrants i WHERE i.id_intrant = :id AND i.user_id = :u LIMIT 1'
        );
        $st->execute(['id' => $id, 'u' => self::currentUserId()]);
        $row = $st->fetch();
        if (!$row) {
            http_response_code(404);
            die('404 - Intrant introuvable');
        }
        return Intrant::fromArray($row);
    }

    private function form(?Intrant $x, array $old, array $errors): void
    {
        $this->render('stocks/intrant_form', [
            'title' => $x ? 'Modifier l\'intrant' : 'Nouvel intrant', 'space' => 'farmer', 'stkTab' => 'intrants', 'extraCss' => ['stocks.css'],
            'x' => $x, 'old' => $old, 'errors' => $errors,
        ], 'app');
    }

    private function readFilters(array $g): array
    {
        $s = fn($k) => is_string($g[$k] ?? null) ? trim($g[$k]) : '';
        $per = (int) ($g['per'] ?? 10);
        $sort = $s('sort');
        return [
            'q' => substr($s('q'), 0, 100),
            'categorie' => isset(Intrant::CATEGORIES[$s('categorie')]) ? $s('categorie') : '',
            'sort' => isset(self::SORTS[$sort]) ? $sort : 'nom',
            'dir' => $s('dir') === 'desc' ? 'desc' : 'asc',
            'per' => in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10,
            'page' => max(1, (int) ($g['page'] ?? 1)),
        ];
    }

    private function queryParams(array $f): array
    {
        $q = $f;
        unset($q['page']);
        if ($q['sort'] === 'nom' && $q['dir'] === 'asc') { unset($q['sort'], $q['dir']); }
        if ($q['per'] === 10) { unset($q['per']); }
        return $q;
    }

    private function posted(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
        return ['nom_intrant' => $t('nom_intrant'), 'categorie' => $t('categorie'), 'unite' => $t('unite'), 'description' => $t('description')];
    }

    private function params(array $d): array
    {
        return ['n' => $d['nom_intrant'], 'c' => $d['categorie'], 'un' => $d['unite'], 'd' => $d['description'] !== '' ? $d['description'] : null];
    }

    private function validate(array $d, int $selfId): array
    {
        $db = config::getConnexion();
        $e = [];
        if (str_len($d['nom_intrant']) < 2 || str_len($d['nom_intrant']) > 120) { $e[] = 'Le nom doit contenir de 2 à 120 caractères.'; }
        if (!isset(Intrant::CATEGORIES[$d['categorie']])) { $e[] = 'Veuillez choisir une catégorie valide.'; }
        if (!in_array($d['unite'], Intrant::UNITES, true)) { $e[] = 'Veuillez choisir une unité de mesure valide.'; }
        if (str_len($d['description']) > 1000) { $e[] = 'Description : 1000 caractères maximum.'; }
        if (!$e) {
            $s = $db->prepare('SELECT id_intrant FROM intrants WHERE user_id = :u AND nom_intrant = :n AND id_intrant <> :id LIMIT 1');
            $s->execute(['u' => self::currentUserId(), 'n' => $d['nom_intrant'], 'id' => $selfId]);
            if ($s->fetch()) { $e[] = 'Vous avez déjà un intrant portant ce nom.'; }
        }

        if (!$e && $selfId > 0) {
            $s = $db->prepare('SELECT unite FROM intrants WHERE id_intrant = :id AND user_id = :u');
            $s->execute(['id' => $selfId, 'u' => self::currentUserId()]);
            $unite = $s->fetchColumn();
            if ($unite !== false && $unite !== $d['unite']) {
                $n = $db->prepare('SELECT COUNT(*) FROM stocks WHERE id_intrant = :id');
                $n->execute(['id' => $selfId]);
                if ((int) $n->fetchColumn() > 0) {
                    $e[] = 'L\'unité ne peut pas être modifiée : cet intrant est déjà utilisé dans des stocks (les quantités seraient faussées).';
                }
            }
        }
        return $e;
    }
}
