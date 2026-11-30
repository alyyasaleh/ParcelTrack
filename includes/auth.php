<?php
// includes/auth.php  (written by M1, used by M2 and M3)

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    session_set_cookie_params([
        'lifetime' => 0,                              // cookie ends when the browser closes
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),      // becomes true automatically once you use HTTPS
        'httponly' => true,                           // JavaScript cannot read the session cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Who is logged in? The role is read from the DATABASE on every request, never trusted from the browser. */
function current_user(): ?array
{
    if (empty($_SESSION['uid'])) { return null; }
    $st = db()->prepare('SELECT user_id, role, full_name FROM users WHERE user_id = ? AND is_active = 1');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    if (!$u) { $_SESSION = []; return null; }          // account disabled or removed: end the session
    return ['id' => (int)$u['user_id'], 'role' => $u['role'], 'name' => $u['full_name']];
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) { header('Location: ' . url('/login.php')); exit; }
    return $u;
}

/** Put this at the top of every protected page, e.g.  $user = require_role('seller');  */
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        log_event('ACCESS_DENIED', $u['id'], 'role ' . $u['role'] . ' tried ' . basename($_SERVER['SCRIPT_NAME'] ?? ''));
        http_response_code(403);
        echo 'You do not have access to this page.';
        exit;
    }
    return $u;
}

/* ---------- CSRF protection (M1; used by every POST form in M1, M2 and M3) ---------- */

/** Returns this session's secret CSRF token, creating it the first time. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));   // 64 random hex characters
    }
    return $_SESSION['csrf'];
}

/** The hidden form field. Put  <?= csrf_field() ?>  inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the start of every POST handler. Stops the request if the token is missing or wrong. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        $uid = isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
        log_event('CSRF_FAIL', $uid, basename($_SERVER['SCRIPT_NAME'] ?? ''));
        http_response_code(400);
        echo 'Your form has expired. Please go back, reload the page and try again.';
        exit;
    }
}
