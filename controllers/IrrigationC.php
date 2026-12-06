<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/Irrigation.php';
require_once __DIR__ . '/../models/Parcelle.php';

/** Module M2 : journal d'irrigation (réalisée ou planifiée) des parcelles de l'agriculteur. */
class IrrigationC extends BaseController
{
    private const PER = 10;
    private const SELECT = 'SELECT i.*, p.nom AS parcelle_nom, c.nom AS culture_nom FROM irrigations i
        JOIN parcelles p ON p.id = i.parcelle_id JOIN exploitations e ON e.id = p.exploitation_id
        LEFT JOIN parcelle_cultures pc ON pc.id = i.parcelle_culture_id LEFT JOIN cultures c ON c.id = pc.culture_id';

    public function index(): void
    {
        $parcelle = (int) ($_GET['parcelle'] ?? 0);
        $type = is_string($_GET['type'] ?? null) && isset(Irrigation::TYPES[$_GET['type']]) ? $_GET['type'] : '';
        $c = ['e.user_id = :u'];
        $p = ['u' => self::currentUserId()];
        if ($parcelle > 0) { $c[] = 'i.parcelle_id = :p'; $p['p'] = $parcelle; }
        if ($type !== '') { $c[] = 'i.type = :t'; $p['t'] = $type; }
        $where = 'WHERE ' . implode(' AND ', $c);
        $from = 'FROM irrigations i JOIN parcelles p ON p.id = i.parcelle_id JOIN exploitations e ON e.id = p.exploitation_id';
        $st = $this->db->prepare("SELECT COUNT(*), COALESCE(SUM(CASE WHEN i.type='realisee' THEN i.volume_m3 END),0), COALESCE(SUM(CASE WHEN i.type='realisee' THEN i.cout_dt END),0) $from $where");
        $st->execute($p);
        [$total, $volume, $cout] = array_map('floatval', $st->fetch(PDO::FETCH_NUM));
        $total = (int) $total;
        $pages = max(1, (int) ceil($total / self::PER));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $st = $this->db->prepare(self::SELECT . " $where ORDER BY i.date_irrigation DESC, i.id DESC LIMIT " . self::PER . ' OFFSET ' . (($page - 1) * self::PER));
        $st->execute($p);
        $this->render('irrigations/index', [
            'title' => 'Irrigation', 'space' => 'farmer',
            'items' => array_map(fn(array $r) => Irrigation::fromArray($r), $st->fetchAll()),
            'total' => $total, 'volume' => $volume, 'cout' => $cout, 'page' => $page, 'pages' => $pages,
            'parcelles' => $this->parcelles(), 'fParcelle' => $parcelle, 'fType' => $type,
            'query' => array_filter(['parcelle' => $parcelle ?: null, 'type' => $type]),
        ], 'app');
    }

    public function create(): void
    {
        $old = ['parcelle_id' => (string) ($_GET['parcelle'] ?? ''), 'parcelle_culture_id' => '', 'date_irrigation' => date('Y-m-d'), 'volume_m3' => '',
            'duree_min' => '', 'methode' => 'goutte_a_goutte', 'cout_dt' => '', 'type' => 'realisee', 'notes' => ''];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'INSERT INTO irrigations (parcelle_id, parcelle_culture_id, date_irrigation, volume_m3, duree_min, methode, cout_dt, type, notes)
                     VALUES (:p,:pc,:d,:v,:du,:m,:c,:t,:n)'
                )->execute($this->params($old));
                $this->audit('irrigation_create', 'parcelle #' . (int) $old['parcelle_id']);
                flash('success', 'Irrigation enregistrée.');
                redirect('irrigations');
            }
        }
        $this->form(null, $old, $errors);
    }

    public function edit(): void
    {
        $x = $this->owned((int) ($_GET['id'] ?? 0));
        $old = ['parcelle_id' => (string) $x->getParcelleId(), 'parcelle_culture_id' => (string) $x->getParcelleCultureId(), 'date_irrigation' => $x->getDateIrrigation(),
            'volume_m3' => (string) $x->getVolumeM3(), 'duree_min' => (string) $x->getDureeMin(), 'methode' => $x->getMethode(),
            'cout_dt' => (string) $x->getCoutDt(), 'type' => $x->getType(), 'notes' => $x->getNotes()];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'UPDATE irrigations SET parcelle_id=:p, parcelle_culture_id=:pc, date_irrigation=:d, volume_m3=:v, duree_min=:du, methode=:m, cout_dt=:c, type=:t, notes=:n WHERE id=:id'
                )->execute($this->params($old) + ['id' => $x->getId()]);
                $this->audit('irrigation_update', 'parcelle #' . (int) $old['parcelle_id']);
                flash('success', 'Irrigation mise à jour.');
                redirect('irrigations');
            }
        }
        $this->form($x, $old, $errors);
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('irrigations');
        }
        $x = $this->owned((int) ($_POST['id'] ?? 0));
        $this->db->prepare('DELETE FROM irrigations WHERE id = :id')->execute(['id' => $x->getId()]);
        $this->audit('irrigation_delete', 'parcelle #' . $x->getParcelleId());
        flash('success', 'Irrigation supprimée.');
        redirect('irrigations');
    }

    private function owned(int $id): Irrigation
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE i.id = :id AND e.user_id = :u LIMIT 1');
        $st->execute(['id' => $id, 'u' => self::currentUserId()]);
        $row = $st->fetch();
        if (!$row) {
            http_response_code(404);
            die('404 - Irrigation introuvable');
        }
        return Irrigation::fromArray($row);
    }

    /** Parcelles de l'agriculteur avec leurs cultures en cours (pour les listes déroulantes). */
    private function parcelles(): array
    {
        $st = $this->db->prepare('SELECT p.id, p.nom, p.methode_irrigation FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id WHERE e.user_id = :u AND p.statut <> \'archivee\' ORDER BY p.nom');
        $st->execute(['u' => self::currentUserId()]);
        return $st->fetchAll();
    }

    private function cultures(): array
    {
        $st = $this->db->prepare(
            'SELECT pc.id, pc.parcelle_id, c.nom FROM parcelle_cultures pc JOIN cultures c ON c.id = pc.culture_id
             JOIN parcelles p ON p.id = pc.parcelle_id JOIN exploitations e ON e.id = p.exploitation_id
             WHERE e.user_id = :u AND pc.statut = \'en_cours\' ORDER BY c.nom'
        );
        $st->execute(['u' => self::currentUserId()]);
        return $st->fetchAll();
    }

    private function form(?Irrigation $x, array $old, array $errors): void
    {
        $this->render('irrigations/form', [
            'title' => $x ? 'Modifier l\'irrigation' : 'Nouvelle irrigation', 'space' => 'farmer', 'x' => $x, 'old' => $old, 'errors' => $errors,
            'parcelles' => $this->parcelles(), 'cultures' => $this->cultures(), 'prixEau' => $this->prixEau(),
        ], 'app');
    }

    private function prixEau(): float
    {
        $v = $this->db->query('SELECT valeur FROM parametres WHERE cle = \'prix_eau_dt_m3\'')->fetchColumn();
        return $v !== false ? (float) $v : 0.0;
    }

    private function posted(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
        return ['parcelle_id' => $t('parcelle_id'), 'parcelle_culture_id' => $t('parcelle_culture_id'), 'date_irrigation' => $t('date_irrigation'),
            'volume_m3' => str_replace(',', '.', $t('volume_m3')), 'duree_min' => $t('duree_min'), 'methode' => $t('methode'),
            'cout_dt' => str_replace(',', '.', $t('cout_dt')), 'type' => $t('type'), 'notes' => $t('notes')];
    }

    private function params(array $d): array
    {
        // Coût laissé vide : calculé avec le tarif de l'eau défini dans les paramètres (volume × DT/m³).
        $cout = $d['cout_dt'] !== '' ? (float) $d['cout_dt'] : round((float) $d['volume_m3'] * $this->prixEau(), 2);
        return ['p' => (int) $d['parcelle_id'], 'pc' => $d['parcelle_culture_id'] !== '' ? (int) $d['parcelle_culture_id'] : null, 'd' => $d['date_irrigation'],
            'v' => $d['volume_m3'], 'du' => $d['duree_min'] !== '' ? (int) $d['duree_min'] : null, 'm' => $d['methode'], 'c' => $cout,
            't' => $d['type'], 'n' => $d['notes'] !== '' ? $d['notes'] : null];
    }

    private function validate(array $d): array
    {
        $e = [];
        $st = $this->db->prepare('SELECT COUNT(*) FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id WHERE p.id = :id AND e.user_id = :u');
        $st->execute(['id' => (int) $d['parcelle_id'], 'u' => self::currentUserId()]);
        if (!(int) $st->fetchColumn()) { $e[] = 'Veuillez choisir une de vos parcelles.'; }
        elseif ($d['parcelle_culture_id'] !== '') {
            $s = $this->db->prepare('SELECT COUNT(*) FROM parcelle_cultures WHERE id = :id AND parcelle_id = :p');
            $s->execute(['id' => (int) $d['parcelle_culture_id'], 'p' => (int) $d['parcelle_id']]);
            if (!(int) $s->fetchColumn()) { $e[] = 'Cette culture n\'est pas installée sur la parcelle choisie.'; }
        }
        $dt = DateTime::createFromFormat('Y-m-d', $d['date_irrigation']);
        if (!$dt || $dt->format('Y-m-d') !== $d['date_irrigation']) { $e[] = 'Date d\'irrigation invalide.'; }
        elseif ($d['type'] === 'realisee' && $d['date_irrigation'] > date('Y-m-d')) { $e[] = 'Une irrigation réalisée ne peut pas être datée dans le futur (choisissez « Planifiée »).'; }
        if (!is_numeric($d['volume_m3']) || (float) $d['volume_m3'] <= 0 || (float) $d['volume_m3'] > 1000000) { $e[] = 'Le volume doit être un nombre positif (m³).'; }
        if ($d['duree_min'] !== '' && (!ctype_digit($d['duree_min']) || (int) $d['duree_min'] > 10080)) { $e[] = 'La durée doit être un nombre entier de minutes.'; }
        if ($d['cout_dt'] !== '' && (!is_numeric($d['cout_dt']) || (float) $d['cout_dt'] < 0)) { $e[] = 'Le coût doit être un nombre positif ou nul.'; }
        if (!isset(Irrigation::METHODES[$d['methode']])) { $e[] = 'Méthode invalide.'; }
        if (!isset(Irrigation::TYPES[$d['type']])) { $e[] = 'Type invalide.'; }
        if (str_len($d['notes']) > 255) { $e[] = 'Notes : 255 caractères maximum.'; }
        return $e;
    }
}
