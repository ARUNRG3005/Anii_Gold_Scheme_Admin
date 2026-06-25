<?php
/**
 * ANII Admin Dashboard — Overdue Installments
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Overdue Payments';
$active_page = 'payments';

// Fetch overdue payments (status='overdue' or (status='pending' and due_date < CURDATE()))
$overdue_payments = $pdo->query("
  SELECT p.*, c.full_name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
         sc.scheme_name, sub.id AS subscription_id, DATEDIFF(CURDATE(), p.due_date) AS days_overdue
  FROM payments p
  JOIN customers c ON p.customer_id = c.id
  JOIN subscriptions sub ON p.subscription_id = sub.id
  JOIN schemes sc ON sub.scheme_id = sc.id
  WHERE p.status = 'overdue' OR (p.status = 'pending' AND p.due_date < CURDATE())
  ORDER BY days_overdue DESC, p.due_date ASC
")->fetchAll();

$total_overdue_amt = 0.0;
foreach ($overdue_payments as $op) {
    $total_overdue_amt += (float)$op['amount'];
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
          <div class="breadcrumbs" style="font-size:12px; margin-bottom:6px; color:var(--color-text-secondary);">
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a> &gt;
            <a href="<?= BASE_URL ?>/modules/payments/list.php">Payments</a> &gt;
            <span>Overdue</span>
          </div>
          <h1 class="page-title"><i class="ti ti-alert-triangle"></i> Overdue Installments</h1>
          <p class="text-muted">Total Unpaid Overdue: <strong class="text-danger"><?= format_currency($total_overdue_amt) ?></strong> · Total installments: <strong class="text-danger"><?= count($overdue_payments) ?></strong></p>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/modules/payments/list.php" class="btn btn-outline btn-sm">
            <i class="ti ti-arrow-left"></i> Back to Ledger
          </a>
        </div>
      </div>

      <!-- Overdue warning info banner -->
      <?php if (count($overdue_payments) > 0): ?>
        <div class="overdue-row" style="margin-bottom:24px;">
          <div class="overdue-days">
            <?= (int)$overdue_payments[0]['days_overdue'] ?>
          </div>
          <div>
            <div class="overdue-days-label">Maximum Days Overdue</div>
            <strong style="color:var(--color-danger); font-size:14px;">Attention Required: Some accounts require immediate collection follow-up.</strong>
          </div>
        </div>
      <?php endif; ?>

      <!-- Table Card -->
      <div class="card">
        <div class="table-wrapper" style="border:none; border-radius:0;">
          <table class="data-table" id="overdueTable" style="width:100%">
            <thead>
              <tr>
                <th>Customer</th>
                <th>Scheme Name</th>
                <th>Installment</th>
                <th>Amount</th>
                <th>Due Date</th>
                <th>Days Overdue</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($overdue_payments)): ?>
                <tr><td colspan="7" class="dataTables_empty">No overdue payments found. All clear!</td></tr>
              <?php else: ?>
                <?php foreach ($overdue_payments as $op): ?>
                  <tr>
                    <td>
                      <strong><?= h($op['customer_name']) ?></strong>
                      <br><span class="text-muted text-mono" style="font-size:11px;"><?= h($op['customer_phone'] ?? $op['customer_email']) ?></span>
                    </td>
                    <td><?= h($op['scheme_name']) ?></td>
                    <td class="cell-mono">Month <?= $op['month_number'] ?></td>
                    <td class="cell-amount" style="color:var(--color-danger);"><?= format_currency($op['amount']) ?></td>
                    <td class="cell-mono text-muted"><?= format_date($op['due_date']) ?></td>
                    <td>
                      <span class="badge badge-danger text-mono" style="font-weight:600;">
                        <?= (int)$op['days_overdue'] ?> days
                      </span>
                    </td>
                    <td>
                      <a href="<?= BASE_URL ?>/modules/payments/collect.php?id=<?= $op['id'] ?>" class="btn btn-gold btn-sm" style="padding: 4px 8px; font-size:12px;">
                        <i class="ti ti-currency-rupee"></i> Collect
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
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
  document.addEventListener('DOMContentLoaded', function() {
    initDataTable('#overdueTable', {
      order: [[5, 'desc']] // Sort by days overdue descending
    });
  });
</script>
</body>
</html>
