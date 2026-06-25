<?php
/**
 * ANII Admin Dashboard — View Subscription Details
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/modules/subscriptions/list.php');
    exit;
}

// Fetch Subscription Details
$stmt = $pdo->prepare("
  SELECT s.*, c.full_name AS customer_name, c.email AS customer_email,
         c.phone AS customer_phone, sc.scheme_name, sc.monthly_amount, sc.duration_months
  FROM subscriptions s
  JOIN customers c ON s.customer_id = c.id
  JOIN schemes sc  ON s.scheme_id = sc.id
  WHERE s.id = ?
");
$stmt->execute([$id]);
$sub = $stmt->fetch();

if (!$sub) {
    header('Location: ' . BASE_URL . '/modules/subscriptions/list.php');
    exit;
}

$page_title  = 'Subscription: ' . $sub['scheme_name'];
$active_page = 'subscriptions';

// Fetch Installments (payments)
$stmt = $pdo->prepare("
  SELECT p.*, a.name AS collector_name
  FROM payments p
  LEFT JOIN admins a ON p.collected_by = a.id
  WHERE p.subscription_id = ?
  ORDER BY p.month_number ASC
");
$stmt->execute([$id]);
$installments = $stmt->fetchAll();

// Calculate metrics
$total_months = (int)$sub['duration_months'];
$paid_count   = 0;
$overdue_count = 0;
$pending_count = 0;
$total_paid   = 0.0;

foreach ($installments as $inst) {
    if ($inst['status'] === 'paid') {
        $paid_count++;
        $total_paid += (float)$inst['amount'];
    } elseif ($inst['status'] === 'overdue') {
        $overdue_count++;
    } else {
        $pending_count++;
    }
}

$remaining_months = $total_months - $paid_count;
$progress_pct     = $total_months > 0 ? round(($paid_count / $total_months) * 100) : 0;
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

      <!-- Breadcrumbs -->
      <div class="page-header">
        <div class="page-header-left">
          <div class="breadcrumbs" style="font-size:12px; margin-bottom:6px; color:var(--color-text-secondary);">
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a> &gt;
            <a href="<?= BASE_URL ?>/modules/subscriptions/list.php">Subscriptions</a> &gt;
            <span>#<?= $sub['id'] ?></span>
          </div>
          <h1 class="page-title"><i class="ti ti-rosette"></i> Subscription Detail</h1>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/modules/subscriptions/list.php" class="btn btn-outline btn-sm">
            <i class="ti ti-arrow-left"></i> Back to List
          </a>
        </div>
      </div>

      <div class="profile-layout" style="display:grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start;">

        <!-- Left Column: Subscription Info Card -->
        <div style="display:flex; flex-direction:column; gap:20px;">
          <!-- Main Card -->
          <div class="card" style="padding:24px;">
            <span class="text-muted text-mono" style="font-size:11px; text-transform:uppercase;">Savings Plan</span>
            <h2 style="font-family:var(--font-display); font-size:20px; color:var(--color-gold); margin-top:4px; margin-bottom:12px; font-weight:600;">
              <?= h($sub['scheme_name']) ?>
            </h2>

            <div style="margin-bottom:20px;">
              <?= status_badge($sub['status']) ?>
              <?= status_badge($sub['auto_renew'] ? 'Auto-Renew' : 'Manual') ?>
            </div>

            <!-- Progress Circle/Bar -->
            <div style="margin-bottom:20px;">
              <div style="display:flex; justify-content:between; font-size:12px; margin-bottom:6px;">
                <span class="text-muted">Maturity Progress</span>
                <span class="text-mono" style="font-weight:600; margin-left:auto;"><?= $progress_pct ?>%</span>
              </div>
              <div class="progress-bar-wrap">
                <div class="progress-bar" style="width: <?= $progress_pct ?>%"></div>
              </div>
            </div>

            <hr style="border:none; border-bottom:1px solid var(--color-border); margin:16px 0;">

            <div style="display:flex; flex-direction:column; gap:12px; font-size:13px;">
              <div class="info-row" style="padding:4px 0;"><span class="info-key" style="min-width:110px;">Customer</span><span class="info-val" style="font-family:inherit;"><a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $sub['customer_id'] ?>" style="color:var(--color-gold); font-weight:600;"><?= h($sub['customer_name']) ?></a></span></div>
              <div class="info-row" style="padding:4px 0;"><span class="info-key" style="min-width:110px;">Monthly Installment</span><span class="info-val"><?= format_currency($sub['monthly_amount']) ?></span></div>
              <div class="info-row" style="padding:4px 0;"><span class="info-key" style="min-width:110px;">Months Paid</span><span class="info-val text-mono"><?= $paid_count ?> / <?= $total_months ?></span></div>
              <div class="info-row" style="padding:4px 0;"><span class="info-key" style="min-width:110px;">Months Remaining</span><span class="info-val text-mono"><?= $remaining_months ?></span></div>
              <div class="info-row" style="padding:4px 0;"><span class="info-key" style="min-width:110px;">Total Saved</span><span class="info-val text-mono" style="color:var(--color-success); font-weight:600;"><?= format_currency($total_paid) ?></span></div>
              <div class="info-row" style="padding:4px 0;"><span class="info-key" style="min-width:110px;">Start Date</span><span class="info-val text-mono"><?= format_date($sub['start_date']) ?></span></div>
              <div class="info-row" style="padding:4px 0;"><span class="info-key" style="min-width:110px;">End Date</span><span class="info-val text-mono"><?= format_date($sub['end_date']) ?></span></div>
            </div>
          </div>

          <!-- Subscription Configuration -->
          <div class="card" style="padding: 20px;">
            <h3 class="card-title" style="font-size:14px; margin-bottom:12px;"><i class="ti ti-settings"></i> Quick Config</h3>
            <div class="form-group">
              <label class="toggle-switch">
                <input type="checkbox" class="toggle-input"
                       <?= $sub['auto_renew'] ? 'checked' : '' ?>
                       data-id="<?= $sub['id'] ?>"
                       data-field="auto_renew"
                       data-table="subscriptions">
                <span class="toggle-slider"></span>
                <span class="toggle-label">Auto-Renew Status</span>
              </label>
            </div>
            <div class="form-group" style="margin-top:16px;">
              <label class="form-label" style="font-size:12px;">Subscription Status</label>
              <select id="subStatusSelect" class="form-control" onchange="updateSubStatus(this.value)" style="font-size:13px; padding:6px 10px;">
                <option value="active"    <?= $sub['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="completed" <?= $sub['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="paused"    <?= $sub['status'] === 'paused' ? 'selected' : '' ?>>Paused</option>
                <option value="cancelled" <?= $sub['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Right Column: Installment Tracker Table -->
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i class="ti ti-calendar-due"></i> Installment Schedule (Maturity Roadmap)</span>
          </div>
          <div class="table-wrapper" style="border:none; border-radius:0;">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Month</th>
                  <th>Due Date</th>
                  <th>Amount</th>
                  <th>Paid Date</th>
                  <th>Method</th>
                  <th>Status</th>
                  <th>Collector</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($installments as $inst): ?>
                  <tr>
                    <td class="cell-mono">Month <?= $inst['month_number'] ?></td>
                    <td class="cell-mono text-muted"><?= format_date($inst['due_date']) ?></td>
                    <td class="cell-amount"><?= format_currency($inst['amount']) ?></td>
                    <td class="cell-mono">
                      <?= $inst['paid_at'] ? format_datetime($inst['paid_at']) : '—' ?>
                    </td>
                    <td>
                      <?php if ($inst['payment_method']): ?>
                        <span class="text-mono" style="font-size:11px; text-transform:uppercase;"><?= h($inst['payment_method']) ?></span>
                      <?php else: ?>
                        <span class="text-muted">—</span>
                      <?php endif; ?>
                    </td>
                    <td><?= status_badge($inst['status']) ?></td>
                    <td style="font-size:12px;"><?= h($inst['collector_name'] ?? '—') ?></td>
                    <td>
                      <?php if ($inst['status'] === 'paid'): ?>
                        <a href="<?= BASE_URL ?>/modules/payments/receipt.php?id=<?= $inst['id'] ?>" class="table-action-btn" title="View receipt">
                          <i class="ti ti-file-certificate"></i>
                        </a>
                      <?php else: ?>
                        <a href="<?= BASE_URL ?>/modules/payments/collect.php?id=<?= $inst['id'] ?>" class="btn btn-gold btn-sm" style="padding: 4px 8px; font-size:12px;">
                          <i class="ti ti-currency-rupee"></i> Collect
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div><!-- /.profile-layout -->

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script>
  async function updateSubStatus(newStatus) {
    try {
      const resp = await fetch('<?= BASE_URL ?>/api/subscriptions.php?id=<?= $sub['id'] ?>', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `status=${encodeURIComponent(newStatus)}&csrf_token=${encodeURIComponent(getCSRFToken())}`
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        setTimeout(() => location.reload(), 800);
      }
    } catch (e) {
      showToast('Error updating status.', 'error');
    }
  }

  function getCSRFToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }
</script>
</body>
</html>
