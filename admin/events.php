<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Events';
$current_page = 'events';
$breadcrumb = 'Admin / Events';
$extra_css = ['dashboard.css'];

$events = $pdo->query("
  SELECT ve.*, ps.site_name,
         (SELECT COUNT(*) FROM event_participants ep WHERE ep.event_id = ve.event_id) joined,
         (SELECT COUNT(*) FROM event_participants ep WHERE ep.event_id = ve.event_id AND ep.attendance_status = 'attended') attended
  FROM volunteer_events ve
  JOIN planting_sites ps ON ps.site_id = ve.site_id
  ORDER BY FIELD(ve.status, 'ongoing', 'upcoming', 'completed', 'cancelled'), ve.event_date DESC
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
            <thead><tr><th>Title</th><th>Site</th><th>Date</th><th>Registered</th><th>Attended</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($events)): ?>
              <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-calendar-days"></i><h4>No events yet</h4><p>Create your first volunteer planting event.</p></div></td></tr>
            <?php else: foreach ($events as $e):
              $badge = ['upcoming'=>'badge-info','ongoing'=>'badge-warning','completed'=>'badge-success','cancelled'=>'badge-danger'][$e['status']];
              $is_past = $e['event_date'] < date('Y-m-d');
            ?>
              <tr>
                <td data-label="Title" style="font-weight:600;"><?= clean($e['title']) ?></td>
                <td data-label="Site"><?= clean($e['site_name']) ?></td>
                <td data-label="Date"><?= date('M j, Y', strtotime($e['event_date'])) ?> · <?= date('g:i A', strtotime($e['start_time'])) ?></td>
                <td data-label="Registered"><?= (int)$e['joined'] ?> / <?= (int)$e['max_volunteers'] ?></td>
                <td data-label="Attended"><?= (int)$e['attended'] ?></td>
                <td data-label="Status">
                  <div class="status-stack">
                    <span class="badge <?= $badge ?>"><?= ucfirst(clean($e['status'])) ?></span>
                    <?php if ($is_past && $e['status'] === 'upcoming'): ?><span class="text-muted status-hint">Date passed — update status</span><?php endif; ?>
                  </div>
                </td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <a href="event_participants.php?event_id=<?= (int) $e['event_id'] ?>" class="icon-btn" title="View Participants" aria-label="View participants"><i class="fa-solid fa-users"></i></a>
                    <button type="button" class="icon-btn" title="QR Code" aria-label="Show check-in QR code" data-token="<?= clean($e['qr_code_token']) ?>" data-title="<?= clean($e['title']) ?>" onclick="showQr(this.dataset.token, this.dataset.title)"><i class="fa-solid fa-qrcode"></i></button>
                    <?php if ($e['status'] === 'upcoming'): ?>
                      <button type="button" class="icon-btn" title="Start (mark ongoing)" aria-label="Mark ongoing" data-title="<?= clean($e['title']) ?>" onclick="eventStatus(<?= (int) $e['event_id'] ?>,'ongoing',this.dataset.title)"><i class="fa-solid fa-play" style="color:var(--color-warning);"></i></button>
                    <?php endif; ?>
                    <?php if (in_array($e['status'], ['upcoming','ongoing'], true)): ?>
                      <button type="button" class="icon-btn" title="Mark completed" aria-label="Mark completed" data-title="<?= clean($e['title']) ?>" onclick="eventStatus(<?= (int) $e['event_id'] ?>,'completed',this.dataset.title)"><i class="fa-solid fa-flag-checkered" style="color:var(--color-success);"></i></button>
                      <button type="button" class="icon-btn" title="Cancel event" aria-label="Cancel event" data-title="<?= clean($e['title']) ?>" onclick="eventStatus(<?= (int) $e['event_id'] ?>,'cancelled',this.dataset.title)"><i class="fa-solid fa-ban" style="color:var(--color-danger);"></i></button>
                    <?php elseif ($e['status'] === 'cancelled' && !$is_past): ?>
                      <button type="button" class="icon-btn" title="Reinstate event" aria-label="Reinstate event" data-title="<?= clean($e['title']) ?>" onclick="eventStatus(<?= (int) $e['event_id'] ?>,'upcoming',this.dataset.title)"><i class="fa-solid fa-rotate-left" style="color:var(--color-success);"></i></button>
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

<div class="modal-overlay" id="eventModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Create Volunteer Event</h3><button type="button" class="modal-close" onclick="closeModal('eventModal')" aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>
    <?php if (empty($sites)): ?><div class="alert alert-warning mb-16"><i class="fa-solid fa-triangle-exclamation"></i> Add an active planting site first — events must take place at a site.</div><?php endif; ?>
    <form id="eventForm">
      <div class="form-group"><label class="form-label">Event Title</label><input type="text" name="title" class="form-control" maxlength="150" required></div>
      <div class="form-group"><label class="form-label">Planting Site</label>
        <select name="site_id" class="form-control" required>
          <option value="">Select site</option>
          <?php foreach ($sites as $s): ?><option value="<?= $s['site_id'] ?>"><?= clean($s['site_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Event Date</label><input type="date" name="event_date" class="form-control" min="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label class="form-label">Max Volunteers</label><input type="number" name="max_volunteers" class="form-control" min="1" max="10000" value="50" required></div>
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
    <div class="modal-header"><h3 id="qrTitle">Event QR</h3><button type="button" class="modal-close" onclick="closeModal('qrModal')" aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>
    <div id="qrCanvasWrap" style="display:flex;justify-content:center;padding:10px;"></div>
    <div id="qrTokenText" style="font-family:monospace;font-size:0.85rem;letter-spacing:0.5px;background:var(--bg-surface-hover);border:1px dashed var(--border-color-strong);border-radius:var(--radius-sm);padding:8px 12px;margin-top:8px;word-break:break-all;"></div>
    <p class="text-muted mt-16" style="font-size:0.8rem;">Volunteers scan this code on-site to record attendance, or type the code above if their camera isn't working.</p>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/vendor/qrcodejs/qrcode.min.js"></script>
<script>
const EVENT_STATUS_CONFIG = {
  ongoing:   { title: 'Start Event?', message: 'Marks the event as ongoing. Volunteers can check in with the QR code while it is ongoing.', icon: 'fa-solid fa-play', type: 'warning', confirmText: 'Mark Ongoing' },
  completed: { title: 'Complete Event?', message: 'Marks the event as completed. Check-in and new registrations close.', icon: 'fa-solid fa-flag-checkered', type: 'success', confirmText: 'Mark Completed' },
  cancelled: { title: 'Cancel Event?', message: 'Registered volunteers will be notified that the event is cancelled.', icon: 'fa-solid fa-ban', type: 'danger', confirmText: 'Cancel Event' },
  upcoming:  { title: 'Reinstate Event?', message: 'The event returns to the schedule and registered volunteers are notified.', icon: 'fa-solid fa-rotate-left', type: 'success', confirmText: 'Reinstate' },
};
function eventStatus(id, status, title) {
  const cfg = Object.assign({}, EVENT_STATUS_CONFIG[status]);
  cfg.message = `"${title}" — ${cfg.message}`;
  confirmAction(cfg, async () => {
    const res = await apiRequest(BASE_URL + '/admin/actions/event_actions.php', { method: 'POST', body: { action: 'update_status', event_id: id, status } });
    showToast(res.message, res.success ? 'success' : 'danger');
    if (res.success) setTimeout(() => location.reload(), 900);
  });
}
document.getElementById('eventForm').addEventListener('submit', async function(e){
  e.preventDefault();
  if (!this.reportValidity()) return;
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
