<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$user_id = (int) ($input['user_id'] ?? 0);
$action  = $input['action'] ?? '';

if (!$user_id || !in_array($action, ['approve','reject','suspend','activate','delete','make_volunteer','archive'], true)) {
    json_response(false, 'Invalid request.');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$target = $stmt->fetch();
if (!$target) json_response(false, 'User not found.');
if ($target['role'] === 'admin' && in_array($action, ['delete','archive'], true)) json_response(false, 'Admin accounts cannot be ' . ($action === 'delete' ? 'deleted' : 'archived') . ' here.');

switch ($action) {
    case 'approve':
    case 'activate':
        $pdo->prepare("UPDATE users SET status='active' WHERE user_id=?")->execute([$user_id]);
        push_notification($pdo, $user_id, 'Account Approved', 'Your account has been approved. You can now log in.', 'success');
        $msg = 'User activated successfully.';
        break;
    case 'reject':
        $pdo->prepare("UPDATE users SET status='rejected' WHERE user_id=?")->execute([$user_id]);
        $msg = 'Registration rejected.';
        break;
    case 'suspend':
        $pdo->prepare("UPDATE users SET status='suspended' WHERE user_id=?")->execute([$user_id]);
        push_notification($pdo, $user_id, 'Account Suspended', 'Your account has been suspended by the administrator.', 'warning');
        $msg = 'User suspended.';
        break;
    case 'archive':
        $pdo->prepare("UPDATE users SET status='archived' WHERE user_id=?")->execute([$user_id]);
        $msg = 'User archived.';
        break;
    case 'delete':
        $pdo->prepare("DELETE FROM users WHERE user_id=?")->execute([$user_id]);
        $msg = 'User deleted.';
        break;
    case 'make_volunteer':
        if ($target['role'] !== 'citizen') json_response(false, 'Only citizen accounts can be converted to volunteer.');
        $pdo->prepare("UPDATE users SET role='volunteer' WHERE user_id=?")->execute([$user_id]);
        push_notification($pdo, $user_id, 'You Are Now a Volunteer!', 'Your request to become a volunteer has been approved. Log in again to access your new dashboard.', 'success');
        $msg = 'Citizen converted to volunteer.';
        break;
}

log_activity($pdo, $_SESSION['user_id'], 'user_' . $action, "Performed '$action' on user #$user_id");
json_response(true, $msg);
