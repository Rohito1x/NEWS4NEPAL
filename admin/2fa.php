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
$isSetup = $_GET['setup'] ?? false;

if (!$userId && !$isSetup) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    if ($isSetup) {
        $code = trim($_POST['code'] ?? '');
        if (empty($code)) {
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
    } else {
        $code = trim($_POST['code'] ?? '');
        $result = Auth::verify2FA($userId, $code);

        if ($result['success']) {
            header('Location: index.php');
            exit;
        }
        $error = $result['message'] ?? 'Invalid code.';
    }
}

$secretData = $_SESSION['2fa_secret_data'] ?? null;
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication | SwatantraPost</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full bg-slate-950 text-slate-100">
    <div class="flex min-h-full items-center justify-center px-4 py-12">
        <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900/90 p-8 shadow-2xl">
            <div class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-[0.3em] text-sky-400">Security</p>
                <h1 class="mt-3 text-3xl font-black">
                    <?php echo $isSetup ? 'Setup 2FA' : 'Two-Factor Auth'; ?>
                </h1>
                <p class="mt-2 text-sm text-slate-400">
                    <?php echo $isSetup ? 'Scan the QR code with Google Authenticator or similar.' : 'Enter the 6-digit code from your authenticator app.'; ?>
                </p>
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

                <?php if ($isSetup && $secretData): ?>
                    <div class="text-center space-y-4">
                        <div class="bg-white p-4 rounded-2xl inline-block">
                            <img src="https://chart.googleapis.com/chart?chs=200x200&chld=M|0&cht=qr&chl=<?php echo urlencode($secretData['qr_url']); ?>" alt="QR Code" class="mx-auto">
                        </div>
                        <div class="bg-slate-800 rounded-xl p-4">
                            <p class="text-xs text-slate-400 mb-1">Secret Key</p>
                            <code class="text-sm text-sky-300 break-all"><?php echo htmlspecialchars($secretData['secret'], ENT_QUOTES, 'UTF-8'); ?></code>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold" for="code">Enter 6-digit code to confirm</label>
                            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm text-center text-2xl tracking-widest outline-none focus:border-sky-500" placeholder="000000">
                        </div>
                        <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Enable 2FA</button>
                    </div>
                <?php elseif ($isSetup): ?>
                    <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Generate QR Code</button>
                <?php else: ?>
                    <div>
                        <label class="mb-2 block text-sm font-semibold" for="code">Authentication Code</label>
                        <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm text-center text-2xl tracking-widest outline-none focus:border-sky-500" placeholder="000000">
                    </div>
                    <button type="submit" class="w-full rounded-2xl bg-sky-600 px-4 py-3 font-semibold transition hover:bg-sky-500">Verify</button>
                <?php endif; ?>
            </form>

            <div class="mt-4 text-center text-sm text-slate-500">
                <a href="login.php" class="text-sky-400 hover:underline">Back to login</a>
            </div>
        </div>
    </div>
</body>
</html>
