<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$action = $input['action'] ?? '';

if ($action !== 'create') json_response(false, 'Invalid action.');

$title          = trim($input['title'] ?? '');
$site_id        = (int) ($input['site_id'] ?? 0);
$event_date     = $input['event_date'] ?? '';
$start_time     = $input['start_time'] ?? '';
$end_time       = $input['end_time'] ?? null;
$max_volunteers = (int) ($input['max_volunteers'] ?? 50);
$description    = trim($input['description'] ?? '');

if ($title === '' || !$site_id || !$event_date || !$start_time) {
    json_response(false, 'Please complete all required fields.');
}

$token = bin2hex(random_bytes(16));

$stmt = $pdo->prepare("INSERT INTO volunteer_events (title, description, site_id, event_date, start_time, end_time, max_volunteers, qr_code_token, created_by) VALUES (?,?,?,?,?,?,?,?,?)");
$stmt->execute([$title, $description ?: null, $site_id, $event_date, $start_time, $end_time ?: null, $max_volunteers, $token, $_SESSION['user_id']]);
$event_id = (int) $pdo->lastInsertId();

// Notify all active volunteers
$volunteers = $pdo->query("SELECT user_id FROM users WHERE role='volunteer' AND status='active'")->fetchAll();
foreach ($volunteers as $v) {
    push_notification($pdo, $v['user_id'], 'New Planting Event', "\"$title\" has been scheduled on " . date('M j, Y', strtotime($event_date)) . ". Join now!", 'info', '/volunteer/events.php');
}

log_activity($pdo, $_SESSION['user_id'], 'event_create', "Created event: $title");
json_response(true, 'Event created successfully.', ['event_id' => $event_id]);
