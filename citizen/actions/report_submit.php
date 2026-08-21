<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('citizen');
header('Content-Type: application/json');

$uid = $_SESSION['user_id'];

csrf_verify_or_die();

// Layer 9 — rate limiting: stop a citizen account from flooding the
// admin dashboard with repeated illegal-cutting report submissions.
rate_limit_or_die($pdo, 'report_submit', 5, 600, 600, (string) $uid);

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$barangay = trim($_POST['barangay'] ?? '');
$municipality = trim($_POST['municipality'] ?? '');
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;

if ($title === '' || $description === '') {
    json_response(false, 'Please provide a title and description.');
}

$evidence_path = null;
if (!empty($_FILES['evidence']['name'])) {
    $error = null;
    $result = handle_upload($_FILES['evidence'], 'reports', $error);
    if ($result === false && $error) json_response(false, $error);
    $evidence_path = $result ?: null;
}

$stmt = $pdo->prepare("INSERT INTO reports (reported_by, report_type, title, description, latitude, longitude, barangay, municipality, evidence_path) VALUES (?,'illegal_cutting',?,?,?,?,?,?,?)");
$stmt->execute([$uid, $title, $description, is_numeric($latitude) ? $latitude : null, is_numeric($longitude) ? $longitude : null, $barangay ?: null, $municipality ?: null, $evidence_path]);

log_activity($pdo, $uid, 'report_submit', "Filed illegal cutting report: $title");

$admins = $pdo->query("SELECT user_id FROM users WHERE role='admin'")->fetchAll();
foreach ($admins as $a) {
    push_notification($pdo, $a['user_id'], 'New Illegal Cutting Report', "A citizen reported: \"$title\"", 'danger');
}

json_response(true, 'Your report has been submitted. Thank you for helping protect our environment.');
