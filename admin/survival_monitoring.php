<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Survival Monitoring';
$current_page = 'survival_monitoring';
$breadcrumb = 'Admin / Survival Monitoring';
$extra_css = ['dashboard.css'];

$monitoring = $pdo->query("
  SELECT sm.*, pr.planting_date, pr.quantity, ts.common_name, ps.site_name
  FROM survival_monitoring sm
  JOIN planting_records pr ON pr.record_id = sm.record_id
  JOIN tree_species ts ON ts.species_id = pr.species_id
  JOIN planting_sites ps ON ps.site_id = pr.site_id
  ORDER BY sm.monitoring_date DESC LIMIT 100
")->fetchAll();

// Verified records (for the "add monitoring" dropdown)
$verified_records = $pdo->query("
  SELECT pr.record_id, pr.planting_date, pr.quantity, ts.common_name, ps.site_name
  FROM planting_records pr JOIN tree_species ts ON ts.species_id = pr.species_id JOIN planting_sites ps ON ps.site_id = pr.site_id
  WHERE pr.status = 'verified' ORDER BY pr.planting_date DESC
")->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <div class="toolbar">
          <h3>Survival Monitoring Records</h3>
          <button class="btn btn-primary btn-sm" onclick="openModal('monitorModal')"><i class="fa-solid fa-plus"></i> Add Monitoring Record</button>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Site / Species</th><th>Planted</th><th>Healthy</th><th>Dead</th><th>Missing</th><th>Growth Stage</th><th>Survival Rate</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (empty($monitoring)): ?>
              <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-chart-line"></i><h4>No survival records yet</h4></div></td></tr>
            <?php else: foreach ($monitoring as $m):
              $color = survival_color((float)$m['survival_rate']);
              $badge = ['green'=>'badge-success','yellow'=>'badge-warning','red'=>'badge-danger'][$color];
            ?>
              <tr>
                <td class="table-cell-block" data-label="Site / Species"><strong><?= clean($m['site_name']) ?></strong><br><span class="text-muted" style="font-size:0.78rem;"><?= clean($m['common_name']) ?></span></td>
                <td data-label="Planted"><?= (int)$m['quantity'] ?></td>
                <td data-label="Healthy"><?= (int)$m['healthy_count'] ?></td>
                <td data-label="Dead"><?= (int)$m['dead_count'] ?></td>
                <td data-label="Missing"><?= (int)$m['missing_count'] ?></td>
                <td data-label="Growth Stage"><span class="badge badge-info"><?= clean($m['growth_stage']) ?></span></td>
                <td data-label="Survival Rate"><span class="badge <?= $badge ?>"><?= number_format((float)$m['survival_rate'],1) ?>%</span></td>
                <td data-label="Date"><?= date('M j, Y', strtotime($m['monitoring_date'])) ?></td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="monitorModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Add Survival Monitoring Record</h3><div class="modal-close" onclick="closeModal('monitorModal')"><i class="fa-solid fa-xmark"></i></div></div>
    <form id="monitorForm">
      <div class="form-group">
        <label class="form-label">Planting Record</label>
        <select name="record_id" class="form-control" required>
          <option value="">Select planting record</option>
          <?php foreach ($verified_records as $r): ?>
            <option value="<?= $r['record_id'] ?>" data-qty="<?= $r['quantity'] ?>"><?= clean($r['site_name'].' — '.$r['common_name'].' ('.$r['quantity'].' pcs, '.date('M j, Y', strtotime($r['planting_date'])).')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Monitoring Date</label><input type="date" name="monitoring_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
      <div class="form-grid-2" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
        <div class="form-group"><label class="form-label">Healthy</label><input type="number" min="0" name="healthy_count" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Dead</label><input type="number" min="0" name="dead_count" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Missing</label><input type="number" min="0" name="missing_count" class="form-control" required></div>
      </div>
      <div class="form-group"><label class="form-label">Growth Stage</label>
        <select name="growth_stage" class="form-control">
          <option>Seedling</option><option>Sapling</option><option>Juvenile</option><option>Mature</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
      <button type="submit" class="btn btn-primary btn-block">Save Record <i class="fa-solid fa-check"></i></button>
    </form>
  </div>
</div>
<script>
document.getElementById('monitorForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const formData = new FormData(this);
  const payload = Object.fromEntries(formData.entries());
  const res = await apiRequest(BASE_URL + '/admin/actions/monitoring_actions.php', { method: 'POST', body: { ...payload, action: 'create' } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) { closeModal('monitorModal'); setTimeout(() => location.reload(), 900); }
});
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
