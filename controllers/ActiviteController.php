<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../Model/Activite.php';
require_once __DIR__ . '/RechercheHelper.php';

class ActiviteController
{
    public static $TYPES = ['Fertilisation', 'Irrigation', 'Traitement', 'Entretien'];
    public static $STATUTS = ['Planifiée', 'En cours', 'Terminée'];
    public static $TRIS = ['date', 'type', 'statut', 'parcelle'];

    private static $REQUIS = [
        'type_activite' => "Type",
        'date_prevue' => "Date prévue",
        'statut' => "Statut",
        'id_parcelle_culture' => "Parcelle / Culture"
    ];
    private static $NOMBRES = [

    ];
    private static $FK = [
        'id_parcelle_culture' => "SELECT pc.id AS v, CONCAT(pa.nom,' - ',cu.nom,' (',ex.nom,')') AS l, CONCAT(pa.nom,' (',ex.nom,')') AS p, cu.nom AS c FROM parcelle_cultures pc INNER JOIN parcelles pa ON pc.parcelle_id=pa.id INNER JOIN cultures cu ON pc.culture_id=cu.id INNER JOIN exploitations ex ON pa.exploitation_id=ex.id ORDER BY ex.nom, pa.nom, cu.nom"
    ];

    private function nv($v) { return ($v === '' || $v === null) ? null : $v; }

    public static function valider(array $d)
    {
        $err = [];
        foreach (self::$REQUIS as $champ => $label) {
            if (trim($d[$champ] ?? '') === '') { $err[$champ] = $label . ' est obligatoire.'; }
        }
        foreach (self::$NOMBRES as $champ => $label) {
            $v = trim($d[$champ] ?? '');
            if ($v !== '' && (!is_numeric($v) || $v < 0)) { $err[$champ] = $label . ' doit être un nombre positif.'; }
        }
        return $err;
    }

    public function liste()
    {
        $db = config::getConnexion();
        try { return $db->query("SELECT a.*, CONCAT(pa.nom,' - ',cu.nom) AS parcelle FROM activite a LEFT JOIN parcelle_cultures pc ON a.id_parcelle_culture=pc.id LEFT JOIN parcelles pa ON pc.parcelle_id=pa.id LEFT JOIN cultures cu ON pc.culture_id=cu.id ORDER BY a.date_prevue")->fetchAll(); }
        catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    /** Nettoie les paramètres GET de recherche / tri (Front Office). */
    public static function criteres(array $get)
    {
        $f = [
            'q'        => RechercheHelper::texte($get['q'] ?? ''),
            'type'     => RechercheHelper::enum($get['type'] ?? '', self::$TYPES),
            'statut'   => RechercheHelper::enum($get['statut'] ?? '', self::$STATUTS),
            'parcelle' => RechercheHelper::entier($get['parcelle'] ?? ''),
            'du'       => RechercheHelper::date($get['du'] ?? ''),
            'au'       => RechercheHelper::date($get['au'] ?? ''),
            'tri'      => RechercheHelper::enum($get['tri'] ?? '', self::$TRIS) ?: 'date',
            'ordre'    => RechercheHelper::ordre($get['ordre'] ?? '', 'asc'),
            'erreur'   => ''
        ];
        if ($f['du'] !== '' && $f['au'] !== '' && $f['du'] > $f['au']) {
            $f['erreur'] = "La date de début doit être antérieure ou égale à la date de fin : le filtre par période n'a pas été appliqué.";
        }
        return $f;
    }

    /** Recherche multicritères + tri (Front Office). $f vient de criteres(). */
    public function rechercher(array $f)
    {
        $where = [];
        $p = [];
        if ($f['q'] !== '') {
            $where[] = "(a.description LIKE :q1 OR a.type_activite LIKE :q2 OR pa.nom LIKE :q3 OR cu.nom LIKE :q4)";
            $like = RechercheHelper::like($f['q']);
            $p['q1'] = $like; $p['q2'] = $like; $p['q3'] = $like; $p['q4'] = $like;
        }
        if ($f['type'] !== '')   { $where[] = 'a.type_activite = :type'; $p['type'] = $f['type']; }
        if ($f['statut'] !== '') { $where[] = 'a.statut = :statut';      $p['statut'] = $f['statut']; }
        if ($f['parcelle'] > 0)  { $where[] = 'a.id_parcelle_culture = :pc'; $p['pc'] = $f['parcelle']; }
        if ($f['erreur'] === '') {
            if ($f['du'] !== '') { $where[] = 'a.date_prevue >= :du'; $p['du'] = $f['du']; }
            if ($f['au'] !== '') { $where[] = 'a.date_prevue <= :au'; $p['au'] = $f['au']; }
        }

        // Colonnes de tri en liste blanche : jamais de valeur utilisateur dans l'ORDER BY.
        $colonnes = [
            'date'     => 'a.date_prevue',
            'type'     => 'a.type_activite',
            'statut'   => "FIELD(a.statut, 'Planifiée', 'En cours', 'Terminée')",
            'parcelle' => 'parcelle'
        ];
        $col = $colonnes[$f['tri']] ?? 'a.date_prevue';
        $ordre = ($f['ordre'] === 'desc') ? 'DESC' : 'ASC';

        $sql = "SELECT a.*, CONCAT(pa.nom,' - ',cu.nom) AS parcelle FROM activite a "
             . "LEFT JOIN parcelle_cultures pc ON a.id_parcelle_culture=pc.id "
             . "LEFT JOIN parcelles pa ON pc.parcelle_id=pa.id "
             . "LEFT JOIN cultures cu ON pc.culture_id=cu.id"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY $col $ordre, a.id_activite ASC";

        $db = config::getConnexion();
        try {
            $q = $db->prepare($sql);
            $q->execute($p);
            return $q->fetchAll();
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function getOne($id)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('SELECT * FROM activite WHERE id_activite = :id');
            $q->execute(['id' => $id]);
            return $q->fetch();
        } catch (PDOException $e) { error_log($e->getMessage()); return false; }
    }

    public function add($o)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('INSERT INTO activite (type_activite, description, date_prevue, statut, id_parcelle_culture) VALUES (:type_activite, :description, :date_prevue, :statut, :id_parcelle_culture)');
            $q->execute([
                'type_activite' => $this->nv($o->getTypeActivite()),
                'description' => $this->nv($o->getDescription()),
                'date_prevue' => $this->nv($o->getDatePrevue()),
                'statut' => $this->nv($o->getStatut()),
                'id_parcelle_culture' => $this->nv($o->getIdParcelleCulture())
            ]);
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function update($o, $id)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('UPDATE activite SET type_activite = :type_activite, description = :description, date_prevue = :date_prevue, statut = :statut, id_parcelle_culture = :id_parcelle_culture WHERE id_activite = :id');
            $q->execute([
                'id' => $id,
                'type_activite' => $this->nv($o->getTypeActivite()),
                'description' => $this->nv($o->getDescription()),
                'date_prevue' => $this->nv($o->getDatePrevue()),
                'statut' => $this->nv($o->getStatut()),
                'id_parcelle_culture' => $this->nv($o->getIdParcelleCulture())
            ]);
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function delete($id)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('DELETE FROM activite WHERE id_activite = :id');
            $q->execute(['id' => $id]);
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function options()
    {
        $db = config::getConnexion();
        $res = [];
        foreach (self::$FK as $champ => $sql) { $res[$champ] = $db->query($sql)->fetchAll(); }
        return $res;
    }
}
?>
