<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'Dashboard';
$current_page = 'dashboard';
$breadcrumb = 'Volunteer / Dashboard';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM planting_records WHERE volunteer_id=? AND status='verified'");
$stmt->execute([$uid]); $my_trees = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM event_participants WHERE user_id=?");
$stmt->execute([$uid]); $my_events = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM planting_records WHERE volunteer_id=? AND status='pending'");
$stmt->execute([$uid]); $my_pending = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM event_participants WHERE user_id=? AND certificate_issued=1");
$stmt->execute([$uid]); $my_certs = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
  SELECT ve.*, ps.site_name FROM volunteer_events ve JOIN planting_sites ps ON ps.site_id=ve.site_id
  WHERE ve.status='upcoming' AND ve.event_date >= CURDATE() AND ve.event_id NOT IN (SELECT event_id FROM event_participants WHERE user_id=?)
  ORDER BY ve.event_date ASC LIMIT 4
");
$stmt->execute([$uid]);
$upcoming_events = $stmt->fetchAll();

$stmt = $pdo->prepare("
  SELECT pr.*, ts.common_name FROM planting_records pr JOIN tree_species ts ON ts.species_id=pr.species_id
  WHERE pr.volunteer_id=? ORDER BY pr.created_at DESC LIMIT 5
");
$stmt->execute([$uid]);
$my_records = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">

      <div class="stats-cards stagger">
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-success);"><i class="fa-solid fa-seedling"></i></div><div><div class="value"><?= number_format($my_trees) ?></div><div class="label">Trees I've Planted</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-info);"><i class="fa-solid fa-calendar-check"></i></div><div><div class="value"><?= $my_events ?></div><div class="label">Events Joined</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-warning);"><i class="fa-solid fa-hourglass-half"></i></div><div><div class="value"><?= $my_pending ?></div><div class="label">Pending Verification</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-danger);"><i class="fa-solid fa-certificate"></i></div><div><div class="value"><?= $my_certs ?></div><div class="label">Certificates Earned</div></div></div>
      </div>

      <div class="dash-grid">
        <div class="card">
          <h3 class="mb-16">Upcoming Events You Can Join</h3>
          <?php if (empty($upcoming_events)): ?>
            <div class="empty-state"><i class="fa-solid fa-calendar-xmark"></i><h4>No upcoming events</h4><p>Check back soon for new planting activities.</p></div>
          <?php else: foreach ($upcoming_events as $e): ?>
            <div class="d-flex justify-between align-center" style="padding:16px 0;border-bottom:1px solid var(--border-color);">
              <div>
                <div style="font-weight:600;"><?= clean($e['title']) ?></div>
                <div class="text-muted" style="font-size:0.8rem;"><?= clean($e['site_name']) ?> · <?= date('M j, Y', strtotime($e['event_date'])) ?></div>
              </div>
              <a href="events.php" class="btn btn-primary btn-sm">Join</a>
            </div>
          <?php endforeach; endif; ?>
        </div>
        <div class="card">
          <h3 class="mb-16">My Recent Planting Records</h3>
          <?php if (empty($my_records)): ?>
            <div class="empty-state"><i class="fa-solid fa-seedling"></i><h4>No records yet</h4></div>
          <?php else: foreach ($my_records as $r):
            $badge = ['pending'=>'badge-warning','verified'=>'badge-success','rejected'=>'badge-danger'][$r['status']];
          ?>
            <div class="d-flex justify-between align-center" style="padding:16px 0;border-bottom:1px solid var(--border-color);">
              <div>
                <div style="font-weight:600;font-size:0.88rem;"><?= clean($r['common_name']) ?> × <?= (int)$r['quantity'] ?></div>
                <div class="text-muted" style="font-size:0.78rem;"><?= date('M j, Y', strtotime($r['planting_date'])) ?></div>
              </div>
              <span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
