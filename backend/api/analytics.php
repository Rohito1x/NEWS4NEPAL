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

$config = require __DIR__ . '/../config/app.php';
Database::init($config['database']);

$period = isset($_GET['period']) ? (int)$_GET['period'] : 7;

try {
    $db = Database::getConnection();

    $pageViews = 0;
    $totalArticles = 0;
    $totalComments = 0;
    $topArticles = [];
    $dailyViews = [];

    $viewsStmt = $db->query("SELECT COALESCE(SUM(views), 0) FROM news");
    $pageViews = (int)$viewsStmt->fetchColumn();

    $artStmt = $db->query("SELECT COUNT(*) FROM news WHERE status = 'published'");
    $totalArticles = (int)$artStmt->fetchColumn();

    $commentStmt = $db->query("SELECT COUNT(*) FROM comments WHERE status = 'approved'");
    $totalComments = (int)$commentStmt->fetchColumn();

    $topStmt = $db->query("
        SELECT n.title, n.slug, n.views, n.published_at,
               COALESCE(u.full_name, u.username) as author_name
        FROM news n
        LEFT JOIN users u ON n.author_id = u.id
        WHERE n.status = 'published'
        ORDER BY n.views DESC
        LIMIT 10
    ");
    $topArticles = $topStmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => [
            'page_views' => $pageViews,
            'total_articles' => $totalArticles,
            'total_comments' => $totalComments,
            'top_articles' => $topArticles,
            'period' => $period,
        ],
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
    error_log('API analytics error: ' . $e->getMessage());
}
