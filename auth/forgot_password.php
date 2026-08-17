<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    redirect(str_replace(BASE_URL, '', dashboard_url_for_role($_SESSION['user_role'])));
}

$page_title = 'Forgot Password';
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
    <h2>Recover Your Account</h2>
    <p>Don't worry! We'll help you reset your password and regain access to your account.</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-form-box page-transition">
      <div class="auth-logo"><i class="fa-solid fa-lock"></i> <?= APP_SHORT_NAME ?></div>
      <h1 class="auth-title">Forgot Password?</h1>
      <p class="auth-subtitle">Enter your email address and we'll send you a link to reset your password.</p>

      <div class="form-error" id="forgotError" style="display:none;background:rgba(225,29,72,0.1);padding:12px 14px;border-radius:10px;"></div>
      <div id="successMessage" style="display:none;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);padding:12px 14px;border-radius:10px;margin-bottom:20px;">
        <i class="fa-solid fa-circle-check" style="color:var(--color-success); margin-right:8px;"></i>
        <span style="color:var(--color-success);" id="successText"></span>
      </div>

      <form id="forgotPasswordForm" action="<?= BASE_URL ?>/auth/process_forgot_password.php" method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-icon-group">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Send Reset Link <i class="fa-solid fa-arrow-right"></i></button>
      </form>

      <div class="auth-footer-link">
        Remembered your password? <a href="<?= BASE_URL ?>/auth/login.php" class="text-primary" style="font-weight:600;">Login here</a>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('forgotPasswordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = document.querySelector('input[name="email"]').value.trim();
  const formData = new FormData();
  formData.append('email', email);
  formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);

  try {
    const response = await fetch('<?= BASE_URL ?>/auth/process_forgot_password.php', {
      method: 'POST',
      body: formData
    });
    const data = await response.json();

    if (data.success) {
      document.getElementById('forgotError').style.display = 'none';
      document.getElementById('successMessage').style.display = 'block';
      document.getElementById('successText').textContent = data.message;
      document.getElementById('forgotPasswordForm').reset();
    } else {
      document.getElementById('successMessage').style.display = 'none';
      document.getElementById('forgotError').style.display = 'block';
      document.getElementById('forgotError').textContent = data.message;
    }
  } catch (err) {
    document.getElementById('forgotError').style.display = 'block';
    document.getElementById('forgotError').textContent = 'An error occurred. Please try again.';
  }
});
</script>

<?php $extra_js = ['auth.js']; include __DIR__ . '/../includes/partials/scripts.php'; ?>
