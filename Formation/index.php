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
try {
    (new $controllerName())->$method();
} catch (PDOException $e) {
    // Erreur de base de données : journalisée, jamais ignorée, et expliquée (table absente = base non installée).
    error_log('[Formation] PDOException (' . $e->getCode() . ') action=' . $action . ' : ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code(500);
    $tableMissing = in_array((string) $e->getCode(), ['42S02', '42S22'], true);
    $detail = $config['debug'] ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') : '';
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur base de données</title>'
       . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:10vh auto;padding:0 1rem;line-height:1.5">'
       . '<h1>Erreur de base de données</h1>'
       . ($tableMissing
            ? '<p>Une table ou une colonne attendue par l\'application est introuvable : la base <strong>' . htmlspecialchars($config['db']['name'], ENT_QUOTES, 'UTF-8') . '</strong> n\'est probablement pas installée ou pas à jour.</p>'
              . '<p>Solution : dans phpMyAdmin, importez <code>database/install.sql</code> (voir <code>README.md</code>).</p>'
            : '<p>Une erreur est survenue lors de l\'accès aux données. Elle a été enregistrée dans le journal du serveur.</p>')
       . ($detail !== '' ? '<pre style="background:#f4f4f4;padding:.75rem;white-space:pre-wrap">' . $detail . '</pre>' : '')
       . '<p><a href="index.php">Retour à l\'accueil</a></p></body></html>';
}
