<?php
/**
 * ANII Admin Dashboard — Payments List
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Payments Log';
$active_page = 'payments';

// Fetch all payments
$payments = $pdo->query("
  SELECT p.*, c.full_name AS customer_name, c.email AS customer_email,
         sc.scheme_name, a.name AS collector_name
  FROM payments p
  JOIN customers c ON p.customer_id = c.id
  JOIN subscriptions sub ON p.subscription_id = sub.id
  JOIN schemes sc ON sub.scheme_id = sc.id
  LEFT JOIN admins a ON p.collected_by = a.id
  ORDER BY p.due_date DESC, p.id DESC
")->fetchAll();

$total_collected = 0.0;
$overdue_count   = 0;
foreach ($payments as $p) {
    if ($p['status'] === 'paid') {
        $total_collected += (float)$p['amount'];
    } elseif ($p['status'] === 'overdue') {
        $overdue_count++;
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
          <h1 class="page-title"><i class="ti ti-currency-rupee"></i> Payments Ledger</h1>
          <p class="text-muted">Total Collected: <strong><?= format_currency($total_collected) ?></strong> · Overdue Installments: <strong class="text-danger"><?= $overdue_count ?></strong></p>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/api/export.php?type=payments" class="btn btn-outline btn-sm">
            <i class="ti ti-download"></i> Export CSV
          </a>
          <a href="<?= BASE_URL ?>/modules/payments/overdue.php" class="btn btn-gold btn-sm">
            <i class="ti ti-alert-triangle"></i> View Overdue
          </a>
        </div>
      </div>

      <!-- Filters -->
      <div class="filter-bar">
        <select class="form-control" id="filterStatus" onchange="filterTable()" style="width:160px;">
          <option value="">All Statuses</option>
          <option value="paid">Paid</option>
          <option value="pending">Pending</option>
          <option value="overdue">Overdue</option>
        </select>

        <select class="form-control" id="filterMethod" onchange="filterTable()" style="width:180px;">
          <option value="">All Payment Methods</option>
          <option value="cash">Cash</option>
          <option value="UPI">UPI</option>
          <option value="bank_transfer">Bank Transfer</option>
          <option value="card">Card</option>
          <option value="wallet">Wallet</option>
        </select>

        <button class="btn btn-outline btn-sm" onclick="resetFilters()">
          <i class="ti ti-refresh"></i> Reset
        </button>
      </div>

      <!-- Card Table -->
      <div class="card">
        <div class="table-wrapper" style="border:none; border-radius:0;">
          <table class="data-table" id="paymentsTable" style="width:100%">
            <thead>
              <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Scheme / Month</th>
                <th>Amount</th>
                <th>Due Date</th>
                <th>Paid At</th>
                <th>Method</th>
                <th>Status</th>
                <th>Collector</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
                <tr data-status="<?= h($p['status']) ?>" data-method="<?= h($p['payment_method'] ?? '') ?>">
                  <td class="cell-mono">#<?= $p['id'] ?></td>
                  <td>
                    <strong><?= h($p['customer_name']) ?></strong>
                    <br><span class="text-muted text-mono" style="font-size:11px;"><?= h($p['customer_email']) ?></span>
                  </td>
                  <td>
                    <?= h($p['scheme_name']) ?>
                    <br><span class="text-muted" style="font-size:11px;">Month <?= $p['month_number'] ?></span>
                  </td>
                  <td class="cell-amount"><?= format_currency($p['amount']) ?></td>
                  <td class="cell-mono text-muted"><?= format_date($p['due_date']) ?></td>
                  <td class="cell-mono">
                    <?= $p['paid_at'] ? format_datetime($p['paid_at']) : '—' ?>
                  </td>
                  <td class="text-mono" style="font-size:11.5px; text-transform:uppercase;">
                    <?= h($p['payment_method'] ?? '—') ?>
                  </td>
                  <td><?= status_badge($p['status']) ?></td>
                  <td style="font-size:12.5px;"><?= h($p['collector_name'] ?? '—') ?></td>
                  <td>
                    <div class="table-actions">
                      <?php if ($p['status'] === 'paid'): ?>
                        <a href="<?= BASE_URL ?>/modules/payments/receipt.php?id=<?= $p['id'] ?>"
                           class="table-action-btn" title="View receipt">
                          <i class="ti ti-file-certificate"></i>
                        </a>
                      <?php else: ?>
                        <a href="<?= BASE_URL ?>/modules/payments/collect.php?id=<?= $p['id'] ?>"
                           class="table-action-btn success" title="Collect installment payment">
                          <i class="ti ti-currency-rupee"></i>
                        </a>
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

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/datatables.js"></script>
<script>
  let dt;

  document.addEventListener('DOMContentLoaded', function() {
    dt = initDataTable('#paymentsTable', {
      order: [[4, 'desc']],
      columnDefs: [
        { orderable: false, targets: [9] }
      ]
    });
    applyUrlSearch(dt);
  });

  function filterTable() {
    if (!dt) return;
    const status = document.getElementById('filterStatus').value;
    const method = document.getElementById('filterMethod').value;
    
    // Status column: index 7
    dt.column(7).search(status);
    // Method column: index 6
    dt.column(6).search(method);
    
    dt.draw();
  }

  function resetFilters() {
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterMethod').value = '';
    if (dt) {
      dt.search('').columns().search('').draw();
    }
  }
</script>
</body>
</html>
