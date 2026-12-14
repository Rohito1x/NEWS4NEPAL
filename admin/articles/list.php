<?php
$pageTitle = 'Articles';
require_once __DIR__ . '/../includes/header.php';

$pdo = Database::getConnection();
$status = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$categoryFilter = $_GET['category'] ?? '';
$authorFilter = $_GET['author'] ?? '';
$positionFilter = $_GET['position'] ?? '';
$perPage = (int)($_GET['per_page'] ?? 25);
if (!in_array($perPage, [10, 25, 50, 100])) $perPage = 25;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($status) { $where[] = "n.status = :status"; $params[':status'] = $status; }
if ($search) { $where[] = "(n.title LIKE :search OR n.slug LIKE :search2)"; $params[':search'] = "%$search%"; $params[':search2'] = "%$search%"; }
if ($categoryFilter) { $where[] = "n.category_id = :cat"; $params[':cat'] = (int)$categoryFilter; }
if ($authorFilter) { $where[] = "n.author_id = :author"; $params[':author'] = $authorFilter; }

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countSql = "SELECT COUNT(*) FROM news n $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$sql = "SELECT n.*, c.name as category, COALESCE(u.full_name,u.username) as author,
        (SELECT COUNT(*) FROM comments co WHERE co.news_id=n.id) as comment_count
        FROM news n LEFT JOIN categories c ON n.category_id=c.id
        LEFT JOIN users u ON n.author_id=u.id
        $whereClause
        ORDER BY n.created_at DESC LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();

$totalPages = max(1, (int)ceil($total / $perPage));

// For filter dropdowns
$allCategories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
$allAuthors = $pdo->query("SELECT id, username, full_name FROM users WHERE is_active=1 ORDER BY full_name")->fetchAll();


function paginationUrl($overrides) {
    $params = array_merge($_GET, $overrides);
    return '?' . http_build_query($params);
}
?>
<div class="page-header">
    <div>
        <h1>Articles</h1>
        <p><?= $total ?> total articles</p>
    </div>
    <a href="create.php" class="btn-primary text-sm"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>New Article</a>
</div>

<div class="flex gap-2 mb-4 flex-wrap">
    <a href="list.php" class="<?= !$status?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">All</a>
    <a href="list.php?status=published" class="<?= $status==='published'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">Published</a>
    <a href="list.php?status=draft" class="<?= $status==='draft'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">Drafts</a>
    <a href="list.php?status=scheduled" class="<?= $status==='scheduled'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">Scheduled</a>
    <a href="list.php?status=archived" class="<?= $status==='archived'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">Archived</a>
</div>

<div class="search-bar">
    <form method="get" class="flex gap-2 flex-wrap w-full">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="input max-w-xs" placeholder="Search title or slug...">
        <select name="category" class="select max-w-[160px]">
            <option value="">All categories</option>
            <?php foreach ($allCategories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $categoryFilter==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="author" class="select max-w-[160px]">
            <option value="">All authors</option>
            <?php foreach ($allAuthors as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $authorFilter==$a['id']?'selected':'' ?>><?= htmlspecialchars($a['full_name'] ?: $a['username']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary btn-sm">Search</button>
        <a href="list.php" class="btn-ghost btn-sm">Clear</a>
        <div class="ml-auto">
            <select name="per_page" class="select max-w-[120px] text-sm" onchange="this.form.submit()">
                <option value="10" <?= $perPage==10?'selected':'' ?>>10/page</option>
                <option value="25" <?= $perPage==25?'selected':'' ?>>25/page</option>
                <option value="50" <?= $perPage==50?'selected':'' ?>>50/page</option>
                <option value="100" <?= $perPage==100?'selected':'' ?>>100/page</option>
            </select>
        </div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Image</th>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Status</th>
                <th>Views</th>
                <th>Comments</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($articles)): ?>
                <tr><td colspan="9" class="text-center py-12 text-slate-500">No articles found. <a href="create.php" class="text-brand-400 hover:underline">Create one</a></td></tr>
            <?php else: ?>
                <?php foreach ($articles as $a): ?>
                <tr>
                    <td>
                        <?php if ($a['featured_image']): ?>
                            <img src="<?= $siteRoot ?>/<?= htmlspecialchars($a['featured_image']) ?>" alt="" class="w-12 h-8 object-cover rounded" onerror="this.src='<?= $siteRoot ?>/assets/images/logo.png?v=2'; this.classList.remove('object-cover'); this.classList.add('object-contain','bg-slate-900','p-0.5');">
                        <?php else: ?>
                            <img src="<?= $siteRoot ?>/assets/images/logo.png?v=2" alt="News4Nepal" title="Default News4Nepal Logo" class="w-12 h-8 object-contain rounded bg-slate-900 p-0.5 border border-slate-700">
                        <?php endif; ?>
                    </td>
                    <td class="font-medium text-white max-w-[250px]">
                        <div class="truncate"><?= htmlspecialchars($a['title']) ?></div>
                        <div class="text-xs text-slate-500 truncate">/<?= htmlspecialchars($a['slug'] ?? '') ?></div>
                    </td>
                    <td class="text-slate-400"><?= htmlspecialchars($a['category'] ?? '—') ?></td>
                    <td class="text-slate-400"><?= htmlspecialchars($a['author'] ?? '—') ?></td>
                    <td><span class="<?= $a['status']==='published'?'badge-green':($a['status']==='draft'?'badge-yellow':($a['status']==='scheduled'?'badge-blue':'badge-gray')) ?>"><?= $a['status'] ?></span></td>
                    <td><?= number_format($a['views']) ?></td>
                    <td class="text-slate-400"><?= $a['comment_count'] ?></td>
                    <td class="text-xs text-slate-400"><?= htmlspecialchars(NepaliDate::format($a['published_at'] ?? $a['created_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <div class="flex gap-1">
                            <a href="edit.php?id=<?= $a['id'] ?>" class="btn-ghost btn-sm">Edit</a>
                            <?php if (Auth::hasRole('super-admin')): ?>
                            <form method="post" action="delete.php" onsubmit="return confirm('Delete this article permanently? This will remove all images, gallery, and comments.')" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn-ghost btn-sm text-red-400 hover:bg-red-900/30">Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <a href="<?= paginationUrl(['page' => 1]) ?>" class="<?= $page==1?'disabled':'' ?>">&laquo; First</a>
    <a href="<?= paginationUrl(['page' => max(1, $page-1)]) ?>" class="<?= $page==1?'disabled':'' ?>">&lsaquo; Prev</a>
    <?php
    $start = max(1, $page - 2);
    $end = min($totalPages, $page + 2);
    for ($i = $start; $i <= $end; $i++): ?>
        <a href="<?= paginationUrl(['page' => $i]) ?>" class="<?= $i==$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <a href="<?= paginationUrl(['page' => min($totalPages, $page+1)]) ?>" class="<?= $page==$totalPages?'disabled':'' ?>">Next &rsaquo;</a>
    <a href="<?= paginationUrl(['page' => $totalPages]) ?>" class="<?= $page==$totalPages?'disabled':'' ?>">Last &raquo;</a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
