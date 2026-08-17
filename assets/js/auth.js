/* ===================== Auth Pages JS ===================== */

// ---------- Show/hide password toggle ----------
document.querySelectorAll('.toggle-password').forEach(icon => {
  if (icon.dataset.passwordToggleBound === 'true') return;
  icon.dataset.passwordToggleBound = 'true';

  icon.addEventListener('click', function () {
    const input = this.closest('.input-icon-group')?.querySelector('input[type="password"], input[type="text"]');
    if (!input) return;

    const showPassword = input.type === 'password';
    input.type = showPassword ? 'text' : 'password';

    this.classList.toggle('fa-eye', !showPassword);
    this.classList.toggle('fa-eye-slash', showPassword);
    this.title = showPassword ? 'Hide password' : 'Show password';
    this.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
  });
});

// ---------- Login: submit -> show loading overlay -> redirect ----------
const loginForm = document.getElementById('loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = loginForm.querySelector('button[type="submit"]');
    const errorBox = document.getElementById('loginError');
    errorBox.style.display = 'none';
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:3px;"></span> Signing in...';

    const formData = new FormData(loginForm);
    const result = await apiRequest(loginForm.action, { method: 'POST', body: formData });

    if (result.success) {
      showLoadingScreen(result.redirect);
    } else {
      btn.disabled = false;
      btn.innerHTML = 'Login <i class="fa-solid fa-arrow-right"></i>';
      errorBox.textContent = result.message || 'Invalid email or password.';
      errorBox.style.display = 'block';
    }
  });
}

function showLoadingScreen(redirectUrl) {
  const overlay = document.createElement('div');
  overlay.className = 'loading-screen fade-in';
  overlay.innerHTML = `
    <div class="loading-logo"><i class="fa-solid fa-seedling"></i></div>
    <div class="loading-text" id="loadingText">Preparing your workspace...</div>
    <div class="loading-progress">
      <div class="progress-bar-track"><div class="progress-bar-fill" id="loadingFill"></div></div>
    </div>`;
  document.body.appendChild(overlay);

  const messages = ['Preparing your workspace...', 'Loading your dashboard...', 'Almost there...'];
  let msgIndex = 0;
  const textEl = overlay.querySelector('#loadingText');
  const fillEl = overlay.querySelector('#loadingFill');

  let progress = 0;
  const interval = setInterval(() => {
    progress += Math.random() * 18 + 8;
    if (progress >= 100) progress = 100;
    fillEl.style.width = progress + '%';
    if (progress > 33 && msgIndex === 0) { msgIndex = 1; textEl.textContent = messages[1]; }
    if (progress > 70 && msgIndex === 1) { msgIndex = 2; textEl.textContent = messages[2]; }
    if (progress >= 100) {
      clearInterval(interval);
      setTimeout(() => { window.location.href = redirectUrl; }, 400);
    }
  }, 220);
}

// ---------- Register: multi-step wizard ----------
const registerForm = document.getElementById('registerForm');
if (registerForm) {
  const steps = Array.from(document.querySelectorAll('.form-step'));
  const dots = Array.from(document.querySelectorAll('.step-dot'));
  const lines = Array.from(document.querySelectorAll('.step-line'));
  let current = 0;

  function renderStep() {
    steps.forEach((s, i) => s.classList.toggle('active', i === current));
    dots.forEach((d, i) => {
      d.classList.toggle('active', i === current);
      d.classList.toggle('done', i < current);
    });
    lines.forEach((l, i) => l.classList.toggle('done', i < current));
    window.scrollTo({ top: registerForm.offsetTop - 100, behavior: 'smooth' });
  }

  function validateStep(stepEl) {
    const inputs = stepEl.querySelectorAll('input[required], select[required]');
    let valid = true;
    inputs.forEach(input => {
      if (!input.value.trim()) {
        input.classList.add('invalid');
        valid = false;
      } else {
        input.classList.remove('invalid');
      }
    });
    if (stepEl.querySelector('#password')) {
      const pw = document.getElementById('password').value;
      const cpw = document.getElementById('confirm_password').value;
      const err = document.getElementById('passwordMatchError');
      if (pw !== cpw) {
        err.style.display = 'block';
        valid = false;
      } else {
        err.style.display = 'none';
      }
    }
    if (!valid) showToast('Please fill in all required fields.', 'warning');
    return valid;
  }

  document.querySelectorAll('.btn-next-step').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!validateStep(steps[current])) return;
      if (current < steps.length - 1) { current++; renderStep(); }
    });
  });
  document.querySelectorAll('.btn-prev-step').forEach(btn => {
    btn.addEventListener('click', () => { if (current > 0) { current--; renderStep(); } });
  });

  // Role picker
  document.querySelectorAll('.role-option').forEach(opt => {
    opt.addEventListener('click', () => {
      document.querySelectorAll('.role-option').forEach(o => o.classList.remove('selected'));
      opt.classList.add('selected');
      opt.querySelector('input').checked = true;
    });
  });

  // Profile picture preview
  const fileInput = document.getElementById('profile_picture');
  if (fileInput) {
    fileInput.addEventListener('change', function () {
      const preview = document.getElementById('avatarPreview');
      const dropZone = this.closest('.upload-drop');
      if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
          preview.src = e.target.result;
          preview.style.display = 'block';
          if (dropZone) {
            dropZone.classList.add('has-image');
          }
        };
        reader.readAsDataURL(this.files[0]);
      } else {
        preview.src = '#';
        preview.style.display = 'none';
        if (dropZone) dropZone.classList.remove('has-image');
      }
    });
  }

  registerForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (!validateStep(steps[current])) return;
    const btn = registerForm.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:3px;"></span> Creating account...';

    const formData = new FormData(registerForm);
    const result = await apiRequest(registerForm.action, { method: 'POST', body: formData });

    if (result.success) {
      showToast(result.message, 'success');
      setTimeout(() => { window.location.href = result.redirect; }, 1500);
    } else {
      btn.disabled = false;
      btn.innerHTML = 'Create Account <i class="fa-solid fa-check"></i>';
      showToast(result.message || 'Registration failed.', 'danger');
    }
  });

  renderStep();
}