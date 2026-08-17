<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Settings';
$current_page = 'settings';
$breadcrumb = 'Admin / Settings';
$extra_css = ['dashboard.css'];

$species = $pdo->query("SELECT * FROM tree_species ORDER BY common_name")->fetchAll();
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$me = $stmt->fetch();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">

      <div class="card mb-24" style="text-align:center;">
        <img src="<?= !empty($me['profile_picture']) ? UPLOAD_URL . $me['profile_picture'] : BASE_URL . '/assets/images/default-avatar.svg' ?>" id="profilePreview" style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:3px solid var(--color-primary-light);margin:0 auto 14px;display:block;">
        <div>
          <label class="btn btn-outline btn-sm">Change Photo <input type="file" id="photoInput" accept="image/*" style="display:none;"></label>
        </div>
      </div>

      <div class="settings-grid">
        <div class="card settings-card">
          <h3 class="mb-16">My Profile</h3>
          <form id="profileForm">
            <div class="form-grid-2" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
              <div class="form-group"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= clean($me['first_name']) ?>" required></div>
              <div class="form-group"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= clean($me['last_name']) ?>" required></div>
            </div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= clean($me['email']) ?>" required></div>
            <div class="form-group"><label class="form-label">Phone Number</label><input type="text" name="phone_number" class="form-control" value="<?= clean($me['phone_number']) ?>" required></div>
            <button type="submit" class="btn btn-primary">Save Changes <i class="fa-solid fa-check"></i></button>
          </form>
        </div>

        <div class="card settings-card">
          <h3 class="mb-16">Change Password</h3>
          <form id="passwordForm">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <div class="input-icon-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="current_password" class="form-control" required>
                <i class="fa-solid fa-eye toggle-password" style="cursor:pointer;"></i>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">New Password</label>
              <div class="input-icon-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="new_password" class="form-control" minlength="8" required>
                <i class="fa-solid fa-eye toggle-password" style="cursor:pointer;"></i>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <div class="input-icon-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                <i class="fa-solid fa-eye toggle-password" style="cursor:pointer;"></i>
              </div>
            </div>
            <button type="submit" class="btn btn-secondary">Update Password <i class="fa-solid fa-lock"></i></button>
          </form>
        </div>
      </div>

      <div class="card mt-24">
        <div class="toolbar">
          <h3>Tree Species</h3>
          <button class="btn btn-primary btn-sm" onclick="openModal('speciesModal')"><i class="fa-solid fa-plus"></i> Add Species</button>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Common Name</th><th>Scientific Name</th><th>Category</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($species as $s): ?>
              <tr>
                <td data-label="Common Name" style="font-weight:600;"><?= clean($s['common_name']) ?></td>
                <td data-label="Scientific Name"><em><?= clean($s['scientific_name']) ?></em></td>
                <td data-label="Category"><span class="badge badge-info"><?= clean($s['category']) ?></span></td>
                <td class="table-cell-block" data-label="Actions"><div class="table-actions"><div class="icon-btn" title="Delete" onclick="deleteSpecies(<?= $s['species_id'] ?>)"><i class="fa-solid fa-trash" style="color:var(--color-danger);"></i></div></div></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="speciesModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Add Tree Species</h3><div class="modal-close" onclick="closeModal('speciesModal')"><i class="fa-solid fa-xmark"></i></div></div>
    <form id="speciesForm">
      <div class="form-group"><label class="form-label">Common Name</label><input type="text" name="common_name" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Scientific Name</label><input type="text" name="scientific_name" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Category</label>
        <select name="category" class="form-control"><option>Mangrove</option><option>Upland Tree</option><option>Fruit Tree</option><option>Other</option></select>
      </div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
      <button type="submit" class="btn btn-primary btn-block">Save Species <i class="fa-solid fa-check"></i></button>
    </form>
  </div>
</div>

<script>
document.getElementById('profileForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(this).entries());
  const res = await apiRequest(BASE_URL + '/includes/functions/ajax_profile.php', { method: 'POST', body: { ...payload, action: 'update_profile' } });
  showToast(res.message, res.success ? 'success' : 'danger');
});
document.getElementById('passwordForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(this).entries());
  if (payload.new_password !== payload.confirm_password) { showToast('New passwords do not match.', 'danger'); return; }
  const res = await apiRequest(BASE_URL + '/includes/functions/ajax_profile.php', { method: 'POST', body: { ...payload, action: 'change_password' } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) this.reset();
});
document.getElementById('photoInput').addEventListener('change', async function(){
  if (!this.files[0]) return;
  const fd = new FormData(); fd.append('profile_picture', this.files[0]); fd.append('action', 'upload_photo');
  const res = await apiRequest(BASE_URL + '/includes/functions/ajax_profile.php', { method: 'POST', body: fd });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) document.getElementById('profilePreview').src = res.path;
});
document.getElementById('speciesForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(this).entries());
  const res = await apiRequest(BASE_URL + '/admin/actions/species_actions.php', { method: 'POST', body: { ...payload, action: 'create' } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) { closeModal('speciesModal'); setTimeout(() => location.reload(), 900); }
});
function deleteSpecies(id) {
  confirmAction({
    title: 'Delete Tree Species',
    message: 'Delete this species? Existing records referencing it will be kept.',
    confirmText: 'Delete',
    type: 'danger',
    icon: 'fa-solid fa-trash'
  }, async () => {
    const res = await apiRequest(BASE_URL + '/admin/actions/species_actions.php', { method: 'POST', body: { species_id: id, action: 'delete' } });
    showToast(res.message, res.success ? 'success' : 'danger');
    if (res.success) setTimeout(() => location.reload(), 900);
  });
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
