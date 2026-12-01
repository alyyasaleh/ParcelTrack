<?php
// public/login.php  (MODULE 1 - owner: Member 1) - login for Seller, Rider and Admin
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/m1_users.php';

if (current_user() !== null) {                      // already logged in: go to the home page
    header('Location: ' . url('/index.php'));
    exit;
}

$error   = null;
$oldUser = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();                                    // stop forged form submissions (CSRF)
    $oldUser = trim((string)($_POST['username'] ?? ''));
    if (attempt_login($oldUser, (string)($_POST['password'] ?? ''))) {
        header('Location: ' . url('/index.php'));    // success: go to the home page
        exit;
    }
    // ONE message for every failure: wrong username, wrong password, locked or disabled.
    $error = 'Login failed. Check your username and password, or try again later.';
}

page_header('Login', null, 'narrow');
if ($error !== null) { echo '<p class="error">' . e($error) . '</p>'; }
?>
<form method="post" action="<?= e(url('/login.php')) ?>">
  <?= csrf_field() ?>
  <label>Username
    <input type="text" name="username" required maxlength="30" autocomplete="username" autofocus value="<?= e($oldUser) ?>">
  </label>
  <label>Password
    <input type="password" name="password" required maxlength="72" autocomplete="current-password">
  </label>
  <button type="submit">Log in</button>
</form>
<p class="alt">New seller? <a href="<?= e(url('/register.php')) ?>">Create an account</a></p>
<?php page_footer();