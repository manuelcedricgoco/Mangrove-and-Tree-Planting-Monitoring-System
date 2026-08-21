<?php
/**
 * Role-aware sidebar. Expects $_SESSION user data to be present (require_role already called).
 * $current_page should be set by the including page (e.g. 'dashboard', 'users', 'planting_sites'...)
 */
$role = $_SESSION['user_role'] ?? 'citizen';
$current_page = $current_page ?? '';

$menus = [
    'admin' => [
        ['dashboard', 'fa-gauge-high', 'Dashboard'],
        ['users', 'fa-users-gear', 'Users'],
        ['volunteers', 'fa-hands-holding-circle', 'Volunteers'],
        ['citizens', 'fa-people-group', 'Citizens'],
        ['planting_sites', 'fa-map-location-dot', 'Planting Sites'],
        ['planting_activities', 'fa-seedling', 'Planting Activities'],
        ['survival_monitoring', 'fa-chart-line', 'Survival Monitoring'],
        ['events', 'fa-calendar-days', 'Events'],
        ['reports', 'fa-file-lines', 'Reports'],
        ['community_reports', 'fa-triangle-exclamation', 'Community Reports'],
        ['map', 'fa-map', 'Map'],
        ['login_activity', 'fa-shield-halved', 'Login Activity'],
        ['backup', 'fa-database', 'Backup & Recovery'],
        ['settings', 'fa-gear', 'Settings'],
    ],
    'volunteer' => [
        ['dashboard', 'fa-gauge-high', 'Dashboard'],
        ['events', 'fa-calendar-check', 'Join Events'],
        ['checkin', 'fa-qrcode', 'Scan to Check In'],
        ['my_activities', 'fa-list-check', 'My Activities'],
        ['assigned_reports', 'fa-clipboard-list', 'Assigned Reports'],
        ['planting_records', 'fa-seedling', 'Planting Records'],
        ['certificates', 'fa-certificate', 'My Certificates'],
        ['map', 'fa-map', 'Map'],
        ['notifications', 'fa-bell', 'Notifications'],
        ['profile', 'fa-user', 'Profile'],
    ],
    'citizen' => [
        ['dashboard', 'fa-gauge-high', 'Dashboard'],
        ['report_illegal', 'fa-triangle-exclamation', 'Report Illegal Cutting'],
        ['events', 'fa-calendar-days', 'Tree Planting Events'],
        ['volunteer_register', 'fa-hand-holding-heart', 'Volunteer Registration'],
        ['map', 'fa-map', 'Map'],
        ['gallery', 'fa-images', 'Gallery'],
        ['announcements', 'fa-bullhorn', 'Announcements'],
        ['profile', 'fa-user', 'Profile'],
    ],
];
$items = $menus[$role] ?? [];
$photo = !empty($_SESSION['user_photo']) ? UPLOAD_URL . $_SESSION['user_photo'] : BASE_URL . '/assets/images/default-avatar.svg';
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-toggle-btn" id="sidebarToggleBtn"><i class="fa-solid fa-chevron-left"></i></div>
  <div class="sidebar-header">
    <div class="logo-icon"><i class="fa-solid fa-seedling"></i></div>
    <div class="logo-text"><?= APP_SHORT_NAME ?></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main Menu</div>
    <?php foreach ($items as [$slug, $icon, $label]): ?>
      <a href="<?= BASE_URL ?>/<?= $role ?>/<?= $slug ?>.php" class="nav-item <?= $current_page === $slug ? 'active' : '' ?>">
        <i class="fa-solid <?= $icon ?>"></i>
        <span class="nav-label-text"><?= $label ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="d-flex align-center gap-12 dark-mode-row" style="margin-bottom:16px; padding:0 8px;">
      <span class="nav-label-text" style="font-size:0.8rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Dark Mode</span>
      <div class="theme-switch" id="themeSwitch"></div>
    </div>
    <div class="sidebar-user">
      <img src="<?= $photo ?>" alt="Profile">
      <div class="sidebar-user-info">
        <div class="name"><?= clean($_SESSION['user_name']) ?></div>
        <div class="role"><?= clean($role) ?></div>
      </div>
    </div>
    <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-item" style="margin-top:12px;">
      <i class="fa-solid fa-right-from-bracket"></i>
      <span class="nav-label-text">Logout</span>
    </a>
  </div>
</aside>