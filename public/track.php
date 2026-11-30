<?php
// public/track.php  (M2) - open to everyone, no login. Shows status, date and time only.
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/m2_parcels.php';

$input   = trim((string)($_GET['tn'] ?? ''));
$message = '';
$rows    = null;
if ($input !== '') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (rate_limit_exceeded('track:' . $ip, 20, 60, LOG_DIR)) {       // max 20 lookups per minute per visitor
        http_response_code(429);
        $message = 'Too many lookups. Please wait a minute and try again.';
    } else {
        $rows = public_track($input);
        if ($rows === null) { $message = 'No parcel found for that tracking number.'; }  // same text for every miss
    }
}

page_header('Track a parcel', current_user());
?>
<form method="get" action="<?= e(url('/track.php')) ?>">
  <label>Tracking number <input name="tn" maxlength="22" value="<?= e($input) ?>" autocomplete="off"></label>
  <button type="submit">Track</button>
</form>
<?php
if ($message !== '') { echo '<p>' . e($message) . '</p>'; }
if ($rows) {
    echo '<table><tr><th>Status</th><th>Date and time</th></tr>';
    foreach ($rows as $r) {
        echo '<tr><td>' . e($r['status']) . '</td><td>' . e($r['changed_at']) . '</td></tr>';
    }
    echo '</table>';
}
page_footer();
