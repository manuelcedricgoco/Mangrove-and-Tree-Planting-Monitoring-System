<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Planting Sites';
$current_page = 'planting_sites';
$breadcrumb = 'Admin / Planting Sites';
$extra_css = ['dashboard.css'];

$sites = $pdo->query("
  SELECT ps.*, COUNT(pr.record_id) records, COALESCE(SUM(pr.quantity),0) trees
  FROM planting_sites ps LEFT JOIN planting_records pr ON pr.site_id = ps.site_id
  GROUP BY ps.site_id ORDER BY ps.created_at DESC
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
          <h3>Planting Sites</h3>
          <button class="btn btn-primary btn-sm" onclick="openCreateModal()"><i class="fa-solid fa-plus"></i> Add Site</button>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Site Name</th><th>Location</th><th>Type</th><th>Area (ha)</th><th>Records</th><th>Trees</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($sites)): ?>
              <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-map-location-dot"></i><h4>No planting sites yet</h4><p>Click "Add Site" to create one.</p></div></td></tr>
            <?php else: foreach ($sites as $s): ?>
              <tr>
                <td data-label="Site Name" style="font-weight:600;"><?= clean($s['site_name']) ?></td>
                <td data-label="Location"><?= clean($s['barangay'].', '.$s['municipality']) ?></td>
                <td data-label="Type"><span class="badge badge-info"><?= clean($s['site_type']) ?></span></td>
                <td data-label="Area (ha)"><?= $s['area_hectares'] ?: '—' ?></td>
                <td data-label="Records"><?= (int)$s['records'] ?></td>
                <td data-label="Trees"><?= number_format((int)$s['trees']) ?></td>
                <td data-label="Status"><span class="badge <?= $s['status']==='active'?'badge-success':'badge-gray' ?>"><?= ucfirst($s['status']) ?></span></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <div class="icon-btn" title="Edit" onclick='openEditModal(<?= json_encode($s) ?>)'><i class="fa-solid fa-pen"></i></div>
                    <div class="icon-btn" title="Delete" onclick="deleteSite(<?= $s['site_id'] ?>)"><i class="fa-solid fa-trash" style="color:var(--color-danger);"></i></div>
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

<!-- Modal: create / edit site -->
<div class="modal-overlay" id="siteModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="siteModalTitle">Add Planting Site</h3>
      <div class="modal-close" onclick="closeModal('siteModal')"><i class="fa-solid fa-xmark"></i></div>
    </div>
    <form id="siteForm">
      <input type="hidden" name="site_id" id="site_id">
      <div class="form-group"><label class="form-label">Site Name</label><input type="text" name="site_name" id="site_name" class="form-control" required></div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Barangay</label><input type="text" name="barangay" id="barangay" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Municipality</label><input type="text" name="municipality" id="municipality" class="form-control" required></div>
      </div>
      <div class="form-group"><label class="form-label">Province</label><input type="text" name="province" id="province" class="form-control" required></div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Latitude</label><input type="text" name="latitude" id="latitude" class="form-control" required placeholder="14.5995"></div>
        <div class="form-group"><label class="form-label">Longitude</label><input type="text" name="longitude" id="longitude" class="form-control" required placeholder="120.9842"></div>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Area (hectares)</label><input type="number" step="0.01" name="area_hectares" id="area_hectares" class="form-control"></div>
        <div class="form-group"><label class="form-label">Site Type</label>
          <select name="site_type" id="site_type" class="form-control">
            <option>Coastal</option><option>Riverine</option><option>Upland</option><option>Urban</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" id="description" class="form-control" rows="3"></textarea></div>
      <button type="submit" class="btn btn-primary btn-block">Save Site <i class="fa-solid fa-check"></i></button>
    </form>
  </div>
</div>

<script>
function openCreateModal() {
  document.getElementById('siteForm').reset();
  document.getElementById('site_id').value = '';
  document.getElementById('siteModalTitle').textContent = 'Add Planting Site';
  openModal('siteModal');
}
function openEditModal(site) {
  document.getElementById('site_id').value = site.site_id;
  document.getElementById('site_name').value = site.site_name;
  document.getElementById('barangay').value = site.barangay;
  document.getElementById('municipality').value = site.municipality;
  document.getElementById('province').value = site.province;
  document.getElementById('latitude').value = site.latitude;
  document.getElementById('longitude').value = site.longitude;
  document.getElementById('area_hectares').value = site.area_hectares || '';
  document.getElementById('site_type').value = site.site_type;
  document.getElementById('description').value = site.description || '';
  document.getElementById('siteModalTitle').textContent = 'Edit Planting Site';
  openModal('siteModal');
}
document.getElementById('siteForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  const payload = Object.fromEntries(formData.entries());
  const res = await apiRequest(BASE_URL + '/admin/actions/site_actions.php', { method: 'POST', body: { ...payload, action: payload.site_id ? 'update' : 'create' } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) { closeModal('siteModal'); setTimeout(() => location.reload(), 900); }
});
function deleteSite(id) {
  confirmAction({
    title: 'Delete Planting Site',
    message: 'Delete this planting site? This cannot be undone.',
    confirmText: 'Delete',
    type: 'danger',
    icon: 'fa-solid fa-trash'
  }, async () => {
    const res = await apiRequest(BASE_URL + '/admin/actions/site_actions.php', { method: 'POST', body: { site_id: id, action: 'delete' } });
    showToast(res.message, res.success ? 'success' : 'danger');
    if (res.success) setTimeout(() => location.reload(), 900);
  });
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
