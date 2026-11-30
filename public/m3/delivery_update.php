<?php
// public/m3/delivery_update.php  (M3) - a rider updates ONE of his/her parcels; 'Delivered' needs a proof photo
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m3_delivery.php';

$user     = require_role('rider');
$parcelId = (int)($_POST['parcel_id'] ?? $_GET['parcel_id'] ?? 0);
$message  = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // The function checks: status value, "is this parcel assigned to ME?", allowed step, photo content.
    $message = rider_update_status($parcelId, $user['id'], (string)($_POST['status'] ?? ''), $_FILES['photo'] ?? null) ?? 'Saved.';
}
$p = rider_get_parcel($parcelId, $user['id']);           // owner checked in the SQL
if ($p === null) {
    http_response_code(404);
    page_header('Parcel not found', $user);
    echo '<p>Parcel not found.</p>';
    page_footer();
    exit;
}

page_header('Update delivery', $user);
if ($message !== '') { echo '<p>' . e($message) . '</p>'; }
echo '<p>Parcel <strong>' . e($p['tracking_number']) . '</strong> - current status: <strong>' . e($p['current_status']) . '</strong></p>';
$options = RIDER_NEXT[$p['current_status']] ?? [];
if (!$options) {
    echo '<p>No further update is possible for this parcel.</p>';
} else {
?>
<form method="post" action="" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="parcel_id" value="<?= (int)$p['parcel_id'] ?>">
  <p><label>New status
    <select name="status">
      <?php foreach ($options as $o) { echo '<option>' . e($o) . '</option>'; } ?>
    </select></label></p>
  <p><label>Proof photo (JPG or PNG, maximum 2 MB; required for Delivered)
    <input type="file" name="photo" accept="image/jpeg,image/png"></label></p>
  <p><button type="submit">Save</button></p>
</form>
<?php
}
echo '<p><a href="' . e(url('/m3/deliveries.php')) . '">Back to my deliveries</a></p>';
page_footer();
