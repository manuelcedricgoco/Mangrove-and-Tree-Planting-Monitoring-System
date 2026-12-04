<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('citizen');

$page_title = 'Tree Planting Events';
$current_page = 'events';
$breadcrumb = 'Citizen / Events';
$extra_css = ['dashboard.css'];

$events = $pdo->query("
  SELECT ve.event_id, ve.title, ve.description, ve.event_date, ve.start_time, ve.end_time, ve.max_volunteers, ve.status,
         ps.site_name, ps.barangay,
         (SELECT COUNT(*) FROM event_participants ep WHERE ep.event_id = ve.event_id) joined
  FROM volunteer_events ve JOIN planting_sites ps ON ps.site_id=ve.site_id
  ORDER BY (ve.status IN ('upcoming','ongoing') AND ve.event_date >= CURDATE()) DESC, ve.event_date DESC
")->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="stats-cards stagger" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr));">
        <?php if (empty($events)): ?>
          <div class="card empty-state" style="grid-column:1/-1;"><i class="fa-solid fa-calendar-xmark"></i><h4>No events scheduled yet</h4></div>
        <?php else: foreach ($events as $e):
          $badge = ['upcoming'=>'badge-info','ongoing'=>'badge-warning','completed'=>'badge-success','cancelled'=>'badge-danger'][$e['status']];
        ?>
          <div class="card">
            <span class="badge <?= $badge ?>"><?= ucfirst($e['status']) ?></span>
            <h3 style="font-size:1.05rem;margin:12px 0 6px;"><?= clean($e['title']) ?></h3>
            <p class="text-muted" style="font-size:0.85rem;"><i class="fa-solid fa-location-dot"></i> <?= clean($e['site_name'].', '.$e['barangay']) ?></p>
            <p class="text-muted" style="font-size:0.85rem;margin-bottom:10px;"><i class="fa-solid fa-calendar"></i> <?= date('M j, Y', strtotime($e['event_date'])) ?></p>
            <p style="font-size:0.8rem;color:var(--text-muted);"><?= (int)$e['joined'] ?> volunteer<?= $e['joined']==1?'':'s' ?> joined</p>
          </div>
        <?php endforeach; endif; ?>
      </div>
      <div class="card mt-24" style="text-align:center;">
        <p class="text-muted mb-16">Want to join these planting events yourself?</p>
        <a href="volunteer_register.php" class="btn btn-primary">Register as Volunteer <i class="fa-solid fa-hand-holding-heart"></i></a>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
