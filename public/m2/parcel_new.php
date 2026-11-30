<?php
// public/m2/parcel_new.php  (M2) - a Seller registers a parcel
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m2_parcels.php';

$user  = require_role('seller');      // P1: only Sellers; the seller id comes from the session, never from the form
$error = '';
$tn    = '';
$old   = ['recipient_name' => '', 'recipient_phone' => '', 'recipient_address' => '', 'weight_kg' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$err, $d] = validate_parcel_input($_POST);
    if ($err !== null) {
        $error = $err;
        foreach ($old as $k => $_) { $old[$k] = (string)($_POST[$k] ?? ''); }
    } else {
        $tn = create_parcel($user['id'], $d['name'], $d['phone'], $d['address'], $d['weight']);
    }
}

page_header('Register a parcel', $user);
if ($error !== '') { echo '<p class="error">' . e($error) . '</p>'; }
if ($tn !== '')    { echo '<p class="ok">Parcel registered. Tracking number: <strong>' . e($tn) . '</strong></p>'; }
?>
<form method="post" action="">
  <?= csrf_field() ?>
  <p><label>Recipient name<br><input name="recipient_name" maxlength="100" required value="<?= e($old['recipient_name']) ?>"></label></p>
  <p><label>Recipient phone<br><input name="recipient_phone" maxlength="20" required value="<?= e($old['recipient_phone']) ?>"></label></p>
  <p><label>Delivery address<br><textarea name="recipient_address" maxlength="255" rows="3" required><?= e($old['recipient_address']) ?></textarea></label></p>
  <p><label>Weight (kg)<br><input name="weight_kg" inputmode="decimal" required value="<?= e($old['weight_kg']) ?>"></label></p>
  <p><button type="submit">Register parcel</button></p>
</form>
<?php page_footer();
