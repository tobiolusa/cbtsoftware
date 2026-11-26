<?php
/**
 * First-run database setup for container deployments.
 * Waits for MySQL, then imports sql/schema.sql only if the cbt_system tables do not exist yet.
 * Existing data is never touched. Set CBT_RESET_DB=1 for one deploy to force a fresh import.
 */
require __DIR__ . '/../config/database.php';

$dsn = DB_SOCKET !== ''
    ? 'mysql:unix_socket=' . DB_SOCKET . ';charset=utf8mb4'
    : 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';

$pdo = null;
for ($i = 1; $i <= 30; $i++) {
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (PDOException $e) {
        fwrite(STDERR, "[init-db] waiting for MySQL ($i/30): {$e->getMessage()}\n");
        sleep(2);
    }
}
if (!$pdo) {
    fwrite(STDERR, "[init-db] could not reach MySQL; skipping setup\n");
    exit(1);
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?');
$stmt->execute([DB_NAME, 'users']);
$exists = (int) $stmt->fetchColumn() > 0;

if ($exists && getenv('CBT_RESET_DB') !== '1') {
    echo "[init-db] database '" . DB_NAME . "' already set up; nothing to do\n";
    exit(0);
}

$sql = file_get_contents(__DIR__ . '/../sql/schema.sql');
if (DB_NAME !== 'cbt_system') {
    $sql = str_replace(['CREATE DATABASE IF NOT EXISTS cbt_system', 'USE cbt_system;'], ['CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`', 'USE `' . DB_NAME . '`;'], $sql);
}

// Run statement by statement so any failure is reported (statements end with ";" at end of line).
$statements = preg_split('/;\s*$/m', preg_replace('/^--.*$/m', '', $sql));
$n = 0;
foreach ($statements as $s) {
    if (trim($s) === '') continue;
    $pdo->exec($s);
    $n++;
}

$count = $pdo->query('SELECT COUNT(*) FROM `' . DB_NAME . '`.users')->fetchColumn();
echo "[init-db] imported schema ($n statements); $count users ready\n";
