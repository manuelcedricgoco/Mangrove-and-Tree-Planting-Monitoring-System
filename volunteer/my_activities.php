<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'My Activities';
$current_page = 'my_activities';
$breadcrumb = 'Volunteer / My Activities';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare("
  SELECT ve.title, ve.event_date, ps.site_name, ep.attendance_status, ep.certificate_issued
  FROM event_participants ep JOIN volunteer_events ve ON ve.event_id=ep.event_id JOIN planting_sites ps ON ps.site_id=ve.site_id
  WHERE ep.user_id = ? ORDER BY ve.event_date DESC
");
$stmt->execute([$uid]);
$my_events = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <h3 class="mb-16">My Event Activity History</h3>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Event</th><th>Site</th><th>Date</th><th>Attendance</th><th>Certificate</th></tr></thead>
            <tbody>
            <?php if (empty($my_events)): ?>
              <tr><td colspan="5"><div class="empty-state"><i class="fa-solid fa-list-check"></i><h4>No activity yet</h4><p>Join a planting event to get started.</p></div></td></tr>
            <?php else: foreach ($my_events as $e):
              $abadge = ['registered'=>'badge-info','attended'=>'badge-success','absent'=>'badge-danger'][$e['attendance_status']];
            ?>
              <tr>
                <td data-label="Event" style="font-weight:600;"><?= clean($e['title']) ?></td>
                <td data-label="Site"><?= clean($e['site_name']) ?></td>
                <td data-label="Date"><?= date('M j, Y', strtotime($e['event_date'])) ?></td>
                <td data-label="Attendance"><span class="badge <?= $abadge ?>"><?= ucfirst($e['attendance_status']) ?></span></td>
                <td data-label="Certificate"><?= $e['certificate_issued'] ? '<span class="badge badge-success">Issued</span>' : '<span class="badge badge-gray">Pending</span>' ?></td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
