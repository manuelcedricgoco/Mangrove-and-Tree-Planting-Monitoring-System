<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('citizen');

$page_title = 'Gallery';
$current_page = 'gallery';
$breadcrumb = 'Citizen / Gallery';
$extra_css = ['dashboard.css'];

$photos = $pdo->query("
  SELECT pr.photo_path, pr.planting_date, ts.common_name, ps.site_name, CONCAT(u.first_name,' ',u.last_name) volunteer
  FROM planting_records pr JOIN tree_species ts ON ts.species_id=pr.species_id
  JOIN planting_sites ps ON ps.site_id=pr.site_id JOIN users u ON u.user_id=pr.volunteer_id
  WHERE pr.status='verified' AND pr.photo_path IS NOT NULL
  ORDER BY pr.planting_date DESC LIMIT 30
")->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <?php if (empty($photos)): ?>
        <div class="card empty-state"><i class="fa-solid fa-images"></i><h4>No photos yet</h4><p>Verified planting activity photos will appear here.</p></div>
      <?php else: ?>
        <div class="stagger" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px;">
          <?php foreach ($photos as $p): ?>
            <div class="card" style="padding:0;overflow:hidden;">
              <img src="<?= UPLOAD_URL . $p['photo_path'] ?>" style="width:100%;height:180px;object-fit:cover;">
              <div style="padding:14px;">
                <div style="font-weight:600;font-size:0.88rem;"><?= clean($p['common_name']) ?></div>
                <div class="text-muted" style="font-size:0.78rem;"><?= clean($p['site_name']) ?></div>
                <div class="text-muted" style="font-size:0.75rem;margin-top:4px;">by <?= clean($p['volunteer']) ?> · <?= date('M j, Y', strtotime($p['planting_date'])) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
