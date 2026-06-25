<?php
/**
 * ANII Admin Dashboard — Dashboard Stats API
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

try {
  // Monthly revenue for the last 12 months
  $monthly_revenue_stmt = $pdo->query("
    SELECT
      DATE_FORMAT(paid_at, '%b %Y') AS month_label,
      DATE_FORMAT(paid_at, '%Y-%m') AS month_key,
      COALESCE(SUM(amount), 0)      AS revenue
    FROM payments
    WHERE status = 'paid'
      AND paid_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY month_key, month_label
    ORDER BY month_key ASC
  ");
  $monthly_revenue_rows = $monthly_revenue_stmt->fetchAll();

  // Build 12-month complete array
  $months  = [];
  $revenues = [];
  for ($i = 11; $i >= 0; $i--) {
    $key   = date('Y-m', strtotime("-{$i} months"));
    $label = date('M Y', strtotime("-{$i} months"));
    $months[]  = $label;
    $revenues[$key] = 0;
  }
  foreach ($monthly_revenue_rows as $row) {
    if (isset($revenues[$row['month_key']])) {
      $revenues[$row['month_key']] = (float)$row['revenue'];
    }
  }

  // Subscription breakdown
  $breakdown_stmt = $pdo->query("
    SELECT status, COUNT(*) AS cnt
    FROM subscriptions
    GROUP BY status
  ");
  $breakdown_rows = $breakdown_stmt->fetchAll();
  $breakdown = ['active' => 0, 'completed' => 0, 'cancelled' => 0, 'paused' => 0];
  foreach ($breakdown_rows as $row) {
    $breakdown[$row['status']] = (int)$row['cnt'];
  }

  send_json(true, 'OK', [
    'monthly_revenue' => [
      'labels' => $months,
      'values' => array_values($revenues),
    ],
    'subscription_breakdown' => $breakdown,
  ]);

} catch (Exception $e) {
  error_log('Dashboard stats error: ' . $e->getMessage());
  send_json(false, 'Failed to load stats');
}
