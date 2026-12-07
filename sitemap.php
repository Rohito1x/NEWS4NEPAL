<?php
header('Content-Type: application/xml; charset=utf-8');

require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/include/settings_helper.php';
$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);
$sitemapLang = (SettingsStore::get('site_language', 'ne') === 'ne') ? 'ne' : 'en';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$baseUrl = $protocol . $host . $scriptDir;

$articles = [];
$categories = [];

try {
    $db = Database::getConnection();

    // Fetch active categories
    $catStmt = $db->query("SELECT slug, updated_at FROM categories WHERE is_active = 1 ORDER BY name ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch published articles
    $artStmt = $db->query("SELECT id, title, slug, published_at, updated_at 
                           FROM news 
                           WHERE status = 'published' 
                           ORDER BY published_at DESC 
                           LIMIT 200");
    $articles = $artStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    error_log('Sitemap generation error: ' . $e->getMessage());
}

$now = time();
$twoDaysAgo = $now - (48 * 3600);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">

    <!-- Primary Pages -->
    <url>
        <loc><?= htmlspecialchars($baseUrl . '/', ENT_XML1, 'UTF-8') ?></loc>
        <lastmod><?= date('c') ?></lastmod>
        <changefreq>always</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars($baseUrl . '/careers.php', ENT_XML1, 'UTF-8') ?></loc>
        <lastmod><?= date('c') ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars($baseUrl . '/search.php', ENT_XML1, 'UTF-8') ?></loc>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars($baseUrl . '/about.php', ENT_XML1, 'UTF-8') ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>
    <url>
        <loc><?= htmlspecialchars($baseUrl . '/contact.php', ENT_XML1, 'UTF-8') ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    <!-- Categories -->
    <?php foreach ($categories as $cat): ?>
        <url>
            <loc><?= htmlspecialchars($baseUrl . '/category.php?slug=' . urlencode($cat['slug']), ENT_XML1, 'UTF-8') ?></loc>
            <changefreq>hourly</changefreq>
            <priority>0.8</priority>
        </url>
    <?php endforeach; ?>

    <!-- Articles -->
    <?php foreach ($articles as $art): ?>
        <?php
            $artUrl = $baseUrl . '/article.php?slug=' . urlencode($art['slug'] ?? '') . '&amp;id=' . (int)$art['id'];
            $pubTime = !empty($art['published_at']) ? strtotime($art['published_at']) : $now;
            $modDate = !empty($art['updated_at']) ? date('c', strtotime($art['updated_at'])) : date('c', $pubTime);
        ?>
        <url>
            <loc><?= $artUrl ?></loc>
            <lastmod><?= $modDate ?></lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.7</priority>
            <?php if ($pubTime >= $twoDaysAgo): ?>
                <news:news>
                    <news:publication>
                        <news:name>News4Nepal</news:name>
                        <news:language><?= htmlspecialchars($sitemapLang, ENT_XML1, 'UTF-8') ?></news:language>
                    </news:publication>
                    <news:publication_date><?= date('c', $pubTime) ?></news:publication_date>
                    <news:title><![CDATA[<?= $art['title'] ?? '' ?>]]></news:title>
                </news:news>
            <?php endif; ?>
        </url>
    <?php endforeach; ?>

</urlset>
