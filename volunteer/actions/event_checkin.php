<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('volunteer');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$token = trim($input['token'] ?? '');
$uid = $_SESSION['user_id'];

if ($token === '') json_response(false, 'No QR code detected. Please try scanning again.');

// Throttle scan attempts so a lost/stolen phone or scripted requests can't
// hammer this endpoint trying to brute-force a valid token.
rate_limit_or_die($pdo, 'event_checkin', 20, 300, 300, (string) $uid);

$stmt = $pdo->prepare("SELECT ve.*, ps.site_name FROM volunteer_events ve JOIN planting_sites ps ON ps.site_id = ve.site_id WHERE ve.qr_code_token = ?");
$stmt->execute([$token]);
$event = $stmt->fetch();

if (!$event) {
    log_activity($pdo, $uid, 'event_checkin_invalid', "Unrecognized QR token scanned");
    json_response(false, 'This QR code is not recognized. Make sure you\'re scanning the code shown at the event.');
}

if (in_array($event['status'], ['cancelled', 'completed'], true)) {
    json_response(false, 'This event has ' . $event['status'] . ' and is no longer accepting check-ins.');
}

// Check-in only opens on the event day itself (or while explicitly marked
// ongoing by an admin, which covers multi-day plantings). This stops
// someone photographing a QR code and checking in on an unrelated date.
$is_event_day = (date('Y-m-d') === $event['event_date']);
if (!$is_event_day && $event['status'] !== 'ongoing') {
    json_response(false, 'This QR code is for an event on ' . date('M j, Y', strtotime($event['event_date'])) . '. Check-in opens on the day of the event.');
}

$pstmt = $pdo->prepare("SELECT * FROM event_participants WHERE event_id = ? AND user_id = ?");
$pstmt->execute([$event['event_id'], $uid]);
$participant = $pstmt->fetch();

if (!$participant) {
    json_response(false, 'You haven\'t joined this event yet. Join it first from "Join Events", then scan again.', ['need_join' => true, 'event_id' => $event['event_id']]);
}

if ($participant['attendance_status'] === 'attended') {
    json_response(true, 'You\'re already checked in for this event.', [
        'already' => true,
        'event_title' => $event['title'],
        'site_name' => $event['site_name'],
        'checked_in_at' => $participant['checked_in_at'],
    ]);
}

$pdo->prepare("UPDATE event_participants SET attendance_status = 'attended', checked_in_at = NOW() WHERE participant_id = ?")
    ->execute([$participant['participant_id']]);

log_activity($pdo, $uid, 'event_checkin', "Checked in to event #{$event['event_id']} ({$event['title']})");
push_notification($pdo, $uid, 'Checked In', 'You\'re checked in for "' . $event['title'] . '". Thanks for showing up!', 'success');

json_response(true, 'You\'re checked in! Thanks for showing up.', [
    'event_title' => $event['title'],
    'site_name' => $event['site_name'],
]);
