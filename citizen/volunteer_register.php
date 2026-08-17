<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('citizen');

$page_title = 'Volunteer Registration';
$current_page = 'volunteer_register';
$breadcrumb = 'Citizen / Volunteer Registration';
$extra_css = ['dashboard.css'];
$uid = $_SESSION['user_id'];

// Check if a pending request notification already exists (simple heuristic)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE user_id = ? AND action = 'volunteer_request'");
$stmt->execute([$uid]);
$already_requested = (int) $stmt->fetchColumn() > 0;

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card" style="max-width:600px;margin:0 auto;text-align:center;">
        <i class="fa-solid fa-hands-holding-circle" style="font-size:3rem;color:var(--color-primary);margin-bottom:16px;"></i>
        <h2 class="mb-16">Become a Volunteer</h2>
        <p class="text-muted mb-24">Volunteers can join tree planting events, submit planting records with GPS-tagged photos, and earn participation certificates. Submit a request below and an administrator will review and approve your upgrade.</p>
        <?php if ($already_requested): ?>
          <button class="btn btn-outline btn-block" disabled><i class="fa-solid fa-clock"></i> Request Already Sent — Awaiting Approval</button>
        <?php else: ?>
          <button class="btn btn-primary btn-block" onclick="requestVolunteer()">Request to Become a Volunteer <i class="fa-solid fa-paper-plane"></i></button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
async function requestVolunteer() {
  const res = await apiRequest(BASE_URL + '/citizen/actions/volunteer_request.php', { method: 'POST', body: {} });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 1000);
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
