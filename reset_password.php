<?php
/**
 * ANII Admin Dashboard — Reset Password Page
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
$token   = $_GET['token'] ?? $_POST['token'] ?? '';

if (empty($token)) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Hash token to compare with DB
$token_hash = hash('sha256', $token);

try {
    // Look up token
    $stmt = $pdo->prepare("
        SELECT pr.*, a.email, a.id AS admin_id
        FROM password_resets pr
        JOIN admins a ON pr.admin_id = a.id
        WHERE pr.token_hash = ? AND pr.used = 0 AND pr.expires_at > NOW()
    ");
    $stmt->execute([$token_hash]);
    $reset_req = $stmt->fetch();

    if (!$reset_req) {
        $error = 'Invalid or expired password reset link. Please request a new one.';
    }
} catch (Exception $e) {
    $error = 'Database error. Please try again later.';
}

// ── Process Reset ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {

    // CSRF Check
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        // Validation
        if ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = 'Password must contain at least one number.';
        } else {
            // Success! Update password
            $new_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);

            $pdo->beginTransaction();
            try {
                // Update password
                $upd = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
                $upd->execute([$new_hash, $reset_req['admin_id']]);

                // Mark token as used
                $used = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
                $used->execute([$reset_req['id']]);

                // Log audit trail
                log_audit($reset_req['admin_id'], 'reset_password', 'admins', $reset_req['admin_id']);

                $pdo->commit();

                // Redirect to login with success message
                header('Location: ' . BASE_URL . '/index.php?reset=success');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to reset password. Please try again.';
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
  <title>Reset Password — ANII Admin</title>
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

    .reset-wrapper {
      width: 100%;
      max-width: 440px;
      padding: 20px;
      position: relative;
      z-index: 10;
    }

    .reset-card {
      background: rgba(28,37,84,0.95);
      border: 1px solid var(--color-border);
      border-radius: 20px;
      padding: 44px 40px;
      box-shadow: 0 8px 48px rgba(0,0,0,0.5), var(--shadow-gold);
      backdrop-filter: blur(20px);
      position: relative;
    }

    .reset-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: linear-gradient(90deg, var(--color-gold-dark), var(--color-gold), var(--color-gold-dark));
    }

    .reset-title {
      font-family: var(--font-display);
      font-size: 24px;
      font-weight: 700;
      color: var(--color-gold);
      letter-spacing: 0.08em;
      margin-bottom: 8px;
      text-align: center;
    }

    .reset-desc {
      font-size: 13px;
      color: var(--color-text-secondary);
      margin-bottom: 24px;
      text-align: center;
      line-height: 1.5;
    }

    .reset-alert {
      padding: 11px 14px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 18px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .reset-alert.error { background: rgba(255,23,68,0.12);  border: 1px solid rgba(255,23,68,0.25);  color: #ff6b6b; }

    .reset-btn {
      width: 100%;
      padding: 13px;
      font-size: 15px;
      font-weight: 700;
      letter-spacing: 0.06em;
      margin-top: 10px;
    }

    /* Password Complexity Meter */
    .password-strength {
      height: 4px;
      background: var(--color-border);
      margin-top: 6px;
      border-radius: 2px;
      position: relative;
      overflow: hidden;
    }

    .password-strength::before {
      content: '';
      position: absolute;
      left: 0; top: 0; bottom: 0;
      width: 0%;
      transition: var(--transition);
    }

    .password-strength.strength-weak::before   { width: 25%; background: var(--color-danger); }
    .password-strength.strength-fair::before   { width: 50%; background: var(--color-warning); }
    .password-strength.strength-good::before   { width: 75%; background: var(--color-info); }
    .password-strength.strength-strong::before { width: 100%; background: var(--color-success); }
  </style>
</head>
<body>

<main class="reset-wrapper" role="main">
  <div class="reset-card">
    <h2 class="reset-title">New Password</h2>
    <p class="reset-desc">Set a secure password for your account.</p>

    <!-- Alerts -->
    <?php if ($error): ?>
      <div class="reset-alert error" role="alert">
        <i class="ti ti-alert-circle"></i>
        <span><?= h($error) ?></span>
      </div>
    <?php endif; ?>

    <?php if (empty($error)): ?>
      <form method="POST" action="" id="resetForm">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= h($token) ?>">

        <!-- Password -->
        <div class="form-group">
          <label class="form-label" for="password">New Password</label>
          <div class="input-group" style="position:relative;">
            <i class="ti ti-lock input-group-icon"></i>
            <input type="password"
                   id="password"
                   name="password"
                   class="form-control"
                   placeholder="••••••••"
                   required
                   oninput="checkPasswordStrength(this.value, 'strengthMeter')"
                   style="padding-right: 44px;">
            <button type="button"
                    class="input-eye-toggle"
                    onclick="togglePassword('password', this)"
                    title="Show password">
              <i class="ti ti-eye"></i>
            </button>
          </div>
          <div class="password-strength" id="strengthMeter"></div>
          <p class="text-muted" style="font-size:11px; margin-top:6px;">Min 8 chars, 1 uppercase letter, 1 number.</p>
        </div>

        <!-- Confirm Password -->
        <div class="form-group">
          <label class="form-label" for="confirm_password">Confirm New Password</label>
          <div class="input-group" style="position:relative;">
            <i class="ti ti-lock input-group-icon"></i>
            <input type="password"
                   id="confirm_password"
                   name="confirm_password"
                   class="form-control"
                   placeholder="••••••••"
                   required
                   style="padding-right: 44px;">
            <button type="button"
                    class="input-eye-toggle"
                    onclick="togglePassword('confirm_password', this)"
                    title="Show password">
              <i class="ti ti-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" name="reset_password" class="btn btn-gold reset-btn" id="submitBtn">
          <span class="btn-spinner" aria-hidden="true"></span>
          <span class="btn-text">Reset Password</span>
        </button>
      </form>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/forgot_password.php" class="btn btn-gold reset-btn" style="text-align:center; display:block; text-decoration:none;">
        Request New Link
      </a>
    <?php endif; ?>

    <a href="<?= BASE_URL ?>/index.php" class="forgot-back" style="display:block; text-align:center; margin-top:20px; font-size:13px; color:var(--color-text-secondary); text-decoration:none;">
      <i class="ti ti-arrow-left"></i> Back to Sign In
    </a>
  </div>
</main>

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

  // Password Complexity Meter
  function checkPasswordStrength(value, meterId) {
    const meter = document.getElementById(meterId);
    if (!meter) return;
    let score = 0;
    if (value.length >= 8)                       score++;
    if (/[A-Z]/.test(value))                     score++;
    if (/[0-9]/.test(value))                     score++;
    if (/[^A-Za-z0-9]/.test(value))              score++;

    const classes = ['', 'strength-weak', 'strength-fair', 'strength-good', 'strength-strong'];
    meter.className = 'password-strength ' + (classes[score] || '');
  }

  if (document.getElementById('resetForm')) {
    document.getElementById('resetForm').addEventListener('submit', function(e) {
      const pass = document.getElementById('password').value;
      const conf = document.getElementById('confirm_password').value;

      if (!pass || pass !== conf) {
        e.preventDefault();
        alert('Passwords must match!');
        return;
      }

      const btn = document.getElementById('submitBtn');
      btn.classList.add('loading');
      btn.disabled = true;
    });
  }
</script>
</body>
</html>
