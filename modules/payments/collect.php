<?php
/**
 * ANII Admin Dashboard — Collect Payment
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

// Fetch single payment detail
$stmt = $pdo->prepare("
  SELECT p.*, c.full_name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
         sc.scheme_name, sub.id AS subscription_id
  FROM payments p
  JOIN customers c ON p.customer_id = c.id
  JOIN subscriptions sub ON p.subscription_id = sub.id
  JOIN schemes sc ON sub.scheme_id = sc.id
  WHERE p.id = ?
");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: ' . BASE_URL . '/modules/payments/list.php');
    exit;
}

if ($payment['status'] === 'paid') {
    header('Location: ' . BASE_URL . '/modules/payments/receipt.php?id=' . $id);
    exit;
}

$page_title  = 'Collect Installment';
$active_page = 'payments';

$error   = '';
$success = '';

// Handle Collection Form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token. Please try again.';
    } else {
        $method = $_POST['payment_method'] ?? '';
        $ref    = sanitize($_POST['transaction_ref'] ?? '');
        $notes  = sanitize($_POST['remarks'] ?? '');

        // Validate method
        $valid_methods = ['cash', 'UPI', 'bank_transfer', 'card', 'wallet'];
        if (!in_array($method, $valid_methods, true)) {
            $error = 'Please select a valid payment method.';
        } else {
            $pdo->beginTransaction();
            try {
                // Update payment record
                $upd = $pdo->prepare("
                    UPDATE payments
                    SET status = 'paid', paid_at = NOW(), payment_method = ?,
                        transaction_ref = ?, collected_by = ?, remarks = ?
                    WHERE id = ?
                ");
                $upd->execute([
                    $method,
                    $ref ?: null,
                    $_SESSION['admin_id'],
                    $notes ?: null,
                    $id
                ]);

                // Audit Log
                log_audit($_SESSION['admin_id'], 'collect_payment', 'payments', $id,
                          ['status' => $payment['status']],
                          ['status' => 'paid', 'payment_method' => $method, 'transaction_ref' => $ref]);

                $pdo->commit();
                $success = 'Payment collected successfully.';

                // Redirect to receipt
                header('Location: ' . BASE_URL . '/modules/payments/receipt.php?id=' . $id . '&collected=true');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to record payment: ' . $e->getMessage();
            }
        }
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

      <!-- Breadcrumbs -->
      <div class="page-header">
        <div class="page-header-left">
          <div class="breadcrumbs" style="font-size:12px; margin-bottom:6px; color:var(--color-text-secondary);">
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a> &gt;
            <a href="<?= BASE_URL ?>/modules/payments/list.php">Payments</a> &gt;
            <span>Collect</span>
          </div>
          <h1 class="page-title"><i class="ti ti-cash-banknote"></i> Collect Installment</h1>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/modules/subscriptions/view.php?id=<?= $payment['subscription_id'] ?>" class="btn btn-outline btn-sm">
            <i class="ti ti-arrow-left"></i> View Subscription
          </a>
        </div>
      </div>

      <!-- Error alert -->
      <?php if ($error): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:20px;">
          <i class="ti ti-alert-circle"></i> <?= h($error) ?>
        </div>
      <?php endif; ?>

      <div class="profile-layout" style="display:grid; grid-template-columns: 1fr 400px; gap: 24px; align-items: start; max-width:1100px; margin:0 auto;">

        <!-- Left Column: Payment Collection Form -->
        <div class="card">
          <div class="card-header">
            <span class="card-title">Collection Processing</span>
          </div>
          <div class="card-body" style="padding:28px;">
            <form method="POST" action="" id="collectForm">
              <?= csrf_field() ?>

              <!-- Payment Method Grid Selector -->
              <div class="form-group">
                <label class="form-label">Payment Method *</label>
                <div class="payment-method-grid">
                  <div class="payment-method-option">
                    <input type="radio" name="payment_method" id="pay_upi" value="UPI" checked>
                    <label class="payment-method-label" for="pay_upi">
                      <i class="ti ti-device-mobile-message"></i>
                      <span>UPI / QR</span>
                    </label>
                  </div>

                  <div class="payment-method-option">
                    <input type="radio" name="payment_method" id="pay_cash" value="cash">
                    <label class="payment-method-label" for="pay_cash">
                      <i class="ti ti-coins"></i>
                      <span>Cash Pay</span>
                    </label>
                  </div>

                  <div class="payment-method-option">
                    <input type="radio" name="payment_method" id="pay_bank" value="bank_transfer">
                    <label class="payment-method-label" for="pay_bank">
                      <i class="ti ti-building-bank"></i>
                      <span>Bank NEFT</span>
                    </label>
                  </div>

                  <div class="payment-method-option">
                    <input type="radio" name="payment_method" id="pay_card" value="card">
                    <label class="payment-method-label" for="pay_card">
                      <i class="ti ti-credit-card"></i>
                      <span>Debit/Credit</span>
                    </label>
                  </div>

                  <div class="payment-method-option">
                    <input type="radio" name="payment_method" id="pay_wallet" value="wallet">
                    <label class="payment-method-label" for="pay_wallet">
                      <i class="ti ti-wallet"></i>
                      <span>Wallet</span>
                    </label>
                  </div>
                </div>
              </div>

              <!-- Transaction Reference -->
              <div class="form-group" style="margin-top:20px;">
                <label class="form-label" for="transaction_ref">Transaction / Reference ID (Optional)</label>
                <div class="input-group">
                  <i class="ti ti-hash input-group-icon"></i>
                  <input type="text" id="transaction_ref" name="transaction_ref" class="form-control" placeholder="e.g. UPI Ref Number, Bank Txn ID">
                </div>
              </div>

              <!-- Remarks -->
              <div class="form-group">
                <label class="form-label" for="remarks">Collection Notes / Remarks</label>
                <textarea id="remarks" name="remarks" class="form-control" rows="3" placeholder="Add any collection remarks..."></textarea>
              </div>

              <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:32px;">
                <a href="<?= BASE_URL ?>/modules/subscriptions/view.php?id=<?= $payment['subscription_id'] ?>" class="btn btn-outline">Cancel</a>
                <button type="submit" name="collect" class="btn btn-gold" id="collectBtn">
                  <span class="btn-spinner"></span>
                  <span class="btn-text"><i class="ti ti-cash"></i> Record Payment</span>
                </button>
              </div>

            </form>
          </div>
        </div>

        <!-- Right Column: Summary Box -->
        <div class="card" style="padding:24px;">
          <h3 style="font-family:var(--font-display); font-size:16px; color:var(--color-gold); margin-bottom:18px; font-weight:600;"><i class="ti ti-receipt"></i> Installment Details</h3>
          
          <div style="display:flex; flex-direction:column; gap:16px; font-size:13.5px;">
            <div class="info-row">
              <span class="info-key">Customer</span>
              <span class="info-val" style="font-family:inherit; font-weight:600;"><?= h($payment['customer_name']) ?></span>
            </div>
            <div class="info-row">
              <span class="info-key">Scheme Plan</span>
              <span class="info-val" style="font-family:inherit;"><?= h($payment['scheme_name']) ?></span>
            </div>
            <div class="info-row">
              <span class="info-key">Installment Month</span>
              <span class="info-val text-mono">Month <?= $payment['month_number'] ?></span>
            </div>
            <div class="info-row">
              <span class="info-key">Due Date</span>
              <span class="info-val text-mono text-warning"><?= format_date($payment['due_date']) ?></span>
            </div>
            <hr style="border:none; border-bottom:1px solid var(--color-border); margin:4px 0;">
            <div class="info-row" style="border:none;">
              <span class="info-key" style="font-size:14px; font-weight:700;">Amount Due</span>
              <span class="info-val cell-amount" style="font-size:22px; font-weight:700; color:var(--color-gold);"><?= format_currency($payment['amount']) ?></span>
            </div>
          </div>
        </div>

      </div><!-- /.profile-layout -->

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script>
  document.getElementById('collectForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('collectBtn');
    btn.classList.add('loading');
    btn.disabled = true;
  });
</script>
</body>
</html>
