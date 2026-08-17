<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    log_activity($pdo, $_SESSION['user_id'], 'logout', 'User logged out.');
}
logout_user();
redirect('/auth/login.php');
