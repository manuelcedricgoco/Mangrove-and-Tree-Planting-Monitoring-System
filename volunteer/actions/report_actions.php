<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('volunteer');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);

$report_id = (int) ($input['report_id'] ?? 0);
$action    = $input['action'] ?? '';
$uid       = $_SESSION['user_id'];

if (!$report_id) json_response(false, 'Invalid report.');

// A volunteer may only ever touch a report that is assigned to them.
$stmt = $pdo->prepare("SELECT * FROM reports WHERE report_id = ? AND assigned_to = ?");
$stmt->execute([$report_id, $uid]);
$report = $stmt->fetch();
if (!$report) json_response(false, 'Report not found or not assigned to you.');

if ($action === 'update_status') {
    $new_status = $input['status'] ?? '';
    $remarks    = trim($input['remarks'] ?? '');

    // Volunteers investigate — they can mark under review, resolved, or dismissed,
    // but cannot revert a report back to unassigned "pending".
    if (!in_array($new_status, ['under_review', 'resolved', 'dismissed'], true)) {
        json_response(false, 'Invalid status.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE reports SET status = ?, admin_remarks = ? WHERE report_id = ?")
            ->execute([$new_status, $remarks ?: $report['admin_remarks'], $report_id]);

        $pdo->prepare("INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, remarks) VALUES (?,?,?,?,?)")
            ->execute([$report_id, $report['status'], $new_status, $uid, $remarks ?: null]);

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('volunteer report status update error: ' . $e->getMessage());
        json_response(false, 'Something went wrong updating the report. Please try again.');
    }

    // Let the citizen know their report moved forward.
    push_notification(
        $pdo, $report['reported_by'],
        'Report Status Updated',
        "Your report \"{$report['title']}\" is now: " . ucwords(str_replace('_', ' ', $new_status)) . ".",
        $new_status === 'resolved' ? 'success' : ($new_status === 'dismissed' ? 'warning' : 'info'),
        '/citizen/report_illegal.php'
    );

    // Let the admin who assigned it know the volunteer has an update too.
    if (!empty($report['assigned_by'])) {
        push_notification(
            $pdo, (int) $report['assigned_by'],
            'Investigation Update',
            $_SESSION['user_name'] . " updated report \"{$report['title']}\" to: " . ucwords(str_replace('_', ' ', $new_status)) . ".",
            'info',
            '/admin/community_reports.php'
        );
    }

    log_activity($pdo, $uid, 'report_investigated', "Report #$report_id: {$report['status']} -> $new_status");
    json_response(true, 'Investigation update saved.');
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
