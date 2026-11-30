<?php
/** controllers/helpers.php - fonctions utilitaires d'affichage (aucune logique métier). */

/** Échappement XSS systématique pour toute donnée affichée. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($dir, '/');
}

/** URL interne : url('login', ['registered' => 1]) */
function url(string $action, array $params = []): string
{
    return base_url() . '/index.php?' . http_build_query(['action' => $action] + $params);
}

function asset(string $path): string
{
    return base_url() . '/views/assets/' . ltrim($path, '/');
}

function redirect(string $action, array $params = []): void
{
    header('Location: ' . url($action, $params));
    exit;
}

function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null) {                       // écriture
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
        return null;
    }
    $all = $_SESSION['flash'] ?? [];            // lecture + effacement
    unset($_SESSION['flash']);
    return $all;
}

function role_label(string $role): string
{
    return ['admin' => 'Administrateur', 'specialiste' => 'Spécialiste agricole', 'agriculteur' => 'Agriculteur'][$role] ?? $role;
}

/** Espace (layout) associé à un rôle. */
function space_for_role(string $role): string
{
    return ['admin' => 'admin', 'specialiste' => 'specialist'][$role] ?? 'farmer';
}

/** Action d'accueil associée à un rôle. */
function home_action_for_role(string $role): string
{
    return ['admin' => 'admin', 'specialiste' => 'specialist'][$role] ?? 'dashboard';
}

function route_exists(string $action): bool
{
    static $routes = null;
    $routes ??= require __DIR__ . '/routes.php';
    return isset($routes[$action]);
}

function tn_governorates(): array
{
    return ['Ariana','Béja','Ben Arous','Bizerte','Gabès','Gafsa','Jendouba','Kairouan','Kasserine','Kébili','Le Kef',
            'Mahdia','La Manouba','Médenine','Monastir','Nabeul','Sfax','Sidi Bouzid','Siliana','Sousse','Tataouine',
            'Tozeur','Tunis','Zaghouan'];
}

/** Graphique à barres en SVG pur (pas de JS, compatible CSP). $data = [label => valeur]. */
function svg_bars(array $data, string $color = '#2E7D32', int $h = 180): string
{
    $n = max(count($data), 1);
    $w = 420;
    $max = max(array_merge([1], array_values($data)));
    $bw = (int) floor(($w - 20) / $n) - 12;
    $out = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . ($h + 30) . '" role="img" aria-label="Graphique à barres">';
    $i = 0;
    foreach ($data as $label => $val) {
        $x = 10 + $i * ($bw + 12);
        $bh = (int) round(($val / $max) * ($h - 24));
        $out .= '<rect x="' . $x . '" y="' . ($h - $bh) . '" width="' . $bw . '" height="' . $bh . '" rx="6" fill="' . e($color) . '"><title>' . e($label) . ' : ' . e($val) . '</title></rect>';
        $out .= '<text x="' . ($x + $bw / 2) . '" y="' . ($h - $bh - 6) . '" text-anchor="middle" class="chart-val">' . e($val) . '</text>';
        $out .= '<text x="' . ($x + $bw / 2) . '" y="' . ($h + 18) . '" text-anchor="middle" class="chart-lbl">' . e($label) . '</text>';
        $i++;
    }
    return $out . '</svg>';
}

/** URL de la liste courante avec paramètres modifiés (conserve filtres/tri). Affichage uniquement. */
function list_url(string $action, array $current, array $override = []): string
{
    $params = array_filter(array_merge($current, $override), fn($v) => $v !== '' && $v !== null);
    return url($action, $params);
}

function statut_label(string $statut): string
{
    return ['actif' => 'Actif', 'suspendu' => 'Désactivé'][$statut] ?? $statut;
}

function lang_label(string $l): string
{
    return ['fr' => 'Français', 'ar' => 'العربية'][$l] ?? $l;
}

/** Longueur en caractères UTF-8 (sans dépendre de l'extension mbstring). */
function str_len(string $s): int
{
    return (int) preg_match_all('/./us', $s);
}

/** Première lettre (UTF-8) en majuscule, pour les avatars. Affichage uniquement. */
function initial(string $s): string
{
    return preg_match('/^./us', $s, $m) ? strtoupper($m[0]) : '?';
}
