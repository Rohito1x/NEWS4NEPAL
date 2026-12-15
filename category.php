<?php
require_once 'backend/config/database.php';
require_once 'backend/include/content_store.php';
require_once 'backend/include/author_helper.php';

$config = require 'backend/config/app.php';
Database::init($config['database']);

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$filteredNews = [];
$totalCount = 0;
$categoryInfo = null;
$allCategories = [];

try {
    $db = Database::getConnection();

    $allCatsStmt = $db->query("SELECT id, name, slug, parent_id FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
    $allCategories = $allCatsStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($slug !== 'all' && $slug !== '') {
        $catStmt = $db->prepare("SELECT * FROM categories WHERE slug = :slug LIMIT 1");
        $catStmt->execute([':slug' => $slug]);
        $categoryInfo = $catStmt->fetch();
    }

    $authorSelect = AuthorHelper::selectExpr($db);
    $countSql = "SELECT COUNT(*) FROM news n WHERE n.status = 'published'";
    $sql = "SELECT n.*, c.name as category_name, c.slug as category_slug, {$authorSelect}
            FROM news n
            LEFT JOIN categories c ON n.category_id = c.id
            LEFT JOIN users u ON n.author_id = u.id
            WHERE n.status = 'published'";
    $params = [];

    if ($categoryInfo) {
        $countSql .= " AND n.category_id = :cat_id";
        $sql .= " AND n.category_id = :cat_id";
        $params[':cat_id'] = $categoryInfo['id'];
    }

    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $totalCount = (int)$countStmt->fetchColumn();

    $sql .= " ORDER BY n.published_at DESC LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $filteredNews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    error_log('Category DB error: ' . $e->getMessage());
}

$pageTitle = $categoryInfo['name'] ?? ($slug === 'all' ? 'All News' : ucwords(str_replace('-', ' ', $slug)));
$pageDescription = $categoryInfo['description'] ?? 'Browse latest news and updates.';
$totalPages = max(1, (int)ceil($totalCount / $perPage));

include_once 'includes/header.php';
?>

<section class="latest-section">
    <div class="section-header">
        <div>
            <span class="section-label">CATEGORY</span>
            <h2><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
            <?php if (!empty($pageDescription)): ?>
                <p style="color: #666; margin-top: 8px; font-size: 15px;"><?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>
        <div class="section-header-actions">
            <div class="section-cat-dropdown" id="pageCategoryDropdownWrap">
                <button type="button" class="section-cat-btn" id="pageCategoryDropdownBtn" aria-expanded="false" aria-haspopup="true">
                    <span>Other Categories</span>
                    <span class="nav-dropdown-caret" aria-hidden="true">▾</span>
                </button>
                <div class="section-cat-menu" id="pageCategoryDropdownMenu" role="menu">
                    <?php
                    $dropdownList = !empty($allCategories) ? $allCategories : ContentStore::getCategoriesJson();
                    foreach ($dropdownList as $catItem):
                        $itemSlug = (string)($catItem['slug'] ?? '');
                        $isCurrent = strtolower($itemSlug) === strtolower($slug);
                    ?>
                        <a href="category.php?slug=<?php echo urlencode($itemSlug); ?>"
                           class="section-cat-item <?php echo $isCurrent ? 'active' : ''; ?>"
                           role="menuitem">
                            <span><?php echo htmlspecialchars($catItem['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    <?php endforeach; ?>
                    <div class="nav-dropdown-divider"></div>
                    <a href="category.php?slug=all"
                       class="section-cat-item nav-dropdown-all <?php echo $slug === 'all' ? 'active' : ''; ?>"
                       role="menuitem">All Categories →</a>
                </div>
            </div>
            <a href="index.php" class="view-all">&larr; Back to Home</a>
        </div>
    </div>

    <div class="news-grid" style="margin-top: 35px;">
        <?php if (!empty($filteredNews)): ?>
            <?php foreach ($filteredNews as $news): 
                $hasImg = !empty($news['featured_image']);
                $img = $hasImg ? htmlspecialchars($news['featured_image'], ENT_QUOTES, 'UTF-8') : 'assets/images/logo.png?v=2';
                $imgClass = $hasImg ? '' : 'is-logo-fallback';
                $title = htmlspecialchars($news['title'] ?? 'Untitled News', ENT_QUOTES, 'UTF-8');
                $excerpt = htmlspecialchars($news['excerpt'] ?? '', ENT_QUOTES, 'UTF-8');
                $cat = htmlspecialchars($news['category_name'] ?? $pageTitle, ENT_QUOTES, 'UTF-8');
                $articleUrl = 'article.php?slug=' . urlencode($news['slug'] ?? '');
                $date = !empty($news['published_at']) ? htmlspecialchars(NepaliDate::format($news['published_at']), ENT_QUOTES, 'UTF-8') : '';
            ?>
                <article class="news-card" data-category="<?php echo htmlspecialchars(strtolower($news['category_slug'] ?? $slug), ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="news-card-image">
                        <img src="<?php echo $img; ?>" class="<?php echo $imgClass; ?>" alt="<?php echo $title; ?>" loading="lazy" onerror="this.src='assets/images/logo.png?v=2'; this.classList.add('is-logo-fallback');">
                    </div>
                    <div class="news-card-content">
                        <span class="news-category" style="color: #e8231a;"><?php echo $cat; ?></span>
                        <h3><a href="<?php echo $articleUrl; ?>"><?php echo $title; ?></a></h3>
                        <p><?php echo $excerpt; ?></p>
                        <span class="news-date"><?php echo $date; ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="news-empty" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; background: #fff; border: 1px solid #dcdad5; border-radius: 6px;">
                <h3 style="margin-bottom: 12px; font-size: 22px;">No stories found in this category.</h3>
                <p style="color: #666; margin-bottom: 24px;">Check back later or browse other sections.</p>
                <a href="index.php" class="read-story" style="display: inline-block; text-decoration: none;">Return Home</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav style="display: flex; justify-content: center; align-items: center; gap: 15px; margin-top: 45px;">
            <?php if ($page > 1): ?>
                <a href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo $page - 1; ?>" class="read-link" style="font-weight: 700;">&larr; Previous</a>
            <?php endif; ?>
            <span style="font-size: 13px; font-weight: 700; color: #666;">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo $page + 1; ?>" class="read-link" style="font-weight: 700;">Next &rarr;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<?php include_once 'includes/footer.php'; ?>
