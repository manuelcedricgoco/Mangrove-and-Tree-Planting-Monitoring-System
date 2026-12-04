/* ============================================================
   Core JS — ripple, toast, modal, theme, AJAX helper
   ============================================================ */

// ---------- Ripple click effect bwisit nato nahirapan ako hanapin ----------
// document.addEventListener('click', function (e) {
//   const target = e.target.closest('.btn, .nav-item, .icon-btn, .gallery-dot, .card');
//   if (!target) return;
//   const rect = target.getBoundingClientRect();
//   const ripple = document.createElement('span');
//   const size = Math.max(rect.width, rect.height);
//   ripple.className = 'ripple';
//   ripple.style.width = ripple.style.height = size + 'px';
//   ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
//   ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
//   target.style.position = target.style.position || 'relative';
//   target.style.overflow = 'hidden';
//   target.appendChild(ripple);
//   setTimeout(() => ripple.remove(), 650);
// });

// ---------- Toast notifications ----------
function showToast(message, type = 'info', duration = 4000) {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const icons = { success: 'fa-circle-check', warning: 'fa-triangle-exclamation', danger: 'fa-circle-xmark', info: 'fa-circle-info' };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.setAttribute('role', type === 'danger' ? 'alert' : 'status');
  const icon = document.createElement('i');
  icon.className = `fa-solid ${icons[type] || icons.info}`;
  icon.setAttribute('aria-hidden', 'true');
  const text = document.createElement('span');
  // textContent, never innerHTML: messages can echo user-entered names/titles.
  text.textContent = message == null ? '' : String(message);
  toast.append(icon, text);
  container.appendChild(toast);
  setTimeout(() => {
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

// ---------- Modal helper ----------
let _lastFocusBeforeModal = null;
function openModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  _lastFocusBeforeModal = document.activeElement;
  modal.classList.add('active');
  modal.setAttribute('aria-hidden', 'false');
  const box = modal.querySelector('.modal-box');
  if (box) {
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
  }
  document.body.classList.add('modal-open');
  // Move focus into the dialog for keyboard / screen-reader users.
  setTimeout(() => {
    const focusable = modal.querySelector('input:not([type=hidden]), select, textarea, button:not(.modal-close)');
    if (focusable) focusable.focus({ preventScroll: true });
  }, 50);
}
function closeModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.remove('active');
  modal.setAttribute('aria-hidden', 'true');
  if (!document.querySelector('.modal-overlay.active')) document.body.classList.remove('modal-open');
  if (_lastFocusBeforeModal && typeof _lastFocusBeforeModal.focus === 'function') _lastFocusBeforeModal.focus();
}
document.addEventListener('click', function (e) {
  if (e.target.classList.contains('modal-overlay')) {
    closeModal(e.target.id);
  }
});
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') {
    const open = document.querySelectorAll('.modal-overlay.active');
    if (open.length) closeModal(open[open.length - 1].id);
  }
});

// Div-based icon buttons: make them reachable and announced as buttons.
// (Keyboard activation is handled in dashboard.js.)
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('div.icon-btn[onclick], div.modal-close').forEach(el => {
    if (!el.hasAttribute('role')) el.setAttribute('role', 'button');
    if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '0');
    if (!el.hasAttribute('aria-label') && el.title) el.setAttribute('aria-label', el.title);
    if (el.classList.contains('modal-close') && !el.hasAttribute('aria-label')) el.setAttribute('aria-label', 'Close');
  });
});

// ---------- Dark mode ----------
(function initTheme() {
  const saved = localStorage.getItem('mtpms_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();
function toggleTheme() {
  const html = document.documentElement;
  const current = html.getAttribute('data-theme');
  const next = current === 'dark' ? 'light' : 'dark';
  html.setAttribute('data-theme', next);
  localStorage.setItem('mtpms_theme', next);
}

// ---------- AJAX helper (fetch wrapper) ----------
async function apiRequest(url, options = {}) {
  try {
    const method = (options.method || 'GET').toUpperCase();
    let body = options.body;

    // Attach the CSRF token automatically to every state-changing request so
    // individual pages/scripts don't each have to remember to do it.
    if (method !== 'GET' && typeof CSRF_TOKEN !== 'undefined' && CSRF_TOKEN) {
      if (body instanceof FormData) {
        if (!body.has('csrf_token')) body.append('csrf_token', CSRF_TOKEN);
      } else {
        body = Object.assign({}, body || {}, { csrf_token: CSRF_TOKEN });
      }
    }

    const res = await fetch(url, {
      method: options.method || 'GET',
      headers: Object.assign(
        { 'X-Requested-With': 'XMLHttpRequest' },
        body instanceof FormData ? {} : { 'Content-Type': 'application/json' }
      ),
      body: body instanceof FormData ? body : (body ? JSON.stringify(body) : undefined),
    });
    let data;
    try {
      data = await res.json();
    } catch (parseErr) {
      return { success: false, message: res.ok ? 'Unexpected server response. Please try again.' : `Server error (${res.status}). Please try again.` };
    }
    // Session ended / account deactivated: send the user to the login page.
    if (res.status === 401 && data && data.redirect) {
      showToast(data.message || 'Please log in again.', 'warning');
      setTimeout(() => { window.location.href = data.redirect; }, 1200);
    }
    return data;
  } catch (err) {
    console.error(err);
    return { success: false, message: 'Network error. Please try again.' };
  }
}

// ---------- Skeleton loader helper ----------
function renderSkeletonRows(container, rows = 5, cols = 5) {
  let html = '';
  for (let r = 0; r < rows; r++) {
    html += '<tr>';
    for (let c = 0; c < cols; c++) html += '<td><div class="skeleton skeleton-text"></div></td>';
    html += '</tr>';
  }
  container.innerHTML = html;
}

// ---------- Animated counters (statistics section) ----------
function animateCounter(el, target, duration = 1800) {
  const start = 0;
  const startTime = performance.now();
  function tick(now) {
    const progress = Math.min((now - startTime) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.floor(start + (target - start) * eased).toLocaleString();
    if (progress < 1) requestAnimationFrame(tick);
    else el.textContent = target.toLocaleString();
  }
  requestAnimationFrame(tick);
}

// ---------- Password visibility toggle ----------
function initPasswordToggles() {
  document.querySelectorAll('.toggle-password').forEach(icon => {
    if (icon.dataset.passwordToggleBound === 'true') return;
    icon.dataset.passwordToggleBound = 'true';

    icon.addEventListener('click', () => {
      const input = icon.closest('.input-icon-group')?.querySelector('input[type="password"], input[type="text"]');
      if (!input) return;

      const showPassword = input.type === 'password';
      input.type = showPassword ? 'text' : 'password';
      icon.classList.toggle('fa-eye', !showPassword);
      icon.classList.toggle('fa-eye-slash', showPassword);
      icon.title = showPassword ? 'Hide password' : 'Show password';
      icon.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
    });
  });
}
document.addEventListener('DOMContentLoaded', initPasswordToggles);

// ---------- Confirm modal helper ----------
// Usage: confirmAction({ title, message, confirmText, type: 'danger'|'warning'|'success'|'primary', icon: 'fa-solid fa-...' }, onConfirm)
// Backward compatible: confirmAction('Are you sure?', onConfirm) still works (falls back to native confirm).
let _confirmActionCallback = null;

function confirmAction(options, onConfirm) {
  // Legacy signature support: confirmAction(message, onConfirm)
  if (typeof options === 'string') {
    if (window.confirm(options)) onConfirm();
    return;
  }

  const modal = document.getElementById('confirmModal');
  if (!modal) {
    // Fallback if the modal partial isn't present on this page
    if (window.confirm(options.message || 'Are you sure?')) options.onConfirm && options.onConfirm();
    return;
  }

  const type = options.type || 'primary';
  const iconEl = document.getElementById('confirmModalIcon');
  const titleEl = document.getElementById('confirmModalTitle');
  const messageEl = document.getElementById('confirmModalMessage');
  const btn = document.getElementById('confirmModalBtn');

  iconEl.className = `confirm-modal-icon confirm-modal-icon-${type}`;
  iconEl.innerHTML = `<i class="${options.icon || 'fa-solid fa-circle-question'}"></i>`;
  titleEl.textContent = options.title || 'Are you sure?';
  messageEl.textContent = options.message || 'This action cannot be undone.';
  btn.textContent = options.confirmText || 'Confirm';
  btn.className = `btn ${type === 'danger' ? 'btn-danger' : type === 'warning' ? 'btn-warning' : type === 'success' ? 'btn-primary' : 'btn-primary'}`;

  _confirmActionCallback = options.onConfirm || onConfirm || null;
  openModal('confirmModal');
}

document.addEventListener('DOMContentLoaded', function () {
  const confirmBtn = document.getElementById('confirmModalBtn');
  if (confirmBtn) {
    confirmBtn.addEventListener('click', function () {
      closeModal('confirmModal');
      const cb = _confirmActionCallback;
      _confirmActionCallback = null;
      if (typeof cb === 'function') cb();
    });
  }
});
