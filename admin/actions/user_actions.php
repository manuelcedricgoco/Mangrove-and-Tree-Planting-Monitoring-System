<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$user_id = (int) ($input['user_id'] ?? 0);
$action  = $input['action'] ?? '';

if (!$user_id || !in_array($action, ['approve','reject','suspend','activate','delete','make_volunteer','archive','reject_volunteer_request'], true)) {
    json_response(false, 'Invalid request.');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$target = $stmt->fetch();
if (!$target) json_response(false, 'User not found.');
if ((int) $target['user_id'] === (int) $_SESSION['user_id']) {
    json_response(false, 'You cannot change the status of your own account.');
}
// Admin accounts can't be suspended/archived/deleted from this screen — that
// is the only safeguard against locking every administrator out.
if ($target['role'] === 'admin' && in_array($action, ['delete','archive','suspend','reject'], true)) {
    json_response(false, 'Administrator accounts cannot be suspended, rejected, archived or deleted here.');
}

// Allowed source states for each action, so stale buttons / crafted requests
// can't e.g. "approve" a suspended user or delete an active one.
$allowed_from = [
    'approve'  => ['pending'],
    'reject'   => ['pending'],
    'suspend'  => ['active'],
    'activate' => ['suspended', 'archived', 'rejected'],
    'archive'  => ['active', 'suspended', 'rejected', 'pending'],
];
if (isset($allowed_from[$action]) && !in_array($target['status'], $allowed_from[$action], true)) {
    json_response(false, "This action is not available for a user whose status is '{$target['status']}'.");
}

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
        if ($target['status'] === 'archived') {
            json_response(false, 'User is already archived.');
        }
        $pdo->prepare("UPDATE users SET status='archived' WHERE user_id=?")->execute([$user_id]);
        $msg = 'User archived.';
        break;
    case 'delete':
        if ($target['status'] !== 'archived') {
            json_response(false, 'Archive this user before deleting it permanently.');
        }
        $admin_id = (int) $_SESSION['user_id'];

        try {
            $pdo->beginTransaction();

            // Keep shared site/event records usable by moving creator
            // ownership before removing the archived account row.
            $pdo->prepare("UPDATE planting_sites SET created_by=? WHERE created_by=?")->execute([$admin_id, $user_id]);
            $pdo->prepare("UPDATE volunteer_events SET created_by=? WHERE created_by=?")->execute([$admin_id, $user_id]);
            $pdo->prepare("UPDATE reports SET assigned_to=NULL WHERE assigned_to=?")->execute([$user_id]);
            $pdo->prepare("UPDATE reports SET assigned_by=NULL WHERE assigned_by=?")->execute([$user_id]);
            $pdo->prepare("UPDATE volunteer_requests SET admin_id=NULL WHERE admin_id=?")->execute([$user_id]);
            $pdo->prepare("UPDATE report_status_history SET changed_by=NULL WHERE changed_by=?")->execute([$user_id]);
            $pdo->prepare("UPDATE activity_logs SET user_id=NULL WHERE user_id=?")->execute([$user_id]);
            $pdo->prepare("UPDATE login_activity SET user_id=NULL WHERE user_id=?")->execute([$user_id]);

            $pdo->prepare("DELETE FROM event_participants WHERE user_id=?")->execute([$user_id]);
            $pdo->prepare("DELETE FROM volunteer_requests WHERE user_id=?")->execute([$user_id]);
            $pdo->prepare("DELETE FROM notifications WHERE user_id=?")->execute([$user_id]);
            $pdo->prepare("DELETE FROM reports WHERE reported_by=?")->execute([$user_id]);
            $pdo->prepare("DELETE FROM survival_monitoring WHERE recorded_by=?")->execute([$user_id]);
            $pdo->prepare("DELETE FROM planting_records WHERE volunteer_id=?")->execute([$user_id]);
            $pdo->prepare("DELETE FROM users WHERE user_id=? AND status='archived'")->execute([$user_id]);

            $pdo->commit();
            $msg = 'Archived user permanently deleted.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('User hard delete failed: ' . $e->getMessage());
            json_response(false, 'Delete failed. Please check related records and try again.');
        }
        break;
    case 'make_volunteer':
        if ($target['role'] !== 'citizen') json_response(false, 'Only citizen accounts can be converted to volunteer.');
        if ($target['status'] !== 'active') json_response(false, 'Only active citizen accounts can be converted to volunteer.');
        $pdo->prepare("UPDATE users SET role='volunteer' WHERE user_id=?")->execute([$user_id]);
        $pdo->prepare("UPDATE volunteer_requests SET status='approved', admin_id=?, reviewed_at=NOW() WHERE user_id=? AND status='pending'")
            ->execute([$_SESSION['user_id'], $user_id]);
        push_notification($pdo, $user_id, 'You Are Now a Volunteer!', 'Your request to become a volunteer has been approved. Your volunteer dashboard is now available.', 'success', '/volunteer/dashboard.php');
        $msg = 'Citizen converted to volunteer.';
        break;
    case 'reject_volunteer_request':
        $pending = $pdo->prepare("SELECT 1 FROM volunteer_requests WHERE user_id = ? AND status = 'pending'");
        $pending->execute([$user_id]);
        if (!$pending->fetch()) json_response(false, 'This user has no pending volunteer request.');
        $pdo->prepare("UPDATE volunteer_requests SET status='rejected', admin_id=?, reviewed_at=NOW() WHERE user_id=? AND status='pending'")
            ->execute([$_SESSION['user_id'], $user_id]);
        push_notification($pdo, $user_id, 'Volunteer Request Declined', 'Your request to become a volunteer was not approved at this time.', 'warning');
        $msg = 'Volunteer request declined.';
        break;
}

log_activity($pdo, $_SESSION['user_id'], 'user_' . $action, "Performed '$action' on user #$user_id");
json_response(true, $msg);
