<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('volunteer');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$event_id = (int) ($input['event_id'] ?? 0);
$uid = $_SESSION['user_id'];

if (!$event_id) json_response(false, 'Invalid event.');

// Layer 9 — rate limiting: throttle rapid-fire join requests (scripted abuse).
rate_limit_or_die($pdo, 'event_join', 15, 300, 120, (string) $uid);

// DATA INTEGRITY: wrap the capacity check + insert in a transaction with a
// row lock on the event, so two simultaneous requests can't both read
// "1 slot left" and both insert, overshooting max_volunteers (a classic
// TOCTOU race condition).
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM volunteer_events WHERE event_id = ? FOR UPDATE");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch();
    if (!$event) {
        $pdo->rollBack();
        json_response(false, 'Event not found.');
    }
    if ($event['status'] !== 'upcoming') {
        $pdo->rollBack();
        json_response(false, 'This event is no longer open for registration.');
    }
    if (strtotime($event['event_date']) < strtotime('today')) {
        $pdo->rollBack();
        json_response(false, 'This event date has already passed.');
    }

    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM event_participants WHERE event_id = ?");
    $count_stmt->execute([$event_id]);
    if ((int) $count_stmt->fetchColumn() >= $event['max_volunteers']) {
        $pdo->rollBack();
        json_response(false, 'This event has reached its maximum number of volunteers.');
    }

    $dupe = $pdo->prepare("SELECT participant_id FROM event_participants WHERE event_id = ? AND user_id = ?");
    $dupe->execute([$event_id, $uid]);
    if ($dupe->fetch()) {
        $pdo->rollBack();
        json_response(false, 'You have already joined this event.');
    }

    $pdo->prepare("INSERT INTO event_participants (event_id, user_id) VALUES (?,?)")->execute([$event_id, $uid]);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // uq_event_user unique constraint doubles as a last-resort guard against
    // duplicate joins from concurrent requests that both pass the check above.
    if ((int) $e->errorInfo[1] === 1062) {
        json_response(false, 'You have already joined this event.');
    }
    error_log('event_join error: ' . $e->getMessage());
    json_response(false, 'Something went wrong while joining the event. Please try again.');
}

log_activity($pdo, $uid, 'event_join', "Joined event #$event_id");
json_response(true, 'You have successfully joined the event!');
