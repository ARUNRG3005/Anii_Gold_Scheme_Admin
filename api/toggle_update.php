<?php
/**
 * ANII Admin Dashboard — Toggle Update API (Whitelisted)
 * POST body: { table, field, id, value, csrf_token }
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(false, 'Method not allowed', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    send_json(false, 'Invalid JSON', null, 400);
}

// CSRF
if (!verify_csrf($input['csrf_token'] ?? '')) {
    send_json(false, 'Invalid CSRF token', null, 403);
}

$table = $input['table']  ?? '';
$field = $input['field']  ?? '';
$id    = (int)($input['id']    ?? 0);
$value = (int)($input['value'] ?? 0);

// ── SECURITY WHITELIST ────────────────────────────────────────────────────────
// Format: 'table.field' => ['role' => minimum_role_required]
const TOGGLE_WHITELIST = [
    'customers.is_active'      => ['role' => 'support'],
    'subscriptions.auto_renew' => ['role' => 'support'],
    'schemes.is_active'        => ['role' => 'manager'],
    'admins.is_active'         => ['role' => 'superadmin'],
    'notifications.status'     => ['role' => 'manager'],
];

$key = $table . '.' . $field;

if (!array_key_exists($key, TOGGLE_WHITELIST)) {
    send_json(false, 'This field cannot be toggled.', null, 403);
}

// ── Role check ────────────────────────────────────────────────────────────────
$required_role  = TOGGLE_WHITELIST[$key]['role'];
$role_hierarchy = ['support' => 1, 'manager' => 2, 'superadmin' => 3];
$admin_level    = $role_hierarchy[$_SESSION['admin_role'] ?? ''] ?? 0;
$required_level = $role_hierarchy[$required_role] ?? 99;

if ($admin_level < $required_level) {
    send_json(false, 'You do not have permission to change this field.', null, 403);
}

// ── Value must be 0 or 1 ──────────────────────────────────────────────────────
if (!in_array($value, [0, 1], true)) {
    send_json(false, 'Invalid value.', null, 400);
}

// ── Prevent self-deactivation ────────────────────────────────────────────────
if ($key === 'admins.is_active' && $id === (int)$_SESSION['admin_id']) {
    send_json(false, 'You cannot deactivate your own account.', null, 403);
}

// ── ID validation ─────────────────────────────────────────────────────────────
if ($id <= 0) {
    send_json(false, 'Invalid record ID.', null, 400);
}

// ── Update ────────────────────────────────────────────────────────────────────
try {
    // Safe: table and field come from the whitelist, not from raw user input
    $stmt = $pdo->prepare("UPDATE `{$table}` SET `{$field}` = ? WHERE id = ?");
    $stmt->execute([$value, $id]);

    if ($stmt->rowCount() === 0) {
        send_json(false, 'Record not found or no change made.');
    }

    log_audit(
        (int)$_SESSION['admin_id'],
        'toggle_' . $field,
        $table,
        $id,
        [$field => $value === 1 ? 0 : 1],
        [$field => $value]
    );

    $entity = ucfirst(str_replace('_', ' ', $table));
    $status = $value ? 'activated' : 'deactivated';
    send_json(true, "{$entity} {$status} successfully.", ['value' => $value]);

} catch (PDOException $e) {
    error_log('Toggle update error: ' . $e->getMessage());
    send_json(false, 'Database error. Please try again.');
}
