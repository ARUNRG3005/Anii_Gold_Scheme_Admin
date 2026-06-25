<?php
/**
 * ANII Admin Dashboard — Schemes Management
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Gold Schemes';
$active_page = 'schemes';

// Fetch all schemes
$schemes = $pdo->query("
  SELECT s.*,
         (SELECT COUNT(*) FROM subscriptions sub WHERE sub.scheme_id = s.id) AS total_subscribers,
         (SELECT COUNT(*) FROM subscriptions sub WHERE sub.scheme_id = s.id AND sub.status='active') AS active_subscribers
  FROM schemes s
  ORDER BY s.created_at DESC
")->fetchAll();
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
          <h1 class="page-title"><i class="ti ti-diamond"></i> Gold Schemes</h1>
          <p class="text-muted">Manage gold savings plans, installment frequencies, and maturity bonus terms.</p>
        </div>
        <div class="page-header-right">
          <?php if (has_permission('manager')): ?>
            <button class="btn btn-gold" onclick="openDrawer('addSchemeDrawer')">
              <i class="ti ti-plus"></i> Create Scheme
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Table Card -->
      <div class="card">
        <div class="table-wrapper" style="border:none; border-radius:0;">
          <table class="data-table" id="schemesTable" style="width:100%">
            <thead>
              <tr>
                <th>Scheme Name</th>
                <th>Monthly Amount</th>
                <th>Duration</th>
                <th>Bonus Installments</th>
                <th>Subscribers (Active/Total)</th>
                <th>Active Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($schemes as $s): ?>
                <tr>
                  <td>
                    <strong><?= h($s['scheme_name']) ?></strong>
                    <?php if (!empty($s['description'])): ?>
                      <br><span class="text-muted" style="font-size:11px;"><?= h($s['description']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="cell-amount"><?= format_currency($s['monthly_amount']) ?></td>
                  <td class="cell-mono"><?= $s['duration_months'] ?> months</td>
                  <td class="cell-mono"><?= $s['bonus_month'] ?> month(s)</td>
                  <td class="cell-mono">
                    <span class="text-success"><?= $s['active_subscribers'] ?></span> / <?= $s['total_subscribers'] ?>
                  </td>
                  <td>
                    <label class="toggle-switch sm">
                      <input type="checkbox" class="toggle-input"
                             <?= $s['is_active'] ? 'checked' : '' ?>
                             data-id="<?= $s['id'] ?>"
                             data-field="is_active"
                             data-table="schemes">
                      <span class="toggle-slider"></span>
                    </label>
                  </td>
                  <td>
                    <div class="table-actions">
                      <?php if (has_permission('manager')): ?>
                        <button class="table-action-btn" title="Edit Scheme" onclick="editScheme(<?= $s['id'] ?>)">
                          <i class="ti ti-pencil"></i>
                        </button>
                        <button class="table-action-btn danger" title="Deactivate/Delete" onclick="deleteScheme(<?= $s['id'] ?>, '<?= h(addslashes($s['scheme_name'])) ?>')">
                          <i class="ti ti-trash"></i>
                        </button>
                      <?php else: ?>
                        <span class="text-muted" style="font-size:11px; font-style:italic;">No Actions</span>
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

<!-- Add Scheme Drawer -->
<div class="drawer-backdrop" id="addSchemeDrawer">
  <div class="drawer">
    <div class="drawer-header">
      <span class="drawer-title"><i class="ti ti-plus"></i> Create New Scheme</span>
      <button class="modal-close" onclick="closeDrawer('addSchemeDrawer')" aria-label="Close"><i class="ti ti-x"></i></button>
    </div>
    <div class="drawer-body">
      <form id="addSchemeForm">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="form-group">
          <label class="form-label" for="scheme_name">Scheme Name *</label>
          <input type="text" name="scheme_name" id="scheme_name" class="form-control" placeholder="e.g. Gold Accumulator Plan" required>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label" for="monthly_amount">Monthly Installment (₹) *</label>
            <input type="number" name="monthly_amount" id="monthly_amount" class="form-control" placeholder="e.g. 2000" min="1" step="any" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="duration_months">Duration (Months) *</label>
            <input type="number" name="duration_months" id="duration_months" class="form-control" placeholder="e.g. 11" min="1" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="bonus_month">Bonus Installment (Paid by Admin) *</label>
          <input type="number" name="bonus_month" id="bonus_month" class="form-control" value="1" min="0" required>
          <p class="text-muted" style="font-size:11px; margin-top:4px;">Number of free installments credited to customer upon maturity.</p>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Description</label>
          <textarea name="description" id="description" class="form-control" rows="3" placeholder="Enter plan details, terms, etc."></textarea>
        </div>

      </form>
    </div>
    <div class="drawer-footer">
      <button class="btn btn-outline" onclick="closeDrawer('addSchemeDrawer')">Cancel</button>
      <button class="btn btn-gold" id="saveSchemeBtn" onclick="saveScheme(this)">
        <span class="btn-spinner"></span>
        <span class="btn-text"><i class="ti ti-check"></i> Create Scheme</span>
      </button>
    </div>
  </div>
</div>

<!-- Edit Scheme Drawer -->
<div class="drawer-backdrop" id="editSchemeDrawer">
  <div class="drawer">
    <div class="drawer-header">
      <span class="drawer-title"><i class="ti ti-pencil"></i> Edit Scheme</span>
      <button class="modal-close" onclick="closeDrawer('editSchemeDrawer')" aria-label="Close"><i class="ti ti-x"></i></button>
    </div>
    <div class="drawer-body">
      <form id="editSchemeForm">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="id" id="edit_scheme_id">

        <div class="form-group">
          <label class="form-label" for="edit_scheme_name">Scheme Name *</label>
          <input type="text" name="scheme_name" id="edit_scheme_name" class="form-control" required>
        </div>

        <!-- Lock duration/amount fields for active schemes to preserve financial integrity -->
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Monthly Installment (₹)</label>
            <input type="text" id="edit_monthly_amount_readonly" class="form-control" readonly style="opacity:0.65;">
          </div>
          <div class="form-group">
            <label class="form-label">Duration (Months)</label>
            <input type="text" id="edit_duration_months_readonly" class="form-control" readonly style="opacity:0.65;">
          </div>
        </div>
        <p class="text-warning" style="font-size:11px; margin-top:-8px; margin-bottom:16px;">Note: Amount and duration cannot be edited to preserve active customer balances.</p>

        <div class="form-group">
          <label class="form-label" for="edit_description">Description</label>
          <textarea name="description" id="edit_description" class="form-control" rows="4"></textarea>
        </div>

      </form>
    </div>
    <div class="drawer-footer">
      <button class="btn btn-outline" onclick="closeDrawer('editSchemeDrawer')">Cancel</button>
      <button class="btn btn-gold" id="updateSchemeBtn" onclick="updateScheme(this)">
        <span class="btn-spinner"></span>
        <span class="btn-text"><i class="ti ti-check"></i> Save Changes</span>
      </button>
    </div>
  </div>
</div>

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/datatables.js"></script>
<script>
  let dt;

  document.addEventListener('DOMContentLoaded', function() {
    dt = initDataTable('#schemesTable', {
      columnDefs: [
        { orderable: false, targets: [5, 6] }
      ]
    });
  });

  async function saveScheme(btn) {
    const form = document.getElementById('addSchemeForm');
    btn.classList.add('loading');
    btn.disabled = true;

    try {
      const formData = new FormData(form);
      const resp = await fetch('<?= BASE_URL ?>/api/schemes.php', {
        method: 'POST',
        body: formData
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        closeDrawer('addSchemeDrawer');
        setTimeout(() => location.reload(), 800);
      }
    } catch (e) {
      showToast('Network error.', 'error');
    } finally {
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  }

  async function editScheme(id) {
    try {
      const resp = await fetch('<?= BASE_URL ?>/api/schemes.php?id=' + id);
      const json = await resp.json();
      if (json.success) {
        document.getElementById('edit_scheme_id').value = json.data.id;
        document.getElementById('edit_scheme_name').value = json.data.scheme_name;
        document.getElementById('edit_monthly_amount_readonly').value = '₹' + parseFloat(json.data.monthly_amount).toLocaleString('en-IN');
        document.getElementById('edit_duration_months_readonly').value = json.data.duration_months + ' Months';
        document.getElementById('edit_description').value = json.data.description || '';
        openDrawer('editSchemeDrawer');
      } else {
        showToast(json.message, 'error');
      }
    } catch (e) {
      showToast('Error loading scheme details.', 'error');
    }
  }

  async function updateScheme(btn) {
    const form = document.getElementById('editSchemeForm');
    const id = document.getElementById('edit_scheme_id').value;
    btn.classList.add('loading');
    btn.disabled = true;

    // Convert form to url-encoded query string for PUT method
    const params = new URLSearchParams(new FormData(form));

    try {
      const resp = await fetch('<?= BASE_URL ?>/api/schemes.php?id=' + id, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        closeDrawer('editSchemeDrawer');
        setTimeout(() => location.reload(), 800);
      }
    } catch (e) {
      showToast('Network error.', 'error');
    } finally {
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  }

  async function deleteScheme(id, name) {
    if (!confirm(`Are you sure you want to deactivate scheme "${name}"?`)) return;
    
    try {
      const resp = await fetch('<?= BASE_URL ?>/api/schemes.php?id=' + id, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: '<?= csrf_token() ?>' })
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        setTimeout(() => location.reload(), 800);
      }
    } catch (e) {
      showToast('Network error.', 'error');
    }
  }
</script>
</body>
</html>
