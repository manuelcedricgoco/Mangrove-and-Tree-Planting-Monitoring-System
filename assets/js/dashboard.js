/* ===================== Dashboard JS ===================== */

// Sidebar collapse (desktop)
const sidebar = document.getElementById('sidebar');
const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
if (sidebarToggleBtn) {
  // Restore saved state before the user can see/interact, avoiding a visible snap.
  if (localStorage.getItem('mtpms_sidebar') === 'collapsed') sidebar.classList.add('collapsed');
  sidebarToggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('collapsed');
    localStorage.setItem('mtpms_sidebar', sidebar.classList.contains('collapsed') ? 'collapsed' : 'open');
    document.dispatchEvent(new Event('sidebar:toggled'));
  });
}

// Collapsed-sidebar icon tooltips. Positioned via JS (fixed to the viewport)
// instead of a CSS :hover reveal so the sidebar-nav's scrollbox can keep a
// normal overflow-y:auto at all times — no overflow:visible hacks that would
// let the icon list spill past the sidebar's height.
(function () {
  if (!sidebar) return;
  let tooltipEl = null;
  function showTooltip(item) {
    if (!sidebar.classList.contains('collapsed')) return;
    const label = item.querySelector('.nav-label-text');
    if (!label) return;
    if (!tooltipEl) {
      tooltipEl = document.createElement('div');
      tooltipEl.className = 'sidebar-tooltip';
      document.body.appendChild(tooltipEl);
    }
    tooltipEl.textContent = label.textContent.trim();
    const rect = item.getBoundingClientRect();
    tooltipEl.style.top = (rect.top + rect.height / 2) + 'px';
    tooltipEl.style.left = (rect.right + 14) + 'px';
    tooltipEl.classList.add('visible');
  }
  function hideTooltip() {
    if (tooltipEl) tooltipEl.classList.remove('visible');
  }
  document.querySelectorAll('.sidebar .nav-item').forEach((item) => {
    item.addEventListener('mouseenter', () => showTooltip(item));
    item.addEventListener('mouseleave', hideTooltip);
  });
  // Sidebar scrolling while hovered, or toggling collapse, should dismiss any open tooltip.
  sidebar.addEventListener('click', hideTooltip);
  document.querySelector('.sidebar-nav')?.addEventListener('scroll', hideTooltip);
})();


// Sidebar mobile toggle
const mobileMenuBtn = document.getElementById('mobileMenuBtn');
if (mobileMenuBtn) {
  const setMobileOpen = (open) => {
    sidebar.classList.toggle('mobile-open', open);
    document.body.classList.toggle('sidebar-mobile-open', open);
    mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  };
  mobileMenuBtn.addEventListener('click', () => setMobileOpen(!sidebar.classList.contains('mobile-open')));
  document.addEventListener('click', (e) => {
    if (sidebar.classList.contains('mobile-open') && !sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
      setMobileOpen(false);
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) setMobileOpen(false);
  });
}

// Notification dropdown
const notifBtn = document.getElementById('notifBtn');
const notifDropdown = document.getElementById('notifDropdown');
if (notifBtn) {
  notifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    notifDropdown.classList.toggle('open');
    notifBtn.setAttribute('aria-expanded', notifDropdown.classList.contains('open') ? 'true' : 'false');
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

// Keyboard support for icon-only action buttons (div.icon-btn[role="button"]).
// These act like buttons and carry aria-label/title for screen readers, but
// as <div>s they don't get Enter/Space activation for free like a real
// <button> would — this makes them behave the same way for keyboard users.
document.addEventListener('keydown', function (e) {
  if (e.key !== 'Enter' && e.key !== ' ') return;
  const btn = e.target.closest('.icon-btn[role="button"], .modal-close[role="button"], [role="button"][tabindex]');
  if (btn && (btn.tagName === 'BUTTON' || btn.tagName === 'A')) return;
  if (!btn) return;
  e.preventDefault();
  btn.click();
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