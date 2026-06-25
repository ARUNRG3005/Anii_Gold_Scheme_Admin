<?php
/**
 * ANII Admin Dashboard — Schemes API (CRUD)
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
      $stmt = $pdo->prepare("SELECT * FROM schemes WHERE id = ?");
      $stmt->execute([$id]);
      $scheme = $stmt->fetch();
      if (!$scheme) send_json(false, 'Scheme not found', null, 404);
      send_json(true, 'OK', $scheme);
    }

    $stmt = $pdo->query("SELECT * FROM schemes ORDER BY is_active DESC, created_at DESC");
    send_json(true, 'OK', $stmt->fetchAll());

  // ── POST: Create Scheme ────────────────────────────────────────────────────
  case 'POST':
    require_permission('manager');
    if (!verify_csrf($_POST['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);

    $name     = sanitize($_POST['scheme_name'] ?? '');
    $duration = (int)($_POST['duration_months'] ?? 0);
    $amount   = (float)($_POST['monthly_amount'] ?? 0.0);
    $bonus    = (int)($_POST['bonus_month'] ?? 0);
    $desc     = sanitize($_POST['description'] ?? '');

    if (strlen($name) < 2) send_json(false, 'Scheme Name is required.');
    if ($duration <= 0)    send_json(false, 'Duration must be greater than 0.');
    if ($amount <= 0.0)    send_json(false, 'Monthly amount must be greater than 0.');

    $stmt = $pdo->prepare("
      INSERT INTO schemes (scheme_name, duration_months, monthly_amount, bonus_month, description, is_active)
      VALUES (?, ?, ?, ?, ?, 1)
    ");
    $stmt->execute([$name, $duration, $amount, $bonus, $desc]);
    $new_id = (int)$pdo->lastInsertId();

    log_audit($_SESSION['admin_id'], 'create_scheme', 'schemes', $new_id, null, [
      'scheme_name' => $name, 'duration_months' => $duration, 'monthly_amount' => $amount, 'bonus_month' => $bonus
    ]);

    send_json(true, 'Scheme created successfully.', ['id' => $new_id]);

  // ── PUT: Update Scheme ─────────────────────────────────────────────────────
  case 'PUT':
    require_permission('manager');
    parse_str(file_get_contents('php://input'), $input);
    if (!verify_csrf($input['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);
    if (!$id) send_json(false, 'Scheme ID is required.');

    // Only allow editing active status, name, and description.
    // Changing duration/amount for an active scheme with existing subscribers is prohibited to maintain ledger integrity.
    $name   = sanitize($input['scheme_name'] ?? '');
    $desc   = sanitize($input['description'] ?? '');
    $active = isset($input['is_active']) ? (int)$input['is_active'] : null;

    $stmt = $pdo->prepare("SELECT * FROM schemes WHERE id = ?");
    $stmt->execute([$id]);
    $old = $stmt->fetch();
    if (!$old) send_json(false, 'Scheme not found.', null, 404);

    $sets = []; $params = [];

    if (!empty($name)) {
      $sets[] = 'scheme_name = ?';
      $params[] = $name;
    }
    if (isset($input['description'])) {
      $sets[] = 'description = ?';
      $params[] = $desc;
    }
    if ($active !== null) {
      $sets[] = 'is_active = ?';
      $params[] = $active;
    }

    if (empty($sets)) send_json(false, 'No fields to update.');

    $params[] = $id;
    $stmt = $pdo->prepare("UPDATE schemes SET " . implode(', ', $sets) . " WHERE id = ?");
    $stmt->execute($params);

    log_audit($_SESSION['admin_id'], 'update_scheme', 'schemes', $id, $old, $input);
    send_json(true, 'Scheme updated successfully.');

  // ── DELETE: Soft delete (or toggle is_active = 0) ──────────────────────────
  case 'DELETE':
    require_permission('manager');
    if (!$id) send_json(false, 'Scheme ID is required.');

    // Check if there are active subscribers to this scheme
    $check = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE scheme_id = ? AND status = 'active'");
    $check->execute([$id]);
    if ($check->fetchColumn() > 0) {
      send_json(false, 'This scheme cannot be deactivated because it has active subscribers.');
    }

    $stmt = $pdo->prepare("UPDATE schemes SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);

    log_audit($_SESSION['admin_id'], 'deactivate_scheme', 'schemes', $id);
    send_json(true, 'Scheme deactivated successfully.');

  default:
    send_json(false, 'Method not allowed', null, 405);
}
