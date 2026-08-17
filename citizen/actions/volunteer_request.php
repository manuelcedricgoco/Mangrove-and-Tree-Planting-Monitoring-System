<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('citizen');
header('Content-Type: application/json');

$uid = $_SESSION['user_id'];

$check = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE user_id = ? AND action = 'volunteer_request'");
$check->execute([$uid]);
if ((int) $check->fetchColumn() > 0) {
    json_response(false, 'You have already submitted a volunteer request.');
}

log_activity($pdo, $uid, 'volunteer_request', 'Requested to become a volunteer.');

$name_stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE user_id = ?");
$name_stmt->execute([$uid]);
$u = $name_stmt->fetch();

$admins = $pdo->query("SELECT user_id FROM users WHERE role='admin'")->fetchAll();
foreach ($admins as $a) {
    push_notification($pdo, $a['user_id'], 'Volunteer Request', "{$u['first_name']} {$u['last_name']} requested to become a volunteer.", 'info', '/admin/citizens.php');
}

json_response(true, 'Your request has been sent to the administrator for review.');
