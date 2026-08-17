<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

// This project's admin AJAX endpoints send JSON bodies via apiRequest(),
// so read from php://input first (falls back to classic $_POST/$_GET).
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';
$uid    = $_SESSION['user_id'];

// Layer 9 — rate limiting: backups are I/O-heavy; stop them being
// triggered in rapid succession (accidental double-click or abuse).
if (in_array($action, ['create', 'restore'], true)) {
    rate_limit_or_die($pdo, 'backup_' . $action, 5, 300, 120, (string) $uid);
}

// CSRF check for the destructive/state-changing actions.
if (in_array($action, ['create', 'delete', 'restore'], true)) {
    $token = $input['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    if (!csrf_verify($token)) {
        http_response_code(403);
        json_response(false, 'Invalid or expired security token. Please refresh the page.');
    }
}

if ($action === 'create') {
    try {
        $filename = create_backup($pdo, 'admin:' . $uid);
        log_activity($pdo, $uid, 'backup_created', "Manual backup created: $filename");
        json_response(true, 'Backup created successfully.', [
            'filename' => $filename,
        ]);
    } catch (Throwable $e) {
        error_log('Backup creation failed: ' . $e->getMessage());
        json_response(false, 'Backup failed: ' . $e->getMessage());
    }
}

if ($action === 'list') {
    $backups = list_backups();
    foreach ($backups as &$b) {
        $b['size_formatted'] = format_bytes($b['size']);
        $b['created_at_formatted'] = date('M j, Y g:i A', $b['created_at']);
    }
    json_response(true, 'OK', ['backups' => $backups]);
}

if ($action === 'delete') {
    $filename = $input['filename'] ?? $_POST['filename'] ?? '';
    if ($filename === '' || !preg_match('/^backup_[\d_\-]+\.sql$/', $filename)) {
        json_response(false, 'Invalid backup filename.');
    }
    if (delete_backup($filename)) {
        log_activity($pdo, $uid, 'backup_deleted', "Deleted backup: $filename");
        json_response(true, 'Backup deleted.');
    }
    json_response(false, 'Backup file not found.');
}

if ($action === 'restore') {
    $filename = $input['filename'] ?? $_POST['filename'] ?? '';
    $confirm  = $input['confirm'] ?? $_POST['confirm'] ?? '';
    if ($filename === '' || !preg_match('/^backup_[\d_\-]+\.sql$/', $filename)) {
        json_response(false, 'Invalid backup filename.');
    }
    if ($confirm !== 'RESTORE') {
        json_response(false, 'Please type RESTORE to confirm this destructive action.');
    }
    try {
        // Safety net: back up current state before overwriting it,
        // in case the restore itself was a mistake.
        create_backup($pdo, 'pre_restore_safety_snapshot');
        restore_backup($pdo, $filename);
        log_activity($pdo, $uid, 'backup_restored', "Restored from backup: $filename");
        json_response(true, 'Database restored successfully. You may need to log in again.');
    } catch (Throwable $e) {
        error_log('Backup restore failed: ' . $e->getMessage());
        json_response(false, 'Restore failed: ' . $e->getMessage());
    }
}

json_response(false, 'Invalid action.');
