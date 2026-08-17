<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');

$filename = $_GET['filename'] ?? '';
if ($filename === '' || !preg_match('/^backup_[\d_\-]+\.sql$/', $filename)) {
    http_response_code(400);
    die('Invalid backup filename.');
}

$filepath = BACKUP_PATH . basename($filename);
if (!is_file($filepath)) {
    http_response_code(404);
    die('Backup file not found.');
}

log_activity($pdo, $_SESSION['user_id'], 'backup_downloaded', "Downloaded backup: $filename");

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($filepath));
readfile($filepath);
exit;
