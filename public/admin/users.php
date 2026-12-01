<?php
// public/admin/users.php  (MODULE 1 - owner: Member 1)
// ADMIN ONLY: create Rider accounts, disable/enable accounts, unlock locked accounts.
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m1_users.php';

$admin = require_role('admin');          // server-side check: anyone who is not Admin stops here (403)

$msg     = null;
$err     = null;
$oldName = '';
$oldUser = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action   = (string)($_POST['action'] ?? '');
    $targetId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'create_rider') {
        $oldName = (string)($_POST['full_name'] ?? '');
        $oldUser = trim((string)($_POST['username'] ?? ''));
        $err = create_rider($admin['id'], $oldName, $oldUser, (string)($_POST['password'] ?? ''));
        if ($err === null) {
            $msg = 'Rider account created.';
            $oldName = '';
            $oldUser = '';
        }
    } elseif ($action === 'disable' || $action === 'enable') {
        if (set_account_active($admin['id'], $targetId, $action === 'enable')) {
            $msg = 'Account updated.';
        } else {
            $err = 'That account cannot be changed.';
        }
    } elseif ($action === 'unlock') {
        if (unlock_account($admin['id'], $targetId)) {
            $msg = 'Account unlocked.';
        } else {
            $err = 'That account was not locked.';
        }
    } else {
        $err = 'Unknown action.';
    }
}

/** Prints one small POST button with the CSRF token, e.g. "Disable". */
function action_button(int $userId, string $action, string $label, string $class = '', string $confirm = ''): string
{
    return '<form method="post" style="display:inline">' . csrf_field()
         . '<input type="hidden" name="action" value="' . e($action) . '">'
         . '<input type="hidden" name="user_id" value="' . $userId . '">'
         . '<button type="submit"' . ($class !== '' ? ' class="' . e($class) . '"' : '')
         . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . e($label) . '</button></form>';
}

page_header('Manage users', $admin);
if ($msg !== null) { echo '<p class="ok">' . e($msg) . '</p>'; }
if ($err !== null) { echo '<p class="error">' . e($err) . '</p>'; }
?>
<h2>Create a Rider account</h2>
<form method="post" action="<?= e(url('/admin/users.php')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="create_rider">
  <label>Full name
    <input type="text" name="full_name" required maxlength="100" value="<?= e($oldName) ?>">
  </label>
  <label>Username (4 to 30 letters, numbers or _)
    <input type="text" name="username" required maxlength="30" value="<?= e($oldUser) ?>">
  </label>
  <label>First password (at least 10 characters; give it to the rider privately)
    <input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password">
  </label>
  <button type="submit">Create rider</button>
</form>

<h2>All accounts</h2>
<table>
  <tr><th>Username</th><th>Name</th><th>Role</th><th>Status</th><th>Actions</th></tr>
<?php foreach (list_accounts() as $u):
    $id     = (int)$u['user_id'];
    $locked = $u['locked_until'] !== null && strtotime($u['locked_until']) > time();
    $status = ((int)$u['is_active'] === 1 ? 'Active' : 'Disabled') . ($locked ? ', locked' : '');
?>
  <tr>
    <td><?= e($u['username']) ?></td>
    <td><?= e($u['full_name']) ?></td>
    <td><span class="badge badge-role"><?= e($u['role']) ?></span></td>
    <td>
      <?php
      echo (int)$u['is_active'] === 1 ? '<span class="badge badge-ok">Active</span>' : '<span class="badge badge-off">Disabled</span>';
      if ($locked) { echo ' <span class="badge badge-lock">Locked</span>'; }
      ?>
    </td>
    <td>
      <?php
      if ($u['role'] !== 'admin') {
          echo (int)$u['is_active'] === 1
              ? action_button($id, 'disable', 'Disable', 'btn-danger', 'Disable this account? The user will not be able to log in.')
              : action_button($id, 'enable', 'Enable', 'btn-ghost');
      }
      if ($locked || (int)$u['failed_attempts'] > 0) {
          echo ' ' . action_button($id, 'unlock', 'Unlock', 'btn-ghost');
      }
      ?>
    </td>
  </tr>
<?php endforeach; ?>
</table>
<?php page_footer();
