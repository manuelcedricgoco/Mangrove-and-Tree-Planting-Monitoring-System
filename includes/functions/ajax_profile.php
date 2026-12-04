<?php
require_once __DIR__ . '/../bootstrap.php';
header('Content-Type: application/json');

require_login();

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

csrf_verify_or_die($input['csrf_token'] ?? null);
$action = $input['action'] ?? '';
$user_id = $_SESSION['user_id'];

if ($action === 'update_profile') {
    $first_name   = trim($input['first_name'] ?? '');
    $last_name    = trim($input['last_name'] ?? '');
    $email        = trim($input['email'] ?? '');
    $phone_number = trim($input['phone_number'] ?? '');

    if ($first_name === '' || $last_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone_number === '') {
        json_response(false, 'Please provide valid profile details.');
    }
    if (too_long($first_name, 60) || too_long($last_name, 60) || too_long($email, 150)) {
        json_response(false, 'Name or email is too long.');
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone_number)) {
        json_response(false, 'Please provide a valid phone number.');
    }
    $dupe = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $dupe->execute([$email, $user_id]);
    if ($dupe->fetch()) json_response(false, 'That email is already used by another account.');

    $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone_number=? WHERE user_id=?");
    $stmt->execute([$first_name, $last_name, $email, $phone_number, $user_id]);
    $_SESSION['user_name'] = "$first_name $last_name";
    $_SESSION['user_email'] = $email;
    log_activity($pdo, $user_id, 'profile_update', 'Updated profile information.');
    json_response(true, 'Profile updated successfully.');
}

if ($action === 'change_password') {
    $current = $input['current_password'] ?? '';
    $new     = $input['new_password'] ?? '';
    $confirm = $input['confirm_password'] ?? '';

    if (strlen($new) < 8) json_response(false, 'New password must be at least 8 characters.');
    if ($new !== $confirm) json_response(false, 'New password and confirmation do not match.');

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current, $row['password_hash'])) json_response(false, 'Current password is incorrect.');

    if (password_verify($new, $row['password_hash'])) json_response(false, 'New password must be different from the current password.');
    $pdo->prepare("UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE user_id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $user_id]);
    session_regenerate_id(true);
    log_activity($pdo, $user_id, 'password_change', 'Changed account password.');
    json_response(true, 'Password updated successfully.');
}

if ($action === 'upload_photo') {
    if (empty($_FILES['profile_picture']['name'])) json_response(false, 'No file uploaded.');
    $old = $pdo->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $old->execute([$user_id]);
    $old_path = $old->fetchColumn();
    $error = null;
    $path = handle_upload($_FILES['profile_picture'], 'profiles', $error);
    if ($path === false) json_response(false, $error ?: 'Upload failed.');
    $pdo->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?")->execute([$path, $user_id]);
    $_SESSION['user_photo'] = $path;
    // Remove the replaced photo so old personal images don't pile up on disk.
    if ($old_path && preg_match('#^profiles/[a-f0-9]{32}\.(jpg|png|webp)$#', $old_path)) {
        @unlink(UPLOAD_PATH . $old_path);
    }
    json_response(true, 'Profile picture updated.', ['path' => UPLOAD_URL . $path]);
}

json_response(false, 'Invalid action.');
