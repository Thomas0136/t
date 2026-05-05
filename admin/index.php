<?php
require_once __DIR__ . '/../config.php';
startSecureSession();

// If already logged in, go to dashboard
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// If no access key provided, show 404 or redirect away
$key = $_GET['key'] ?? '';
if (empty($key)) {
    // Show 404 page
    http_response_code(404);
    echo "404 Not Found";
    exit;
}

// Forward to access.php with the key
header('Location: access.php?key=' . urlencode($key));
exit;
?>
