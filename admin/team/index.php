<?php
$pageTitle = 'Team Members';

require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';
require_once __DIR__ . '/../../backend/core/FileUpload.php';
require_once __DIR__ . '/../../backend/include/team_store.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
FileUpload::init($config['upload']);
Auth::startSession();
Auth::requireAuth();

$pdo = Database::getConnection();
TeamStore::ensureTable($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_member') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $role = trim($_POST['role'] ?? '');

        if ($name === '' || $role === '') {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Member Name and Role / Designation are required.'];
            header('Location: index.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }

        $photo = !empty($_POST['remove_photo']) ? null : (trim($_POST['existing_photo'] ?? '') ?: null);

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = FileUpload::upload($_FILES['photo'], 'team', ['watermark' => false]);
            if ($uploadResult['success']) {
                $photo = $uploadResult['path'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Photo upload failed: ' . $uploadResult['error']];
                header('Location: index.php' . ($id > 0 ? '?edit=' . $id : ''));
                exit;
            }
        }

        $savedId = TeamStore::save($pdo, [
            'name'            => $name,
            'role'            => $role,
            'department'      => $_POST['department'] ?? 'Editorial',
            'bio'             => $_POST['bio'] ?? '',
            'photo'           => $photo,
            'email'           => $_POST['email'] ?? '',
            'phone'           => $_POST['phone'] ?? '',
            'social_facebook' => $_POST['social_facebook'] ?? '',
            'social_x'        => $_POST['social_x'] ?? '',
            'social_linkedin' => $_POST['social_linkedin'] ?? '',
            'sort_order'      => (int)($_POST['sort_order'] ?? 0),
            'is_active'       => isset($_POST['is_active']) ? 1 : 0,
        ], $id);

        Auth::log($id > 0 ? 'update_team_member' : 'create_team_member', 'team_members', (string)$savedId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => $id > 0 ? 'Team member updated successfully.' : 'New team member added successfully.'];
        header('Location: index.php');
        exit;
    }

    if ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            TeamStore::toggleActive($pdo, $id);
            Auth::log('toggle_team_member', 'team_members', (string)$id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Team member visibility updated.'];
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete_member') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            TeamStore::delete($pdo, $id);
            Auth::log('delete_team_member', 'team_members', (string)$id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Team member removed successfully.'];
        }
        header('Location: index.php');
        exit;
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editMember = $editId > 0 ? TeamStore::getById($pdo, $editId) : null;
$members = TeamStore::getAll($pdo, false);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Team Members</h1>
        <p class="text-sm text-slate-400 mt-1">Manage editors, journalists, leadership, and staff profiles shown on the website.</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="<?= $siteRoot ?>/team.php" target="_blank" class="btn-ghost">View Live Team Page ↗</a>
        <?php if ($editMember): ?>
            <a href="index.php" class="btn-primary">+ Add New Member</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr] items-start">
    <!-- TEAM LIST -->
    <div class="card">
        <h3 class="card-title text-white mb-4">Current Team (<?= count($members) ?>)</h3>

        <?php if (empty($members)): ?>
            <div class="empty-state py-10">
                <p>No team members added yet. Add your first team profile using the form.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Department</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $m):
                            $thumbUrl = !empty($m['photo']) ? $siteRoot . '/' . ltrim($m['photo'], '/') : $siteRoot . '/assets/images/logo.png?v=2';
                        ?>
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="<?= htmlspecialchars($thumbUrl, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>"
                                         class="w-11 h-11 rounded-full object-cover object-top border border-slate-700 bg-slate-800 flex-shrink-0"
                                         onerror="this.src='<?= htmlspecialchars($siteRoot, ENT_QUOTES, 'UTF-8') ?>/assets/images/logo.png?v=2';">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-white truncate"><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-xs text-slate-400 truncate"><?= htmlspecialchars($m['role'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-xs text-slate-300"><?= htmlspecialchars($m['department'] ?? 'Editorial', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-xs font-mono text-slate-400"><?= (int)($m['sort_order'] ?? 0) ?></td>
                            <td>
                                <span class="badge <?= !empty($m['is_active']) ? 'badge-success' : 'badge-warning' ?>">
                                    <?= !empty($m['is_active']) ? 'Visible' : 'Hidden' ?>
                                </span>
                            </td>
                            <td class="space-x-1 whitespace-nowrap">
                                <a href="index.php?edit=<?= (int)$m['id'] ?>#teamFormCard" class="btn-sm bg-slate-800 text-slate-200 hover:bg-slate-700 inline-block">Edit</a>
                                <form method="post" class="inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="btn-sm bg-slate-800 text-slate-300 hover:bg-slate-700">
                                        <?= !empty($m['is_active']) ? 'Hide' : 'Show' ?>
                                    </button>
                                </form>
                                <form method="post" class="inline" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($m['name']), ENT_QUOTES, 'UTF-8') ?> from team?')">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="delete_member">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="btn-sm bg-red-900/30 text-red-400 hover:bg-red-900/50">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- ADD / EDIT FORM -->
    <div class="card" id="teamFormCard">
        <h3 class="card-title text-white mb-2">
            <?= $editMember ? 'Edit Member: ' . htmlspecialchars($editMember['name'], ENT_QUOTES, 'UTF-8') : 'Add Team Member' ?>
        </h3>
        <p class="text-xs text-slate-400 mb-5">Team profiles appear on the Team page and About Us section.</p>

        <form method="post" enctype="multipart/form-data" class="space-y-4">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="save_member">
            <input type="hidden" name="id" value="<?= $editMember ? (int)$editMember['id'] : 0 ?>">
            <input type="hidden" name="existing_photo" value="<?= htmlspecialchars($editMember['photo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="input-label">Full Name *</label>
                    <input name="name" value="<?= htmlspecialchars($editMember['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input" placeholder="e.g. Ranjeet Pandey" required>
                </div>
                <div>
                    <label class="input-label">Role / Designation *</label>
                    <input name="role" value="<?= htmlspecialchars($editMember['role'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input" placeholder="e.g. Founder & Editor-in-Chief" required>
                </div>
                <div>
                    <label class="input-label">Department</label>
                    <select name="department" class="select">
                        <?php
                        $departments = ['Leadership & Editorial', 'Editorial', 'Reporting Desk', 'Digital Media', 'Photography & Visuals', 'Technology', 'Management'];
                        $currentDept = $editMember['department'] ?? 'Leadership & Editorial';
                        if (!in_array($currentDept, $departments, true)) {
                            $departments[] = $currentDept;
                        }
                        foreach ($departments as $dept): ?>
                            <option value="<?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>" <?= $currentDept === $dept ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="input-label">Display Order</label>
                    <input name="sort_order" type="number" value="<?= (int)($editMember['sort_order'] ?? (count($members) + 1)) ?>" class="input">
                </div>
            </div>

            <div>
                <label class="input-label">Profile Photo</label>
                <?php if (!empty($editMember['photo'])): ?>
                    <div class="flex items-center gap-3 mb-2 p-2.5 rounded-lg bg-slate-900 border border-slate-800">
                        <img src="<?= htmlspecialchars($siteRoot . '/' . ltrim($editMember['photo'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                             alt="" class="w-12 h-12 rounded-full object-cover object-top border border-slate-700">
                        <label class="text-xs text-red-400 flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remove_photo" value="1">
                            Remove current photo
                        </label>
                    </div>
                <?php endif; ?>
                <input name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="input text-xs py-2">
            </div>

            <div>
                <label class="input-label">Short Bio</label>
                <textarea name="bio" rows="3" class="textarea" placeholder="Brief introduction, beat, or editorial role..."><?= htmlspecialchars($editMember['bio'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="input-label">Email</label>
                    <input name="email" type="email" value="<?= htmlspecialchars($editMember['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input" placeholder="name@news4nepal.com">
                </div>
                <div>
                    <label class="input-label">Phone</label>
                    <input name="phone" value="<?= htmlspecialchars($editMember['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input" placeholder="+977-98XXXXXXXX">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="input-label">Facebook URL</label>
                    <input name="social_facebook" value="<?= htmlspecialchars($editMember['social_facebook'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input" placeholder="https://facebook.com/...">
                </div>
                <div>
                    <label class="input-label">X / Twitter URL</label>
                    <input name="social_x" value="<?= htmlspecialchars($editMember['social_x'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input" placeholder="https://x.com/...">
                </div>
                <div>
                    <label class="input-label">LinkedIn URL</label>
                    <input name="social_linkedin" value="<?= htmlspecialchars($editMember['social_linkedin'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input" placeholder="https://linkedin.com/in/...">
                </div>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-slate-300 cursor-pointer pt-1">
                <input type="checkbox" name="is_active" value="1" <?= (!isset($editMember) || !empty($editMember['is_active'])) ? 'checked' : '' ?>>
                Show this member publicly on website
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="btn-primary">
                    <?= $editMember ? 'Update Member' : 'Add Team Member' ?>
                </button>
                <?php if ($editMember): ?>
                    <a href="index.php" class="btn-ghost">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
