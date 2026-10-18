<?php
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';
require_once __DIR__ . '/../../backend/core/FileUpload.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
FileUpload::init($config['upload']);

Auth::startSession();
Auth::requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $id = $_POST['id'] ?? '';
    if ($id && Auth::hasRole('super-admin')) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
        $stmt->execute([$id]);
        $article = $stmt->fetch();

        if ($article) {
            try {
                $pdo->beginTransaction();
                // Delete featured image files
                if ($article['featured_image']) FileUpload::deleteFile($article['featured_image']);
                // Delete gallery images files
                $gallery = $pdo->prepare("SELECT image_path FROM news_gallery WHERE news_id = ?");
                $gallery->execute([$id]);
                foreach ($gallery->fetchAll() as $g) {
                    if ($g['image_path']) FileUpload::deleteFile($g['image_path']);
                }
                // Cascade deletes handled by FK: news_gallery, news_tags, news_publish_positions, bookmarks, comments, news_revisions, analytics_events
                $pdo->prepare("DELETE FROM news WHERE id = ?")->execute([$id]);
                $pdo->commit();
                Auth::log('delete_article', 'news', $id, ['title' => $article['title']], null);
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }
    }
}

header('Location: list.php');
exit;
