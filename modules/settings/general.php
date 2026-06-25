<?php
/**
 * ANII Admin Dashboard — General Settings
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Only managers and superadmins can modify settings
require_permission('manager');

$page_title  = 'Settings';
$active_page = 'settings';

$error   = '';
$success = '';

// Handle Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token. Please try again.';
    } else {
        $keys = [
            'app_name',
            'contact_email',
            'support_phone',
            'maintenance_mode',
            'login_max_attempts',
            'login_lockout_minutes'
        ];

        $pdo->beginTransaction();
        try {
            foreach ($keys as $k) {
                // If it is maintenance mode, it is a checkbox (0 or 1)
                if ($k === 'maintenance_mode') {
                    $val = isset($_POST[$k]) ? '1' : '0';
                } else {
                    $val = sanitize($_POST[$k] ?? '');
                }

                // Update settings
                $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)");
                $stmt->execute([$k, $val, $_SESSION['admin_id']]);
            }

            // Audit
            log_audit($_SESSION['admin_id'], 'update_settings', 'settings');

            $pdo->commit();
            $success = 'Configuration updated successfully.';
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to save settings: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include ROOT_PATH . '/includes/partials/head.php'; ?>
<body>
<meta name="base-url" content="<?= BASE_URL ?>">
<meta name="csrf-token" content="<?= csrf_token() ?>">

<div class="app-wrapper">
  <?php include ROOT_PATH . '/includes/partials/sidebar.php'; ?>

  <div class="main-content">
    <?php include ROOT_PATH . '/includes/partials/navbar.php'; ?>

    <div class="page-content">

      <!-- Page Header -->
      <div class="page-header">
        <div class="page-header-left">
          <h1 class="page-title"><i class="ti ti-settings"></i> Configuration Settings</h1>
          <p class="text-muted">Modify global properties, contact information, and security parameters.</p>
        </div>
      </div>

      <!-- Alerts -->
      <?php if ($error): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:20px;">
          <i class="ti ti-alert-circle"></i> <?= h($error) ?>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success" role="alert" style="margin-bottom:20px;">
          <i class="ti ti-circle-check"></i> <?= h($success) ?>
        </div>
      <?php endif; ?>

      <div style="max-width:800px; margin:0 auto;">
        <div class="card">
          <div class="card-header">
            <span class="card-title">Global Variables</span>
          </div>
          <div class="card-body" style="padding:32px;">
            <form method="POST" action="">
              <?= csrf_field() ?>
              <input type="hidden" name="save_settings" value="1">

              <div class="form-group">
                <label class="form-label" for="app_name">Application Title *</label>
                <div class="input-group">
                  <i class="ti ti-app-window input-group-icon"></i>
                  <input type="text" id="app_name" name="app_name" class="form-control" value="<?= h(get_setting('app_name', 'ANII Gold Scheme')) ?>" required>
                </div>
              </div>

              <div class="grid-2">
                <div class="form-group">
                  <label class="form-label" for="contact_email">Support Email Address *</label>
                  <div class="input-group">
                    <i class="ti ti-mail input-group-icon"></i>
                    <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?= h(get_setting('contact_email', 'admin@anii.com')) ?>" required>
                  </div>
                </div>

                <div class="form-group">
                  <label class="form-label" for="support_phone">Customer Care Phone</label>
                  <div class="input-group">
                    <i class="ti ti-phone input-group-icon"></i>
                    <input type="text" id="support_phone" name="support_phone" class="form-control" value="<?= h(get_setting('support_phone', '+91 98765 43210')) ?>">
                  </div>
                </div>
              </div>

              <hr style="border:none; border-bottom:1px solid var(--color-border); margin:24px 0;">
              <h3 style="font-size:14px; color:var(--color-gold); margin-bottom:16px;"><i class="ti ti-shield-lock"></i> Security &amp; Lockout Rules</h3>

              <div class="grid-2">
                <div class="form-group">
                  <label class="form-label" for="login_max_attempts">Max Login Failures *</label>
                  <input type="number" id="login_max_attempts" name="login_max_attempts" class="form-control" value="<?= h(get_setting('login_max_attempts', '5')) ?>" min="3" max="10" required>
                  <p class="text-muted" style="font-size:11px; margin-top:4px;">Attempts before lockout occurs.</p>
                </div>

                <div class="form-group">
                  <label class="form-label" for="login_lockout_minutes">Lockout Duration (Minutes) *</label>
                  <input type="number" id="login_lockout_minutes" name="login_lockout_minutes" class="form-control" value="<?= h(get_setting('login_lockout_minutes', '15')) ?>" min="5" max="120" required>
                </div>
              </div>

              <div class="form-group" style="margin-top:20px;">
                <label class="toggle-switch">
                  <input type="checkbox" name="maintenance_mode" class="toggle-input" <?= get_setting('maintenance_mode', '0') === '1' ? 'checked' : '' ?>>
                  <span class="toggle-slider"></span>
                  <span class="toggle-label" style="font-weight:600; color:var(--color-text-primary);">Enable Maintenance Mode</span>
                </label>
                <p class="text-muted" style="font-size:11.5px; margin-left:58px; margin-top:4px;">When active, mobile app users will be blocked from accessing scheme transactions.</p>
              </div>

              <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:32px; border-top:1px solid var(--color-border); padding-top:24px;">
                <button type="submit" class="btn btn-gold">
                  <i class="ti ti-device-floppy"></i> Save Configuration
                </button>
              </div>

            </form>
          </div>
        </div>
      </div>

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
</body>
</html>
