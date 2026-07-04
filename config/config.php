<?php
// =============================================
// CampusP2P — Configuration
// =============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'campusp2p');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'CampusP2P');
define('SITE_URL', 'http://localhost/campusp2p');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');

// Google reCAPTCHA Configuration
// Get your keys from https://www.google.com/recaptcha/admin
define('RECAPTCHA_SITE_KEY', '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI'); // REPLACE with your site key
define('RECAPTCHA_SECRET_KEY', '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe'); // REPLACE with your secret key

define('POINTS_UPLOAD_MATERIAL', 20);
define('POINTS_SOLVE_DOUBT', 0); // no points for solving doubts anymore
define('POINTS_ANSWER_ACCEPTED', 5);

// PDO Connection
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Auth helpers
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/auth/login.php');
        exit;
    }
}

function getAutoAdvancedYear(array $user): int {
    if (empty($user['year']) || $user['role'] === 'faculty') {
        return (int) ($user['year'] ?? 0);
    }

    $createdAt = $user['created_at'] ?? date('Y-m-d H:i:s');
    $joinedYear = (int) date('Y', strtotime($createdAt));
    $currentYear = (int) date('Y');
    $elapsed = max(0, $currentYear - $joinedYear);

    if ($elapsed === 0) {
        return (int) $user['year'];
    }

    $baseYear = (int) $user['year'] - $elapsed;
    if ($baseYear < 1) $baseYear = 1;
    if ($baseYear > 4) $baseYear = 4;

    $nextYear = min(4, max(1, $baseYear + $elapsed));
    return $nextYear;
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;

        if ($user) {
            $newYear = getAutoAdvancedYear($user);
            if ($newYear && $newYear !== (int) $user['year']) {
                $updateStmt = $db->prepare("UPDATE users SET year = ?, updated_at = NOW() WHERE id = ?");
                $updateStmt->execute([$newYear, $user['id']]);
                $user['year'] = $newYear;
            }
        }
    }
    return $user;
}

function requireRole(string ...$roles): void {
    requireLogin();
    $user = currentUser();
    if (!in_array($user['role'], $roles)) {
        header('Location: ' . SITE_URL . '/dashboard.php');
        exit;
    }
}

function sanitize(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url, string $msg = '', string $type = 'info'): void {
    if ($msg) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
    }
    header("Location: $url");
    exit;
}

function flash(): string {
    if (!isset($_SESSION['flash'])) return '';
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return "<div class='alert alert-{$f['type']}'>" . sanitize($f['msg']) . "</div>";
}

function avatarLetter(string $name): string {
    return strtoupper(substr(trim($name), 0, 1)) ?: '?';
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    return floor($diff/86400) . 'd ago';
}

// Google reCAPTCHA Verification
function verifyCaptcha(string $token): bool {
    if (empty($token)) {
        return false;
    }
    
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => RECAPTCHA_SECRET_KEY,
        'response' => $token
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10
    ]);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response === false) {
        return false;
    }
    
    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] === true;
}

// Fallback local alphanumeric CAPTCHA (characters + numbers)
function generateCaptchaCode(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha_code'] = $code;
    return $code;
}

function validateCaptchaCode(string $input): bool {
    $stored = $_SESSION['captcha_code'] ?? '';
    unset($_SESSION['captcha_code']); // one-time use
    return $stored !== '' && strcasecmp(trim($input), $stored) === 0;
}
