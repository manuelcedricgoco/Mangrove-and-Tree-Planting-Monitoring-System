// Layer 13 — Backup & Recovery admin page

let pendingRestoreFilename = null;

function csrfToken() {
  return document.getElementById('csrfToken').value;
}

function escapeHtml(value) {
  const div = document.createElement('div');
  div.textContent = value ?? '';
  return div.innerHTML;
}

function renderBackupList(backups) {
  const container = document.getElementById('backupListContainer');

  if (!backups.length) {
    container.innerHTML = `
      <div class="empty-state">
        <i class="fa-solid fa-box-archive"></i>
        <h4>No backups yet</h4>
        <p>Click "Create Backup Now" to make your first one.</p>
      </div>`;
    return;
  }

  let html = `<div class="table-wrapper backup-table-wrapper"><table class="data-table backup-table">
    <thead><tr><th>File</th><th>Created</th><th>Size</th><th style="text-align:right;">Actions</th></tr></thead>
    <tbody>`;

  backups.forEach(b => {
    const filename = escapeHtml(b.filename);
    const encodedFilename = encodeURIComponent(b.filename);
    html += `<tr>
      <td data-label="File" class="backup-file-cell"><span><i class="fa-solid fa-file-lines"></i> ${filename}</span></td>
      <td data-label="Created">${escapeHtml(b.created_at_formatted)}</td>
      <td data-label="Size">${escapeHtml(b.size_formatted)}</td>
      <td data-label="Actions" class="table-cell-block">
        <div class="backup-actions">
        <a class="btn btn-outline btn-sm" href="${BASE_URL}/admin/actions/backup_download.php?filename=${encodedFilename}">
          <i class="fa-solid fa-download"></i> Download
        </a>
        <button class="btn btn-outline btn-sm" onclick="openRestoreModal('${filename}')">
          <i class="fa-solid fa-clock-rotate-left"></i> Restore
        </button>
        <button class="btn btn-danger btn-sm" onclick="deleteBackup('${filename}')">
          <i class="fa-solid fa-trash"></i>
        </button>
        </div>
      </td>
    </tr>`;
  });

  html += '</tbody></table></div>';
  container.innerHTML = html;
}

async function loadBackups() {
  const res = await apiRequest(BASE_URL + '/admin/actions/backup_actions.php', {
    method: 'POST',
    body: { action: 'list' }
  });
  if (res.success) {
    renderBackupList(res.backups);
  } else {
    document.getElementById('backupListContainer').innerHTML =
      `<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><h4>Could not load backups</h4><p>${res.message}</p></div>`;
  }
}

async function createBackup() {
  const btn = document.getElementById('createBackupBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Creating backup...';

  const res = await apiRequest(BASE_URL + '/admin/actions/backup_actions.php', {
    method: 'POST',
    body: { action: 'create', csrf_token: csrfToken() }
  });

  showToast(res.message, res.success ? 'success' : 'danger');
  btn.disabled = false;
  btn.innerHTML = '<i class="fa-solid fa-database"></i> Create Backup Now';

  if (res.success) loadBackups();
}

async function deleteBackup(filename) {
  if (!confirm(`Delete backup "${filename}"? This cannot be undone.`)) return;

  const res = await apiRequest(BASE_URL + '/admin/actions/backup_actions.php', {
    method: 'POST',
    body: { action: 'delete', filename, csrf_token: csrfToken() }
  });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) loadBackups();
}

function openRestoreModal(filename) {
  pendingRestoreFilename = filename;
  document.getElementById('restoreFilename').textContent = filename;
  document.getElementById('restoreConfirmInput').value = '';
  openModal('restoreModal');
}

document.getElementById('createBackupBtn').addEventListener('click', createBackup);

document.getElementById('confirmRestoreBtn').addEventListener('click', async function () {
  const confirmText = document.getElementById('restoreConfirmInput').value.trim();
  if (confirmText !== 'RESTORE') {
    showToast('Please type RESTORE exactly to confirm.', 'danger');
    return;
  }
  if (!pendingRestoreFilename) return;

  this.disabled = true;
  this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Restoring...';

  const res = await apiRequest(BASE_URL + '/admin/actions/backup_actions.php', {
    method: 'POST',
    body: { action: 'restore', filename: pendingRestoreFilename, confirm: confirmText, csrf_token: csrfToken() }
  });

  showToast(res.message, res.success ? 'success' : 'danger', 6000);
  this.disabled = false;
  this.innerHTML = 'Restore Database';

  if (res.success) {
    closeModal('restoreModal');
    setTimeout(() => window.location.reload(), 1500);
  }
});

loadBackups();
