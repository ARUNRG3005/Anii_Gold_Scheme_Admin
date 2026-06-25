<?php
/**
 * ANII Admin Dashboard — Revenue Reports
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Revenue Reports';
$active_page = 'reports';

// Fetch metrics
try {
  $total_collected = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();
  $month_collected = $pdo->query("
    SELECT COALESCE(SUM(amount),0) FROM payments
    WHERE status='paid' AND MONTH(paid_at)=MONTH(NOW()) AND YEAR(paid_at)=YEAR(NOW())
  ")->fetchColumn();
  $pending_receivable = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status IN ('pending','overdue')")->fetchColumn();
} catch (Exception $e) {
  $total_collected = 0.0; $month_collected = 0.0; $pending_receivable = 0.0;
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
            <span>Reports</span> &gt;
            <span>Revenue</span>
          </div>
          <h1 class="page-title"><i class="ti ti-chart-bar"></i> Collections &amp; Revenue Reports</h1>
          <p class="text-muted">Analyze payments received and check outstanding receivables.</p>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/api/export.php?type=payments" class="btn btn-gold btn-sm">
            <i class="ti ti-download"></i> Export Collections CSV
          </a>
        </div>
      </div>

      <!-- Quick Metrics Cards -->
      <div class="kpi-grid" style="margin-bottom:24px;">
        <div class="kpi-card">
          <div class="kpi-card-icon"><i class="ti ti-circle-check"></i></div>
          <span class="kpi-card-value" data-countup="<?= (float)$total_collected ?>">₹0</span>
          <span class="kpi-card-label">Cumulative Collections</span>
        </div>

        <div class="kpi-card">
          <div class="kpi-card-icon"><i class="ti ti-calendar"></i></div>
          <span class="kpi-card-value" data-countup="<?= (float)$month_collected ?>">₹0</span>
          <span class="kpi-card-label">Collections This Month</span>
        </div>

        <div class="kpi-card">
          <div class="kpi-card-icon" style="background:linear-gradient(135deg, #f57c00, #ffb300);"><i class="ti ti-hourglass-low"></i></div>
          <span class="kpi-card-value" data-countup="<?= (float)$pending_receivable ?>">₹0</span>
          <span class="kpi-card-label">Outstanding Receivables</span>
        </div>
      </div>

      <!-- Revenue Chart Card -->
      <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
          <span class="card-title"><i class="ti ti-chart-bar"></i> Monthly Revenue Collections Log</span>
        </div>
        <div class="card-body" style="padding:24px;">
          <div class="chart-wrapper" style="height:320px;">
            <canvas id="revenueReportChart"></canvas>
          </div>
        </div>
      </div>

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/charts.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Format KPI labels
    document.querySelectorAll('[data-countup]').forEach(el => {
      el.dataset.countupPrefix = '₹';
    });

    // Load statistics
    fetch('<?= BASE_URL ?>/api/reports.php')
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          initRevenueBarChart('revenueReportChart', res.data.revenue.labels, res.data.revenue.values);
        }
      })
      .catch(() => {
        initRevenueBarChart('revenueReportChart', [], []);
      });
  });
</script>
</body>
</html>
