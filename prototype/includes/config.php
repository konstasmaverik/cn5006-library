<?php
/**
 * Application configuration.
 *
 * Database credentials, registration codes and role identifiers used across
 * the whole application. Change the DB_* values to match the target server.
 */
declare(strict_types=1);

defined('APP_ROOT') || exit;

/* ---- Database --------------------------------------------------------- */
const DB_HOST    = '127.0.0.1';
const DB_PORT    = 3306;
const DB_NAME    = 'library_db';
const DB_USER    = 'library_app';
const DB_PASS    = '6611c9b8909d857d159076eb';
const DB_CHARSET = 'utf8mb4';

/* ---- Roles (must match the `roles` table) ----------------------------- */
const ROLE_MEMBER    = 1;
const ROLE_LIBRARIAN = 2;

/**
 * Registration code per role, issued by the library management.
 * One shared code for all members and one for all librarians.
 */
const REGISTRATION_CODES = [
    ROLE_MEMBER    => 'MEMB2026',
    ROLE_LIBRARIAN => 'LIBR2026',
];

/* ---- Lending rules ----------------------------------------------------- */
const MAX_BOOKS_PER_MEMBER = 3;   // active reservations + open loans
// After this many wrong passwords the account waits before trying again.
const LOGIN_MAX_FAILURES = 5;
const LOGIN_LOCK_SECONDS = 60;

const LOAN_DAYS            = 15;  // default loan period

/* ---- Application ------------------------------------------------------ */
const APP_NAME_KEY   = 'app.name';           // translated via Lang
const DEFAULT_LANG   = 'el';
const SESSION_NAME   = 'LIBSESSID';
const LOG_FILE       = APP_ROOT . '/logs/error.log';

/* Library location shown on the public map */
const LIBRARY_LAT  = 37.98381;
const LIBRARY_LNG  = 23.72754;
