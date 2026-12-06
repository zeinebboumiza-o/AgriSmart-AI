<?php
/**
 * Fonctions utilitaires communes (sous-ensemble de core/helpers.php d'AgriSmart AI réellement utilisé par le module Formations).
 * Fonctions reprises à l'identique, sauf home_action_for_role() : dans le module, l'accueil d'un administrateur est le dashboard
 * formations et celui d'un agriculteur le catalogue (le projet principal a ses propres tableaux de bord).
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($dir, '/');
}

function url(string $action, array $params = []): string
{
    return base_url() . '/index.php?' . http_build_query(['action' => $action] + $params);
}

function asset(string $path): string
{
    return base_url() . '/public/assets/' . ltrim($path, '/');
}

function redirect(string $action, array $params = []): void
{
    header('Location: ' . url($action, $params));
    exit;
}

function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null) {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
        return null;
    }
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

function role_label(string $role): string
{
    return ['admin' => 'Administrateur', 'specialiste' => 'Expert agricole', 'agriculteur' => 'Agriculteur'][$role] ?? $role;
}

function space_for_role(string $role): string
{
    return ['admin' => 'admin', 'specialiste' => 'specialist'][$role] ?? 'farmer';
}

function home_action_for_role(string $role): string
{
    return ['admin' => 'admin_formations'][$role] ?? 'formations';
}

function route_exists(string $action): bool
{
    static $routes = null;
    $routes ??= require __DIR__ . '/../routes/routes.php';
    return isset($routes[$action]);
}

function tn_governorates(): array
{
    return ['Ariana','Béja','Ben Arous','Bizerte','Gabès','Gafsa','Jendouba','Kairouan','Kasserine','Kébili','Le Kef',
            'Mahdia','La Manouba','Médenine','Monastir','Nabeul','Sfax','Sidi Bouzid','Siliana','Sousse','Tataouine',
            'Tozeur','Tunis','Zaghouan'];
}

function list_url(string $action, array $current, array $override = []): string
{
    $params = array_filter(array_merge($current, $override), fn($v) => $v !== '' && $v !== null);
    return url($action, $params);
}

function str_len(string $s): int
{
    return (int) preg_match_all('/./us', $s);
}

function initial(string $s): string
{
    return preg_match('/^./us', $s, $m) ? strtoupper($m[0]) : '?';
}

function num_fr($v, int $dec = 0): string
{
    return number_format((float) $v, $dec, ',', ' ');
}

function fr_months(): array
{
    return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
}

function fr_date_long(?int $ts = null): string
{
    $ts ??= time();
    $j = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'][(int) date('w', $ts)];
    $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][(int) date('n', $ts) - 1];
    return $j . ' ' . date('j', $ts) . ' ' . $m . ' ' . date('Y', $ts);
}

function lp_mark(): string
{
    return '<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 29V15" stroke="#c8f25a" stroke-width="2.6" stroke-linecap="round"/>'
        . '<path d="M16 16C16 9.5 11.6 6 4.5 6c0 6.6 4.6 10 11.5 10Z" fill="#c8f25a"/>'
        . '<path d="M16 14.5C16 8.8 20 5.5 27 5.5c0 6-4.2 9-11 9Z" fill="#9ad63a"/></svg>';
}

function full_name(?string $prenom, ?string $nom, ?string $username = ''): string
{
    $n = trim(($prenom ?? '') . ' ' . ($nom ?? ''));
    return $n !== '' ? $n : (string) $username;
}
