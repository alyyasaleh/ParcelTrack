<?php
// public/setup_check.php  (SHARED, Stage 1) - tells you what is wrong with your setup.
// Only works from your own computer. DELETE THIS FILE before deploying to the cloud.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local use only.'); }
header('Content-Type: text/html; charset=utf-8');
$root = dirname(__DIR__);
$rows = [];
function row(string $name, bool $ok, string $fix = ''): void {
    global $rows; $rows[] = [$name, $ok, $fix];
}
row('PHP version 8.0 or newer (you have ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.0.0', '>='), 'Install a newer XAMPP.');
foreach (['pdo_mysql', 'fileinfo', 'mbstring'] as $ext) {
    row("PHP extension $ext is on", extension_loaded($ext), "Open XAMPP > Apache > Config > php.ini, remove the ';' before extension=$ext, restart Apache.");
}
row('File includes/config.local.php exists', is_file($root . '/includes/config.local.php'), 'Copy includes/config.example.php to includes/config.local.php and edit it.');
$pdo = null; $cfg = null;
if (is_file($root . '/includes/config.local.php')) {
    $cfg = require $root . '/includes/config.local.php';
    try {
        $pdo = new PDO("mysql:host={$cfg['db_host']};port=" . (int)($cfg['db_port'] ?? 3306) . ";dbname={$cfg['db_name']};charset=utf8mb4", $cfg['db_user'], $cfg['db_pass'],
                       [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        row('Database connection works', true);
    } catch (Throwable $t) {
        row('Database connection works', false, 'Is MySQL started in XAMPP? Did you run database/schema.sql and create_app_user.sql? Do db_user and db_pass in config.local.php match? (Technical detail is hidden on purpose.)');
    }
}
if ($pdo) {
    $have = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['users', 'parcels', 'parcel_status_history', 'delivery_proofs'] as $t) {
        row("Table $t exists", in_array($t, $have, true), 'Import database/schema.sql in phpMyAdmin.');
    }
    if (in_array('users', $have, true)) {
        $n = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        row("Test users loaded (found $n; seed gives 6)", $n >= 6, 'Import database/seed_test_data.sql in phpMyAdmin.');
    }
}
foreach (['storage/logs', 'storage/uploads', 'storage/ratelimit'] as $d) {
    row("Folder $d can be written to", is_dir("$root/$d") && is_writable("$root/$d"), 'Make sure the folder exists inside the project.');
}
if ($cfg) {
    $web = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true);
    row("base_url in config.local.php is '" . htmlspecialchars($cfg['base_url'] ?? '') . "'", isset($cfg['base_url']) && str_starts_with($_SERVER['SCRIPT_NAME'], $cfg['base_url'] . '/'), "It must match the address of the public folder. This page is at " . htmlspecialchars($_SERVER['SCRIPT_NAME']) . ' so base_url should be ' . htmlspecialchars(dirname($_SERVER['SCRIPT_NAME'])) . '.');
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Setup check</title>
<style>body{font-family:Arial;max-width:760px;margin:20px auto;padding:0 12px}li{margin:8px 0}.ok{color:#2e7d32}.bad{color:#c62828}small{color:#555}</style></head><body>
<h1>ParcelTrack Lite – setup check</h1><ul>
<?php $bad = 0; foreach ($rows as [$name, $ok, $fix]) { if (!$ok) $bad++; ?>
<li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✔' : '✘' ?> <?= htmlspecialchars($name) ?><?php if (!$ok && $fix): ?><br><small><?= $fix ?></small><?php endif; ?></li>
<?php } ?></ul>
<p><strong><?= $bad === 0 ? 'All checks passed. Stage 1 is complete.' : "$bad check(s) failed. Fix the first ✘ and reload." ?></strong></p>
</body></html>
