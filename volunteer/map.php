<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'Map';
$current_page = 'map';
$breadcrumb = 'Volunteer / Map';
$extra_css = ['dashboard.css'];

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <?php include __DIR__ . '/../includes/partials/site_map.php'; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
