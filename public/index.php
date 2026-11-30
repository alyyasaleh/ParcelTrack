<?php
// public/index.php  (SHARED) home page. Stage 1 version: it only shows the menu for the current user.
require __DIR__ . '/../includes/bootstrap.php';
$user = current_user();
page_header('Welcome', $user);
?>
<p>ParcelTrack Lite – a small parcel tracking system for RapidExpress Sdn. Bhd.</p>
<?php if ($user === null): ?>
  <p>Use the menu above to track a parcel, log in or register as a seller.</p>
<?php else: ?>
  <p>You are logged in as <strong><?= e($user['name']) ?></strong> (<?= e($user['role']) ?>). Use the menu above.</p>
<?php endif;
page_footer();
