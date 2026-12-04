<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Survival Monitoring';
$current_page = 'survival_monitoring';
$breadcrumb = 'Admin / Survival Monitoring';
$extra_css = ['dashboard.css'];

$monitoring = $pdo->query("
  SELECT sm.*, pr.planting_date, pr.quantity, ts.common_name, ps.site_name,
         CONCAT(u.first_name, ' ', u.last_name) recorded_by_name
  FROM survival_monitoring sm
  LEFT JOIN users u ON u.user_id = sm.recorded_by
  JOIN planting_records pr ON pr.record_id = sm.record_id
  JOIN tree_species ts ON ts.species_id = pr.species_id
  JOIN planting_sites ps ON ps.site_id = pr.site_id
  ORDER BY sm.monitoring_date DESC, sm.monitoring_id DESC LIMIT 100
")->fetchAll();

// Verified records (for the "add monitoring" dropdown)
$overall_survival = overall_survival_rate($pdo);
$monitored_count = (int) $pdo->query("SELECT COUNT(DISTINCT sm.record_id) FROM survival_monitoring sm JOIN planting_records pr ON pr.record_id = sm.record_id AND pr.status='verified'")->fetchColumn();
$verified_count  = (int) $pdo->query("SELECT COUNT(*) FROM planting_records WHERE status='verified'")->fetchColumn();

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
      <div class="stats-cards mb-24">
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-primary);"><i class="fa-solid fa-chart-line"></i></div><div><div class="value"><?= $overall_survival !== null ? number_format($overall_survival, 1) . '%' : '—' ?></div><div class="label">Current Survival Rate</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-info);"><i class="fa-solid fa-clipboard-check"></i></div><div><div class="value"><?= $monitored_count ?> / <?= $verified_count ?></div><div class="label">Verified Records Monitored</div></div></div>
      </div>
      <p class="text-muted mb-16" style="font-size:0.8rem;">Survival rate = healthy trees ÷ trees planted. The overall rate uses each record's most recent visit, weighted by quantity planted.</p>
      <div class="card">
        <div class="toolbar">
          <h3>Survival Monitoring Records</h3>
          <button class="btn btn-primary btn-sm" onclick="openModal('monitorModal')"><i class="fa-solid fa-plus"></i> Add Monitoring Record</button>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Site / Species</th><th>Planted</th><th>Healthy</th><th>Dead</th><th>Missing</th><th>Growth Stage</th><th>Survival Rate</th><th>Date</th><th>Recorded By</th></tr></thead>
            <tbody>
            <?php if (empty($monitoring)): ?>
              <tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-chart-line"></i><h4>No survival records yet</h4></div></td></tr>
            <?php else: foreach ($monitoring as $m):
              $color = survival_color((float)$m['survival_rate']);
              $badge = ['green'=>'badge-success','yellow'=>'badge-warning','red'=>'badge-danger'][$color];
            ?>
              <tr>
                <td class="table-cell-block" data-label="Site / Species"><div><strong><?= clean($m['site_name']) ?></strong><div class="text-muted" style="font-size:0.78rem;"><?= clean($m['common_name']) ?></div></div></td>
                <td data-label="Planted"><?= (int)$m['quantity'] ?></td>
                <td data-label="Healthy"><?= (int)$m['healthy_count'] ?></td>
                <td data-label="Dead"><?= (int)$m['dead_count'] ?></td>
                <td data-label="Missing"><?= (int)$m['missing_count'] ?></td>
                <td data-label="Growth Stage"><span class="badge badge-info"><?= clean($m['growth_stage']) ?></span></td>
                <td data-label="Survival Rate"><span class="badge <?= $badge ?>"><?= number_format((float)$m['survival_rate'],1) ?>%</span></td>
                <td data-label="Date"><?= date('M j, Y', strtotime($m['monitoring_date'])) ?></td>
                <td data-label="Recorded By"><?= clean($m['recorded_by_name'] ?? '—') ?></td>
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
    <div class="modal-header"><h3>Add Survival Monitoring Record</h3><button type="button" class="modal-close" onclick="closeModal('monitorModal')" aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>
    <?php if (empty($verified_records)): ?><div class="alert alert-warning mb-16"><i class="fa-solid fa-triangle-exclamation"></i> There are no verified planting records yet. Verify records under Planting Activities first.</div><?php endif; ?>
    <form id="monitorForm">
      <div class="form-group">
        <label class="form-label">Planting Record</label>
        <select name="record_id" id="monitorRecord" class="form-control" required>
          <option value="">Select planting record</option>
          <?php foreach ($verified_records as $r): ?>
            <option value="<?= (int) $r['record_id'] ?>" data-qty="<?= (int) $r['quantity'] ?>" data-planted="<?= clean($r['planting_date']) ?>"><?= clean($r['site_name'].' — '.$r['common_name'].' ('.$r['quantity'].' pcs, '.date('M j, Y', strtotime($r['planting_date'])).')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Monitoring Date</label><input type="date" name="monitoring_date" id="monitorDate" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
      <div class="form-grid-3">
        <div class="form-group"><label class="form-label">Healthy</label><input type="number" min="0" step="1" name="healthy_count" class="form-control monitor-count" inputmode="numeric" required></div>
        <div class="form-group"><label class="form-label">Dead</label><input type="number" min="0" step="1" name="dead_count" class="form-control monitor-count" inputmode="numeric" required></div>
        <div class="form-group"><label class="form-label">Missing</label><input type="number" min="0" step="1" name="missing_count" class="form-control monitor-count" inputmode="numeric" required></div>
      </div>
      <div class="form-hint mb-16" id="monitorPreview" aria-live="polite">Select a planting record to see the planted quantity.</div>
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
function updateMonitorPreview() {
  const opt = document.getElementById('monitorRecord').selectedOptions[0];
  const el = document.getElementById('monitorPreview');
  const date = document.getElementById('monitorDate');
  if (!opt || !opt.value) { el.textContent = 'Select a planting record to see the planted quantity.'; date.min = ''; return; }
  date.min = opt.dataset.planted;
  const qty = parseInt(opt.dataset.qty, 10);
  const vals = [...document.querySelectorAll('.monitor-count')].map(i => parseInt(i.value, 10) || 0);
  const sum = vals.reduce((a, b) => a + b, 0);
  const rate = qty > 0 ? (vals[0] / qty * 100).toFixed(1) : '0.0';
  el.classList.toggle('text-danger', sum > qty);
  el.textContent = sum > qty
    ? `Counts add up to ${sum}, which is more than the ${qty} trees planted.`
    : `Planted: ${qty} · Recorded: ${sum} · Not yet accounted for: ${qty - sum} · Survival: ${rate}%`;
}
document.getElementById('monitorRecord').addEventListener('change', updateMonitorPreview);
document.querySelectorAll('.monitor-count').forEach(i => i.addEventListener('input', updateMonitorPreview));
document.getElementById('monitorForm').addEventListener('submit', async function(e){
  e.preventDefault();
  if (!this.reportValidity()) return;
  const formData = new FormData(this);
  const payload = Object.fromEntries(formData.entries());
  const res = await apiRequest(BASE_URL + '/admin/actions/monitoring_actions.php', { method: 'POST', body: { ...payload, action: 'create' } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) { closeModal('monitorModal'); setTimeout(() => location.reload(), 900); }
});
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
