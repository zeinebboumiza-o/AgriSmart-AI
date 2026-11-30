<?php
declare(strict_types=1);

// 1. Configuration sécurisée de la session (AVANT session_start) - workshop 5.5
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_start();

date_default_timezone_set('Africa/Tunis');   // « aujourd'hui » pour les contrôles de dates

// 2. Expiration par inactivité
$config = require __DIR__ . '/models/config.php';
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $config['session_lifetime'])) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash'][] = ['type' => 'error', 'message' => 'Votre session a expiré par inactivité. Veuillez vous reconnecter.'];
}
$_SESSION['last_activity'] = time();

// 3. En-têtes HTTP de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");
if (!$config['debug']) {
    ini_set('display_errors', '0');
}

// 4. Chargement
require_once __DIR__ . '/controllers/BaseController.php';
$routes = require __DIR__ . '/controllers/routes.php';

// 5. Routage + contrôle d'accès (rôle re-vérifié en base à chaque requête protégée)
$action = $_GET['action'] ?? 'home';
if (!is_string($action) || !isset($routes[$action])) {
    http_response_code(404);
    echo '404 - Page introuvable';
    exit;
}
[$controllerName, $method, $access] = $routes[$action];

if ($access === 'guest' && BaseController::isAuthenticated()) {
    redirect(home_action_for_role($_SESSION['role'] ?? 'agriculteur'));
} elseif ($access === 'auth') {
    BaseController::requireAuth();
} elseif (str_starts_with($access, 'role:')) {
    BaseController::requireRole(...explode(',', substr($access, 5)));
} elseif (str_starts_with($access, 'perm:')) {
    BaseController::requirePermission(substr($access, 5));
}

require_once __DIR__ . '/controllers/' . $controllerName . '.php';
(new $controllerName())->$method();
