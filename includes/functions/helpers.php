<?php
/**
 * General helper functions
 */

function clean(?string $value): string {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * JSON-encodes a value for safe embedding inside an HTML attribute
 * (e.g. data-site='...' or onclick="fn(...)"). Plain json_encode() does not
 * escape quotes for HTML, so a value containing ' or " could break out of
 * the attribute and inject script.
 */
function json_attr(mixed $value): string {
    return htmlspecialchars(json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
}

/** JSON for embedding inside a <script> block (escapes </script> and HTML-significant chars). */
function json_script(mixed $value): string {
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/** True if $value is a real calendar date in Y-m-d format. */
function is_valid_date(?string $value): bool {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

/** True if $value is a valid 24h time (H:i or H:i:s). */
function is_valid_time(?string $value): bool {
    return is_string($value) && (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value);
}

/** True if both values are numeric and within WGS84 latitude/longitude bounds. */
function is_valid_coordinates(mixed $lat, mixed $lng): bool {
    return is_numeric($lat) && is_numeric($lng)
        && (float) $lat >= -90 && (float) $lat <= 90
        && (float) $lng >= -180 && (float) $lng <= 180;
}

/** Multibyte-safe "longer than $max characters" check for user input. */
function too_long(?string $value, int $max): bool {
    return mb_strlen((string) $value) > $max;
}

/**
 * Turns a stored notification link (an app-relative path such as
 * "/volunteer/events.php") into a full URL, or null if it isn't a safe
 * internal path (prevents notifications being used as open redirects).
 */
function notification_url(?string $link): ?string {
    if (!$link || !preg_match('#^/(admin|volunteer|citizen)/[a-z_]+\.php(\?[A-Za-z0-9_=&\-]*)?$#', $link)) return null;
    return BASE_URL . $link;
}

function redirect(string $path): void {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function json_response(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

function log_activity(PDO $pdo, ?int $user_id, string $action, string $details = ''): void {
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)");
    $stmt->execute([$user_id, $action, $details, client_ip()]);
}

function push_notification(PDO $pdo, int $user_id, string $title, string $message, string $type = 'info', string $link = ''): void {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?,?,?,?,?)");
    $stmt->execute([$user_id, $title, $message, $type, $link]);
}

/**
 * Secure file upload handler.
 * Returns relative path on success, or false on failure (sets $error by reference).
 */
function handle_upload(array $file, string $subfolder, ?string &$error = null): string|false {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return false; // optional upload, nothing sent
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload error code: ' . $file['error'];
        return false;
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $error = 'File exceeds the 5MB size limit.';
        return false;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
        $error = 'Only JPG, PNG, or WEBP images are allowed.';
        return false;
    }
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destDir  = rtrim(UPLOAD_PATH, '/') . '/' . trim($subfolder, '/') . '/';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $destDir . $filename)) {
        $error = 'Failed to save the uploaded file.';
        return false;
    }
    return trim($subfolder, '/') . '/' . $filename;
}

function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}

function survival_color(float $rate): string {
    if ($rate >= 70) return 'green';
    if ($rate >= 40) return 'yellow';
    return 'red';
}

/**
 * ============================================================
 * LOGIN ACTIVITY / SECURITY TRACKING
 * ============================================================
 */

/**
 * Lightweight User-Agent parser — no external library required.
 * Returns ['device_type' => Desktop|Mobile|Tablet|Unknown, 'browser' => string, 'os' => string]
 */
function parse_user_agent(?string $ua): array {
    $ua = $ua ?? '';
    if ($ua === '') {
        return ['device_type' => 'Unknown', 'browser' => 'Unknown', 'os' => 'Unknown'];
    }

    // ---- Device type ----
    if (preg_match('/iPad|Android(?!.*Mobile)|Tablet|Kindle|Silk/i', $ua)) {
        $device_type = 'Tablet';
    } elseif (preg_match('/Mobi|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry/i', $ua)) {
        $device_type = 'Mobile';
    } elseif (preg_match('/Windows NT|Macintosh|X11|Linux/i', $ua)) {
        $device_type = 'Desktop';
    } else {
        $device_type = 'Unknown';
    }

    // ---- Operating system ----
    $os = 'Unknown';
    if (preg_match('/Windows NT 10\.0/i', $ua)) $os = 'Windows 10/11';
    elseif (preg_match('/Windows NT 6\.3/i', $ua)) $os = 'Windows 8.1';
    elseif (preg_match('/Windows NT/i', $ua)) $os = 'Windows';
    elseif (preg_match('/iPhone OS ([\d_]+)/i', $ua, $m)) $os = 'iOS ' . str_replace('_', '.', $m[1]);
    elseif (preg_match('/CPU OS ([\d_]+)/i', $ua, $m)) $os = 'iPadOS ' . str_replace('_', '.', $m[1]);
    elseif (preg_match('/Android ([\d.]+)/i', $ua, $m)) $os = 'Android ' . $m[1];
    elseif (preg_match('/Mac OS X ([\d_]+)/i', $ua, $m)) $os = 'macOS ' . str_replace('_', '.', $m[1]);
    elseif (preg_match('/Linux/i', $ua)) $os = 'Linux';

    // ---- Browser ----
    $browser = 'Unknown';
    if (preg_match('/Edg\/([\d.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
    elseif (preg_match('/OPR\/([\d.]+)/i', $ua, $m)) $browser = 'Opera ' . $m[1];
    elseif (preg_match('/CriOS\/([\d.]+)/i', $ua, $m)) $browser = 'Chrome (iOS) ' . $m[1];
    elseif (preg_match('/FxiOS\/([\d.]+)/i', $ua, $m)) $browser = 'Firefox (iOS) ' . $m[1];
    elseif (preg_match('/Chrome\/([\d.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
    elseif (preg_match('/Firefox\/([\d.]+)/i', $ua, $m)) $browser = 'Firefox ' . $m[1];
    elseif (preg_match('/Version\/([\d.]+).*Safari/i', $ua, $m)) $browser = 'Safari ' . $m[1];
    elseif (preg_match('/MSIE ([\d.]+)/i', $ua, $m) || preg_match('/Trident.*rv:([\d.]+)/i', $ua, $m)) $browser = 'Internet Explorer ' . $m[1];

    return ['device_type' => $device_type, 'browser' => $browser, 'os' => $os];
}

/**
 * Best-effort approximate location lookup from an IP address.
 * Returns null quietly on any failure (never blocks login flow).
 * Private/local IPs are labeled instead of looked up externally.
 */
function get_ip_location(?string $ip): ?string {
    if (empty($ip)) return null;
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return 'Local / Private Network';
    }
    try {
        $context = stream_context_create(['http' => ['timeout' => 2], 'ssl' => ['timeout' => 2]]);
        $resp = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,city,regionName,country", false, $context);
        if ($resp === false) return null;
        $data = json_decode($resp, true);
        if (!is_array($data) || ($data['status'] ?? '') !== 'success') return null;
        $parts = array_filter([$data['city'] ?? '', $data['regionName'] ?? '', $data['country'] ?? '']);
        return $parts ? implode(', ', $parts) : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Records a login attempt (successful or failed) into login_activity,
 * with device/browser/OS parsing, approximate location lookup, and
 * automatic suspicious-activity flagging. Never stores the password.
 *
 * @param PDO      $pdo
 * @param int|null $user_id          Null when the email didn't match any account.
 * @param string   $email_attempted  Email used in the attempt.
 * @param string   $status           'success' or 'failed'
 * @param string|null $failure_reason  e.g. 'Invalid password', 'Account suspended'
 */
function record_login_activity(PDO $pdo, ?int $user_id, string $email_attempted, string $status, ?string $failure_reason = null): void {
    $ip = client_ip();
    $ua_string = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $parsed = parse_user_agent($ua_string);
    $location = get_ip_location($ip);

    $is_suspicious = 0;
    $reasons = [];

    // 1) Brute-force pattern: 5+ failed attempts for this email within the last 15 minutes.
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_activity WHERE email_attempted = ? AND status = 'failed' AND created_at >= (NOW() - INTERVAL 15 MINUTE)");
    $stmt->execute([$email_attempted]);
    $recent_failed = (int) $stmt->fetchColumn();
    if ($status === 'failed' && ($recent_failed + 1) >= 5) {
        $is_suspicious = 1;
        $reasons[] = 'Repeated failed login attempts (possible password-guessing)';
    }

    // 2) New/unfamiliar IP or device for an otherwise-successful login.
    if ($status === 'success' && $user_id) {
        $prior = $pdo->prepare("SELECT COUNT(*) FROM login_activity WHERE user_id = ? AND status = 'success'");
        $prior->execute([$user_id]);
        $has_history = (int) $prior->fetchColumn() > 0;

        if ($has_history && $ip) {
            $ip_seen = $pdo->prepare("SELECT COUNT(*) FROM login_activity WHERE user_id = ? AND status = 'success' AND ip_address = ?");
            $ip_seen->execute([$user_id, $ip]);
            if ((int) $ip_seen->fetchColumn() === 0) {
                $is_suspicious = 1;
                $reasons[] = 'Login from a new/unfamiliar IP address';
            }
        }
        if ($has_history) {
            $dev_seen = $pdo->prepare("SELECT COUNT(*) FROM login_activity WHERE user_id = ? AND status = 'success' AND browser = ? AND operating_system = ?");
            $dev_seen->execute([$user_id, $parsed['browser'], $parsed['os']]);
            if ((int) $dev_seen->fetchColumn() === 0) {
                $is_suspicious = 1;
                $reasons[] = 'Login from a new/unfamiliar device or browser';
            }
        }
    }

    $stmt = $pdo->prepare("INSERT INTO login_activity
        (user_id, email_attempted, status, failure_reason, ip_address, user_agent, device_type, browser, operating_system, approx_location, is_suspicious, suspicious_reason)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $user_id,
        $email_attempted,
        $status,
        $failure_reason,
        $ip,
        mb_substr($ua_string, 0, 255),
        $parsed['device_type'],
        $parsed['browser'],
        $parsed['os'],
        $location,
        $is_suspicious,
        $reasons ? implode('; ', $reasons) : null,
    ]);
}

function paginate(int $total_rows, int $per_page, int $current_page): array {
    $total_pages  = max(1, (int) ceil($total_rows / $per_page));
    $current_page = max(1, min($current_page, $total_pages));
    $offset       = ($current_page - 1) * $per_page;
    return compact('total_pages', 'current_page', 'offset');
}

/**
 * Great-circle distance between two lat/lon points, in kilometers.
 * Used to validate that a submitted planting record's GPS position is
 * actually near the planting site it claims to be at.
 */
function gps_distance_km(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $earth_radius_km = 6371.0;
    $d_lat = deg2rad($lat2 - $lat1);
    $d_lon = deg2rad($lon2 - $lon1);
    $a = sin($d_lat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($d_lon / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earth_radius_km * $c;
}
