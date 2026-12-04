<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Reports';
$current_page = 'reports';
$breadcrumb = 'Admin / Reports';
$extra_css = ['dashboard.css'];

$report_type = $_GET['type'] ?? 'planting';
$date_from   = $_GET['date_from'] ?? date('Y-m-01');
$date_to     = $_GET['date_to'] ?? date('Y-m-d');

// Never echo or query with unvalidated input.
$report_types = ['planting' => 'Planting', 'volunteer' => 'Volunteer', 'species' => 'Tree Species', 'barangay' => 'Barangay', 'survival' => 'Survival Monitoring'];
if (!isset($report_types[$report_type])) $report_type = 'planting';
$range_error = '';
if (!is_valid_date($date_from)) { $date_from = date('Y-m-01'); $range_error = 'Invalid start date — using the start of this month.'; }
if (!is_valid_date($date_to))   { $date_to = date('Y-m-d');     $range_error = 'Invalid end date — using today.'; }
if ($date_from > $date_to) { [$date_from, $date_to] = [$date_to, $date_from]; $range_error = 'The start date was after the end date, so they were swapped.'; }

$rows = [];
$columns = [];

if ($report_type === 'planting') {
    $columns = ['Date', 'Volunteer', 'Site', 'Barangay', 'Species', 'Quantity', 'Status'];
    $stmt = $pdo->prepare("
      SELECT pr.planting_date, CONCAT(u.first_name,' ',u.last_name) volunteer, ps.site_name, pr.barangay, ts.common_name, pr.quantity, pr.status
      FROM planting_records pr JOIN users u ON u.user_id=pr.volunteer_id
      JOIN planting_sites ps ON ps.site_id=pr.site_id JOIN tree_species ts ON ts.species_id=pr.species_id
      WHERE pr.planting_date BETWEEN ? AND ? ORDER BY pr.planting_date DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $rows = $stmt->fetchAll();
} elseif ($report_type === 'volunteer') {
    // Each total is computed in its own subquery. Joining participants and
    // planting records in one GROUP BY multiplied every volunteer's trees by
    // the number of events they joined.
    $columns = ['Volunteer', 'Email', 'Barangay', 'Events Joined', 'Events Attended', 'Trees Planted (verified)'];
    $stmt = $pdo->prepare("
      SELECT CONCAT(u.first_name,' ',u.last_name) volunteer, u.email, u.barangay,
             (SELECT COUNT(*) FROM event_participants ep JOIN volunteer_events ve ON ve.event_id = ep.event_id
               WHERE ep.user_id = u.user_id AND ve.event_date BETWEEN ? AND ?) events,
             (SELECT COUNT(*) FROM event_participants ep JOIN volunteer_events ve ON ve.event_id = ep.event_id
               WHERE ep.user_id = u.user_id AND ep.attendance_status = 'attended' AND ve.event_date BETWEEN ? AND ?) attended,
             (SELECT COALESCE(SUM(pr.quantity),0) FROM planting_records pr
               WHERE pr.volunteer_id = u.user_id AND pr.status = 'verified' AND pr.planting_date BETWEEN ? AND ?) trees
      FROM users u
      WHERE u.role = 'volunteer'
      ORDER BY trees DESC, volunteer ASC
    ");
    $stmt->execute([$date_from, $date_to, $date_from, $date_to, $date_from, $date_to]);
    $rows = $stmt->fetchAll();
} elseif ($report_type === 'species') {
    $columns = ['Species', 'Category', 'Trees Planted (verified)', 'Sites Used'];
    $stmt = $pdo->prepare("
      SELECT ts.common_name, ts.category, COALESCE(SUM(pr.quantity),0) total, COUNT(DISTINCT pr.site_id) sites
      FROM tree_species ts
      LEFT JOIN planting_records pr ON pr.species_id = ts.species_id AND pr.status = 'verified' AND pr.planting_date BETWEEN ? AND ?
      GROUP BY ts.species_id, ts.common_name, ts.category ORDER BY total DESC, ts.common_name ASC
    ");
    $stmt->execute([$date_from, $date_to]);
    $rows = $stmt->fetchAll();
} elseif ($report_type === 'barangay') {
    $columns = ['Barangay', 'Municipality', 'Trees Planted (verified)', 'Planting Sites'];
    $stmt = $pdo->prepare("
      SELECT pr.barangay, pr.municipality, SUM(pr.quantity) total, COUNT(DISTINCT pr.site_id) sites
      FROM planting_records pr WHERE pr.planting_date BETWEEN ? AND ? AND pr.status='verified'
      GROUP BY pr.barangay, pr.municipality ORDER BY total DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $rows = $stmt->fetchAll();
} elseif ($report_type === 'survival') {
    // Latest monitoring visit of each verified record planted in the range.
    $columns = ['Site', 'Species', 'Planting Date', 'Planted', 'Last Monitored', 'Healthy', 'Dead', 'Missing', 'Growth Stage', 'Survival %'];
    $stmt = $pdo->prepare("
      SELECT ps.site_name, ts.common_name, pr.planting_date, pr.quantity,
             lm.monitoring_date, lm.healthy_count, lm.dead_count, lm.missing_count, lm.growth_stage, lm.survival_rate
      FROM planting_records pr
      JOIN planting_sites ps ON ps.site_id = pr.site_id
      JOIN tree_species ts ON ts.species_id = pr.species_id
      JOIN (" . latest_monitoring_sql() . ") lm ON lm.record_id = pr.record_id
      WHERE pr.status = 'verified' AND pr.planting_date BETWEEN ? AND ?
      ORDER BY ps.site_name, pr.planting_date
    ");
    $stmt->execute([$date_from, $date_to]);
    $rows = $stmt->fetchAll();
}

// Excel export (styled HTML table served as .xls — Excel opens it with formatting intact,
// no external library like PhpSpreadsheet needed)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $report_label = $report_types[$report_type] . ' Report';
    $range_label  = date('M j, Y', strtotime($date_from)) . ' - ' . date('M j, Y', strtotime($date_to));

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $report_type . '_report_' . date('Ymd') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF"; // UTF-8 BOM so special characters (e.g. ñ) render correctly in Excel
    ?>
<html>
<head>
<meta charset="UTF-8">
<style>
    table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; }
    caption { text-align: left; font-size: 14pt; font-weight: bold; color: #1b5e20; padding-bottom: 4px; }
    .subtitle { font-size: 9pt; color: #666666; font-weight: normal; }
    th {
        background-color: #2e7d32;
        color: #ffffff;
        font-weight: bold;
        padding: 6px 10px;
        border: 1px solid #1b5e20;
        text-align: left;
        white-space: nowrap;
    }
    td {
        padding: 5px 10px;
        border: 1px solid #d0d7d4;
        mso-number-format: "\@"; /* keep values like dates/codes from auto-reformatting */
    }
    tr.row-even td { background-color: #f1f8f2; }
    tr.row-odd td { background-color: #ffffff; }
    td.status-verified { color: #1b5e20; font-weight: bold; }
    td.status-pending { color: #e65100; font-weight: bold; }
    td.status-rejected, td.status-absent { color: #b71c1c; font-weight: bold; }
</style>
</head>
<body>
<table>
    <caption><?= clean($report_label) ?><br><span class="subtitle"><?= clean($range_label) ?> &middot; Generated <?= date('M j, Y g:i A') ?></span></caption>
    <thead>
        <tr>
            <?php foreach ($columns as $c): ?>
                <th><?= clean($c) ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="<?= count($columns) ?>">No data for the selected range</td></tr>
        <?php else: $i = 0; foreach ($rows as $r): $i++; ?>
            <tr class="<?= $i % 2 === 0 ? 'row-even' : 'row-odd' ?>">
                <?php foreach ($r as $val):
                    $statusClass = '';
                    if (is_string($val) && in_array(strtolower($val), ['verified', 'pending', 'rejected', 'absent'], true)) {
                        $statusClass = ' status-' . strtolower($val);
                    }
                ?>
                    <td class="<?= $statusClass ?>"><?= is_string($val) ? clean($val) : $val ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
</body>
</html>
    <?php
    exit;
}

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card mb-24" id="reportFilters">
        <form method="GET" class="d-flex gap-16" style="flex-wrap:wrap;align-items:flex-end;">
          <div class="form-group" style="margin:0;">
            <label class="form-label">Report Type</label>
            <select name="type" class="form-control">
              <?php foreach ($report_types as $key => $label): ?>
                <option value="<?= $key ?>" <?= $report_type === $key ? 'selected' : '' ?>><?= $label ?> Report</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="margin:0;"><label class="form-label">From</label><input type="date" name="date_from" class="form-control" value="<?= clean($date_from) ?>" max="<?= date('Y-m-d') ?>"></div>
          <div class="form-group" style="margin:0;"><label class="form-label">To</label><input type="date" name="date_to" class="form-control" value="<?= clean($date_to) ?>"></div>
          <button type="submit" class="btn btn-primary">Generate <i class="fa-solid fa-filter"></i></button>
          <a href="?<?= clean(http_build_query(['type' => $report_type, 'date_from' => $date_from, 'date_to' => $date_to, 'export' => 'csv'])) ?>" class="btn btn-secondary"><i class="fa-solid fa-file-excel"></i> Export to Excel</a>
          <button type="button" class="btn btn-outline" onclick="window.print()"><i class="fa-solid fa-print"></i> Print / Export PDF</button>
        </form>
      </div>

      <?php if ($range_error): ?><div class="alert alert-warning mb-16"><i class="fa-solid fa-triangle-exclamation"></i> <?= clean($range_error) ?></div><?php endif; ?>
      <div class="card" id="printArea">
        <div class="d-flex justify-between align-center mb-16">
          <div>
            <h3><?= clean($report_types[$report_type]) ?> Report</h3>
            <p class="text-muted" style="font-size:0.85rem;"><?= date('M j, Y', strtotime($date_from)) ?> – <?= date('M j, Y', strtotime($date_to)) ?> · Generated <?= date('M j, Y g:i A') ?></p>
          </div>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><?php foreach ($columns as $c): ?><th><?= clean($c) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="<?= count($columns) ?>"><div class="empty-state"><i class="fa-solid fa-file-lines"></i><h4>No data for the selected range</h4></div></td></tr>
            <?php else: foreach ($rows as $r): ?>
              <tr><?php $ci = 0; foreach ($r as $val): ?><td data-label="<?= clean($columns[$ci] ?? '') ?>"><?= is_string($val) ? clean($val) : $val ?></td><?php $ci++; endforeach; ?></tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<style>@media print { .sidebar, .topbar, #reportFilters, .icon-btn { display:none !important; } .main-content, .content-area { padding:0 !important; margin:0 !important; } }</style>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>