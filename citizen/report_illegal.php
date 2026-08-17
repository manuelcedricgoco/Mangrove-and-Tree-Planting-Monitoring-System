<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('citizen');

$page_title = 'Report Illegal Cutting';
$current_page = 'report_illegal';
$breadcrumb = 'Citizen / Report Illegal Cutting';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM reports WHERE reported_by = ? AND report_type='illegal_cutting' ORDER BY created_at DESC");
$stmt->execute([$uid]);
$reports = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card mb-24">
        <h3 class="mb-16">File a New Report</h3>
        <div class="form-error" id="reportFormError" style="display:none;background:rgba(225,29,72,0.1);padding:10px 14px;border-radius:10px;margin-bottom:16px;"></div>
        <form id="reportForm" enctype="multipart/form-data" novalidate>
          <div class="form-group"><label class="form-label">Title</label><input type="text" name="title" id="title" class="form-control" placeholder="e.g. Illegal cutting near coastal area" required></div>
          <div class="form-group"><label class="form-label">Description</label><textarea name="description" id="description" class="form-control" rows="4" placeholder="Describe what you observed in detail..." required></textarea></div>
          <div class="form-grid-2">
            <div class="form-group"><label class="form-label">Barangay</label><input type="text" name="barangay" class="form-control"></div>
            <div class="form-group"><label class="form-label">Municipality</label><input type="text" name="municipality" class="form-control"></div>
          </div>
          <div class="form-group">
            <label class="form-label">GPS Location (optional)</label>
            <div class="gps-group">
              <input type="text" name="latitude" id="latitude" class="form-control" placeholder="Latitude" readonly>
              <input type="text" name="longitude" id="longitude" class="form-control" placeholder="Longitude" readonly>
              <button type="button" class="btn btn-outline btn-sm" onclick="captureLocation()"><i class="fa-solid fa-location-crosshairs"></i> Capture</button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Upload Evidence (photo)</label>
            <label class="file-upload-drop" id="evidenceDropZone">
              <i class="fa-solid fa-camera"></i>
              <span class="file-upload-text" id="evidenceFileText">Click to choose a photo — <strong>no file chosen</strong></span>
              <input type="file" name="evidence" id="evidenceInput" accept="image/*">
            </label>
          </div>
          <button type="submit" class="btn btn-danger">Submit Report <i class="fa-solid fa-paper-plane"></i></button>
        </form>
      </div>

      <div class="card">
        <h3 class="mb-16">My Reports</h3>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Title</th><th>Location</th><th>Evidence</th><th>Status</th><th>Filed</th></tr></thead>
            <tbody>
            <?php if (empty($reports)): ?>
              <tr><td colspan="5"><div class="empty-state"><i class="fa-solid fa-flag"></i><h4>No reports filed yet</h4></div></td></tr>
            <?php else: foreach ($reports as $r):
              $badge = ['pending'=>'badge-warning','under_review'=>'badge-info','resolved'=>'badge-success','dismissed'=>'badge-gray'][$r['status']];
            ?>
              <tr>
                <td data-label="Title" style="font-weight:600;"><?= clean($r['title']) ?></td>
                <td data-label="Location"><?= clean(trim(($r['barangay'] ?? '').' '.($r['municipality'] ?? ''))) ?: '—' ?></td>
                <td data-label="Evidence"><?php if ($r['evidence_path']): ?><a href="<?= UPLOAD_URL . $r['evidence_path'] ?>" target="_blank"><i class="fa-solid fa-image text-primary"></i></a><?php else: ?>—<?php endif; ?></td>
                <td data-label="Status"><span class="badge <?= $badge ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
                <td data-label="Filed"><?= time_ago($r['created_at']) ?></td>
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
  if (!navigator.geolocation) return;
  navigator.geolocation.getCurrentPosition((pos) => {
    document.getElementById('latitude').value = pos.coords.latitude.toFixed(7);
    document.getElementById('longitude').value = pos.coords.longitude.toFixed(7);
    showToast('Location captured.', 'success');
  }, () => showToast('Unable to get your location.', 'warning'));
}

// Custom file upload preview (replaces default "Choose File" button look)
const evidenceInput = document.getElementById('evidenceInput');
const evidenceFileText = document.getElementById('evidenceFileText');
const evidenceDropZone = document.getElementById('evidenceDropZone');
if (evidenceInput) {
  evidenceInput.addEventListener('change', function () {
    if (this.files && this.files[0]) {
      evidenceFileText.innerHTML = 'Selected: <strong>' + this.files[0].name + '</strong>';
      evidenceDropZone.classList.add('has-file');
    } else {
      evidenceFileText.innerHTML = 'Click to choose a photo — <strong>no file chosen</strong>';
      evidenceDropZone.classList.remove('has-file');
    }
  });
}

// Custom inline validation (replaces native browser tooltip, which can overflow narrow screens)
function validateReportForm() {
  const errorBox = document.getElementById('reportFormError');
  const title = document.getElementById('title').value.trim();
  const description = document.getElementById('description').value.trim();
  const errors = [];
  if (!title) errors.push('Title is required.');
  if (!description) errors.push('Description is required.');
  if (errors.length) {
    errorBox.textContent = errors.join(' ');
    errorBox.style.display = 'block';
    errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return false;
  }
  errorBox.style.display = 'none';
  return true;
}

document.getElementById('reportForm').addEventListener('submit', async function(e){
  e.preventDefault();
  if (!validateReportForm()) return;
  const btn = this.querySelector('button[type="submit"]');
  btn.disabled = true;
  const res = await apiRequest(BASE_URL + '/citizen/actions/report_submit.php', { method: 'POST', body: new FormData(this) });
  btn.disabled = false;
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 1000);
});
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>