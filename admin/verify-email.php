<?php
require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/core/Auth.php';
require_once __DIR__ . '/../backend/core/Security.php';
require_once __DIR__ . '/../backend/core/Mailer.php';

$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
Mailer::init($config['mail']);

Auth::startSession();
Security::generateCsrfToken();

$error = '';
$success = '';

$token = $_GET['token'] ?? null;
$resendUserId = $_GET['resend'] ?? null;

if ($token) {
    if (Auth::verifyEmail($token)) {
        $success = 'Email verified successfully. You can now log in.';
        header('refresh:2;url=login.php');
    } else {
        $error = 'Invalid or expired verification link.';
    }
}

if ($resendUserId) {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, email, full_name, verification_token FROM users WHERE id = :id AND email_verified_at IS NULL LIMIT 1");
        $stmt->execute([':id' => $resendUserId]);
        $user = $stmt->fetch();

        if ($user) {
            $token = $user['verification_token'] ?: bin2hex(random_bytes(32));
            if (!$user['verification_token']) {
                $stmt = $pdo->prepare("UPDATE users SET verification_token = :token WHERE id = :id");
                $stmt->execute([':token' => $token, ':id' => $user['id']]);
            }

            $verifyLink = $config['app']['url'] . '/admin/verify-email.php?token=' . $token;
            Mailer::sendWelcome($user['email'], $user['full_name'] ?: $user['email'], $verifyLink);
            $success = 'Verification email resent. Please check your inbox.';
        } else {
            $error = 'User not found or already verified.';
        }
    } catch (\Exception $e) {
        error_log('Resend verification error: ' . $e->getMessage());
        $error = 'Failed to resend verification email.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email | SwatantraPost</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full bg-slate-950 text-slate-100">
    <div class="flex min-h-full items-center justify-center px-4 py-12">
        <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900/90 p-8 shadow-2xl text-center">
            <div class="mb-6">
                <h1 class="mt-3 text-3xl font-black">Email verification</h1>
            </div>

            <?php if (!empty($error)) : ?>
                <div class="mb-4 rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)) : ?>
                <div class="mb-4 rounded-2xl border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-300">
                    <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if (!$token && !$resendUserId && empty($success) && empty($error)): ?>
                <div class="text-slate-400 text-sm mb-4">
                    <p>Please check your email for a verification link.</p>
                    <p class="mt-2">If you didn't receive the email, please contact the administrator.</p>
                </div>
            <?php endif; ?>

            <div class="mt-4 text-sm text-slate-500">
                <a href="login.php" class="text-sky-400 hover:underline">Back to login</a>
            </div>
        </div>
    </div>
</body>
</html>
