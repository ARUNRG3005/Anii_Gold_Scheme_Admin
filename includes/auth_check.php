<?php
/**
 * ANII Admin Dashboard — Session Authentication Guard
 * Include at the top of every authenticated page.
 */

require_once __DIR__ . '/config.php';

// Configure session before starting
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');
if (APP_ENV === 'production') {
    ini_set('session.cookie_secure', 1);
}

session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not authenticated
if (empty($_SESSION['admin_id'])) {
    $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
    header('Location: ' . BASE_URL . '/index.php?redirect=' . $redirect);
    exit;
}

// Session expiry check
if (isset($_SESSION['last_activity']) &&
    (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
    session_unset();
    session_destroy();
    header('Location: ' . BASE_URL . '/index.php?reason=timeout');
    exit;
}
$_SESSION['last_activity'] = time();
