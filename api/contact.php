<?php
// api/contact.php — Contact form handler
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

// Rate limiting by IP (simple)
startSecureSession();
$ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$key = 'contact_last_' . md5($ip);
if (!empty($_SESSION[$key]) && time() - $_SESSION[$key] < 60) {
    jsonResponse(['error' => 'Please wait before sending another message.'], 429);
}
$_SESSION[$key] = time();

// Validate
$name    = clean($body['name']    ?? '');
$email   = filter_var(trim($body['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$subject = clean($body['subject'] ?? '');
$message = clean($body['message'] ?? '');

if (!$name || strlen($name) < 2)         jsonResponse(['error' => 'Name is required.'], 422);
if (!$email)                             jsonResponse(['error' => 'Valid email is required.'], 422);
if (!$message || strlen($message) < 10) jsonResponse(['error' => 'Message is too short.'], 422);

$db = getDB();
$stmt = $db->prepare('INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)');
$stmt->execute([$name, $email, $subject, $message]);

jsonResponse(['success' => true, 'message' => 'Message received! We\'ll be in touch soon.']);
