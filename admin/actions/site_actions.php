<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$action = $input['action'] ?? '';

if ($action === 'delete') {
    $id = (int) ($input['site_id'] ?? 0);
    if (!$id) json_response(false, 'Invalid site.');

    // DATA INTEGRITY: a site with planting records or events tied to it must
    // never be physically deleted — that would silently wipe out historical
    // environmental data via ON DELETE CASCADE. Deactivate it instead using
    // the existing active/inactive status field.
    $has_records = $pdo->prepare("SELECT 1 FROM planting_records WHERE site_id = ? LIMIT 1");
    $has_records->execute([$id]);
    $has_events = $pdo->prepare("SELECT 1 FROM volunteer_events WHERE site_id = ? LIMIT 1");
    $has_events->execute([$id]);

    if ($has_records->fetch() || $has_events->fetch()) {
        $pdo->prepare("UPDATE planting_sites SET status='inactive' WHERE site_id = ?")->execute([$id]);
        log_activity($pdo, $_SESSION['user_id'], 'site_deactivate', "Deactivated planting site #$id (has historical records/events, so it was not deleted)");
        json_response(true, 'This site has planting records or events attached, so it was deactivated instead of deleted to preserve that history.');
    }

    $pdo->prepare("DELETE FROM planting_sites WHERE site_id = ?")->execute([$id]);
    log_activity($pdo, $_SESSION['user_id'], 'site_delete', "Deleted planting site #$id");
    json_response(true, 'Planting site deleted.');
}

if (!in_array($action, ['create','update'], true)) json_response(false, 'Invalid action.');

$site_name    = trim($input['site_name'] ?? '');
$barangay     = trim($input['barangay'] ?? '');
$municipality = trim($input['municipality'] ?? '');
$province     = trim($input['province'] ?? '');
$latitude     = $input['latitude'] ?? null;
$longitude    = $input['longitude'] ?? null;
$area         = $input['area_hectares'] ?? null;
$site_type    = $input['site_type'] ?? 'Coastal';
$description  = trim($input['description'] ?? '');
$status       = $input['status'] ?? 'active';

if ($site_name === '' || $barangay === '' || $municipality === '' || $province === '') {
    json_response(false, 'Please fill in all required fields.');
}
if (too_long($site_name, 150) || too_long($barangay, 100) || too_long($municipality, 100) || too_long($province, 100)) {
    json_response(false, 'One of the text fields is too long (site name max 150, location fields max 100 characters).');
}
if (!is_valid_coordinates($latitude, $longitude)) {
    json_response(false, 'Please provide valid coordinates (latitude -90 to 90, longitude -180 to 180).');
}
if ($area !== null && $area !== '') {
    if (!is_numeric($area) || (float) $area < 0 || (float) $area > 999999.99) {
        json_response(false, 'Area must be a positive number of hectares.');
    }
    $area = round((float) $area, 2);
} else {
    $area = null;
}
if (!in_array($site_type, ['Coastal','Riverine','Upland','Urban'], true)) $site_type = 'Coastal';
if (!in_array($status, ['active','inactive'], true)) $status = 'active';

if ($action === 'create') {
    $stmt = $pdo->prepare("INSERT INTO planting_sites (site_name, barangay, municipality, province, latitude, longitude, area_hectares, site_type, description, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$site_name, $barangay, $municipality, $province, (float) $latitude, (float) $longitude, $area, $site_type, $description ?: null, $_SESSION['user_id']]);
    log_activity($pdo, $_SESSION['user_id'], 'site_create', "Created planting site: $site_name");
    json_response(true, 'Planting site created successfully.');
} else {
    $id = (int) ($input['site_id'] ?? 0);
    if (!$id) json_response(false, 'Invalid site.');
    $exists = $pdo->prepare("SELECT 1 FROM planting_sites WHERE site_id = ?");
    $exists->execute([$id]);
    if (!$exists->fetch()) json_response(false, 'Planting site not found.');
    $stmt = $pdo->prepare("UPDATE planting_sites SET site_name=?, barangay=?, municipality=?, province=?, latitude=?, longitude=?, area_hectares=?, site_type=?, description=?, status=? WHERE site_id=?");
    $stmt->execute([$site_name, $barangay, $municipality, $province, (float) $latitude, (float) $longitude, $area, $site_type, $description ?: null, $status, $id]);
    log_activity($pdo, $_SESSION['user_id'], 'site_update', "Updated planting site #$id");
    json_response(true, 'Planting site updated successfully.');
}
