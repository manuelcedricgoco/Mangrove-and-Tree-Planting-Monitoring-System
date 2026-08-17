<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('citizen');

$page_title = 'Announcements';
$current_page = 'announcements';
$breadcrumb = 'Citizen / Announcements';
$extra_css = ['dashboard.css'];

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$_SESSION['user_id']]);
$notifs = $stmt->fetchAll();
$icon_map = ['success' => ['fa-bullhorn', '#22c55e'], 'warning' => ['fa-triangle-exclamation', '#f59e0b'], 'danger' => ['fa-flag', '#e11d48'], 'info' => ['fa-bullhorn', '#0ea5e9']];

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <h3 class="mb-16">Program Announcements</h3>
        <?php if (empty($notifs)): ?>
          <div class="empty-state"><i class="fa-solid fa-bullhorn"></i><h4>No announcements yet</h4><p>Updates from the program office will appear here.</p></div>
        <?php else: foreach ($notifs as $n): [$icon,$color] = $icon_map[$n['type']] ?? $icon_map['info']; ?>
          <div class="d-flex gap-12" style="padding:16px 4px;border-bottom:1px solid rgba(31,157,85,0.08);">
            <div class="notif-icon" style="background:<?= $color ?>;"><i class="fa-solid <?= $icon ?>"></i></div>
            <div>
              <div style="font-weight:600;font-size:0.9rem;"><?= clean($n['title']) ?></div>
              <div class="text-muted" style="font-size:0.83rem;"><?= clean($n['message']) ?></div>
              <div class="text-muted" style="font-size:0.72rem;margin-top:4px;"><?= time_ago($n['created_at']) ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
