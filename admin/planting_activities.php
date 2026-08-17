<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Planting Activities';
$current_page = 'planting_activities';
$breadcrumb = 'Admin / Planting Activities';
$extra_css = ['dashboard.css'];

$status_f = $_GET['status'] ?? '';
$where = '1=1'; $params = [];
if (in_array($status_f, ['pending','verified','rejected'], true)) { $where = 'pr.status = ?'; $params[] = $status_f; }

$stmt = $pdo->prepare("
  SELECT pr.*, u.first_name, u.last_name, ts.common_name, ps.site_name
  FROM planting_records pr
  JOIN users u ON u.user_id = pr.volunteer_id
  JOIN tree_species ts ON ts.species_id = pr.species_id
  JOIN planting_sites ps ON ps.site_id = pr.site_id
  WHERE $where ORDER BY pr.created_at DESC LIMIT 100
");
$stmt->execute($params);
$records = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <div class="toolbar">
          <h3>Planting Activities</h3>
          <div class="filter-group">
            <a href="?status=" class="btn btn-sm <?= $status_f===''?'btn-primary':'btn-outline' ?>">All</a>
            <a href="?status=pending" class="btn btn-sm <?= $status_f==='pending'?'btn-primary':'btn-outline' ?>">Pending</a>
            <a href="?status=verified" class="btn btn-sm <?= $status_f==='verified'?'btn-primary':'btn-outline' ?>">Verified</a>
            <a href="?status=rejected" class="btn btn-sm <?= $status_f==='rejected'?'btn-primary':'btn-outline' ?>">Rejected</a>
          </div>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Volunteer</th><th>Site</th><th>Species</th><th>Qty</th><th>Date</th><th>Location</th><th>Photo</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($records)): ?>
              <tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-seedling"></i><h4>No planting records found</h4></div></td></tr>
            <?php else: foreach ($records as $r):
              $badge = ['pending'=>'badge-warning','verified'=>'badge-success','rejected'=>'badge-danger'][$r['status']];
            ?>
              <tr>
                <td data-label="Volunteer"><?= clean($r['first_name'].' '.$r['last_name']) ?></td>
                <td data-label="Site"><?= clean($r['site_name']) ?></td>
                <td data-label="Species"><?= clean($r['common_name']) ?></td>
                <td data-label="Qty"><?= (int)$r['quantity'] ?></td>
                <td data-label="Date"><?= date('M j, Y', strtotime($r['planting_date'])) ?></td>
                <td data-label="Location" style="font-size:0.78rem;"><?= (float)$r['latitude'] ?>, <?= (float)$r['longitude'] ?></td>
                <td data-label="Photo"><?php if ($r['photo_path']): ?><a href="<?= UPLOAD_URL . $r['photo_path'] ?>" target="_blank"><i class="fa-solid fa-image text-primary"></i></a><?php else: ?>—<?php endif; ?></td>
                <td data-label="Status"><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <?php if ($r['status'] === 'pending'): ?>
                      <div class="icon-btn" title="Verify" onclick="recordAction(<?= $r['record_id'] ?>,'verify')"><i class="fa-solid fa-check" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Reject" onclick="recordAction(<?= $r['record_id'] ?>,'reject')"><i class="fa-solid fa-xmark" style="color:var(--color-danger);"></i></div>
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
const RECORD_ACTION_CONFIG = {
  verify: { title: 'Verify Planting Record?', message: 'This record will be marked as verified and counted toward the volunteer\'s totals.', icon: 'fa-solid fa-check', type: 'success', confirmText: 'Verify' },
  reject: { title: 'Reject Planting Record?', message: 'This record will be marked as rejected and will not count toward totals.', icon: 'fa-solid fa-xmark', type: 'danger', confirmText: 'Reject' },
};
function recordAction(id, action) {
  const cfg = RECORD_ACTION_CONFIG[action] || { title: 'Are you sure?', message: 'Please confirm this action.', icon: 'fa-solid fa-circle-question', type: 'primary', confirmText: 'Confirm' };
  confirmAction(cfg, () => runRecordAction(id, action));
}
async function runRecordAction(id, action) {
  const res = await apiRequest(BASE_URL + '/admin/actions/record_actions.php', { method: 'POST', body: { record_id: id, action } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 900);
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
