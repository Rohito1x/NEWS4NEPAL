<?php
$pageTitle = 'Audit Log';
require_once __DIR__ . '/includes/header.php';

if (!Auth::hasRole('super-admin')) {
    echo "<div class='empty-state'><p>Only Super Admin can view audit logs.</p></div>";
    require_once __DIR__ . '/includes/footer.php'; exit;
}

$pdo = Database::getConnection();
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$total = $pdo->query("SELECT COUNT(*) as c FROM audit_logs")->fetch()['c'];
$stmt = $pdo->prepare("SELECT al.*, COALESCE(u.full_name,u.username) as user_name FROM audit_logs al LEFT JOIN users u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT " . $limit . " OFFSET " . $offset);
$stmt->execute();
$logs = $stmt->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Audit Log</h1>
        <p><?= number_format($total) ?> total events</p>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Resource</th><th>IP</th></tr></thead>
        <tbody>
            <?php foreach ($logs as $l): ?>
            <tr>
                <td class="text-xs text-slate-400"><?= htmlspecialchars(NepaliDate::format($l['created_at'], false, true), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-slate-300"><?= htmlspecialchars($l['user_name'] ?? '—') ?></td>
                <td class="text-white font-medium"><?= htmlspecialchars($l['action']) ?></td>
                <td class="text-slate-400 text-xs"><?= htmlspecialchars($l['resource_type'] ?? '') ?><?= $l['resource_id'] ? ' #'.htmlspecialchars($l['resource_id']) : '' ?></td>
                <td class="text-xs text-slate-500 font-mono"><?= htmlspecialchars($l['ip_address'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="mt-6 flex justify-center gap-2">
    <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>" class="btn-ghost btn-sm">Previous</a><?php endif; ?>
    <span class="text-sm text-slate-500 py-1.5">Page <?= $page ?> of <?= max(1, ceil($total/$limit)) ?></span>
    <?php if ($page * $limit < $total): ?><a href="?page=<?= $page+1 ?>" class="btn-ghost btn-sm">Next</a><?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
