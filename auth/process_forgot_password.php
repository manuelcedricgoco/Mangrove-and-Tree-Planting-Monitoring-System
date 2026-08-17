<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Validate CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security validation failed']);
    exit;
}

$email = trim($_POST['email'] ?? '');

// Validation
if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email address is required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Layer 9 — rate limiting: stop an attacker from spamming someone's
// inbox with reset emails, and cap per-IP request volume.
rate_limit_or_die($pdo, 'forgot_password', 3, 600, 900, $email);

try {
    // Check if user exists
    $stmt = $pdo->prepare('SELECT user_id, first_name, email FROM users WHERE email = ? AND status IN ("active", "pending")');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        // For security, don't reveal if email exists
        echo json_encode([
            'success' => true,
            'message' => 'If an account exists with this email, you\'ll receive a password reset link shortly.'
        ]);
        exit;
    }

    // Generate reset token
    $reset_token = bin2hex(random_bytes(32));
    $reset_token_hash = hash('sha256', $reset_token);
    $reset_token_expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour expiry

    // Store reset token
    $stmt = $pdo->prepare('UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE user_id = ?');
    $stmt->execute([$reset_token_hash, $reset_token_expires, $user['user_id']]);

    // Create reset link
    $reset_link = BASE_URL . '/auth/reset_password.php?token=' . $reset_token . '&email=' . urlencode($email);

    // Send email (using PHP mail or a service)
    $to = $email;
    $subject = APP_SHORT_NAME . ' - Password Reset Request';
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; background: #f8fafc; border-radius: 8px;'>
            <div style='text-align: center; margin-bottom: 30px;'>
                <h1 style='color: #10b981; margin: 0;'>🌿 " . APP_SHORT_NAME . "</h1>
            </div>
            <h2 style='color: #0f172a;'>Password Reset Request</h2>
            <p>Hello " . htmlspecialchars($user['first_name']) . ",</p>
            <p>We received a request to reset your password. If you didn't make this request, you can safely ignore this email.</p>
            <p>To reset your password, click the button below:</p>
            <div style='text-align: center; margin: 30px 0;'>
                <a href='" . htmlspecialchars($reset_link) . "' style='background-color: #10b981; color: white; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;'>Reset Password</a>
            </div>
            <p style='font-size: 12px; color: #64748b;'>Or copy this link: <br><span style='word-break: break-all;'>" . htmlspecialchars($reset_link) . "</span></p>
            <p style='font-size: 12px; color: #64748b;'><strong>This link will expire in 1 hour for security purposes.</strong></p>
            <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 30px 0;'>
            <p style='font-size: 12px; color: #64748b;'>If you have any questions, contact our support team.</p>
            <p style='font-size: 12px; color: #64748b;'>© " . date('Y') . " " . APP_SHORT_NAME . ". All rights reserved.</p>
        </div>
    </body>
    </html>
    ";

    $smtpHost = defined('MAIL_HOST') ? MAIL_HOST : (getenv('MAIL_HOST') ?: 'smtp.gmail.com');
    $smtpUsername = defined('MAIL_USERNAME') ? MAIL_USERNAME : (getenv('MAIL_USERNAME') ?: '');
    $smtpPassword = defined('MAIL_PASSWORD') ? MAIL_PASSWORD : (getenv('MAIL_PASSWORD') ?: '');
    $smtpPort = defined('MAIL_PORT') ? (int) MAIL_PORT : ((int) (getenv('MAIL_PORT') ?: 587));
    $smtpEncryption = defined('MAIL_ENCRYPTION') ? MAIL_ENCRYPTION : (getenv('MAIL_ENCRYPTION') ?: PHPMailer::ENCRYPTION_STARTTLS);
    $fromEmail = defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : (getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com');

    if (empty($smtpUsername) || empty($smtpPassword)) {
        error_log('SMTP credentials not configured for password reset emails.');
        echo json_encode([
            'success' => false,
            'message' => 'Email delivery is not configured yet. Please configure SMTP settings first.'
        ]);
        exit;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->SMTPSecure = $smtpEncryption;
        $mail->Port = $smtpPort;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($fromEmail, APP_SHORT_NAME);
        $mail->addAddress($email, $user['first_name'] ?: 'User');
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $message;
        $mail->AltBody = strip_tags($message);
        $mail->send();
    } catch (Exception $e) {
        error_log('SMTP password reset failed: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Email delivery failed. Please check your SMTP configuration.'
        ]);
        exit;
    }

    // Log the action
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([
        null,
        'password_reset_requested',
        'Password reset requested for email: ' . $email
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'If an account exists with this email, you\'ll receive a password reset link shortly.'
    ]);

} catch (Exception $e) {
    error_log('Forgot password error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ]);
}
?>
