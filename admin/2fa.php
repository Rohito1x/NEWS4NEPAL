<?php
require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/core/Auth.php';
require_once __DIR__ . '/../backend/core/Security.php';

$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);

Auth::startSession();
Security::generateCsrfToken();

$userId = $_SESSION['2fa_user_id'] ?? null;
$method = $_SESSION['2fa_method'] ?? 'email_otp';
$purpose = $_SESSION['2fa_purpose'] ?? 'two_factor';
$maskedEmail = $_SESSION['2fa_email_masked'] ?? '';
$isSetup = !empty($_GET['setup']);

if ($isSetup && !$userId) {
    $userId = Auth::userId();
}

if (!$userId) {
    header('Location: login.php');
    exit;
}

$error = $_SESSION['2fa_flash_error'] ?? '';
unset($_SESSION['2fa_flash_error']);
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $action = $_POST['action'] ?? 'verify';

    if ($isSetup) {
        $code = trim($_POST['code'] ?? '');
        if ($code === '') {
            $secretData = Auth::generate2FASecret($userId);
            $_SESSION['2fa_secret_data'] = $secretData;
            $success = 'Scan the QR code or enter the secret key in your authenticator app.';
        } else {
            $secretData = $_SESSION['2fa_secret_data'] ?? null;
            if ($secretData) {
                Auth::enable2FA($userId);
                unset($_SESSION['2fa_secret_data']);
                $success = '2FA has been enabled successfully.';
                header('refresh:2;url=index.php');
            } else {
                $error = 'Session expired. Please start the setup again.';
            }
        }
    } elseif ($action === 'resend' && $method === 'email_otp') {
        $resend = Auth::resendEmailOTP($userId, $purpose);
        if ($resend['success']) {
            $success = $resend['message'];
        } else {
            $error = $resend['message'];
        }
    } else {
        $code = trim($_POST['code'] ?? '');
        $result = ($method === 'totp')
            ? Auth::verify2FA($userId, $code)
            : Auth::verifyEmailOTP($userId, $code, $purpose);

        if ($result['success']) {
            header('Location: index.php');
            exit;
        }
        $error = $result['message'] ?? 'Invalid verification code.';
    }
}

$secretData = $_SESSION['2fa_secret_data'] ?? null;
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isSetup ? 'Setup 2FA' : 'OTP Verification' ?> | News4Nepal CMS</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="h-full bg-slate-950 text-slate-100 flex items-center justify-center p-4 relative overflow-hidden">
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-sky-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10">
        <div class="text-center mb-6">
            <a href="../index.php" class="inline-flex items-center gap-3">
                <img src="../assets/images/logo.png?v=2" alt="News4Nepal" class="h-11 w-auto object-contain">
                <span class="text-xl font-black tracking-tight text-white">News4Nepal <span class="text-xs px-2 py-0.5 rounded-full bg-blue-500/20 text-blue-400 font-mono border border-blue-500/30">CMS</span></span>
            </a>
        </div>

        <div class="rounded-3xl border border-slate-800 bg-slate-900/90 backdrop-blur-xl p-8 shadow-2xl">
            <div class="mb-6">
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-sky-400">
                    <?= $method === 'totp' || $isSetup ? 'Two-Factor Security' : 'Brevo Email Verification' ?>
                </p>
                <h1 class="mt-2 text-2xl font-black text-white">
                    <?php
                    if ($isSetup) {
                        echo 'Setup Authenticator 2FA';
                    } elseif ($method === 'totp') {
                        echo 'Two-Factor Authentication';
                    } elseif ($purpose === 'login') {
                        echo 'Verify Login OTP';
                    } else {
                        echo 'Enter Email Verification Code';
                    }
                    ?>
                </h1>
                <p class="mt-2 text-sm text-slate-400">
                    <?php if ($isSetup): ?>
                        Scan the QR code with Google Authenticator or similar.
                    <?php elseif ($method === 'totp'): ?>
                        Enter the 6-digit code from your authenticator app.
                    <?php else: ?>
                        Enter the 6-digit code sent via Brevo to <strong class="text-slate-200"><?= htmlspecialchars($maskedEmail ?: 'your email', ENT_QUOTES, 'UTF-8') ?></strong>. Valid for 10 minutes.
                    <?php endif; ?>
                </p>
            </div>

            <?php if (!empty($error)) : ?>
                <div class="mb-4 rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)) : ?>
                <div class="mb-4 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-4">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="verify">

                <?php if ($isSetup && $secretData): ?>
                    <div class="text-center space-y-4">
                        <div class="bg-white p-4 rounded-2xl inline-block">
                            <img src="https://chart.googleapis.com/chart?chs=200x200&chld=M|0&cht=qr&chl=<?= urlencode($secretData['qr_url']) ?>" alt="QR Code" class="mx-auto">
                        </div>
                        <div class="bg-slate-800 rounded-xl p-4">
                            <p class="text-xs text-slate-400 mb-1">Secret Key</p>
                            <code class="text-sm text-sky-300 break-all"><?= htmlspecialchars($secretData['secret'], ENT_QUOTES, 'UTF-8') ?></code>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold" for="code">Enter 6-digit code to confirm</label>
                            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-center text-2xl font-mono tracking-[0.4em] outline-none focus:border-sky-500" placeholder="000000">
                        </div>
                        <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Enable 2FA</button>
                    </div>
                <?php elseif ($isSetup): ?>
                    <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Generate QR Code</button>
                <?php else: ?>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-300" for="code">6-Digit OTP Code</label>
                        <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-center text-2xl font-mono tracking-[0.4em] text-white outline-none focus:border-sky-500" placeholder="000000">
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-blue-600 hover:bg-blue-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/30 transition">
                        Verify &amp; Sign In →
                    </button>
                <?php endif; ?>
            </form>

            <?php if (!$isSetup && $method === 'email_otp'): ?>
                <form method="post" class="mt-3">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="resend">
                    <button type="submit" class="w-full rounded-2xl border border-slate-700/80 bg-slate-800/60 hover:bg-slate-800 px-4 py-2.5 text-xs font-semibold text-slate-300 transition">
                        Resend Verification Code (60s cooldown)
                    </button>
                </form>
            <?php endif; ?>

            <div class="mt-5 text-center text-xs text-slate-500">
                <a href="login.php" class="text-sky-400 hover:underline">&larr; Back to login</a>
            </div>
        </div>
    </div>
</body>
</html>
