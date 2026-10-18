<?php
$pageTitle = 'Advertisements';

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
    $action = $_POST['action'] ?? '';

    if (Auth::hasRole(['super-admin', 'ad-manager'])) {
        if ($action === 'create') {
            $title = trim($_POST['title'] ?? '');
            $position = $_POST['position'] ?? 'sidebar';
            $type = $_POST['type'] ?? 'image';
            $content = $_POST['content'] ?? '';
            $link_url = trim($_POST['link_url'] ?? '');
            $device_target = $_POST['device_target'] ?? 'all';
            $start_date = $_POST['start_date'] ?: null;
            $end_date = $_POST['end_date'] ?: null;
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            $stmt = $pdo->prepare("INSERT INTO advertisements (title, position, type, content, link_url, device_target, start_date, end_date, is_active) VALUES (:title, :pos, :type, :content, :link, :device, :start, :end, :active)");
            $stmt->execute([':title'=>$title, ':pos'=>$position, ':type'=>$type, ':content'=>$content, ':link'=>$link_url, ':device'=>$device_target, ':start'=>$start_date, ':end'=>$end_date, ':active'=>$is_active]);
            Auth::log('create_ad', 'advertisement', null, null, ['title'=>$title, 'position'=>$position]);
        } elseif ($action === 'toggle') {
            $id = $_POST['id'] ?? '';
            $pdo->prepare("UPDATE advertisements SET is_active = NOT is_active WHERE id=:id")->execute([':id'=>$id]);
        } elseif ($action === 'delete') {
            $id = $_POST['id'] ?? '';
            $pdo->prepare("DELETE FROM advertisements WHERE id=:id")->execute([':id'=>$id]);
        }
    }
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

$ads = $pdo->query("SELECT * FROM advertisements ORDER BY created_at DESC")->fetchAll();
$positions = ['header','sidebar','content-top','content-middle','content-bottom','popup','footer','in-article','sticky'];
?>
<div class="page-header">
    <div>
        <h1>Advertisements</h1>
        <p><?= count($ads) ?> ad slots</p>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-[1fr_1.5fr]">
    <div class="card">
        <h3 class="card-title">Create Ad</h3>
        <form method="post" class="space-y-4 mt-4">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div><label class="text-xs text-slate-500">Title</label><input name="title" required class="input mt-1"></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="text-xs text-slate-500">Position</label>
                    <select name="position" class="select mt-1">
                        <?php foreach ($positions as $p): ?><option value="<?= $p ?>"><?= ucfirst(str_replace('-', ' ', $p)) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="text-xs text-slate-500">Type</label>
                    <select name="type" class="select mt-1">
                        <option value="image">Image</option>
                        <option value="google_adsense">Google AdSense</option>
                        <option value="custom_html">Custom HTML</option>
                        <option value="video">Video</option>
                    </select>
                </div>
            </div>
            <div><label class="text-xs text-slate-500">Content (URL or HTML)</label><textarea name="content" rows="3" class="textarea mt-1" placeholder="Image URL, AdSense code, or HTML"></textarea></div>
            <div><label class="text-xs text-slate-500">Link URL</label><input name="link_url" class="input mt-1" placeholder="https://"></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="text-xs text-slate-500">Device Target</label>
                    <select name="device_target" class="select mt-1">
                        <option value="all">All Devices</option>
                        <option value="desktop">Desktop Only</option>
                        <option value="mobile">Mobile Only</option>
                        <option value="tablet">Tablet Only</option>
                    </select>
                </div>
                <div class="flex items-end pb-2"><label class="flex items-center gap-2 text-sm text-slate-400"><input type="checkbox" name="is_active" checked class="rounded border-slate-600 bg-slate-800 text-brand-600"> Active</label></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="text-xs text-slate-500">Start Date</label><input name="start_date" type="date" class="input mt-1"></div>
                <div><label class="text-xs text-slate-500">End Date</label><input name="end_date" type="date" class="input mt-1"></div>
            </div>
            <button type="submit" class="btn-primary">Create Ad</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Title</th><th>Position</th><th>Type</th><th>Device</th><th>Status</th><th>Clicks</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($ads)): ?>
                    <tr><td colspan="7" class="text-center py-8 text-slate-500">No ads yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($ads as $a): ?>
                    <tr>
                        <td class="font-medium text-white"><?= htmlspecialchars($a['title'] ?: '—') ?></td>
                        <td><span class="badge-blue"><?= str_replace('-', ' ', $a['position']) ?></span></td>
                        <td class="text-slate-400"><?= $a['type'] ?></td>
                        <td class="text-xs text-slate-400"><?= $a['device_target'] ?></td>
                        <td><?= $a['is_active'] ? '<span class="badge-green">Active</span>' : '<span class="badge-red">Inactive</span>' ?></td>
                        <td><?= $a['clicks'] ?></td>
                        <td>
                            <div class="flex gap-1">
                                <form method="post" class="inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <button type="submit" class="btn-ghost btn-sm"><?= $a['is_active'] ? 'Disable' : 'Enable' ?></button>
                                </form>
                                <form method="post" class="inline" onsubmit="return confirm('Delete this ad?')">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <button type="submit" class="btn-ghost btn-sm text-red-400">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
