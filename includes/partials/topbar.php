<?php
/**
 * Expects: $pdo, $page_title, $breadcrumb (optional)
 */
$unread_count = 0;
$notif_list = [];
if (isset($pdo)) {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
    $stmt->execute([$_SESSION['user_id']]);
    $notif_list = $stmt->fetchAll();
    $cstmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $cstmt->execute([$_SESSION['user_id']]);
    $unread_count = (int) $cstmt->fetchColumn();
}
$notif_icon_map = ['success' => ['fa-check', '#22c55e'], 'warning' => ['fa-triangle-exclamation', '#f59e0b'], 'danger' => ['fa-xmark', '#e11d48'], 'info' => ['fa-info', '#0ea5e9']];
?>
<div class="topbar">
  <div class="topbar-left">
    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
    <div>
      <div class="page-title"><?= clean($page_title ?? 'Dashboard') ?></div>
      <?php if (!empty($breadcrumb)): ?><div class="breadcrumb"><?= clean($breadcrumb) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="topbar-right">
    <div class="notif-wrapper">
      <div class="icon-btn" id="notifBtn" role="button" tabindex="0" aria-label="Notifications<?= $unread_count > 0 ? ' (' . $unread_count . ' unread)' : '' ?>" aria-haspopup="true">
        <i class="fa-solid fa-bell"></i>
        <?php if ($unread_count > 0): ?><span class="dot" id="notifBadge"></span><?php endif; ?>
      </div>
      <div class="notif-dropdown glass" id="notifDropdown">
        <div class="notif-header d-flex justify-between align-center">
          <strong>Notifications</strong>
          <span class="notif-mark-all" onclick="markAllNotificationsRead()">Mark all read</span>
        </div>
        <div class="notif-list">
          <?php if (empty($notif_list)): ?>
            <div class="empty-state notif-empty-state">
              <i class="fa-regular fa-bell-slash"></i>
              <h4>No notifications yet</h4>
            </div>
          <?php else: foreach ($notif_list as $n): [$icon, $color] = $notif_icon_map[$n['type']] ?? $notif_icon_map['info'];
            $n_url = notification_url($n['link'] ?? null);
            // Only link to pages the current role can actually open.
            if ($n_url && !str_starts_with((string) $n['link'], '/' . ($_SESSION['user_role'] ?? '') . '/')) $n_url = null;
            $n_tag = $n_url ? 'a' : 'div'; ?>
            <<?= $n_tag ?> class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>"<?= $n_url ? ' href="' . clean($n_url) . '"' : '' ?>>
              <div class="notif-icon" style="background:<?= $color ?>"><i class="fa-solid <?= $icon ?>"></i></div>
              <div class="notif-text-wrap">
                <div class="notif-title"><?= clean($n['title']) ?></div>
                <div class="notif-message"><?= clean($n['message']) ?></div>
                <div class="notif-time"><?= time_ago($n['created_at']) ?></div>
              </div>
            </<?= $n_tag ?>>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
    <img src="<?= !empty($_SESSION['user_photo']) ? UPLOAD_URL . $_SESSION['user_photo'] : BASE_URL . '/assets/images/default-avatar.svg' ?>"
         alt="avatar" class="table-avatar" style="width:40px;height:40px;border:2px solid var(--border-color);">
  </div>
</div>