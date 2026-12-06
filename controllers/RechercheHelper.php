<?php
/**
 * Outils communs pour la recherche et le tri (Front Office).
 * Toutes les valeurs venant de l'URL sont nettoyées ici avant d'atteindre la requête SQL.
 */
class RechercheHelper
{
    private static function scal($v)
    {
        return is_scalar($v) ? (string)$v : '';
    }

    public static function texte($v, $max = 100)
    {
        $v = trim(self::scal($v));
        return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
    }

    /** Retourne $v s'il fait partie des valeurs autorisées, sinon ''. */
    public static function enum($v, array $autorises)
    {
        $v = self::scal($v);
        return in_array($v, $autorises, true) ? $v : '';
    }

    /** Date au format AAAA-MM-JJ valide, sinon ''. */
    public static function date($v)
    {
        $v = trim(self::scal($v));
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    }

    /** Entier strictement positif, sinon 0. */
    public static function entier($v)
    {
        $v = self::scal($v);
        return (ctype_digit($v) && (int)$v > 0) ? (int)$v : 0;
    }

    /** 'asc' ou 'desc' (par défaut : $defaut). */
    public static function ordre($v, $defaut = 'asc')
    {
        $v = strtolower(self::scal($v));
        return in_array($v, ['asc', 'desc'], true) ? $v : $defaut;
    }

    /** Motif LIKE : échappe % _ \ pour que la saisie soit prise littéralement. */
    public static function like($v)
    {
        return '%' . addcslashes($v, '\\%_') . '%';
    }

    /** Lien d'en-tête de colonne triable (alterne croissant / décroissant). */
    public static function lienTri($page, $col, $label, $triActuel, $ordreActuel, array $params)
    {
        $nouvelOrdre = ($triActuel === $col && $ordreActuel === 'asc') ? 'desc' : 'asc';
        $q = array_merge($params, ['tri' => $col, 'ordre' => $nouvelOrdre]);
        $q = array_filter($q, function ($x) { return $x !== '' && $x !== null && $x !== 0; });
        $fleche = '';
        if ($triActuel === $col) { $fleche = ($ordreActuel === 'asc') ? ' ▲' : ' ▼'; }
        $titre = 'Trier par ' . $label . ($nouvelOrdre === 'asc' ? ' (croissant)' : ' (décroissant)');
        return '<a class="th-sort" href="' . htmlspecialchars($page . '?' . http_build_query($q), ENT_QUOTES, 'UTF-8')
             . '" title="' . htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') . '">'
             . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . $fleche . '</a>';
    }

    /** Valeur de l'attribut aria-sort pour un <th>. */
    public static function ariaSort($col, $triActuel, $ordreActuel)
    {
        if ($triActuel !== $col) { return 'none'; }
        return $ordreActuel === 'asc' ? 'ascending' : 'descending';
    }
}
?>
