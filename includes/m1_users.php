<?php
// includes/m1_users.php  (MODULE 1 - Login and User Management - owner: Member 1)

/**
 * Creates an account. $role is chosen by OUR CODE ('seller' or 'rider'), never by a form field.
 * Returns null on success, or a user-safe error message.
 */
function create_user(string $role, string $fullName, string $username, string $password): ?string
{
    $fullName = trim($fullName);
    $len      = mb_strlen($fullName);
    if ($len < 2 || $len > 100)       { return 'Please enter a name (2 to 100 characters).'; }
    if (!valid_username($username))    { return 'Username must be 4 to 30 letters, numbers or underscores.'; }
    if (($problem = password_problem($password, $username)) !== null) { return $problem; }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);   // salted bcrypt hash
    try {
        $st = db()->prepare('INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, ?)');
        $st->execute([$fullName, $username, $hash, $role]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') { return 'That username is not available.'; }  // duplicate username
        throw $e;                                                                      // any other error: generic error page
    }
    log_event('ACCOUNT_CREATED', (int)db()->lastInsertId(), 'role ' . $role);
    return null;
}

/** Public self-registration. The role is ALWAYS 'seller' - a visitor can never become rider or admin here. */
function register_seller(string $fullName, string $username, string $password): ?string
{
    return create_user('seller', $fullName, $username, $password);
}

const MAX_FAILED   = 5;    // wrong passwords before the account is locked (our choice)
const LOCK_MINUTES = 15;   // how long the lock lasts (our choice)
// A real bcrypt hash of a random string. Used so "unknown username" takes as long as "wrong password".
const DUMMY_HASH = '$2y$12$y37MRilAy1sxL/ZNE4b5FOM4wIsepazjF4Ngp61m/o4bPNa6g3L6y';

/**
 * Checks a username and password. Returns true and logs the user in, or returns false.
 * The page shows ONE generic message for every failure, so attackers learn nothing.
 */
function attempt_login(string $username, string $password): bool
{
    $st = db()->prepare('SELECT user_id, password_hash, is_active, failed_attempts, locked_until FROM users WHERE username = ?');
    $st->execute([$username]);
    $u = $st->fetch();

    if (!$u) {                                                  // no such username
        password_verify($password, DUMMY_HASH);                 // do the same slow work as a real check
        log_event('LOGIN_FAILED', null, 'unknown username');   // do not log what was typed
        return false;
    }
    $id        = (int)$u['user_id'];
    $failed    = (int)$u['failed_attempts'];
    $lockedNow = $u['locked_until'] !== null && strtotime($u['locked_until']) > time();
    if ($u['locked_until'] !== null && !$lockedNow) { $failed = 0; }   // the old lock has expired

    if ($lockedNow)             { log_event('LOGIN_LOCKED', $id); return false; }
    if (!(int)$u['is_active'])  { log_event('LOGIN_FAILED', $id, 'account disabled'); return false; }

    if (!password_verify($password, $u['password_hash'])) {    // wrong password
        $failed++;
        $lock = $failed >= MAX_FAILED ? date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60) : null;
        db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE user_id = ?')
            ->execute([$failed, $lock, $id]);
        log_event('LOGIN_FAILED', $id, 'wrong password, attempt ' . $failed);
        return false;
    }

    // Correct password: reset the counter, then start a fresh session.
    db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?')->execute([$id]);
    session_regenerate_id(true);          // new session ID after login (stops session fixation)
    $_SESSION['uid'] = $id;               // this is what current_user() in auth.php reads
    log_event('LOGIN_OK', $id);
    return true;
}

/** Ends the session completely: on the server AND in the browser. */
function logout(): void
{
    log_event('LOGOUT', isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null);
    $_SESSION = [];                                     // 1. empty the session data
    if (ini_get('session.use_cookies')) {               // 2. tell the browser to delete its cookie
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();                                  // 3. delete the session file on the server
}

/* ---------- Admin user management (Admin-only pages call these) ---------- */

/** Admin creates a Rider account. The role 'rider' is fixed here. Call ONLY from an admin-only page. */
function create_rider(int $adminId, string $fullName, string $username, string $password): ?string
{
    $error = create_user('rider', $fullName, $username, $password);
    if ($error === null) {
        log_event('RIDER_CREATED', $adminId, 'new rider ' . $username);   // who (admin) created whom
    }
    return $error;
}

/** All accounts for the admin list. Never selects password_hash. */
function list_accounts(): array
{
    return db()->query('SELECT user_id, full_name, username, role, is_active, failed_attempts, locked_until
                        FROM users ORDER BY role, username')->fetchAll();
}

/**
 * Disable or enable a seller/rider account (P1: a rider is disabled on the day they leave;
 * P5: affected accounts are locked after a suspected breach). Admin accounts cannot be changed here,
 * so an admin can never disable themselves. Returns true if a row was changed.
 */
function set_account_active(int $adminId, int $targetId, bool $active): bool
{
    $st = db()->prepare("UPDATE users SET is_active = ? WHERE user_id = ? AND role IN ('seller', 'rider')");
    $st->execute([$active ? 1 : 0, $targetId]);
    $changed = $st->rowCount() > 0;
    if ($changed) {
        log_event($active ? 'ACCOUNT_ENABLED' : 'ACCOUNT_DISABLED', $adminId, 'target user ' . $targetId);
    }
    return $changed;
}

/** Admin clears a login lockout early (for example after checking with the user). */
function unlock_account(int $adminId, int $targetId): bool
{
    $st = db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?');
    $st->execute([$targetId]);
    $changed = $st->rowCount() > 0;
    if ($changed) {
        log_event('ACCOUNT_UNLOCKED', $adminId, 'target user ' . $targetId);
    }
    return $changed;
}

/**
 * Any logged-in user changes their OWN password (P2). The current password must be correct.
 * Returns null on success, or a user-safe error message.
 */
function change_password(int $userId, string $current, string $new): ?string
{
    $st = db()->prepare('SELECT username, password_hash FROM users WHERE user_id = ?');
    $st->execute([$userId]);
    $u = $st->fetch();
    if (!$u || !password_verify($current, $u['password_hash'])) {
        log_event('PASSWORD_CHANGE_FAILED', $userId, 'wrong current password');
        return 'Your current password is not correct.';
    }
    if (($problem = password_problem($new, $u['username'])) !== null) { return $problem; }
    if (password_verify($new, $u['password_hash']))                    { return 'Your new password must be different from the current one.'; }

    db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
        ->execute([password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]), $userId]);
    session_regenerate_id(true);          // new session ID after a security change
    log_event('PASSWORD_CHANGED', $userId);
    return null;
}
