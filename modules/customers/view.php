<?php
/**
 * ANII Admin Dashboard — View Customer Details
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/modules/customers/list.php');
    exit;
}

// Fetch Customer
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: ' . BASE_URL . '/modules/customers/list.php');
    exit;
}

$page_title  = 'Customer: ' . $customer['full_name'];
$active_page = 'customers';

// Fetch Subscriptions
$stmt = $pdo->prepare("
  SELECT s.*, sc.scheme_name, sc.monthly_amount, sc.duration_months
  FROM subscriptions s
  JOIN schemes sc ON s.scheme_id = sc.id
  WHERE s.customer_id = ?
  ORDER BY s.created_at DESC
");
$stmt->execute([$id]);
$subscriptions = $stmt->fetchAll();

// Fetch Payments
$stmt = $pdo->prepare("
  SELECT p.*, s.scheme_name, a.name AS collector_name
  FROM payments p
  JOIN subscriptions sub ON p.subscription_id = sub.id
  JOIN schemes s ON sub.scheme_id = s.id
  LEFT JOIN admins a ON p.collected_by = a.id
  WHERE p.customer_id = ?
  ORDER BY p.due_date DESC, p.id DESC
");
$stmt->execute([$id]);
$payments = $stmt->fetchAll();

// Fetch Audit Logs for this customer
$stmt = $pdo->prepare("
  SELECT al.*, a.name AS admin_name
  FROM audit_log al
  LEFT JOIN admins a ON al.admin_id = a.id
  WHERE al.module = 'customers' AND al.record_id = ?
  ORDER BY al.created_at DESC
");
$stmt->execute([$id]);
$audit_logs = $stmt->fetchAll();

// Avatar fallback
$avatar_src = $customer['photo_path']
    ? BASE_URL . '/uploads/serve.php?file=' . urlencode($customer['photo_path'])
    : null;
$initials = strtoupper(substr($customer['full_name'], 0, 2));

// Handle KYC updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_kyc'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $msg = ['error' => 'Invalid request.'];
    } else {
        $status = $_POST['kyc_status'] ?? '';
        if (in_array($status, ['verified', 'rejected', 'pending'])) {
            $old_status = $customer['kyc_status'];
            $upd = $pdo->prepare("UPDATE customers SET kyc_status = ? WHERE id = ?");
            $upd->execute([$status, $id]);

            log_audit($_SESSION['admin_id'], 'kyc_update', 'customers', $id,
                      ['kyc_status' => $old_status], ['kyc_status' => $status]);

            // Reload customer info
            $customer['kyc_status'] = $status;
            $success_msg = "KYC status updated to " . ucfirst($status) . ".";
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

      <!-- Breadcrumbs / Top Actions -->
      <div class="page-header">
        <div class="page-header-left">
          <div class="breadcrumbs" style="font-size:12px; margin-bottom:6px; color:var(--color-text-secondary);">
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a> &gt;
            <a href="<?= BASE_URL ?>/modules/customers/list.php">Customers</a> &gt;
            <span><?= h($customer['full_name']) ?></span>
          </div>
          <h1 class="page-title"><i class="ti ti-user"></i> Customer Details</h1>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/modules/customers/edit.php?id=<?= $customer['id'] ?>" class="btn btn-gold btn-sm">
            <i class="ti ti-pencil"></i> Edit Profile
          </a>
          <a href="<?= BASE_URL ?>/modules/customers/list.php" class="btn btn-outline btn-sm">
            <i class="ti ti-arrow-left"></i> Back to List
          </a>
        </div>
      </div>

      <!-- Alerts -->
      <?php if (isset($success_msg)): ?>
        <div class="alert alert-success" role="alert" style="margin-bottom:20px;">
          <i class="ti ti-circle-check"></i> <?= h($success_msg) ?>
        </div>
      <?php endif; ?>

      <div class="profile-layout" style="display:grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start;">

        <!-- Left Column: Quick Profile Card -->
        <div style="display:flex; flex-direction:column; gap:20px;">
          <div class="card" style="text-align:center; padding: 24px;">
            <div style="position:relative; display:inline-block; margin: 0 auto 16px;">
              <?php if ($avatar_src): ?>
                <img src="<?= h($avatar_src) ?>" alt="Avatar" style="width:110px; height:110px; border-radius:50%; object-fit:cover; border:3px solid var(--color-gold);">
              <?php else: ?>
                <div class="table-avatar-placeholder" style="width:110px; height:110px; border-radius:50%; font-size:32px; margin:0 auto; display:flex; align-items:center; justify-content:center; background:var(--color-primary-light); color:var(--color-gold); border:3px solid var(--color-border);"><?= h($initials) ?></div>
              <?php endif; ?>
            </div>

            <h2 style="font-family:var(--font-display); font-size:20px; color:var(--color-text-primary); margin-bottom:4px; font-weight:600;"><?= h($customer['full_name']) ?></h2>
            <p class="text-mono text-muted" style="font-size:11px; margin-bottom:14px;">Customer ID: #<?= str_pad($customer['id'], 5, '0', STR_PAD_LEFT) ?></p>

            <div style="margin-bottom:16px;">
              <?= status_badge($customer['kyc_status']) ?>
              <?= status_badge($customer['is_active'] ? 'active' : 'inactive') ?>
            </div>

            <hr style="border:none; border-bottom:1px solid var(--color-border); margin:16px 0;">

            <div style="text-align:left; display:flex; flex-direction:column; gap:12px; font-size:13.5px;">
              <div>
                <span class="text-muted" style="display:block; font-size:11px; text-transform:uppercase;">Email</span>
                <span class="text-mono"><?= h($customer['email']) ?></span>
              </div>
              <div>
                <span class="text-muted" style="display:block; font-size:11px; text-transform:uppercase;">Phone</span>
                <span class="text-mono"><?= h($customer['phone'] ?? '—') ?></span>
              </div>
              <div>
                <span class="text-muted" style="display:block; font-size:11px; text-transform:uppercase;">Joined On</span>
                <span><?= format_date($customer['joined_at']) ?></span>
              </div>
            </div>
          </div>

          <!-- KYC Verification Box -->
          <div class="card" style="padding: 20px;">
            <h3 class="card-title" style="font-size:14px; margin-bottom:12px;"><i class="ti ti-shield-check"></i> KYC Administration</h3>
            <form method="POST" action="">
              <?= csrf_field() ?>
              <input type="hidden" name="action_kyc" value="1">
              <div class="form-group">
                <label class="form-label" style="font-size:12px;">KYC Status</label>
                <select name="kyc_status" class="form-control" style="font-size:13px; padding:6px 10px;">
                  <option value="pending"  <?= $customer['kyc_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                  <option value="verified" <?= $customer['kyc_status'] === 'verified' ? 'selected' : '' ?>>Verified</option>
                  <option value="rejected" <?= $customer['kyc_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
              </div>
              <button type="submit" class="btn btn-gold btn-sm" style="width:100%; margin-top:8px;">
                Update KYC Status
              </button>
            </form>
          </div>
        </div>

        <!-- Right Column: Tabs (Details, Subscriptions, Payments, Audit Log) -->
        <div class="card" style="min-height:500px;">
          <div class="tab-header" style="display:flex; border-bottom:1px solid var(--color-border); padding:0 20px;">
            <button class="tab-btn active" id="tab-btn-details" onclick="switchTab('tab-btn-details', 'pane-details')">Personal Info</button>
            <button class="tab-btn" id="tab-btn-subs" onclick="switchTab('tab-btn-subs', 'pane-subs')">Subscriptions (<?= count($subscriptions) ?>)</button>
            <button class="tab-btn" id="tab-btn-payments" onclick="switchTab('tab-btn-payments', 'pane-payments')">Payments (<?= count($payments) ?>)</button>
            <button class="tab-btn" id="tab-btn-audit" onclick="switchTab('tab-btn-audit', 'pane-audit')">Audit Logs</button>
          </div>

          <div class="card-body" style="padding: 24px;">

            <!-- TAB 1: Personal Info -->
            <div class="tab-pane active" id="pane-details">
              <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px;">
                <div class="info-row"><span class="info-key">Full Name</span><span class="info-val"><?= h($customer['full_name']) ?></span></div>
                <div class="info-row"><span class="info-key">Date of Birth</span><span class="info-val"><?= format_date($customer['dob']) ?></span></div>
                <div class="info-row"><span class="info-key">Email</span><span class="info-val"><?= h($customer['email']) ?></span></div>
                <div class="info-row"><span class="info-key">Phone</span><span class="info-val"><?= h($customer['phone'] ?? '—') ?></span></div>
                <div class="info-row"><span class="info-key">ID Proof Type</span><span class="info-val"><?= h($customer['id_proof_type'] ?? '—') ?></span></div>
                <div class="info-row"><span class="info-key">ID Proof Number</span><span class="info-val"><?= h($customer['id_proof_number'] ?? '—') ?></span></div>
              </div>
              <div class="form-group">
                <label class="form-label" style="text-transform:uppercase; font-size:11px; letter-spacing:0.05em;">Address</label>
                <div style="background:var(--color-primary-dark); padding:12px 16px; border-radius:8px; border:1px solid var(--color-border); font-size:13.5px; line-height:1.5;">
                  <?= nl2br(h($customer['address'] ?? 'No address provided')) ?>
                </div>
              </div>

              <!-- Secure ID document view section -->
              <div style="margin-top:24px;">
                <label class="form-label" style="text-transform:uppercase; font-size:11px; letter-spacing:0.05em;">ID Document Proof</label>
                <?php if ($customer['id_doc_path']): ?>
                  <?php $doc_url = BASE_URL . '/uploads/serve.php?file=' . urlencode($customer['id_doc_path']); ?>
                  <div style="display:flex; align-items:center; gap:16px; margin-top:8px; padding:12px; background:var(--color-primary-dark); border-radius:8px; border:1px solid var(--color-border);">
                    <div style="font-size:24px; color:var(--color-gold);"><i class="ti ti-file-text"></i></div>
                    <div style="flex-grow:1;">
                      <span style="font-size:13px; font-weight:600; display:block;"><?= basename($customer['id_doc_path']) ?></span>
                      <span class="text-muted" style="font-size:11px;">Verification Document</span>
                    </div>
                    <a href="<?= $doc_url ?>" target="_blank" class="btn btn-outline btn-sm">
                      <i class="ti ti-external-link"></i> View Document
                    </a>
                  </div>
                <?php else: ?>
                  <div class="text-muted" style="font-size:12.5px; font-style:italic; margin-top:8px;">No ID document uploaded.</div>
                <?php endif; ?>
              </div>
            </div>

            <!-- TAB 2: Subscriptions -->
            <div class="tab-pane" id="pane-subs">
              <div class="table-wrapper">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>Scheme Name</th>
                      <th>Monthly Amt</th>
                      <th>Duration</th>
                      <th>Start Date</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($subscriptions)): ?>
                      <tr><td colspan="6" class="dataTables_empty">No subscriptions found</td></tr>
                    <?php else: ?>
                      <?php foreach ($subscriptions as $sub): ?>
                        <tr>
                          <td><strong><?= h($sub['scheme_name']) ?></strong></td>
                          <td class="cell-amount"><?= format_currency($sub['monthly_amount']) ?></td>
                          <td class="cell-mono"><?= $sub['duration_months'] ?> months</td>
                          <td class="cell-mono"><?= format_date($sub['start_date']) ?></td>
                          <td><?= status_badge($sub['status']) ?></td>
                          <td>
                            <a href="<?= BASE_URL ?>/modules/subscriptions/view.php?id=<?= $sub['id'] ?>" class="table-action-btn" title="View details">
                              <i class="ti ti-eye"></i>
                            </a>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- TAB 3: Payments -->
            <div class="tab-pane" id="pane-payments">
              <div class="table-wrapper">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Scheme / Installment</th>
                      <th>Amount</th>
                      <th>Due Date</th>
                      <th>Paid At</th>
                      <th>Status</th>
                      <th>Collector</th>
                      <th>Receipt</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($payments)): ?>
                      <tr><td colspan="8" class="dataTables_empty">No payments recorded</td></tr>
                    <?php else: ?>
                      <?php foreach ($payments as $p): ?>
                        <tr>
                          <td class="cell-mono">#<?= $p['id'] ?></td>
                          <td>
                            <strong><?= h($p['scheme_name']) ?></strong>
                            <br><span class="text-muted" style="font-size:11px;">Month <?= $p['month_number'] ?></span>
                          </td>
                          <td class="cell-amount"><?= format_currency($p['amount']) ?></td>
                          <td class="cell-mono"><?= format_date($p['due_date']) ?></td>
                          <td class="cell-mono"><?= $p['paid_at'] ? format_datetime($p['paid_at']) : '—' ?></td>
                          <td><?= status_badge($p['status']) ?></td>
                          <td style="font-size:12px;"><?= h($p['collector_name'] ?? '—') ?></td>
                          <td>
                            <?php if ($p['status'] === 'paid'): ?>
                              <a href="<?= BASE_URL ?>/modules/payments/receipt.php?id=<?= $p['id'] ?>" class="table-action-btn" title="View receipt">
                                <i class="ti ti-file-certificate"></i>
                              </a>
                            <?php else: ?>
                              <span class="text-muted">—</span>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- TAB 4: Audit Logs -->
            <div class="tab-pane" id="pane-audit">
              <div class="table-wrapper">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>Timestamp</th>
                      <th>Action</th>
                      <th>Admin</th>
                      <th>IP Address</th>
                      <th>Details</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($audit_logs)): ?>
                      <tr><td colspan="5" class="dataTables_empty">No audit logs found for this customer</td></tr>
                    <?php else: ?>
                      <?php foreach ($audit_logs as $log): ?>
                        <tr>
                          <td class="cell-mono text-muted" style="font-size:12px;"><?= format_datetime($log['created_at']) ?></td>
                          <td><span class="text-mono"><?= h($log['action']) ?></span></td>
                          <td><?= h($log['admin_name'] ?? 'System') ?></td>
                          <td class="cell-mono" style="font-size:12px;"><?= h($log['ip_address']) ?></td>
                          <td style="font-size:12px; max-width:240px; word-wrap:break-word;">
                            <?php
                              $old = json_decode($log['old_value'], true);
                              $new = json_decode($log['new_value'], true);
                              if ($old || $new) {
                                if (isset($new['kyc_status'])) {
                                  echo "KYC updated: " . h($old['kyc_status'] ?? '') . " &rarr; " . h($new['kyc_status']);
                                } else {
                                  echo "Changed fields: " . implode(', ', array_keys($new ?? []));
                                }
                              } else {
                                echo "—";
                              }
                            ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

          </div><!-- /.card-body -->
        </div><!-- /.card -->

      </div><!-- /.profile-layout -->

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
</body>
</html>
