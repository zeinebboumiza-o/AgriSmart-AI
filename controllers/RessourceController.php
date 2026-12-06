<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../Model/Ressource.php';
require_once __DIR__ . '/RechercheHelper.php';

class RessourceController
{
    public static $TYPES = ['Engrais', 'Semence', 'Produit agricole'];
    public static $TRIS = ['nom', 'type', 'activite', 'quantite'];

    private static $REQUIS = [
        'id_activite' => "Activité",
        'nom' => "Nom de la ressource",
        'type_ressource' => "Type",
        'quantite_necessaire' => "Quantité nécessaire",
        'unite' => "Unité"
    ];
    private static $NOMBRES = [
        'quantite_necessaire' => "Quantité nécessaire",
        'id_produit' => "Réf. produit (module Intrants, optionnel)"
    ];
    private static $FK = [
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
        try { return $db->query("SELECT r.*, CONCAT(a.type_activite,' #',a.id_activite) AS activite FROM ressource r INNER JOIN activite a ON r.id_activite=a.id_activite ORDER BY r.id_ressource DESC")->fetchAll(); }
        catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }


    /** Nettoie les paramètres GET de recherche / tri (Front Office). */
    public static function criteres(array $get)
    {
        return [
            'q'        => RechercheHelper::texte($get['q'] ?? ''),
            'type'     => RechercheHelper::enum($get['type'] ?? '', self::$TYPES),
            'activite' => RechercheHelper::entier($get['activite'] ?? ''),
            'tri'      => RechercheHelper::enum($get['tri'] ?? '', self::$TRIS) ?: 'nom',
            'ordre'    => RechercheHelper::ordre($get['ordre'] ?? '', 'asc'),
            'erreur'   => ''
        ];
    }

    /** Recherche multicritères + tri (Front Office). $f vient de criteres(). */
    public function rechercher(array $f)
    {
        $where = [];
        $p = [];
        if ($f['q'] !== '') {
            $where[] = "(r.nom LIKE :q1 OR r.type_ressource LIKE :q2 OR a.type_activite LIKE :q3)";
            $like = RechercheHelper::like($f['q']);
            $p['q1'] = $like; $p['q2'] = $like; $p['q3'] = $like;
        }
        if ($f['type'] !== '')    { $where[] = 'r.type_ressource = :type'; $p['type'] = $f['type']; }
        if ($f['activite'] > 0)   { $where[] = 'r.id_activite = :act'; $p['act'] = $f['activite']; }

        // Colonnes de tri en liste blanche : jamais de valeur utilisateur dans l'ORDER BY.
        $colonnes = [
            'nom'      => 'r.nom',
            'type'     => 'r.type_ressource',
            'activite' => 'a.type_activite',
            'quantite' => 'r.quantite_necessaire'
        ];
        $col = $colonnes[$f['tri']] ?? 'r.nom';
        $ordre = ($f['ordre'] === 'desc') ? 'DESC' : 'ASC';

        $sql = "SELECT r.*, CONCAT(a.type_activite,' #',a.id_activite) AS activite, a.date_prevue FROM ressource r "
             . "INNER JOIN activite a ON r.id_activite=a.id_activite"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY $col $ordre, r.id_ressource DESC";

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
            $q = $db->prepare('SELECT * FROM ressource WHERE id_ressource = :id');
            $q->execute(['id' => $id]);
            return $q->fetch();
        } catch (PDOException $e) { error_log($e->getMessage()); return false; }
    }

    public function add($o)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('INSERT INTO ressource (id_activite, nom, type_ressource, quantite_necessaire, unite, id_produit) VALUES (:id_activite, :nom, :type_ressource, :quantite_necessaire, :unite, :id_produit)');
            $q->execute([
                'id_activite' => $this->nv($o->getIdActivite()),
                'nom' => $this->nv($o->getNom()),
                'type_ressource' => $this->nv($o->getTypeRessource()),
                'quantite_necessaire' => $this->nv($o->getQuantiteNecessaire()),
                'unite' => $this->nv($o->getUnite()),
                'id_produit' => $this->nv($o->getIdProduit())
            ]);
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function update($o, $id)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('UPDATE ressource SET id_activite = :id_activite, nom = :nom, type_ressource = :type_ressource, quantite_necessaire = :quantite_necessaire, unite = :unite, id_produit = :id_produit WHERE id_ressource = :id');
            $q->execute([
                'id' => $id,
                'id_activite' => $this->nv($o->getIdActivite()),
                'nom' => $this->nv($o->getNom()),
                'type_ressource' => $this->nv($o->getTypeRessource()),
                'quantite_necessaire' => $this->nv($o->getQuantiteNecessaire()),
                'unite' => $this->nv($o->getUnite()),
                'id_produit' => $this->nv($o->getIdProduit())
            ]);
        } catch (PDOException $e) { error_log($e->getMessage()); die('Une erreur est survenue.'); }
    }

    public function delete($id)
    {
        $db = config::getConnexion();
        try {
            $q = $db->prepare('DELETE FROM ressource WHERE id_ressource = :id');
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
