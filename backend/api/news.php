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

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
$offset = max(0, (int)($_GET['offset'] ?? 0));

// Helper: load settings map
function getSettingsMap($db) {
    static $cached = null;
    if ($cached !== null) return $cached;
    $map = [];
    try {
        $stmt = $db->query("SELECT `key`, `value` FROM settings");
        while ($row = $stmt->fetch()) {
            $map[$row['key']] = $row['value'];
        }
    } catch (\Exception $e) {}
    $cached = $map;
    return $map;
}

try {
    $db = Database::getConnection();
    $settings = getSettingsMap($db);

    switch ($action) {
        case 'hero':
            $heroMode = $settings['layout_hero_mode'] ?? 'auto';
            $heroArticleId = $settings['layout_hero_article_id'] ?? '';
            $article = null;

            if ($heroMode === 'pinned' && !empty($heroArticleId)) {
                $stmt = $db->prepare("
                    SELECT n.id, n.title, n.subtitle, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                           c.name as category_name, c.slug as category_slug,
                           COALESCE(u.full_name, u.username) as author_name
                    FROM news n
                    LEFT JOIN categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    WHERE n.id = :id AND n.status = 'published'
                    LIMIT 1
                ");
                $stmt->execute([':id' => $heroArticleId]);
                $article = $stmt->fetch();
            }

            if (!$article) {
                // Try newest with is_hero = 1
                $stmt = $db->query("
                    SELECT n.id, n.title, n.subtitle, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                           c.name as category_name, c.slug as category_slug,
                           COALESCE(u.full_name, u.username) as author_name
                    FROM news n
                    LEFT JOIN categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    WHERE n.status = 'published' AND n.is_hero = 1
                    ORDER BY n.published_at DESC
                    LIMIT 1
                ");
                $article = $stmt->fetch();
            }

            if (!$article) {
                // Fallback to absolute latest published article
                $stmt = $db->query("
                    SELECT n.id, n.title, n.subtitle, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                           c.name as category_name, c.slug as category_slug,
                           COALESCE(u.full_name, u.username) as author_name
                    FROM news n
                    LEFT JOIN categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    WHERE n.status = 'published'
                    ORDER BY n.published_at DESC
                    LIMIT 1
                ");
                $article = $stmt->fetch();
            }

            echo json_encode(['success' => true, 'data' => $article]);
            break;

        case 'latest':
            $cfgLimit = (int)($settings['layout_latest_limit'] ?? 6);
            $customLimit = isset($_GET['limit']) ? (int)$_GET['limit'] : $cfgLimit;
            $limit = min(50, max(1, $customLimit));

            $excludeHero = ($settings['layout_latest_exclude_hero'] ?? '1') === '1';
            $excludeId = $_GET['exclude_id'] ?? '';

            // Find hero ID to exclude if needed
            if ($excludeHero && empty($excludeId)) {
                $hMode = $settings['layout_hero_mode'] ?? 'auto';
                $hId = $settings['layout_hero_article_id'] ?? '';
                if ($hMode === 'pinned' && !empty($hId)) {
                    $excludeId = $hId;
                } else {
                    $heroQuery = $db->query("SELECT id FROM news WHERE status='published' AND is_hero=1 ORDER BY published_at DESC LIMIT 1");
                    $excludeId = $heroQuery->fetchColumn() ?: '';
                }
            }

            $sql = "SELECT n.id, n.title, n.subtitle, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                           c.name as category_name, c.slug as category_slug,
                           COALESCE(u.full_name, u.username) as author_name
                    FROM news n
                    LEFT JOIN categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    WHERE n.status = 'published'";
            $params = [];

            if (!empty($excludeId)) {
                $sql .= " AND n.id != :ex_id";
                $params[':ex_id'] = $excludeId;
            }

            $category = isset($_GET['category']) ? trim($_GET['category']) : '';
            if ($category && $category !== 'all') {
                $sql .= " AND c.slug = :cat";
                $params[':cat'] = $category;
            }

            $sql .= " ORDER BY n.published_at DESC LIMIT " . $limit . " OFFSET " . $offset;
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $news = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'data' => $news,
                'limit' => $limit,
                'offset' => $offset,
                'excluded_hero_id' => $excludeId
            ]);
            break;

        case 'list':
            $category = isset($_GET['category']) ? trim($_GET['category']) : '';
            $sql = "SELECT n.id, n.title, n.subtitle, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                           c.name as category_name, c.slug as category_slug,
                           COALESCE(u.full_name, u.username) as author_name
                    FROM news n
                    LEFT JOIN categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    WHERE n.status = 'published'";
            $params = [];

            if ($category && $category !== 'all') {
                $sql .= " AND c.slug = :cat";
                $params[':cat'] = $category;
            }

            $sql .= " ORDER BY n.published_at DESC LIMIT " . $limit . " OFFSET " . $offset;
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $news = $stmt->fetchAll();

            $countStmt = $db->query("SELECT COUNT(*) FROM news WHERE status = 'published'");
            $total = (int)$countStmt->fetchColumn();

            echo json_encode([
                'success' => true,
                'data' => $news,
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
            ]);
            break;

        case 'single':
            $slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
            if (!$slug) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Missing slug parameter']);
                break;
            }

            $stmt = $db->prepare("
                SELECT n.*, c.name as category_name, c.slug as category_slug,
                       COALESCE(u.full_name, u.username) as author_name
                FROM news n
                LEFT JOIN categories c ON n.category_id = c.id
                LEFT JOIN users u ON n.author_id = u.id
                WHERE n.slug = :slug AND n.status = 'published'
                LIMIT 1
            ");
            $stmt->execute([':slug' => $slug]);
            $article = $stmt->fetch();

            if (!$article) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Article not found']);
                break;
            }

            $db->prepare("UPDATE news SET views = views + 1 WHERE id = :id")->execute([':id' => $article['id']]);
            echo json_encode(['success' => true, 'data' => $article]);
            break;

        case 'trending':
            $cfgLimit = (int)($settings['layout_trending_limit'] ?? 5);
            $limit = min(20, max(1, (int)($_GET['limit'] ?? $cfgLimit)));
            $mode = $settings['layout_trending_mode'] ?? 'views';

            $orderBy = "n.views DESC, n.published_at DESC";
            $where = "n.status = 'published'";
            if ($mode === 'flagged') {
                $where .= " AND n.is_trending = 1";
            } elseif ($mode === 'hybrid') {
                $orderBy = "n.is_trending DESC, n.views DESC, n.published_at DESC";
            }

            $stmt = $db->prepare("
                SELECT n.id, n.title, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                       c.name as category_name, c.slug as category_slug
                FROM news n
                LEFT JOIN categories c ON n.category_id = c.id
                WHERE $where
                ORDER BY $orderBy
                LIMIT " . $limit
            );
            $stmt->execute();
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'breaking':
            $cfgLimit = (int)($settings['layout_headlines_limit'] ?? 5);
            $limit = min(20, max(1, (int)($_GET['limit'] ?? $cfgLimit)));

            $stmt = $db->prepare("
                SELECT n.id, n.title, n.slug, n.featured_image, n.published_at
                FROM news n
                WHERE n.is_breaking = 1 AND n.status = 'published'
                ORDER BY n.published_at DESC
                LIMIT " . $limit
            );
            $stmt->execute();
            $data = $stmt->fetchAll();

            // If no articles flagged breaking, fallback to newest articles
            if (empty($data)) {
                $stmt = $db->prepare("
                    SELECT n.id, n.title, n.slug, n.featured_image, n.published_at
                    FROM news n
                    WHERE n.status = 'published'
                    ORDER BY n.published_at DESC
                    LIMIT " . $limit
                );
                $stmt->execute();
                $data = $stmt->fetchAll();
            }

            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'timeline':
        case 'headlines':
            $limit = min(30, max(1, (int)($_GET['limit'] ?? 10)));
            $stmt = $db->prepare("
                SELECT n.id, n.title, n.slug, n.published_at, c.name as category_name, c.slug as category_slug
                FROM news n
                LEFT JOIN categories c ON n.category_id = c.id
                WHERE n.status = 'published'
                ORDER BY n.published_at DESC
                LIMIT " . $limit
            );
            $stmt->execute();
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'search':
            $q = trim($_GET['q'] ?? '');
            if (empty($q)) {
                echo json_encode(['success' => true, 'data' => [], 'total' => 0]);
                break;
            }

            $category = trim($_GET['category'] ?? '');
            $sql = "SELECT n.id, n.title, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                           c.name as category_name, c.slug as category_slug,
                           COALESCE(u.full_name, u.username) as author_name
                    FROM news n
                    LEFT JOIN categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    WHERE n.status = 'published'
                      AND (n.title LIKE :q OR n.excerpt LIKE :q OR n.content LIKE :q)";
            $params = [':q' => '%' . $q . '%'];

            if ($category && $category !== 'all') {
                $sql .= " AND c.slug = :cat";
                $params[':cat'] = $category;
            }

            $sql .= " ORDER BY n.published_at DESC LIMIT " . $limit . " OFFSET " . $offset;
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'data' => $results,
                'query' => $q,
                'count' => count($results)
            ]);
            break;

        case 'position':
            $posSlug = trim($_GET['slug'] ?? 'main-banner');
            $stmt = $db->prepare("
                SELECT n.id, n.title, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                       c.name as category_name, c.slug as category_slug
                FROM news_publish_positions npp
                JOIN publish_positions pp ON npp.position_id = pp.id
                JOIN news n ON npp.news_id = n.id
                LEFT JOIN categories c ON n.category_id = c.id
                WHERE pp.slug = :slug AND n.status = 'published'
                ORDER BY n.published_at DESC
                LIMIT " . $limit
            );
            $stmt->execute([':slug' => $posSlug]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
    error_log('API news error: ' . $e->getMessage());
}
