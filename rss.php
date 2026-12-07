<?php
header('Content-Type: application/rss+xml; charset=utf-8');

require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/include/settings_helper.php';
$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);
$rssLang = (SettingsStore::get('site_language', 'ne') === 'ne') ? 'ne' : 'en-us';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$baseUrl = $protocol . $host . $scriptDir;

$articles = [];
try {
    $db = Database::getConnection();
    $sql = "SELECT n.id, n.title, n.slug, n.excerpt, n.content, n.featured_image, n.published_at,
                   c.name as category_name,
                   COALESCE(u.full_name, u.username) as author_name
            FROM news n
            LEFT JOIN categories c ON n.category_id = c.id
            LEFT JOIN users u ON n.author_id = u.id
            WHERE n.status = 'published'
            ORDER BY n.published_at DESC
            LIMIT 35";
    $stmt = $db->query($sql);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    error_log('RSS generation error: ' . $e->getMessage());
}

$lastBuildDate = !empty($articles[0]['published_at']) 
    ? date(DATE_RSS, strtotime($articles[0]['published_at'])) 
    : date(DATE_RSS);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" 
     xmlns:atom="http://www.w3.org/2005/Atom"
     xmlns:dc="http://purl.org/dc/elements/1.1/"
     xmlns:content="http://purl.org/rss/1.0/modules/content/">
  <channel>
    <title>News4Nepal - Fearless &amp; Independent Journalism</title>
    <link><?= htmlspecialchars($baseUrl . '/', ENT_XML1, 'UTF-8') ?></link>
    <description>Authoritative, real-time reporting from Nepal and around the globe covering politics, economy, tech, culture, and investigative investigations.</description>
    <language><?= htmlspecialchars($rssLang, ENT_XML1, 'UTF-8') ?></language>
    <lastBuildDate><?= $lastBuildDate ?></lastBuildDate>
    <atom:link href="<?= htmlspecialchars($baseUrl . '/rss.php', ENT_XML1, 'UTF-8') ?>" rel="self" type="application/rss+xml" />
    <image>
      <url><?= htmlspecialchars($baseUrl . '/assets/images/logo.png', ENT_XML1, 'UTF-8') ?></url>
      <title>News4Nepal</title>
      <link><?= htmlspecialchars($baseUrl . '/', ENT_XML1, 'UTF-8') ?></link>
    </image>

    <?php foreach ($articles as $item): ?>
      <?php
        $itemUrl = $baseUrl . '/article.php?slug=' . urlencode($item['slug'] ?? '') . '&amp;id=' . (int)$item['id'];
        $pubDate = !empty($item['published_at']) ? date(DATE_RSS, strtotime($item['published_at'])) : date(DATE_RSS);
        $summary = !empty($item['excerpt']) ? $item['excerpt'] : mb_substr(strip_tags($item['content'] ?? ''), 0, 240) . '...';
        
        $imageUrl = '';
        if (!empty($item['featured_image'])) {
            if (strpos($item['featured_image'], 'http') === 0) {
                $imageUrl = $item['featured_image'];
            } else {
                $imageUrl = $baseUrl . '/' . ltrim($item['featured_image'], '/');
            }
        }
      ?>
      <item>
        <title><![CDATA[<?= htmlspecialchars_decode($item['title'] ?? '', ENT_QUOTES) ?>]]></title>
        <link><?= $itemUrl ?></link>
        <guid isPermaLink="true"><?= $itemUrl ?></guid>
        <pubDate><?= $pubDate ?></pubDate>
        <?php if (!empty($item['author_name'])): ?>
          <dc:creator><![CDATA[<?= $item['author_name'] ?>]]></dc:creator>
        <?php endif; ?>
        <?php if (!empty($item['category_name'])): ?>
          <category><![CDATA[<?= $item['category_name'] ?>]]></category>
        <?php endif; ?>
        <description><![CDATA[<?= $summary ?>]]></description>
        <?php if (!empty($imageUrl)): ?>
          <enclosure url="<?= htmlspecialchars($imageUrl, ENT_XML1, 'UTF-8') ?>" length="0" type="image/jpeg" />
        <?php endif; ?>
      </item>
    <?php endforeach; ?>
  </channel>
</rss>
