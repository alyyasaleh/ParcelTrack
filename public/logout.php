<?php
// public/logout.php  (MODULE 1 - owner: Member 1)
// Logging out CHANGES something, so it only happens on a POST with a valid CSRF token.
// Clicking the "Logout" menu link (a GET) only shows a confirm button.
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/m1_users.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout();
    header('Location: ' . url('/index.php'));
    exit;
}

$user = current_user();
if ($user === null) {                                // nobody is logged in
    header('Location: ' . url('/index.php'));
    exit;
}
page_header('Log out', $user, 'narrow');
?>
<p>Do you want to log out?</p>
<form method="post" action="<?= e(url('/logout.php')) ?>">
  <?= csrf_field() ?>
  <button type="submit">Log out</button>
</form>
<p class="alt"><a href="<?= e(url('/index.php')) ?>">Cancel</a></p>
<?php page_footer();