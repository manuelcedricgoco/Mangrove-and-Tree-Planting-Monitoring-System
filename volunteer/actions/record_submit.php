<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('volunteer');
header('Content-Type: application/json');

$uid = $_SESSION['user_id'];

csrf_verify_or_die();

// Layer 9 — rate limiting: prevent a volunteer account from bulk-submitting
// fabricated planting records.
rate_limit_or_die($pdo, 'record_submit', 10, 600, 300, (string) $uid);

$site_id       = (int) ($_POST['site_id'] ?? 0);
$event_id      = !empty($_POST['event_id']) ? (int) $_POST['event_id'] : null;
$species_id    = (int) ($_POST['species_id'] ?? 0);
$quantity_raw  = $_POST['quantity'] ?? '';
$quantity      = filter_var($quantity_raw, FILTER_VALIDATE_INT) !== false ? (int) $quantity_raw : 0;
$planting_date = trim($_POST['planting_date'] ?? '');
$latitude      = $_POST['latitude'] ?? '';
$longitude     = $_POST['longitude'] ?? '';
$barangay      = trim($_POST['barangay'] ?? '');
$municipality  = trim($_POST['municipality'] ?? '');
$remarks       = trim($_POST['remarks'] ?? '');

if (!$site_id || !$species_id || $quantity < 1 || !$planting_date || !is_numeric($latitude) || !is_numeric($longitude) || $barangay === '' || $municipality === '') {
    json_response(false, 'Please complete all required fields, including GPS location.');
}
$latitude = (float) $latitude;
$longitude = (float) $longitude;
if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
    json_response(false, 'GPS coordinates are out of range.');
}
if (!is_valid_date($planting_date)) {
    json_response(false, 'Please provide a valid planting date.');
}
if ($planting_date > date('Y-m-d')) {
    json_response(false, 'Planting date cannot be in the future.');
}
// INT UNSIGNED column limit; anything this large is a typo, not a planting.
if ($quantity > 1000000) {
    json_response(false, 'Quantity looks too large. Please check the number of seedlings planted.');
}
if (too_long($barangay, 100) || too_long($municipality, 100)) {
    json_response(false, 'Barangay and municipality must be 100 characters or fewer.');
}
if (too_long($remarks, 2000)) {
    json_response(false, 'Remarks must be 2,000 characters or fewer.');
}

// DATA INTEGRITY: never trust IDs supplied by the frontend — confirm the
// referenced site/species/event are real, and (for events) that this
// volunteer actually registered for that event and it's tied to this site.
$site_stmt = $pdo->prepare("SELECT * FROM planting_sites WHERE site_id = ?");
$site_stmt->execute([$site_id]);
$site = $site_stmt->fetch();
if (!$site) json_response(false, 'Selected planting site does not exist.');
if ($site['status'] !== 'active') json_response(false, 'This planting site is no longer active. Please choose another site.');

$species_stmt = $pdo->prepare("SELECT species_id FROM tree_species WHERE species_id = ?");
$species_stmt->execute([$species_id]);
if (!$species_stmt->fetch()) json_response(false, 'Selected tree species does not exist.');

if ($event_id !== null) {
    $event_stmt = $pdo->prepare("SELECT * FROM volunteer_events WHERE event_id = ?");
    $event_stmt->execute([$event_id]);
    $event = $event_stmt->fetch();
    if (!$event) json_response(false, 'Selected event does not exist.');
    if ((int) $event['site_id'] !== $site_id) {
        json_response(false, 'Selected event does not belong to the selected planting site.');
    }
    if ($event['status'] === 'cancelled') {
        json_response(false, 'This event was cancelled, so planting records cannot be logged against it.');
    }
    if ($planting_date < $event['event_date']) {
        json_response(false, 'Planting date cannot be earlier than the event date (' . date('M j, Y', strtotime($event['event_date'])) . ').');
    }
    $part_stmt = $pdo->prepare("SELECT participant_id FROM event_participants WHERE event_id = ? AND user_id = ?");
    $part_stmt->execute([$event_id, $uid]);
    if (!$part_stmt->fetch()) {
        json_response(false, 'You must be a registered participant of this event to log a planting record for it.');
    }
}

// GPS VALIDATION: submitted coordinates must be reasonably close to the
// site's registered location (configurable radius), not just numerically valid.
$distance_km = gps_distance_km($latitude, $longitude, (float) $site['latitude'], (float) $site['longitude']);
if ($distance_km > PLANTING_GPS_TOLERANCE_KM) {
    json_response(false, sprintf(
        'The submitted GPS location is %.1f km from "%s", which is outside the allowed range (%.1f km). Please make sure you are at the correct site.',
        $distance_km, $site['site_name'], PLANTING_GPS_TOLERANCE_KM
    ));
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
$pdo->prepare("
    INSERT INTO notifications (user_id, title, message, type, link)
    SELECT user_id, 'New Planting Record', 'A volunteer submitted a new planting record awaiting verification.', 'info', '/admin/planting_activities.php?status=pending'
    FROM users WHERE role = 'admin' AND status = 'active'
")->execute();

json_response(true, 'Planting record submitted! It will appear once verified by an admin.');
