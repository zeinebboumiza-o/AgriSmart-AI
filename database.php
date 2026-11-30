<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $c = (require __DIR__ . '/config.php')['db'];
            try {
                self::$pdo = new PDO(
                    "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}",
                    $c['user'],
                    $c['pass'],
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false, // vraies requêtes préparées (anti-injection SQL)
                    ]
                );
            } catch (PDOException $e) {
                http_response_code(500);
                die('Erreur de connexion à la base de données.');   // aucun détail technique exposé
            }
        }
        return self::$pdo;
    }

    /** Alias orthographique (le workshop emploie getConnexion/getConnection). */
    public static function getConnection(): PDO
    {
        return self::getConnexion();
    }
}
