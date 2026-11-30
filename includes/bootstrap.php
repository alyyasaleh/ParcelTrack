<?php
// includes/bootstrap.php  (SHARED)  Every page starts with:  require __DIR__ . '/../includes/bootstrap.php';
define('ROOT_DIR', dirname(__DIR__));
define('LOG_DIR', ROOT_DIR . '/storage/logs');
define('UPLOAD_DIR', ROOT_DIR . '/storage/uploads');   // outside public/, so it has no web address

ini_set('display_errors', '0');                    // never show PHP errors to users (policy P4)
ini_set('log_errors', '1');
ini_set('error_log', LOG_DIR . '/php-error.log');  // technical details go here instead

set_exception_handler(function (Throwable $t) {
    error_log($t->getMessage() . ' in ' . $t->getFile() . ':' . $t->getLine());
    http_response_code(500);
    echo 'Something went wrong. Please try again later.';   // generic message only
});

header('X-Content-Type-Options: nosniff');

/** Reads includes/config.local.php once. */
function app_config(): array
{
    static $c = null;
    if ($c === null) { $c = require __DIR__ . '/config.local.php'; }
    return $c;
}

/** Builds a web address that works wherever the project is placed, e.g. url('/login.php'). */
function url(string $path): string
{
    return rtrim(app_config()['base_url'] ?? '', '/') . $path;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
start_secure_session();
