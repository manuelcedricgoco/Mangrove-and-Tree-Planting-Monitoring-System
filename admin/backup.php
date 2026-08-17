<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Backup & Recovery';
$current_page = 'backup';
$breadcrumb = 'Admin / Backup & Recovery';
$extra_css = ['dashboard.css'];
$extra_js = ['backup.js'];

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">

      <div class="card mb-24">
        <div class="toolbar">
          <div>
            <h3>Database Backups</h3>
            <p style="color:var(--color-text-secondary,#667);margin-top:4px;">
              Layer 13 — Availability &amp; Recovery. Create a downloadable snapshot of the
              entire database, or restore from a previous one if something goes wrong.
            </p>
          </div>
          <button class="btn btn-primary" id="createBackupBtn">
            <i class="fa-solid fa-database"></i> Create Backup Now
          </button>
        </div>
      </div>
      <input type="hidden" id="csrfToken" value="<?= htmlspecialchars(csrf_token()) ?>">

      <div class="card">
        <div id="backupListContainer">
          <div class="empty-state"><i class="fa-solid fa-spinner fa-spin"></i><h4>Loading backups...</h4></div>
        </div>
      </div>

      <div class="card mt-24">
        <h3 class="mb-16">Automate this</h3>
        <p style="color:var(--color-text-secondary,#667);">
          Manual backups are useful before risky changes, but set up a scheduled backup too so
          one runs automatically even if no admin logs in that day.
        </p>
        <ul style="margin-top:10px;line-height:1.9;">
          <li><strong>Windows (XAMPP) — Task Scheduler:</strong> create a Daily task that runs
            <code>C:\xampp\php\php.exe C:\xampp\htdocs\mangrove\database\backup_cli.php</code></li>
          <li><strong>Linux / shared hosting — cron:</strong>
            <code>0 2 * * * php /path/to/mangrove/database/backup_cli.php</code></li>
        </ul>
      </div>

    </div>
  </div>
</div>

<!-- Restore confirmation modal -->
<div class="modal-overlay" id="restoreModal">
  <div class="modal-box" style="max-width:460px;">
    <div class="modal-close" onclick="closeModal('restoreModal')"><i class="fa-solid fa-xmark"></i></div>
    <div class="confirm-modal-icon" style="color:#dc2626;"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <h3>Restore this backup?</h3>
    <p style="margin:10px 0;">
      This will <strong>overwrite the entire current database</strong> with the contents of
      <code id="restoreFilename"></code>. A safety snapshot of the current state is taken
      automatically first, but this is still a destructive action.
    </p>
    <p style="margin-bottom:10px;">Type <strong>RESTORE</strong> to confirm:</p>
    <input type="text" id="restoreConfirmInput" class="form-control" placeholder="RESTORE" style="margin-bottom:16px;">
    <div class="confirm-modal-actions">
      <button type="button" class="btn btn-outline" onclick="closeModal('restoreModal')">Cancel</button>
      <button type="button" class="btn btn-danger" id="confirmRestoreBtn">Restore Database</button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
