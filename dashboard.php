<?php
/**
 *ANII Admin Dashboard — Main Dashboard
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title  = 'Dashboard';
$active_page = 'dashboard';

// Fetch KPI stats
$stats = [];
try {
  $stats['total_customers']       = $pdo->query("SELECT COUNT(*) FROM customers WHERE is_active=1")->fetchColumn();
  $stats['active_subscriptions']  = $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status='active'")->fetchColumn();
  $stats['overdue_payments']      = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='overdue'")->fetchColumn();

  $stats['month_revenue']         = $pdo->query("
    SELECT COALESCE(SUM(amount),0) FROM payments
    WHERE status='paid' AND MONTH(paid_at)=MONTH(NOW()) AND YEAR(paid_at)=YEAR(NOW())
  ")->fetchColumn();

  $stats['new_this_week']         = $pdo->query("
    SELECT COUNT(*) FROM customers
    WHERE joined_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
  ")->fetchColumn();

  $stats['total_customers_all']   = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
  $retention = $stats['total_customers_all'] > 0
    ? round(($stats['active_subscriptions'] / $stats['total_customers_all']) * 100)
    : 0;
  $stats['retention'] = $retention;

  // Recent payments
  $recent_payments = $pdo->query("
    SELECT p.*, c.full_name AS customer_name,
           s.scheme_name, sub.id AS subscription_id
    FROM payments p
    JOIN customers c    ON p.customer_id = c.id
    JOIN subscriptions sub ON p.subscription_id = sub.id
    JOIN schemes s      ON sub.scheme_id = s.id
    ORDER BY p.created_at DESC
    LIMIT 8
  ")->fetchAll();

  // Due this week
  $due_this_week = $pdo->query("
    SELECT p.*, c.full_name, c.phone, s.scheme_name
    FROM payments p
    JOIN customers c ON p.customer_id = c.id
    JOIN subscriptions sub ON p.subscription_id = sub.id
    JOIN schemes s ON sub.scheme_id = s.id
    WHERE p.status IN ('pending','overdue')
      AND p.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY p.due_date ASC
    LIMIT 8
  ")->fetchAll();

} catch (Exception $e) {
  $recent_payments = [];
  $due_this_week   = [];
  $stats = ['total_customers'=>0,'active_subscriptions'=>0,'overdue_payments'=>0,'month_revenue'=>0,'new_this_week'=>0,'retention'=>0];
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include ROOT_PATH . '/includes/partials/head.php'; ?>
<body>
<div class="app-wrapper">
  <?php include ROOT_PATH . '/includes/partials/sidebar.php'; ?>

  <div class="main-content">
    <?php include ROOT_PATH . '/includes/partials/navbar.php'; ?>

    <div class="page-content">

      <!-- Page Header -->
      <div class="page-header">
        <div class="page-header-left">
          <h1 class="page-title"><i class="ti ti-layout-dashboard"></i> Dashboard</h1>
          <p class="text-muted">Welcome back, <?= h($_SESSION['admin_name']) ?>! Here's what's happening.</p>
        </div>
        <div class="page-header-right">
          <span class="text-muted text-mono" style="font-size:12px;">
            <?= date('l, d F Y') ?>
          </span>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-card-icon"><i class="ti ti-users"></i></div>
          <span class="kpi-card-value" data-countup="<?= (int)$stats['total_customers'] ?>">0</span>
          <span class="kpi-card-label">Total Customers</span>
          <div class="kpi-card-sub positive">
            <i class="ti ti-trending-up"></i>
            +<?= (int)$stats['new_this_week'] ?> this week
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-card-icon"><i class="ti ti-rosette"></i></div>
          <span class="kpi-card-value" data-countup="<?= (int)$stats['active_subscriptions'] ?>">0</span>
          <span class="kpi-card-label">Active Subscriptions</span>
          <div class="kpi-card-sub positive">
            <i class="ti ti-award"></i>
            <?= (int)$stats['retention'] ?>% retention rate
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-card-icon"><i class="ti ti-currency-rupee"></i></div>
          <span class="kpi-card-value" id="revenueVal" data-countup="<?= (int)$stats['month_revenue'] ?>">0</span>
          <span class="kpi-card-label">Revenue This Month</span>
          <div class="kpi-card-sub positive">
            <i class="ti ti-trending-up"></i>
            vs last month
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-card-icon" style="background: linear-gradient(135deg,#c62828,#ff1744);">
            <i class="ti ti-alert-triangle"></i>
          </div>
          <span class="kpi-card-value" data-countup="<?= (int)$stats['overdue_payments'] ?>">0</span>
          <span class="kpi-card-label">Overdue Payments</span>
          <div class="kpi-card-sub <?= $stats['overdue_payments'] > 0 ? 'negative' : 'positive' ?>">
            <i class="ti ti-<?= $stats['overdue_payments'] > 0 ? 'alert-circle' : 'circle-check' ?>"></i>
            <?= $stats['overdue_payments'] > 0 ? 'Action required' : 'All clear!' ?>
          </div>
        </div>
      </div>

      <!-- Charts Row -->
      <div class="stats-row">
        <!-- Revenue Chart -->
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i class="ti ti-chart-line"></i> Monthly Revenue</span>
            <span class="text-muted" style="font-size:12px;">Last 12 months</span>
          </div>
          <div class="card-body">
            <div class="chart-wrapper">
              <canvas id="revenueChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Subscription Breakdown -->
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i class="ti ti-chart-donut"></i> Subscriptions</span>
          </div>
          <div class="card-body">
            <div class="chart-wrapper" style="height:220px;">
              <canvas id="subscriptionChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Tables Row -->
      <div class="tables-row">

        <!-- Recent Payments -->
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i class="ti ti-receipt"></i> Recent Payments</span>
            <a href="<?= BASE_URL ?>/modules/payments/list.php" class="btn btn-outline btn-sm">View All</a>
          </div>
          <div class="table-wrapper" style="border:none; border-radius:0;">
            <table class="data-table payments-mini-table">
              <thead>
                <tr>
                  <th>Customer</th>
                  <th>Scheme</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recent_payments)): ?>
                  <tr><td colspan="4" class="dataTables_empty">No payments found</td></tr>
                <?php else: ?>
                  <?php foreach ($recent_payments as $p): ?>
                    <tr>
                      <td><?= h($p['customer_name']) ?></td>
                      <td class="text-muted" style="font-size:12px;"><?= h($p['scheme_name']) ?></td>
                      <td class="cell-amount"><?= format_currency((float)$p['amount']) ?></td>
                      <td><?= status_badge($p['status']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Due This Week -->
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i class="ti ti-calendar-event"></i> Due This Week</span>
            <a href="<?= BASE_URL ?>/modules/payments/overdue.php" class="btn btn-outline btn-sm">View Overdue</a>
          </div>
          <div class="table-wrapper" style="border:none; border-radius:0;">
            <table class="data-table payments-mini-table">
              <thead>
                <tr>
                  <th>Customer</th>
                  <th>Scheme</th>
                  <th>Due Date</th>
                  <th>Amount</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($due_this_week)): ?>
                  <tr><td colspan="4" class="dataTables_empty">No payments due</td></tr>
                <?php else: ?>
                  <?php foreach ($due_this_week as $p): ?>
                    <tr>
                      <td>
                        <?= h($p['full_name']) ?>
                        <?php if (!empty($p['phone'])): ?>
                          <br><span class="text-muted text-mono" style="font-size:11px;"><?= h($p['phone']) ?></span>
                        <?php endif; ?>
                      </td>
                      <td class="text-muted" style="font-size:12px;"><?= h($p['scheme_name']) ?></td>
                      <td class="cell-mono text-warning" style="font-size:12px;"><?= format_date($p['due_date']) ?></td>
                      <td class="cell-amount"><?= format_currency((float)$p['amount']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div><!-- /.tables-row -->

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>

<script src="<?= BASE_URL ?>/assets/js/charts.js"></script>
<script>
  // Init charts when DOM is ready
  document.addEventListener('DOMContentLoaded', function() {
    // Format revenue KPI card nicely
    const rv = document.getElementById('revenueVal');
    if (rv) {
      const val = parseFloat(rv.dataset.countup);
      rv.dataset.countupPrefix = '₹';
      if (val >= 100000) {
        rv.dataset.countup = (val / 100000).toFixed(1);
        rv.dataset.countupSuffix = 'L';
      }
    }
  });

  // Load chart data from API
  fetch('<?= BASE_URL ?>/api/dashboard_stats.php')
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        initRevenueChart(data.data.monthly_revenue);
        initSubscriptionChart(data.data.subscription_breakdown);
      }
    })
    .catch(() => {
      // Fallback with empty data
      initRevenueChart([]);
      initSubscriptionChart({active:0,completed:0,cancelled:0,paused:0});
    });
</script>
</body>
</html>
