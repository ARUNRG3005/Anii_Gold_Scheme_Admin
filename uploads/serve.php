<?php
/**
 * ANII Admin Dashboard — Secure File Serving Endpoint
 * Serves files from outside the webroot after verifying authentication
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Start secure session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) session_start();

// 1. Session verification
if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    die('Unauthorized access.');
}

// 2. Validate filename parameter
$file = $_GET['file'] ?? '';
if (empty($file)) {
    http_response_code(400);
    die('Bad request: File parameter required.');
}

// Prevent path traversal
$file = str_replace(['../', '..\\'], '', $file);
$file_path = UPLOAD_PATH . $file;

// Ensure it exists
if (!file_exists($file_path) || is_dir($file_path)) {
    http_response_code(404);
    die('File not found.');
}

// 3. RBAC/Permission Check
// Avatars and customer photos can be viewed by all authenticated admins.
// Sensitive KYC documents (ID proofs) require support role or above.
$is_kyc_doc = (strpos($file, 'id_docs') === 0);
if ($is_kyc_doc) {
    $role = $_SESSION['admin_role'] ?? '';
    if (!in_array($role, ['support', 'manager', 'superadmin'])) {
        http_response_code(403);
        die('Forbidden: Insufficient permissions.');
    }
}

// 4. Content Type Header
$mime_types = [
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
    'pdf'  => 'application/pdf',
];
$ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
$content_type = $mime_types[$ext] ?? 'application/octet-stream';

// Prevent MIME type sniffing
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $content_type);
header('Content-Length: ' . filesize($file_path));

// For PDFs, we can choose inline or attachment. Standard is inline.
if ($content_type === 'application/pdf') {
    header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
} else {
    header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
}

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Read and serve file
readfile($file_path);
exit;
