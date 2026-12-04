<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Login Activity';
$current_page = 'login_activity';
$breadcrumb = 'Admin / Login Activity';
$extra_css = ['dashboard.css'];

// ---------------- Filters ----------------
$search    = trim($_GET['q'] ?? '');
$role_f    = $_GET['role'] ?? '';
$status_f  = $_GET['status'] ?? '';
$device_f  = $_GET['device'] ?? '';
$ip_f      = trim($_GET['ip'] ?? '');
$flag_f    = $_GET['flag'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to'] ?? '';
$page      = max(1, (int) ($_GET['page'] ?? 1));
$per_page  = 15;

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = "(la.email_attempted LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if (in_array($role_f, ['admin', 'volunteer', 'citizen'], true)) {
    $where[] = "u.role = ?";
    $params[] = $role_f;
}
if (in_array($status_f, ['success', 'failed'], true)) {
    $where[] = "la.status = ?";
    $params[] = $status_f;
}
if (in_array($device_f, ['Desktop', 'Mobile', 'Tablet', 'Unknown'], true)) {
    $where[] = "la.device_type = ?";
    $params[] = $device_f;
}
if ($ip_f !== '') {
    $where[] = "la.ip_address LIKE ?";
    $params[] = "%$ip_f%";
}
if ($flag_f === 'suspicious') {
    $where[] = "la.is_suspicious = 1";
}
if ($date_from !== '') {
    $where[] = "la.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
}
if ($date_to !== '') {
    $where[] = "la.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
}
$where_sql = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM login_activity la LEFT JOIN users u ON u.user_id = la.user_id WHERE $where_sql");
$total->execute($params);
$total_rows = (int) $total->fetchColumn();
$p = paginate($total_rows, $per_page, $page);

$stmt = $pdo->prepare("
    SELECT la.*, u.first_name, u.last_name, u.role, u.profile_picture
    FROM login_activity la
    LEFT JOIN users u ON u.user_id = la.user_id
    WHERE $where_sql
    ORDER BY la.created_at DESC
    LIMIT $per_page OFFSET {$p['offset']}
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// ---------------- Summary stat cards (today) ----------------
$today_success = (int) $pdo->query("SELECT COUNT(*) FROM login_activity WHERE status='success' AND DATE(created_at) = CURDATE()")->fetchColumn();
$today_failed  = (int) $pdo->query("SELECT COUNT(*) FROM login_activity WHERE status='failed' AND DATE(created_at) = CURDATE()")->fetchColumn();
$suspicious_7d = (int) $pdo->query("SELECT COUNT(*) FROM login_activity WHERE is_suspicious = 1 AND created_at >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();
$unique_today  = (int) $pdo->query("SELECT COUNT(DISTINCT user_id) FROM login_activity WHERE status='success' AND DATE(created_at) = CURDATE()")->fetchColumn();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">

      <div class="stats-cards stagger mb-24">
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-success);"><i class="fa-solid fa-right-to-bracket"></i></div><div><div class="value"><?= number_format($today_success) ?></div><div class="label">Successful Logins Today</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-danger);"><i class="fa-solid fa-triangle-exclamation"></i></div><div><div class="value"><?= number_format($today_failed) ?></div><div class="label">Failed Attempts Today</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-warning);"><i class="fa-solid fa-shield-halved"></i></div><div><div class="value"><?= number_format($suspicious_7d) ?></div><div class="label">Security Alerts (7 days)</div></div></div>
        <div class="card stat-card"><div class="icon-box" style="background:var(--color-info);"><i class="fa-solid fa-users"></i></div><div><div class="value"><?= number_format($unique_today) ?></div><div class="label">Unique Users Logged In Today</div></div></div>
      </div>

      <div class="card">
        <form class="search-box mb-24" method="GET">
          <input type="hidden" name="role" value="<?= clean($role_f) ?>">
          <input type="hidden" name="status" value="<?= clean($status_f) ?>">
          <input type="hidden" name="device" value="<?= clean($device_f) ?>">
          <input type="hidden" name="ip" value="<?= clean($ip_f) ?>">
          <input type="hidden" name="flag" value="<?= clean($flag_f) ?>">
          <input type="hidden" name="date_from" value="<?= clean($date_from) ?>">
          <input type="hidden" name="date_to" value="<?= clean($date_to) ?>">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="q" class="form-control" placeholder="Search name or email..." value="<?= clean($search) ?>">
        </form>
        <form method="GET" class="filter-grid">
            <input type="hidden" name="q" value="<?= clean($search) ?>">
            <select name="role" class="form-control">
              <option value="">All Roles</option>
              <option value="admin" <?= $role_f === 'admin' ? 'selected' : '' ?>>Admin</option>
              <option value="volunteer" <?= $role_f === 'volunteer' ? 'selected' : '' ?>>Volunteer</option>
              <option value="citizen" <?= $role_f === 'citizen' ? 'selected' : '' ?>>Citizen</option>
            </select>
            <select name="status" class="form-control">
              <option value="">All Status</option>
              <option value="success" <?= $status_f === 'success' ? 'selected' : '' ?>>Successful</option>
              <option value="failed" <?= $status_f === 'failed' ? 'selected' : '' ?>>Failed</option>
            </select>
            <select name="device" class="form-control">
              <option value="">All Devices</option>
              <option value="Desktop" <?= $device_f === 'Desktop' ? 'selected' : '' ?>>Desktop</option>
              <option value="Mobile" <?= $device_f === 'Mobile' ? 'selected' : '' ?>>Mobile</option>
              <option value="Tablet" <?= $device_f === 'Tablet' ? 'selected' : '' ?>>Tablet</option>
              <option value="Unknown" <?= $device_f === 'Unknown' ? 'selected' : '' ?>>Unknown</option>
            </select>
            <select name="flag" class="form-control">
              <option value="">All Activity</option>
              <option value="suspicious" <?= $flag_f === 'suspicious' ? 'selected' : '' ?>>⚠ Flagged / Suspicious Only</option>
            </select>
            <input type="text" name="ip" class="form-control" placeholder="IP address..." value="<?= clean($ip_f) ?>">
            <input type="date" name="date_from" class="form-control" value="<?= clean($date_from) ?>">
            <input type="date" name="date_to" class="form-control" value="<?= clean($date_to) ?>">
            <div class="filter-actions">
              <button type="submit" class="btn btn-primary btn-sm">Filter</button>
              <a href="<?= BASE_URL ?>/admin/login_activity.php" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </form>

        <div class="table-wrapper">
          <table class="data-table login-activity-table">
            <thead><tr><th>User Account</th><th>Date & Time</th><th>Device / Browser</th><th>IP Address</th><th>Approx. Location</th><th>Status</th><th>Security</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($logs)): ?>
              <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-shield-halved"></i><h4>No login activity found</h4><p>Try adjusting your search or filters.</p></div></td></tr>
            <?php else: foreach ($logs as $log):
              $photo = !empty($log['profile_picture']) ? UPLOAD_URL . $log['profile_picture'] : BASE_URL . '/assets/images/default-avatar.svg';
              $device_icon = ['Desktop' => 'fa-display', 'Mobile' => 'fa-mobile-screen', 'Tablet' => 'fa-tablet-screen-button', 'Unknown' => 'fa-question'][$log['device_type']] ?? 'fa-question';
            ?>
              <tr>
                <td class="table-cell-block" data-label="User Account">
                  <?php if ($log['user_id']): ?>
                    <div class="d-flex align-center gap-12">
                      <img src="<?= $photo ?>" class="table-avatar">
                      <div>
                        <div style="font-weight:600;"><?= clean(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''))) ?></div>
                        <div class="text-muted" style="font-size:0.78rem;"><?= clean($log['email_attempted']) ?></div>
                        <span class="badge badge-info" style="margin-top:4px;"><?= clean(ucfirst($log['role'] ?? '')) ?></span>
                      </div>
                    </div>
                  <?php else: ?>
                    <div>
                      <div style="font-weight:600;color:var(--text-muted);"><i class="fa-solid fa-user-slash"></i> Unknown account</div>
                      <div class="text-muted" style="font-size:0.78rem;"><?= clean($log['email_attempted']) ?></div>
                    </div>
                  <?php endif; ?>
                </td>
                <td data-label="Date & Time"><?= date('M j, Y', strtotime($log['created_at'])) ?><br><span class="text-muted" style="font-size:0.78rem;"><?= date('g:i:s A', strtotime($log['created_at'])) ?></span></td>
                <td data-label="Device / Browser" class="login-device-cell">
                  <div class="device-browser">
                    <span class="device-main"><i class="fa-solid <?= $device_icon ?>"></i> <span><?= clean($log['device_type']) ?></span></span>
                    <span class="device-meta text-muted"><?= clean($log['browser']) ?> &middot; <?= clean($log['operating_system']) ?></span>
                  </div>
                </td>
                <td data-label="IP Address"><?= clean($log['ip_address'] ?? '—') ?></td>
                <td data-label="Approx. Location"><?= clean($log['approx_location'] ?? 'Unavailable') ?></td>
                <td data-label="Status">
                  <?php if ($log['status'] === 'success'): ?>
                    <span class="badge badge-success">Successful</span>
                  <?php else: ?>
                    <span class="badge badge-danger">Failed</span>
                    <?php if (!empty($log['failure_reason'])): ?><div class="text-muted" style="font-size:0.72rem;margin-top:2px;"><?= clean($log['failure_reason']) ?></div><?php endif; ?>
                  <?php endif; ?>
                </td>
                <td data-label="Security">
                  <?php if ($log['is_suspicious']): ?>
                    <span class="badge badge-warning" title="<?= clean($log['suspicious_reason'] ?? '') ?>"><i class="fa-solid fa-triangle-exclamation"></i> Flagged</span>
                  <?php else: ?>
                    <span class="badge badge-gray">Normal</span>
                  <?php endif; ?>
                </td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <?php if ($log['user_id']): ?>
                      <div class="icon-btn" role="button" tabindex="0" title="View Login History" data-name="<?= clean(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''))) ?>" onclick="viewHistory(<?= (int) $log['user_id'] ?>, this.dataset.name)"><i class="fa-solid fa-clock-rotate-left"></i></div>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>

        <div class="pagination">
          <?php
            $qs = fn($i) => http_build_query(['page' => $i, 'q' => $search, 'role' => $role_f, 'status' => $status_f, 'device' => $device_f, 'ip' => $ip_f, 'flag' => $flag_f, 'date_from' => $date_from, 'date_to' => $date_to]);
          ?>
          <?php for ($i = 1; $i <= $p['total_pages']; $i++): ?>
            <a href="?<?= $qs($i) ?>" class="<?= $i === $p['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Login History Modal -->
<div class="modal-overlay" id="historyModal">
  <div class="modal-box" style="max-width:640px;">
    <div class="modal-header">
      <h3 id="historyModalTitle">Login History</h3>
      <div class="modal-close" onclick="closeModal('historyModal')"><i class="fa-solid fa-xmark"></i></div>
    </div>
    <div id="historyModalBody" style="max-height:60vh;overflow-y:auto;">
      <div class="empty-state"><i class="fa-solid fa-spinner fa-spin"></i><h4>Loading...</h4></div>
    </div>
  </div>
</div>

<script>
const escHtml = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
async function viewHistory(userId, name) {
  document.getElementById('historyModalTitle').textContent = 'Login History — ' + name;
  const body = document.getElementById('historyModalBody');
  body.innerHTML = '<div class="empty-state"><i class="fa-solid fa-spinner fa-spin"></i><h4>Loading...</h4></div>';
  openModal('historyModal');

  const res = await apiRequest(BASE_URL + '/admin/actions/login_activity_actions.php?action=history&user_id=' + userId, { method: 'GET' });
  if (!res.success || !res.logs || res.logs.length === 0) {
    body.innerHTML = '<div class="empty-state"><i class="fa-solid fa-clock-rotate-left"></i><h4>No login history found</h4></div>';
    return;
  }

  let html = '<div class="table-wrapper"><table class="data-table"><thead><tr><th>Date & Time</th><th>Device</th><th>IP Address</th><th>Status</th></tr></thead><tbody>';
  res.logs.forEach(log => {
    const statusBadge = log.status === 'success'
      ? '<span class="badge badge-success">Successful</span>'
      : '<span class="badge badge-danger">Failed</span>';
    const flag = log.is_suspicious == 1 ? ' <span class="badge badge-warning" title="' + escHtml(log.suspicious_reason) + '"><i class="fa-solid fa-triangle-exclamation"></i></span>' : '';
    html += '<tr><td data-label="Date & Time">' + escHtml(log.created_at_formatted) + '</td><td data-label="Device">' + escHtml(log.device_type) + ' &middot; ' + escHtml(log.browser) + '</td><td data-label="IP Address">' + escHtml(log.ip_address || '—') + '</td><td data-label="Status">' + statusBadge + flag + '</td></tr>';
  });
  html += '</tbody></table></div>';
  body.innerHTML = html;
}
</script>

<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>