<?php
// includes/helpers.php  (shared helpers: output encoding, logging, validation, rate limit)

/** Output encoding: use e() every time you print user-supplied text in HTML (stops XSS). */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Security log (policy P5). One line per event. Never pass passwords or full addresses. */
function log_event(string $event, ?int $userId = null, string $detail = ''): void
{
    $detail = substr(preg_replace('/[\x00-\x1F]+/', ' ', $detail), 0, 200); // no line breaks (log forging)
    $line   = date('c') . "\t" . $event . "\tuser=" . ($userId ?? '-') . "\t" . $detail . "\n";
    @file_put_contents(LOG_DIR . '/security.log', $line, FILE_APPEND | LOCK_EX);
}

function valid_username(string $u): bool
{
    return preg_match('/^[A-Za-z0-9_]{4,30}$/', $u) === 1;
}

/** Returns an error message, or null when the password is acceptable (policy P2). */
function password_problem(string $pw, string $username): ?string
{
    if (mb_strlen($pw) < 10)                    { return 'Password must be at least 10 characters.'; }
    if (strlen($pw) > 72)                       { return 'Password must be 72 bytes or shorter.'; } // bcrypt limit
    if (strcasecmp($pw, $username) === 0)       { return 'Password must not be the same as your username.'; }
    return null;
}

/** Returns the cleaned phone number, or null if it does not look like a phone number. */
function clean_phone(string $p): ?string
{
    $p = preg_replace('/[\s\-]/', '', $p);
    return preg_match('/^\+?[0-9]{9,13}$/', $p) === 1 ? $p : null;
}

/** Returns the weight as a float, or null if it is not a number between 0 (exclusive) and 100. */
function clean_weight($w): ?float
{
    if (!is_numeric($w))                   { return null; }
    $f = (float)$w;
    return ($f > 0 && $f <= 100) ? round($f, 2) : null;
}

/** Returns true when $key has made more than $max requests within $windowSec seconds. */
function rate_limit_exceeded(string $key, int $max, int $windowSec, string $dir): bool
{
    $fh = @fopen($dir . '/rl_' . hash('sha256', $key) . '.json', 'c+');
    if (!$fh) { return false; }                      // if the file cannot be opened, do not lock everyone out
    flock($fh, LOCK_EX);
    $data = json_decode((string)stream_get_contents($fh), true);
    $now  = time();
    if (!is_array($data) || $now - (int)($data['start'] ?? 0) >= $windowSec) {
        $data = ['start' => $now, 'count' => 0];
    }
    $data['count']++;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data['count'] > $max;
}
