<?php
/**
 * ANII Admin Dashboard — Auth API
 * Handles: login, logout, change_password, update_profile
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) session_start();

$action = $_GET['action'] ?? $_POST['action'] ?? 'logout';

switch ($action) {

  // ── Logout ─────────────────────────────────────────────────────────────────
  case 'logout':
    if (!empty($_SESSION['admin_id'])) {
      log_audit($_SESSION['admin_id'], 'logout', 'admins', $_SESSION['admin_id']);
    }
    session_unset();
    session_destroy();
    // Clear session cookie
    if (isset($_COOKIE[SESSION_NAME])) {
      setcookie(SESSION_NAME, '', time() - 3600, '/');
    }
    header('Location: ' . BASE_URL . '/index.php?reason=logout');
    exit;

  // ── Update Profile ─────────────────────────────────────────────────────────
  case 'update_profile':
    header('Content-Type: application/json');
    if (empty($_SESSION['admin_id'])) send_json(false, 'Unauthorized', null, 401);
    if (!verify_csrf($_POST['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);

    $name = sanitize($_POST['name'] ?? '');
    if (strlen($name) < 2 || strlen($name) > 100) {
      send_json(false, 'Name must be 2–100 characters.');
    }

    $avatar_path = $_SESSION['admin_avatar'];
    if (!empty($_FILES['avatar']['name'])) {
      try {
        $avatar_path = secure_upload($_FILES['avatar'], ALLOWED_IMAGE_MIMES, 'avatars');
      } catch (Exception $e) {
        send_json(false, 'Avatar upload failed: ' . $e->getMessage());
      }
    }

    $stmt = $pdo->prepare("UPDATE admins SET name=?, avatar_url=? WHERE id=?");
    $stmt->execute([$name, $avatar_path, $_SESSION['admin_id']]);

    $old_name = $_SESSION['admin_name'];
    $_SESSION['admin_name']   = $name;
    $_SESSION['admin_avatar'] = $avatar_path;

    log_audit($_SESSION['admin_id'], 'update_profile', 'admins', $_SESSION['admin_id'],
              ['name' => $old_name], ['name' => $name]);

    send_json(true, 'Profile updated successfully.', [
      'name'   => $name,
      'avatar' => $avatar_path ? BASE_URL . '/uploads/serve.php?file=' . urlencode($avatar_path) : null,
    ]);

  // ── Change Password ────────────────────────────────────────────────────────
  case 'change_password':
    header('Content-Type: application/json');
    if (empty($_SESSION['admin_id'])) send_json(false, 'Unauthorized', null, 401);
    if (!verify_csrf($_POST['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($new !== $confirm)      send_json(false, 'New passwords do not match.');
    if (strlen($new) < 8)       send_json(false, 'Password must be at least 8 characters.');
    if (!preg_match('/[A-Z]/', $new)) send_json(false, 'Include at least one uppercase letter.');
    if (!preg_match('/[0-9]/', $new)) send_json(false, 'Include at least one number.');

    $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($current, $admin['password_hash'])) {
      send_json(false, 'Current password is incorrect.');
    }

    $new_hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
    $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")
        ->execute([$new_hash, $_SESSION['admin_id']]);

    session_regenerate_id(true);
    log_audit($_SESSION['admin_id'], 'change_password', 'admins', $_SESSION['admin_id']);
    send_json(true, 'Password changed successfully.');

  default:
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}
