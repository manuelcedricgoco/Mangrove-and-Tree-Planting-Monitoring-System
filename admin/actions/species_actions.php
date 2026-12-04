<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$action = $input['action'] ?? '';

if ($action === 'delete') {
    $id = (int) ($input['species_id'] ?? 0);
    if (!$id) json_response(false, 'Invalid species.');
    try {
        $del = $pdo->prepare("DELETE FROM tree_species WHERE species_id = ?");
        $del->execute([$id]);
        if ($del->rowCount() === 0) json_response(false, 'Species not found.');
        log_activity($pdo, $_SESSION['user_id'], 'species_delete', "Deleted species #$id");
        json_response(true, 'Species deleted.');
    } catch (PDOException $e) {
        json_response(false, 'Cannot delete: species is referenced by existing planting records.');
    }
}

if ($action === 'create') {
    $common_name     = trim($input['common_name'] ?? '');
    $scientific_name = trim($input['scientific_name'] ?? '');
    $category        = $input['category'] ?? 'Mangrove';
    $description     = trim($input['description'] ?? '');
    if ($common_name === '' || $scientific_name === '') json_response(false, 'Please provide both common and scientific names.');
    if (too_long($common_name, 100) || too_long($scientific_name, 150)) json_response(false, 'Name is too long (common max 100, scientific max 150 characters).');
    $dupe = $pdo->prepare("SELECT 1 FROM tree_species WHERE LOWER(scientific_name) = LOWER(?) LIMIT 1");
    $dupe->execute([$scientific_name]);
    if ($dupe->fetch()) json_response(false, 'A species with this scientific name already exists.');
    if (!in_array($category, ['Mangrove','Upland Tree','Fruit Tree','Other'], true)) $category = 'Mangrove';

    $stmt = $pdo->prepare("INSERT INTO tree_species (common_name, scientific_name, category, description) VALUES (?,?,?,?)");
    $stmt->execute([$common_name, $scientific_name, $category, $description ?: null]);
    log_activity($pdo, $_SESSION['user_id'], 'species_create', "Added species: $common_name");
    json_response(true, 'Tree species added.');
}

json_response(false, 'Invalid action.');
