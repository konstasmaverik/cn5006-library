<?php
/**
 * Logout: destroys the session and returns to the public page.
 * Only accepts POST with a valid CSRF token, so other sites cannot
 * log the user out with a simple link.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (!isPost() || !Csrf::verify()) {
    redirect(Auth::check() ? 'dashboard.php' : 'index.php');
}

$lang = Lang::current();
Auth::logout();

// Start a fresh, empty session only to carry the "logged out" message.
session_start();
$_SESSION['lang'] = $lang;
flash('success', __('auth.logged_out'));

redirect('index.php');
