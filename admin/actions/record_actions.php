<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$record_id = (int) ($input['record_id'] ?? 0);
$action    = $input['action'] ?? '';

if (!$record_id || !in_array($action, ['verify','reject'], true)) {
    json_response(false, 'Invalid request.');
}

$stmt = $pdo->prepare("SELECT * FROM planting_records WHERE record_id = ?");
$stmt->execute([$record_id]);
$record = $stmt->fetch();
if (!$record) json_response(false, 'Record not found.');
// Records are reviewed once. Re-deciding a record after the fact would silently
// change totals/survival statistics that may already have been reported.
if ($record['status'] !== 'pending') {
    json_response(false, 'This record has already been ' . $record['status'] . '.');
}

$new_status = $action === 'verify' ? 'verified' : 'rejected';
$upd = $pdo->prepare("UPDATE planting_records SET status = ? WHERE record_id = ? AND status = 'pending'");
$upd->execute([$new_status, $record_id]);
if ($upd->rowCount() === 0) json_response(false, 'This record was already reviewed by someone else.');

push_notification(
    $pdo, $record['volunteer_id'],
    'Planting Record ' . ucfirst($new_status),
    "Your planting record submitted for " . date('M j, Y', strtotime($record['planting_date'])) . " has been $new_status.",
    $new_status === 'verified' ? 'success' : 'warning'
);

log_activity($pdo, $_SESSION['user_id'], 'record_' . $action, "Record #$record_id marked $new_status");
json_response(true, "Record $new_status successfully.");
