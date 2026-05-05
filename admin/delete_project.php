<?php
// admin/delete_project.php
require_once __DIR__ . '/../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Invalid request.'], 405);
if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(['error' => 'CSRF failed.'], 403);

$id = (int)($_POST['id'] ?? 0);
if (!$id) jsonResponse(['error' => 'Invalid project ID.'], 422);

$db = getDB();

// Get media files to delete from disk
$media = $db->prepare('SELECT file_path FROM project_media WHERE project_id = ?');
$media->execute([$id]);
foreach ($media->fetchAll() as $m) {
    $path = UPLOAD_DIR . $m['file_path'];
    if (file_exists($path)) @unlink($path);
}

// Delete project (cascades to media)
$db->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);

jsonResponse(['success' => true]);
