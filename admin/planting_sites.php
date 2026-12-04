<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Planting Sites';
$current_page = 'planting_sites';
$breadcrumb = 'Admin / Planting Sites';
$extra_css = ['dashboard.css'];

$sites = $pdo->query("
  SELECT ps.*,
         (SELECT COUNT(*) FROM planting_records pr WHERE pr.site_id = ps.site_id) records,
         (SELECT COALESCE(SUM(pr.quantity),0) FROM planting_records pr WHERE pr.site_id = ps.site_id AND pr.status = 'verified') trees
  FROM planting_sites ps
  ORDER BY ps.status = 'active' DESC, ps.created_at DESC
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
            <thead><tr><th>Site Name</th><th>Location</th><th>Type</th><th>Area (ha)</th><th>Records</th><th>Verified Trees</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($sites)): ?>
              <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-map-location-dot"></i><h4>No planting sites yet</h4><p>Click "Add Site" to create one.</p></div></td></tr>
            <?php else: foreach ($sites as $s): ?>
              <tr>
                <td data-label="Site Name" style="font-weight:600;"><?= clean($s['site_name']) ?></td>
                <td data-label="Location"><?= clean($s['barangay'].', '.$s['municipality']) ?></td>
                <td data-label="Type"><span class="badge badge-info"><?= clean($s['site_type']) ?></span></td>
                <td data-label="Area (ha)"><?= $s['area_hectares'] !== null ? clean((string) $s['area_hectares']) : '—' ?></td>
                <td data-label="Records"><?= (int)$s['records'] ?></td>
                <td data-label="Verified Trees"><?= number_format((int)$s['trees']) ?></td>
                <td data-label="Status"><span class="badge <?= $s['status']==='active'?'badge-success':'badge-gray' ?>"><?= ucfirst(clean($s['status'])) ?></span></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <button type="button" class="icon-btn" title="Edit" aria-label="Edit <?= clean($s['site_name']) ?>" data-site="<?= json_attr($s) ?>" onclick="openEditModal(JSON.parse(this.dataset.site))"><i class="fa-solid fa-pen"></i></button>
                    <?php if ($s['status'] === 'active'): ?>
                      <button type="button" class="icon-btn" title="<?= (int)$s['records'] > 0 ? 'Deactivate' : 'Delete' ?>" aria-label="Remove <?= clean($s['site_name']) ?>" onclick="deleteSite(<?= (int) $s['site_id'] ?>, <?= (int) $s['records'] ?>)"><i class="fa-solid fa-trash" style="color:var(--color-danger);"></i></button>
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

<!-- Modal: create / edit site -->
<div class="modal-overlay" id="siteModal">
  <div class="modal-box modal-box-lg">
    <div class="modal-header">
      <h3 id="siteModalTitle">Add Planting Site</h3>
      <button type="button" class="modal-close" onclick="closeModal('siteModal')" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form id="siteForm" novalidate>
      <input type="hidden" name="site_id" id="site_id">
      <div class="form-group"><label class="form-label" for="site_name">Site Name *</label><input type="text" name="site_name" id="site_name" class="form-control" maxlength="150" required></div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label" for="barangay">Barangay *</label><input type="text" name="barangay" id="barangay" class="form-control" maxlength="100" required></div>
        <div class="form-group"><label class="form-label" for="municipality">Municipality *</label><input type="text" name="municipality" id="municipality" class="form-control" maxlength="100" required></div>
      </div>
      <div class="form-group"><label class="form-label" for="province">Province *</label><input type="text" name="province" id="province" class="form-control" maxlength="100" required></div>

      <div class="form-group">
        <label class="form-label">Location *</label>
        <div id="sitePickerMap" class="map-picker" aria-label="Click the map to set the site location"></div>
        <div class="form-hint">Click the map to drop the pin, drag it to adjust, or use your current position.</div>
        <div class="form-grid-2 mt-8">
          <div class="form-group" style="margin:0;"><label class="form-label" for="latitude">Latitude</label><input type="number" step="any" min="-90" max="90" name="latitude" id="latitude" class="form-control" required placeholder="14.5995" inputmode="decimal"></div>
          <div class="form-group" style="margin:0;"><label class="form-label" for="longitude">Longitude</label><input type="number" step="any" min="-180" max="180" name="longitude" id="longitude" class="form-control" required placeholder="120.9842" inputmode="decimal"></div>
        </div>
        <button type="button" class="btn btn-outline btn-sm mt-8" id="useMyLocationBtn"><i class="fa-solid fa-location-crosshairs"></i> Use my current location</button>
      </div>

      <div class="form-grid-2">
        <div class="form-group"><label class="form-label" for="area_hectares">Area (hectares)</label><input type="number" step="0.01" min="0" name="area_hectares" id="area_hectares" class="form-control" inputmode="decimal"></div>
        <div class="form-group"><label class="form-label" for="site_type">Site Type</label>
          <select name="site_type" id="site_type" class="form-control">
            <option>Coastal</option><option>Riverine</option><option>Upland</option><option>Urban</option>
          </select>
        </div>
      </div>
      <div class="form-group" id="siteStatusGroup" style="display:none;">
        <label class="form-label" for="site_status">Status</label>
        <select name="status" id="site_status" class="form-control">
          <option value="active">Active — accepts new events and planting records</option>
          <option value="inactive">Inactive — kept for history only</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label" for="description">Description</label><textarea name="description" id="description" class="form-control" rows="3"></textarea></div>
      <button type="submit" class="btn btn-primary btn-block" id="siteSubmitBtn">Save Site <i class="fa-solid fa-check"></i></button>
    </form>
  </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
const DEFAULT_CENTER = [14.5995, 120.9842];
let pickerMap = null, pickerMarker = null;

function setPin(lat, lng, pan = true) {
  if (!pickerMap) return;
  if (!pickerMarker) {
    pickerMarker = L.marker([lat, lng], { draggable: true }).addTo(pickerMap);
    pickerMarker.on('dragend', () => { const p = pickerMarker.getLatLng(); fillCoords(p.lat, p.lng); });
  } else {
    pickerMarker.setLatLng([lat, lng]);
  }
  if (pan) pickerMap.setView([lat, lng], Math.max(pickerMap.getZoom(), 14));
}
function fillCoords(lat, lng) {
  document.getElementById('latitude').value = lat.toFixed(7);
  document.getElementById('longitude').value = lng.toFixed(7);
}
function initPicker() {
  if (typeof L === 'undefined') return; // map library unavailable (offline) — manual entry still works
  if (!pickerMap) {
    pickerMap = L.map('sitePickerMap').setView(DEFAULT_CENTER, 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 19 }).addTo(pickerMap);
    pickerMap.on('click', e => { fillCoords(e.latlng.lat, e.latlng.lng); setPin(e.latlng.lat, e.latlng.lng, false); });
  }
  setTimeout(() => {
    pickerMap.invalidateSize();
    const lat = parseFloat(document.getElementById('latitude').value);
    const lng = parseFloat(document.getElementById('longitude').value);
    if (isFinite(lat) && isFinite(lng)) setPin(lat, lng);
    else { if (pickerMarker) { pickerMap.removeLayer(pickerMarker); pickerMarker = null; } pickerMap.setView(DEFAULT_CENTER, 11); }
  }, 150);
}
['latitude', 'longitude'].forEach(id => document.getElementById(id).addEventListener('change', () => {
  const lat = parseFloat(document.getElementById('latitude').value);
  const lng = parseFloat(document.getElementById('longitude').value);
  if (isFinite(lat) && isFinite(lng)) setPin(lat, lng);
}));
document.getElementById('useMyLocationBtn').addEventListener('click', function () {
  if (!navigator.geolocation) { showToast('Location is not supported on this device.', 'warning'); return; }
  this.disabled = true;
  navigator.geolocation.getCurrentPosition(pos => {
    this.disabled = false;
    fillCoords(pos.coords.latitude, pos.coords.longitude);
    setPin(pos.coords.latitude, pos.coords.longitude);
  }, () => { this.disabled = false; showToast('Could not get your location. Check location permissions.', 'warning'); }, { enableHighAccuracy: true, timeout: 15000 });
});

function openCreateModal() {
  document.getElementById('siteForm').reset();
  document.getElementById('site_id').value = '';
  document.getElementById('siteStatusGroup').style.display = 'none';
  document.getElementById('siteModalTitle').textContent = 'Add Planting Site';
  openModal('siteModal');
  initPicker();
}
function openEditModal(site) {
  document.getElementById('site_id').value = site.site_id;
  document.getElementById('site_name').value = site.site_name;
  document.getElementById('barangay').value = site.barangay;
  document.getElementById('municipality').value = site.municipality;
  document.getElementById('province').value = site.province;
  document.getElementById('latitude').value = site.latitude;
  document.getElementById('longitude').value = site.longitude;
  document.getElementById('area_hectares').value = site.area_hectares ?? '';
  document.getElementById('site_type').value = site.site_type;
  document.getElementById('site_status').value = site.status;
  document.getElementById('siteStatusGroup').style.display = '';
  document.getElementById('description').value = site.description || '';
  document.getElementById('siteModalTitle').textContent = 'Edit Planting Site';
  openModal('siteModal');
  initPicker();
}
document.getElementById('siteForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  if (!this.reportValidity()) return;
  const payload = Object.fromEntries(new FormData(this).entries());
  const btn = document.getElementById('siteSubmitBtn');
  btn.disabled = true;
  const res = await apiRequest(BASE_URL + '/admin/actions/site_actions.php', { method: 'POST', body: { ...payload, action: payload.site_id ? 'update' : 'create' } });
  btn.disabled = false;
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) { closeModal('siteModal'); setTimeout(() => location.reload(), 900); }
});
function deleteSite(id, recordCount) {
  confirmAction({
    title: recordCount > 0 ? 'Deactivate Planting Site?' : 'Delete Planting Site?',
    message: recordCount > 0
      ? 'This site has planting history, so it will be deactivated (kept for records) instead of deleted. You can reactivate it from Edit.'
      : 'Delete this planting site? This cannot be undone.',
    confirmText: recordCount > 0 ? 'Deactivate' : 'Delete',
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
