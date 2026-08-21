<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);

$report_id = (int) ($input['report_id'] ?? 0);
$action    = $input['action'] ?? '';

if (!$report_id) json_response(false, 'Invalid report.');

$stmt = $pdo->prepare("SELECT * FROM reports WHERE report_id = ?");
$stmt->execute([$report_id]);
$report = $stmt->fetch();
if (!$report) json_response(false, 'Report not found.');

$admin_id = $_SESSION['user_id'];

if ($action === 'update_status') {
    $new_status = $input['status'] ?? '';
    $remarks    = trim($input['remarks'] ?? '');

    // Never trust a client-submitted status beyond this allowlist.
    if (!in_array($new_status, ['pending', 'under_review', 'resolved', 'dismissed'], true)) {
        json_response(false, 'Invalid status.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE reports SET status = ?, admin_remarks = ? WHERE report_id = ?")
            ->execute([$new_status, $remarks ?: $report['admin_remarks'], $report_id]);

        // Never lose historical status changes — every transition is recorded,
        // even if the end result of a bug or bad request rolls it back.
        $pdo->prepare("INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, remarks) VALUES (?,?,?,?,?)")
            ->execute([$report_id, $report['status'], $new_status, $admin_id, $remarks ?: null]);

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('report status update error: ' . $e->getMessage());
        json_response(false, 'Something went wrong updating the report. Please try again.');
    }

    push_notification(
        $pdo, $report['reported_by'],
        'Report Status Updated',
        "Your report \"{$report['title']}\" is now: " . ucwords(str_replace('_', ' ', $new_status)) . ".",
        $new_status === 'resolved' ? 'success' : ($new_status === 'dismissed' ? 'warning' : 'info'),
        '/citizen/report_illegal.php'
    );
    log_activity($pdo, $admin_id, 'report_status_changed', "Report #$report_id: {$report['status']} -> $new_status");
    json_response(true, 'Report status updated.');
}

if ($action === 'assign') {
    $assignee_id = (int) ($input['assignee_id'] ?? 0);
    if (!$assignee_id) json_response(false, 'Please select someone to assign this report to.');

    $chk = $pdo->prepare("SELECT user_id, role FROM users WHERE user_id = ? AND status = 'active' AND role IN ('admin','volunteer')");
    $chk->execute([$assignee_id]);
    $assignee = $chk->fetch();
    if (!$assignee) json_response(false, 'Invalid or inactive assignee.');

    $pdo->prepare("UPDATE reports SET assigned_to = ?, assigned_by = ?, assigned_at = NOW() WHERE report_id = ?")
        ->execute([$assignee_id, $admin_id, $report_id]);

    // Volunteers can't open the admin-only Community Reports page, so send them
    // to their own Assigned Reports view instead — otherwise the notification is a dead end.
    $assign_link = $assignee['role'] === 'volunteer' ? '/volunteer/assigned_reports.php' : '/admin/community_reports.php';
    push_notification($pdo, $assignee_id, 'Report Assigned to You', "You have been assigned to investigate: \"{$report['title']}\".", 'info', $assign_link);
    log_activity($pdo, $admin_id, 'report_assigned', "Report #$report_id assigned to user #$assignee_id");
    json_response(true, 'Report assigned.');
}

if ($action === 'history') {
    $hist = $pdo->prepare("
        SELECT h.*, CONCAT(u.first_name, ' ', u.last_name) changed_by_name
        FROM report_status_history h
        LEFT JOIN users u ON u.user_id = h.changed_by
        WHERE h.report_id = ?
        ORDER BY h.created_at ASC
    ");
    $hist->execute([$report_id]);
    json_response(true, 'OK', ['history' => $hist->fetchAll()]);
}

json_response(false, 'Invalid action.');
