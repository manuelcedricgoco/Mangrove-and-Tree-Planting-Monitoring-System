<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('volunteer');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$event_id = (int) ($input['event_id'] ?? 0);
$uid = $_SESSION['user_id'];

if (!$event_id) json_response(false, 'Invalid event.');

// Layer 9 — rate limiting: throttle rapid-fire join requests (scripted abuse).
rate_limit_or_die($pdo, 'event_join', 15, 300, 120, (string) $uid);

$stmt = $pdo->prepare("SELECT * FROM volunteer_events WHERE event_id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();
if (!$event) json_response(false, 'Event not found.');

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM event_participants WHERE event_id = ?");
$count_stmt->execute([$event_id]);
if ((int) $count_stmt->fetchColumn() >= $event['max_volunteers']) {
    json_response(false, 'This event has reached its maximum number of volunteers.');
}

$dupe = $pdo->prepare("SELECT participant_id FROM event_participants WHERE event_id = ? AND user_id = ?");
$dupe->execute([$event_id, $uid]);
if ($dupe->fetch()) json_response(false, 'You have already joined this event.');

$pdo->prepare("INSERT INTO event_participants (event_id, user_id) VALUES (?,?)")->execute([$event_id, $uid]);
log_activity($pdo, $uid, 'event_join', "Joined event #$event_id");
json_response(true, 'You have successfully joined the event!');
