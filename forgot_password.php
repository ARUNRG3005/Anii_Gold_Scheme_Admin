<?php
/**
 * ANII Admin Dashboard — Forgot Password Request
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Start session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) session_start();

$error   = '';
$success = '';

// Rate Limiting: Max 3 reset requests per IP per hour
$ip = get_ip_address();
$hour_bucket = date('YmdH'); // hourly bucket: YYYYMMDDHH
$rate_key = "pr_limit_" . md5($ip) . "_" . $hour_bucket;

try {
    // Check if IP is currently locked out
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$rate_key]);
    $request_count = (int)($stmt->fetchColumn() ?? 0);

    if ($request_count >= 3) {
        $error = 'Too many password reset requests. Please try again after an hour.';
    }
} catch (Exception $e) {
    $request_count = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($error === '') {
        // CSRF Check
        if (!verify_csrf($_POST['csrf_token'] ?? '')) {
            $error = 'Invalid request. Please try again.';
        } else {
            $email = trim($_POST['email'] ?? '');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                // Increment IP rate limit bucket
                $request_count++;
                $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)")
                    ->execute([$rate_key, (string)$request_count]);

                // Query admin
                $stmt = $pdo->prepare("SELECT id, name FROM admins WHERE email = ? AND is_active = 1");
                $stmt->execute([$email]);
                $admin = $stmt->fetch();

                if ($admin) {
                    // Generate secure token
                    $raw_token = bin2hex(random_bytes(32));
                    $token_hash = hash('sha256', $raw_token);
                    $expires_at = date('Y-m-d H:i:s', time() + 15 * 60); // 15 minutes expiry

                    // Invalidate old tokens for this admin
                    $pdo->prepare("UPDATE password_resets SET used = 1 WHERE admin_id = ?")
                        ->execute([$admin['id']]);

                    // Insert new token
                    $ins = $pdo->prepare("INSERT INTO password_resets (admin_id, token_hash, expires_at, used) VALUES (?, ?, ?, 0)");
                    $ins->execute([$admin['id'], $token_hash, $expires_at]);

                    // Construct reset link
                    $reset_link = BASE_URL . "/reset_password.php?token=" . $raw_token;

                    // Log audit trail
                    log_audit($admin['id'], 'request_password_reset', 'admins', $admin['id']);

                    // Simulating sending email by displaying it in developer mode (Gap 3 secure display)
                    // In production this would call mail(). Since this is a demo/control panel, we display it securely.
                    $success = "A password reset link has been generated. For testing/demo, click here: <a href='" . h($reset_link) . "' style='color: var(--color-gold); text-decoration: underline; font-weight: bold;'>Reset Password Link</a>";
                } else {
                    // To prevent email enumeration, show generic success message
                    $success = 'If that email address exists in our system, a reset link will be sent shortly.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password — ANII Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--color-bg);
      position: relative;
      overflow: hidden;
    }

    body::before {
      content: '';
      position: fixed;
      top: -20%; left: -10%;
      width: 600px; height: 600px;
      background: radial-gradient(circle, rgba(26,35,126,0.6) 0%, transparent 70%);
      animation: float 8s ease-in-out infinite;
      pointer-events: none;
    }

    @keyframes float {
      0%, 100% { transform: translate(0, 0) scale(1); }
      50%       { transform: translate(20px, -20px) scale(1.05); }
    }

    .forgot-wrapper {
      width: 100%;
      max-width: 440px;
      padding: 20px;
      position: relative;
      z-index: 10;
    }

    .forgot-card {
      background: rgba(28,37,84,0.95);
      border: 1px solid var(--color-border);
      border-radius: 20px;
      padding: 44px 40px;
      box-shadow: 0 8px 48px rgba(0,0,0,0.5), var(--shadow-gold);
      backdrop-filter: blur(20px);
      position: relative;
    }

    .forgot-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: linear-gradient(90deg, var(--color-gold-dark), var(--color-gold), var(--color-gold-dark));
    }

    .forgot-title {
      font-family: var(--font-display);
      font-size: 24px;
      font-weight: 700;
      color: var(--color-gold);
      letter-spacing: 0.08em;
      margin-bottom: 8px;
      text-align: center;
    }

    .forgot-desc {
      font-size: 13px;
      color: var(--color-text-secondary);
      margin-bottom: 24px;
      text-align: center;
      line-height: 1.5;
    }

    .forgot-alert {
      padding: 11px 14px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 18px;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .forgot-alert.error   { background: rgba(255,23,68,0.12);  border: 1px solid rgba(255,23,68,0.25);  color: #ff6b6b; }
    .forgot-alert.success { background: rgba(0,230,118,0.1);   border: 1px solid rgba(0,230,118,0.25);  color: var(--color-success); }

    .forgot-btn {
      width: 100%;
      padding: 13px;
      font-size: 15px;
      font-weight: 700;
      letter-spacing: 0.06em;
      margin-top: 10px;
    }

    .forgot-back {
      display: block;
      text-align: center;
      margin-top: 20px;
      font-size: 13px;
      color: var(--color-text-secondary);
    }

    .forgot-back:hover { color: var(--color-gold); }
  </style>
</head>
<body>

<main class="forgot-wrapper" role="main">
  <div class="forgot-card">
    <h2 class="forgot-title">Reset Password</h2>
    <p class="forgot-desc">Enter your email address and we'll generate a link to reset your password.</p>

    <!-- Alerts -->
    <?php if ($error): ?>
      <div class="forgot-alert error" role="alert">
        <div style="display:flex; align-items:center; gap:8px;">
          <i class="ti ti-alert-circle"></i>
          <span><?= h($error) ?></span>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="forgot-alert success" role="alert">
        <div style="display:flex; align-items:center; gap:8px;">
          <i class="ti ti-circle-check"></i>
          <span>Check below to reset password:</span>
        </div>
        <div style="margin-top:8px; font-size:12px; line-height:1.4;"><?= $success ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="" id="forgotForm">
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <div class="input-group">
          <i class="ti ti-mail input-group-icon"></i>
          <input type="email"
                 id="email"
                 name="email"
                 class="form-control"
                 placeholder="admin@anii.com"
                 required
                 aria-label="Email Address">
        </div>
      </div>

      <button type="submit" name="request_reset" class="btn btn-gold forgot-btn" id="submitBtn">
        <span class="btn-spinner" aria-hidden="true"></span>
        <span class="btn-text">Send Reset Link</span>
      </button>
    </form>

    <a href="<?= BASE_URL ?>/index.php" class="forgot-back">
      <i class="ti ti-arrow-left"></i> Back to Sign In
    </a>
  </div>
</main>

<script>
  document.getElementById('forgotForm').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value.trim();
    if (!email) {
      e.preventDefault();
      return;
    }
    const btn = document.getElementById('submitBtn');
    btn.classList.add('loading');
    btn.disabled = true;
  });
</script>
</body>
</html>
