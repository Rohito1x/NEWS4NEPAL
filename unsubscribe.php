<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/include/settings_helper.php';

$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);

$token = trim($_GET['token'] ?? '');
$message = '';
$success = false;

if (!empty($token)) {
    try {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, email, is_active FROM subscriptions WHERE token = :token LIMIT 1");
        $stmt->execute([':token' => $token]);
        $sub = $stmt->fetch();

        if ($sub) {
            if ($sub['is_active']) {
                $db->prepare("UPDATE subscriptions SET is_active = 0, unsubscribed_at = NOW() WHERE id = :id")
                   ->execute([':id' => $sub['id']]);
                $message = "You have been successfully unsubscribed from News4Nepal newsletter updates (" . htmlspecialchars($sub['email']) . ").";
                $success = true;
            } else {
                $message = "Your email (" . htmlspecialchars($sub['email']) . ") is already unsubscribed from our newsletter.";
                $success = true;
            }
        } else {
            $message = "Invalid or expired unsubscribe link.";
        }
    } catch (\Exception $e) {
        $message = "An error occurred while updating your subscription preference.";
    }
} else {
    $message = "No subscription token was provided.";
}

$pageTitle = 'Unsubscribe from Newsletter';
include_once __DIR__ . '/includes/header.php';
?>

<div style="min-height: 50vh; display: flex; align-items: center; justify-content: center; padding: 60px 20px;">
    <div style="max-width: 520px; width: 100%; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 40px; text-align: center; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);">
        <div style="width: 56px; height: 56px; margin: 0 auto 20px auto; border-radius: 50%; background: <?= $success ? '#ecfdf5' : '#fff1f2' ?>; display: flex; align-items: center; justify-content: center; color: <?= $success ? '#059669' : '#e11d48' ?>;">
            <?php if ($success): ?>
                <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <?php else: ?>
                <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <?php endif; ?>
        </div>

        <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 12px;">Newsletter Preferences</h1>
        <p style="color: #64748b; font-size: 14px; line-height: 1.6; margin-bottom: 28px;">
            <?= htmlspecialchars($message) ?>
        </p>

        <a href="index.php" style="display: inline-block; padding: 12px 28px; background: #0f172a; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 14px;">
            Return to Homepage &rarr;
        </a>
    </div>
</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
