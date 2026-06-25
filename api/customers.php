<?php
/**
 * ANII Admin Dashboard — Customers API (Full CRUD)
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? 0);

switch ($method) {

  // ── GET: List or Single ────────────────────────────────────────────────────
  case 'GET':
    if ($id > 0) {
      // Single customer with subscription count
      $stmt = $pdo->prepare("
        SELECT c.*,
          (SELECT COUNT(*) FROM subscriptions s WHERE s.customer_id = c.id AND s.status='active') AS active_subscriptions
        FROM customers c WHERE c.id = ?
      ");
      $stmt->execute([$id]);
      $customer = $stmt->fetch();
      if (!$customer) send_json(false, 'Customer not found', null, 404);
      send_json(true, 'OK', $customer);
    }

    // List with filters
    $where  = ['1=1'];
    $params = [];

    if (!empty($_GET['kyc_status'])) {
      $where[]  = 'c.kyc_status = ?';
      $params[] = $_GET['kyc_status'];
    }
    if (isset($_GET['is_active']) && $_GET['is_active'] !== '') {
      $where[]  = 'c.is_active = ?';
      $params[] = (int)$_GET['is_active'];
    }
    if (!empty($_GET['search'])) {
      $where[]  = '(c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
      $s = '%' . $_GET['search'] . '%';
      $params[] = $s; $params[] = $s; $params[] = $s;
    }
    if (!empty($_GET['date_from'])) {
      $where[]  = 'c.joined_at >= ?';
      $params[] = $_GET['date_from'];
    }
    if (!empty($_GET['date_to'])) {
      $where[]  = 'c.joined_at <= ?';
      $params[] = $_GET['date_to'] . ' 23:59:59';
    }

    $sql = "
      SELECT c.*,
        (SELECT COUNT(*) FROM subscriptions s WHERE s.customer_id = c.id AND s.status='active') AS active_subscriptions
      FROM customers c
      WHERE " . implode(' AND ', $where) . "
      ORDER BY c.joined_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    send_json(true, 'OK', $stmt->fetchAll());

  // ── POST: Create ───────────────────────────────────────────────────────────
  case 'POST':
    if (!verify_csrf($_POST['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);

    $data = [
      'full_name'       => sanitize($_POST['full_name']       ?? ''),
      'email'           => trim($_POST['email']               ?? ''),
      'phone'           => sanitize($_POST['phone']           ?? ''),
      'dob'             => $_POST['dob']                      ?? null,
      'address'         => sanitize($_POST['address']         ?? ''),
      'id_proof_type'   => $_POST['id_proof_type']            ?? null,
      'id_proof_number' => sanitize($_POST['id_proof_number'] ?? ''),
      'kyc_status'      => $_POST['kyc_status']               ?? 'pending',
    ];

    // Validate
    if (strlen($data['full_name']) < 2) send_json(false, 'Full name is required (min 2 chars).');
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) send_json(false, 'Invalid email address.');

    // Check email uniqueness
    $check = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
    $check->execute([$data['email']]);
    if ($check->fetch()) send_json(false, 'Email already exists.');

    // Handle photo upload
    $photo_path = null;
    if (!empty($_FILES['profile_photo']['name'])) {
      try {
        $photo_path = secure_upload($_FILES['profile_photo'], ALLOWED_IMAGE_MIMES, 'customer_photos');
      } catch (Exception $e) {
        send_json(false, 'Photo upload failed: ' . $e->getMessage());
      }
    }

    // Handle ID doc upload
    $id_doc_path = null;
    if (!empty($_FILES['id_document']['name'])) {
      try {
        $id_doc_path = secure_upload($_FILES['id_document'], ALLOWED_DOC_MIMES, 'id_docs');
      } catch (Exception $e) {
        send_json(false, 'Document upload failed: ' . $e->getMessage());
      }
    }

    $stmt = $pdo->prepare("
      INSERT INTO customers (full_name, email, phone, dob, address, id_proof_type, id_proof_number,
                             kyc_status, photo_path, id_doc_path)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
      $data['full_name'], $data['email'], $data['phone'], $data['dob'] ?: null,
      $data['address'], $data['id_proof_type'] ?: null, $data['id_proof_number'],
      $data['kyc_status'], $photo_path, $id_doc_path,
    ]);

    $new_id = (int)$pdo->lastInsertId();
    log_audit($_SESSION['admin_id'], 'create_customer', 'customers', $new_id, null, $data);
    send_json(true, 'Customer created successfully.', ['id' => $new_id]);

  // ── PUT: Update ────────────────────────────────────────────────────────────
  case 'PUT':
    parse_str(file_get_contents('php://input'), $input);
    if (!verify_csrf($input['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);
    if (!$id) send_json(false, 'Customer ID required.');

    $allowed_fields = ['full_name','phone','dob','address','id_proof_type','id_proof_number','kyc_status','is_active'];
    $sets = []; $params = [];

    foreach ($allowed_fields as $f) {
      if (isset($input[$f])) {
        $sets[]   = "`{$f}` = ?";
        $params[] = sanitize($input[$f]);
      }
    }

    if (empty($sets)) send_json(false, 'No fields to update.');

    $params[] = $id;
    $stmt = $pdo->prepare("UPDATE customers SET " . implode(', ', $sets) . " WHERE id = ?");
    $stmt->execute($params);

    log_audit($_SESSION['admin_id'], 'update_customer', 'customers', $id);
    send_json(true, 'Customer updated successfully.');

  // ── DELETE: Soft delete ────────────────────────────────────────────────────
  case 'DELETE':
    require_permission('manager');
    if (!$id) send_json(false, 'Customer ID required.');

    $stmt = $pdo->prepare("UPDATE customers SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);

    log_audit($_SESSION['admin_id'], 'delete_customer', 'customers', $id);
    send_json(true, 'Customer deactivated successfully.');

  default:
    send_json(false, 'Method not allowed', null, 405);
}
