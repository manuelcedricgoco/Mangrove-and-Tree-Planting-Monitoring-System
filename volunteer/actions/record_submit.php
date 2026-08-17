<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('volunteer');
header('Content-Type: application/json');

$uid = $_SESSION['user_id'];

// Layer 9 — rate limiting: prevent a volunteer account from bulk-submitting
// fabricated planting records.
rate_limit_or_die($pdo, 'record_submit', 10, 600, 300, (string) $uid);

$site_id       = (int) ($_POST['site_id'] ?? 0);
$event_id      = !empty($_POST['event_id']) ? (int) $_POST['event_id'] : null;
$species_id    = (int) ($_POST['species_id'] ?? 0);
$quantity      = (int) ($_POST['quantity'] ?? 0);
$planting_date = $_POST['planting_date'] ?? '';
$latitude      = $_POST['latitude'] ?? '';
$longitude     = $_POST['longitude'] ?? '';
$barangay      = trim($_POST['barangay'] ?? '');
$municipality  = trim($_POST['municipality'] ?? '');
$remarks       = trim($_POST['remarks'] ?? '');

if (!$site_id || !$species_id || $quantity < 1 || !$planting_date || !is_numeric($latitude) || !is_numeric($longitude) || $barangay === '' || $municipality === '') {
    json_response(false, 'Please complete all required fields, including GPS location.');
}
if (strtotime($planting_date) > time()) {
    json_response(false, 'Planting date cannot be in the future.');
}

$photo_path = null;
if (!empty($_FILES['photo']['name'])) {
    $error = null;
    $result = handle_upload($_FILES['photo'], 'planting', $error);
    if ($result === false && $error) json_response(false, $error);
    $photo_path = $result ?: null;
}

$stmt = $pdo->prepare("INSERT INTO planting_records
    (volunteer_id, site_id, event_id, species_id, planting_date, quantity, latitude, longitude, barangay, municipality, photo_path, remarks)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
$stmt->execute([$uid, $site_id, $event_id, $species_id, $planting_date, $quantity, $latitude, $longitude, $barangay, $municipality, $photo_path, $remarks ?: null]);

log_activity($pdo, $uid, 'record_submit', "Submitted planting record for site #$site_id");

// Notify admins for verification
$admins = $pdo->query("SELECT user_id FROM users WHERE role='admin'")->fetchAll();
foreach ($admins as $a) {
    push_notification($pdo, $a['user_id'], 'New Planting Record', 'A volunteer submitted a new planting record awaiting verification.', 'info', '/admin/planting_activities.php');
}

json_response(true, 'Planting record submitted! It will appear once verified by an admin.');
