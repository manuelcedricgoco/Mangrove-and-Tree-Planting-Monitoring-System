<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$action = $input['action'] ?? '';
$admin_id = (int) $_SESSION['user_id'];

/**
 * Event lifecycle. Previously events were created as 'upcoming' and nothing
 * could ever change that, so the 'ongoing' check-in window, 'completed'
 * history and 'cancelled' state were unreachable.
 */
const EVENT_TRANSITIONS = [
    'upcoming'  => ['ongoing', 'completed', 'cancelled'],
    'ongoing'   => ['completed', 'cancelled'],
    'completed' => [],
    'cancelled' => ['upcoming'],
];

if ($action === 'update_status') {
    $event_id   = (int) ($input['event_id'] ?? 0);
    $new_status = $input['status'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM volunteer_events WHERE event_id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch();
    if (!$event) json_response(false, 'Event not found.');
    if (!in_array($new_status, EVENT_TRANSITIONS[$event['status']] ?? [], true)) {
        json_response(false, "An event that is {$event['status']} cannot be changed to {$new_status}.");
    }
    if ($new_status === 'upcoming' && $event['event_date'] < date('Y-m-d')) {
        json_response(false, 'This event date has already passed. Create a new event instead.');
    }

    $pdo->prepare("UPDATE volunteer_events SET status = ? WHERE event_id = ?")->execute([$new_status, $event_id]);

    // Tell registered volunteers when their event is cancelled or reinstated.
    if (in_array($new_status, ['cancelled', 'upcoming'], true)) {
        $p = $pdo->prepare("SELECT user_id FROM event_participants WHERE event_id = ?");
        $p->execute([$event_id]);
        foreach ($p->fetchAll(PDO::FETCH_COLUMN) as $uid) {
            push_notification(
                $pdo, (int) $uid,
                $new_status === 'cancelled' ? 'Event Cancelled' : 'Event Reinstated',
                "\"{$event['title']}\" on " . date('M j, Y', strtotime($event['event_date'])) . ($new_status === 'cancelled' ? ' has been cancelled.' : ' is back on schedule.'),
                $new_status === 'cancelled' ? 'warning' : 'info',
                '/volunteer/my_activities.php'
            );
        }
    }

    log_activity($pdo, $admin_id, 'event_status', "Event #$event_id: {$event['status']} -> $new_status");
    json_response(true, 'Event marked as ' . $new_status . '.');
}

if ($action !== 'create') json_response(false, 'Invalid action.');

$title          = trim($input['title'] ?? '');
$site_id        = (int) ($input['site_id'] ?? 0);
$event_date     = trim($input['event_date'] ?? '');
$start_time     = trim($input['start_time'] ?? '');
$end_time       = trim($input['end_time'] ?? '');
$max_volunteers = (int) ($input['max_volunteers'] ?? 50);
$description    = trim($input['description'] ?? '');

if ($title === '' || !$site_id || $event_date === '' || $start_time === '') {
    json_response(false, 'Please complete all required fields.');
}
if (too_long($title, 150)) json_response(false, 'Event title must be 150 characters or fewer.');
if (!is_valid_date($event_date)) json_response(false, 'Please provide a valid event date.');
if ($event_date < date('Y-m-d')) json_response(false, 'Event date cannot be in the past.');
if (!is_valid_time($start_time)) json_response(false, 'Please provide a valid start time.');
if ($end_time !== '' && !is_valid_time($end_time)) json_response(false, 'Please provide a valid end time.');
if ($end_time !== '' && strtotime($end_time) <= strtotime($start_time)) {
    json_response(false, 'End time must be later than the start time.');
}
if ($max_volunteers < 1 || $max_volunteers > 10000) json_response(false, 'Maximum volunteers must be between 1 and 10,000.');

$site = $pdo->prepare("SELECT status FROM planting_sites WHERE site_id = ?");
$site->execute([$site_id]);
$site_status = $site->fetchColumn();
if ($site_status === false) json_response(false, 'Selected planting site does not exist.');
if ($site_status !== 'active') json_response(false, 'Events can only be scheduled at active planting sites.');

$token = bin2hex(random_bytes(16));

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("INSERT INTO volunteer_events (title, description, site_id, event_date, start_time, end_time, max_volunteers, qr_code_token, created_by) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$title, $description ?: null, $site_id, $event_date, $start_time, $end_time ?: null, $max_volunteers, $token, $admin_id]);
    $event_id = (int) $pdo->lastInsertId();

    // Notify all active volunteers (one multi-row insert instead of one query per volunteer).
    $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type, link)
        SELECT user_id, 'New Planting Event', ?, 'info', '/volunteer/events.php'
        FROM users WHERE role = 'volunteer' AND status = 'active'
    ")->execute(["\"$title\" has been scheduled on " . date('M j, Y', strtotime($event_date)) . ". Join now!"]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('event create failed: ' . $e->getMessage());
    json_response(false, 'Could not create the event. Please try again.');
}

log_activity($pdo, $admin_id, 'event_create', "Created event: $title");
json_response(true, 'Event created successfully.', ['event_id' => $event_id]);
