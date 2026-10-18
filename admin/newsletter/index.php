<?php
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Auth::requireAuth();

$pageTitle = 'Newsletter Management';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['_csrf'] ?? '';
    if (!Security::validateCsrf($csrf)) {
        $error = 'Invalid security token.';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'send') {
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');
        if (empty($subject) || empty($body)) {
            $error = 'Subject and body are required.';
        } else {
            try {
                $db = Database::getConnection();
                $subs = $db->query("SELECT email FROM subscriptions WHERE is_active = 1")->fetchAll();
                $count = count($subs);
                $success = "Newsletter queued for $count subscriber(s). (SMTP sending requires Mailer integration.)";
            } catch (\Exception $e) {
    $error = 'Database error.';
}
        }
    }
}

$subscribers = [];
try {
    $db = Database::getConnection();
    $stmt = $db->query("SELECT * FROM subscriptions ORDER BY subscribed_at DESC LIMIT 50");
    $subscribers = $stmt->fetchAll();
} catch (\Exception $e) {
    $error = 'Database error.';
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Newsletter</h1>
        <p>Manage subscribers and send newsletters.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 px-5 py-4 text-sm font-medium text-red-300"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-sm font-medium text-emerald-300"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="grid gap-6 lg:grid-cols-2">
    <div class="card">
        <h3 class="card-title">Send Newsletter</h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?php echo Security::generateCsrfToken(); ?>">
            <input type="hidden" name="action" value="send">
            <div>
                <label class="input-label">Subject</label>
                <input type="text" name="subject" required class="input" placeholder="Weekly Top Stories">
            </div>
            <div>
                <label class="input-label">Email Body (HTML supported)</label>
                <textarea name="body" rows="8" required class="input" placeholder="Your newsletter content..."></textarea>
            </div>
            <button type="submit" class="btn-primary">Send to All Subscribers</button>
        </form>
    </div>

    <div>
        <div class="mb-4 flex items-center justify-between">
            <h3 class="card-title">Subscribers (<?php echo count($subscribers); ?>)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Subscribed</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscribers as $sub): ?>
                        <tr>
                            <td class="font-medium"><?php echo htmlspecialchars($sub['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <span class="badge-<?php echo $sub['is_active'] ? 'green' : 'red'; ?>">
                                    <?php echo $sub['is_active'] ? 'Active' : 'Unsubscribed'; ?>
                                </span>
                            </td>
                            <td class="text-xs"><?php echo htmlspecialchars($sub['subscribed_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($subscribers)): ?>
                        <tr><td colspan="3" class="text-center text-slate-400">No subscribers yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
