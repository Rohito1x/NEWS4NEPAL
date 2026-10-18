<?php
$pageTitle = 'Analytics';
require_once __DIR__ . '/../includes/header.php';

$pdo = Database::getConnection();
$period = max(1, min(365, (int)($_GET['period'] ?? 7)));

// Article views
$viewsSql = "SELECT n.id, n.title, n.slug, n.views, n.published_at, c.name as category FROM news n LEFT JOIN categories c ON n.category_id=c.id ORDER BY n.views DESC LIMIT 20";
$topArticles = $pdo->query($viewsSql)->fetchAll();

// Daily views
$dailyViews = $pdo->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM analytics_events WHERE event_type='article_view' AND created_at > DATE_SUB(NOW(), INTERVAL $period DAY) GROUP BY DATE(created_at) ORDER BY date")->fetchAll();

// Author performance
$authors = $pdo->query("SELECT COALESCE(u.full_name,u.username) as name, COUNT(n.id) as articles, COALESCE(SUM(n.views),0) as total_views FROM users u LEFT JOIN news n ON u.id=n.author_id WHERE u.is_active=1 GROUP BY u.id ORDER BY total_views DESC LIMIT 10")->fetchAll();

// Device stats
$devices = $pdo->query("SELECT device_type, COUNT(*) as count FROM analytics_events WHERE created_at > DATE_SUB(NOW(), INTERVAL $period DAY) GROUP BY device_type")->fetchAll();

// Total stats
$totalViews = $pdo->query("SELECT COUNT(*) as c FROM analytics_events WHERE event_type='article_view'")->fetch()['c'];
$totalShares = $pdo->query("SELECT COUNT(*) as c FROM analytics_events WHERE event_type='share'")->fetch()['c'];
$totalSearches = $pdo->query("SELECT COUNT(*) as c FROM analytics_events WHERE event_type='search'")->fetch()['c'];
?>
<div class="page-header">
    <div>
        <h1>Analytics</h1>
        <p>Traffic, engagement, and performance metrics</p>
    </div>
    <div class="flex gap-2">
        <a href="index.php?period=7" class="<?= $period==7?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400' ?> px-3 py-1.5 rounded-lg text-xs font-medium transition hover:text-white">7D</a>
        <a href="index.php?period=30" class="<?= $period==30?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400' ?> px-3 py-1.5 rounded-lg text-xs font-medium transition hover:text-white">30D</a>
        <a href="index.php?period=90" class="<?= $period==90?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400' ?> px-3 py-1.5 rounded-lg text-xs font-medium transition hover:text-white">90D</a>
    </div>
</div>

<div class="grid-stats">
    <div class="stat-card"><div class="glow" style="background:#3b82f6"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Page Views</div>
        <div class="mt-2 text-3xl font-black text-brand-400"><?= number_format($totalViews) ?></div>
    </div>
    <div class="stat-card"><div class="glow" style="background:#10b981"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Shares</div>
        <div class="mt-2 text-3xl font-black text-emerald-400"><?= number_format($totalShares) ?></div>
    </div>
    <div class="stat-card"><div class="glow" style="background:#f59e0b"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Searches</div>
        <div class="mt-2 text-3xl font-black text-amber-400"><?= number_format($totalSearches) ?></div>
    </div>
    <div class="stat-card"><div class="glow" style="background:#8b5cf6"></div>
        <div class="text-sm font-bold uppercase tracking-wider text-slate-400">Period</div>
        <div class="mt-2 text-3xl font-black text-purple-400"><?= $period ?> days</div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-8">
    <div class="card">
        <h3 class="card-title">Top Articles</h3>
        <p class="card-desc">Most viewed articles</p>
        <div class="space-y-2">
            <?php foreach ($topArticles as $i => $a): ?>
            <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/30">
                <span class="text-lg font-black text-slate-600 w-6"><?= str_pad($i+1, 2, '0', STR_PAD_LEFT) ?></span>
                <div class="flex-1 min-w-0">
                    <div class="text-sm text-slate-300 truncate"><?= htmlspecialchars($a['title']) ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars($a['category'] ?? '') ?></div>
                </div>
                <span class="text-sm font-bold text-brand-400"><?= number_format($a['views']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card">
        <h3 class="card-title">Author Performance</h3>
        <p class="card-desc">Articles and views by author</p>
        <div class="space-y-3">
            <?php foreach ($authors as $a): ?>
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-brand-600/30 flex items-center justify-center text-xs font-bold"><?= strtoupper(substr($a['name'], 0, 1)) ?></div>
                <div class="flex-1">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-300"><?= htmlspecialchars($a['name']) ?></span>
                        <span class="text-brand-400 font-semibold"><?= number_format($a['total_views']) ?></span>
                    </div>
                    <div class="text-xs text-slate-500"><?= $a['articles'] ?> articles</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card">
    <h3 class="card-title">Device Breakdown</h3>
    <p class="card-desc">Traffic by device type (last <?= $period ?> days)</p>
    <div class="flex gap-8 mt-4">
        <?php 
        $total = array_sum(array_column($devices, 'count')) ?: 1;
        $colors = ['desktop'=>'#3b82f6', 'mobile'=>'#10b981', 'tablet'=>'#f59e0b', 'unknown'=>'#64748b'];
        foreach ($devices as $d): 
            $pct = round($d['count'] / $total * 100);
        ?>
        <div class="text-center">
            <div class="text-2xl font-black" style="color:<?= $colors[$d['device_type']] ?? '#64748b' ?>"><?= $pct ?>%</div>
            <div class="text-xs text-slate-500 mt-1"><?= ucfirst($d['device_type']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
