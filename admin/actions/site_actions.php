<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = $input['action'] ?? '';

if ($action === 'delete') {
    $id = (int) ($input['site_id'] ?? 0);
    if (!$id) json_response(false, 'Invalid site.');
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

if ($site_name === '' || $barangay === '' || $municipality === '' || $province === '' || !is_numeric($latitude) || !is_numeric($longitude)) {
    json_response(false, 'Please fill in all required fields with valid coordinates.');
}
if (!in_array($site_type, ['Coastal','Riverine','Upland','Urban'], true)) $site_type = 'Coastal';

if ($action === 'create') {
    $stmt = $pdo->prepare("INSERT INTO planting_sites (site_name, barangay, municipality, province, latitude, longitude, area_hectares, site_type, description, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$site_name, $barangay, $municipality, $province, $latitude, $longitude, $area ?: null, $site_type, $description, $_SESSION['user_id']]);
    log_activity($pdo, $_SESSION['user_id'], 'site_create', "Created planting site: $site_name");
    json_response(true, 'Planting site created successfully.');
} else {
    $id = (int) ($input['site_id'] ?? 0);
    if (!$id) json_response(false, 'Invalid site.');
    $stmt = $pdo->prepare("UPDATE planting_sites SET site_name=?, barangay=?, municipality=?, province=?, latitude=?, longitude=?, area_hectares=?, site_type=?, description=? WHERE site_id=?");
    $stmt->execute([$site_name, $barangay, $municipality, $province, $latitude, $longitude, $area ?: null, $site_type, $description, $id]);
    log_activity($pdo, $_SESSION['user_id'], 'site_update', "Updated planting site #$id");
    json_response(true, 'Planting site updated successfully.');
}
