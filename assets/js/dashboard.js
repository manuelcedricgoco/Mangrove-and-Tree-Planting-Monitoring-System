/* ===================== Dashboard JS ===================== */

// Sidebar collapse (desktop)
const sidebar = document.getElementById('sidebar');
const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
if (sidebarToggleBtn) {
  sidebarToggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('collapsed');
    localStorage.setItem('mtpms_sidebar', sidebar.classList.contains('collapsed') ? 'collapsed' : 'open');
  });
  if (localStorage.getItem('mtpms_sidebar') === 'collapsed') sidebar.classList.add('collapsed');
}

// Sidebar mobile toggle
const mobileMenuBtn = document.getElementById('mobileMenuBtn');
if (mobileMenuBtn) {
  mobileMenuBtn.addEventListener('click', () => sidebar.classList.toggle('mobile-open'));
  document.addEventListener('click', (e) => {
    if (sidebar.classList.contains('mobile-open') && !sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
      sidebar.classList.remove('mobile-open');
    }
  });
}

// Notification dropdown
const notifBtn = document.getElementById('notifBtn');
const notifDropdown = document.getElementById('notifDropdown');
if (notifBtn) {
  notifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    notifDropdown.classList.toggle('open');
  });
  document.addEventListener('click', (e) => {
    if (!notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) notifDropdown.classList.remove('open');
  });
}

// Theme toggle button binding
const themeSwitchBtn = document.getElementById('themeSwitch');
if (themeSwitchBtn) themeSwitchBtn.addEventListener('click', toggleTheme);

// Generic delete-confirm binding for buttons with [data-confirm-delete]
document.addEventListener('click', function (e) {
  const btn = e.target.closest('[data-confirm-delete]');
  if (!btn) return;
  e.preventDefault();
  confirmAction(btn.dataset.confirmDelete || 'Are you sure you want to delete this record?', () => {
    if (btn.tagName === 'A') window.location.href = btn.href;
    else if (btn.form) btn.form.submit();
  });
});

// Mark all notifications read
async function markAllNotificationsRead() {
  const res = await apiRequest(BASE_URL + '/includes/functions/ajax_notifications.php?action=mark_all_read', { method: 'POST' });
  if (res.success) {
    document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
    const badge = document.getElementById('notifBadge');
    if (badge) badge.remove();
  }
}