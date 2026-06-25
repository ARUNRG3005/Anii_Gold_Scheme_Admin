<?php
/**
 * ANII Admin Dashboard — Subscriptions List
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Subscriptions';
$active_page = 'subscriptions';

// Fetch Subscriptions
$stmt = $pdo->query("
  SELECT s.*, c.full_name AS customer_name, c.email AS customer_email,
         sc.scheme_name, sc.monthly_amount, sc.duration_months,
         (SELECT COUNT(*) FROM payments p WHERE p.subscription_id = s.id AND p.status='paid') AS paid_months,
         (SELECT COUNT(*) FROM payments p WHERE p.subscription_id = s.id AND p.status='overdue') AS overdue_months
  FROM subscriptions s
  JOIN customers c ON s.customer_id = c.id
  JOIN schemes sc  ON s.scheme_id = sc.id
  ORDER BY s.created_at DESC
");
$subscriptions = $stmt->fetchAll();

// Fetch active schemes for Add form
$schemes = $pdo->query("SELECT id, scheme_name, monthly_amount, duration_months FROM schemes WHERE is_active=1")->fetchAll();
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
          <h1 class="page-title"><i class="ti ti-rosette"></i> Subscriptions</h1>
          <p class="text-muted">Manage active savings plans and installment progress.</p>
        </div>
        <div class="page-header-right">
          <button class="btn btn-gold" onclick="openDrawer('addSubscriptionDrawer')">
            <i class="ti ti-plus"></i> New Subscription
          </button>
        </div>
      </div>

      <!-- Filters -->
      <div class="filter-bar">
        <select class="form-control" id="filterStatus" onchange="filterTable()" style="width:160px;">
          <option value="">All Statuses</option>
          <option value="active">Active</option>
          <option value="completed">Completed</option>
          <option value="paused">Paused</option>
          <option value="cancelled">Cancelled</option>
        </select>
        <button class="btn btn-outline btn-sm" onclick="resetFilters()">
          <i class="ti ti-refresh"></i> Reset
        </button>
      </div>

      <!-- Table Card -->
      <div class="card">
        <div class="table-wrapper" style="border:none; border-radius:0;">
          <table class="data-table" id="subsTable" style="width:100%">
            <thead>
              <tr>
                <th>Customer</th>
                <th>Scheme Name</th>
                <th>Progress (Months)</th>
                <th>Auto Renew</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($subscriptions as $s): ?>
                <?php
                  $progress = (int)$s['duration_months'] > 0
                      ? round(($s['paid_months'] / $s['duration_months']) * 100)
                      : 0;
                ?>
                <tr data-status="<?= h($s['status']) ?>">
                  <td>
                    <strong><?= h($s['customer_name']) ?></strong>
                    <br><span class="text-muted text-mono" style="font-size:11px;"><?= h($s['customer_email']) ?></span>
                  </td>
                  <td>
                    <?= h($s['scheme_name']) ?>
                    <br><span class="text-muted" style="font-size:11px;"><?= format_currency($s['monthly_amount']) ?> / month</span>
                  </td>
                  <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                      <div class="progress-bar-wrap" style="width:80px; flex-shrink:0;">
                        <div class="progress-bar" style="width: <?= $progress ?>%"></div>
                      </div>
                      <span class="text-mono" style="font-size:12px;"><?= $s['paid_months'] ?>/<?= $s['duration_months'] ?></span>
                      <?php if ($s['overdue_months'] > 0): ?>
                        <span class="badge badge-danger" title="<?= $s['overdue_months'] ?> unpaid month(s)" style="font-size:10px; padding:2px 4px;"><i class="ti ti-alert-triangle"></i></span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <label class="toggle-switch sm">
                      <input type="checkbox" class="toggle-input"
                             <?= $s['auto_renew'] ? 'checked' : '' ?>
                             data-id="<?= $s['id'] ?>"
                             data-field="auto_renew"
                             data-table="subscriptions">
                      <span class="toggle-slider"></span>
                    </label>
                  </td>
                  <td class="cell-mono text-muted"><?= format_date($s['start_date']) ?></td>
                  <td class="cell-mono text-muted"><?= format_date($s['end_date']) ?></td>
                  <td><?= status_badge($s['status']) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="<?= BASE_URL ?>/modules/subscriptions/view.php?id=<?= $s['id'] ?>"
                         class="table-action-btn" title="View Details">
                        <i class="ti ti-eye"></i>
                      </a>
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

<!-- New Subscription Drawer -->
<div class="drawer-backdrop" id="addSubscriptionDrawer">
  <div class="drawer">
    <div class="drawer-header">
      <span class="drawer-title"><i class="ti ti-circle-plus"></i> New Subscription</span>
      <button class="modal-close" onclick="closeDrawer('addSubscriptionDrawer')" aria-label="Close"><i class="ti ti-x"></i></button>
    </div>
    <div class="drawer-body">
      <form id="addSubscriptionForm">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <!-- Customer Search Autocomplete -->
        <div class="form-group autocomplete-wrapper">
          <label class="form-label">Search Customer *</label>
          <div class="input-group">
            <i class="ti ti-search input-group-icon"></i>
            <input type="text" id="custSearchInput" class="form-control" placeholder="Type name, email or phone..." autocomplete="off" required>
            <input type="hidden" name="customer_id" id="custSearchVal">
          </div>
          <div class="autocomplete-list" id="custSearchList"></div>
          <div id="selectedCustName" class="text-mono" style="font-size:12px; color:var(--color-gold); margin-top:6px; display:none;"></div>
        </div>

        <!-- Scheme Selection -->
        <div class="form-group">
          <label class="form-label" for="scheme_id">Gold Scheme *</label>
          <select name="scheme_id" id="scheme_id" class="form-control" required>
            <option value="">Select Scheme</option>
            <?php foreach ($schemes as $sch): ?>
              <option value="<?= $sch['id'] ?>">
                <?= h($sch['scheme_name']) ?> (<?= $sch['duration_months'] ?> Mo · <?= format_currency($sch['monthly_amount']) ?>/mo)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="start_date">Start Date *</label>
          <input type="date" name="start_date" id="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="form-group">
          <label class="toggle-switch">
            <input type="checkbox" name="auto_renew" class="toggle-input">
            <span class="toggle-slider"></span>
            <span class="toggle-label">Auto-Renew upon completion</span>
          </label>
        </div>

        <div class="form-group">
          <label class="form-label" for="notes">Notes</label>
          <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Any special notes..."></textarea>
        </div>

      </form>
    </div>
    <div class="drawer-footer">
      <button class="btn btn-outline" onclick="closeDrawer('addSubscriptionDrawer')">Cancel</button>
      <button class="btn btn-gold" id="saveSubBtn" onclick="saveSubscription(this)">
        <span class="btn-spinner"></span>
        <span class="btn-text"><i class="ti ti-check"></i> Save Subscription</span>
      </button>
    </div>
  </div>
</div>

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/datatables.js"></script>
<script>
  let dt;

  document.addEventListener('DOMContentLoaded', function() {
    dt = initDataTable('#subsTable', {
      columnDefs: [
        { orderable: false, targets: [2, 3, 7] }
      ]
    });

    // Customer Autocomplete logic
    const searchInput = document.getElementById('custSearchInput');
    const searchVal   = document.getElementById('custSearchVal');
    const searchList  = document.getElementById('custSearchList');
    const selectedDiv = document.getElementById('selectedCustName');

    let debounce;
    searchInput.addEventListener('input', function() {
      clearTimeout(debounce);
      const query = this.value.trim();
      if (query.length < 2) {
        searchList.classList.remove('open');
        return;
      }

      debounce = setTimeout(async () => {
        const resp = await fetch('<?= BASE_URL ?>/api/customers.php?search=' + encodeURIComponent(query));
        const json = await resp.json();
        searchList.innerHTML = '';
        if (json.success && json.data.length > 0) {
          json.data.forEach(cust => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.innerHTML = `
              <div>
                <strong>${escHtml(cust.full_name)}</strong>
                <div style="font-size:11px;color:var(--color-text-secondary);">${escHtml(cust.email)}</div>
              </div>
              <div class="autocomplete-item-sub">${escHtml(cust.phone)}</div>
            `;
            item.addEventListener('click', () => {
              searchVal.value = cust.id;
              searchInput.value = '';
              selectedDiv.textContent = 'Selected: ' + cust.full_name + ' (' + cust.phone + ')';
              selectedDiv.style.display = 'block';
              searchList.classList.remove('open');
            });
            searchList.appendChild(item);
          });
          searchList.classList.add('open');
        } else {
          searchList.innerHTML = '<div class="autocomplete-item text-muted">No customers found.</div>';
          searchList.classList.add('open');
        }
      }, 300);
    });

    // Close autocomplete on click away
    document.addEventListener('click', e => {
      if (!searchInput.contains(e.target) && !searchList.contains(e.target)) {
        searchList.classList.remove('open');
      }
    });
  });

  function filterTable() {
    const status = document.getElementById('filterStatus').value;
    if (dt) {
      dt.column(6).search(status).draw();
    }
  }

  function resetFilters() {
    document.getElementById('filterStatus').value = '';
    if (dt) {
      dt.search('').columns().search('').draw();
    }
  }

  async function saveSubscription(btn) {
    const form = document.getElementById('addSubscriptionForm');
    const custId = document.getElementById('custSearchVal').value;

    if (!custId) {
      showToast('Please select a customer from the search list.', 'error');
      return;
    }

    btn.classList.add('loading');
    btn.disabled = true;

    try {
      const formData = new FormData(form);
      const resp = await fetch('<?= BASE_URL ?>/api/subscriptions.php', {
        method: 'POST',
        body: formData
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        closeDrawer('addSubscriptionDrawer');
        setTimeout(() => location.reload(), 800);
      }
    } catch (err) {
      showToast('Network error.', 'error');
    } finally {
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  }
</script>
</body>
</html>
