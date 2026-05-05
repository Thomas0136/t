<?php
require_once __DIR__ . '/../config.php';
startSecureSession();

if (!empty($_SESSION['admin_token'])) {
    $db = getDB();
    $db->prepare('DELETE FROM admin_sessions WHERE session_token = ?')->execute([$_SESSION['admin_token']]);
}

session_destroy();
header('Location: login.php');
exit;
