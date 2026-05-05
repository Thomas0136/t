<?php
// ============================================================
// config.php — Database & App Configuration
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio_db');
define('DB_USER', 'root');          // ← change to your DB user
define('DB_PASS', '');              // ← change to your DB password
define('DB_CHARSET', 'utf8mb4');

define('SITE_URL', 'http://localhost/portfolio_db');  // ← change to your domain
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50 MB
define('ALLOWED_IMAGES', ['jpg','jpeg','png','gif','webp','svg']);
define('ALLOWED_VIDEOS', ['mp4','webm','mov','avi']);
define('SESSION_LIFETIME', 3600 * 8); // 8 hours
define('SITE_NAME', 'CreativeStudio');

// ── PDO Singleton ──────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed.']));
        }
    }
    return $pdo;
}

// ── Secure Session ─────────────────────────────────────────
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,   // set true on HTTPS
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

// ── Auth Check ─────────────────────────────────────────────
function requireAdmin(): void {
    startSecureSession();
    if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_token'])) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
    // Validate session token in DB
    $db  = getDB();
    $stmt = $db->prepare('SELECT id FROM admin_sessions WHERE session_token = ? AND admin_id = ? AND expires_at > NOW()');
    $stmt->execute([$_SESSION['admin_token'], $_SESSION['admin_id']]);
    if (!$stmt->fetch()) {
        session_destroy();
        header('Location: ' . SITE_URL . '/admin/login.php?expired=1');
        exit;
    }
}

// ── CSRF ───────────────────────────────────────────────────
function csrfToken(): string {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    startSecureSession();
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Sanitize ───────────────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

// ── JSON Response ──────────────────────────────────────────
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ── Safe File Upload ───────────────────────────────────────
function handleUpload(array $file, string $subdir = 'images'): array {
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $type = in_array($ext, ALLOWED_IMAGES) ? 'image' : (in_array($ext, ALLOWED_VIDEOS) ? 'video' : null);

    if (!$type) return ['error' => 'File type not allowed.'];
    if ($file['size'] > MAX_FILE_SIZE) return ['error' => 'File too large (max 50 MB).'];
    if ($file['error'] !== UPLOAD_ERR_OK) return ['error' => 'Upload error.'];

    $dir = UPLOAD_DIR . $subdir . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $newName = uniqid('media_', true) . '.' . $ext;
    $dest    = $dir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['error' => 'Failed to save file.'];
    }
    return [
        'path'  => $subdir . '/' . $newName,
        'type'  => $type,
        'size'  => $file['size'],
        'name'  => $file['name'],
    ];
}
