<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/include/author_helper.php';
$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);

$q = trim($_GET['q'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$pageTitle = !empty($q) ? 'Search: "' . htmlspecialchars($q) . '"' : 'Search News';
$pageDescription = 'Search the full News4Nepal news archive by topic, keyword, or category.';

$results = [];
$totalResults = 0;
$categories = [];

try {
    $db = Database::getConnection();

    // Fetch active categories for dropdown
    $catStmt = $db->query("SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY name ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($q)) {
        $countSql = "SELECT COUNT(*) FROM news n 
                     LEFT JOIN categories c ON n.category_id = c.id
                     WHERE n.status = 'published' 
                       AND (n.title LIKE :q OR n.excerpt LIKE :q OR n.content LIKE :q)";
        
        $authorSelect = AuthorHelper::selectExpr($db);
        $sql = "SELECT n.id, n.title, n.slug, n.excerpt, n.featured_image, n.published_at, n.views,
                       c.name as category_name, c.slug as category_slug,
                       {$authorSelect}
                FROM news n
                LEFT JOIN categories c ON n.category_id = c.id
                LEFT JOIN users u ON n.author_id = u.id
                WHERE n.status = 'published'
                  AND (n.title LIKE :q OR n.excerpt LIKE :q OR n.content LIKE :q)";
        
        $params = [':q' => '%' . $q . '%'];

        if (!empty($categorySlug) && $categorySlug !== 'all') {
            $countSql .= " AND c.slug = :cat";
            $sql .= " AND c.slug = :cat";
            $params[':cat'] = $categorySlug;
        }

        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $totalResults = (int)$countStmt->fetchColumn();

        $sql .= " ORDER BY n.published_at DESC LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (\Exception $e) {
    error_log('Search error: ' . $e->getMessage());
}

$totalPages = max(1, (int)ceil($totalResults / $perPage));

include_once __DIR__ . '/includes/header.php';
?>

<div class="careers-page-wrap" style="padding-top: 30px;">
    <div class="section-container">
        <!-- SEARCH BOX HEADER -->
        <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:32px 28px; margin-bottom:35px; box-shadow:0 8px 24px -10px rgba(0,0,0,0.06);">
            <span class="section-label">NEWS ARCHIVE</span>
            <h1 style="font-size:28px; font-weight:900; margin:6px 0 16px 0;">Search News4Nepal</h1>
            
            <form action="search.php" method="GET" style="display:grid; grid-template-columns:1fr auto auto; gap:12px; align-items:center;">
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search by keywords, person, topic, or event..." 
                       class="apply-input" style="font-size:16px; padding:12px 16px;" required autofocus>
                
                <select name="category" class="apply-input" style="width:auto; padding:12px 14px;">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['slug']) ?>" <?= $categorySlug === $cat['slug'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn-primary-glow" style="border:none; cursor:pointer; padding:13px 24px; font-size:15px;">
                    Search ⌕
                </button>
            </form>

            <?php if (!empty($q)): ?>
                <div style="margin-top:16px; font-size:14px; color:#64748b; display:flex; justify-content:space-between; align-items:center;">
                    <span>Found <strong><?= $totalResults ?></strong> <?= $totalResults === 1 ? 'article' : 'articles' ?> for "<strong><?= htmlspecialchars($q) ?></strong>"</span>
                    <a href="search.php" style="color:#e8231a; text-decoration:none; font-weight:600;">Clear Search ✕</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- SEARCH RESULTS LIST -->
        <?php if (!empty($q)): ?>
            <?php if (!empty($results)): ?>
                <div class="news-grid">
                    <?php foreach ($results as $item): 
                        $hasImg = !empty($item['featured_image']);
                        $img = $hasImg ? htmlspecialchars($item['featured_image'], ENT_QUOTES, 'UTF-8') : 'assets/images/logo.png?v=2';
                        $imgClass = $hasImg ? '' : 'is-logo-fallback';
                        $title = htmlspecialchars($item['title'] ?? 'Untitled');
                        $excerpt = htmlspecialchars($item['excerpt'] ?? '');
                        $catName = htmlspecialchars($item['category_name'] ?? 'News');
                        $slug = urlencode($item['slug'] ?? '');
                        $dateStr = !empty($item['published_at']) ? htmlspecialchars(NepaliDate::format($item['published_at']), ENT_QUOTES, 'UTF-8') : '';
                    ?>
                    <article class="news-card">
                        <div class="news-card-image">
                            <img src="<?= $img ?>" class="<?= $imgClass ?>" alt="<?= $title ?>" loading="lazy" onerror="this.src='assets/images/logo.png?v=2'; this.classList.add('is-logo-fallback');">
                        </div>
                        <div class="news-card-content">
                            <span class="news-category" style="color:#e8231a;"><?= strtoupper($catName) ?></span>
                            <h3><a href="article.php?slug=<?= $slug ?>"><?= $title ?></a></h3>
                            <p><?= $excerpt ?></p>
                            <span class="news-date"><?= $dateStr ?></span>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <!-- PAGINATION -->
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex; justify-content:center; gap:8px; margin-top:40px;">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="search.php?q=<?= urlencode($q) ?>&category=<?= urlencode($categorySlug) ?>&page=<?= $i ?>" 
                               class="dept-filter-btn <?= $page === $i ? 'active' : '' ?>" style="text-decoration:none;">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:50px 20px; text-align:center;">
                    <div style="font-size:36px; margin-bottom:12px;">🔍</div>
                    <h3 style="font-size:20px; font-weight:800; margin-bottom:8px;">No matching stories found</h3>
                    <p style="color:#64748b; font-size:14px; max-width:480px; margin:0 auto 20px auto;">
                        We couldn't find any articles matching "<strong><?= htmlspecialchars($q) ?></strong>". Try checking for typos or searching with broader keywords.
                    </p>
                    <div style="display:flex; justify-content:center; gap:8px; flex-wrap:wrap;">
                        <span style="font-size:13px; color:#94a3b8; align-self:center;">Try topics:</span>
                        <a href="search.php?q=Nepal" class="dept-filter-btn" style="text-decoration:none;">Nepal</a>
                        <a href="search.php?q=Kathmandu" class="dept-filter-btn" style="text-decoration:none;">Kathmandu</a>
                        <a href="search.php?q=Economy" class="dept-filter-btn" style="text-decoration:none;">Economy</a>
                        <a href="search.php?q=Technology" class="dept-filter-btn" style="text-decoration:none;">Technology</a>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- EMPTY PROMPT -->
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:60px 20px; text-align:center;">
                <h3 style="font-size:22px; font-weight:800; margin-bottom:10px;">Explore Verified Stories & Investigative Reports</h3>
                <p style="color:#64748b; font-size:15px; margin-bottom:24px;">Enter a search term above to explore thousands of articles across politics, business, technology, and Nepal affairs.</p>
                <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                    <?php foreach (array_slice($categories, 0, 6) as $c): ?>
                        <a href="category.php?slug=<?= htmlspecialchars($c['slug']) ?>" class="dept-filter-btn" style="text-decoration:none;">
                            Browse <?= htmlspecialchars($c['name']) ?> →
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
