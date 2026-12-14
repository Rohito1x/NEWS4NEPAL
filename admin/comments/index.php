<?php
$pageTitle = 'Comments';

require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
Auth::startSession();

$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    if (Auth::hasRole(['super-admin', 'moderator', 'editor'])) {
        $action = $_POST['action'] ?? '';
        $id = $_POST['id'] ?? '';

        if ($action === 'approve') {
            $pdo->prepare("UPDATE comments SET status='approved', moderated_by=:uid, moderated_at=NOW() WHERE id=:id")->execute([':uid'=>Auth::userId(), ':id'=>$id]);
        } elseif ($action === 'spam') {
            $pdo->prepare("UPDATE comments SET status='spam', moderated_by=:uid, moderated_at=NOW() WHERE id=:id")->execute([':uid'=>Auth::userId(), ':id'=>$id]);
        } elseif ($action === 'delete') {
            $pdo->prepare("UPDATE comments SET status='deleted' WHERE id=:id")->execute([':id'=>$id]);
        }
    }
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

$filter = $_GET['filter'] ?? 'pending';
$where = $filter === 'all' ? '' : "WHERE co.status = :status";
$sql = "SELECT co.*, n.title as news_title, n.slug as news_slug FROM comments co LEFT JOIN news n ON co.news_id=n.id $where ORDER BY co.created_at DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
if ($filter !== 'all') $stmt->execute([':status' => $filter]);
else $stmt->execute();
$comments = $stmt->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Comments</h1>
        <p>Moderate reader comments</p>
    </div>
</div>

<div class="flex gap-2 mb-6 flex-wrap">
    <a href="index.php?filter=pending" class="<?= $filter==='pending'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">Pending</a>
    <a href="index.php?filter=approved" class="<?= $filter==='approved'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">Approved</a>
    <a href="index.php?filter=spam" class="<?= $filter==='spam'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">Spam</a>
    <a href="index.php?filter=all" class="<?= $filter==='all'?'bg-brand-600/20 text-brand-400':'bg-slate-800 text-slate-400 hover:text-white' ?> px-4 py-2 rounded-xl text-sm font-medium transition">All</a>
</div>

<div class="space-y-4">
    <?php if (empty($comments)): ?>
        <div class="empty-state py-12"><p>No comments found.</p></div>
    <?php else: ?>
        <?php foreach ($comments as $c): ?>
        <div class="card <?= $c['status']==='pending'?'border-amber-500/30':($c['status']==='spam'?'border-red-500/30':'') ?>">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <span class="font-semibold text-white"><?= htmlspecialchars($c['guest_name'] ?: ($c['user_id'] ? 'User' : 'Anonymous')) ?></span>
                    <span class="text-xs text-slate-500 ml-2"><?= htmlspecialchars(NepaliDate::format($c['created_at'], false, true), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="ml-2 badge <?= $c['status']==='approved'?'badge-green':($c['status']==='pending'?'badge-yellow':($c['status']==='spam'?'badge-red':'badge-gray')) ?>"><?= $c['status'] ?></span>
                </div>
                <div class="flex gap-1">
                    <?php if ($c['status'] !== 'approved'): ?>
                    <form method="post" class="inline">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn-sm bg-emerald-600/20 text-emerald-400 rounded-lg hover:bg-emerald-600/30">Approve</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($c['status'] !== 'spam'): ?>
                    <form method="post" class="inline">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="spam"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn-sm bg-red-600/20 text-red-400 rounded-lg hover:bg-red-600/30">Spam</button>
                    </form>
                    <?php endif; ?>
                    <form method="post" class="inline" onsubmit="return confirm('Delete this comment?')">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn-sm bg-slate-700 text-slate-400 rounded-lg hover:bg-slate-600">Delete</button>
                    </form>
                </div>
            </div>
            <p class="text-sm text-slate-300 mb-2"><?= nl2br(htmlspecialchars($c['content'])) ?></p>
            <p class="text-xs text-slate-500">on: <a href="<?= $siteRoot ?>/news-detail.php?slug=<?= urlencode($c['news_slug'] ?? '') ?>" class="text-brand-400 hover:underline"><?= htmlspecialchars(mb_substr($c['news_title'] ?? 'Unknown article', 0, 60)) ?></a></p>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
