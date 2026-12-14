<?php
$pageTitle = 'Users';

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

    if (Auth::hasRole('super-admin')) {
        if ($action === 'create') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role_id = (int)$_POST['role_id'];
            $full_name = trim($_POST['full_name'] ?? '');

            if ($username && $email && $password) {
                $id = sprintf('%s-%s-%s-%s-%s', substr(bin2hex(random_bytes(4)),0,8), substr(bin2hex(random_bytes(2)),0,4), substr(bin2hex(random_bytes(2)),0,4), substr(bin2hex(random_bytes(2)),0,4), substr(bin2hex(random_bytes(6)),0,12));
                $stmt = $pdo->prepare("INSERT INTO users (id, username, email, password, role_id, full_name, email_verified_at) VALUES (:id, :username, :email, :password, :role_id, :full_name, NOW())");
                $stmt->execute([':id'=>$id, ':username'=>$username, ':email'=>$email, ':password'=>password_hash($password, PASSWORD_ARGON2ID), ':role_id'=>$role_id, ':full_name'=>$full_name]);
                Auth::log('create_user', 'user', $id, null, ['username'=>$username, 'role_id'=>$role_id]);
                $_SESSION['flash'] = ['type'=>'success', 'message'=>'User created.'];
            }
        } elseif ($action === 'toggle_active') {
            $uid = $_POST['user_id'] ?? '';
            $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = :id");
            $stmt->execute([':id'=>$uid]);
        } elseif ($action === 'reset_password') {
            $uid = $_POST['user_id'] ?? '';
            $newpw = bin2hex(random_bytes(4));
            $stmt = $pdo->prepare("UPDATE users SET password = :pw WHERE id = :id");
            $stmt->execute([':pw'=>password_hash($newpw, PASSWORD_ARGON2ID), ':id'=>$uid]);
            $userStmt = $pdo->prepare("SELECT email FROM users WHERE id=:id");
            $userStmt->execute([':id'=>$uid]);
            if ($userStmt->fetch()) {
                Auth::log('reset_password', 'user', $uid);
                $_SESSION['flash'] = ['type'=>'success', 'message'=>"Password reset. New password: $newpw"];
            }
        } elseif ($action === 'edit') {
            $uid = $_POST['user_id'] ?? '';
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role_id = (int)$_POST['role_id'];
            if ($uid && $email) {
                $stmt = $pdo->prepare("UPDATE users SET full_name = :fn, email = :email, role_id = :rid WHERE id = :id");
                $stmt->execute([':fn'=>$full_name, ':email'=>$email, ':rid'=>$role_id, ':id'=>$uid]);
                Auth::log('edit_user', 'user', $uid, null, ['full_name'=>$full_name, 'email'=>$email, 'role_id'=>$role_id]);
                $_SESSION['flash'] = ['type'=>'success', 'message'=>'User updated.'];
            }
        } elseif ($action === 'delete') {
            $uid = $_POST['user_id'] ?? '';
            if ($uid && $uid !== ($user['id'] ?? '')) {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute([':id'=>$uid]);
                Auth::log('delete_user', 'user', $uid);
                $_SESSION['flash'] = ['type'=>'success', 'message'=>'User deleted.'];
            } else {
                $_SESSION['flash'] = ['type'=>'error', 'message'=>'Cannot delete yourself.'];
            }
        }
    }
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

if (!Auth::hasRole('super-admin')) {
    echo "<div class='empty-state'><p>Only Super Admin can manage users.</p></div>";
    require_once __DIR__ . '/../includes/footer.php'; exit;
}

$users = $pdo->query("SELECT u.*, r.name as role_name, r.slug as role_slug FROM users u JOIN roles r ON u.role_id=r.id ORDER BY u.created_at DESC")->fetchAll();
$roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Users</h1>
        <p><?= count($users) ?> registered users</p>
    </div>
</div>

<div class="card mb-8">
    <h3 class="card-title">Create New User</h3>
    <form method="post" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 mt-4">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="create">
        <input name="username" placeholder="Username" required class="input">
        <input name="email" type="email" placeholder="Email" required class="input">
        <input name="full_name" placeholder="Full Name" class="input">
        <select name="role_id" class="select">
            <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="flex gap-2">
            <input name="password" type="text" value="<?= bin2hex(random_bytes(3)) ?>" required class="input flex-1">
            <button type="submit" class="btn-primary">Create</button>
        </div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>2FA</th><th>Status</th><th>Last Login</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td class="font-medium text-white">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-brand-600/30 flex items-center justify-center text-xs font-bold"><?= strtoupper(substr($u['full_name'] ?: $u['username'], 0, 1)) ?></div>
                        <div><?= htmlspecialchars($u['full_name'] ?: $u['username']) ?></div>
                    </div>
                </td>
                <td class="text-slate-400"><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge-blue"><?= htmlspecialchars($u['role_name']) ?></span></td>
                <td><?= $u['two_factor_enabled'] ? '<span class="badge-green">Enabled</span>' : '<span class="badge-gray">Off</span>' ?></td>
                <td><?= $u['is_active'] ? '<span class="badge-green">Active</span>' : '<span class="badge-red">Disabled</span>' ?></td>
                <td class="text-xs text-slate-400"><?= $u['last_login_at'] ? htmlspecialchars(NepaliDate::format($u['last_login_at'], false, true), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                <td class="text-xs text-slate-400"><?= htmlspecialchars(NepaliDate::format($u['created_at']), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <div class="flex gap-1">
                        <form method="post" class="inline">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn-ghost btn-sm <?= $u['is_active'] ? 'text-red-400' : 'text-green-400' ?>"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                        <button type="button" onclick="openEditModal('<?= $u['id'] ?>', '<?= htmlspecialchars($u['full_name'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>', '<?= $u['role_id'] ?>')" class="btn-ghost btn-sm text-brand-400">Edit</button>
                        <form method="post" class="inline" onsubmit="return confirm('Reset password for <?= htmlspecialchars($u['username']) ?>?')">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn-ghost btn-sm">Reset PW</button>
                        </form>
                        <?php if ($u['id'] !== ($user['id'] ?? '')): ?>
                        <form method="post" class="inline" onsubmit="return confirm('Delete user <?= htmlspecialchars($u['username']) ?>? This cannot be undone.')">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn-ghost btn-sm text-red-400">Delete</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="editModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm">
    <div class="w-full max-w-lg rounded-2xl border border-slate-700 bg-slate-900 p-6 shadow-2xl">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-bold text-white">Edit User</h3>
            <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-white">&times;</button>
        </div>
        <form method="post" class="space-y-4">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" id="editUserId">
            <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-400">Full Name</label>
                <input name="full_name" id="editFullName" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-400">Email</label>
                <input name="email" id="editEmail" type="email" required class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-400">Role</label>
                <select name="role_id" id="editRoleId" class="select">
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="btn-ghost">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<script>
function openEditModal(id, fullName, email, roleId) {
    document.getElementById('editUserId').value = id;
    document.getElementById('editFullName').value = fullName;
    document.getElementById('editEmail').value = email;
    document.getElementById('editRoleId').value = roleId;
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
}
function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}
document.getElementById('editModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
