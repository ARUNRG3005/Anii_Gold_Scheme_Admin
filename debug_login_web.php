<?php
/**
 * TEMPORARY DEBUG PAGE — DELETE AFTER USE
 * Access via: http://localhost/Anos%20Gold%20Scheme%20Admin%20Dashboard/debug_login_web.php
 *
 * This shows exactly what the web server sees during login.
 */

// Start session exactly as index.php does
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_name('anii_admin_session');
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/html; charset=utf-8');

$result = [];

// 1. Environment
$result['BASE_URL']         = BASE_URL;
$result['DB_NAME']          = DB_NAME;
$result['SESSION_NAME']     = SESSION_NAME;
$result['Session ID']       = session_id();
$result['Session data']     = $_SESSION;
$result['CSRF token in session'] = $_SESSION['csrf_token'] ?? '(none)';

// 2. Admin record
try {
    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, is_active FROM admins WHERE email = ?");
    $stmt->execute(['admin@anii.com']);
    $admin = $stmt->fetch();
    if ($admin) {
        $result['Admin found']       = 'YES';
        $result['Admin is_active']   = $admin['is_active'];
        $result['Hash length']       = strlen($admin['password_hash']);
        $result['Hash preview']      = substr($admin['password_hash'], 0, 10) . '...';
        $result['password_verify()'] = password_verify('Admin@1234', $admin['password_hash']) ? 'TRUE ✅' : 'FALSE ❌';
    } else {
        $result['Admin found'] = 'NO - admin@anii.com not found!';
    }
} catch (Exception $e) {
    $result['DB Error'] = $e->getMessage();
}

// 3. Lockout status
$lock_stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE '%admin@anii.com%'");
$lock_stmt->execute();
$lockouts = $lock_stmt->fetchAll();
$result['Lockout/attempt rows'] = $lockouts ?: '(none — good)';

// 4. POST test
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result['POST email']    = $_POST['email'] ?? '(not sent)';
    $result['POST password'] = $_POST['password'] ?? '(not sent)';
    $result['POST csrf']     = $_POST['csrf_token'] ?? '(not sent)';
    $result['CSRF match']    = isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
                                 ? 'YES ✅' : 'NO ❌ (this is the problem if no!)';
}
?>
<!DOCTYPE html>
<html>
<head><title>Login Debug</title>
<style>
body { font-family: monospace; background:#111; color:#eee; padding:24px; }
table { border-collapse: collapse; width:100%; max-width:800px; }
td, th { padding:8px 14px; border:1px solid #444; text-align:left; }
th { background:#222; color:#ffd700; }
tr:nth-child(even) { background:#1a1a1a; }
.ok  { color:#4ade80; }
.bad { color:#f87171; }
h2   { color:#ffd700; }
input, button { padding:8px; margin:4px; }
button { background:#ffd700; color:#000; border:none; cursor:pointer; font-weight:bold; padding:8px 16px; }
</style>
</head>
<body>
<h2>🔍 ANII Login Debug Page</h2>

<table>
<tr><th>Key</th><th>Value</th></tr>
<?php foreach ($result as $k => $v): ?>
<tr>
  <td><?= htmlspecialchars($k) ?></td>
  <td><?= is_array($v) ? '<pre>' . htmlspecialchars(print_r($v, true)) . '</pre>' : htmlspecialchars((string)$v) ?></td>
</tr>
<?php endforeach; ?>
</table>

<h2 style="margin-top:32px">🧪 Test POST Login (simulates the form)</h2>
<p>Click button to simulate a POST login as admin@anii.com / Admin@1234</p>
<form method="POST">
  <?= csrf_field() ?>
  <input type="hidden" name="email" value="admin@anii.com">
  <input type="hidden" name="password" value="Admin@1234">
  <button type="submit">Simulate Login POST</button>
</form>

<p style="margin-top:32px; color:#888; font-size:12px">
  ⚠️ DELETE this file after debugging: <code><?= __FILE__ ?></code>
</p>
</body>
</html>
