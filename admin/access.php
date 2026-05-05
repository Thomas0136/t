<?php
require_once __DIR__ . '/../config.php';
startSecureSession();

// Already logged in, go to dashboard
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Secret admin access code (change this to something only you know)
// You can change this to any secret code you want
$SECRET_KEY = 'CS-Admin-2024-Secret';

$key = $_GET['key'] ?? '';
$error = '';

if (!empty($key)) {
    if ($key === $SECRET_KEY) {
        // Get the first admin from database
        $db = getDB();
        $admin = $db->query('SELECT id FROM admins ORDER BY created_at ASC LIMIT 1')->fetch();
        
        if ($admin) {
            // Create session token
            $token = bin2hex(random_bytes(48));
            $expires = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

            $db->prepare('INSERT INTO admin_sessions (session_token, admin_id, ip_address, user_agent, expires_at) VALUES (?,?,?,?,?)')->execute([$token, $admin['id'], $ip, $ua, $expires]);

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_token'] = $token;
            session_regenerate_id(true);

            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'No admin account found. Please create an admin account first.';
        }
    } else {
        $error = 'Invalid access code.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>System</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .container { margin: 2rem auto; max-width: 600px; }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($error): ?>
            <p style="color: red;"><strong>Error:</strong> <?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        
        <?php if (!empty($key) && $key === $SECRET_KEY): ?>
            <p style="color: green;">✓ Access granted. Redirecting...</p>
        <?php endif; ?>
    </div>
</body>
</html>
