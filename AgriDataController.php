<?php

require_once __DIR__ . '/BaseController.php';

class AgriDataController extends BaseController
{
    private const PER_PAGE_CHOICES = [10, 20, 50];
    private const SORTS = ['nom' => 'u.nom', 'gouvernorat' => 'u.gouvernorat', 'nb_exploitations' => 'nb_exploitations', 'surface' => 'surface'];

    public function index(): void
    {
        $s = fn($k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $per = (int) ($_GET['per'] ?? 10);
        $sort = $s('sort');
        $f = [
            'q' => substr($s('q'), 0, 100),
            'gouvernorat' => in_array($s('gouvernorat'), tn_governorates(), true) ? $s('gouvernorat') : '',
            'sort' => isset(self::SORTS[$sort]) ? $sort : 'nom',
            'dir' => $s('dir') === 'desc' ? 'desc' : 'asc',
            'per' => in_array($per, self::PER_PAGE_CHOICES, true) ? $per : 10,
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
        ];
        $c = ["u.role = 'agriculteur'", "u.statut = 'actif'"];
        $p = [];
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $c[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.username LIKE :q3)';
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if ($f['gouvernorat'] !== '') { $c[] = 'u.gouvernorat = :g'; $p['g'] = $f['gouvernorat']; }
        $where = 'WHERE ' . implode(' AND ', $c);

        $st = $this->db->prepare("SELECT COUNT(*) FROM users u $where");
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / $f['per']));
        $page = min($f['page'], $pages);
        $col = self::SORTS[$f['sort']];
        $dir = $f['dir'] === 'desc' ? 'DESC' : 'ASC';

        $sql = "SELECT u.id, u.username, u.nom, u.prenom, u.gouvernorat,
                       (SELECT COUNT(*) FROM exploitations e WHERE e.user_id = u.id) AS nb_exploitations,
                       (SELECT COALESCE(SUM(e2.superficie_ha),0) FROM exploitations e2 WHERE e2.user_id = u.id) AS surface
                FROM users u $where ORDER BY $col $dir, u.id ASC LIMIT " . (int) $f['per'] . ' OFFSET ' . (int) (($page - 1) * $f['per']);
        $st = $this->db->prepare($sql);
        $st->execute($p);

        $q = $f;
        unset($q['page']);
        if ($q['sort'] === 'nom' && $q['dir'] === 'asc') { unset($q['sort'], $q['dir']); }
        if ($q['per'] === 10) { unset($q['per']); }

        $this->render('agri_data/index', [
            'title' => 'Données agricoles', 'space' => 'specialist', 'rows' => $st->fetchAll(), 'total' => $total,
            'page' => $page, 'pages' => $pages, 'filters' => $f, 'query' => $q,
            'perChoices' => self::PER_PAGE_CHOICES, 'govs' => tn_governorates(),
        ], 'app');
    }

    public function farmer(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $st = $this->db->prepare("SELECT id, username, nom, prenom, gouvernorat, created_at FROM users WHERE id = :id AND role = 'agriculteur' AND statut = 'actif' LIMIT 1");
        $st->execute(['id' => $id]);
        $farmer = $st->fetch();
        if (!$farmer) {
            http_response_code(404);
            die('404 - Agriculteur introuvable');
        }
        $st = $this->db->prepare(
            'SELECT e.id, e.nom, e.gouvernorat, e.localite, e.superficie_ha, e.description,
                    (SELECT COUNT(*) FROM parcelles pc WHERE pc.exploitation_id = e.id) AS nb_parcelles
             FROM exploitations e WHERE e.user_id = :u ORDER BY e.nom'
        );
        $st->execute(['u' => $id]);
        $this->audit('agri_data_view', 'agriculteur #' . $id);
        $this->render('agri_data/farmer', [
            'title' => trim(($farmer['prenom'] ?? '') . ' ' . ($farmer['nom'] ?? '')) ?: $farmer['username'],
            'space' => 'specialist', 'farmer' => $farmer, 'exploitations' => $st->fetchAll(),
        ], 'app');
    }
}
