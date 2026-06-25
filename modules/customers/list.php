<?php
/**
 * ANII Admin Dashboard — Customers List Page
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Customers';
$active_page = 'customers';

// Load customers with subscription counts
$customers = $pdo->query("
  SELECT c.*,
    (SELECT COUNT(*) FROM subscriptions s WHERE s.customer_id=c.id AND s.status='active') AS active_subs
  FROM customers c
  ORDER BY c.joined_at DESC
")->fetchAll();

$total    = count($customers);
$verified = count(array_filter($customers, fn($c) => $c['kyc_status'] === 'verified'));
$pending  = count(array_filter($customers, fn($c) => $c['kyc_status'] === 'pending'));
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
          <h1 class="page-title"><i class="ti ti-users"></i> Customers</h1>
          <p class="text-muted"><?= $total ?> total customers · <?= $verified ?> verified · <?= $pending ?> pending KYC</p>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/api/export.php?type=customers" class="btn btn-outline btn-sm">
            <i class="ti ti-download"></i> Export CSV
          </a>
          <button class="btn btn-gold" onclick="openDrawer('addCustomerDrawer')">
            <i class="ti ti-user-plus"></i> Add Customer
          </button>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="filter-bar">
        <select class="form-control" id="filterKyc" onchange="filterTable()" style="width:160px;">
          <option value="">All KYC Status</option>
          <option value="verified">Verified</option>
          <option value="pending">Pending</option>
          <option value="rejected">Rejected</option>
        </select>
        <select class="form-control" id="filterActive" onchange="filterTable()" style="width:140px;">
          <option value="">All Status</option>
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
        <input type="date" class="form-control" id="filterFrom" onchange="filterTable()" placeholder="From date" style="width:160px;">
        <input type="date" class="form-control" id="filterTo"   onchange="filterTable()" placeholder="To date"   style="width:160px;">
        <button class="btn btn-outline btn-sm" onclick="resetFilters()">
          <i class="ti ti-refresh"></i> Reset
        </button>
      </div>

      <!-- Table Card -->
      <div class="card">
        <div class="table-wrapper" style="border:none; border-radius:0;">
          <table class="data-table sticky-first" id="customersTable" style="width:100%">
            <thead>
              <tr>
                <th>Customer</th>
                <th>Phone</th>
                <th>KYC</th>
                <th>Active Subs</th>
                <th>Joined</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($customers as $c): ?>
                <?php
                  $avatar_src = $c['photo_path']
                    ? BASE_URL . '/uploads/serve.php?file=' . urlencode($c['photo_path'])
                    : null;
                  $initials = strtoupper(substr($c['full_name'], 0, 2));
                ?>
                <tr data-kyc="<?= h($c['kyc_status']) ?>"
                    data-active="<?= $c['is_active'] ?>"
                    data-joined="<?= substr($c['joined_at'], 0, 10) ?>">
                  <td>
                    <div class="table-avatar">
                      <?php if ($avatar_src): ?>
                        <img src="<?= h($avatar_src) ?>" alt="Avatar" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div class="table-avatar-placeholder" style="display:none;"><?= h($initials) ?></div>
                      <?php else: ?>
                        <div class="table-avatar-placeholder"><?= h($initials) ?></div>
                      <?php endif; ?>
                      <div>
                        <div class="table-user-name"><?= h($c['full_name']) ?></div>
                        <div class="table-user-sub"><?= h($c['email']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="cell-mono"><?= h($c['phone'] ?? '—') ?></td>
                  <td><?= status_badge($c['kyc_status']) ?></td>
                  <td>
                    <?php if ($c['active_subs'] > 0): ?>
                      <span class="badge badge-success"><?= $c['active_subs'] ?> Active</span>
                    <?php else: ?>
                      <span class="text-muted">None</span>
                    <?php endif; ?>
                  </td>
                  <td class="cell-mono text-muted"><?= format_date($c['joined_at']) ?></td>
                  <td>
                    <label class="toggle-switch sm">
                      <input type="checkbox" class="toggle-input"
                             <?= $c['is_active'] ? 'checked' : '' ?>
                             data-id="<?= $c['id'] ?>"
                             data-field="is_active"
                             data-table="customers">
                      <span class="toggle-slider"></span>
                    </label>
                  </td>
                  <td>
                    <div class="table-actions">
                      <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $c['id'] ?>"
                         class="table-action-btn" title="View profile">
                        <i class="ti ti-eye"></i>
                      </a>
                      <a href="<?= BASE_URL ?>/modules/customers/edit.php?id=<?= $c['id'] ?>"
                         class="table-action-btn" title="Edit customer">
                        <i class="ti ti-pencil"></i>
                      </a>
                      <button class="table-action-btn danger"
                              title="Delete customer"
                              onclick="confirmDelete('Delete customer <?= h(addslashes($c['full_name'])) ?>?', () => deleteCustomer(<?= $c['id'] ?>))">
                        <i class="ti ti-trash"></i>
                      </button>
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

<!-- Add Customer Drawer -->
<div class="drawer-backdrop" id="addCustomerDrawer">
  <div class="drawer">
    <div class="drawer-header">
      <span class="drawer-title"><i class="ti ti-user-plus"></i> Add New Customer</span>
      <button class="modal-close" onclick="closeDrawer('addCustomerDrawer')" aria-label="Close"><i class="ti ti-x"></i></button>
    </div>
    <div class="drawer-body">
      <form id="addCustomerForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-control" required placeholder="Enter full name">
          </div>
          <div class="form-group">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" required placeholder="email@example.com">
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" placeholder="+91 98765 43210">
          </div>
          <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2" placeholder="Full address"></textarea>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">ID Proof Type</label>
            <select name="id_proof_type" class="form-control">
              <option value="">Select type</option>
              <option value="Aadhaar">Aadhaar</option>
              <option value="PAN">PAN Card</option>
              <option value="Passport">Passport</option>
              <option value="VoterID">Voter ID</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">ID Proof Number</label>
            <input type="text" name="id_proof_number" class="form-control" placeholder="ID number">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">KYC Status</label>
          <div class="segmented-control">
            <input type="radio" name="kyc_status" id="kyc_pending"   value="pending"   checked>
            <label for="kyc_pending">Pending</label>
            <input type="radio" name="kyc_status" id="kyc_verified"  value="verified">
            <label for="kyc_verified">Verified</label>
            <input type="radio" name="kyc_status" id="kyc_rejected"  value="rejected">
            <label for="kyc_rejected">Rejected</label>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Profile Photo</label>
            <div class="upload-area" id="photoArea">
              <input type="file" name="profile_photo" accept="image/*" onchange="previewUpload(this,'photoPreview')">
              <i class="ti ti-camera upload-icon"></i>
              <p class="text-muted" style="font-size:12px;">Click or drag photo here</p>
              <img id="photoPreview" style="display:none;margin:8px auto 0;width:60px;height:60px;object-fit:cover;border-radius:50%;border:2px solid #FFD700;">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">ID Document</label>
            <div class="upload-area">
              <input type="file" name="id_document" accept="image/*,.pdf">
              <i class="ti ti-file-upload upload-icon"></i>
              <p class="text-muted" style="font-size:12px;">JPG, PNG or PDF · Max 5MB</p>
            </div>
          </div>
        </div>
      </form>
    </div>
    <div class="drawer-footer">
      <button class="btn btn-outline" onclick="closeDrawer('addCustomerDrawer')">Cancel</button>
      <button class="btn btn-gold" id="saveCustomerBtn" onclick="saveCustomer(this)">
        <span class="btn-spinner"></span>
        <span class="btn-text"><i class="ti ti-check"></i> Save Customer</span>
      </button>
    </div>
  </div>
</div>

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/datatables.js"></script>
<script>
  let dt;

  document.addEventListener('DOMContentLoaded', function() {
    dt = initDataTable('#customersTable', {
      order: [[4, 'desc']],
      columnDefs: [
        { orderable: false, targets: [5, 6] },
      ],
    });
    applyUrlSearch(dt);
  });

  function filterTable() {
    if (!dt) return;
    dt.draw();
  }

  function resetFilters() {
    document.getElementById('filterKyc').value    = '';
    document.getElementById('filterActive').value = '';
    document.getElementById('filterFrom').value   = '';
    document.getElementById('filterTo').value     = '';
    if (dt) { dt.search('').columns().search('').draw(); }
  }

  async function saveCustomer(btn) {
    const form = document.getElementById('addCustomerForm');
    const result = await submitForm(form, btn);
    if (result.success) {
      closeDrawer('addCustomerDrawer');
      setTimeout(() => location.reload(), 800);
    }
  }

  async function deleteCustomer(id) {
    const resp = await fetch('<?= BASE_URL ?>/api/customers.php?id=' + id, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: '<?= csrf_token() ?>' }),
    });
    const json = await resp.json();
    showToast(json.message, json.success ? 'success' : 'error');
    if (json.success) setTimeout(() => location.reload(), 800);
  }
</script>
</body>
</html>
