<?php
require_once __DIR__ . '/includes/bootstrap.php';

// If already logged in, send straight to their dashboard
if (is_logged_in()) {
    redirect(str_replace(BASE_URL, '', dashboard_url_for_role($_SESSION['user_role'])));
}

$page_title = 'Home';
$extra_css = ['landing.css'];

// Live stats for the counters
$stats = ['trees' => 0, 'volunteers' => 0, 'sites' => 0, 'survival' => 0];
try {
    $stats['trees'] = (int) $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM planting_records WHERE status='verified'")->fetchColumn();
    $stats['volunteers'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='volunteer' AND status='active'")->fetchColumn();
    $stats['sites'] = (int) $pdo->query("SELECT COUNT(*) FROM planting_sites WHERE status='active'")->fetchColumn();
    $avg = $pdo->query("SELECT AVG(survival_rate) FROM survival_monitoring")->fetchColumn();
    $stats['survival'] = $avg ? round($avg) : 0;
} catch (Exception $e) { /* fall back to zeros if DB not yet seeded */ }

include __DIR__ . '/includes/partials/head.php';
?>

<!-- ============ NAVBAR ============ -->
<nav class="navbar">
  <div class="nav-brand"><i class="fa-solid fa-seedling"></i> <?= APP_SHORT_NAME ?></div>
  <ul class="nav-links">
    <li><a href="#about">About</a></li>
    <li><a href="#features">Features</a></li>
    <li><a href="#stats">Impact</a></li>
    <li><a href="#gallery">Gallery</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>
  <div class="nav-actions">
    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline btn-sm hide-mobile">Login</a>
    <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Register</a>
    <i class="fa-solid fa-bars hamburger"></i>
  </div>
</nav>

<!-- ============ HERO ============ -->
<section class="hero" id="home">
  <div class="hero-grid">
    <div class="fade-in-up">
      <div class="hero-badge"><i class="fa-solid fa-leaf"></i> Coastal & Forest Conservation Initiative</div>
      <h1 class="hero-title">Mangrove and Tree<br>Planting <span>Monitoring System</span></h1>
      <p class="hero-subtitle">A unified digital platform for tracking mangrove and tree planting efforts, empowering volunteers, citizens, and local government to protect our coastlines and forests for future generations.</p>
      <div class="hero-actions">
        <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary">Login <i class="fa-solid fa-arrow-right"></i></a>
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-outline">Register Now</a>
      </div>
      <div class="hero-trust">
        <div><strong><?= number_format($stats['trees']) ?>+</strong><span>Trees Planted</span></div>
        <div><strong><?= number_format($stats['volunteers']) ?>+</strong><span>Volunteers</span></div>
        <div><strong><?= number_format($stats['sites']) ?>+</strong><span>Planting Sites</span></div>
      </div>
    </div>
    <div class="hero-illustration">
      <svg viewBox="0 0 500 420" xmlns="http://www.w3.org/2000/svg">
        <ellipse cx="250" cy="390" rx="220" ry="20" fill="#4c9a2a" opacity="0.12"/>
        <path d="M0 340 Q 60 300 130 335 T 260 330 T 400 340 T 500 320 V420 H0 Z" fill="#143d22" opacity="0.25"/>
        <path d="M0 360 Q 70 330 150 355 T 300 350 T 500 355 V420 H0 Z" fill="#143d22" opacity="0.4"/>
        <g transform="translate(90,150)">
          <path d="M40 220 C 20 180 10 140 40 90 C 55 120 60 150 55 190 Z" fill="#1e5631"/>
          <path d="M40 220 C 60 180 70 140 40 90 C 25 120 20 150 25 190 Z" fill="#4c9a2a"/>
          <path d="M40 220 L40 90" stroke="#143d22" stroke-width="4"/>
          <path d="M40 130 C 10 110 -10 120 -20 140 C 0 150 20 145 40 130 Z" fill="#a4de02"/>
          <path d="M40 110 C 70 90 90 100 100 120 C 80 130 60 125 40 110 Z" fill="#65a30d"/>
        </g>
        <g transform="translate(210,120)">
          <path d="M50 260 C 25 210 15 160 50 100 C 68 140 74 180 66 230 Z" fill="#1e5631"/>
          <path d="M50 260 C 75 210 85 160 50 100 C 32 140 26 180 34 230 Z" fill="#4c9a2a"/>
          <path d="M50 260 L50 100" stroke="#143d22" stroke-width="5"/>
          <path d="M50 150 C 10 125 -20 135 -35 160 C -5 175 25 168 50 150 Z" fill="#a4de02"/>
          <path d="M50 130 C 90 105 120 115 135 140 C 105 155 75 148 50 130 Z" fill="#65a30d"/>
          <path d="M50 180 C 15 160 -15 168 -28 190 C 0 202 25 196 50 180 Z" fill="#65a30d"/>
        </g>
        <g transform="translate(340,160)">
          <path d="M35 200 C 15 165 8 130 35 85 C 48 115 52 145 46 175 Z" fill="#1e5631"/>
          <path d="M35 200 C 55 165 62 130 35 85 C 22 115 18 145 24 175 Z" fill="#4c9a2a"/>
          <path d="M35 200 L35 85" stroke="#143d22" stroke-width="4"/>
          <path d="M35 120 C 5 100 -15 108 -25 128 C -3 138 18 132 35 120 Z" fill="#a4de02"/>
        </g>
        <circle cx="420" cy="70" r="34" fill="#f5a524" opacity="0.85"/>
        <g fill="#143d22" opacity="0.5">
          <ellipse cx="120" cy="365" rx="14" ry="6"/>
          <ellipse cx="380" cy="370" rx="16" ry="7"/>
        </g>
      </svg>
    </div>
  </div>
</section>

<!-- ============ ABOUT ============ -->
<section id="about">
  <div class="about-grid">
    <div class="reveal">
      <span class="section-tag">About the System</span>
      <h2 class="section-title">Restoring Our Coastlines, One Tree at a Time</h2>
      <p class="text-muted" style="line-height:1.8;font-size:1.05rem;">The Mangrove and Tree Planting Monitoring System was built to help local government units, volunteer organizations, and citizens work together in restoring mangrove ecosystems and forest cover. It replaces scattered paper records with a transparent, GPS-verified, real-time digital record of every seedling planted and its survival over time.</p>
      <div class="about-points">
        <div class="about-point"><i class="fa-solid fa-circle-check"></i> <div>Transparent, GPS-verified planting records accessible to the public</div></div>
        <div class="about-point"><i class="fa-solid fa-circle-check"></i> <div>Encourages citizen participation in environmental protection</div></div>
        <div class="about-point"><i class="fa-solid fa-circle-check"></i> <div>Data-driven survival monitoring to improve rehabilitation strategy</div></div>
      </div>
    </div>
    <div class="reveal">
      <img src="https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?auto=format&fit=crop&w=900&q=80" style="border-radius:var(--radius-xl);box-shadow:var(--shadow-lg);" alt="Mangrove forest">
    </div>
  </div>
</section>

<!-- ============ FEATURES ============ -->
<section id="features" style="background:var(--bg-surface-hover);">
  <span class="section-tag">What We Offer</span>
  <h2 class="section-title">Everything You Need in One Platform</h2>
  <p class="section-subtitle">From field data collection to executive reporting, the system supports the full lifecycle of a planting program.</p>
  <div class="features-grid stagger">
    <div class="card feature-card"><div class="feature-icon"><i class="fa-solid fa-seedling"></i></div><h3>Planting Monitoring</h3><p>Record every planting activity with species, quantity, date, and site details in real time.</p></div>
    <div class="card feature-card"><div class="feature-icon"><i class="fa-solid fa-map-location-dot"></i></div><h3>GPS Mapping</h3><p>Every site and planting record is pinned on an interactive map with live coordinates.</p></div>
    <div class="card feature-card"><div class="feature-icon"><i class="fa-solid fa-chart-line"></i></div><h3>Survival Rate Analytics</h3><p>Track healthy, dead, and missing trees to compute accurate survival percentages.</p></div>
    <div class="card feature-card"><div class="feature-icon"><i class="fa-solid fa-people-group"></i></div><h3>Volunteer Management</h3><p>Organize planting events, manage attendance, and issue digital certificates.</p></div>
    <div class="card feature-card"><div class="feature-icon"><i class="fa-solid fa-file-lines"></i></div><h3>Reports</h3><p>Generate daily, weekly, monthly and yearly reports exportable to PDF and Excel.</p></div>
    <div class="card feature-card"><div class="feature-icon"><i class="fa-solid fa-triangle-exclamation"></i></div><h3>Illegal Cutting Reports</h3><p>Citizens can report and upload evidence of illegal tree cutting directly to authorities.</p></div>
  </div>
</section>

<!-- ============ STATISTICS ============ -->
<section id="stats">
  <div class="stats-section reveal">
    <div class="stats-grid">
      <div class="stat-item"><div class="stat-number" data-count="<?= $stats['trees'] ?>">0</div><div class="stat-label">Trees Planted</div></div>
      <div class="stat-item"><div class="stat-number" data-count="<?= $stats['volunteers'] ?>">0</div><div class="stat-label">Active Volunteers</div></div>
      <div class="stat-item"><div class="stat-number" data-count="<?= $stats['sites'] ?>">0</div><div class="stat-label">Planting Sites</div></div>
      <div class="stat-item"><div class="stat-number" data-count="<?= $stats['survival'] ?>">0</div><div class="stat-label">Survival Rate (%)</div></div>
    </div>
  </div>
</section>

<!-- ============ GALLERY ============ -->
<section id="gallery">
  <span class="section-tag">Gallery</span>
  <h2 class="section-title">Moments From the Field</h2>
  <p class="section-subtitle">A glimpse into the planting activities carried out by our volunteers and partner communities.</p>
  <div class="gallery-slider reveal">
    <div class="gallery-track">
      <div class="gallery-slide"><img src="https://images.unsplash.com/photo-1518495973542-4542c06a5843?auto=format&fit=crop&w=1200&q=80" alt="Planting"><div class="gallery-caption"><h3>Community Mangrove Planting</h3><p>Volunteers planting seedlings along the coastline.</p></div></div>
      <div class="gallery-slide"><img src="https://images.unsplash.com/photo-1466692476868-aef1dfb1e735?auto=format&fit=crop&w=1200&q=80" alt="Forest"><div class="gallery-caption"><h3>Upland Reforestation</h3><p>Restoring forest cover in upland barangays.</p></div></div>
      <div class="gallery-slide"><img src="https://images.unsplash.com/photo-1476231682828-37e571bc172f?auto=format&fit=crop&w=1200&q=80" alt="Volunteers"><div class="gallery-caption"><h3>Volunteer Training Day</h3><p>Orientation before every planting event.</p></div></div>
    </div>
    <div class="gallery-nav prev"><i class="fa-solid fa-chevron-left"></i></div>
    <div class="gallery-nav next"><i class="fa-solid fa-chevron-right"></i></div>
  </div>
  <div class="gallery-dots"></div>
</section>

<!-- ============ CONTACT ============ -->
<section id="contact">
  <span class="section-tag">Get In Touch</span>
  <h2 class="section-title">Contact the Program Office</h2>
  <div class="contact-grid">
    <div class="reveal">
      <div class="contact-info-item"><i class="fa-solid fa-location-dot"></i><div><strong>Office Address</strong><p class="text-muted">City Environment & Natural Resources Office, Sample Municipality</p></div></div>
      <div class="contact-info-item"><i class="fa-solid fa-phone"></i><div><strong>Phone</strong><p class="text-muted">(02) 8123-4567</p></div></div>
      <div class="contact-info-item"><i class="fa-solid fa-envelope"></i><div><strong>Email</strong><p class="text-muted">info@mangrove.gov.ph</p></div></div>
    </div>
    <div class="card reveal">
      <form id="contactForm">
        <div class="form-group"><label class="form-label">Full Name</label><input type="text" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email Address</label><input type="email" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Message</label><textarea class="form-control" rows="4" required></textarea></div>
        <button type="submit" class="btn btn-primary btn-block">Send Message <i class="fa-solid fa-paper-plane"></i></button>
      </form>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <div class="footer-brand"><i class="fa-solid fa-seedling"></i> <?= APP_SHORT_NAME ?></div>
      <p style="color:var(--text-muted);font-size:0.95rem;line-height:1.7;max-width:320px;">A digital platform dedicated to monitoring and expanding mangrove and tree cover for a more resilient environment.</p>
      <div class="social-icons">
        <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
        <a href="#"><i class="fa-brands fa-twitter"></i></a>
        <a href="#"><i class="fa-brands fa-instagram"></i></a>
        <a href="#"><i class="fa-brands fa-youtube"></i></a>
      </div>
    </div>
    <div class="footer-col"><h4>Explore</h4><ul><li><a href="#about">About</a></li><li><a href="#features">Features</a></li><li><a href="#gallery">Gallery</a></li></ul></div>
    <div class="footer-col"><h4>Account</h4><ul><li><a href="<?= BASE_URL ?>/auth/login.php">Login</a></li><li><a href="<?= BASE_URL ?>/auth/register.php">Register</a></li></ul></div>
    <div class="footer-col"><h4>Contact</h4><ul><li>info@mangrove.gov.ph</li><li>(02) 8123-4567</li><li>Sample Municipality, PH</li></ul></div>
  </div>
  <div class="footer-bottom">&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</div>
</footer>

<?php $extra_js = ['landing.js']; include __DIR__ . '/includes/partials/scripts.php'; ?>
<script>
document.getElementById('contactForm')?.addEventListener('submit', function(e){
  e.preventDefault();
  showToast('Thank you! Your message has been received.', 'success');
  this.reset();
});
</script>
