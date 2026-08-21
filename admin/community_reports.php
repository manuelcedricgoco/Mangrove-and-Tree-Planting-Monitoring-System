<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Community Reports';
$current_page = 'community_reports';
$breadcrumb = 'Admin / Community Reports';
$extra_css = ['dashboard.css'];

$search = trim($_GET['q'] ?? '');
$status_filter = $_GET['status'] ?? '';
$allowed_status = ['pending', 'under_review', 'resolved', 'dismissed'];

$where = ["r.report_type = 'illegal_cutting'"];
$params = [];
if ($search !== '') {
    $where[] = "(r.title LIKE ? OR r.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR r.barangay LIKE ? OR r.municipality LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if (in_array($status_filter, $allowed_status, true)) {
    $where[] = "r.status = ?";
    $params[] = $status_filter;
}
$where_sql = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT r.*, CONCAT(u.first_name,' ',u.last_name) reporter_name, u.email reporter_email,
           CONCAT(a.first_name,' ',a.last_name) assignee_name
    FROM reports r
    JOIN users u ON u.user_id = r.reported_by
    LEFT JOIN users a ON a.user_id = r.assigned_to
    WHERE $where_sql
    ORDER BY FIELD(r.status,'pending','under_review','resolved','dismissed'), r.created_at DESC
");
$stmt->execute($params);
$reports = $stmt->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) c FROM reports WHERE report_type='illegal_cutting' GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

$assignees = $pdo->query("SELECT user_id, first_name, last_name, role FROM users WHERE role IN ('admin','volunteer') AND status='active' ORDER BY first_name")->fetchAll();

// Icon + color used consistently for each status: KPI tiles, table badges, and history entries.
$status_icons = [
    'pending'      => ['fa-clock', 'var(--color-warning)'],
    'under_review' => ['fa-magnifying-glass', 'var(--color-info)'],
    'resolved'     => ['fa-circle-check', 'var(--color-success)'],
    'dismissed'    => ['fa-ban', 'var(--text-muted)'],
];

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">

      <div class="kpi-grid mb-24" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;">
        <?php foreach (['pending'=>'Pending','under_review'=>'Under Review','resolved'=>'Resolved','dismissed'=>'Dismissed'] as $key => $label):
          [$kicon, $kcolor] = $status_icons[$key];
        ?>
          <a href="?status=<?= $key ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="card" style="text-decoration:none;color:inherit;padding:16px;<?= $status_filter===$key ? 'border:2px solid var(--color-primary);' : '' ?>">
            <div class="d-flex align-center gap-8" style="margin-bottom:4px;">
              <i class="fa-solid <?= $kicon ?>" style="color:<?= $kcolor ?>;font-size:0.85rem;" aria-hidden="true"></i>
              <div class="text-muted" style="font-size:0.8rem;text-transform:uppercase;font-weight:600;"><?= $label ?></div>
            </div>
            <div style="font-size:1.6rem;font-weight:700;"><?= (int) ($counts[$key] ?? 0) ?></div>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="card">
        <div class="toolbar">
          <form class="search-box" method="GET">
            <?php if ($status_filter): ?><input type="hidden" name="status" value="<?= clean($status_filter) ?>"><?php endif; ?>
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="text" name="q" class="form-control" placeholder="Search title, reporter, location..." value="<?= clean($search) ?>" aria-label="Search reports">
          </form>
          <div class="d-flex align-center gap-12" style="flex-wrap:wrap;">
            <h3 style="margin:0;"><i class="fa-solid fa-triangle-exclamation" style="color:var(--color-warning);margin-right:8px;" aria-hidden="true"></i>Illegal Cutting Reports<?= $status_filter ? ' — ' . ucwords(str_replace('_',' ',$status_filter)) : '' ?></h3>
            <?php if ($status_filter || $search !== ''): ?>
              <a href="?" class="btn btn-outline btn-sm"><i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i> Clear Filter</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Title</th><th>Reported By</th><th>Location</th><th>Filed</th><th>Assigned To</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($reports)): ?>
              <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-folder-open" aria-hidden="true"></i><h4>No reports found</h4><p>Try adjusting your search or status filter.</p></div></td></tr>
            <?php else: foreach ($reports as $r):
              [$badge_icon, $badge_color] = $status_icons[$r['status']];
              $badge = ['pending'=>'badge-warning','under_review'=>'badge-info','resolved'=>'badge-success','dismissed'=>'badge-gray'][$r['status']];
            ?>
              <tr>
                <td data-label="Title">
                  <div class="d-flex align-center gap-8">
                    <i class="fa-solid fa-triangle-exclamation" style="color:var(--color-warning);flex-shrink:0;" title="Illegal cutting report" aria-hidden="true"></i>
                    <span style="font-weight:600;"><?= clean($r['title']) ?></span>
                    <?php if (!empty($r['evidence_path'])): ?>
                      <i class="fa-solid fa-paperclip text-muted" style="font-size:0.8rem;" title="Has evidence photo" aria-hidden="true"></i>
                    <?php endif; ?>
                  </div>
                </td>
                <td data-label="Reported By"><i class="fa-solid fa-user text-muted" style="margin-right:6px;font-size:0.85rem;" aria-hidden="true"></i><?= clean($r['reporter_name']) ?></td>
                <td data-label="Location"><i class="fa-solid fa-location-dot text-muted" style="margin-right:6px;font-size:0.85rem;" aria-hidden="true"></i><?= clean(trim(($r['barangay'] ?? '') . ($r['municipality'] ? ', ' . $r['municipality'] : '')) ?: '—') ?></td>
                <td data-label="Filed"><i class="fa-solid fa-calendar-days text-muted" style="margin-right:6px;font-size:0.85rem;" aria-hidden="true"></i><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
                <td data-label="Assigned To">
                  <?php if ($r['assignee_name']): ?>
                    <i class="fa-solid fa-user-check" style="color:var(--color-success);margin-right:6px;font-size:0.85rem;" title="Assigned" aria-hidden="true"></i><?= clean($r['assignee_name']) ?>
                  <?php else: ?>
                    <i class="fa-solid fa-user-slash text-muted" style="margin-right:6px;font-size:0.85rem;" title="Unassigned" aria-hidden="true"></i><span class="text-muted">Unassigned</span>
                  <?php endif; ?>
                </td>
                <td data-label="Status"><span class="badge <?= $badge ?>"><i class="fa-solid <?= $badge_icon ?>" aria-hidden="true"></i> <?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <div class="icon-btn" role="button" tabindex="0" title="View &amp; Manage" aria-label="View and manage report: <?= clean($r['title']) ?>" data-report="<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>" onclick="openReportModal(JSON.parse(this.dataset.report))"><i class="fa-solid fa-eye" aria-hidden="true"></i></div>
                    <?php if ($r['status'] !== 'resolved'): ?>
                      <div class="icon-btn" role="button" tabindex="0" title="Quick Resolve" aria-label="Mark report resolved: <?= clean($r['title']) ?>" data-id="<?= $r['report_id'] ?>" data-title="<?= clean($r['title']) ?>" onclick="quickReportAction(this.dataset.id,'resolved',this.dataset.title)"><i class="fa-solid fa-circle-check" style="color:var(--color-success);" aria-hidden="true"></i></div>
                    <?php endif; ?>
                    <?php if ($r['status'] !== 'dismissed'): ?>
                      <div class="icon-btn" role="button" tabindex="0" title="Quick Dismiss" aria-label="Dismiss report: <?= clean($r['title']) ?>" data-id="<?= $r['report_id'] ?>" data-title="<?= clean($r['title']) ?>" onclick="quickReportAction(this.dataset.id,'dismissed',this.dataset.title)"><i class="fa-solid fa-ban" style="color:var(--color-danger);" aria-hidden="true"></i></div>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="reportModal">
  <div class="modal-box" style="max-width:560px;">
    <div class="modal-close" style="position:absolute;top:20px;right:20px;" onclick="closeModal('reportModal')" role="button" tabindex="0" aria-label="Close"><i class="fa-solid fa-xmark" aria-hidden="true"></i></div>
    <h3 class="mb-16" id="rmTitle">Report</h3>
    <div id="rmBody" style="font-size:0.9rem;line-height:1.6;"></div>

    <div class="form-group mt-16">
      <label class="form-label"><i class="fa-solid fa-user-plus" style="margin-right:6px;color:var(--text-muted);" aria-hidden="true"></i>Assign To</label>
      <div class="d-flex gap-8" style="flex-wrap:wrap;">
        <select id="rmAssignee" class="form-control" style="flex:1;min-width:180px;">
          <option value="">Select staff member…</option>
          <?php foreach ($assignees as $a): ?>
            <option value="<?= $a['user_id'] ?>"><?= clean($a['first_name'].' '.$a['last_name']) ?> (<?= ucfirst($a['role']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-outline btn-sm" onclick="assignReport()"><i class="fa-solid fa-share" aria-hidden="true"></i> <span id="rmAssignBtnLabel">Assign</span></button>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label"><i class="fa-solid fa-arrows-rotate" style="margin-right:6px;color:var(--text-muted);" aria-hidden="true"></i>Update Status</label>
      <select id="rmStatus" class="form-control">
        <option value="pending">Pending</option>
        <option value="under_review">Under Review</option>
        <option value="resolved">Resolved</option>
        <option value="dismissed">Dismissed</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">Remarks</label>
      <textarea id="rmRemarks" class="form-control" rows="3" placeholder="Notes visible to the reporting citizen..."></textarea>
    </div>
    <button type="button" class="btn btn-primary btn-block" onclick="updateReportStatus()"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Status Update</button>

    <div class="mt-16">
      <div class="text-muted" style="font-size:0.8rem;font-weight:600;text-transform:uppercase;margin-bottom:8px;"><i class="fa-solid fa-clock-rotate-left" style="margin-right:6px;" aria-hidden="true"></i>History</div>
      <div id="rmHistory" style="font-size:0.82rem;color:var(--text-muted);">Loading…</div>
    </div>
  </div>
</div>

<script>
let currentReportId = null;
const STATUS_ICONS = {
  pending: 'fa-clock', under_review: 'fa-magnifying-glass', resolved: 'fa-circle-check', dismissed: 'fa-ban', new: 'fa-circle-plus'
};

function openReportModal(r) {
  currentReportId = r.report_id;
  document.getElementById('rmTitle').innerHTML = `<i class="fa-solid fa-triangle-exclamation" style="color:var(--color-warning);margin-right:8px;" aria-hidden="true"></i>${escapeHtml(r.title)}`;
  const evidence = r.evidence_path ? `<div class="mt-8"><div class="text-muted" style="font-size:0.78rem;font-weight:600;text-transform:uppercase;margin-bottom:6px;"><i class="fa-solid fa-image" aria-hidden="true"></i> Evidence Photo</div><img src="${BASE_URL}/uploads/${r.evidence_path}" style="max-width:100%;border-radius:10px;"></div>` : '';
  const coords = (r.latitude && r.longitude) ? `${r.latitude}, ${r.longitude}` : 'Not provided';
  document.getElementById('rmBody').innerHTML = `
    <p><strong>Description:</strong> ${escapeHtml(r.description)}</p>
    <p><i class="fa-solid fa-location-dot text-muted" style="margin-right:6px;" aria-hidden="true"></i><strong>Location:</strong> ${escapeHtml((r.barangay||'')+(r.municipality?', '+r.municipality:'') || '—')}</p>
    <p><i class="fa-solid fa-map-pin text-muted" style="margin-right:6px;" aria-hidden="true"></i><strong>GPS:</strong> ${coords}</p>
    <p><i class="fa-solid fa-user text-muted" style="margin-right:6px;" aria-hidden="true"></i><strong>Reported by:</strong> ${escapeHtml(r.reporter_name)} (${escapeHtml(r.reporter_email)})</p>
    ${evidence}
  `;
  document.getElementById('rmStatus').value = r.status;
  document.getElementById('rmRemarks').value = r.admin_remarks || '';
  document.getElementById('rmAssignee').value = r.assigned_to || '';
  document.getElementById('rmAssignBtnLabel').textContent = r.assigned_to ? 'Reassign' : 'Assign';
  document.getElementById('rmHistory').textContent = 'Loading…';
  openModal('reportModal');
  loadReportHistory();
}

function escapeHtml(s) {
  const d = document.createElement('div');
  d.textContent = s || '';
  return d.innerHTML;
}

async function loadReportHistory() {
  const res = await apiRequest(BASE_URL + '/admin/actions/report_actions.php', {
    method: 'POST', body: { action: 'history', report_id: currentReportId }
  });
  const el = document.getElementById('rmHistory');
  if (!res.success || !res.history || !res.history.length) {
    el.textContent = 'No status changes yet.';
    return;
  }
  el.innerHTML = res.history.map(h => {
    const icon = STATUS_ICONS[h.new_status] || 'fa-circle';
    return `<div style="padding:6px 0;border-bottom:1px solid var(--border-color,#eee);">
       <i class="fa-solid ${icon}" style="margin-right:6px;color:var(--text-muted);" aria-hidden="true"></i>
       <strong>${escapeHtml(h.old_status || 'new')} → ${escapeHtml(h.new_status)}</strong>
       by ${escapeHtml(h.changed_by_name || 'System')} — ${new Date(h.created_at).toLocaleString()}
       ${h.remarks ? '<br><em>' + escapeHtml(h.remarks) + '</em>' : ''}
     </div>`;
  }).join('');
}

async function updateReportStatus() {
  const res = await apiRequest(BASE_URL + '/admin/actions/report_actions.php', {
    method: 'POST',
    body: {
      action: 'update_status',
      report_id: currentReportId,
      status: document.getElementById('rmStatus').value,
      remarks: document.getElementById('rmRemarks').value,
    }
  });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) { loadReportHistory(); setTimeout(() => location.reload(), 900); }
}

async function assignReport() {
  const assignee_id = document.getElementById('rmAssignee').value;
  if (!assignee_id) { showToast('Please select someone to assign this report to.', 'danger'); return; }
  const res = await apiRequest(BASE_URL + '/admin/actions/report_actions.php', {
    method: 'POST', body: { action: 'assign', report_id: currentReportId, assignee_id }
  });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 900);
}

// Quick actions from the table (Resolve / Dismiss) — same endpoint and status
// values as the full modal, just a one-click shortcut with a confirm step.
const QUICK_ACTION_CONFIG = {
  resolved: { title: 'Mark Report Resolved?', message: 'This report will be marked as resolved and the reporting citizen will be notified.', icon: 'fa-solid fa-circle-check', type: 'success', confirmText: 'Resolve' },
  dismissed: { title: 'Dismiss Report?', message: 'This report will be marked as dismissed / no violation found.', icon: 'fa-solid fa-ban', type: 'danger', confirmText: 'Dismiss' },
};

function quickReportAction(reportId, status, title) {
  const cfg = Object.assign({}, QUICK_ACTION_CONFIG[status]);
  cfg.message = `"${title}" — ${cfg.message}`;
  confirmAction(cfg, async () => {
    const res = await apiRequest(BASE_URL + '/admin/actions/report_actions.php', {
      method: 'POST',
      body: { action: 'update_status', report_id: reportId, status, remarks: '' }
    });
    showToast(res.message, res.success ? 'success' : 'danger');
    if (res.success) setTimeout(() => location.reload(), 900);
  });
}
</script>

<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
