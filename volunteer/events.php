<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'Join Events';
$current_page = 'events';
$breadcrumb = 'Volunteer / Join Events';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare("
  SELECT ve.*, ps.site_name, ps.barangay,
         COUNT(ep.participant_id) joined,
         MAX(CASE WHEN ep.user_id = ? THEN 1 ELSE 0 END) already_joined
  FROM volunteer_events ve
  JOIN planting_sites ps ON ps.site_id = ve.site_id
  LEFT JOIN event_participants ep ON ep.event_id = ve.event_id
  WHERE (ve.status = 'upcoming' AND ve.event_date >= CURDATE()) OR ve.status = 'ongoing'
  GROUP BY ve.event_id ORDER BY ve.event_date ASC
");
$stmt->execute([$uid]);
$events = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="stats-cards stagger" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr));">
        <?php if (empty($events)): ?>
          <div class="card empty-state" style="grid-column:1/-1;"><i class="fa-solid fa-calendar-xmark"></i><h4>No events available right now</h4><p>Check back later for new planting activities.</p></div>
        <?php else: foreach ($events as $e): ?>
          <div class="card">
            <div class="d-flex justify-between align-center mb-16">
              <span class="badge badge-info"><?= ucfirst($e['status']) ?></span>
              <span class="text-muted" style="font-size:0.8rem;"><?= (int)$e['joined'] ?>/<?= (int)$e['max_volunteers'] ?> joined</span>
            </div>
            <h3 style="font-size:1.05rem;"><?= clean($e['title']) ?></h3>
            <p class="text-muted" style="font-size:0.85rem;margin:8px 0;"><i class="fa-solid fa-location-dot"></i> <?= clean($e['site_name'].', '.$e['barangay']) ?></p>
            <p class="text-muted" style="font-size:0.85rem;margin-bottom:8px;"><i class="fa-solid fa-calendar"></i> <?= date('M j, Y', strtotime($e['event_date'])) ?> · <?= date('g:i A', strtotime($e['start_time'])) ?></p>
            <?php if ($e['description']): ?><p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:16px;"><?= clean($e['description']) ?></p><?php endif; ?>
            <?php if ($e['already_joined']): ?>
              <?php if ($e['event_date'] === date('Y-m-d') || $e['status'] === 'ongoing'): ?>
                <a href="<?= BASE_URL ?>/volunteer/checkin.php" class="btn btn-primary btn-block"><i class="fa-solid fa-qrcode"></i> Scan to Check In</a>
              <?php else: ?>
                <button class="btn btn-outline btn-block" disabled><i class="fa-solid fa-check"></i> Already Joined</button>
              <?php endif; ?>
            <?php elseif ($e['joined'] >= $e['max_volunteers']): ?>
              <button class="btn btn-outline btn-block" disabled>Event Full</button>
            <?php else: ?>
              <button class="btn btn-primary btn-block" onclick="joinEvent(<?= $e['event_id'] ?>)">Join Event <i class="fa-solid fa-hand-holding-heart"></i></button>
            <?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
async function joinEvent(id) {
  const res = await apiRequest(BASE_URL + '/volunteer/actions/event_join.php', { method: 'POST', body: { event_id: id } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 900);
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
