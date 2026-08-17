<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'Profile';
$current_page = 'profile';
$breadcrumb = 'Volunteer / Profile';
$extra_css = ['dashboard.css'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$me = $stmt->fetch();
$photo = !empty($me['profile_picture']) ? UPLOAD_URL . $me['profile_picture'] : BASE_URL . '/assets/images/default-avatar.svg';

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card mb-24" style="text-align:center;">
        <img src="<?= $photo ?>" id="profilePreview" style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:3px solid var(--color-primary-light);margin-bottom:14px;">
        <div>
          <label class="btn btn-outline btn-sm">Change Photo <input type="file" id="photoInput" accept="image/*" style="display:none;"></label>
        </div>
      </div>
      <div class="settings-grid">
        <div class="card settings-card">
          <h3 class="mb-16">Personal Information</h3>
          <form id="profileForm">
            <div class="form-grid-2">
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
    </div>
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
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>