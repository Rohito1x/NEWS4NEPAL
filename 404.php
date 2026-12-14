<?php
http_response_code(404);

require_once __DIR__ . '/backend/config/database.php';
$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);

$pageTitle = 'Page Not Found (404)';
$pageDescription = 'The page or story you are looking for does not exist or has been moved.';

$trendingNews = [];
try {
    $db = Database::getConnection();
    $stmt = $db->query("SELECT n.id, n.title, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                               c.name as category_name, c.slug as category_slug
                        FROM news n
                        LEFT JOIN categories c ON n.category_id = c.id
                        WHERE n.status = 'published'
                        ORDER BY n.views DESC, n.published_at DESC
                        LIMIT 4");
    $trendingNews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    error_log('404 news query error: ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="news-page-container" style="max-width: 1080px; margin: 40px auto; padding: 0 20px;">
    <!-- 404 Hero Banner -->
    <div style="background: linear-gradient(135deg, rgba(39, 245, 111, 0.08), rgba(15, 23, 42, 0.04)); border: 1px solid var(--border-color, #e2e8f0); border-radius: 16px; padding: 50px 30px; text-align: center; margin-bottom: 40px;">
        <div style="font-size: 80px; font-weight: 900; line-height: 1; color: var(--primary-color, #e8231a); margin-bottom: 12px; letter-spacing: -2px;">
            404
        </div>
        <h1 style="font-size: 28px; font-weight: 800; color: var(--text-color, #0f172a); margin-bottom: 12px;">
            Headline Missing or Story Relocated
        </h1>
        <p style="font-size: 16px; color: var(--text-muted, #64748b); max-width: 580px; margin: 0 auto 24px; line-height: 1.6;">
            We couldn't find the page or report you requested. It might have been updated, archived, or the URL might have a typo.
        </p>

        <!-- Search Form -->
        <form action="search.php" method="GET" style="display: flex; max-width: 520px; margin: 0 auto 24px; gap: 10px;">
            <input type="text" name="q" placeholder="Search news topics, politicians, events..." required
                   style="flex: 1; padding: 12px 18px; border-radius: 8px; border: 1px solid var(--border-color, #cbd5e1); font-size: 15px; outline: none; background: var(--bg-card, #ffffff); color: var(--text-color, #0f172a);">
            <button type="submit" 
                    style="background: var(--primary-color, #e8231a); color: #fff; font-weight: 700; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; transition: opacity 0.2s;">
                Search
            </button>
        </form>

        <!-- Quick Section Badges -->
        <div style="display: flex; justify-content: center; flex-wrap: wrap; gap: 10px;">
            <a href="index.php" style="display: inline-block; padding: 6px 14px; border-radius: 20px; background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #cbd5e1); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-color, #0f172a);">🏠 Front Page</a>
            <a href="category.php?slug=politics" style="display: inline-block; padding: 6px 14px; border-radius: 20px; background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #cbd5e1); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-color, #0f172a);">Politics</a>
            <a href="category.php?slug=business" style="display: inline-block; padding: 6px 14px; border-radius: 20px; background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #cbd5e1); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-color, #0f172a);">Business & NEPSE</a>
            <a href="category.php?slug=technology" style="display: inline-block; padding: 6px 14px; border-radius: 20px; background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #cbd5e1); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-color, #0f172a);">Tech & Science</a>
            <a href="careers.php" style="display: inline-block; padding: 6px 14px; border-radius: 20px; background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #cbd5e1); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-color, #0f172a);">Careers ✨</a>
            <a href="contact.php" style="display: inline-block; padding: 6px 14px; border-radius: 20px; background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #cbd5e1); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-color, #0f172a);">Send a Tip</a>
        </div>
    </div>

    <!-- Suggested Trending News -->
    <?php if (!empty($trendingNews)): ?>
        <div style="margin-top: 30px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; border-bottom: 2px solid var(--border-color, #e2e8f0); padding-bottom: 10px;">
                <h2 style="font-size: 20px; font-weight: 800; margin: 0; color: var(--text-color, #0f172a);">
                    🔥 Top Trending Stories Right Now
                </h2>
                <a href="index.php#latest" style="font-size: 13px; font-weight: 700; color: var(--primary-color, #e8231a); text-decoration: none;">
                    View All News →
                </a>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px;">
                <?php foreach ($trendingNews as $item): ?>
                    <?php
                        $hasImg = !empty($item['featured_image']);
                        $img = $hasImg ? htmlspecialchars($item['featured_image'], ENT_QUOTES, 'UTF-8') : 'assets/images/logo.png?v=2';
                        $imgClass = $hasImg ? '' : 'is-logo-fallback';
                        $pubDate = !empty($item['published_at']) ? htmlspecialchars(NepaliDate::format($item['published_at']), ENT_QUOTES, 'UTF-8') : '';
                        $articleUrl = 'article.php?slug=' . urlencode($item['slug'] ?? '') . '&id=' . (int)$item['id'];
                    ?>
                    <article style="background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #e2e8f0); border-radius: 10px; overflow: hidden; display: flex; flex-direction: column; transition: transform 0.2s, box-shadow 0.2s;">
                        <a href="<?= $articleUrl ?>" style="display: block; position: relative; overflow: hidden; aspect-ratio: 16/9; background: #e2e8f0;">
                            <img src="<?= $img ?>" class="<?= $imgClass ?>" alt="<?= htmlspecialchars($item['title']) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.3s;"
                                 onerror="this.src='assets/images/logo.png?v=2'; this.classList.add('is-logo-fallback');">
                            <?php if (!empty($item['category_name'])): ?>
                                <span style="position: absolute; bottom: 8px; left: 8px; background: rgba(0,0,0,0.75); color: #fff; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px; text-transform: uppercase;">
                                    <?= htmlspecialchars($item['category_name']) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <div style="padding: 14px; display: flex; flex-direction: column; flex: 1;">
                            <h3 style="font-size: 15px; font-weight: 700; line-height: 1.4; margin: 0 0 8px;">
                                <a href="<?= $articleUrl ?>" style="color: var(--text-color, #0f172a); text-decoration: none;">
                                    <?= htmlspecialchars($item['title']) ?>
                                </a>
                            </h3>
                            <div style="margin-top: auto; display: flex; align-items: center; justify-content: space-between; font-size: 12px; color: var(--text-muted, #64748b);">
                                <span><?= $pubDate ?></span>
                                <span>👁 <?= number_format((int)$item['views']) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
