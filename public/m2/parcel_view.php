<?php
// public/m2/parcel_view.php  (M2) - one parcel, only if it belongs to the logged-in Seller
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m2_parcels.php';

$user = require_role('seller');
$p    = get_own_parcel((int)($_GET['id'] ?? 0), $user['id']);   // owner checked in the SQL
if ($p === null) {
    http_response_code(404);
    page_header('Parcel not found', $user);          // same answer for "does not exist" and "not yours"
    echo '<p>Parcel not found.</p>';
    page_footer();
    exit;
}
$history = parcel_history((int)$p['parcel_id']);

page_header('Parcel ' . $p['tracking_number'], $user);
?>
<table>
  <tr><th>Tracking number</th><td><?= e($p['tracking_number']) ?></td></tr>
  <tr><th>Recipient</th><td><?= e($p['recipient_name']) ?></td></tr>
  <tr><th>Phone</th><td><?= e($p['recipient_phone']) ?></td></tr>
  <tr><th>Address</th><td><?= e($p['recipient_address']) ?></td></tr>
  <tr><th>Weight</th><td><?= e((string)$p['weight_kg']) ?> kg</td></tr>
  <tr><th>Status</th><td><?= e($p['current_status']) ?></td></tr>
</table>
<h2>Status history</h2>
<table><tr><th>Status</th><th>Date and time</th></tr>
<?php foreach ($history as $h) { echo '<tr><td>' . e($h['status']) . '</td><td>' . e($h['changed_at']) . '</td></tr>'; } ?>
</table>
<p><a href="<?= e(url('/m2/parcels.php')) ?>">Back to my parcels</a></p>
<?php page_footer();
