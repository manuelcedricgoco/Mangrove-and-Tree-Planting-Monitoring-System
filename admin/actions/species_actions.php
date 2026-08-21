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
        $pdo->prepare("DELETE FROM tree_species WHERE species_id = ?")->execute([$id]);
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
    if (!in_array($category, ['Mangrove','Upland Tree','Fruit Tree','Other'], true)) $category = 'Mangrove';

    $stmt = $pdo->prepare("INSERT INTO tree_species (common_name, scientific_name, category, description) VALUES (?,?,?,?)");
    $stmt->execute([$common_name, $scientific_name, $category, $description ?: null]);
    json_response(true, 'Tree species added.');
}

json_response(false, 'Invalid action.');
