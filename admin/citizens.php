<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Citizens';
$current_page = 'citizens';
$breadcrumb = 'Admin / Citizens';
$extra_css = ['dashboard.css'];

$stmt = $pdo->query("
  SELECT u.user_id, u.first_name, u.last_name, u.email, u.barangay, u.municipality, u.profile_picture, u.status, u.created_at,
         (SELECT COUNT(*) FROM reports r WHERE r.reported_by = u.user_id) reports_filed,
         vr.status AS vol_request_status, vr.reason AS vol_request_reason, vr.request_id AS vol_request_id
  FROM users u
  LEFT JOIN volunteer_requests vr ON vr.request_id = (
      SELECT vr2.request_id FROM volunteer_requests vr2
      WHERE vr2.user_id = u.user_id ORDER BY vr2.requested_at DESC LIMIT 1
  )
  WHERE u.role = 'citizen'
  ORDER BY u.created_at DESC
");
$citizens = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <h3 class="mb-16">All Citizens</h3>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Citizen</th><th>Location</th><th>Reports Filed</th><th>Volunteer Request</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($citizens)): ?>
              <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-people-group"></i><h4>No citizens registered yet</h4></div></td></tr>
            <?php else: foreach ($citizens as $c):
              $photo = !empty($c['profile_picture']) ? UPLOAD_URL . $c['profile_picture'] : BASE_URL . '/assets/images/default-avatar.svg';
              $status_badge = ['pending'=>'badge-warning','active'=>'badge-success','suspended'=>'badge-danger','archived'=>'badge-archived','rejected'=>'badge-gray'][$c['status']];
              $vr_badge = ['pending'=>'badge-warning','approved'=>'badge-success','rejected'=>'badge-gray','cancelled'=>'badge-gray'][$c['vol_request_status'] ?? ''] ?? null;
            ?>
              <tr>
                <td class="table-cell-block" data-label="Citizen"><div class="d-flex align-center gap-12"><img src="<?= $photo ?>" class="table-avatar"><div><div style="font-weight:600;"><?= clean($c['first_name'].' '.$c['last_name']) ?></div><div class="text-muted" style="font-size:0.78rem;"><?= clean($c['email']) ?></div></div></div></td>
                <td data-label="Location"><?= clean($c['barangay'].', '.$c['municipality']) ?></td>
                <td data-label="Reports Filed"><?= (int)$c['reports_filed'] ?></td>
                <td data-label="Volunteer Request">
                  <?php if ($vr_badge): ?>
                    <span class="badge <?= $vr_badge ?>" title="<?= clean($c['vol_request_reason'] ?? '') ?>"><?= ucfirst($c['vol_request_status']) ?></span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td data-label="Status"><span class="badge <?= $status_badge ?>"><?= ucfirst($c['status']) ?></span></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <?php if ($c['status'] === 'active'): ?>
                      <div class="icon-btn" title="Suspend" onclick="userAction(<?= $c['user_id'] ?>,'suspend')"><i class="fa-solid fa-ban" style="color:var(--color-warning);"></i></div>
                      <div class="icon-btn" title="Archive" onclick="userAction(<?= $c['user_id'] ?>,'archive')"><i class="fa-solid fa-box-archive" style="color:var(--text-muted);"></i></div>
                    <?php elseif ($c['status'] === 'archived'): ?>
                      <div class="icon-btn" title="Cancel/Restore" onclick="userAction(<?= $c['user_id'] ?>,'activate')"><i class="fa-solid fa-rotate-left" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Delete" onclick="userAction(<?= $c['user_id'] ?>,'delete')"><i class="fa-solid fa-trash" style="color:var(--color-danger);"></i></div>
                    <?php else: ?>
                      <div class="icon-btn" title="Reactivate" onclick="userAction(<?= $c['user_id'] ?>,'activate')"><i class="fa-solid fa-rotate-left" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Archive" onclick="userAction(<?= $c['user_id'] ?>,'archive')"><i class="fa-solid fa-box-archive" style="color:var(--text-muted);"></i></div>
                    <?php endif; ?>
                    <?php if ($c['status'] !== 'archived'): ?>
                    <div class="icon-btn" title="Approve as Volunteer" onclick="userAction(<?= $c['user_id'] ?>,'make_volunteer')"><i class="fa-solid fa-hands-holding-circle" style="color:var(--color-primary);"></i></div>
                    <?php endif; ?>
                    <?php if (($c['vol_request_status'] ?? '') === 'pending'): ?>
                    <div class="icon-btn" title="Decline Volunteer Request" onclick="userAction(<?= $c['user_id'] ?>,'reject_volunteer_request')"><i class="fa-solid fa-hand" style="color:var(--color-danger, #dc2626);"></i></div>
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
