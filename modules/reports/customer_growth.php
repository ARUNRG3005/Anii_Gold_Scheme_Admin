<?php
/**
 * ANII Admin Dashboard — Customer Growth Reports
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Customer Growth Reports';
$active_page = 'reports';

// Fetch customer summary metrics
try {
  $total_cust = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
  $active_cust = $pdo->query("SELECT COUNT(*) FROM customers WHERE is_active=1")->fetchColumn();
  $verified_cust = $pdo->query("SELECT COUNT(*) FROM customers WHERE kyc_status='verified'")->fetchColumn();
} catch (Exception $e) {
  $total_cust = 0; $active_cust = 0; $verified_cust = 0;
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
            <span>Customer Growth</span>
          </div>
          <h1 class="page-title"><i class="ti ti-users"></i> Customer Growth &amp; KYC Metrics</h1>
          <p class="text-muted">Track registration trends and compliance stats.</p>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/api/export.php?type=customers" class="btn btn-gold btn-sm">
            <i class="ti ti-download"></i> Export Customers CSV
          </a>
        </div>
      </div>

      <!-- Quick Metrics Cards -->
      <div class="kpi-grid" style="margin-bottom:24px;">
        <div class="kpi-card">
          <div class="kpi-card-icon"><i class="ti ti-users"></i></div>
          <span class="kpi-card-value" data-countup="<?= (int)$total_cust ?>">0</span>
          <span class="kpi-card-label">Total Customers Joined</span>
        </div>

        <div class="kpi-card">
          <div class="kpi-card-icon"><i class="ti ti-user-check"></i></div>
          <span class="kpi-card-value" data-countup="<?= (int)$active_cust ?>">0</span>
          <span class="kpi-card-label">Active Customer Accounts</span>
        </div>

        <div class="kpi-card">
          <div class="kpi-card-icon" style="background:linear-gradient(135deg, #2e7d32, #66bb6a);"><i class="ti ti-shield-check"></i></div>
          <span class="kpi-card-value" data-countup="<?= (int)$verified_cust ?>">0</span>
          <span class="kpi-card-label">KYC Verified Accounts</span>
        </div>
      </div>

      <!-- Charts Layout Grid -->
      <div class="stats-row" style="margin-bottom:24px;">
        <!-- Customer registration line chart -->
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i class="ti ti-chart-line"></i> Customer Registration Trend</span>
          </div>
          <div class="card-body" style="padding:24px;">
            <div class="chart-wrapper" style="height:280px;">
              <canvas id="growthReportChart"></canvas>
            </div>
          </div>
        </div>

        <!-- KYC Status distribution chart -->
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i class="ti ti-chart-pie"></i> KYC Verification Split</span>
          </div>
          <div class="card-body" style="padding:24px;">
            <div class="chart-wrapper" style="height:280px;">
              <canvas id="kycReportChart"></canvas>
            </div>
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
    // Load data from API
    fetch('<?= BASE_URL ?>/api/reports.php')
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          initGrowthChart('growthReportChart', res.data.growth.labels, res.data.growth.values);
          initKycChart('kycReportChart', res.data.kyc.verified, res.data.kyc.pending, res.data.kyc.rejected);
        }
      })
      .catch(() => {
        initGrowthChart('growthReportChart', [], []);
        initKycChart('kycReportChart', 0, 0, 0);
      });
  });
</script>
</body>
</html>
