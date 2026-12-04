<?php
require_once __DIR__ . '/../bootstrap.php';

require_login();

$action = $_GET['action'] ?? '';

if ($action === 'mark_all_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_or_die();
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    json_response(true, 'All notifications marked as read.');
}

json_response(false, 'Invalid action.');
