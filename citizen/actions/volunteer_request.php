<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('citizen');
header('Content-Type: application/json');

$uid = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);

$check = $pdo->prepare("SELECT status FROM volunteer_requests WHERE user_id = ? ORDER BY requested_at DESC LIMIT 1");
$check->execute([$uid]);
$existing = $check->fetch();
if ($existing && $existing['status'] === 'pending') {
    json_response(false, 'You have already submitted a volunteer request and it is awaiting review.');
}
if ($existing && $existing['status'] === 'approved') {
    json_response(false, 'Your volunteer request has already been approved.');
}

$reason = trim($input['reason'] ?? '');
if (too_long($reason, 2000)) json_response(false, 'Please keep your reason under 2,000 characters.');

$pdo->prepare("INSERT INTO volunteer_requests (user_id, status, reason) VALUES (?, 'pending', ?)")
    ->execute([$uid, $reason ?: null]);

log_activity($pdo, $uid, 'volunteer_request', 'Requested to become a volunteer.');

$name_stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE user_id = ?");
$name_stmt->execute([$uid]);
$u = $name_stmt->fetch();

$admins = $pdo->query("SELECT user_id FROM users WHERE role='admin'")->fetchAll();
foreach ($admins as $a) {
    push_notification($pdo, $a['user_id'], 'Volunteer Request', "{$u['first_name']} {$u['last_name']} requested to become a volunteer.", 'info', '/admin/citizens.php');
}

json_response(true, 'Your request has been sent to the administrator for review.');
