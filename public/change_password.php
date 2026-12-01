<?php
// public/change_password.php  (MODULE 1 - owner: Member 1) - any logged-in user changes their own password
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/m1_users.php';

$user = require_login();                 // Seller, Rider or Admin - but must be logged in
$msg  = null;
$err  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!hash_equals($new, $confirm)) {
        $err = 'The two new passwords do not match.';
    } else {
        // The user ID comes from the SESSION, never from the form: you can only change YOUR password.
        $err = change_password($user['id'], $current, $new);
        if ($err === null) { $msg = 'Your password has been changed.'; }
    }
}

page_header('Change password', $user, 'narrow');
if ($msg !== null) { echo '<p class="ok">' . e($msg) . '</p>'; }
if ($err !== null) { echo '<p class="error">' . e($err) . '</p>'; }
?>
<form method="post" action="<?= e(url('/change_password.php')) ?>">
  <?= csrf_field() ?>
  <label>Current password
    <input type="password" name="current_password" required maxlength="72" autocomplete="current-password">
  </label>
  <label>New password (at least 10 characters)
    <input type="password" name="new_password" required minlength="10" maxlength="72" autocomplete="new-password">
  </label>
  <label>Type the new password again
    <input type="password" name="confirm_password" required minlength="10" maxlength="72" autocomplete="new-password">
  </label>
  <button type="submit">Change password</button>
</form>
<?php page_footer();
