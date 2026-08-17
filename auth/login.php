<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect(str_replace(BASE_URL, '', dashboard_url_for_role($_SESSION['user_role'])));
}

$page_title = 'Login';
$extra_css = ['auth.css'];
$expired = isset($_GET['expired']);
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
    <h2>Track Every Tree. Protect Every Coastline.</h2>
    <p>Sign in to manage planting activities, monitor survival rates, and coordinate volunteers across your community.</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-form-box page-transition">
      <div class="auth-logo"><i class="fa-solid fa-seedling"></i> <?= APP_SHORT_NAME ?></div>
      <h1 class="auth-title">Welcome Back</h1>
      <p class="auth-subtitle">Log in to your account. Your role is detected automatically.</p>

      <?php if ($expired): ?>
        <div class="badge badge-warning mb-16"><i class="fa-solid fa-clock"></i> Your session expired. Please log in again.</div>
      <?php endif; ?>

      <div class="form-error" id="loginError" style="display:none;background:rgba(225,29,72,0.1);padding:12px 14px;border-radius:10px;"></div>

      <form id="loginForm" action="<?= BASE_URL ?>/auth/process_login.php" method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-icon-group">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-icon-group">
            <i class="fa-solid fa-lock"></i>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            <i class="fa-solid fa-eye toggle-password" style="cursor:pointer;"></i>
          </div>
        </div>
        <div class="d-flex justify-between align-center mb-16" style="font-size:0.85rem;">
          <label class="d-flex align-center gap-8"><input type="checkbox" name="remember"> Remember me</label>
          <a href="<?= BASE_URL ?>/auth/forgot_password.php" class="text-primary">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Login <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <div class="auth-footer-link">Don't have an account? <a href="<?= BASE_URL ?>/auth/register.php" class="text-primary" style="font-weight:600;">Register here</a></div>
    </div>
  </div>
</div>
<?php $extra_js = ['auth.js']; include __DIR__ . '/../includes/partials/scripts.php'; ?>