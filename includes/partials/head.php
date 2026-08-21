<?php
/**
 * Expects (optional): $page_title, $extra_css (array of css file paths)
 */
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? clean($page_title) . ' | ' . APP_SHORT_NAME : APP_NAME ?></title>
<link rel="icon" href="<?= BASE_URL ?>/assets/images/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<?php if (!empty($extra_css)): foreach ($extra_css as $css): ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= $css ?>">
<?php endforeach; endif; ?>
<script>
  // Apply saved theme before paint to avoid flash
  (function(){ document.documentElement.setAttribute('data-theme', localStorage.getItem('mtpms_theme') || 'light'); })();
  const BASE_URL = '<?= BASE_URL ?>';
  // Used by apiRequest() in main.js to attach CSRF protection to every
  // state-changing AJAX call automatically. Only present when logged in.
  const CSRF_TOKEN = <?= is_logged_in() ? json_encode(csrf_token()) : 'null' ?>;
</script>
</head>
<body>
<div class="bg-shapes">
  <div class="bg-shape s1"></div>
  <div class="bg-shape s2"></div>
  <div class="bg-shape s3"></div>
  <div class="bg-shape s4"></div>
</div>