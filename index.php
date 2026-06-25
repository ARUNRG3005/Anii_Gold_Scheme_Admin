<?php
/**
 * ANII Admin Dashboard — Login Page
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Start session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) session_start();

// Already logged in
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error   = '';
$success = '';

// Handle messages from redirect
if (isset($_GET['reason'])) {
    if ($_GET['reason'] === 'timeout')  $error = 'Session expired. Please log in again.';
    if ($_GET['reason'] === 'logout')   $success = 'You have been logged out successfully.';
}
if (isset($_GET['reset']) && $_GET['reset'] === 'success') {
    $success = 'Password reset successfully. Please log in.';
}

// ── Process Login ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Check lockout in DB
        $lock_stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $lock_stmt->execute(["lockout_{$email}"]);
        $lockout = $lock_stmt->fetchColumn();

        if ($lockout && strtotime($lockout) > time()) {
            $wait = ceil((strtotime($lockout) - time()) / 60);
            $error = "Too many failed attempts. Try again in {$wait} minute(s).";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Success — clear attempts, start session
                $pdo->prepare("DELETE FROM settings WHERE setting_key IN (?, ?)")
                    ->execute(["attempts_{$email}", "lockout_{$email}"]);

                session_regenerate_id(true);
                $_SESSION['admin_id']     = $admin['id'];
                $_SESSION['admin_name']   = $admin['name'];
                $_SESSION['admin_role']   = $admin['role'];
                $_SESSION['admin_email']  = $admin['email'];
                $_SESSION['admin_avatar'] = $admin['avatar_url'];
                $_SESSION['last_activity']= time();
                $_SESSION['csrf_token']   = bin2hex(random_bytes(32));

                // Update last_login
                $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")
                    ->execute([$admin['id']]);

                log_audit($admin['id'], 'login', 'admins', $admin['id']);

                // Remember me
                if (!empty($_POST['remember_me'])) {
                    $lifetime = 30 * 24 * 3600;
                    session_set_cookie_params($lifetime);
                }

                $redirect = filter_var($_GET['redirect'] ?? '', FILTER_SANITIZE_URL);
                $redirect = (strpos($redirect, BASE_URL) === 0) ? $redirect : BASE_URL . '/dashboard.php';
                header('Location: ' . $redirect);
                exit;

            } else {
                // Failed — increment attempts
                $att_stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
                $att_stmt->execute(["attempts_{$email}"]);
                $attempts = (int)($att_stmt->fetchColumn() ?? 0) + 1;

                if ($attempts >= LOGIN_MAX_ATTEMPTS) {
                    $lockout_until = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_MINUTES * 60);
                    $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)")
                        ->execute(["lockout_{$email}", $lockout_until]);
                    $pdo->prepare("DELETE FROM settings WHERE setting_key = ?")
                        ->execute(["attempts_{$email}"]);
                    $error = 'Account locked for ' . LOGIN_LOCKOUT_MINUTES . ' minutes due to too many failed attempts.';
                } else {
                    $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)")
                        ->execute(["attempts_{$email}", (string)$attempts]);
                    $remaining = LOGIN_MAX_ATTEMPTS - $attempts;
                    $error = "Invalid email or password. {$remaining} attempt(s) remaining.";
                }
            }
        }
    }
}

$page_title = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Login — ANII Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <style>
    /* Login Page Specific */
    body {
      min-height: 100vh;
      margin: 0;
      background-color: #040510;
      overflow: hidden;
    }

    .login-split-container {
      display: flex;
      width: 100vw;
      height: 100vh;
      overflow: hidden;
    }

    /* Form Side */
    .login-form-side {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px;
      background-color: #040510;
      background-image: 
        radial-gradient(circle at 15% 20%, rgba(216, 67, 21, 0.1) 0%, transparent 45%), /* Saffron glow */
        radial-gradient(circle at 80% 80%, rgba(212, 175, 55, 0.08) 0%, transparent 50%), /* Gold glow */
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cpath d='M40 0 L80 40 L40 80 L0 40 Z' fill='none' stroke='rgba(212,175,55,0.02)' stroke-width='1'/%3E%3Ccircle cx='40' cy='40' r='10' fill='none' stroke='rgba(212,175,55,0.025)' stroke-width='1'/%3E%3Cpath d='M40 15 C46 28, 46 28, 40 40 C34 28, 34 28, 40 15 Z' fill='rgba(212,175,55,0.012)'/%3E%3Cpath d='M40 40 C46 52, 46 52, 40 65 C34 52, 34 52, 40 40 Z' fill='rgba(212,175,55,0.012)'/%3E%3Cpath d='M15 40 C28 46, 28 46, 40 40 C28 34, 28 34, 15 40 Z' fill='rgba(212,175,55,0.012)'/%3E%3Cpath d='M40 40 C52 46, 52 46, 65 40 C52 34, 52 34, 40 40 Z' fill='rgba(212,175,55,0.012)'/%3E%3C/svg%3E");
      position: relative;
      overflow: hidden;
    }

    .login-form-content {
      width: 100%;
      max-width: 400px;
      animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1);
      z-index: 10;
      position: relative;
    }

    /* Fire embers / Diya sparks */
    .login-particles {
      position: absolute;
      inset: 0;
      pointer-events: none;
      overflow: hidden;
      z-index: 2;
    }

    .login-particles span {
      position: absolute;
      width: var(--size, 3px); height: var(--size, 3px);
      background: radial-gradient(circle, #FFD700 0%, #FF5722 80%);
      border-radius: 50%;
      opacity: 0;
      box-shadow: 0 0 8px #FF5722, 0 0 3px #FFD700;
      animation: particle-rise var(--dur, 8s) ease-in-out infinite;
      animation-delay: var(--delay, 0s);
    }

    @keyframes particle-rise {
      0%   { transform: translateY(105vh) translateX(0) scale(0); opacity: 0; }
      10%  { opacity: 0.8; }
      50%  { transform: translateY(50vh) translateX(var(--sway, 20px)) scale(1.2); opacity: 0.6; }
      90%  { opacity: 0.3; }
      100% { transform: translateY(-10vh) translateX(calc(var(--sway) * -1)) scale(0.6); opacity: 0; }
    }

    /* Image Side */
    .login-image-side {
      flex: 1.2;
      position: relative;
      background-image: url('<?= BASE_URL ?>/assets/img/brandasset.png');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }

    /* Premium golden gradient shadow on the left edge of the image to blend it in */
    .login-image-side::before {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(to right, rgba(4, 5, 16, 0.95) 0%, rgba(4, 5, 16, 0.25) 25%, transparent 65%);
      pointer-events: none;
    }

    /* Golden border line at the split */
    .login-image-side::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      bottom: 0;
      width: 1px;
      background: linear-gradient(to bottom, transparent, rgba(212, 175, 55, 0.6), transparent);
      box-shadow: 0 0 15px rgba(212, 175, 55, 0.3);
    }

    /* Logo */
    .login-logo {
      text-align: center;
      margin-bottom: 28px;
    }

    .login-logo-img {
      width: 60px; height: 60px;
      margin: 0 auto 12px;
      object-fit: contain;
      filter: drop-shadow(0 0 16px rgba(255,215,0,0.4));
      animation: pulse 3s ease-in-out infinite;
    }

    .login-appname {
      font-family: var(--font-display);
      font-size: 32px;
      font-weight: 700;
      color: var(--color-gold);
      letter-spacing: 0.12em;
      display: block;
      text-shadow: 0 0 30px rgba(255,215,0,0.3);
    }

    .login-tagline {
      font-size: 12px;
      color: rgba(255,215,0,0.5);
      letter-spacing: 0.2em;
      text-transform: uppercase;
      margin-top: 4px;
      display: block;
    }

    /* Heading */
    .login-heading {
      font-family: var(--font-body);
      font-size: 22px;
      font-weight: 700;
      color: var(--color-text-primary);
      margin-bottom: 4px;
    }

    .login-subheading {
      font-size: 13.5px;
      color: var(--color-text-secondary);
      margin-bottom: 24px;
    }

    /* Alert */
    .login-alert {
      padding: 12px 14px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .login-alert.error   { background: rgba(255,23,68,0.12);  border: 1px solid rgba(255,23,68,0.25);  color: #ff6b6b; }
    .login-alert.success { background: rgba(0,230,118,0.1);   border: 1px solid rgba(0,230,118,0.25);  color: var(--color-success); }

    /* Extras row */
    .login-extras {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin: 18px 0 24px;
    }

    .login-forgot {
      font-size: 13px;
      color: var(--color-gold-dark);
      font-weight: 500;
    }

    .login-forgot:hover { color: var(--color-gold); text-decoration: underline; }

    /* Submit */
    .login-btn {
      width: 100%;
      padding: 13px;
      font-size: 15px;
      font-weight: 700;
      letter-spacing: 0.06em;
    }

    /* Footer */
    .login-footer {
      text-align: center;
      margin-top: 28px;
      font-size: 12px;
      color: rgba(255,255,255,0.3);
    }

    /* Responsive */
    @media (max-width: 992px) {
      .login-image-side {
        display: none;
      }
      .login-form-side {
        padding: 24px;
      }
    }
  </style>
</head>
<body>

<div class="login-split-container">
  <!-- Left Side: Form Section -->
  <div class="login-form-side">
    <!-- Decorative embers / diya sparks -->
    <div class="login-particles" aria-hidden="true">
      <?php for ($i = 0; $i < 25; $i++): ?>
        <span style="
          left: <?= rand(0,100) ?>%;
          bottom: -10px;
          --size: <?= rand(2, 5) ?>px;
          --dur: <?= rand(7, 15) ?>s;
          --delay: <?= rand(0, 12) ?>s;
          --sway: <?= rand(-40, 40) ?>px;
        "></span>
      <?php endfor; ?>
    </div>

    <main class="login-form-content" role="main">
      <!-- Logo -->
      <div class="login-logo">
        <img src="<?= BASE_URL ?>/assets/img/brandasset.png"
             alt="ANII Logo"
             class="login-logo-img">
        <span class="login-appname">ANII</span>
        <span class="login-tagline">Gold Scheme Admin</span>
      </div>

      <h2 class="login-heading">Welcome back</h2>
      <p class="login-subheading">Sign in to your admin account</p>

      <!-- Alerts -->
      <?php if ($error): ?>
        <div class="login-alert error" role="alert">
          <i class="ti ti-alert-circle"></i>
          <?= h($error) ?>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="login-alert success" role="alert">
          <i class="ti ti-circle-check"></i>
          <?= h($success) ?>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="" id="loginForm" novalidate>
        <?= csrf_field() ?>

        <!-- Email -->
        <div class="form-group">
          <label class="form-label" for="email">Email Address</label>
          <div class="input-group">
            <i class="ti ti-mail input-group-icon"></i>
            <input type="email"
                   id="email"
                   name="email"
                   class="form-control"
                   placeholder="admin@anii.com"
                   value="<?= h($_POST['email'] ?? '') ?>"
                   required
                   autocomplete="email"
                   aria-label="Email address">
          </div>
        </div>

        <!-- Password -->
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="input-group" style="position:relative;">
            <i class="ti ti-lock input-group-icon"></i>
            <input type="password"
                   id="password"
                   name="password"
                   class="form-control"
                   placeholder="••••••••"
                   required
                   autocomplete="current-password"
                   aria-label="Password"
                   style="padding-right: 44px;">
            <button type="button"
                    class="input-eye-toggle"
                    onclick="togglePassword('password', this)"
                    aria-label="Toggle password visibility">
              <i class="ti ti-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <!-- Extras: Remember Me + Forgot Password -->
        <div class="login-extras">
          <label class="toggle-switch">
            <input type="checkbox" name="remember_me" class="toggle-input" id="rememberMe">
            <span class="toggle-slider toggle-switch sm"></span>
            <span class="toggle-label" style="font-size:13px;">Remember me</span>
          </label>
          <a href="<?= BASE_URL ?>/forgot_password.php" class="login-forgot">
            Forgot password?
          </a>
        </div>

        <!-- Submit -->
        <button type="submit" name="login" class="btn btn-gold login-btn" id="loginBtn">
          <span class="btn-spinner" aria-hidden="true"></span>
          <span class="btn-text">
            <i class="ti ti-login"></i> Sign In
          </span>
        </button>
      </form>

      <p class="login-footer">
        ANII Gold Scheme Management System &copy; <?= date('Y') ?>
      </p>
    </main>
  </div>

  <!-- Right Side: Image Section -->
  <div class="login-image-side" aria-hidden="true"></div>
</div>

<script>
  // Toggle password visibility
  function togglePassword(fieldId, btn) {
    const field = document.getElementById(fieldId);
    const icon  = btn.querySelector('i');
    if (field.type === 'password') {
      field.type = 'text';
      icon.className = 'ti ti-eye-off';
    } else {
      field.type = 'password';
      icon.className = 'ti ti-eye';
    }
  }

  // Show loading state on submit
  document.getElementById('loginForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('loginBtn');
    const email = document.getElementById('email').value.trim();
    const pass  = document.getElementById('password').value;

    if (!email || !pass) {
      e.preventDefault();
      return;
    }

    btn.classList.add('loading');
    btn.disabled = true;
  });
</script>
</body>
</html>
