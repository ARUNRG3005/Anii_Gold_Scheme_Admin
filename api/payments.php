<?php
/**
 * ANII Admin Dashboard — Payments API (Collection & List)
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

switch ($method) {

  // ── GET: Single or List ────────────────────────────────────────────────────
  case 'GET':
    if ($id > 0) {
      $stmt = $pdo->prepare("
        SELECT p.*, c.full_name AS customer_name, c.email AS customer_email,
               sc.scheme_name, sub.id AS subscription_id
        FROM payments p
        JOIN customers c ON p.customer_id = c.id
        JOIN subscriptions sub ON p.subscription_id = sub.id
        JOIN schemes sc ON sub.scheme_id = sc.id
        WHERE p.id = ?
      ");
      $stmt->execute([$id]);
      $payment = $stmt->fetch();
      if (!$payment) send_json(false, 'Payment record not found', null, 404);
      send_json(true, 'OK', $payment);
    }

    // List payments with optional filters
    $where  = ['1=1'];
    $params = [];

    if (!empty($_GET['status'])) {
      $where[]  = 'p.status = ?';
      $params[] = $_GET['status'];
    }
    if (!empty($_GET['method'])) {
      $where[]  = 'p.payment_method = ?';
      $params[] = $_GET['method'];
    }

    $sql = "
      SELECT p.*, c.full_name AS customer_name, sc.scheme_name
      FROM payments p
      JOIN customers c ON p.customer_id = c.id
      JOIN subscriptions sub ON p.subscription_id = sub.id
      JOIN schemes sc ON sub.scheme_id = sc.id
      WHERE " . implode(' AND ', $where) . "
      ORDER BY p.due_date DESC, p.id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    send_json(true, 'OK', $stmt->fetchAll());

  // ── POST: Record Payment Collection ────────────────────────────────────────
  case 'POST':
    if (!verify_csrf($_POST['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);
    if (!$id) send_json(false, 'Payment ID is required.');

    $method = $_POST['payment_method'] ?? '';
    $ref    = sanitize($_POST['transaction_ref'] ?? '');
    $notes  = sanitize($_POST['remarks'] ?? '');

    // Validate payment method
    $valid_methods = ['cash', 'UPI', 'bank_transfer', 'card', 'wallet'];
    if (!in_array($method, $valid_methods, true)) {
        send_json(false, 'Please select a valid payment method.');
    }

    // Fetch existing payment record
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$id]);
    $payment = $stmt->fetch();

    if (!$payment) {
        send_json(false, 'Payment record not found.', null, 404);
    }
    if ($payment['status'] === 'paid') {
        send_json(false, 'This installment has already been paid.');
    }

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
        send_json(true, 'Payment recorded successfully.', ['id' => $id]);

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Collect payment error: ' . $e->getMessage());
        send_json(false, 'Failed to record payment: ' . $e->getMessage());
    }

  default:
    send_json(false, 'Method not allowed', null, 405);
}
