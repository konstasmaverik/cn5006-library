<?php
/**
 * Bootstrap file – included first by every page.
 *
 * Loads configuration and classes, starts a hardened PHP session,
 * initialises the language and calculates the relative path to the
 * application root (so pages inside sub-folders can link to assets).
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/includes/config.php';
require_once APP_ROOT . '/includes/Database.php';
require_once APP_ROOT . '/includes/Lang.php';
require_once APP_ROOT . '/includes/Csrf.php';
require_once APP_ROOT . '/includes/Validator.php';
require_once APP_ROOT . '/includes/Auth.php';
require_once APP_ROOT . '/includes/Book.php';
require_once APP_ROOT . '/includes/Reservation.php';
require_once APP_ROOT . '/includes/Loan.php';
require_once APP_ROOT . '/includes/Sync.php';
require_once APP_ROOT . '/includes/helpers.php';

date_default_timezone_set('Europe/Athens');

// Do not tell visitors which PHP version runs the site.
header_remove('X-Powered-By');
// Basic browser protections: no framing by other sites (clickjacking),
// no guessing of file types, and no full URLs sent to other sites.
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_FILE);

/* ---- Session ---------------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---- Relative path from the current script to the app root ------------ */
// (404.php sets BASE itself, because the server shows it for any missing URL.)
if (!defined('BASE')) {
$scriptDir = dirname((string) realpath($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$relative  = trim(substr($scriptDir, strlen(APP_ROOT)), DIRECTORY_SEPARATOR);
define('BASE', $relative === '' ? '' : str_repeat('../', substr_count($relative, DIRECTORY_SEPARATOR) + 1));
unset($scriptDir, $relative);
}

Lang::init();
