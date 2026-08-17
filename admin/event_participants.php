<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$event_id = (int) ($_GET['event_id'] ?? 0);
$stmt = $pdo->prepare("SELECT ve.*, ps.site_name FROM volunteer_events ve JOIN planting_sites ps ON ps.site_id = ve.site_id WHERE ve.event_id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();
if (!$event) { redirect('/admin/events.php'); }

$page_title = 'Event Participants';
$current_page = 'events';
$breadcrumb = 'Admin / Events / ' . $event['title'];
$extra_css = ['dashboard.css'];

$pstmt = $pdo->prepare("
  SELECT ep.*, u.first_name, u.last_name, u.email, u.profile_picture
  FROM event_participants ep JOIN users u ON u.user_id = ep.user_id
  WHERE ep.event_id = ? ORDER BY ep.registered_at ASC
");
$pstmt->execute([$event_id]);
$participants = $pstmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <a href="events.php" class="text-primary" style="font-size:0.85rem;"><i class="fa-solid fa-arrow-left"></i> Back to Events</a>
      <div class="card mt-16">
        <h3><?= clean($event['title']) ?></h3>
        <p class="text-muted"><?= clean($event['site_name']) ?> · <?= date('M j, Y', strtotime($event['event_date'])) ?></p>
        <div class="table-wrapper mt-24">
          <table class="data-table">
            <thead><tr><th>Volunteer</th><th>Registered</th><th>Attendance</th><th>Certificate</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($participants)): ?>
              <tr><td colspan="5"><div class="empty-state"><i class="fa-solid fa-user-group"></i><h4>No volunteers registered yet</h4></div></td></tr>
            <?php else: foreach ($participants as $p):
              $photo = !empty($p['profile_picture']) ? UPLOAD_URL . $p['profile_picture'] : BASE_URL . '/assets/images/default-avatar.svg';
              $abadge = ['registered'=>'badge-info','attended'=>'badge-success','absent'=>'badge-danger'][$p['attendance_status']];
            ?>
              <tr>
                <td class="table-cell-block" data-label="Volunteer"><div class="d-flex align-center gap-12"><img src="<?= $photo ?>" class="table-avatar"><div><?= clean($p['first_name'].' '.$p['last_name']) ?><br><span class="text-muted" style="font-size:0.78rem;"><?= clean($p['email']) ?></span></div></div></td>
                <td data-label="Registered"><?= date('M j, Y g:i A', strtotime($p['registered_at'])) ?></td>
                <td data-label="Attendance"><span class="badge <?= $abadge ?>"><?= ucfirst($p['attendance_status']) ?></span></td>
                <td data-label="Certificate"><?= $p['certificate_issued'] ? '<span class="badge badge-success"><i class="fa-solid fa-certificate"></i> Issued</span>' : '<span class="badge badge-gray">Not yet</span>' ?></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <?php if ($p['attendance_status'] !== 'attended'): ?>
                      <div class="icon-btn" title="Mark Attended" onclick="participantAction(<?= $p['participant_id'] ?>,'attend')"><i class="fa-solid fa-check" style="color:var(--color-success);"></i></div>
                    <?php endif; ?>
                    <?php if ($p['attendance_status'] === 'attended' && !$p['certificate_issued']): ?>
                      <div class="icon-btn" title="Issue Certificate" onclick="participantAction(<?= $p['participant_id'] ?>,'certify')"><i class="fa-solid fa-certificate" style="color:var(--color-accent);"></i></div>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
async function participantAction(id, action) {
  const res = await apiRequest(BASE_URL + '/admin/actions/participant_actions.php', { method: 'POST', body: { participant_id: id, action } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 900);
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
