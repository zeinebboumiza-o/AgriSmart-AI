<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_start();

$config = require __DIR__ . '/config/parametres.php';
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $config['session_lifetime'])) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash'][] = ['type' => 'error', 'message' => 'Votre session a expiré par inactivité. Veuillez vous reconnecter.'];
}
$_SESSION['last_activity'] = time();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");
if (!$config['debug']) {
    ini_set('display_errors', '0');
}

require_once __DIR__ . '/core/BaseController.php';
$routes = require __DIR__ . '/routes/routes.php';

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
