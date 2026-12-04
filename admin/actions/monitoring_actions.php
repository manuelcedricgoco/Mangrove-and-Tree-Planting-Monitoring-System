<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);

$record_id       = (int) ($input['record_id'] ?? 0);
$monitoring_date = trim($input['monitoring_date'] ?? '');
$growth_stage    = $input['growth_stage'] ?? 'Seedling';
$notes           = trim($input['notes'] ?? '');

// Counts must be whole, non-negative numbers. (Casting first, as before,
// silently turned "abc" or "-" into 0.)
$counts = [];
foreach (['healthy_count' => 'Healthy', 'dead_count' => 'Dead', 'missing_count' => 'Missing'] as $field => $label) {
    $raw = $input[$field] ?? '';
    if ($raw === '' || $raw === null || filter_var($raw, FILTER_VALIDATE_INT) === false) {
        json_response(false, "$label count must be a whole number.");
    }
    $counts[$field] = (int) $raw;
}
['healthy_count' => $healthy, 'dead_count' => $dead, 'missing_count' => $missing] = $counts;

if (!$record_id || $monitoring_date === '') json_response(false, 'Please complete all required fields.');
if (!in_array($growth_stage, ['Seedling','Sapling','Juvenile','Mature'], true)) $growth_stage = 'Seedling';
if (!is_valid_date($monitoring_date)) json_response(false, 'Please provide a valid monitoring date.');

// VALIDATION: prevent impossible monitoring values (negative counts, or a
// total that exceeds what was actually planted — which would imply a
// survival rate over 100%, which is meaningless).
if ($healthy < 0 || $dead < 0 || $missing < 0) {
    json_response(false, 'Counts cannot be negative.');
}
if ($monitoring_date > date('Y-m-d')) {
    json_response(false, 'Monitoring date cannot be in the future.');
}

$rec_stmt = $pdo->prepare("SELECT quantity, planting_date, status FROM planting_records WHERE record_id = ?");
$rec_stmt->execute([$record_id]);
$rec = $rec_stmt->fetch();
if (!$rec) json_response(false, 'Planting record not found.');
if ($rec['status'] !== 'verified') {
    json_response(false, 'Only verified planting records can be monitored.');
}
if ($monitoring_date < $rec['planting_date']) {
    json_response(false, 'Monitoring date cannot be earlier than the planting date (' . date('M j, Y', strtotime($rec['planting_date'])) . ').');
}

$total = (int) $rec['quantity'];
if (($healthy + $dead + $missing) > $total) {
    json_response(false, "Healthy + dead + missing ({$healthy} + {$dead} + {$missing} = " . ($healthy + $dead + $missing) . ") cannot exceed the original planted quantity ($total).");
}

$survival_rate = survival_percent($healthy, $total);

$stmt = $pdo->prepare("INSERT INTO survival_monitoring (record_id, monitoring_date, healthy_count, dead_count, missing_count, growth_stage, survival_rate, notes, recorded_by) VALUES (?,?,?,?,?,?,?,?,?)");
$stmt->execute([$record_id, $monitoring_date, $healthy, $dead, $missing, $growth_stage, $survival_rate, $notes ?: null, $_SESSION['user_id']]);

log_activity($pdo, $_SESSION['user_id'], 'monitoring_create', "Added survival monitoring for record #$record_id ($survival_rate% survival)");
json_response(true, "Monitoring record saved. Survival rate: {$survival_rate}%.");
