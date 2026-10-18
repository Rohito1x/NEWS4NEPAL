<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../include/content_store.php';

$config = require __DIR__ . '/../config/app.php';
Database::init($config['database']);

try {
    $db = Database::getConnection();

    $parentId = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : null;

    if ($parentId) {
        $stmt = $db->prepare("
            SELECT c.*, (SELECT COUNT(*) FROM news n WHERE n.category_id = c.id AND n.status = 'published') as article_count
            FROM categories c
            WHERE c.parent_id = :pid AND c.is_active = 1
            ORDER BY c.sort_order ASC, c.name ASC
        ");
        $stmt->execute([':pid' => $parentId]);
        $categories = $stmt->fetchAll();
        echo json_encode(['success' => true, 'categories' => $categories]);
        exit;
    }

    $stmt = $db->query("
        SELECT c.*, (SELECT COUNT(*) FROM news n WHERE n.category_id = c.id AND n.status = 'published') as article_count
        FROM categories c
        WHERE c.is_active = 1
        ORDER BY c.sort_order ASC, c.name ASC
    ");
    $categories = $stmt->fetchAll();

    if (empty($categories)) {
        $cats = ContentStore::getCategoriesJson();
        echo json_encode(['success' => true, 'data' => $cats]);
    } else {
        echo json_encode(['success' => true, 'data' => $categories]);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
    error_log('API categories error: ' . $e->getMessage());
}
