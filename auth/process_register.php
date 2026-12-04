<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.');
}
csrf_verify_or_die();

// Layer 9 — rate limiting: cap registration submissions per IP
// to stop automated/spam account creation.
rate_limit_or_die($pdo, 'register', 5, 600, 600);

// ---- Collect & sanitize ----
$role          = $_POST['role'] ?? '';
$first_name    = trim($_POST['first_name'] ?? '');
$middle_name   = trim($_POST['middle_name'] ?? '');
$last_name     = trim($_POST['last_name'] ?? '');
$birthdate     = trim($_POST['birthdate'] ?? '');
$gender        = trim($_POST['gender'] ?? '');
$address       = trim($_POST['address'] ?? '');
$barangay      = trim($_POST['barangay'] ?? '');
$municipality  = trim($_POST['municipality'] ?? '');
$province      = trim($_POST['province'] ?? '');
$phone_number  = trim($_POST['phone_number'] ?? '');
$email         = trim($_POST['email'] ?? '');
$password      = $_POST['password'] ?? '';
$confirm       = $_POST['confirm_password'] ?? '';

// ---- Validation ----
$errors = [];

// SECURITY: 'admin' is intentionally excluded. Public registration must never
// be able to create an administrator account — admins are created only by an
// existing admin (via a future secure admin-management flow) or a controlled
// installation step. Never trust a client-submitted role beyond this allowlist.
if (!in_array($role, ['volunteer', 'citizen'], true)) {
    $errors[] = 'Invalid role selected.';
}
foreach (['first_name' => $first_name, 'last_name' => $last_name, 'birthdate' => $birthdate, 'gender' => $gender,
          'address' => $address, 'barangay' => $barangay, 'municipality' => $municipality, 'province' => $province,
          'phone_number' => $phone_number, 'email' => $email] as $field => $value) {
    if ($value === '') $errors[] = "The field '$field' is required.";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters long.';
}
if ($password !== $confirm) {
    $errors[] = 'Password and confirmation do not match.';
}
if ($birthdate !== '' && !is_valid_date($birthdate)) {
    $errors[] = 'Please provide a valid birthdate.';
} elseif ($birthdate !== '' && $birthdate > date('Y-m-d')) {
    $errors[] = 'Birthdate cannot be in the future.';
}
if ($gender !== '' && !in_array($gender, ['Male', 'Female', 'Other'], true)) {
    $errors[] = 'Please select a valid gender.';
}
foreach (['first_name' => [$first_name, 60], 'middle_name' => [$middle_name, 60], 'last_name' => [$last_name, 60],
          'address' => [$address, 255], 'barangay' => [$barangay, 100], 'municipality' => [$municipality, 100],
          'province' => [$province, 100], 'email' => [$email, 150]] as $field => [$value, $max]) {
    if (too_long($value, $max)) $errors[] = "The field '$field' must be $max characters or fewer.";
}
if (strlen($password) > 72) {
    $errors[] = 'Password must be 72 characters or fewer.';
}
if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone_number)) {
    $errors[] = 'Please provide a valid phone number.';
}

if (!empty($errors)) {
    json_response(false, implode(' ', $errors));
}

// ---- Duplicate email check ----
$check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
$check->execute([$email]);
if ($check->fetch()) {
    json_response(false, 'An account with this email already exists.');
}

// ---- Profile picture upload (optional) ----
$photo_path = null;
if (!empty($_FILES['profile_picture']['name'])) {
    $upload_error = null;
    $result = handle_upload($_FILES['profile_picture'], 'profiles', $upload_error);
    if ($result === false && $upload_error) {
        json_response(false, $upload_error);
    }
    $photo_path = $result ?: null;
}

// ---- Insert ----
try {
    $stmt = $pdo->prepare("INSERT INTO users
        (first_name, middle_name, last_name, birthdate, gender, address, barangay, municipality, province, phone_number, email, password_hash, role, profile_picture, status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $first_name, $middle_name ?: null, $last_name, $birthdate, $gender,
        $address, $barangay, $municipality, $province, $phone_number,
        $email, password_hash($password, PASSWORD_DEFAULT), $role, $photo_path, 'pending',
    ]);
    $new_id = (int) $pdo->lastInsertId();
    log_activity($pdo, $new_id, 'register', "New $role account registered (pending admin approval).");

    // Notify all admins of new registration awaiting review
    $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type, link)
        SELECT user_id, 'New Registration Pending Approval', ?, 'info', '/admin/users.php?status=pending'
        FROM users WHERE role = 'admin' AND status = 'active'
    ")->execute(["$first_name $last_name registered as $role and is awaiting approval."]);

    json_response(true, 'Account created successfully! An administrator will review your registration before you can log in.', ['redirect' => BASE_URL . '/auth/login.php']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(false, 'Something went wrong while creating your account. Please try again.');
}
