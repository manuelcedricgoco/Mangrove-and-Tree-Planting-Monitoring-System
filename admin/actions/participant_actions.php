<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$participant_id = (int) ($input['participant_id'] ?? 0);
$action = $input['action'] ?? '';

if (!$participant_id || !in_array($action, ['attend','certify'], true)) json_response(false, 'Invalid request.');

$stmt = $pdo->prepare("SELECT * FROM event_participants WHERE participant_id = ?");
$stmt->execute([$participant_id]);
$p = $stmt->fetch();
if (!$p) json_response(false, 'Participant not found.');

if ($action === 'attend') {
    $pdo->prepare("UPDATE event_participants SET attendance_status='attended', checked_in_at=NOW() WHERE participant_id=?")->execute([$participant_id]);
    push_notification($pdo, $p['user_id'], 'Attendance Confirmed', 'Your attendance has been recorded for the planting event.', 'success');
    json_response(true, 'Attendance marked.');
}

if ($action === 'certify') {
    $pdo->prepare("UPDATE event_participants SET certificate_issued=1 WHERE participant_id=?")->execute([$participant_id]);
    push_notification($pdo, $p['user_id'], 'Certificate Issued', 'Your participation certificate is now available for download.', 'success', '/volunteer/certificates.php');
    json_response(true, 'Certificate issued.');
}
