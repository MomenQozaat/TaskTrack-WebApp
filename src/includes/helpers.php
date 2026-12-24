<?php

// Shared helpers: output escaping and CSRF protection.
// Include this file at the top of every page, before any HTML output.

// Show a friendly error page instead of a PHP fatal error.
// Details go to the server log only, never to the browser.
set_exception_handler(function (Throwable $exception) {
    error_log('Unhandled ' . get_class($exception) . ': ' . $exception->getMessage());

    // PDOException is also a RuntimeException: treat both as "database unavailable"
    $isDatabaseError = $exception instanceof RuntimeException;

    if (!headers_sent()) {
        http_response_code($isDatabaseError ? 503 : 500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $message = $isDatabaseError
        ? 'The database is not available right now. Please try again in a moment.'
        : 'Something went wrong. Please try again.';

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<title>TaskTrack - Error</title>'
        . '<link rel="stylesheet" href="assets/css/style.css"></head>'
        . '<body><main class="main-content"><section class="form-container">'
        . '<h1>Service unavailable</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a class="btn" href="index.php">Try again</a></p>'
        . '</section></main></body></html>';
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,   // JavaScript cannot read the session cookie
        'cookie_samesite' => 'Lax',  // Cookie is not sent with cross-site POST requests
        'use_strict_mode' => true,
    ]);
}

// Escape output to prevent HTML injection (XSS)
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Return the CSRF token for this session, creating it on first use
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Hidden input to place inside every POST form
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Stop the request if the submitted token does not match the session token
function csrf_verify()
{
    $submitted = $_POST['csrf_token'] ?? '';

    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        exit('Invalid or expired form token. Please go back, refresh the page and try again.');
    }
}
