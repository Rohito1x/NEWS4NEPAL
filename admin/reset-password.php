<?php
require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/core/Auth.php';
require_once __DIR__ . '/../backend/core/Security.php';

$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);

Auth::startSession();
Security::generateCsrfToken();

$email = $_SESSION['reset_email'] ?? null;
$userId = $_SESSION['reset_user_id'] ?? null;

if (!$email || !$userId) {
    header('Location: forgot-password.php');
    exit;
}

$error = '';
$success = '';
$step = isset($_SESSION['reset_verified']) ? 'password' : 'otp';
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    Security::requireRateLimit(5);

    if ($step === 'otp') {
        $otp = trim($_POST['otp'] ?? '');
        $otpHash = hash('sha256', $otp);

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                SELECT id FROM otp_tokens
                WHERE user_id = :uid AND purpose = 'password_reset'
                AND token = :token AND is_used = 0 AND expires_at > NOW()
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([':uid' => $userId, ':token' => $otpHash]);
            $token = $stmt->fetch();

            if ($token) {
                $stmt = $pdo->prepare("UPDATE otp_tokens SET is_used = 1 WHERE id = :id");
                $stmt->execute([':id' => $token['id']]);
                $_SESSION['reset_verified'] = true;
                $step = 'password';
                $success = 'Code verified. Enter your new password.';
            } else {
                $error = 'Invalid or expired code.';
            }
        } catch (\Exception $e) {
            error_log('Reset error: ' . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        $validationErrors = Security::validatePassword($password);
        if (!empty($validationErrors)) {
            $error = implode('<br>', $validationErrors);
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            Auth::updatePassword($userId, $password);

            Auth::log('password_reset', 'user', $userId, null, ['email' => $email]);

            unset($_SESSION['reset_email'], $_SESSION['reset_user_id'], $_SESSION['reset_verified']);

            $success = 'Password has been reset successfully.';
            header('refresh:2;url=login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | SwatantraPost</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full bg-slate-950 text-slate-100">
    <div class="flex min-h-full items-center justify-center px-4 py-12">
        <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900/90 p-8 shadow-2xl">
            <div class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-[0.3em] text-sky-400">Reset password</p>
                <h1 class="mt-3 text-3xl font-black">
                    <?php echo $step === 'otp' ? 'Enter reset code' : 'New password'; ?>
                </h1>
                <p class="mt-2 text-sm text-slate-400">
                    <?php echo $step === 'otp' ? 'Check your email for the 6-digit code.' : 'Choose a strong password for your account.'; ?>
                </p>
            </div>

            <?php if (!empty($error)) : ?>
                <div class="mb-4 rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)) : ?>
                <div class="mb-4 rounded-2xl border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-300">
                    <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-4">
                <?php echo Security::csrfField(); ?>

                <?php if ($step === 'otp'): ?>
                    <div>
                        <label class="mb-2 block text-sm font-semibold" for="otp">One-time code (sent to <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>)</label>
                        <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm text-center text-2xl tracking-widest outline-none focus:border-sky-500" placeholder="000000">
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Verify code</button>
                <?php else: ?>
                    <div>
                        <label class="mb-2 block text-sm font-semibold" for="password">New password</label>
                        <input id="password" name="password" type="password" required minlength="8" class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm outline-none focus:border-sky-500" placeholder="At least 8 characters">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold" for="password_confirm">Confirm password</label>
                        <input id="password_confirm" name="password_confirm" type="password" required minlength="8" class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm outline-none focus:border-sky-500" placeholder="Repeat your password">
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Reset password</button>
                <?php endif; ?>
            </form>

            <div class="mt-4 text-center text-sm text-slate-500">
                <a href="login.php" class="text-sky-400 hover:underline">Back to login</a>
            </div>
        </div>
    </div>
</body>
</html>
