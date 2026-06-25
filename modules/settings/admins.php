<?php
/**
 * ANII Admin Dashboard — Admins Accounts Management
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Superadmins only
require_permission('superadmin');

$page_title  = 'Admin User Settings';
$active_page = 'settings';

$error   = '';
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';

        // ── 1. Create Admin Account ──────────────────────────────────────────
        if ($action === 'create') {
            $name  = sanitize($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role  = $_POST['role'] ?? 'support';
            $pass  = $_POST['password'] ?? '';

            if (strlen($name) < 2) {
                $error = 'Full Name is required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email.';
            } elseif (strlen($pass) < 8) {
                $error = 'Password must be at least 8 characters.';
            } else {
                // Check unique email
                $check = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) {
                    $error = 'Email address already registered.';
                } else {
                    $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
                    $stmt = $pdo->prepare("INSERT INTO admins (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)");
                    $stmt->execute([$name, $email, $hash, $role]);
                    $new_id = (int)$pdo->lastInsertId();

                    log_audit($_SESSION['admin_id'], 'create_admin', 'admins', $new_id, null, ['name' => $name, 'email' => $email, 'role' => $role]);
                    $success = 'Admin account created successfully.';
                }
            }
        }

        // ── 2. Update Admin Account ──────────────────────────────────────────
        if ($action === 'update') {
            $id    = (int)($_POST['id'] ?? 0);
            $name  = sanitize($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role  = $_POST['role'] ?? 'support';

            if ($id <= 0) {
                $error = 'Invalid admin ID.';
            } elseif (strlen($name) < 2) {
                $error = 'Full name is required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email.';
            } else {
                // Check unique email (excluding this admin)
                $check = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
                $check->execute([$email, $id]);
                if ($check->fetch()) {
                    $error = 'Email address already in use.';
                } else {
                    // Fetch old details
                    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
                    $stmt->execute([$id]);
                    $old = $stmt->fetch();

                    if ($old) {
                        $upd = $pdo->prepare("UPDATE admins SET name = ?, email = ?, role = ? WHERE id = ?");
                        $upd->execute([$name, $email, $role, $id]);

                        log_audit($_SESSION['admin_id'], 'update_admin', 'admins', $id, $old, ['name' => $name, 'email' => $email, 'role' => $role]);
                        $success = 'Admin account updated successfully.';

                        // If updated self role, refresh session
                        if ($id === (int)$_SESSION['admin_id']) {
                            $_SESSION['admin_name'] = $name;
                            $_SESSION['admin_role'] = $role;
                            $_SESSION['admin_email'] = $email;
                        }
                    }
                }
            }
        }

        // ── 3. Delete Admin Account ──────────────────────────────────────────
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)$_SESSION['admin_id']) {
                $error = 'You cannot delete your own account.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
                $stmt->execute([$id]);

                log_audit($_SESSION['admin_id'], 'delete_admin', 'admins', $id);
                $success = 'Admin account deleted successfully.';
            }
        }
    }
}

// Fetch all admins
$admins = $pdo->query("SELECT * FROM admins ORDER BY id ASC")->fetchAll();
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
          <div class="breadcrumbs" style="font-size:12px; margin-bottom:6px; color:var(--color-text-secondary);">
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a> &gt;
            <span>Settings</span> &gt;
            <span>Admin Users</span>
          </div>
          <h1 class="page-title"><i class="ti ti-users-group"></i> Admin User Accounts</h1>
          <p class="text-muted">Manage control panel login credentials and RBAC roles.</p>
        </div>
        <div class="page-header-right">
          <button class="btn btn-gold" onclick="openDrawer('addAdminDrawer')">
            <i class="ti ti-user-plus"></i> New Admin
          </button>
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

      <!-- Table Card -->
      <div class="card">
        <div class="table-wrapper" style="border:none; border-radius:0;">
          <table class="data-table" id="adminsTable" style="width:100%">
            <thead>
              <tr>
                <th>Admin Name</th>
                <th>Email Address</th>
                <th>Role Rank</th>
                <th>Last Login</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($admins as $ad): ?>
                <?php
                  $avatar = $ad['avatar_url']
                    ? BASE_URL . '/uploads/serve.php?file=' . urlencode($ad['avatar_url'])
                    : null;
                  $initials = strtoupper(substr($ad['name'], 0, 2));
                  $is_self = ((int)$ad['id'] === (int)$_SESSION['admin_id']);
                ?>
                <tr>
                  <td>
                    <div class="table-avatar">
                      <?php if ($avatar): ?>
                        <img src="<?= h($avatar) ?>" alt="Avatar" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div class="table-avatar-placeholder" style="display:none;"><?= h($initials) ?></div>
                      <?php else: ?>
                        <div class="table-avatar-placeholder"><?= h($initials) ?></div>
                      <?php endif; ?>
                      <div>
                        <div class="table-user-name">
                          <?= h($ad['name']) ?>
                          <?php if ($is_self): ?>
                            <span class="badge badge-info" style="font-size:9px; padding:2px 4px; vertical-align:middle; margin-left:4px;">You</span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="cell-mono"><?= h($ad['email']) ?></td>
                  <td>
                    <span class="text-mono" style="font-size:12.5px; text-transform:uppercase; font-weight:600;">
                      <?= h($ad['role']) ?>
                    </span>
                  </td>
                  <td class="cell-mono text-muted">
                    <?= $ad['last_login'] ? format_datetime($ad['last_login']) : 'Never logged in' ?>
                  </td>
                  <td>
                    <label class="toggle-switch sm">
                      <input type="checkbox" class="toggle-input"
                             <?= $ad['is_active'] ? 'checked' : '' ?>
                             <?= $is_self ? 'disabled' : '' ?>
                             data-id="<?= $ad['id'] ?>"
                             data-field="is_active"
                             data-table="admins">
                      <span class="toggle-slider"></span>
                    </label>
                  </td>
                  <td>
                    <div class="table-actions">
                      <button class="table-action-btn" title="Edit Admin Details" onclick="showEditAdmin(<?= h(json_encode($ad)) ?>)">
                        <i class="ti ti-pencil"></i>
                      </button>
                      <?php if (!$is_self): ?>
                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete admin account <?= h(addslashes($ad['name'])) ?>?')">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= $ad['id'] ?>">
                          <button type="submit" class="table-action-btn danger" title="Delete Account">
                            <i class="ti ti-trash"></i>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<!-- Add Admin Account Drawer -->
<div class="drawer-backdrop" id="addAdminDrawer">
  <div class="drawer">
    <div class="drawer-header">
      <span class="drawer-title"><i class="ti ti-user-plus"></i> Create Admin Account</span>
      <button class="modal-close" onclick="closeDrawer('addAdminDrawer')" aria-label="Close"><i class="ti ti-x"></i></button>
    </div>
    <div class="drawer-body">
      <form id="addAdminForm" method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">

        <div class="form-group">
          <label class="form-label" for="add_name">Full Name *</label>
          <input type="text" name="name" id="add_name" class="form-control" placeholder="e.g. Anand Sharma" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="add_email">Email Address *</label>
          <input type="email" name="email" id="add_email" class="form-control" placeholder="anand@anii.com" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="add_role">Admin Role (RBAC Hierarchy) *</label>
          <select name="role" id="add_role" class="form-control" required>
            <option value="support">Support Agent (Read + Collections)</option>
            <option value="manager">Manager (Full operational CRUD)</option>
            <option value="superadmin">Superadmin (Global control settings)</option>
          </select>
        </div>

        <!-- Initial Password complexity -->
        <div class="form-group">
          <label class="form-label" for="add_password">Initial Password *</label>
          <div class="input-group" style="position:relative;">
            <i class="ti ti-lock input-group-icon"></i>
            <input type="password" name="password" id="add_password" class="form-control" required oninput="checkPasswordStrength(this.value, 'addStrengthMeter')" style="padding-right:44px;">
            <button type="button" class="input-eye-toggle" onclick="togglePassword('add_password', this)" title="Show Password">
              <i class="ti ti-eye"></i>
            </button>
          </div>
          <div class="password-strength" id="addStrengthMeter"></div>
          <p class="text-muted" style="font-size:11px; margin-top:6px;">Minimum 8 characters, at least 1 uppercase and 1 number.</p>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:32px; border-top:1px solid var(--color-border); padding-top:20px;">
          <button type="button" class="btn btn-outline" onclick="closeDrawer('addAdminDrawer')">Cancel</button>
          <button type="submit" class="btn btn-gold" id="saveAdminBtn">
            <i class="ti ti-check"></i> Create Account
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Admin Drawer -->
<div class="drawer-backdrop" id="editAdminDrawer">
  <div class="drawer">
    <div class="drawer-header">
      <span class="drawer-title"><i class="ti ti-pencil"></i> Edit Admin Account</span>
      <button class="modal-close" onclick="closeDrawer('editAdminDrawer')" aria-label="Close"><i class="ti ti-x"></i></button>
    </div>
    <div class="drawer-body">
      <form id="editAdminForm" method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="edit_id">

        <div class="form-group">
          <label class="form-label" for="edit_name">Full Name *</label>
          <input type="text" name="name" id="edit_name" class="form-control" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="edit_email">Email Address *</label>
          <input type="email" name="email" id="edit_email" class="form-control" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="edit_role">Admin Role *</label>
          <select name="role" id="edit_role" class="form-control" required>
            <option value="support">Support Agent (Read + Collections)</option>
            <option value="manager">Manager (Full operational CRUD)</option>
            <option value="superadmin">Superadmin (Global control settings)</option>
          </select>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:32px; border-top:1px solid var(--color-border); padding-top:20px;">
          <button type="button" class="btn btn-outline" onclick="closeDrawer('editAdminDrawer')">Cancel</button>
          <button type="submit" class="btn btn-gold">
            <i class="ti ti-check"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/datatables.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    initDataTable('#adminsTable', {
      columnDefs: [
        { orderable: false, targets: [4, 5] }
      ]
    });
  });

  function showEditAdmin(admin) {
    document.getElementById('edit_id').value = admin.id;
    document.getElementById('edit_name').value = admin.name;
    document.getElementById('edit_email').value = admin.email;
    document.getElementById('edit_role').value = admin.role;
    openDrawer('editAdminDrawer');
  }

  // Show loading indicator on submit
  document.getElementById('addAdminForm').addEventListener('submit', function() {
    document.getElementById('saveAdminBtn').disabled = true;
  });
</script>
</body>
</html>
