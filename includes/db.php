<?php
/**
 * ANII Admin Dashboard — PDO Database Connection (Singleton)
 */

require_once __DIR__ . '/config.php';

function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST, DB_NAME, DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // In production, log and show generic error
        error_log('Database connection failed: ' . $e->getMessage());
        if (APP_ENV === 'development') {
            die('<pre style="color:red;">Database connection failed: ' . htmlspecialchars($e->getMessage()) . '</pre>');
        } else {
            http_response_code(503);
            die('Service temporarily unavailable. Please try again later.');
        }
    }

    return $pdo;
}

// Global $pdo instance for convenience
$pdo = get_pdo();
