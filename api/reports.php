<?php
/**
 * ANII Admin Dashboard — Reports API
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

try {
    // 1. Monthly Revenue Collection (Last 12 Months)
    $revenue_stmt = $pdo->query("
        SELECT DATE_FORMAT(paid_at, '%b %Y') AS month_label,
               DATE_FORMAT(paid_at, '%Y-%m') AS month_key,
               COALESCE(SUM(amount), 0) AS revenue
        FROM payments
        WHERE status = 'paid' AND paid_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY month_key, month_label
        ORDER BY month_key ASC
    ");
    $revenue_rows = $revenue_stmt->fetchAll();

    $rev_labels = [];
    $rev_values = [];
    // Ensure all 12 months exist
    for ($i = 11; $i >= 0; $i--) {
        $key   = date('Y-m', strtotime("-{$i} months"));
        $label = date('M Y', strtotime("-{$i} months"));
        $rev_labels[] = $label;
        $rev_map[$key] = 0;
    }
    foreach ($revenue_rows as $row) {
        if (isset($rev_map[$row['month_key']])) {
            $rev_map[$row['month_key']] = (float)$row['revenue'];
        }
    }
    $rev_values = array_values($rev_map);

    // 2. Customer Registration Growth (Last 6 Months)
    $growth_stmt = $pdo->query("
        SELECT DATE_FORMAT(joined_at, '%b %Y') AS month_label,
               DATE_FORMAT(joined_at, '%Y-%m') AS month_key,
               COUNT(*) AS cust_count
        FROM customers
        WHERE joined_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month_key, month_label
        ORDER BY month_key ASC
    ");
    $growth_rows = $growth_stmt->fetchAll();

    $grow_labels = [];
    $grow_values = [];
    $grow_map    = [];
    for ($i = 5; $i >= 0; $i--) {
        $key   = date('Y-m', strtotime("-{$i} months"));
        $label = date('M Y', strtotime("-{$i} months"));
        $grow_labels[] = $label;
        $grow_map[$key] = 0;
    }
    foreach ($growth_rows as $row) {
        if (isset($grow_map[$row['month_key']])) {
            $grow_map[$row['month_key']] = (int)$row['cust_count'];
        }
    }
    $grow_values = array_values($grow_map);

    // 3. KYC Status Counts
    $kyc_stmt = $pdo->query("
        SELECT kyc_status, COUNT(*) AS cnt
        FROM customers
        GROUP BY kyc_status
    ");
    $kyc_rows = $kyc_stmt->fetchAll();
    $kyc_stats = ['verified' => 0, 'pending' => 0, 'rejected' => 0];
    foreach ($kyc_rows as $row) {
        $kyc_stats[$row['kyc_status']] = (int)$row['cnt'];
    }

    send_json(true, 'OK', [
        'revenue' => [
            'labels' => $rev_labels,
            'values' => $rev_values
        ],
        'growth' => [
            'labels' => $grow_labels,
            'values' => $grow_values
        ],
        'kyc' => $kyc_stats
    ]);

} catch (Exception $e) {
    error_log('Reports stats error: ' . $e->getMessage());
    send_json(false, 'Failed to load report stats');
}
