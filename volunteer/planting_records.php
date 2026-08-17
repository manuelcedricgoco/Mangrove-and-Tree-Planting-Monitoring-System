<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'Planting Records';
$current_page = 'planting_records';
$breadcrumb = 'Volunteer / Planting Records';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

$sites = $pdo->query("SELECT site_id, site_name, barangay, municipality FROM planting_sites WHERE status='active' ORDER BY site_name")->fetchAll();
$species = $pdo->query("SELECT species_id, common_name FROM tree_species ORDER BY common_name")->fetchAll();
$my_events = $pdo->prepare("SELECT ve.event_id, ve.title FROM event_participants ep JOIN volunteer_events ve ON ve.event_id=ep.event_id WHERE ep.user_id=? ORDER BY ve.event_date DESC");
$my_events->execute([$uid]);
$my_events = $my_events->fetchAll();

$stmt = $pdo->prepare("
  SELECT pr.*, ts.common_name, ps.site_name FROM planting_records pr
  JOIN tree_species ts ON ts.species_id=pr.species_id JOIN planting_sites ps ON ps.site_id=pr.site_id
  WHERE pr.volunteer_id=? ORDER BY pr.created_at DESC
");
$stmt->execute([$uid]);
$records = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card mb-24">
        <div class="toolbar"><h3>Submit New Planting Activity</h3></div>
        <form id="recordForm" enctype="multipart/form-data">
          <div class="form-grid-2" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group"><label class="form-label">Planting Site</label>
              <select name="site_id" class="form-control" required>
                <option value="">Select site</option>
                <?php foreach ($sites as $s): ?><option value="<?= $s['site_id'] ?>" data-barangay="<?= clean($s['barangay']) ?>" data-municipality="<?= clean($s['municipality']) ?>"><?= clean($s['site_name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Related Event (optional)</label>
              <select name="event_id" class="form-control">
                <option value="">None</option>
                <?php foreach ($my_events as $e): ?><option value="<?= $e['event_id'] ?>"><?= clean($e['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-grid-2" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group"><label class="form-label">Tree Species</label>
              <select name="species_id" class="form-control" required>
                <option value="">Select species</option>
                <?php foreach ($species as $sp): ?><option value="<?= $sp['species_id'] ?>"><?= clean($sp['common_name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Quantity</label><input type="number" name="quantity" class="form-control" min="1" required></div>
          </div>
          <div class="form-group"><label class="form-label">Planting Date</label><input type="date" name="planting_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
          <div class="form-group">
            <label class="form-label">GPS Location</label>
            <div class="d-flex gap-8">
              <input type="text" name="latitude" id="latitude" class="form-control" placeholder="Latitude" readonly required>
              <input type="text" name="longitude" id="longitude" class="form-control" placeholder="Longitude" readonly required>
              <button type="button" class="btn btn-outline btn-sm" onclick="captureLocation()"><i class="fa-solid fa-location-crosshairs"></i> Capture</button>
            </div>
            <div class="form-hint" id="gpsStatus">Click "Capture" to record your current GPS coordinates.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Upload Photo Evidence</label>
            <label class="file-upload-drop" id="photoDropZone">
              <i class="fa-solid fa-camera"></i>
              <span class="file-upload-text" id="photoFileText">Click to choose a photo — <strong>no file chosen</strong></span>
              <input type="file" name="photo" id="photoInput" accept="image/*">
            </label>
          </div>
          <div class="form-group"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
          <button type="submit" class="btn btn-primary">Submit Record <i class="fa-solid fa-paper-plane"></i></button>
        </form>
      </div>

      <div class="card">
        <h3 class="mb-16">My Submitted Records</h3>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Site</th><th>Species</th><th>Qty</th><th>Date</th><th>Photo</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($records)): ?>
              <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-seedling"></i><h4>No records submitted yet</h4></div></td></tr>
            <?php else: foreach ($records as $r):
              $badge = ['pending'=>'badge-warning','verified'=>'badge-success','rejected'=>'badge-danger'][$r['status']];
            ?>
              <tr>
                <td data-label="Site"><?= clean($r['site_name']) ?></td>
                <td data-label="Species"><?= clean($r['common_name']) ?></td>
                <td data-label="Qty"><?= (int)$r['quantity'] ?></td>
                <td data-label="Date"><?= date('M j, Y', strtotime($r['planting_date'])) ?></td>
                <td data-label="Photo"><?php if ($r['photo_path']): ?><a href="<?= UPLOAD_URL . $r['photo_path'] ?>" target="_blank"><i class="fa-solid fa-image text-primary"></i></a><?php else: ?>—<?php endif; ?></td>
                <td data-label="Status"><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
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
function captureLocation() {
  const status = document.getElementById('gpsStatus');
  if (!navigator.geolocation) { status.textContent = 'Geolocation is not supported by your browser.'; return; }
  status.textContent = 'Detecting your location...';
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      document.getElementById('latitude').value = pos.coords.latitude.toFixed(7);
      document.getElementById('longitude').value = pos.coords.longitude.toFixed(7);
      status.textContent = 'Location captured successfully.';
    },
    () => { status.textContent = 'Unable to retrieve your location. Please enable GPS/location permissions.'; }
  );
}
const photoInput = document.getElementById('photoInput');
const photoFileText = document.getElementById('photoFileText');
const photoDropZone = document.getElementById('photoDropZone');
if (photoInput) {
  photoInput.addEventListener('change', function () {
    if (this.files && this.files[0]) {
      photoFileText.innerHTML = 'Selected: <strong>' + this.files[0].name + '</strong>';
      photoDropZone.classList.add('has-file');
    } else {
      photoFileText.innerHTML = 'Click to choose a photo — <strong>no file chosen</strong>';
      photoDropZone.classList.remove('has-file');
    }
  });
}

document.getElementById('recordForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const select = this.querySelector('select[name="site_id"]');
  const opt = select.options[select.selectedIndex];
  const formData = new FormData(this);
  formData.append('barangay', opt.dataset.barangay || '');
  formData.append('municipality', opt.dataset.municipality || '');
  const btn = this.querySelector('button[type="submit"]');
  btn.disabled = true;
  const res = await apiRequest(BASE_URL + '/volunteer/actions/record_submit.php', { method: 'POST', body: formData });
  btn.disabled = false;
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 1000);
});
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
