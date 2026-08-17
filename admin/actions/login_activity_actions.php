<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'history') {
    $user_id = (int) ($_GET['user_id'] ?? 0);
    if (!$user_id) json_response(false, 'Invalid user.');

    $stmt = $pdo->prepare("
        SELECT created_at, device_type, browser, operating_system, ip_address, approx_location, status, is_suspicious, suspicious_reason
        FROM login_activity
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 15
    ");
    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['created_at_formatted'] = date('M j, Y g:i A', strtotime($row['created_at']));
    }

    json_response(true, 'OK', ['logs' => $rows]);
}

json_response(false, 'Invalid action.');
