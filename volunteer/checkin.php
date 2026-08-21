<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('volunteer');

$page_title = 'Scan to Check In';
$current_page = 'checkin';
$breadcrumb = 'Volunteer / Scan to Check In';
$extra_css = ['dashboard.css'];

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card" style="max-width:520px;margin:0 auto;">
        <div class="text-center mb-16" style="text-align:center;">
          <div class="icon-box" style="width:56px;height:56px;border-radius:14px;background:var(--color-primary);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:1.4rem;color:#fff;">
            <i class="fa-solid fa-qrcode"></i>
          </div>
          <h3 style="margin-bottom:4px;">Scan Event QR Code</h3>
          <p class="text-muted" style="font-size:0.85rem;">Point your camera at the QR code shown at the planting site to record your attendance.</p>
        </div>

        <div id="scannerWrap" style="position:relative;border-radius:var(--radius-md);overflow:hidden;background:#000;aspect-ratio:1/1;max-width:360px;margin:0 auto;">
          <video id="scanVideo" playsinline muted style="width:100%;height:100%;object-fit:cover;display:none;"></video>
          <canvas id="scanCanvas" style="display:none;"></canvas>
          <div id="scanFrame" style="position:absolute;inset:12%;border:3px solid rgba(255,255,255,0.85);border-radius:16px;box-shadow:0 0 0 2000px rgba(0,0,0,0.35);pointer-events:none;display:none;"></div>
          <div id="scanPlaceholder" style="height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#94a3b8;gap:10px;">
            <i class="fa-solid fa-camera" style="font-size:1.8rem;"></i>
            <span style="font-size:0.85rem;">Camera preview will appear here</span>
          </div>
        </div>

        <div id="scanStatus" class="text-muted" style="text-align:center;font-size:0.82rem;margin-top:14px;min-height:20px;"></div>

        <div class="d-flex gap-8" style="margin-top:16px;">
          <button type="button" id="startBtn" class="btn btn-primary btn-block" onclick="startScanner()"><i class="fa-solid fa-camera"></i> Start Camera</button>
          <button type="button" id="stopBtn" class="btn btn-outline btn-block" onclick="stopScanner()" style="display:none;"><i class="fa-solid fa-stop"></i> Stop</button>
        </div>

        <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border-color);">
          <p class="text-muted" style="font-size:0.8rem;margin-bottom:10px;">Camera not working? Enter the code shown under the QR code instead.</p>
          <form id="manualForm" class="d-flex gap-8" onsubmit="return submitManualCode(event)">
            <input type="text" id="manualCode" class="form-control" placeholder="Enter event code" autocomplete="off">
            <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-arrow-right"></i></button>
          </form>
        </div>
      </div>

      <div id="resultCard" class="card mt-16" style="max-width:520px;margin:16px auto 0;display:none;text-align:center;">
        <div id="resultIcon" style="width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto 16px;"></div>
        <h3 id="resultTitle" style="margin-bottom:6px;"></h3>
        <p id="resultMessage" class="text-muted" style="font-size:0.9rem;margin-bottom:18px;"></p>
        <button type="button" class="btn btn-outline" onclick="resetScanner()"><i class="fa-solid fa-rotate-left"></i> Scan Another</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jsQR/1.4.0/jsQR.js"></script>
<script>
let scanStream = null;
let scanRAF = null;
let scanLocked = false; // prevents firing multiple check-in requests for one scan

const video = document.getElementById('scanVideo');
const canvas = document.getElementById('scanCanvas');
const ctx = canvas.getContext('2d', { willReadFrequently: true });

async function startScanner() {
  const statusEl = document.getElementById('scanStatus');
  document.getElementById('resultCard').style.display = 'none';
  statusEl.textContent = '';

  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    statusEl.textContent = 'Camera access isn\'t supported on this browser. Use the manual code entry below.';
    return;
  }

  try {
    scanStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
  } catch (err) {
    statusEl.textContent = 'Couldn\'t access the camera. Check your browser permissions, or use the manual code entry below.';
    return;
  }

  video.srcObject = scanStream;
  video.style.display = 'block';
  document.getElementById('scanFrame').style.display = 'block';
  document.getElementById('scanPlaceholder').style.display = 'none';
  document.getElementById('startBtn').style.display = 'none';
  document.getElementById('stopBtn').style.display = 'block';
  await video.play();
  scanLocked = false;
  requestAnimationFrame(scanLoop);
  statusEl.textContent = 'Point the camera at the QR code...';
}

function scanLoop() {
  if (!scanStream) return;

  if (video.readyState === video.HAVE_ENOUGH_DATA) {
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const code = jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: 'dontInvert' });

    if (code && code.data && !scanLocked) {
      scanLocked = true;
      handleScannedToken(code.data.trim());
      return; // stop the loop; resetScanner() or stopScanner() restarts it
    }
  }
  scanRAF = requestAnimationFrame(scanLoop);
}

function stopScanner() {
  if (scanRAF) cancelAnimationFrame(scanRAF);
  if (scanStream) {
    scanStream.getTracks().forEach(t => t.stop());
    scanStream = null;
  }
  video.style.display = 'none';
  document.getElementById('scanFrame').style.display = 'none';
  document.getElementById('scanPlaceholder').style.display = 'flex';
  document.getElementById('startBtn').style.display = 'block';
  document.getElementById('stopBtn').style.display = 'none';
  document.getElementById('scanStatus').textContent = '';
}

async function handleScannedToken(token) {
  document.getElementById('scanStatus').textContent = 'Verifying...';
  const res = await apiRequest(BASE_URL + '/volunteer/actions/event_checkin.php', { method: 'POST', body: { token } });
  stopScanner();
  showResult(res);
}

async function submitManualCode(e) {
  e.preventDefault();
  const token = document.getElementById('manualCode').value.trim();
  if (!token) return false;
  document.getElementById('scanStatus').textContent = 'Verifying...';
  const res = await apiRequest(BASE_URL + '/volunteer/actions/event_checkin.php', { method: 'POST', body: { token } });
  showResult(res);
  document.getElementById('manualCode').value = '';
  return false;
}

function showResult(res) {
  const iconEl = document.getElementById('resultIcon');
  const titleEl = document.getElementById('resultTitle');
  const msgEl = document.getElementById('resultMessage');

  if (res.success) {
    iconEl.style.background = 'rgba(16, 185, 129, 0.1)';
    iconEl.style.color = 'var(--color-success)';
    iconEl.innerHTML = '<i class="fa-solid fa-circle-check"></i>';
    titleEl.textContent = res.already ? 'Already Checked In' : 'Checked In!';
    msgEl.textContent = res.message + (res.event_title ? ` — ${res.event_title}` : '');
  } else {
    iconEl.style.background = 'rgba(239, 68, 68, 0.1)';
    iconEl.style.color = 'var(--color-danger)';
    iconEl.innerHTML = '<i class="fa-solid fa-circle-xmark"></i>';
    titleEl.textContent = 'Check-In Failed';
    msgEl.textContent = res.message;
  }
  document.getElementById('resultCard').style.display = 'block';
  document.getElementById('scanStatus').textContent = '';
}

function resetScanner() {
  document.getElementById('resultCard').style.display = 'none';
  startScanner();
}
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
