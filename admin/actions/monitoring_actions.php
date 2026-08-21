<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);

$record_id       = (int) ($input['record_id'] ?? 0);
$monitoring_date = $input['monitoring_date'] ?? '';
$healthy         = (int) ($input['healthy_count'] ?? 0);
$dead            = (int) ($input['dead_count'] ?? 0);
$missing         = (int) ($input['missing_count'] ?? 0);
$growth_stage    = $input['growth_stage'] ?? 'Seedling';
$notes           = trim($input['notes'] ?? '');

if (!$record_id || !$monitoring_date) json_response(false, 'Please complete all required fields.');
if (!in_array($growth_stage, ['Seedling','Sapling','Juvenile','Mature'], true)) $growth_stage = 'Seedling';

// VALIDATION: prevent impossible monitoring values (negative counts, or a
// total that exceeds what was actually planted — which would imply a
// survival rate over 100%, which is meaningless).
if ($healthy < 0 || $dead < 0 || $missing < 0) {
    json_response(false, 'Counts cannot be negative.');
}
if (strtotime($monitoring_date) > time()) {
    json_response(false, 'Monitoring date cannot be in the future.');
}

$rec_stmt = $pdo->prepare("SELECT quantity FROM planting_records WHERE record_id = ?");
$rec_stmt->execute([$record_id]);
$rec = $rec_stmt->fetch();
if (!$rec) json_response(false, 'Planting record not found.');

$total = (int) $rec['quantity'];
if (($healthy + $dead + $missing) > $total) {
    json_response(false, "Healthy + dead + missing ({$healthy} + {$dead} + {$missing} = " . ($healthy + $dead + $missing) . ") cannot exceed the original planted quantity ($total).");
}

$survival_rate = $total > 0 ? round(($healthy / $total) * 100, 2) : 0.00;
$survival_rate = min(100.00, max(0.00, $survival_rate)); // hard clamp, defense in depth

$stmt = $pdo->prepare("INSERT INTO survival_monitoring (record_id, monitoring_date, healthy_count, dead_count, missing_count, growth_stage, survival_rate, notes, recorded_by) VALUES (?,?,?,?,?,?,?,?,?)");
$stmt->execute([$record_id, $monitoring_date, $healthy, $dead, $missing, $growth_stage, $survival_rate, $notes ?: null, $_SESSION['user_id']]);

log_activity($pdo, $_SESSION['user_id'], 'monitoring_create', "Added survival monitoring for record #$record_id ($survival_rate% survival)");
json_response(true, "Monitoring record saved. Survival rate: {$survival_rate}%.");
