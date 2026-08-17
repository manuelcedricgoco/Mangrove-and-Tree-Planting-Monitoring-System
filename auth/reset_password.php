<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    redirect(str_replace(BASE_URL, '', dashboard_url_for_role($_SESSION['user_role'])));
}

$page_title = 'Reset Password';
$extra_css = ['auth.css'];

$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';
$error = '';
$token_valid = false;

// Validate token
if (!empty($token) && !empty($email)) {
    $reset_token_hash = hash('sha256', $token);
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND password_reset_token = ? AND password_reset_expires > NOW()');
    $stmt->execute([$email, $reset_token_hash]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = 'Invalid or expired reset link. Please request a new one.';
    } else {
        $token_valid = true;
    }
}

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
    <h2>Secure Your Account</h2>
    <p>Create a strong new password to protect your account.</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-form-box page-transition">
      <div class="auth-logo"><i class="fa-solid fa-lock"></i> <?= APP_SHORT_NAME ?></div>
      <h1 class="auth-title">Reset Password</h1>
      <p class="auth-subtitle">Enter your new password below.</p>

      <?php if (!empty($error)): ?>
        <div class="badge badge-danger mb-16" style="background:rgba(239,68,68,0.1); padding:12px 14px; border-radius:10px;">
          <i class="fa-solid fa-circle-xmark"></i> <?= htmlspecialchars($error) ?>
        </div>
        <div style="margin-top: 24px;">
          <p>Need a new reset link? <a href="<?= BASE_URL ?>/auth/forgot_password.php" class="text-primary" style="font-weight:600;">Request one here</a></p>
        </div>
      <?php elseif ($token_valid): ?>
        <div class="form-error" id="resetError" style="display:none;background:rgba(225,29,72,0.1);padding:12px 14px;border-radius:10px;"></div>
        <div id="successMessage" style="display:none;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);padding:12px 14px;border-radius:10px;margin-bottom:20px;">
          <i class="fa-solid fa-circle-check" style="color:var(--color-success); margin-right:8px;"></i>
          <span style="color:var(--color-success);">Password reset successful! Redirecting to login...</span>
        </div>

        <form id="resetPasswordForm" action="<?= BASE_URL ?>/auth/process_reset_password.php" method="POST" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
          <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">

          <div class="form-group">
            <label class="form-label">New Password</label>
            <div class="input-icon-group">
              <i class="fa-solid fa-lock"></i>
              <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required minlength="8">
              <i class="fa-solid fa-eye toggle-password" style="cursor:pointer;"></i>
            </div>
            <div class="form-hint">Password must be at least 8 characters long.</div>
          </div>

          <div class="form-group">
            <label class="form-label">Confirm Password</label>
            <div class="input-icon-group">
              <i class="fa-solid fa-lock"></i>
              <input type="password" name="password_confirm" id="password_confirm" class="form-control" placeholder="••••••••" required minlength="8">
              <i class="fa-solid fa-eye toggle-password" style="cursor:pointer;"></i>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Reset Password <i class="fa-solid fa-arrow-right"></i></button>
        </form>
      <?php else: ?>
        <div class="badge badge-warning mb-16" style="background:rgba(245,158,11,0.1); padding:12px 14px; border-radius:10px;">
          <i class="fa-solid fa-triangle-exclamation"></i> Invalid reset link. Please check your email or request a new link.
        </div>
      <?php endif; ?>

      <div class="auth-footer-link">
        <a href="<?= BASE_URL ?>/auth/login.php" class="text-primary" style="font-weight:600;">Back to Login</a>
      </div>
    </div>
  </div>
</div>

<?php if ($token_valid): ?>
<script>
document.getElementById('resetPasswordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const password = document.getElementById('password').value;
  const passwordConfirm = document.getElementById('password_confirm').value;

  // Validate passwords match
  if (password !== passwordConfirm) {
    document.getElementById('resetError').style.display = 'block';
    document.getElementById('resetError').textContent = 'Passwords do not match';
    return;
  }

  // Validate password length
  if (password.length < 8) {
    document.getElementById('resetError').style.display = 'block';
    document.getElementById('resetError').textContent = 'Password must be at least 8 characters long';
    return;
  }

  const formData = new FormData(document.getElementById('resetPasswordForm'));

  try {
    const response = await fetch('<?= BASE_URL ?>/auth/process_reset_password.php', {
      method: 'POST',
      body: formData
    });
    const data = await response.json();

    if (data.success) {
      document.getElementById('resetError').style.display = 'none';
      document.getElementById('successMessage').style.display = 'block';
      document.getElementById('resetPasswordForm').style.display = 'none';
      setTimeout(() => {
        window.location.href = '<?= BASE_URL ?>/auth/login.php';
      }, 2000);
    } else {
      document.getElementById('resetError').style.display = 'block';
      document.getElementById('resetError').textContent = data.message;
    }
  } catch (err) {
    document.getElementById('resetError').style.display = 'block';
    document.getElementById('resetError').textContent = 'An error occurred. Please try again.';
  }
});
</script>
<?php endif; ?>

<?php $extra_js = ['auth.js']; include __DIR__ . '/../includes/partials/scripts.php'; ?>
