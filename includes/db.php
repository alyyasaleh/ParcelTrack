<?php
// includes/db.php  (shared: one database connection for all three modules)
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c   = app_config();
        $dsn = "mysql:host={$c['db_host']};port=" . (int)($c['db_port'] ?? 3306) . ";dbname={$c['db_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors become exceptions (we log them)
            PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
