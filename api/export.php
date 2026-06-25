<?php
/**
 * ANII Admin Dashboard — CSV Export Endpoint
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Require management clearance for bulk data exports
require_permission('manager');

$type = $_GET['type'] ?? '';

if (!in_array($type, ['customers', 'payments'], true)) {
    die('Invalid export type requested.');
}

// Clear output buffers to ensure clean file download
if (ob_get_level()) {
    ob_end_clean();
}

$filename = "anii_" . $type . "_export_" . date('Ymd_His') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Open stdout stream
$output = fopen('php://output', 'w');

// Write BOM for Excel UTF-8 display compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($type === 'customers') {
    // ── CUSTOMERS EXPORT ─────────────────────────────────────────────────────
    fputcsv($output, ['ID', 'Full Name', 'Email', 'Phone', 'DOB', 'Address', 'ID Proof Type', 'ID Proof Number', 'KYC Status', 'Active Status', 'Joined Date']);

    $stmt = $pdo->query("SELECT id, full_name, email, phone, dob, address, id_proof_type, id_proof_number, kyc_status, is_active, joined_at FROM customers ORDER BY id ASC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['is_active'] = $row['is_active'] ? 'Active' : 'Inactive';
        fputcsv($output, $row);
    }

} else {
    // ── PAYMENTS EXPORT ──────────────────────────────────────────────────────
    fputcsv($output, ['Payment ID', 'Subscription ID', 'Customer Name', 'Amount (₹)', 'Due Date', 'Paid At', 'Payment Method', 'Transaction Ref', 'Installment Month', 'Collected By Admin']);

    $stmt = $pdo->query("
        SELECT p.id AS payment_id, p.subscription_id, c.full_name AS customer_name,
               p.amount, p.due_date, p.paid_at, p.payment_method, p.transaction_ref,
               p.month_number, a.name AS collector_name
        FROM payments p
        JOIN customers c ON p.customer_id = c.id
        LEFT JOIN admins a ON p.collected_by = a.id
        ORDER BY p.id ASC
    ");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }
}

fclose($output);
exit;
