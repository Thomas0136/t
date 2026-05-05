<?php
// api/projects.php — Public projects endpoint
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../config.php';

$db = getDB();

// Optional filters
$category = isset($_GET['category']) ? clean($_GET['category']) : '';
$page     = max(1, (int)($_GET['page'] ?? 1));
$limit    = min(50, (int)($_GET['limit'] ?? 50));
$offset   = ($page - 1) * $limit;

// Build query
$where  = ['p.is_published = 1'];
$params = [];
if ($category && $category !== 'all') {
    $where[]  = 'c.slug = ?';
    $params[] = $category;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$sql = "
    SELECT
        p.id, p.title, p.description, p.client_name, p.project_date,
        p.tags, p.is_featured, p.view_count, p.created_at,
        c.name AS category, c.slug AS category_slug
    FROM projects p
    LEFT JOIN categories c ON p.category_id = c.id
    $whereSql
    ORDER BY p.is_featured DESC, p.created_at DESC
    LIMIT $limit OFFSET $offset
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Attach media to each project
foreach ($projects as &$proj) {
    $mStmt = $db->prepare('SELECT media_type AS type, file_path AS path, is_primary, sort_order FROM project_media WHERE project_id = ? ORDER BY is_primary DESC, sort_order ASC');
    $mStmt->execute([$proj['id']]);
    $proj['media'] = $mStmt->fetchAll();
}
unset($proj);

// Count total
$countStmt = $db->prepare("SELECT COUNT(*) FROM projects p LEFT JOIN categories c ON p.category_id = c.id $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

jsonResponse([
    'projects'   => $projects,
    'total'      => $total,
    'page'       => $page,
    'per_page'   => $limit,
    'total_pages'=> ceil($total / $limit),
]);
