<?php
/**
 * ANII Admin Dashboard — Notifications API
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
$id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

switch ($method) {

  // ── GET: History or Single ─────────────────────────────────────────────────
  case 'GET':
    if ($id > 0) {
      $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ?");
      $stmt->execute([$id]);
      $notif = $stmt->fetch();
      if (!$notif) send_json(false, 'Notification record not found', null, 404);
      send_json(true, 'OK', $notif);
    }

    $stmt = $pdo->query("
      SELECT n.*, a.name AS sender_name,
             CASE
               WHEN n.target_type = 'customer' THEN (SELECT full_name FROM customers WHERE id=n.target_id)
               WHEN n.target_type = 'admin' THEN (SELECT name FROM admins WHERE id=n.target_id)
               ELSE 'All Customers'
             END AS target_name
      FROM notifications n
      LEFT JOIN admins a ON n.created_by = a.id
      ORDER BY n.created_at DESC
    ");
    send_json(true, 'OK', $stmt->fetchAll());

  // ── POST: Send / Schedule Notification ─────────────────────────────────────
  case 'POST':
    if (!verify_csrf($_POST['csrf_token'] ?? '')) send_json(false, 'Invalid CSRF token', null, 403);

    $target_type = $_POST['target_type'] ?? 'all';
    $target_id   = (int)($_POST['target_id']   ?? 0);
    $title       = sanitize($_POST['title']     ?? '');
    $body        = sanitize($_POST['body']      ?? '');
    $channels    = $_POST['channels']           ?? []; // Array of selected checkboxes
    $send_now    = isset($_POST['send_now']);

    // Validation
    if (empty($title)) send_json(false, 'Please provide a title.');
    if (empty($body))  send_json(false, 'Please provide a message body.');
    if (empty($channels)) send_json(false, 'Please select at least one notification channel.');

    // Format channels to SET format: "push,email,sms"
    $channel_set = implode(',', array_map('sanitize', $channels));

    $status  = $send_now ? 'sent' : 'draft';
    $sent_at = $send_now ? date('Y-m-d H:i:s') : null;

    $stmt = $pdo->prepare("
      INSERT INTO notifications (target_type, target_id, title, body, channel, status, sent_at, created_by)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
      $target_type,
      $target_type !== 'all' ? $target_id : null,
      $title,
      $body,
      $channel_set,
      $status,
      $sent_at,
      $_SESSION['admin_id']
    ]);

    $new_id = (int)$pdo->lastInsertId();

    // Audit Log
    log_audit($_SESSION['admin_id'], $send_now ? 'send_notification' : 'draft_notification', 'notifications', $new_id);

    // Mock response simulating communication channel triggers
    $success_msg = $send_now
        ? "Notification dispatched successfully via [{$channel_set}]."
        : "Notification saved to drafts.";

    send_json(true, $success_msg, ['id' => $new_id]);

  // ── DELETE: Delete Notification Draft / History ────────────────────────────
  case 'DELETE':
    require_permission('manager');
    if (!$id) send_json(false, 'Notification ID is required.');

    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
    $stmt->execute([$id]);

    log_audit($_SESSION['admin_id'], 'delete_notification', 'notifications', $id);
    send_json(true, 'Notification record deleted successfully.');

  default:
    send_json(false, 'Method not allowed', null, 405);
}
