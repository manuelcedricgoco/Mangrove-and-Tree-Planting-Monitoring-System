<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Dashboard';
$current_page = 'dashboard';
$breadcrumb = 'Admin / Dashboard';
$extra_css = ['dashboard.css'];

// ---- Stat cards ----
$total_trees      = (int) $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM planting_records WHERE status='verified'")->fetchColumn();
$total_volunteers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='volunteer' AND status='active'")->fetchColumn();
$total_citizens   = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='citizen' AND status='active'")->fetchColumn();
$avg_survival     = $pdo->query("SELECT AVG(survival_rate) FROM survival_monitoring")->fetchColumn();
$avg_survival     = $avg_survival ? round($avg_survival, 1) : 0;

// ---- Monthly planting (last 6 months) ----
$monthly = $pdo->query("
    SELECT DATE_FORMAT(planting_date, '%Y-%m') ym, SUM(quantity) total
    FROM planting_records
    WHERE planting_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym ORDER BY ym ASC
")->fetchAll();
$month_labels = []; $month_data = [];
foreach ($monthly as $row) { $month_labels[] = date('M Y', strtotime($row['ym'] . '-01')); $month_data[] = (int) $row['total']; }

// ---- Citizen reports overview (illegal cutting reports by status) ----
$report_counts = $pdo->query("SELECT status, COUNT(*) c FROM reports WHERE report_type='illegal_cutting' GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$report_status_labels = ['Pending', 'Under Review', 'Resolved', 'Dismissed'];
$report_status_data = [
    (int) ($report_counts['pending'] ?? 0),
    (int) ($report_counts['under_review'] ?? 0),
    (int) ($report_counts['resolved'] ?? 0),
    (int) ($report_counts['dismissed'] ?? 0),
];
$report_total = array_sum($report_status_data);

// ---- Citizen reports filed per month (last 6 months) ----
$reports_monthly = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) total
    FROM reports
    WHERE report_type='illegal_cutting' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym ORDER BY ym ASC
")->fetchAll();
$report_month_labels = []; $report_month_data = [];
foreach ($reports_monthly as $row) { $report_month_labels[] = date('M Y', strtotime($row['ym'] . '-01')); $report_month_data[] = (int) $row['total']; }

// ---- Tree species distribution ----
$species_rows = $pdo->query("
    SELECT ts.common_name, SUM(pr.quantity) total
    FROM planting_records pr JOIN tree_species ts ON ts.species_id = pr.species_id
    GROUP BY ts.species_id ORDER BY total DESC LIMIT 6
")->fetchAll();
$species_labels = array_column($species_rows, 'common_name');
$species_data = array_map('intval', array_column($species_rows, 'total'));

// ---- Volunteer participation (last 6 events) ----
$events_rows = $pdo->query("
    SELECT ve.title, COUNT(ep.participant_id) cnt
    FROM volunteer_events ve LEFT JOIN event_participants ep ON ep.event_id = ve.event_id
    GROUP BY ve.event_id ORDER BY ve.event_date DESC LIMIT 6
")->fetchAll();
$events_labels = array_column($events_rows, 'title');
$events_data = array_map('intval', array_column($events_rows, 'cnt'));

// ---- Latest activities ----
$latest_activities = $pdo->query("
    SELECT al.*, u.first_name, u.last_name FROM activity_logs al
    LEFT JOIN users u ON u.user_id = al.user_id
    ORDER BY al.created_at DESC LIMIT 8
")->fetchAll();

// ---- Recent login activity (security) ----
$recent_logins = $pdo->query("
    SELECT la.*, u.first_name, u.last_name FROM login_activity la
    LEFT JOIN users u ON u.user_id = la.user_id
    ORDER BY la.created_at DESC LIMIT 6
")->fetchAll();
$today_failed_logins = (int) $pdo->query("SELECT COUNT(*) FROM login_activity WHERE status='failed' AND DATE(created_at) = CURDATE()")->fetchColumn();
$suspicious_logins_7d = (int) $pdo->query("SELECT COUNT(*) FROM login_activity WHERE is_suspicious = 1 AND created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">

      <div class="stats-cards stagger">
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-success);"><i class="fa-solid fa-seedling"></i></div><div><div class="value"><?= number_format($total_trees) ?></div><div class="label">Total Trees Planted</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-info);"><i class="fa-solid fa-hands-holding-circle"></i></div><div><div class="value"><?= number_format($total_volunteers) ?></div><div class="label">Total Volunteers</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-warning);"><i class="fa-solid fa-people-group"></i></div><div><div class="value"><?= number_format($total_citizens) ?></div><div class="label">Total Citizens</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-danger);"><i class="fa-solid fa-chart-line"></i></div><div><div class="value"><?= $avg_survival ?>%</div><div class="label">Survival Rate</div></div></div>
      </div>

      <div class="dash-grid">
        <div>
          <div class="card chart-card mb-24">
            <h3 class="mb-16">Monthly Planting Activity</h3>
            <?php if (empty($month_data)): ?>
              <div class="empty-state"><i class="fa-solid fa-seedling"></i><h4>No planting records yet</h4><p>Planting records will appear here once logged.</p></div>
            <?php else: ?>
              <canvas id="monthlyChart"></canvas>
            <?php endif; ?>
          </div>
          <div class="card chart-card">
            <h3 class="mb-16">Volunteer Participation (Recent Events)</h3>
            <canvas id="participationChart"></canvas>
          </div>
        </div>
        <div>
          <div class="card chart-card mb-24">
            <h3 class="mb-16">Tree Species Distribution</h3>
            <canvas id="speciesChart"></canvas>
          </div>
          <div class="card">
            <h3 class="mb-16">Latest Activities</h3>
            <?php if (empty($latest_activities)): ?>
              <div class="empty-state"><i class="fa-regular fa-clipboard"></i><h4>No activity yet</h4></div>
            <?php else: foreach ($latest_activities as $log): ?>
              <div class="d-flex gap-12 mb-16" style="align-items:flex-start;">
                <div class="icon-btn" style="width:34px;height:34px;background:rgba(31,157,85,0.12);flex-shrink:0;"><i class="fa-solid fa-circle-check" style="font-size:0.8rem;color:var(--color-primary);"></i></div>
                <div>
                  <div style="font-size:0.85rem;"><strong><?= clean(trim(($log['first_name'] ?? 'System') . ' ' . ($log['last_name'] ?? ''))) ?></strong> <?= clean(str_replace('_', ' ', $log['action'])) ?></div>
                  <div style="font-size:0.75rem;color:var(--text-muted);"><?= time_ago($log['created_at']) ?></div>
                </div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>

      <div class="card mt-24">
        <div class="d-flex justify-between align-center mb-16" style="flex-wrap:wrap;gap:8px;">
          <h3 style="margin:0;">Citizen Reports Overview</h3>
          <a href="<?= BASE_URL ?>/admin/community_reports.php" class="btn btn-outline btn-sm">View All <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <?php if ($report_total === 0): ?>
          <div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><h4>No citizen reports yet</h4></div>
        <?php else: ?>
          <div class="dash-grid-equal">
            <div class="card chart-card">
              <h4 class="mb-16">Reports by Status</h4>
              <canvas id="reportsStatusChart"></canvas>
            </div>
            <div class="card chart-card">
              <h4 class="mb-16">Reports Filed (Last 6 Months)</h4>
              <canvas id="reportsMonthlyChart"></canvas>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="card mt-24">
        <div class="d-flex justify-between align-center mb-16">
          <h3 style="margin:0;">Recent Login Activity</h3>
          <a href="<?= BASE_URL ?>/admin/login_activity.php" class="btn btn-outline btn-sm">View All <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="d-flex gap-12 mb-16" style="flex-wrap:wrap;">
          <span class="badge badge-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= $today_failed_logins ?> failed attempt<?= $today_failed_logins === 1 ? '' : 's' ?> today</span>
          <span class="badge badge-warning"><i class="fa-solid fa-shield-halved"></i> <?= $suspicious_logins_7d ?> security alert<?= $suspicious_logins_7d === 1 ? '' : 's' ?> (7 days)</span>
        </div>
        <?php if (empty($recent_logins)): ?>
          <div class="empty-state"><i class="fa-solid fa-shield-halved"></i><h4>No login activity yet</h4></div>
        <?php else: ?>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>User</th><th>Date & Time</th><th>Device</th><th>IP Address</th><th>Status</th><th>Security</th></tr></thead>
            <tbody>
            <?php foreach ($recent_logins as $log): ?>
              <tr>
                <td data-label="User"><?= $log['user_id'] ? clean(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''))) : clean($log['email_attempted']) ?></td>
                <td data-label="Date & Time"><?= time_ago($log['created_at']) ?></td>
                <td data-label="Device"><?= clean($log['device_type']) ?> &middot; <?= clean($log['browser']) ?></td>
                <td data-label="IP Address"><?= clean($log['ip_address'] ?? '—') ?></td>
                <td data-label="Status"><?= $log['status'] === 'success' ? '<span class="badge badge-success">Successful</span>' : '<span class="badge badge-danger">Failed</span>' ?></td>
                <td data-label="Security"><?= $log['is_suspicious'] ? '<span class="badge badge-warning"><i class="fa-solid fa-triangle-exclamation"></i> Flagged</span>' : '<span class="badge badge-gray">Normal</span>' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const monthlyCtx = document.getElementById('monthlyChart');
if (monthlyCtx) {
  new Chart(monthlyCtx, {
    type: 'line',
    data: {
      labels: <?= json_encode($month_labels) ?>,
      datasets: [{
        label: 'Trees Planted',
        data: <?= json_encode($month_data) ?>,
        borderColor: '#1f9d55',
        backgroundColor: 'rgba(31,157,85,0.15)',
        fill: true, tension: 0.4, pointRadius: 4,
      }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
  });
}

const reportsStatusCtx = document.getElementById('reportsStatusChart');
if (reportsStatusCtx) {
  new Chart(reportsStatusCtx, {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($report_status_labels) ?>,
      datasets: [{
        data: <?= json_encode($report_status_data) ?>,
        backgroundColor: ['#f5a524', '#0e7490', '#1f9d55', '#94a3b8'],
      }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
  });
}

const reportsMonthlyCtx = document.getElementById('reportsMonthlyChart');
if (reportsMonthlyCtx) {
  new Chart(reportsMonthlyCtx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($report_month_labels) ?>,
      datasets: [{ label: 'Reports Filed', data: <?= json_encode($report_month_data) ?>, backgroundColor: '#f43f5e', borderRadius: 8 }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
  });
}

new Chart(document.getElementById('speciesChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($species_labels) ?>,
    datasets: [{ data: <?= json_encode($species_data) ?>, backgroundColor: ['#1f9d55','#0e7490','#f5a524','#4ade80','#0ea5e9','#f43f5e'] }]
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
});

new Chart(document.getElementById('participationChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($events_labels) ?>,
    datasets: [{ label: 'Participants', data: <?= json_encode($events_data) ?>, backgroundColor: '#0e7490', borderRadius: 8 }]
  },
  options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>