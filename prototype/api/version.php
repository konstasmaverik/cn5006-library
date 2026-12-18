<?php
/**
 * JSON endpoint for assets/js/sync.js: {"v": "<data fingerprint>"}.
 * Access: logged-in users only (401 otherwise).
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!Auth::check()) {
    http_response_code(401);
    exit(json_encode(['error' => 'login required']));
}
// Release the session lock so this poll never delays other requests.
session_write_close();

try {
    echo json_encode(['v' => Sync::version()]);
} catch (PDOException $e) {
    logError($e);
    http_response_code(503);
    echo json_encode(['error' => 'unavailable']);
}
