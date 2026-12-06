<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../Model/Recolte.php';
require_once __DIR__ . '/RechercheHelper.php';

class RecolteController
{
    public static $QUALITES = ['Excellente', 'Bonne', 'Moyenne'];
    public static $TRIS = ['date', 'parcelle', 'quantite', 'qualite'];

    private static $REQUIS = [
        'id_parcelle_culture' => "Parcelle / Culture",
        'date_recolte' => "Date de récolte",
        'quantite' => "Quantité récoltée",
        'unite' => "Unité",
        'qualite' => "Qualité"
    ];
    private static $NOMBRES = [
        'quantite' => "Quantité récoltée"
    ];
    private static $FK = [
        'id_parcelle_culture' => "SELECT pc.id AS v, CONCAT(pa.nom,' - ',cu.nom,' (',ex.nom,')') AS l, CONCAT(pa.nom,' (',ex.nom,')') AS p, cu.nom AS c FROM parcelle_cultures pc INNER JOIN parcelles pa ON pc.parcelle_id=pa.id INNER JOIN cultures cu ON pc.culture_id=cu.id INNER JOIN exploitations ex ON pa.exploitation_id=ex.id ORDER BY ex.nom, pa.nom, cu.nom",
        'id_activite' => "SELECT id_activite AS v, CONCAT(type_activite,' #',id_activite) AS l FROM activite ORDER BY id_activite DESC"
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
        try { return $db->query("SELECT r.*, CONCAT(pa.nom,' - ',cu.nom) AS parcelle FROM recolte r LEFT JOIN parcelle_cultures pc ON r.id_parcelle_culture=pc.id LEFT JOIN parcelles pa ON pc.parcelle_id=pa.id LEFT JOIN cultures cu ON pc.culture_id=cu.id ORDER BY r.date_recolte DESC")->fetchAll(); }
        catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    /** Nettoie les paramètres GET de recherche / tri (Front Office). */
    public static function criteres(array $get)
    {
        $f = [
            'q'        => RechercheHelper::texte($get['q'] ?? ''),
            'qualite'  => RechercheHelper::enum($get['qualite'] ?? '', self::$QUALITES),
            'parcelle' => RechercheHelper::entier($get['parcelle'] ?? ''),
            'du'       => RechercheHelper::date($get['du'] ?? ''),
            'au'       => RechercheHelper::date($get['au'] ?? ''),
            'tri'      => RechercheHelper::enum($get['tri'] ?? '', self::$TRIS) ?: 'date',
            'ordre'    => RechercheHelper::ordre($get['ordre'] ?? '', 'desc'),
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
            $where[] = "(pa.nom LIKE :q1 OR cu.nom LIKE :q2 OR r.qualite LIKE :q3)";
            $like = RechercheHelper::like($f['q']);
            $p['q1'] = $like; $p['q2'] = $like; $p['q3'] = $like;
        }
        if ($f['qualite'] !== '') { $where[] = 'r.qualite = :qualite'; $p['qualite'] = $f['qualite']; }
        if ($f['parcelle'] > 0)   { $where[] = 'r.id_parcelle_culture = :pc'; $p['pc'] = $f['parcelle']; }
        if ($f['erreur'] === '') {
            if ($f['du'] !== '') { $where[] = 'r.date_recolte >= :du'; $p['du'] = $f['du']; }
            if ($f['au'] !== '') { $where[] = 'r.date_recolte <= :au'; $p['au'] = $f['au']; }
        }

        // Colonnes de tri en liste blanche : jamais de valeur utilisateur dans l'ORDER BY.
        $colonnes = [
            'date'     => 'r.date_recolte',
            'parcelle' => 'parcelle',
            // les tonnes sont converties en kg pour que le tri par quantité soit cohérent
            'quantite' => "(CASE r.unite WHEN 'tonne' THEN r.quantite * 1000 ELSE r.quantite END)",
            'qualite'  => "FIELD(r.qualite, 'Excellente', 'Bonne', 'Moyenne')"
        ];
        $col = $colonnes[$f['tri']] ?? 'r.date_recolte';
        $ordre = ($f['ordre'] === 'asc') ? 'ASC' : 'DESC';

        $sql = "SELECT r.*, CONCAT(pa.nom,' - ',cu.nom) AS parcelle FROM recolte r "
             . "LEFT JOIN parcelle_cultures pc ON r.id_parcelle_culture=pc.id "
             . "LEFT JOIN parcelles pa ON pc.parcelle_id=pa.id "
             . "LEFT JOIN cultures cu ON pc.culture_id=cu.id"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY $col $ordre, r.id_recolte DESC";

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
            $q = $db->prepare('SELECT * FROM recolte WHERE id_recolte = :id');
            $q->execute(['id' => $id]);
            return $q->fetch();
        } catch (PDOException $e) { error_log($e->getMessage()); return false; }
    }

    public function add($o)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('INSERT INTO recolte (id_parcelle_culture, id_activite, date_recolte, quantite, unite, qualite) VALUES (:id_parcelle_culture, :id_activite, :date_recolte, :quantite, :unite, :qualite)');
            $q->execute([
                'id_parcelle_culture' => $this->nv($o->getIdParcelleCulture()),
                'id_activite' => $this->nv($o->getIdActivite()),
                'date_recolte' => $this->nv($o->getDateRecolte()),
                'quantite' => $this->nv($o->getQuantite()),
                'unite' => $this->nv($o->getUnite()),
                'qualite' => $this->nv($o->getQualite())
            ]);
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function update($o, $id)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('UPDATE recolte SET id_parcelle_culture = :id_parcelle_culture, id_activite = :id_activite, date_recolte = :date_recolte, quantite = :quantite, unite = :unite, qualite = :qualite WHERE id_recolte = :id');
            $q->execute([
                'id' => $id,
                'id_parcelle_culture' => $this->nv($o->getIdParcelleCulture()),
                'id_activite' => $this->nv($o->getIdActivite()),
                'date_recolte' => $this->nv($o->getDateRecolte()),
                'quantite' => $this->nv($o->getQuantite()),
                'unite' => $this->nv($o->getUnite()),
                'qualite' => $this->nv($o->getQualite())
            ]);
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function delete($id)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('DELETE FROM recolte WHERE id_recolte = :id');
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
