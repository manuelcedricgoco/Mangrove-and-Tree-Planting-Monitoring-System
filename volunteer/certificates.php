<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'My Certificates';
$current_page = 'certificates';
$breadcrumb = 'Volunteer / My Certificates';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare("
  SELECT ve.title, ve.event_date, ps.site_name, ep.checked_in_at
  FROM event_participants ep JOIN volunteer_events ve ON ve.event_id=ep.event_id JOIN planting_sites ps ON ps.site_id=ve.site_id
  WHERE ep.user_id = ? AND ep.certificate_issued = 1 ORDER BY ve.event_date DESC
");
$stmt->execute([$uid]);
$certs = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <?php if (empty($certs)): ?>
        <div class="card empty-state"><i class="fa-solid fa-certificate"></i><h4>No certificates yet</h4><p>Attend a planting event and get verified by an admin to earn a certificate.</p></div>
      <?php else: ?>
        <div class="stats-cards stagger" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr));">
          <?php foreach ($certs as $i => $c): ?>
            <div class="card">
              <div class="d-flex justify-between align-center mb-16">
                <i class="fa-solid fa-award" style="font-size:1.8rem;color:var(--color-accent);"></i>
                <span class="badge badge-success">Verified</span>
              </div>
              <h3 style="font-size:1rem;"><?= clean($c['title']) ?></h3>
              <p class="text-muted" style="font-size:0.82rem;margin:6px 0 16px;"><?= clean($c['site_name']) ?> · <?= date('M j, Y', strtotime($c['event_date'])) ?></p>
              <button class="btn btn-primary btn-sm btn-block" onclick="printCert(<?= $i ?>)">Download / Print <i class="fa-solid fa-download"></i></button>
              <div id="certPrint<?= $i ?>" style="display:none;">
                <div style="width:800px;padding:60px;border:10px solid #1f9d55;text-align:center;font-family:'Plus Jakarta Sans',sans-serif;">
                  <h1 style="color:#157a41;font-size:2rem;margin-bottom:6px;">Certificate of Participation</h1>
                  <p style="color:#666;">This certificate is proudly presented to</p>
                  <h2 style="font-size:1.8rem;margin:24px 0;"><?= clean($_SESSION['user_name']) ?></h2>
                  <p style="color:#333;max-width:600px;margin:0 auto 30px;">for actively participating in the volunteer tree planting event "<strong><?= clean($c['title']) ?></strong>" held at <?= clean($c['site_name']) ?> on <?= date('F j, Y', strtotime($c['event_date'])) ?>.</p>
                  <p style="margin-top:50px;">_____________________________</p>
                  <p><?= APP_NAME ?></p>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
function printCert(i) {
  const content = document.getElementById('certPrint' + i).innerHTML;
  const w = window.open('', '_blank');
  w.document.write('<html><head><title>Certificate</title></head><body>' + content + '</body></html>');
  w.document.close();
  w.focus();
  setTimeout(() => w.print(), 400);
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
