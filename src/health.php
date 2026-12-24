<?php

// Health endpoint used by Docker HEALTHCHECK and CI.
// Returns 200 when the web server AND the database are working, 503 otherwise.

require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
    $database = new Database();
    $database->connect()->query('SELECT 1');

    http_response_code(200);
    echo json_encode(['status' => 'ok', 'database' => 'up']);
} catch (Throwable $exception) {
    error_log('Health check failed: ' . $exception->getMessage());

    http_response_code(503);
    echo json_encode(['status' => 'error', 'database' => 'down']);
}
