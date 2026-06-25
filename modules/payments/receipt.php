<?php
/**
 * ANII Admin Dashboard — Payment Receipt Page
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/modules/payments/list.php');
    exit;
}

// Fetch single payment detail + customer and subscription details
$stmt = $pdo->prepare("
  SELECT p.*, c.full_name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
         sc.scheme_name, sc.monthly_amount, sub.id AS subscription_id, a.name AS collector_name
  FROM payments p
  JOIN customers c ON p.customer_id = c.id
  JOIN subscriptions sub ON p.subscription_id = sub.id
  JOIN schemes sc ON sub.scheme_id = sc.id
  LEFT JOIN admins a ON p.collected_by = a.id
  WHERE p.id = ? AND p.status = 'paid'
");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    echo "<h3>Error: Receipt not found or payment not completed yet.</h3>";
    exit;
}

$page_title  = 'Payment Receipt #' . $payment['id'];
$active_page = 'payments';
?>
<!DOCTYPE html>
<html lang="en">
<?php include ROOT_PATH . '/includes/partials/head.php'; ?>
<!-- Print stylesheet inclusion -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/print.css" media="print">
<body>
<div class="app-wrapper">
  <?php include ROOT_PATH . '/includes/partials/sidebar.php'; ?>

  <div class="main-content">
    <?php include ROOT_PATH . '/includes/partials/navbar.php'; ?>

    <div class="page-content">

      <!-- Breadcrumbs and Action buttons (Hidden during printing) -->
      <div class="page-header btn-print-header" style="max-width:680px; margin:0 auto 24px;">
        <div class="page-header-left">
          <div class="breadcrumbs" style="font-size:12px; margin-bottom:6px; color:var(--color-text-secondary);">
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a> &gt;
            <a href="<?= BASE_URL ?>/modules/payments/list.php">Payments</a> &gt;
            <span>Receipt #<?= $payment['id'] ?></span>
          </div>
          <h1 class="page-title">Payment Receipt</h1>
        </div>
        <div class="page-header-right" style="display:flex; gap:10px;">
          <button class="btn btn-gold btn-sm" onclick="window.print()">
            <i class="ti ti-printer"></i> Print Receipt
          </button>
          <a href="<?= BASE_URL ?>/modules/subscriptions/view.php?id=<?= $payment['subscription_id'] ?>" class="btn btn-outline btn-sm">
            <i class="ti ti-arrow-back"></i> Back
          </a>
        </div>
      </div>

      <!-- Success message if redirected from collect -->
      <?php if (isset($_GET['collected'])): ?>
        <div class="alert alert-success" style="max-width:680px; margin:0 auto 20px; text-align:center;">
          <i class="ti ti-circle-check"></i> Installment payment collected and recorded successfully!
        </div>
      <?php endif; ?>

      <!-- Printable Receipt Card -->
      <div class="receipt-card" style="max-width:680px; margin: 0 auto; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 16px; overflow: hidden; box-shadow: var(--shadow-modal);">
        
        <!-- Header -->
        <div class="receipt-header" style="background: var(--color-primary-dark); padding: 32px; border-bottom: 1px solid var(--color-border); display:flex; justify-content:space-between; align-items:center;">
          <div>
            <div style="display:flex; align-items:center; gap:10px;">
              <img src="<?= BASE_URL ?>/assets/img/brandasset.png" alt="ANII Logo" style="width: 44px; height: 44px; object-fit: contain;">
              <span style="font-family: var(--font-display); font-size: 24px; color: var(--color-gold); font-weight:700; letter-spacing:0.06em;">ANII</span>
            </div>
            <span style="font-size:11px; color:var(--color-text-secondary); text-transform:uppercase; letter-spacing:0.1em; display:block; margin-top:4px;">Gold savings scheme</span>
          </div>
          <div style="text-align:right;">
            <span style="font-size:11px; color:var(--color-text-secondary); text-transform:uppercase; letter-spacing:0.05em; display:block;">Receipt Reference</span>
            <span class="text-mono" style="font-size:16px; font-weight:700; color:var(--color-gold);">RC-<?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?></span>
          </div>
        </div>

        <!-- Body -->
        <div class="receipt-body" style="padding: 36px; display:flex; flex-direction:column; gap:28px;">
          
          <!-- Metas: Date, Subscription ID -->
          <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; font-size:13.5px; border-bottom: 1px solid var(--color-border); padding-bottom:20px;">
            <div>
              <span style="color:var(--color-text-secondary); font-size:11px; text-transform:uppercase; display:block;">Payment Date</span>
              <strong class="text-mono"><?= format_datetime($payment['paid_at']) ?></strong>
            </div>
            <div style="text-align:right;">
              <span style="color:var(--color-text-secondary); font-size:11px; text-transform:uppercase; display:block;">Subscription ID</span>
              <strong class="text-mono">SUB-<?= str_pad($payment['subscription_id'], 5, '0', STR_PAD_LEFT) ?></strong>
            </div>
          </div>

          <!-- Customer details -->
          <div>
            <h4 style="font-family: var(--font-display); font-size: 12px; color: var(--color-gold); text-transform: uppercase; letter-spacing:0.06em; margin-bottom:12px;">Customer Details</h4>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; font-size:13.5px;">
              <div>
                <span class="text-muted" style="font-size:11px; display:block;">Name</span>
                <strong><?= h($payment['customer_name']) ?></strong>
              </div>
              <div style="text-align:right;">
                <span class="text-muted" style="font-size:11px; display:block;">Contact Details</span>
                <span class="text-mono" style="display:block;"><?= h($payment['customer_phone'] ?? '') ?></span>
                <span class="text-mono" style="font-size:12px; color:var(--color-text-secondary);"><?= h($payment['customer_email']) ?></span>
              </div>
            </div>
          </div>

          <!-- Scheme Details -->
          <div>
            <h4 style="font-family: var(--font-display); font-size: 12px; color: var(--color-gold); text-transform: uppercase; letter-spacing:0.06em; margin-bottom:12px;">Scheme Description</h4>
            <div style="display:grid; grid-template-columns: 2fr 1fr; gap:16px; font-size:13.5px; background:var(--color-primary-dark); padding:16px 20px; border-radius:8px; border:1px solid var(--color-border);">
              <div>
                <strong><?= h($payment['scheme_name']) ?></strong>
                <div style="font-size:11px; color:var(--color-text-secondary); margin-top:4px;">Monthly Installment: Month <?= $payment['month_number'] ?></div>
              </div>
              <div style="text-align:right; font-family:var(--font-mono); font-weight:600;">
                <?= format_currency($payment['amount']) ?>
              </div>
            </div>
          </div>

          <!-- Payment Method & Details -->
          <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; font-size:13.5px; border-top: 1px solid var(--color-border); padding-top:20px;">
            <div>
              <span class="text-muted" style="font-size:11px; display:block;">Payment Method</span>
              <strong style="text-transform:uppercase; font-size:12.5px;"><?= h($payment['payment_method']) ?></strong>
              <?php if ($payment['transaction_ref']): ?>
                <div style="font-size:11px; color:var(--color-text-secondary); margin-top:4px; font-family:var(--font-mono);">Txn ID: <?= h($payment['transaction_ref']) ?></div>
              <?php endif; ?>
            </div>
            <div style="text-align:right;">
              <span class="text-muted" style="font-size:11px; display:block;">Collected By</span>
              <strong><?= h($payment['collector_name'] ?? 'Authorized Agent') ?></strong>
            </div>
          </div>

          <!-- Grand Total Box -->
          <div class="receipt-total" style="background: rgba(255,215,0,0.06); border: 1px dashed var(--color-gold); border-radius:10px; padding:20px; text-align:center; margin-top:12px;">
            <span style="font-size:11px; color:var(--color-text-secondary); text-transform:uppercase; letter-spacing:0.08em; display:block;">Amount Received</span>
            <span class="receipt-total-value" style="font-family:var(--font-mono); font-size:32px; font-weight:700; color:var(--color-gold); display:block; margin-top:4px;">
              <?= format_currency($payment['amount']) ?>
            </span>
            <span style="font-size:11px; color:var(--color-success); font-weight:600; display:block; margin-top:4px;"><i class="ti ti-circle-check"></i> TRANSACTION SUCCESSFUL</span>
          </div>

        </div><!-- /.receipt-body -->

        <!-- Footer -->
        <div style="background:var(--color-primary-dark); padding:16px; text-align:center; border-top:1px solid var(--color-border); font-size:11.5px; color:var(--color-text-secondary);">
          Thank you for saving with ANII Gold Scheme. For any queries, email support@anii.com.
        </div>

      </div><!-- /.receipt-card -->

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
</body>
</html>
