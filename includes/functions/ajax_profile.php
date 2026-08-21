<?php
require_once __DIR__ . '/../bootstrap.php';
header('Content-Type: application/json');

if (!is_logged_in()) json_response(false, 'Unauthorized.');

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

    $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")->execute([password_hash($new, PASSWORD_BCRYPT), $user_id]);
    log_activity($pdo, $user_id, 'password_change', 'Changed account password.');
    json_response(true, 'Password updated successfully.');
}

if ($action === 'upload_photo') {
    if (empty($_FILES['profile_picture']['name'])) json_response(false, 'No file uploaded.');
    $error = null;
    $path = handle_upload($_FILES['profile_picture'], 'profiles', $error);
    if ($path === false) json_response(false, $error ?: 'Upload failed.');
    $pdo->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?")->execute([$path, $user_id]);
    $_SESSION['user_photo'] = $path;
    json_response(true, 'Profile picture updated.', ['path' => UPLOAD_URL . $path]);
}

json_response(false, 'Invalid action.');
