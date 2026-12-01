<?php
// public/register.php  (MODULE 1 - owner: Member 1) - public self-registration, SELLERS ONLY
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/m1_users.php';

$error   = null;
$success = false;
$oldName = '';
$oldUser = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();                                        // stop forged form submissions (CSRF)
    $oldName = (string)($_POST['full_name'] ?? '');
    $oldUser = trim((string)($_POST['username'] ?? ''));
    // Only these three fields are read. If an attacker adds a "role" field, it is simply ignored.
    $error = register_seller($oldName, $oldUser, (string)($_POST['password'] ?? ''));
    if ($error === null) { $success = true; }
}

page_header('Register as a seller', current_user(), 'narrow');

if ($success) {
    echo '<p class="ok">Your seller account was created. You can now log in.</p>';
    echo '<p><a href="' . e(url('/login.php')) . '">Go to the login page</a></p>';
    page_footer();
    exit;
}
if ($error !== null) { echo '<p class="error">' . e($error) . '</p>'; }
?>
<form method="post" action="<?= e(url('/register.php')) ?>">
  <?= csrf_field() ?>
  <label>Full name
    <input type="text" name="full_name" required maxlength="100" autofocus value="<?= e($oldName) ?>">
  </label>
  <label>Username (4 to 30 letters, numbers or _)
    <input type="text" name="username" required maxlength="30" autocomplete="username" value="<?= e($oldUser) ?>">
  </label>
  <label>Password (at least 10 characters)
    <input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password">
  </label>
  <button type="submit">Register</button>
</form>
<p class="alt">Already have an account? <a href="<?= e(url('/login.php')) ?>">Log in</a></p>
<?php page_footer();