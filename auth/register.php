<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect(str_replace(BASE_URL, '', dashboard_url_for_role($_SESSION['user_role'])));
}

$page_title = 'Register';
$extra_css = ['auth.css'];
include __DIR__ . '/../includes/partials/head.php';
?>
<div class="auth-shell">
  <div class="auth-visual">
    <a href="<?= BASE_URL ?>/index.php" class="auth-back-link"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
    <svg viewBox="0 0 300 260" xmlns="http://www.w3.org/2000/svg">
      <ellipse cx="150" cy="240" rx="120" ry="14" fill="#ffffff" opacity="0.12"/>
      <path d="M150 220 C120 170 110 120 150 60 C 175 100 182 150 172 200 Z" fill="#ffffff" opacity="0.9"/>
      <path d="M150 130 C 100 100 60 112 45 140 C 80 155 115 148 150 130 Z" fill="#ffffff" opacity="0.75"/>
      <path d="M150 100 C 200 75 240 88 255 115 C 220 130 185 122 150 100 Z" fill="#ffffff" opacity="0.75"/>
    </svg>
    <h2>Join the Movement</h2>
    <p>Register as a Volunteer, Citizen, or Admin to help manage planting activities and community conservation efforts.</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-form-box wide page-transition">
      <div class="auth-logo"><i class="fa-solid fa-seedling"></i> <?= APP_SHORT_NAME ?></div>
      <h1 class="auth-title">Create Your Account</h1>
      <p class="auth-subtitle">Choose your role to continue with registration.</p>

      <div class="step-indicator">
        <div class="step-dot active">1</div><div class="step-line"></div>
        <div class="step-dot">2</div><div class="step-line"></div>
        <div class="step-dot">3</div>
      </div>

      <form id="registerForm" action="<?= BASE_URL ?>/auth/process_register.php" method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <!-- STEP 1: Role -->
        <div class="form-step active">
          <h3 class="mb-16">Choose Your Role</h3>
          <div class="role-picker">
            <label class="role-option selected">
              <input type="radio" name="role" value="volunteer" checked>
              <i class="fa-solid fa-hands-holding-circle"></i>
              <div style="font-weight:700;">Volunteer</div>
              <div class="text-muted" style="font-size:0.8rem;">Join planting events & record activities</div>
            </label>
            <label class="role-option">
              <input type="radio" name="role" value="citizen">
              <i class="fa-solid fa-people-group"></i>
              <div style="font-weight:700;">Citizen</div>
              <div class="text-muted" style="font-size:0.8rem;">Report concerns & follow progress</div>
            </label>
            <label class="role-option">
              <input type="radio" name="role" value="admin">
              <i class="fa-solid fa-user-shield"></i>
              <div style="font-weight:700;">Admin</div>
              <div class="text-muted" style="font-size:0.8rem;">Manage programs, events, and monitoring</div>
            </label>
          </div>
          <button type="button" class="btn btn-primary btn-block mt-24 btn-next-step">Continue <i class="fa-solid fa-arrow-right"></i></button>
        </div>

        <!-- STEP 2: Personal Info -->
        <div class="form-step">
          <h3 class="mb-16">Personal Information</h3>
          <div class="form-grid-3">
            <div class="form-group"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control"></div>
            <div class="form-group"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" required></div>
          </div>
          <div class="form-grid-2">
            <div class="form-group"><label class="form-label">Birthdate</label><input type="date" name="birthdate" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Gender</label>
              <select name="gender" class="form-control" required>
                <option value="">Select</option><option>Male</option><option>Female</option><option>Other</option>
              </select>
            </div>
          </div>
          <div class="form-group"><label class="form-label">Complete Address</label><input type="text" name="address" class="form-control" placeholder="House No., Street" required></div>
          <div class="form-grid-3">
            <div class="form-group"><label class="form-label">Barangay</label><input type="text" name="barangay" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Municipality/City</label><input type="text" name="municipality" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Province</label><input type="text" name="province" class="form-control" required></div>
          </div>
          <div class="form-group"><label class="form-label">Phone Number</label><input type="text" name="phone_number" class="form-control" placeholder="09XXXXXXXXX" required></div>
          <div class="d-flex gap-12 mt-16">
            <button type="button" class="btn btn-outline btn-block btn-prev-step"><i class="fa-solid fa-arrow-left"></i> Back</button>
            <button type="button" class="btn btn-primary btn-block btn-next-step">Continue <i class="fa-solid fa-arrow-right"></i></button>
          </div>
        </div>

        <!-- STEP 3: Account + Photo -->
        <div class="form-step">
          <h3 class="mb-16">Account Details</h3>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <div class="input-icon-group"><i class="fa-solid fa-envelope"></i><input type="email" name="email" class="form-control" required></div>
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">Password</label>
              <div class="input-icon-group"><i class="fa-solid fa-lock"></i><input type="password" id="password" name="password" class="form-control" minlength="8" required><i class="fa-solid fa-eye toggle-password"></i></div>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm Password</label>
              <div class="input-icon-group"><i class="fa-solid fa-lock"></i><input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8" required><i class="fa-solid fa-eye toggle-password"></i></div>
            </div>
          </div>
          <div class="form-error" id="passwordMatchError" style="display:none;">Passwords do not match.</div>
          <div class="form-hint mb-16">Minimum 8 characters.</div>

          <label class="form-label">Profile Picture (optional)</label>
          <label class="upload-drop">
            <img id="avatarPreview" class="upload-preview" src="#" alt="">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <div class="upload-default-text">
              <div>Click to upload a profile picture</div>
              <div class="form-hint">JPG, PNG or WEBP — max 5MB</div>
            </div>
            <div class="upload-change-text">Click to change photo</div>
            <input type="file" id="profile_picture" name="profile_picture" accept="image/*" style="display:none;">
          </label>

          <div class="d-flex gap-12 mt-24">
            <button type="button" class="btn btn-outline btn-block btn-prev-step"><i class="fa-solid fa-arrow-left"></i> Back</button>
            <button type="submit" class="btn btn-primary btn-block">Create Account <i class="fa-solid fa-check"></i></button>
          </div>
        </div>
      </form>
      <div class="auth-footer-link">Already have an account? <a href="<?= BASE_URL ?>/auth/login.php" class="text-primary" style="font-weight:600;">Login here</a></div>
    </div>
  </div>
</div>
<?php $extra_js = ['auth.js']; include __DIR__ . '/../includes/partials/scripts.php'; ?>