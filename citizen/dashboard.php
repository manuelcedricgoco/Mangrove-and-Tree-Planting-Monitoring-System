<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('citizen');

$page_title = 'Dashboard';
$current_page = 'dashboard';
$breadcrumb = 'Citizen / Dashboard';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE reported_by=?");
$stmt->execute([$uid]); $my_reports = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE reported_by=? AND status='resolved'");
$stmt->execute([$uid]); $resolved_reports = (int) $stmt->fetchColumn();

$total_trees = (int) $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM planting_records WHERE status='verified'")->fetchColumn();
$upcoming_count = (int) $pdo->query("SELECT COUNT(*) FROM volunteer_events WHERE status='upcoming' AND event_date >= CURDATE()")->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM reports WHERE reported_by=? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$uid]);
$my_recent_reports = $stmt->fetchAll();

$upcoming_events = $pdo->query("
  SELECT ve.*, ps.site_name FROM volunteer_events ve JOIN planting_sites ps ON ps.site_id=ve.site_id
  WHERE ve.status='upcoming' AND ve.event_date >= CURDATE() ORDER BY ve.event_date ASC LIMIT 4
")->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">

      <div class="stats-cards stagger">
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-success);"><i class="fa-solid fa-seedling"></i></div><div><div class="value"><?= number_format($total_trees) ?></div><div class="label">Total Trees Planted</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-danger);"><i class="fa-solid fa-triangle-exclamation"></i></div><div><div class="value"><?= $my_reports ?></div><div class="label">My Reports Filed</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-success);"><i class="fa-solid fa-check-double"></i></div><div><div class="value"><?= $resolved_reports ?></div><div class="label">Reports Resolved</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-info);"><i class="fa-solid fa-calendar-days"></i></div><div><div class="value"><?= $upcoming_count ?></div><div class="label">Upcoming Events</div></div></div>
      </div>

      <div class="dash-grid">
        <div class="card">
          <h3 class="mb-16">My Recent Reports</h3>
          <?php if (empty($my_recent_reports)): ?>
            <div class="empty-state"><i class="fa-solid fa-flag"></i><h4>No reports filed yet</h4><p>Help protect the environment by reporting illegal cutting.</p></div>
          <?php else: foreach ($my_recent_reports as $r):
            $badge = ['pending'=>'badge-warning','under_review'=>'badge-info','resolved'=>'badge-success','dismissed'=>'badge-gray'][$r['status']];
          ?>
            <div class="d-flex justify-between align-center" style="padding:16px 0;border-bottom:1px solid var(--border-color);">
              <div><div style="font-weight:600;font-size:0.88rem;"><?= clean($r['title']) ?></div><div class="text-muted" style="font-size:0.78rem;"><?= time_ago($r['created_at']) ?></div></div>
              <span class="badge <?= $badge ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span>
            </div>
          <?php endforeach; endif; ?>
        </div>
        <div class="card">
          <h3 class="mb-16">Upcoming Planting Events</h3>
          <?php if (empty($upcoming_events)): ?>
            <div class="empty-state"><i class="fa-solid fa-calendar-xmark"></i><h4>No upcoming events</h4></div>
          <?php else: foreach ($upcoming_events as $e): ?>
            <div class="d-flex justify-between align-center" style="padding:16px 0;border-bottom:1px solid var(--border-color);">
              <div><div style="font-weight:600;font-size:0.88rem;"><?= clean($e['title']) ?></div><div class="text-muted" style="font-size:0.78rem;"><?= clean($e['site_name']) ?> · <?= date('M j, Y', strtotime($e['event_date'])) ?></div></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
