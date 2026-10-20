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
$cooldown = 60;
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    Security::requireRateLimit(5);

    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT id, full_name, username FROM users WHERE email = :email AND is_active = 1 LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as cnt FROM otp_tokens
                    WHERE user_id = :uid AND purpose = 'password_reset'
                    AND is_used = 0 AND expires_at > NOW()
                    AND created_at > DATE_SUB(NOW(), INTERVAL :cooldown SECOND)
                ");
                $stmt->execute([':uid' => $user['id'], ':cooldown' => $cooldown]);
                $recent = $stmt->fetch();

                if ($recent['cnt'] > 0) {
                    $error = 'Please wait before requesting another code.';
                } else {
                    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $token = hash('sha256', $otp);

                    $stmt = $pdo->prepare("
                        INSERT INTO otp_tokens (user_id, purpose, token, expires_at, ip_address, user_agent)
                        VALUES (:uid, 'password_reset', :token, DATE_ADD(NOW(), INTERVAL 10 MINUTE), :ip, :ua)
                    ");
                    $stmt->execute([
                        ':uid' => $user['id'],
                        ':token' => $token,
                        ':ip' => $ip,
                        ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    ]);

                    $sent = Mailer::sendPasswordReset($email, $otp);

                    if ($sent) {
                        $_SESSION['reset_email'] = $email;
                        $_SESSION['reset_user_id'] = $user['id'];
                        $success = 'A reset code has been sent to your email.';
                        header('refresh:2;url=reset-password.php');
                    } else {
                        $mailerErr = Mailer::getLastError();
                        $error = 'Failed to dispatch email: ' . ($mailerErr ?: 'SMTP delivery error. Please check your mail settings.');
                    }
                }
            } else {
                $error = 'No account found with that email address.';
            }
        } catch (\Exception $e) {
            error_log('Password reset error: ' . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | SwatantraPost</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full bg-slate-950 text-slate-100">
    <div class="flex min-h-full items-center justify-center px-4 py-12">
        <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900/90 p-8 shadow-2xl">
            <div class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-[0.3em] text-sky-400">Recovery</p>
                <h1 class="mt-3 text-3xl font-black">Forgot password</h1>
                <p class="mt-2 text-sm text-slate-400">Enter your email and we'll send you a one-time code to reset your password.</p>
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

            <form method="post" class="space-y-4">
                <?php echo Security::csrfField(); ?>
                <div>
                    <label class="mb-2 block text-sm font-semibold" for="email">Email address</label>
                    <input id="email" name="email" type="email" required class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm outline-none focus:border-sky-500" placeholder="admin@swatantrapost.com">
                </div>
                <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Send reset code</button>
            </form>

            <div class="mt-4 text-center text-sm text-slate-500">
                <a href="login.php" class="text-sky-400 hover:underline">Back to login</a>
            </div>
        </div>
    </div>
</body>
</html>
