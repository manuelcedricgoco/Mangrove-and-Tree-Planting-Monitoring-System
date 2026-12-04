<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$participant_id = (int) ($input['participant_id'] ?? 0);
$action = $input['action'] ?? '';

if (!$participant_id || !in_array($action, ['attend','certify'], true)) json_response(false, 'Invalid request.');

$stmt = $pdo->prepare("SELECT ep.*, ve.status event_status, ve.title event_title
    FROM event_participants ep JOIN volunteer_events ve ON ve.event_id = ep.event_id
    WHERE ep.participant_id = ?");
$stmt->execute([$participant_id]);
$p = $stmt->fetch();
if (!$p) json_response(false, 'Participant not found.');

if ($action === 'attend') {
    if ($p['event_status'] === 'cancelled') json_response(false, 'Attendance cannot be recorded for a cancelled event.');
    if ($p['attendance_status'] === 'attended') json_response(false, 'Attendance is already recorded.');
    $pdo->prepare("UPDATE event_participants SET attendance_status='attended', checked_in_at=NOW() WHERE participant_id=?")->execute([$participant_id]);
    push_notification($pdo, $p['user_id'], 'Attendance Confirmed', "Your attendance has been recorded for \"{$p['event_title']}\".", 'success');
    log_activity($pdo, $_SESSION['user_id'], 'participant_attend', "Marked participant #$participant_id attended");
    json_response(true, 'Attendance marked.');
}

if ($action === 'certify') {
    // A participation certificate is only meaningful for someone who attended.
    if ($p['attendance_status'] !== 'attended') json_response(false, 'Certificates can only be issued to volunteers marked as attended.');
    if ((int) $p['certificate_issued'] === 1) json_response(false, 'Certificate already issued.');
    $pdo->prepare("UPDATE event_participants SET certificate_issued=1 WHERE participant_id=?")->execute([$participant_id]);
    push_notification($pdo, $p['user_id'], 'Certificate Issued', 'Your participation certificate is now available for download.', 'success', '/volunteer/certificates.php');
    log_activity($pdo, $_SESSION['user_id'], 'participant_certify', "Issued certificate to participant #$participant_id");
    json_response(true, 'Certificate issued.');
}

json_response(false, 'Invalid request.');
