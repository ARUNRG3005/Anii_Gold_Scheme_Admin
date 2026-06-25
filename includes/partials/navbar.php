<?php
// includes/partials/navbar.php
// Caller must define: $page_title (string)
$admin_avatar = $_SESSION['admin_avatar'] ?? '';
$avatar_src   = $admin_avatar
    ? BASE_URL . '/uploads/serve.php?file=' . urlencode($admin_avatar)
    : BASE_URL . '/assets/img/avatar-default.svg';
?>
<header class="topnav" role="banner">
  <!-- Hamburger (mobile) -->
  <button class="topnav-hamburger" onclick="toggleSidebar()" aria-label="Toggle sidebar" aria-controls="sidebar">
    <i class="ti ti-menu-2" aria-hidden="true"></i>
  </button>

  <!-- Page Title -->
  <h1 class="topnav-title"><?= h($page_title ?? 'Dashboard') ?></h1>

  <!-- Global Search -->
  <div class="topnav-search">
    <i class="ti ti-search" aria-hidden="true"></i>
    <input type="search"
           id="globalSearch"
           placeholder="Search customers, payments..."
           aria-label="Global search"
           autocomplete="off">
  </div>

  <!-- Actions -->
  <div class="topnav-actions">
    <!-- Notification Bell -->
    <button class="topnav-icon-btn" id="notifBtn" aria-label="Notifications" title="Notifications">
      <i class="ti ti-bell" aria-hidden="true"></i>
      <span class="notif-badge" id="notifCount" hidden>0</span>
    </button>

    <!-- Profile Dropdown -->
    <div class="topnav-profile" id="profileDropdownTrigger"
         role="button" tabindex="0"
         aria-haspopup="true" aria-expanded="false"
         onclick="toggleProfileDropdown()"
         onkeypress="if(event.key==='Enter') toggleProfileDropdown()">
      <img src="<?= h($avatar_src) ?>"
           alt="Admin avatar"
           class="topnav-avatar"
           onerror="this.src='<?= BASE_URL ?>/assets/img/avatar-default.svg'">
      <span class="topnav-admin-name"><?= h($_SESSION['admin_name'] ?? '') ?></span>
      <i class="ti ti-chevron-down" aria-hidden="true"></i>

      <div class="topnav-dropdown" id="profileDropdown" hidden>
        <a href="<?= BASE_URL ?>/modules/profile.php">
          <i class="ti ti-user" aria-hidden="true"></i> My Profile
        </a>
        <a href="<?= BASE_URL ?>/modules/settings/general.php">
          <i class="ti ti-settings" aria-hidden="true"></i> Settings
        </a>
        <hr>
        <a href="<?= BASE_URL ?>/api/auth.php?action=logout" class="dropdown-danger">
          <i class="ti ti-logout" aria-hidden="true"></i> Logout
        </a>
      </div>
    </div>
  </div>
</header>
