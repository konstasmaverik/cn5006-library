<?php
/**
 * Direct link to the "Forbidden Action" page (HTTP 403).
 * Normally it is rendered by Auth::requireRole() on the protected page itself.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

Auth::requireLogin();
Auth::forbidden();
