<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
$config = require __DIR__ . '/../config/app.php';
Database::init($config['database']);

$action = $_GET['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? 'create' : 'list');

try {
    $db = Database::getConnection();

    if ($action === 'list') {
        $newsId = trim($_GET['news_id'] ?? '');
        $newsSlug = trim($_GET['slug'] ?? '');

        if (empty($newsId) && !empty($newsSlug)) {
            $stmt = $db->prepare("SELECT id FROM news WHERE slug = :s LIMIT 1");
            $stmt->execute([':s' => $newsSlug]);
            $newsId = $stmt->fetchColumn();
        }

        if (empty($newsId)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Missing news_id or slug']);
            exit;
        }

        $stmt = $db->prepare("
            SELECT id, guest_name as author_name, content, created_at
            FROM comments
            WHERE news_id = :nid AND status = 'approved'
            ORDER BY created_at DESC
        ");
        $stmt->execute([':nid' => $newsId]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data' => $comments,
            'count' => count($comments)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            exit;
        }

        // Spam honeypot check
        if (!empty($_POST['website_url'])) {
            // Bot filled the honeypot trap
            echo json_encode(['success' => true, 'message' => 'Comment submitted.']);
            exit;
        }

        $newsId = trim($_POST['news_id'] ?? '');
        $newsSlug = trim($_POST['news_slug'] ?? '');

        if (empty($newsId) && !empty($newsSlug)) {
            $stmt = $db->prepare("SELECT id FROM news WHERE slug = :s LIMIT 1");
            $stmt->execute([':s' => $newsSlug]);
            $newsId = $stmt->fetchColumn();
        }

        $name = trim($_POST['author_name'] ?? '');
        $email = trim($_POST['author_email'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if (empty($newsId) || empty($name) || empty($email) || empty($content)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Please provide your Name, Email, and Comment.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Please enter a valid email address.']);
            exit;
        }

        // Sanitize content
        $cleanContent = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
        $cleanName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        $stmt = $db->prepare("
            INSERT INTO comments (news_id, guest_name, guest_email, content, status, created_at)
            VALUES (:nid, :name, :email, :content, 'pending', NOW())
        ");
        $stmt->execute([
            ':nid' => $newsId,
            ':name' => $cleanName,
            ':email' => $email,
            ':content' => $cleanContent
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Thank you! Your comment has been received and will appear shortly after editorial moderation.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
