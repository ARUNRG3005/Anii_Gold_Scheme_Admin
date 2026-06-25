<?php
/**
 * ANII Admin Dashboard — Subscriptions API (CRUD + Installment Generator)
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? 0);

switch ($method) {

  // ── GET: Single or List ────────────────────────────────────────────────────
  case 'GET':
    if ($id > 0) {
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
      if (!$sub) send_json(false, 'Subscription not found', null, 404);
      send_json(true, 'OK', $sub);
    }

    // List all
    $stmt = $pdo->query("
      SELECT s.*, c.full_name AS customer_name, sc.scheme_name, sc.monthly_amount
      FROM subscriptions s
      JOIN customers c ON s.customer_id = c.id
      JOIN schemes sc  ON s.scheme_id = sc.id
      ORDER BY s.created_at DESC
    ");
    send_json(true, 'OK', $stmt->fetchAll());

  // ── POST: Create Subscription + Installment Scheduler ──────────────────────
  case 'POST':
    if (!verify_csrf($_POST['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);

    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $scheme_id   = (int)($_POST['scheme_id']   ?? 0);
    $start_date  = $_POST['start_date']         ?? '';
    $auto_renew  = isset($_POST['auto_renew']) ? 1 : 0;
    $notes       = sanitize($_POST['notes']     ?? '');

    // Validation
    if ($customer_id <= 0) send_json(false, 'Please select a valid customer.');
    if ($scheme_id <= 0)   send_json(false, 'Please select a valid scheme.');
    if (empty($start_date)) send_json(false, 'Please select a start date.');

    // Fetch scheme details
    $stmt = $pdo->prepare("SELECT duration_months, monthly_amount, scheme_name FROM schemes WHERE id = ? AND is_active = 1");
    $stmt->execute([$scheme_id]);
    $scheme = $stmt->fetch();
    if (!$scheme) send_json(false, 'Selected scheme is inactive or does not exist.');

    // Calculate end date: start_date + N months
    $start_dt = new DateTime($start_date);
    $end_dt   = clone $start_dt;
    $months   = (int)$scheme['duration_months'];
    $end_dt->modify("+" . $months . " months");
    $end_date = $end_dt->format('Y-m-d');

    $pdo->beginTransaction();
    try {
      // 1. Insert Subscription
      $ins = $pdo->prepare("
        INSERT INTO subscriptions (customer_id, scheme_id, start_date, end_date, status, auto_renew, notes)
        VALUES (?, ?, ?, ?, 'active', ?, ?)
      ");
      $ins->execute([$customer_id, $scheme_id, $start_date, $end_date, $auto_renew, $notes]);
      $sub_id = (int)$pdo->lastInsertId();

      // 2. Automatically Generate All Installments in Payments Table (GAP 5)
      $pay_stmt = $pdo->prepare("
        INSERT INTO payments (subscription_id, customer_id, amount, due_date, status, month_number)
        VALUES (?, ?, ?, ?, 'pending', ?)
      ");

      for ($i = 1; $i <= $months; $i++) {
        // Calculate due date for installment i
        $due_dt = clone $start_dt;
        if ($i > 1) {
          $due_dt->modify("+" . ($i - 1) . " months");
        }
        $pay_stmt->execute([
          $sub_id,
          $customer_id,
          $scheme['monthly_amount'],
          $due_dt->format('Y-m-d'),
          $i
        ]);
      }

      // Audit Log
      log_audit($_SESSION['admin_id'], 'create_subscription', 'subscriptions', $sub_id, null, [
        'customer_id' => $customer_id,
        'scheme_id'   => $scheme_id,
        'start_date'  => $start_date,
        'end_date'    => $end_date,
        'auto_renew'  => $auto_renew,
      ]);

      $pdo->commit();
      send_json(true, 'Subscription activated & installments scheduled successfully.', ['id' => $sub_id]);

    } catch (Exception $e) {
      $pdo->rollBack();
      error_log('Subscription error: ' . $e->getMessage());
      send_json(false, 'Failed to create subscription: ' . $e->getMessage());
    }

  // ── PUT: Update Status or Auto Renew ───────────────────────────────────────
  case 'PUT':
    parse_str(file_get_contents('php://input'), $input);
    if (!verify_csrf($input['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);
    if (!$id) send_json(false, 'Subscription ID required.');

    $status     = $input['status']     ?? null;
    $auto_renew = isset($input['auto_renew']) ? (int)$input['auto_renew'] : null;

    $sets = []; $params = [];
    if ($status !== null) {
      if (!in_array($status, ['active','completed','cancelled','paused'])) {
        send_json(false, 'Invalid status.');
      }
      $sets[]   = 'status = ?';
      $params[] = $status;
    }
    if ($auto_renew !== null) {
      $sets[]   = 'auto_renew = ?';
      $params[] = $auto_renew;
    }

    if (empty($sets)) send_json(false, 'No fields to update.');

    $params[] = $id;
    $stmt = $pdo->prepare("UPDATE subscriptions SET " . implode(', ', $sets) . " WHERE id = ?");
    $stmt->execute($params);

    log_audit($_SESSION['admin_id'], 'update_subscription', 'subscriptions', $id);
    send_json(true, 'Subscription updated successfully.');

  default:
    send_json(false, 'Method not allowed', null, 405);
}
