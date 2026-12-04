<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Volunteers';
$current_page = 'volunteers';
$breadcrumb = 'Admin / Volunteers';
$extra_css = ['dashboard.css'];

$stmt = $pdo->query("
  SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone_number, u.barangay, u.municipality,
         u.profile_picture, u.status, u.created_at,
         (SELECT COUNT(*) FROM event_participants ep WHERE ep.user_id = u.user_id) events_joined,
         (SELECT COALESCE(SUM(pr.quantity),0) FROM planting_records pr WHERE pr.volunteer_id = u.user_id AND pr.status='verified') trees_planted
  FROM users u
  WHERE u.role = 'volunteer'
  ORDER BY u.status = 'pending' DESC, u.created_at DESC
");
$volunteers = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <h3 class="mb-16">All Volunteers</h3>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Volunteer</th><th>Contact</th><th>Events Joined</th><th>Trees Planted</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($volunteers)): ?>
              <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-hands-holding-circle"></i><h4>No volunteers yet</h4></div></td></tr>
            <?php else: foreach ($volunteers as $v):
              $photo = !empty($v['profile_picture']) ? UPLOAD_URL . $v['profile_picture'] : BASE_URL . '/assets/images/default-avatar.svg';
              $status_badge = ['pending'=>'badge-warning','active'=>'badge-success','suspended'=>'badge-danger','archived'=>'badge-archived','rejected'=>'badge-gray'][$v['status']];
            ?>
              <tr>
                <td class="table-cell-block" data-label="Volunteer"><div class="d-flex align-center gap-12"><img src="<?= $photo ?>" class="table-avatar"><div><div style="font-weight:600;"><?= clean($v['first_name'].' '.$v['last_name']) ?></div><div class="text-muted" style="font-size:0.78rem;"><?= clean($v['barangay'].', '.$v['municipality']) ?></div></div></div></td>
                <td data-label="Contact"><?= clean($v['email']) ?><br><span class="text-muted"><?= clean($v['phone_number']) ?></span></td>
                <td data-label="Events Joined"><?= (int)$v['events_joined'] ?></td>
                <td data-label="Trees Planted"><?= number_format((int)$v['trees_planted']) ?></td>
                <td data-label="Status"><span class="badge <?= $status_badge ?>"><?= ucfirst($v['status']) ?></span></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <?php if ($v['status'] === 'pending'): ?>
                      <div class="icon-btn" title="Approve" onclick="userAction(<?= $v['user_id'] ?>,'approve')"><i class="fa-solid fa-check" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Reject" onclick="userAction(<?= $v['user_id'] ?>,'reject')"><i class="fa-solid fa-xmark" style="color:var(--color-danger);"></i></div>
                    <?php elseif ($v['status'] === 'active'): ?>
                      <div class="icon-btn" title="Suspend" onclick="userAction(<?= $v['user_id'] ?>,'suspend')"><i class="fa-solid fa-ban" style="color:var(--color-warning);"></i></div>
                      <div class="icon-btn" title="Archive" onclick="userAction(<?= $v['user_id'] ?>,'archive')"><i class="fa-solid fa-box-archive" style="color:var(--text-muted);"></i></div>
                    <?php elseif ($v['status'] === 'archived'): ?>
                      <div class="icon-btn" title="Cancel/Restore" onclick="userAction(<?= $v['user_id'] ?>,'activate')"><i class="fa-solid fa-rotate-left" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Delete" onclick="userAction(<?= $v['user_id'] ?>,'delete')"><i class="fa-solid fa-trash" style="color:var(--color-danger);"></i></div>
                    <?php else: ?>
                      <div class="icon-btn" title="Reactivate" onclick="userAction(<?= $v['user_id'] ?>,'activate')"><i class="fa-solid fa-rotate-left" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Archive" onclick="userAction(<?= $v['user_id'] ?>,'archive')"><i class="fa-solid fa-box-archive" style="color:var(--text-muted);"></i></div>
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
<?php $extra_js = ['user-actions.js']; include __DIR__ . '/../includes/partials/scripts.php'; ?>
