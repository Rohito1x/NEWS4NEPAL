<?php
require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/core/Auth.php';
require_once __DIR__ . '/../backend/core/Security.php';
require_once __DIR__ . '/../backend/core/FileUpload.php';

$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
FileUpload::init($config['upload']);
Auth::startSession();
Auth::requireAuth();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

Security::requireCsrf();

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'upload_featured':
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
            exit;
        }
        $useWatermark = ($_POST['watermark_logo'] ?? '1') !== '0';
        $result = FileUpload::upload($_FILES['file'], 'news/featured', ['watermark' => $useWatermark]);
        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'path' => $result['path'],
                'url' => FileUpload::getFileUrl($result['path']),
                'filename' => $result['filename'],
                'original_name' => $result['original_name'],
                'size' => $result['file_size'],
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $result['error']]);
        }
        break;

    case 'upload_gallery':
        if (!isset($_FILES['files'])) {
            echo json_encode(['success' => false, 'message' => 'No files uploaded']);
            exit;
        }
        $useWatermark = ($_POST['watermark_logo'] ?? '1') !== '0';
        $results = FileUpload::bulkUpload($_FILES['files'], 'news/gallery', ['watermark' => $useWatermark]);
        $uploaded = [];
        foreach ($results as $r) {
            if ($r['success']) {
                $uploaded[] = [
                    'path' => $r['path'],
                    'url' => FileUpload::getFileUrl($r['path']),
                    'filename' => $r['filename'],
                    'original_name' => $r['original_name'],
                    'size' => $r['file_size'],
                ];
            }
        }
        echo json_encode(['success' => true, 'files' => $uploaded]);
        break;

    case 'delete_file':
        $path = $_POST['path'] ?? '';
        if (!$path) {
            echo json_encode(['success' => false, 'message' => 'No path provided']);
            exit;
        }
        $deleted = FileUpload::deleteFile($path);
        echo json_encode(['success' => $deleted]);
        break;

    case 'save_gallery':
        $news_id = $_POST['news_id'] ?? '';
        $images = json_decode($_POST['images'] ?? '[]', true);
        if (!$news_id) {
            echo json_encode(['success' => false, 'message' => 'No news ID']);
            exit;
        }
        $pdo = Database::getConnection();
        $pdo->prepare("DELETE FROM news_gallery WHERE news_id = ?")->execute([$news_id]);
        $stmt = $pdo->prepare("INSERT INTO news_gallery (news_id, image_path, image_alt, image_caption, sort_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($images as $i => $img) {
            $stmt->execute([$news_id, $img['path'] ?? '', $img['alt'] ?? '', $img['caption'] ?? '', $i]);
        }
        echo json_encode(['success' => true, 'count' => count($images)]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
