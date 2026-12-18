<?php
require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/core/Auth.php';
require_once __DIR__ . '/../backend/core/Security.php';

$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);

Auth::startSession();
Security::generateCsrfToken();

$error = '';
$showCaptcha = false;
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$emailOtp2faEnabled = Auth::isBrevoEmailOtpEnabled();
$passwordlessOtpEnabled = Auth::isPasswordlessOtpEnabled();
$activeMode = ($_POST['login_mode'] ?? ($_GET['mode'] ?? 'password')) === 'email_otp' && $passwordlessOtpEnabled
    ? 'email_otp'
    : 'password';
$enteredEmail = '';

if (Security::checkBruteForce($ip)) {
    $showCaptcha = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $enteredEmail = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($showCaptcha) {
        Security::requireCaptcha();
    }

    if ($activeMode === 'email_otp') {
        if (!filter_var($enteredEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid admin email address.';
        } else {
            $result = Auth::startPasswordlessOtpLogin($enteredEmail);
            if (!empty($result['needs_2fa'])) {
                header('Location: 2fa.php');
                exit;
            }
            if (!empty($result['needs_verification'])) {
                $error = 'Please verify your email before logging in. <a href="verify-email.php?resend=' . htmlspecialchars($result['user_id'] ?? '', ENT_QUOTES, 'UTF-8') . '" class="text-sky-400 underline">Resend verification</a>';
            } else {
                $error = htmlspecialchars($result['message'] ?? 'Unable to send OTP.', ENT_QUOTES, 'UTF-8');
            }
        }
    } else {
        $result = Auth::login($enteredEmail, $password);

        if ($result['success']) {
            header('Location: index.php');
            exit;
        }

        if (!empty($result['needs_2fa'])) {
            header('Location: 2fa.php');
            exit;
        }

        if (!empty($result['needs_verification'])) {
            $error = 'Please verify your email before logging in. <a href="verify-email.php?resend=' . htmlspecialchars($result['user_id'] ?? '', ENT_QUOTES, 'UTF-8') . '" class="text-sky-400 underline">Resend verification</a>';
        } else {
            $error = htmlspecialchars($result['message'] ?? 'Invalid credentials.', ENT_QUOTES, 'UTF-8');
        }
    }

    if (Security::checkBruteForce($ip)) {
        $showCaptcha = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | News4Nepal CMS</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="h-full bg-slate-950 text-slate-100 flex items-center justify-center p-4 relative overflow-hidden">
    <!-- Ambient Background Glow -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10">
        <!-- Logo and Brand -->
        <div class="text-center mb-8">
            <a href="../index.php" class="inline-flex items-center gap-3 group">
                <img src="../assets/images/logo.png?v=2" alt="News4Nepal" class="h-12 w-auto object-contain transition-transform group-hover:scale-105">
                <span class="text-xl font-black tracking-tight text-white">News4Nepal <span class="text-xs px-2 py-0.5 rounded-full bg-blue-500/20 text-blue-400 font-mono border border-blue-500/30">CMS</span></span>
            </a>
            <p class="text-xs text-slate-400 mt-2 font-medium">Content Management & Editorial Portal</p>
        </div>

        <!-- Login Card -->
        <div class="rounded-2xl border border-slate-800/80 bg-slate-900/90 backdrop-blur-xl p-8 shadow-2xl shadow-black/60">
            <div class="mb-5">
                <h2 class="text-xl font-bold text-white">Welcome back</h2>
                <p class="text-xs text-slate-400 mt-1">Sign in with your credentials to manage news, media, and site settings.</p>
                <?php if ($emailOtp2faEnabled): ?>
                    <div class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-[11px] font-semibold text-emerald-300">
                        <span>🛡️</span>
                        <span>Protected by Brevo 6-digit Email OTP</span>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($passwordlessOtpEnabled): ?>
                <div class="mb-5 grid grid-cols-2 gap-1.5 rounded-xl bg-slate-950/80 p-1 border border-slate-800">
                    <button type="button" id="tabBtnPassword" onclick="switchLoginMode('password')"
                            class="rounded-lg px-3 py-2 text-xs font-semibold transition <?= $activeMode === 'password' ? 'bg-blue-600 text-white shadow' : 'text-slate-400 hover:text-white' ?>">
                        Password
                    </button>
                    <button type="button" id="tabBtnOtp" onclick="switchLoginMode('email_otp')"
                            class="rounded-lg px-3 py-2 text-xs font-semibold transition <?= $activeMode === 'email_otp' ? 'bg-blue-600 text-white shadow' : 'text-slate-400 hover:text-white' ?>">
                        Email OTP
                    </button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)) : ?>
                <div class="mb-5 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-xs font-medium text-red-300 flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-4" id="adminLoginForm">
                <?php echo Security::csrfField(); ?>
                <input type="hidden" name="login_mode" id="loginModeInput" value="<?= htmlspecialchars($activeMode, ENT_QUOTES, 'UTF-8') ?>">

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300 uppercase tracking-wider" for="email">Admin Email</label>
                    <input id="email" name="email" type="email" value="<?= htmlspecialchars($enteredEmail, ENT_QUOTES, 'UTF-8') ?>" required class="w-full rounded-xl border border-slate-700/80 bg-slate-800/90 px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20" placeholder="admin@news4nepal.com">
                </div>

                <div id="passwordFieldGroup" class="<?= $activeMode === 'email_otp' ? 'hidden' : '' ?>">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider" for="password">Password</label>
                        <a href="forgot-password.php" class="text-xs font-medium text-blue-400 hover:text-blue-300 transition">Forgot?</a>
                    </div>
                    <input id="password" name="password" type="password" <?= $activeMode === 'email_otp' ? '' : 'required' ?> class="w-full rounded-xl border border-slate-700/80 bg-slate-800/90 px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20" placeholder="••••••••">
                </div>

                <p id="otpModeHint" class="text-xs text-slate-400 <?= $activeMode === 'email_otp' ? '' : 'hidden' ?>">
                    We'll send a one-time 6-digit verification code to your verified admin email via Brevo.
                </p>

                <?php if ($showCaptcha) : ?>
                    <div class="flex justify-center pt-2">
                        <?php echo Security::captchaWidget(); ?>
                    </div>
                <?php endif; ?>

                <button type="submit" id="loginSubmitBtn" class="w-full mt-2 rounded-xl bg-blue-600 hover:bg-blue-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/30 transition hover:shadow-blue-500/40 active:scale-[0.98]">
                    <?= $activeMode === 'email_otp' ? 'Send 6-Digit Login OTP →' : 'Sign In to Dashboard' ?>
                </button>
            </form>
        </div>

        <div class="mt-6 text-center text-xs text-slate-500 flex items-center justify-center gap-4">
            <a href="../index.php" class="hover:text-slate-300 transition">&larr; Return to Website</a>
            <span>•</span>
            <span>News4Nepal &copy; <?= date('Y') ?></span>
        </div>
    </div>

    <?php if ($passwordlessOtpEnabled): ?>
    <script>
    function switchLoginMode(mode) {
        const modeInput = document.getElementById('loginModeInput');
        const pwGroup = document.getElementById('passwordFieldGroup');
        const pwInput = document.getElementById('password');
        const otpHint = document.getElementById('otpModeHint');
        const submitBtn = document.getElementById('loginSubmitBtn');
        const tabPw = document.getElementById('tabBtnPassword');
        const tabOtp = document.getElementById('tabBtnOtp');

        modeInput.value = mode;
        if (mode === 'email_otp') {
            pwGroup.classList.add('hidden');
            pwInput.removeAttribute('required');
            otpHint.classList.remove('hidden');
            submitBtn.textContent = 'Send 6-Digit Login OTP →';
            tabOtp.className = 'rounded-lg px-3 py-2 text-xs font-semibold transition bg-blue-600 text-white shadow';
            tabPw.className = 'rounded-lg px-3 py-2 text-xs font-semibold transition text-slate-400 hover:text-white';
        } else {
            pwGroup.classList.remove('hidden');
            pwInput.setAttribute('required', 'required');
            otpHint.classList.add('hidden');
            submitBtn.textContent = 'Sign In to Dashboard';
            tabPw.className = 'rounded-lg px-3 py-2 text-xs font-semibold transition bg-blue-600 text-white shadow';
            tabOtp.className = 'rounded-lg px-3 py-2 text-xs font-semibold transition text-slate-400 hover:text-white';
        }
    }
    </script>
    <?php endif; ?>
</body>
</html>
