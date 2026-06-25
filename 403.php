<?php
/**
 * ANII Admin Dashboard — 403 Forbidden Error Page
 */
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>403 Forbidden — ANII Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--color-bg);
      color: var(--color-text-primary);
      text-align: center;
      padding: 20px;
    }
    .error-card {
      max-width: 460px;
      background: rgba(28,37,84,0.95);
      border: 1px solid var(--color-border);
      padding: 48px;
      border-radius: 20px;
      box-shadow: var(--shadow-gold), 0 8px 32px rgba(0,0,0,0.5);
    }
    .error-icon {
      font-size: 64px;
      color: var(--color-danger);
      margin-bottom: 20px;
      animation: pulse 2s infinite;
    }
    .error-title {
      font-family: var(--font-display);
      font-size: 28px;
      color: var(--color-gold);
      margin-bottom: 12px;
      font-weight: 700;
      letter-spacing: 0.05em;
    }
    .error-desc {
      font-size: 14px;
      color: var(--color-text-secondary);
      line-height: 1.6;
      margin-bottom: 28px;
    }
  </style>
</head>
<body>
  <div class="error-card">
    <i class="ti ti-shield-x error-icon"></i>
    <h1 class="error-title">Access Denied</h1>
    <p class="error-desc">You do not have the required permissions to view this resource. Please contact your administrator if you believe this is an error.</p>
    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-gold" style="display:inline-block; text-decoration:none;">
      <i class="ti ti-arrow-left"></i> Return to Dashboard
    </a>
  </div>
</body>
</html>
