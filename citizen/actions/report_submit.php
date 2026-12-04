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
if (too_long($title, 150)) json_response(false, 'Title must be 150 characters or fewer.');
if (too_long($description, 5000)) json_response(false, 'Description must be 5,000 characters or fewer.');
if (too_long($barangay, 100) || too_long($municipality, 100)) json_response(false, 'Barangay and municipality must be 100 characters or fewer.');
// GPS is optional for reports, but if one coordinate is given both must be valid.
$has_lat = $latitude !== null && $latitude !== '';
$has_lng = $longitude !== null && $longitude !== '';
if ($has_lat || $has_lng) {
    if (!is_valid_coordinates($latitude, $longitude)) {
        json_response(false, 'The GPS location is invalid. Please capture it again or leave it empty.');
    }
} else {
    $latitude = $longitude = null;
}

$evidence_path = null;
if (!empty($_FILES['evidence']['name'])) {
    $error = null;
    $result = handle_upload($_FILES['evidence'], 'reports', $error);
    if ($result === false && $error) json_response(false, $error);
    $evidence_path = $result ?: null;
}

$stmt = $pdo->prepare("INSERT INTO reports (reported_by, report_type, title, description, latitude, longitude, barangay, municipality, evidence_path) VALUES (?,'illegal_cutting',?,?,?,?,?,?,?)");
$stmt->execute([$uid, $title, $description, $latitude !== null ? (float) $latitude : null, $longitude !== null ? (float) $longitude : null, $barangay ?: null, $municipality ?: null, $evidence_path]);

log_activity($pdo, $uid, 'report_submit', "Filed illegal cutting report: $title");

$pdo->prepare("
    INSERT INTO notifications (user_id, title, message, type, link)
    SELECT user_id, 'New Illegal Cutting Report', ?, 'danger', '/admin/community_reports.php?status=pending'
    FROM users WHERE role = 'admin' AND status = 'active'
")->execute(["A citizen reported: \"$title\""]);

json_response(true, 'Your report has been submitted. Thank you for helping protect our environment.');
