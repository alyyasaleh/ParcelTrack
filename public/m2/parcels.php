<?php
// public/m2/parcels.php  (M2) - the Seller's own parcels, with search
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m2_parcels.php';

$user = require_role('seller');
$q    = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) > 50) { $q = mb_substr($q, 0, 50); }
$rows = search_own_parcels($user['id'], $q);

page_header('My parcels', $user);
?>
<form method="get" action="">
  <label>Search (tracking number or recipient name)
    <input name="q" maxlength="50" value="<?= e($q) ?>"></label>
  <button type="submit">Search</button>
</form>
<?php
if (!$rows) {
    echo '<p>No parcels found.</p>';
} else {
    echo '<table><tr><th>Tracking number</th><th>Recipient</th><th>Status</th><th></th></tr>';
    foreach ($rows as $r) {
        echo '<tr><td>' . e($r['tracking_number']) . '</td><td>' . e($r['recipient_name']) . '</td><td>' . e($r['current_status'])
           . '</td><td><a href="' . e(url('/m2/parcel_view.php?id=' . (int)$r['parcel_id'])) . '">View</a></td></tr>';
    }
    echo '</table>';
}
page_footer();
