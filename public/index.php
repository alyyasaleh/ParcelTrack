<?php
// public/index.php  (SHARED) home page. Shows a short welcome and quick links for the current role.
require __DIR__ . '/../includes/bootstrap.php';
$user = current_user();
page_header('Welcome', $user);
?>
<p class="lead">ParcelTrack Lite &ndash; a small parcel tracking system for RapidExpress Sdn. Bhd.</p>
<?php if ($user === null): ?>
  <p>Track a parcel with its tracking number, log in, or register as a seller.</p>
  <p>
    <a class="btn" href="<?= e(url('/login.php')) ?>">Log in</a>
    <a class="btn ghost" href="<?= e(url('/register.php')) ?>">Register as seller</a>
    <a class="btn ghost" href="<?= e(url('/track.php')) ?>">Track a parcel</a>
  </p>
<?php else: ?>
  <p>You are logged in as <strong><?= e($user['name']) ?></strong> (<?= e($user['role']) ?>).</p>
  <div class="cards">
  <?php if ($user['role'] === 'seller'): ?>
    <a class="card" href="<?= e(url('/m2/parcel_new.php')) ?>"><strong>Register parcel</strong><span>Add a new parcel to send</span></a>
    <a class="card" href="<?= e(url('/m2/parcels.php')) ?>"><strong>My parcels</strong><span>See and search your parcels</span></a>
  <?php elseif ($user['role'] === 'rider'): ?>
    <a class="card" href="<?= e(url('/m3/deliveries.php')) ?>"><strong>My deliveries</strong><span>Parcels assigned to you</span></a>
  <?php elseif ($user['role'] === 'admin'): ?>
    <a class="card" href="<?= e(url('/m3/assign.php')) ?>"><strong>Assign parcels</strong><span>Give parcels to riders</span></a>
    <a class="card" href="<?= e(url('/m3/dashboard.php')) ?>"><strong>Dashboard</strong><span>Parcels by status</span></a>
    <a class="card" href="<?= e(url('/admin/users.php')) ?>"><strong>Users</strong><span>Create riders, disable or unlock accounts</span></a>
  <?php endif; ?>
    <a class="card" href="<?= e(url('/change_password.php')) ?>"><strong>Change password</strong><span>Keep your account safe</span></a>
    <a class="card" href="<?= e(url('/track.php')) ?>"><strong>Track a parcel</strong><span>Look up any tracking number</span></a>
  </div>
<?php endif;
page_footer();
