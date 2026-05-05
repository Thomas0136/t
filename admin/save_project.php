<?php
// admin/save_project.php — Save new project with media
require_once __DIR__ . '/../config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Invalid request.'], 405);
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    jsonResponse(['error' => 'CSRF validation failed.'], 403);
}

$title       = clean($_POST['title'] ?? '');
$description = clean($_POST['description'] ?? '');
$client      = clean($_POST['client_name'] ?? '');
$categoryId  = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
$tags        = clean($_POST['tags'] ?? '');
$date        = $_POST['project_date'] ?: null;
$featured    = isset($_POST['is_featured']) ? 1 : 0;
$published   = isset($_POST['is_published']) ? 1 : 0;

if (!$title) jsonResponse(['error' => 'Title is required.'], 422);

$db = getDB();

// Insert project
$stmt = $db->prepare('
    INSERT INTO projects (title, description, client_name, category_id, tags, project_date, is_featured, is_published)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
');
$stmt->execute([$title, $description, $client, $categoryId, $tags, $date, $featured, $published]);
$projectId = (int)$db->lastInsertId();

// Handle media uploads
$mediaFiles = $_FILES['media'] ?? [];
$errors     = [];

if (!empty($mediaFiles['name'][0])) {
    $count = count($mediaFiles['name']);
    for ($i = 0; $i < $count; $i++) {
        if ($mediaFiles['error'][$i] !== UPLOAD_ERR_OK) continue;
        $file = [
            'name'     => $mediaFiles['name'][$i],
            'type'     => $mediaFiles['type'][$i],
            'tmp_name' => $mediaFiles['tmp_name'][$i],
            'error'    => $mediaFiles['error'][$i],
            'size'     => $mediaFiles['size'][$i],
        ];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $type = in_array($ext, ALLOWED_IMAGES) ? 'image' : (in_array($ext, ALLOWED_VIDEOS) ? 'video' : null);
        if (!$type) { $errors[] = "Skipped {$file['name']}: unsupported type."; continue; }
        if ($file['size'] > MAX_FILE_SIZE) { $errors[] = "Skipped {$file['name']}: file too large."; continue; }

        $dir     = UPLOAD_DIR . ($type === 'video' ? 'videos' : 'images') . '/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $newName = uniqid('media_', true) . '.' . $ext;
        $dest    = $dir . $newName;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $isPrimary = ($i === 0) ? 1 : 0;
            $path      = ($type === 'video' ? 'videos/' : 'images/') . $newName;
            $db->prepare('INSERT INTO project_media (project_id, media_type, file_path, file_name, file_size, is_primary, sort_order) VALUES (?,?,?,?,?,?,?)')->execute([$projectId, $type, $path, $file['name'], $file['size'], $isPrimary, $i]);
        } else {
            $errors[] = "Failed to save {$file['name']}.";
        }
    }
}

jsonResponse(['success' => true, 'project_id' => $projectId, 'errors' => $errors]);
