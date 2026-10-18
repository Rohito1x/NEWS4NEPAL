<?php
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Auth::requireAuth();

$user = Auth::user();
$pageTitle = 'Polls Management';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf = $_POST['_csrf'] ?? '';
    if (!Security::validateCsrf($csrf)) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($_POST['action'] === 'create') {
        $question = trim($_POST['question'] ?? '');
        $options = array_filter(array_map('trim', explode("\n", $_POST['options'] ?? '')));
        if (empty($question) || count($options) < 2) {
            $error = 'Poll requires a question and at least 2 options.';
        } else {
            try {
                $db = Database::getConnection();
                $slug = 'poll-' . substr(bin2hex(random_bytes(8)), 0, 16);
                $stmt = $db->prepare("INSERT INTO polls (question, slug, status, created_by) VALUES (:q, :slug, 'active', :uid)");
                $stmt->execute([':q' => $question, ':slug' => $slug, ':uid' => $user['id']]);
                $pollId = $db->lastInsertId();

                $optStmt = $db->prepare("INSERT INTO poll_options (poll_id, label, sort_order) VALUES (:pid, :label, :ord)");
                foreach ($options as $i => $opt) {
                    $optStmt->execute([':pid' => $pollId, ':label' => $opt, ':ord' => $i]);
                }

                $success = 'Poll created successfully!';
            } catch (\Exception $e) {
    $error = 'Database error loading polls: ' . $e->getMessage();
}
        }
    } elseif ($_POST['action'] === 'toggle') {
        $id = (int)$_POST['id'];
        $status = $_POST['status'] === 'active' ? 'active' : 'closed';
        try {
            $db = Database::getConnection();
            $db->prepare("UPDATE polls SET status = :s WHERE id = :id")->execute([':s' => $status, ':id' => $id]);
            $success = 'Poll status updated.';
        } catch (\Exception $e) {
            $error = 'Database error.';
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        try {
            $db = Database::getConnection();
            $db->prepare("DELETE FROM polls WHERE id = :id")->execute([':id' => $id]);
            $success = 'Poll deleted.';
        } catch (\Exception $e) {
            $error = 'Database error.';
        }
    }
}

$polls = [];
try {
    $db = Database::getConnection();
    $stmt = $db->query("
        SELECT p.*, u.full_name as creator_name,
               (SELECT COUNT(*) FROM poll_votes WHERE poll_id = p.id) as total_votes
        FROM polls p
        LEFT JOIN users u ON p.created_by = u.id
        ORDER BY p.created_at DESC
    ");
    $polls = $stmt->fetchAll();
} catch (\Exception $e) {
    $error = 'Database error loading polls: ' . $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Polls Management</h1>
        <p>Create and manage reader polls.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 px-5 py-4 text-sm font-medium text-red-300"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-sm font-medium text-emerald-300"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="card mb-8">
    <h3 class="card-title">Create New Poll</h3>
    <form method="POST" class="space-y-4">
        <input type="hidden" name="_csrf" value="<?php echo Security::generateCsrfToken(); ?>">
        <input type="hidden" name="action" value="create">
        <div>
            <label class="input-label">Question</label>
            <input type="text" name="question" required class="input" placeholder="What do you think about...?">
        </div>
        <div>
            <label class="input-label">Options (one per line)</label>
            <textarea name="options" rows="4" required class="input" placeholder="Option 1&#10;Option 2&#10;Option 3"></textarea>
        </div>
        <button type="submit" class="btn-primary">Create Poll</button>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Question</th>
                <th>Status</th>
                <th>Votes</th>
                <th>Created By</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($polls as $poll): ?>
                <tr>
                    <td class="font-medium"><?php echo htmlspecialchars($poll['question'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <span class="badge-<?php echo $poll['status'] === 'active' ? 'green' : ($poll['status'] === 'closed' ? 'yellow' : 'gray'); ?>">
                            <?php echo ucfirst($poll['status']); ?>
                        </span>
                    </td>
                    <td><?php echo (int)$poll['total_votes']; ?></td>
                    <td><?php echo htmlspecialchars($poll['creator_name'] ?? 'System', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="text-xs"><?php echo htmlspecialchars($poll['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <div class="flex gap-2">
                            <?php if ($poll['status'] === 'active'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="_csrf" value="<?php echo Security::generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo $poll['id']; ?>">
                                    <input type="hidden" name="status" value="closed">
                                    <button type="submit" class="btn-ghost text-xs">Close</button>
                                </form>
                            <?php elseif ($poll['status'] === 'closed'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="_csrf" value="<?php echo Security::generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo $poll['id']; ?>">
                                    <input type="hidden" name="status" value="active">
                                    <button type="submit" class="btn-ghost text-xs">Reopen</button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this poll?');">
                                <input type="hidden" name="_csrf" value="<?php echo Security::generateCsrfToken(); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $poll['id']; ?>">
                                <button type="submit" class="btn-danger text-xs">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($polls)): ?>
                <tr><td colspan="6" class="text-center text-slate-400">No polls created yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
