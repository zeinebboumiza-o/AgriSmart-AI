<?php
class config
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $c = (require __DIR__ . '/parametres.php')['db'];
            try {
                self::$pdo = new PDO(
                    "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}",
                    $c['user'],
                    $c['pass'],
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                error_log('[Formation] Connexion MySQL impossible : ' . $e->getMessage());
                http_response_code(500);
                $debug = (require __DIR__ . '/parametres.php')['debug'] ?? false;
                die('Erreur de connexion à la base de données.'
                    . ($debug ? ' Détail (mode debug) : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
                               . ' : vérifiez que MySQL est démarré, que la base « ' . $c['name'] . ' » existe (importer database/install.sql) et les identifiants dans config/parametres.php.' : ''));
            }
        }
        return self::$pdo;
    }
}
