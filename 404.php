<?php
require_once __DIR__ . '/includes/bootstrap.php';
$page_title = '404 Not Found';
include __DIR__ . '/includes/partials/head.php';
?>
<div class="d-flex align-center" style="min-height:100vh;justify-content:center;flex-direction:column;text-align:center;padding:20px;">
  <div style="font-size:6rem;color:var(--color-accent);"><i class="fa-solid fa-map-signs"></i></div>
  <h1 style="font-size:2.4rem;font-weight:800;margin:10px 0;">404 — Page Not Found</h1>
  <p class="text-muted mb-24" style="max-width:420px;">The page you're looking for doesn't exist or may have been moved.</p>
  <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary">Go to Homepage</a>
</div>
<?php include __DIR__ . '/includes/partials/scripts.php'; ?>
