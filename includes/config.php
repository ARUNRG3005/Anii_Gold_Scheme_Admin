<?php
/**
 * ANII Admin Dashboard — Configuration
 * Edit DB credentials and paths before deploying.
 */

// ─── Environment ─────────────────────────────────────────────────────────────
define('APP_ENV', 'development'); // 'development' | 'production'

// ─── App Settings ────────────────────────────────────────────────────────────
define('APP_NAME',    'ANII Gold Scheme');
define('APP_VERSION', '1.0.0');

// ─── URL & Path Settings ─────────────────────────────────────────────────────
// Set BASE_URL to the URL where this project is served.
// Examples:
//   XAMPP:   http://localhost/anii-admin
//   Laragon: http://anii-admin.test
define('BASE_URL',  'http://localhost/Anii Gold Scheme Admin Dashboard');

// ROOT_PATH = absolute filesystem path to the project root (this file's parent)
define('ROOT_PATH', dirname(__DIR__));

// ─── Database ────────────────────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'anii_admin');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ─── Session ─────────────────────────────────────────────────────────────────
define('SESSION_NAME',     'anii_admin_session');
define('SESSION_LIFETIME', 7200); // 2 hours in seconds

// ─── Auth / Security ─────────────────────────────────────────────────────────
define('LOGIN_MAX_ATTEMPTS',    5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('BCRYPT_COST',           12);

// ─── File Uploads ────────────────────────────────────────────────────────────
// Store uploads OUTSIDE the webroot for security
define('UPLOAD_PATH', dirname(ROOT_PATH) . DIRECTORY_SEPARATOR . 'anii-uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_URL',  BASE_URL . '/uploads/serve.php');
define('MAX_UPLOAD_BYTES',     5 * 1024 * 1024); // 5 MB

define('ALLOWED_IMAGE_MIMES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_DOC_MIMES',   ['image/jpeg', 'image/png', 'application/pdf']);

// ─── Email / SMTP ─────────────────────────────────────────────────────────────
define('SMTP_HOST',     'smtp.gmail.com');
define('SMTP_PORT',     587);
define('SMTP_USER',     'no-reply@anii.com');
define('SMTP_PASS',     'your_app_password');
define('SMTP_FROM',     'ANII Admin <no-reply@anii.com>');

// ─── Locale ───────────────────────────────────────────────────────────────────
define('CURRENCY_SYMBOL', '₹');
define('APP_TIMEZONE',    'Asia/Kolkata');
date_default_timezone_set(APP_TIMEZONE);

// ─── Error Reporting ─────────────────────────────────────────────────────────
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
