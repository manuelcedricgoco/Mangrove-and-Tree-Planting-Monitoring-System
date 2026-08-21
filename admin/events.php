<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Events';
$current_page = 'events';
$breadcrumb = 'Admin / Events';
$extra_css = ['dashboard.css'];

$events = $pdo->query("
  SELECT ve.*, ps.site_name, COUNT(ep.participant_id) joined
  FROM volunteer_events ve
  JOIN planting_sites ps ON ps.site_id = ve.site_id
  LEFT JOIN event_participants ep ON ep.event_id = ve.event_id
  GROUP BY ve.event_id ORDER BY ve.event_date DESC
")->fetchAll();

$sites = $pdo->query("SELECT site_id, site_name FROM planting_sites WHERE status='active' ORDER BY site_name")->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <div class="toolbar">
          <h3>Volunteer Events</h3>
          <button class="btn btn-primary btn-sm" onclick="openModal('eventModal')"><i class="fa-solid fa-plus"></i> Create Event</button>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Title</th><th>Site</th><th>Date</th><th>Volunteers</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($events)): ?>
              <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-calendar-days"></i><h4>No events yet</h4><p>Create your first volunteer planting event.</p></div></td></tr>
            <?php else: foreach ($events as $e):
              $badge = ['upcoming'=>'badge-info','ongoing'=>'badge-warning','completed'=>'badge-success','cancelled'=>'badge-danger'][$e['status']];
            ?>
              <tr>
                <td data-label="Title" style="font-weight:600;"><?= clean($e['title']) ?></td>
                <td data-label="Site"><?= clean($e['site_name']) ?></td>
                <td data-label="Date"><?= date('M j, Y', strtotime($e['event_date'])) ?> · <?= date('g:i A', strtotime($e['start_time'])) ?></td>
                <td data-label="Volunteers"><?= (int)$e['joined'] ?> / <?= (int)$e['max_volunteers'] ?></td>
                <td data-label="Status"><span class="badge <?= $badge ?>"><?= ucfirst($e['status']) ?></span></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <a href="event_participants.php?event_id=<?= $e['event_id'] ?>" class="icon-btn" title="View Participants"><i class="fa-solid fa-users"></i></a>
                    <div class="icon-btn" title="QR Code" onclick="showQr('<?= clean($e['qr_code_token']) ?>','<?= clean($e['title']) ?>')"><i class="fa-solid fa-qrcode"></i></div>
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

<div class="modal-overlay" id="eventModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Create Volunteer Event</h3><div class="modal-close" onclick="closeModal('eventModal')"><i class="fa-solid fa-xmark"></i></div></div>
    <form id="eventForm">
      <div class="form-group"><label class="form-label">Event Title</label><input type="text" name="title" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Planting Site</label>
        <select name="site_id" class="form-control" required>
          <option value="">Select site</option>
          <?php foreach ($sites as $s): ?><option value="<?= $s['site_id'] ?>"><?= clean($s['site_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Event Date</label><input type="date" name="event_date" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Max Volunteers</label><input type="number" name="max_volunteers" class="form-control" min="1" value="50" required></div>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Start Time</label><input type="time" name="start_time" class="form-control" required></div>
        <div class="form-group"><label class="form-label">End Time</label><input type="time" name="end_time" class="form-control"></div>
      </div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
      <button type="submit" class="btn btn-primary btn-block">Create Event <i class="fa-solid fa-check"></i></button>
    </form>
  </div>
</div>

<div class="modal-overlay" id="qrModal">
  <div class="modal-box" style="max-width:360px;text-align:center;">
    <div class="modal-header"><h3 id="qrTitle">Event QR</h3><div class="modal-close" onclick="closeModal('qrModal')"><i class="fa-solid fa-xmark"></i></div></div>
    <div id="qrCanvasWrap" style="display:flex;justify-content:center;padding:10px;"></div>
    <div id="qrTokenText" style="font-family:monospace;font-size:0.85rem;letter-spacing:0.5px;background:var(--bg-surface-hover);border:1px dashed var(--border-color-strong);border-radius:var(--radius-sm);padding:8px 12px;margin-top:8px;word-break:break-all;"></div>
    <p class="text-muted mt-16" style="font-size:0.8rem;">Volunteers scan this code on-site to record attendance, or type the code above if their camera isn't working.</p>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.getElementById('eventForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const formData = new FormData(this);
  const payload = Object.fromEntries(formData.entries());
  const res = await apiRequest(BASE_URL + '/admin/actions/event_actions.php', { method: 'POST', body: { ...payload, action: 'create' } });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) { closeModal('eventModal'); setTimeout(() => location.reload(), 900); }
});
function showQr(token, title) {
  document.getElementById('qrTitle').textContent = 'QR — ' + title;
  const wrap = document.getElementById('qrCanvasWrap');
  wrap.innerHTML = '';
  new QRCode(wrap, { text: token, width: 200, height: 200, colorDark: '#157a41' });
  document.getElementById('qrTokenText').textContent = token;
  openModal('qrModal');
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
