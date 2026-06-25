<?php
/**
 * ANII Admin Dashboard — Admin Profile Management
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$page_title  = 'My Profile';
$active_page = 'profile';

// Fetch latest admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

$avatar_src = $admin['avatar_url']
    ? BASE_URL . '/uploads/serve.php?file=' . urlencode($admin['avatar_url'])
    : BASE_URL . '/assets/img/avatar-default.svg';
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
          <h1 class="page-title"><i class="ti ti-user"></i> My Profile</h1>
          <p class="text-muted">Manage your personal admin account credentials, avatar, and security.</p>
        </div>
      </div>

      <div class="profile-layout" style="display:grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start; max-width:1100px; margin:0 auto;">

        <!-- Left Panel: Avatar display -->
        <div class="card" style="text-align:center; padding: 32px 24px;">
          <div style="position:relative; display:inline-block; margin-bottom:16px;">
            <img id="profileCardAvatar"
                 src="<?= h($avatar_src) ?>"
                 alt="Admin Avatar"
                 style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid var(--color-gold);"
                 onerror="this.src='<?= BASE_URL ?>/assets/img/avatar-default.svg'">
          </div>
          <h2 style="font-family:var(--font-display); font-size:20px; font-weight:600; color:var(--color-text-primary); margin-bottom:4px;" id="profileCardName">
            <?= h($admin['name']) ?>
          </h2>
          <p class="text-mono text-muted" style="font-size:11.5px; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:14px;">
            <?= h($admin['role']) ?>
          </p>
          <div style="font-size:13px; color:var(--color-text-secondary);">
            <i class="ti ti-mail"></i> <span class="text-mono"><?= h($admin['email']) ?></span>
          </div>
          <hr style="border:none; border-bottom:1px solid var(--color-border); margin:20px 0;">
          <div style="font-size:11.5px; color:var(--color-text-secondary);">
            Last Login:<br>
            <span class="text-mono"><?= $admin['last_login'] ? format_datetime($admin['last_login']) : 'First session' ?></span>
          </div>
        </div>

        <!-- Right Panel: Tabs for Edit Details and Change Password -->
        <div class="card" style="min-height:480px;">
          <div class="tab-header" style="display:flex; border-bottom:1px solid var(--color-border); padding:0 20px;">
            <button class="tab-btn active" id="tab-btn-details" onclick="switchTab('tab-btn-details', 'pane-details')">Edit Profile</button>
            <button class="tab-btn" id="tab-btn-password" onclick="switchTab('tab-btn-password', 'pane-password')">Change Password</button>
          </div>

          <div class="card-body" style="padding:32px;">

            <!-- Pane 1: Edit Details -->
            <div class="tab-pane active" id="pane-details">
              <form id="profileDetailsForm" onsubmit="updateProfile(event)" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                  <label class="form-label" for="profile_name">Full Name *</label>
                  <div class="input-group">
                    <i class="ti ti-user input-group-icon"></i>
                    <input type="text" id="profile_name" name="name" class="form-control" value="<?= h($admin['name']) ?>" required>
                  </div>
                </div>

                <div class="form-group">
                  <label class="form-label">Email Address (Read-only)</label>
                  <div class="input-group" style="opacity:0.65;">
                    <i class="ti ti-mail input-group-icon"></i>
                    <input type="email" class="form-control" value="<?= h($admin['email']) ?>" readonly>
                  </div>
                  <p class="text-muted" style="font-size:11px; margin-top:4px;">Email modifications require superadmin privileges.</p>
                </div>

                <div class="form-group">
                  <label class="form-label">Update Profile Avatar</label>
                  <div class="upload-area" id="avatarUploadArea">
                    <input type="file" name="avatar" accept="image/*" onchange="previewUpload(this, 'avatarPreview')">
                    <i class="ti ti-camera upload-icon"></i>
                    <p class="text-muted" style="font-size:12px;">Drag photo here or click to select image file</p>
                    <img id="avatarPreview" style="display:none; margin:8px auto 0; width:50px; height:50px; object-fit:cover; border-radius:50%; border:2px solid var(--color-gold);">
                  </div>
                </div>

                <div style="display:flex; justify-content:flex-end; margin-top:28px;">
                  <button type="submit" class="btn btn-gold" id="saveDetailsBtn">
                    <span class="btn-spinner"></span>
                    <span class="btn-text"><i class="ti ti-check"></i> Save Changes</span>
                  </button>
                </div>
              </form>
            </div>

            <!-- Pane 2: Change Password -->
            <div class="tab-pane" id="pane-password">
              <form id="profilePasswordForm" onsubmit="changePassword(event)">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <!-- Current Password -->
                <div class="form-group">
                  <label class="form-label" for="current_password">Current Password *</label>
                  <div class="input-group" style="position:relative;">
                    <i class="ti ti-lock-open input-group-icon"></i>
                    <input type="password" id="current_password" name="current_password" class="form-control" required style="padding-right: 44px;">
                    <button type="button" class="input-eye-toggle" onclick="togglePassword('current_password', this)" title="Show Password">
                      <i class="ti ti-eye"></i>
                    </button>
                  </div>
                </div>

                <!-- New Password -->
                <div class="form-group">
                  <label class="form-label" for="new_password">New Password *</label>
                  <div class="input-group" style="position:relative;">
                    <i class="ti ti-lock input-group-icon"></i>
                    <input type="password" id="new_password" name="new_password" class="form-control" required oninput="checkPasswordStrength(this.value, 'strengthMeter')" style="padding-right: 44px;">
                    <button type="button" class="input-eye-toggle" onclick="togglePassword('new_password', this)" title="Show Password">
                      <i class="ti ti-eye"></i>
                    </button>
                  </div>
                  <div class="password-strength" id="strengthMeter"></div>
                  <p class="text-muted" style="font-size:11px; margin-top:6px;">Minimum 8 characters, at least 1 uppercase and 1 number.</p>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                  <label class="form-label" for="confirm_password">Confirm New Password *</label>
                  <div class="input-group" style="position:relative;">
                    <i class="ti ti-lock input-group-icon"></i>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required style="padding-right: 44px;">
                    <button type="button" class="input-eye-toggle" onclick="togglePassword('confirm_password', this)" title="Show Password">
                      <i class="ti ti-eye"></i>
                    </button>
                  </div>
                </div>

                <div style="display:flex; justify-content:flex-end; margin-top:28px;">
                  <button type="submit" class="btn btn-gold" id="savePasswordBtn">
                    <span class="btn-spinner"></span>
                    <span class="btn-text"><i class="ti ti-key"></i> Update Password</span>
                  </button>
                </div>
              </form>
            </div>

          </div><!-- /.card-body -->
        </div><!-- /.card -->

      </div><!-- /.profile-layout -->

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script>
  async function updateProfile(e) {
    e.preventDefault();
    const btn  = document.getElementById('saveDetailsBtn');
    const form = document.getElementById('profileDetailsForm');
    
    btn.classList.add('loading');
    btn.disabled = true;

    try {
      const formData = new FormData(form);
      const resp = await fetch('<?= BASE_URL ?>/api/auth.php', {
        method: 'POST',
        body: formData
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      
      if (json.success) {
        // Update header and card info dynamically
        document.getElementById('profileCardName').textContent = json.data.name;
        document.querySelector('.topnav-admin-name').textContent = json.data.name;
        if (json.data.avatar) {
          document.getElementById('profileCardAvatar').src = json.data.avatar;
          document.querySelector('.topnav-avatar').src = json.data.avatar;
        }
        document.getElementById('avatarPreview').style.display = 'none';
        form.reset();
        setTimeout(() => location.reload(), 1000);
      }
    } catch (err) {
      showToast('Network error updating profile.', 'error');
    } finally {
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  }

  async function changePassword(e) {
    e.preventDefault();
    const btn  = document.getElementById('savePasswordBtn');
    const form = document.getElementById('profilePasswordForm');
    
    const newPass = document.getElementById('new_password').value;
    const confPass = document.getElementById('confirm_password').value;

    if (newPass !== confPass) {
      showToast('New passwords do not match.', 'error');
      return;
    }

    btn.classList.add('loading');
    btn.disabled = true;

    try {
      const formData = new FormData(form);
      const resp = await fetch('<?= BASE_URL ?>/api/auth.php', {
        method: 'POST',
        body: formData
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        form.reset();
        document.getElementById('strengthMeter').className = 'password-strength';
      }
    } catch (err) {
      showToast('Network error changing password.', 'error');
    } finally {
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  }
</script>
</body>
</html>
