<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Map';
$current_page = 'map';
$breadcrumb = 'Admin / Map';
$extra_css = ['dashboard.css'];

$sites = $pdo->query("
  SELECT ps.site_id, ps.site_name, ps.latitude, ps.longitude, ps.barangay, ps.municipality, ps.site_type,
         COALESCE(SUM(pr.quantity),0) tree_count,
         COALESCE(AVG(sm.survival_rate), -1) avg_survival
  FROM planting_sites ps
  LEFT JOIN planting_records pr ON pr.site_id = ps.site_id AND pr.status='verified'
  LEFT JOIN survival_monitoring sm ON sm.record_id = pr.record_id
  WHERE ps.status = 'active'
  GROUP BY ps.site_id
")->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <h3 class="mb-16">Planting Sites Map</h3>
        <div id="sitesMap" class="map-container"></div>
        <div class="map-legend">
          <div class="map-legend-item"><span class="map-legend-dot" style="background:#22c55e;"></span> Healthy (70%+ survival)</div>
          <div class="map-legend-item"><span class="map-legend-dot" style="background:#f59e0b;"></span> Moderate (40–69%)</div>
          <div class="map-legend-item"><span class="map-legend-dot" style="background:#ef4444;"></span> Poor (below 40%)</div>
          <div class="map-legend-item"><span class="map-legend-dot" style="background:#94a3b8;"></span> No data yet</div>
        </div>
      </div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
const sites = <?= json_encode($sites) ?>;
const map = L.map('sitesMap').setView([14.5995, 120.9842], 11);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);

function colorFor(rate) {
  if (rate < 0) return '#94a3b8';
  if (rate >= 70) return '#22c55e';
  if (rate >= 40) return '#f59e0b';
  return '#ef4444';
}

const bounds = [];
sites.forEach(s => {
  const lat = parseFloat(s.latitude), lng = parseFloat(s.longitude);
  const color = colorFor(parseFloat(s.avg_survival));
  const marker = L.circleMarker([lat, lng], { radius: 12, fillColor: color, color: '#fff', weight: 2, fillOpacity: 0.9 }).addTo(map);
  marker.bindPopup(`
    <strong>${s.site_name}</strong><br>
    ${s.barangay}, ${s.municipality}<br>
    Type: ${s.site_type}<br>
    Trees planted: ${Number(s.tree_count).toLocaleString()}<br>
    Survival rate: ${s.avg_survival >= 0 ? parseFloat(s.avg_survival).toFixed(1) + '%' : 'No data yet'}
  `);
  bounds.push([lat, lng]);
});
if (bounds.length) map.fitBounds(bounds, { padding: [40, 40] });
</script>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
