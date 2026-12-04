<?php
/**
 * Shared "Planting Sites Map" page body used by the admin, volunteer and
 * citizen Map pages. Expects $pdo. Site totals/survival come from
 * site_map_data() so every role sees the same, correctly-aggregated numbers.
 */
$sites = site_map_data($pdo);
?>
<div class="card">
  <div class="toolbar">
    <h3>Planting Sites Map</h3>
    <span class="text-muted" style="font-size:0.85rem;"><?= count($sites) ?> active site<?= count($sites) === 1 ? '' : 's' ?></span>
  </div>
  <?php if (empty($sites)): ?>
    <div class="empty-state"><i class="fa-solid fa-map-location-dot"></i><h4>No active planting sites yet</h4></div>
  <?php else: ?>
    <div id="sitesMap" class="map-container" role="region" aria-label="Map of planting sites"></div>
    <div class="map-legend">
      <div class="map-legend-item"><span class="map-legend-dot" style="background:#22c55e;"></span> Healthy (70%+ survival)</div>
      <div class="map-legend-item"><span class="map-legend-dot" style="background:#f59e0b;"></span> Moderate (40–69%)</div>
      <div class="map-legend-item"><span class="map-legend-dot" style="background:#ef4444;"></span> Poor (below 40%)</div>
      <div class="map-legend-item"><span class="map-legend-dot" style="background:#94a3b8;"></span> Not yet monitored</div>
    </div>
    <p class="text-muted mt-8" style="font-size:0.78rem;">Tree counts include verified planting records only. Survival uses each record's most recent monitoring visit.</p>
  <?php endif; ?>
</div>

<?php if (!empty($sites)): ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function () {
  const sites = <?= json_script($sites) ?>;
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const colorFor = (rate) => rate < 0 ? '#94a3b8' : rate >= 70 ? '#22c55e' : rate >= 40 ? '#f59e0b' : '#ef4444';

  const map = L.map('sitesMap', { scrollWheelZoom: false }).setView([14.5995, 120.9842], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 19 }).addTo(map);
  map.on('focus', () => map.scrollWheelZoom.enable());

  const bounds = [];
  sites.forEach(s => {
    const lat = parseFloat(s.latitude), lng = parseFloat(s.longitude);
    if (!isFinite(lat) || !isFinite(lng)) return;
    const rate = parseFloat(s.avg_survival);
    L.circleMarker([lat, lng], { radius: 12, fillColor: colorFor(rate), color: '#fff', weight: 2, fillOpacity: 0.9 })
      .addTo(map)
      .bindPopup(
        `<strong>${esc(s.site_name)}</strong><br>` +
        `${esc(s.barangay)}, ${esc(s.municipality)}<br>` +
        `Type: ${esc(s.site_type)}<br>` +
        `Trees planted: ${Number(s.tree_count).toLocaleString()}<br>` +
        `Survival rate: ${rate >= 0 ? rate.toFixed(1) + '%' : 'Not yet monitored'}`
      );
    bounds.push([lat, lng]);
  });
  if (bounds.length) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
  // Re-measure when the layout changes (sidebar collapse, phone rotation).
  window.addEventListener('resize', () => map.invalidateSize());
  document.addEventListener('sidebar:toggled', () => setTimeout(() => map.invalidateSize(), 320));
})();
</script>
<?php endif; ?>
