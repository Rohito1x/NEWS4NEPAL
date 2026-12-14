<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';

$pdo = Database::getConnection();

$stats = [];
$topArticles = [];
$subscribers = 0;
$polls = 0;
$mediaCount = 0;
try {
    $stats['articles'] = $pdo->query("SELECT COUNT(*) as c FROM news")->fetch()['c'];
    $stats['published'] = $pdo->query("SELECT COUNT(*) as c FROM news WHERE status='published'")->fetch()['c'];
    $stats['drafts'] = $pdo->query("SELECT COUNT(*) as c FROM news WHERE status='draft'")->fetch()['c'];
    $stats['categories'] = $pdo->query("SELECT COUNT(*) as c FROM categories")->fetch()['c'];
    $stats['users'] = $pdo->query("SELECT COUNT(*) as c FROM users")->fetch()['c'];
    $stats['comments'] = $pdo->query("SELECT COUNT(*) as c FROM comments")->fetch()['c'];
    $stats['pending_comments'] = $pdo->query("SELECT COUNT(*) as c FROM comments WHERE status='pending'")->fetch()['c'];
    $stats['ads'] = $pdo->query("SELECT COUNT(*) as c FROM advertisements WHERE is_active=1")->fetch()['c'];
    $stats['total_views'] = $pdo->query("SELECT COALESCE(SUM(views),0) as c FROM news")->fetch()['c'];
    $stats['today_views'] = $pdo->query("SELECT COUNT(*) as c FROM analytics_events WHERE event_type='article_view' AND DATE(created_at)=CURDATE()")->fetch()['c'];
    $subscribers = $pdo->query("SELECT COUNT(*) as c FROM subscriptions WHERE is_active=1")->fetch()['c'];
    $polls = $pdo->query("SELECT COUNT(*) as c FROM polls WHERE status='active'")->fetch()['c'];
    $mediaCount = $pdo->query("SELECT COUNT(*) as c FROM media")->fetch()['c'];
    $topStmt = $pdo->query("SELECT n.id, n.title, n.slug, n.views, n.status, COALESCE(u.full_name,u.username) as author FROM news n LEFT JOIN users u ON n.author_id=u.id WHERE n.status='published' ORDER BY n.views DESC LIMIT 5");
    $topArticles = $topStmt->fetchAll();
} catch (Exception $e) {
    $stats = ['articles'=>0,'published'=>0,'drafts'=>0,'categories'=>0,'users'=>0,'comments'=>0,'pending_comments'=>0,'ads'=>0,'total_views'=>0,'today_views'=>0];
}

$recentArticles = [];
try {
    $stmt = $pdo->query("SELECT n.id, n.title, n.slug, n.status, n.views, n.published_at, n.created_at, c.name as category, COALESCE(u.full_name,u.username) as author FROM news n LEFT JOIN categories c ON n.category_id=c.id LEFT JOIN users u ON n.author_id=u.id ORDER BY n.created_at DESC LIMIT 10");
    $recentArticles = $stmt->fetchAll();
} catch (Exception $e) {}

$recentActivity = [];
try {
    $stmt = $pdo->query("SELECT al.*, COALESCE(u.full_name,u.username) as user_name FROM audit_logs al LEFT JOIN users u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT 10");
    $recentActivity = $stmt->fetchAll();
} catch (Exception $e) {}
?>
<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p>Welcome back, <?= htmlspecialchars($user['full_name'] ?? $user['username'] ?? '') ?></p>
    </div>
    <div class="flex gap-2">
        <a href="articles/create.php" class="btn-primary text-sm"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>New Article</a>
    </div>
</div>

<div class="grid-stats">
    <div class="stat-card">
        <div class="glow" style="background:#3b82f6"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Total Articles</div>
        <div class="mt-2 text-3xl font-black text-brand-400"><?= $stats['articles'] ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= $stats['published'] ?> published · <?= $stats['drafts'] ?> drafts</div>
    </div>
    <div class="stat-card">
        <div class="glow" style="background:#10b981"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Total Views</div>
        <div class="mt-2 text-3xl font-black text-emerald-400"><?= number_format($stats['total_views']) ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= number_format($stats['today_views']) ?> today</div>
    </div>
    <div class="stat-card">
        <div class="glow" style="background:#f59e0b"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Comments</div>
        <div class="mt-2 text-3xl font-black text-amber-400"><?= $stats['comments'] ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= $stats['pending_comments'] ?> pending moderation</div>
    </div>
    <div class="stat-card">
        <div class="glow" style="background:#8b5cf6"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Users</div>
        <div class="mt-2 text-3xl font-black text-purple-400"><?= $stats['users'] ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= $stats['categories'] ?> categories · <?= $stats['ads'] ?> active ads</div>
    </div>
    <div class="stat-card">
        <div class="glow" style="background:#06b6d4"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Subscribers</div>
        <div class="mt-2 text-3xl font-black text-cyan-400"><?= $subscribers ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= $polls ?> active polls · <?= $mediaCount ?> media files</div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-4 mb-8">
    <a href="articles/create.php" class="card flex items-center gap-4 hover:border-brand-500/50 transition cursor-pointer">
        <div class="rounded-xl bg-brand-600/20 p-3"><svg class="w-6 h-6 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg></div>
        <div><div class="text-sm font-bold text-white">New Article</div><div class="text-xs text-slate-500">Write a story</div></div>
    </a>
    <a href="media/index.php" class="card flex items-center gap-4 hover:border-emerald-500/50 transition cursor-pointer">
        <div class="rounded-xl bg-emerald-600/20 p-3"><svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></div>
        <div><div class="text-sm font-bold text-white">Media Library</div><div class="text-xs text-slate-500">Upload images</div></div>
    </a>
    <a href="categories/index.php" class="card flex items-center gap-4 hover:border-amber-500/50 transition cursor-pointer">
        <div class="rounded-xl bg-amber-600/20 p-3"><svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg></div>
        <div><div class="text-sm font-bold text-white">Categories</div><div class="text-xs text-slate-500">Manage topics</div></div>
    </a>
    <a href="comments/index.php" class="card flex items-center gap-4 hover:border-purple-500/50 transition cursor-pointer">
        <div class="rounded-xl bg-purple-600/20 p-3"><svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg></div>
        <div><div class="text-sm font-bold text-white">Comments</div><div class="text-xs text-slate-500"><?= $stats['pending_comments'] ?> pending</div></div>
    </a>
</div>

<div class="grid gap-6 lg:grid-cols-3 mb-8">
    <div class="card lg:col-span-2">
        <h3 class="card-title">Recent Articles</h3>
        <p class="card-desc">Latest 10 articles published on your site</p>
        <?php if (empty($recentArticles)): ?>
            <div class="empty-state py-8">
                <svg class="mx-auto mb-3 w-12 h-12 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                <p class="text-sm">No articles yet.</p>
                <a href="articles/create.php" class="text-brand-400 text-sm hover:underline mt-2 inline-block">Create your first article</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Title</th><th>Status</th><th>Author</th><th>Views</th><th>Date</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($recentArticles as $a): ?>
                        <tr>
                            <td class="font-medium text-white max-w-[200px] truncate"><?= htmlspecialchars($a['title']) ?></td>
                            <td>
                                <?php $s = $a['status']; ?>
                                <span class="<?= $s==='published'?'badge-green':($s==='draft'?'badge-yellow':($s==='scheduled'?'badge-blue':'badge-gray')) ?>"><?= $s ?></span>
                            </td>
                            <td class="text-slate-400"><?= htmlspecialchars($a['author'] ?? '—') ?></td>
                            <td><?= number_format($a['views']) ?></td>
                            <td class="text-slate-400 text-xs"><?= htmlspecialchars(NepaliDate::format($a['published_at'] ?? $a['created_at']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><a href="articles/edit.php?id=<?= $a['id'] ?>" class="text-brand-400 hover:underline text-xs">Edit</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3 class="card-title">Top Articles</h3>
        <p class="card-desc">Most viewed published articles</p>
        <?php if (empty($topArticles)): ?>
            <div class="empty-state py-8"><p class="text-sm">No published articles yet.</p></div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($topArticles as $i => $ta): ?>
                <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-800/30">
                    <span class="mt-0.5 flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-slate-700 text-xs font-bold text-slate-300"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
                    <div class="flex-1 min-w-0">
                        <a href="articles/edit.php?id=<?= $ta['id'] ?>" class="text-sm font-medium text-white hover:text-brand-400 truncate block"><?= htmlspecialchars($ta['title']) ?></a>
                        <div class="text-xs text-slate-500"><?= number_format($ta['views']) ?> views · <?= htmlspecialchars($ta['author'] ?? '—') ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-8">
    <div class="card">
        <h3 class="card-title">Recent Activity</h3>
        <p class="card-desc">Latest actions across the platform</p>
        <?php if (empty($recentActivity)): ?>
            <div class="empty-state py-8"><p class="text-sm">No activity logged yet.</p></div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recentActivity as $log): ?>
                <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-800/30">
                    <div class="w-2 h-2 mt-2 rounded-full bg-brand-400 flex-shrink-0"></div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm text-slate-300"><?= htmlspecialchars($log['action']) ?></div>
                        <div class="text-xs text-slate-500"><?= htmlspecialchars($log['resource_type'] ?? '') ?><?= $log['resource_id'] ? ' #'.htmlspecialchars($log['resource_id']) : '' ?></div>
                    </div>
                    <div class="text-xs text-slate-500 flex-shrink-0"><?= htmlspecialchars(NepaliDate::format($log['created_at'], false, true), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3 class="card-title">System Overview</h3>
        <p class="card-desc">Quick snapshot of your site</p>
        <div class="mt-4 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <span class="text-sm text-slate-400">PHP Version</span>
                <span class="text-sm font-medium text-white"><?= phpversion() ?></span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <span class="text-sm text-slate-400">Database</span>
                <span class="text-sm font-medium text-white">MySQL</span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <span class="text-sm text-slate-400">Total Categories</span>
                <span class="text-sm font-medium text-white"><?= $stats['categories'] ?></span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <span class="text-sm text-slate-400">Total Users</span>
                <span class="text-sm font-medium text-white"><?= $stats['users'] ?></span>
            </div>
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <span class="text-sm text-slate-400">Active Ads</span>
                <span class="text-sm font-medium text-white"><?= $stats['ads'] ?></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-400">Newsletter Subs</span>
                <span class="text-sm font-medium text-white"><?= $subscribers ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
