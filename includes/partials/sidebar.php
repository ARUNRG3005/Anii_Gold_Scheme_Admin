<?php
// includes/partials/sidebar.php
// Caller must define: $active_page (string)
// Reads: $_SESSION['admin_name'], $_SESSION['admin_role'], $_SESSION['admin_avatar']

$nav_items = [
  ['id' => 'dashboard',     'label' => 'Dashboard',     'icon' => 'ti-layout-dashboard', 'url' => BASE_URL . '/dashboard.php'],
  ['id' => 'customers',     'label' => 'Customers',      'icon' => 'ti-users',            'url' => BASE_URL . '/modules/customers/list.php'],
  ['id' => 'subscriptions', 'label' => 'Subscriptions',  'icon' => 'ti-rosette',          'url' => BASE_URL . '/modules/subscriptions/list.php'],
  ['id' => 'payments',      'label' => 'Payments',       'icon' => 'ti-currency-rupee',   'url' => BASE_URL . '/modules/payments/list.php'],
  ['id' => 'schemes',       'label' => 'Schemes',        'icon' => 'ti-diamond',          'url' => BASE_URL . '/modules/schemes/list.php'],
  ['id' => 'notifications', 'label' => 'Notifications',  'icon' => 'ti-bell',             'url' => BASE_URL . '/modules/notifications/compose.php'],
  ['id' => 'reports',       'label' => 'Reports',        'icon' => 'ti-chart-bar',        'url' => BASE_URL . '/modules/reports/revenue.php'],
  ['id' => 'settings',      'label' => 'Settings',       'icon' => 'ti-settings',         'url' => BASE_URL . '/modules/settings/general.php'],
];

$admin_avatar = $_SESSION['admin_avatar'] ?? '';
$avatar_src   = $admin_avatar
    ? BASE_URL . '/uploads/serve.php?file=' . urlencode($admin_avatar)
    : BASE_URL . '/assets/img/avatar-default.svg';
?>
<aside class="sidebar" id="sidebar" aria-label="Main navigation sidebar">
  <!-- Logo -->
  <div class="sidebar-logo">
    <img src="<?= BASE_URL ?>/assets/img/brandasset.png" alt="ANII Logo" class="sidebar-logo-img">
    <div class="sidebar-logo-text">
      <span class="sidebar-appname">ANII</span>
      <span class="sidebar-tagline">Gold Scheme Manager</span>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav" id="sidebarNav">
    <?php foreach ($nav_items as $item): ?>
      <?php $is_active = ($active_page ?? '') === $item['id']; ?>
      <a href="<?= h($item['url']) ?>"
         class="sidebar-link <?= $is_active ? 'active' : '' ?>"
         aria-current="<?= $is_active ? 'page' : 'false' ?>"
         title="<?= h($item['label']) ?>">
        <i class="ti <?= h($item['icon']) ?>" aria-hidden="true"></i>
        <span><?= h($item['label']) ?></span>
        <?php if ($item['id'] === 'payments'): ?>
          <?php
          try {
            $stmt = get_pdo()->query("SELECT COUNT(*) FROM payments WHERE status = 'overdue'");
            $oc = $stmt->fetchColumn();
            if ($oc > 0): ?>
              <span class="nav-badge"><?= (int)$oc ?></span>
            <?php endif;
          } catch(Exception $e) {}
          ?>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- Admin info -->
  <div class="sidebar-admin">
    <img src="<?= h($avatar_src) ?>"
         alt="Admin avatar"
         class="sidebar-admin-avatar"
         onerror="this.src='<?= BASE_URL ?>/assets/img/avatar-default.svg'">
    <div class="sidebar-admin-info">
      <span class="sidebar-admin-name"><?= h($_SESSION['admin_name'] ?? 'Admin') ?></span>
      <span class="sidebar-admin-role"><?= h(ucfirst($_SESSION['admin_role'] ?? '')) ?></span>
    </div>
    <a href="<?= BASE_URL ?>/api/auth.php?action=logout"
       class="sidebar-logout"
       title="Logout"
       aria-label="Logout">
      <i class="ti ti-logout" aria-hidden="true"></i>
    </a>
  </div>
</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()" aria-hidden="true"></div>
