<?php
/**
 * Database configuration.
 * Update these values to match your MySQL credentials (XAMPP default: root / empty password).
 * Environment variables (CBT_DB_*) override them, which is handy for testing.
 */
define('DB_HOST', getenv('CBT_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('CBT_DB_PORT') ?: '3306');
define('DB_SOCKET', getenv('CBT_DB_SOCKET') ?: '');
define('DB_NAME', getenv('CBT_DB_NAME') ?: 'cbt_system');
define('DB_USER', getenv('CBT_DB_USER') ?: 'root');
define('DB_PASS', getenv('CBT_DB_PASS') !== false ? getenv('CBT_DB_PASS') : '');

/**
 * Returns a shared PDO instance.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = DB_SOCKET !== ''
            ? 'mysql:unix_socket=' . DB_SOCKET . ';dbname=' . DB_NAME . ';charset=utf8mb4'
            : 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Keep PHP and MySQL clocks in agreement for timer calculations.
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Check config/database.php. (' . htmlspecialchars($e->getMessage()) . ')');
        }
    }
    return $pdo;
}
