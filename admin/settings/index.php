<?php
$pageTitle = 'Settings';

require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';
require_once __DIR__ . '/../../backend/include/settings_helper.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
Auth::startSession();

$pdo = Database::getConnection();

// Default CMS settings to ensure every section is available
$defaultSettings = [
    // General
    ['group' => 'general', 'key' => 'site_name', 'value' => 'News4Nepal'],
    ['group' => 'general', 'key' => 'site_tagline', 'value' => 'Independent journalism with bold storytelling.'],
    ['group' => 'general', 'key' => 'site_email', 'value' => 'ranjeetpandeydigital@gmail.com'],
    ['group' => 'general', 'key' => 'site_phone', 'value' => '+977-1-4400000'],
    ['group' => 'general', 'key' => 'site_address', 'value' => 'Kathmandu, Nepal'],
    ['group' => 'general', 'key' => 'site_timezone', 'value' => 'Asia/Kathmandu'],
    ['group' => 'general', 'key' => 'site_language', 'value' => 'en'],
    ['group' => 'general', 'key' => 'site_status', 'value' => 'online'],

    // Appearance & Layout
    ['group' => 'appearance', 'key' => 'header_color', 'value' => '#27F56F'],
    ['group' => 'appearance', 'key' => 'footer_color', 'value' => '#27F56F'],
    ['group' => 'appearance', 'key' => 'accent_color', 'value' => '#e8231a'],
    ['group' => 'appearance', 'key' => 'site_logo_url', 'value' => 'assets/images/logo.png'],
    ['group' => 'appearance', 'key' => 'site_favicon_url', 'value' => 'assets/images/logo.png'],
    ['group' => 'appearance', 'key' => 'enable_breaking_news', 'value' => '1'],
    ['group' => 'appearance', 'key' => 'enable_live_badge', 'value' => '1'],
    ['group' => 'appearance', 'key' => 'articles_per_page', 'value' => '12'],

    // Mail & SMTP (Brevo)
    ['group' => 'mail', 'key' => 'mail_driver', 'value' => 'smtp'],
    ['group' => 'mail', 'key' => 'mail_host', 'value' => 'smtp-relay.brevo.com'],
    ['group' => 'mail', 'key' => 'mail_port', 'value' => '587'],
    ['group' => 'mail', 'key' => 'mail_username', 'value' => 'bf386f001@smtp-brevo.com'],
    ['group' => 'mail', 'key' => 'mail_password', 'value' => 'xsmtpsib-e393057d734949d445691ec4357ba3c8483d4fb8a73ae7e05b565e3fac99aa28-7CBQQMZcqAQ5mEAe'],
    ['group' => 'mail', 'key' => 'mail_encryption', 'value' => 'tls'],
    ['group' => 'mail', 'key' => 'mail_from_address', 'value' => 'ranjeetpandeydigital@gmail.com'],
    ['group' => 'mail', 'key' => 'mail_from_name', 'value' => 'News4Nepal'],

    // SEO & Meta
    ['group' => 'seo', 'key' => 'seo_meta_title', 'value' => 'News4Nepal | Independent Digital News Portal'],
    ['group' => 'seo', 'key' => 'seo_meta_description', 'value' => 'News4Nepal brings you independent journalism with bold storytelling from Nepal and around the world.'],
    ['group' => 'seo', 'key' => 'seo_meta_keywords', 'value' => 'nepal news, kathmandu, politics, breaking news, world, technology'],
    ['group' => 'seo', 'key' => 'seo_og_image', 'value' => 'assets/images/logo.png'],
    ['group' => 'seo', 'key' => 'google_analytics_id', 'value' => ''],

    // Social Media Links
    ['group' => 'social', 'key' => 'social_facebook', 'value' => 'https://facebook.com/news4nepal'],
    ['group' => 'social', 'key' => 'social_twitter', 'value' => 'https://twitter.com/news4nepal'],
    ['group' => 'social', 'key' => 'social_instagram', 'value' => 'https://instagram.com/news4nepal'],
    ['group' => 'social', 'key' => 'social_youtube', 'value' => 'https://youtube.com/@news4nepal'],
    ['group' => 'social', 'key' => 'social_linkedin', 'value' => ''],

    // Security & Anti-Spam
    ['group' => 'security', 'key' => 'brevo_email_otp_enabled', 'value' => '1'],
    ['group' => 'security', 'key' => 'brevo_passwordless_otp_enabled', 'value' => '1'],
    ['group' => 'security', 'key' => 'recaptcha_site_key', 'value' => ''],
    ['group' => 'security', 'key' => 'recaptcha_secret_key', 'value' => ''],
    ['group' => 'security', 'key' => 'enable_2fa', 'value' => '0'],
    ['group' => 'security', 'key' => 'max_login_attempts', 'value' => '5'],
    ['group' => 'security', 'key' => 'lockout_duration_mins', 'value' => '15'],

    // Homepage Layout & Article Placement
    ['group' => 'layout', 'key' => 'layout_hero_mode', 'value' => 'auto'],
    ['group' => 'layout', 'key' => 'layout_hero_article_id', 'value' => ''],
    ['group' => 'layout', 'key' => 'layout_latest_limit', 'value' => '6'],
    ['group' => 'layout', 'key' => 'layout_latest_exclude_hero', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_trending_mode', 'value' => 'views'],
    ['group' => 'layout', 'key' => 'layout_trending_limit', 'value' => '5'],
    ['group' => 'layout', 'key' => 'layout_headlines_limit', 'value' => '5'],
    ['group' => 'layout', 'key' => 'layout_enable_hero', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_latest', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_trending', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_poll', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_live', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_market', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_weather', 'value' => '1'],

    // Market & Financial Tickers
    ['group' => 'market', 'key' => 'market_nepse_index', 'value' => '2,684.50'],
    ['group' => 'market', 'key' => 'market_nepse_change', 'value' => '+18.25'],
    ['group' => 'market', 'key' => 'market_nepse_percent', 'value' => '+0.68%'],
    ['group' => 'market', 'key' => 'market_nepse_status', 'value' => 'OPEN'],
    ['group' => 'market', 'key' => 'market_gold_rate', 'value' => 'Rs. 154,200'],
    ['group' => 'market', 'key' => 'market_silver_rate', 'value' => 'Rs. 1,820'],
    ['group' => 'market', 'key' => 'market_usd_rate', 'value' => '136.45'],
    ['group' => 'market', 'key' => 'market_eur_rate', 'value' => '1.1718'],
    ['group' => 'market', 'key' => 'market_sp500', 'value' => '6,214.55 (+0.82%)'],
    ['group' => 'market', 'key' => 'market_btc', 'value' => '$118,420 (+2.14%)'],
    ['group' => 'market', 'key' => 'weather_default_city', 'value' => 'kathmandu'],
];

// Seed missing settings into DB automatically
$insertStmt = $pdo->prepare("INSERT IGNORE INTO settings (`group`, `key`, `value`) VALUES (:g, :k, :v)");
foreach ($defaultSettings as $def) {
    $insertStmt->execute([':g' => $def['group'], ':k' => $def['key'], ':v' => $def['value']]);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    
    foreach ($_POST as $key => $value) {
        if (str_starts_with($key, 'setting_')) {
            $k = substr($key, 8);
            $val = is_string($value) ? trim($value) : $value;
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (:k, :v) ON DUPLICATE KEY UPDATE `value` = :v2");
            $stmt->execute([':k' => $k, ':v' => $val, ':v2' => $val]);
        }
    }

    // Refresh settings cache immediately so frontend gets updated defaults
    SettingsStore::refreshCache($pdo);

    // Keep app.php mail config in sync if mail settings were modified (preserving dynamic database logic & environment detection)
    if (isset($_POST['setting_mail_host'])) {
        $appConfigFile = __DIR__ . '/../../backend/config/app.php';
        if (file_exists($appConfigFile)) {
            $raw = file_get_contents($appConfigFile);
            $mailReplacements = [
                'host'         => $_POST['setting_mail_host'] ?? 'smtp-relay.brevo.com',
                'port'         => (int)($_POST['setting_mail_port'] ?? 587),
                'username'     => $_POST['setting_mail_username'] ?? '',
                'password'     => $_POST['setting_mail_password'] ?? '',
                'encryption'   => $_POST['setting_mail_encryption'] ?? 'tls',
                'from_address' => $_POST['setting_mail_from_address'] ?? '',
                'from_name'    => $_POST['setting_mail_from_name'] ?? 'News4Nepal',
            ];
            foreach ($mailReplacements as $mKey => $mVal) {
                $valExport = is_int($mVal) ? (string)$mVal : "'" . addcslashes($mVal, "'\\") . "'";
                $raw = preg_replace("/('" . preg_quote($mKey, '/') . "'\s*=>\s*)[^,\n]+/", "$1" . $valExport, $raw, 1);
            }
            file_put_contents($appConfigFile, $raw);
        }
    }

    // Check if user triggered live SMTP test email dispatch
    if (isset($_POST['action']) && $_POST['action'] === 'test_email') {
        require_once __DIR__ . '/../../backend/core/Mailer.php';
        $testTo = trim($_POST['test_recipient'] ?? '');
        if (empty($testTo) || !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            $testTo = $_POST['setting_mail_from_address'] ?? 'ranjeetpandeydigital@gmail.com';
        }
        Mailer::init();
        $testResult = Mailer::testConnection($testTo);
        $_SESSION['smtp_test_result'] = $testResult;
        $_SESSION['smtp_test_to'] = $testTo;

        Auth::log('test_smtp', 'settings', null, null, [
            'success' => $testResult['success'],
            'recipient' => $testTo,
            'message' => $testResult['message']
        ]);

        header('Location: index.php?tab=mail');
        exit;
    }

    Auth::log('update_settings', 'settings', null, null, ['updated' => true]);
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'CMS Settings updated successfully.'];
    
    $activeTab = $_POST['active_tab'] ?? 'general';
    header('Location: index.php?tab=' . urlencode($activeTab));
    exit;
}

$smtpTestResult = $_SESSION['smtp_test_result'] ?? null;
$smtpTestTo = $_SESSION['smtp_test_to'] ?? '';
unset($_SESSION['smtp_test_result'], $_SESSION['smtp_test_to']);

require_once __DIR__ . '/../includes/header.php';

// Fetch all settings
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings ORDER BY `group`, `key`");
while ($row = $stmt->fetch()) {
    $settings[$row['group']][$row['key']] = $row['value'];
}

$publishedArticles = [];
try {
    $publishedArticles = $pdo->query("SELECT id, title, published_at FROM news WHERE status='published' ORDER BY published_at DESC LIMIT 60")->fetchAll();
} catch (Exception $e) {}

$activeTab = $_GET['tab'] ?? 'general';
$tabs = [
    'general' => ['name' => 'General', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
    'layout' => ['name' => 'Layout & Article Placement', 'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z'],
    'appearance' => ['name' => 'Appearance & Theme', 'icon' => 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01'],
    'market' => ['name' => 'NEPSE & Market Tickers', 'icon' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
    'mail' => ['name' => 'Email & Brevo SMTP', 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
    'seo' => ['name' => 'SEO & Social Cards', 'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z'],
    'social' => ['name' => 'Social Channels', 'icon' => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1'],
    'security' => ['name' => 'Security & Auth', 'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
];
?>

<div class="page-header">
    <div>
        <h1 class="text-2xl font-black text-white flex items-center gap-3">
            <svg class="w-7 h-7 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            CMS Settings & System Configuration
        </h1>
        <p class="text-sm text-slate-400 mt-1">Manage global website parameters, branding, Brevo SMTP email delivery, SEO, and security policies.</p>
    </div>
</div>

<!-- Tabs Navigation -->
<div class="admin-tabs">
    <?php foreach ($tabs as $key => $tab): ?>
        <a href="?tab=<?= $key ?>" class="admin-tab-btn <?= $activeTab === $key ? 'active' : '' ?> flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $tab['icon'] ?>"/></svg>
            <?= $tab['name'] ?>
        </a>
    <?php endforeach; ?>
</div>

<form method="post" class="space-y-6">
    <?= Security::csrfField() ?>
    <input type="hidden" name="active_tab" value="<?= htmlspecialchars($activeTab) ?>">

    <!-- TAB 1: GENERAL -->
    <?php if ($activeTab === 'general'): ?>
    <div class="card">
        <h3 class="card-title">
            <svg class="w-5 h-5 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Website Identity & Contact
        </h3>
        <div class="grid gap-5 sm:grid-cols-2 mt-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Site Name</label>
                <input name="setting_site_name" value="<?= htmlspecialchars($settings['general']['site_name'] ?? 'News4Nepal') ?>" class="input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Tagline</label>
                <input name="setting_site_tagline" value="<?= htmlspecialchars($settings['general']['site_tagline'] ?? '') ?>" class="input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Primary Email</label>
                <input name="setting_site_email" type="email" value="<?= htmlspecialchars($settings['general']['site_email'] ?? 'ranjeetpandeydigital@gmail.com') ?>" class="input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Contact Phone</label>
                <input name="setting_site_phone" value="<?= htmlspecialchars($settings['general']['site_phone'] ?? '') ?>" class="input">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Office Address</label>
                <input name="setting_site_address" value="<?= htmlspecialchars($settings['general']['site_address'] ?? '') ?>" class="input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Timezone</label>
                <select name="setting_site_timezone" class="select">
                    <?php 
                    $tzs = ['Asia/Kathmandu', 'UTC', 'Asia/Kolkata', 'Asia/Dubai', 'Europe/London', 'America/New_York'];
                    foreach ($tzs as $tz): ?>
                        <option value="<?= $tz ?>" <?= ($settings['general']['site_timezone'] ?? '') === $tz ? 'selected' : '' ?>><?= $tz ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Default Language</label>
                <select name="setting_site_language" class="select">
                    <option value="en" <?= ($settings['general']['site_language'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                    <option value="ne" <?= ($settings['general']['site_language'] ?? '') === 'ne' ? 'selected' : '' ?>>Nepali</option>
                </select>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 2: APPEARANCE -->
    <?php if ($activeTab === 'appearance'): ?>
    <div class="card">
        <h3 class="card-title">
            <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
            Color Palette & Layout Settings
        </h3>
        <p class="text-xs text-slate-400 mb-4">Set default website colors. User customized theme choices in browser will take precedence unless reset.</p>
        <div class="grid gap-5 sm:grid-cols-3 mt-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Header Background Color</label>
                <div class="flex items-center gap-3">
                    <input type="color" name="setting_header_color" id="setting_header_color" value="<?= htmlspecialchars($settings['appearance']['header_color'] ?? '#27F56F') ?>" class="w-12 h-10 rounded border border-slate-700 bg-transparent cursor-pointer p-0.5">
                    <span id="label_header_color" class="text-xs font-mono text-slate-300"><?= htmlspecialchars($settings['appearance']['header_color'] ?? '#27F56F') ?></span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Footer Background Color</label>
                <div class="flex items-center gap-3">
                    <input type="color" name="setting_footer_color" id="setting_footer_color" value="<?= htmlspecialchars($settings['appearance']['footer_color'] ?? '#27F56F') ?>" class="w-12 h-10 rounded border border-slate-700 bg-transparent cursor-pointer p-0.5">
                    <span id="label_footer_color" class="text-xs font-mono text-slate-300"><?= htmlspecialchars($settings['appearance']['footer_color'] ?? '#27F56F') ?></span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Primary Accent Color</label>
                <div class="flex items-center gap-3">
                    <input type="color" name="setting_accent_color" id="setting_accent_color" value="<?= htmlspecialchars($settings['appearance']['accent_color'] ?? '#e8231a') ?>" class="w-12 h-10 rounded border border-slate-700 bg-transparent cursor-pointer p-0.5">
                    <span id="label_accent_color" class="text-xs font-mono text-slate-300"><?= htmlspecialchars($settings['appearance']['accent_color'] ?? '#e8231a') ?></span>
                </div>
            </div>
        </div>

        <!-- Live Color Preview Box -->
        <div class="mt-6 p-4 rounded-xl bg-slate-900 border border-slate-800">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block mb-2">Live Website Appearance Preview</span>
            <div id="adminHeaderPreview" class="p-3 rounded-t-lg flex items-center justify-between text-white text-xs font-bold transition-colors shadow-sm" style="background-color: <?= htmlspecialchars($settings['appearance']['header_color'] ?? '#27F56F') ?>;">
                <span>News4Nepal Header Preview</span>
                <span class="px-2 py-0.5 rounded text-[10px] bg-black/40 text-white font-mono">LIVE</span>
            </div>
            <div class="bg-slate-950 p-4 text-xs text-slate-400 border-x border-slate-800 flex items-center justify-between">
                <span>Article / Page Content Preview</span>
                <button type="button" id="adminAccentPreview" class="px-3 py-1.5 rounded text-white text-xs font-bold shadow-sm" style="background-color: <?= htmlspecialchars($settings['appearance']['accent_color'] ?? '#e8231a') ?>;">Accent Button</button>
            </div>
            <div id="adminFooterPreview" class="p-3 rounded-b-lg text-white text-xs text-center transition-colors border-t border-white/10 shadow-inner" style="background-color: <?= htmlspecialchars($settings['appearance']['footer_color'] ?? '#27F56F') ?>;">
                <span>News4Nepal Footer Preview &copy; 2026</span>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const hInput = document.getElementById('setting_header_color');
            const fInput = document.getElementById('setting_footer_color');
            const aInput = document.getElementById('setting_accent_color');
            const hLabel = document.getElementById('label_header_color');
            const fLabel = document.getElementById('label_footer_color');
            const aLabel = document.getElementById('label_accent_color');
            const hPrev = document.getElementById('adminHeaderPreview');
            const fPrev = document.getElementById('adminFooterPreview');
            const aPrev = document.getElementById('adminAccentPreview');

            if (hInput) {
                hInput.addEventListener('input', function() {
                    if (hLabel) hLabel.textContent = this.value;
                    if (hPrev) hPrev.style.backgroundColor = this.value;
                });
            }
            if (fInput) {
                fInput.addEventListener('input', function() {
                    if (fLabel) fLabel.textContent = this.value;
                    if (fPrev) fPrev.style.backgroundColor = this.value;
                });
            }
            if (aInput) {
                aInput.addEventListener('input', function() {
                    if (aLabel) aLabel.textContent = this.value;
                    if (aPrev) aPrev.style.backgroundColor = this.value;
                });
            }
        });
        </script>

        <div class="grid gap-5 sm:grid-cols-3 mt-6">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Logo URL / Relative Path</label>
                <input name="setting_site_logo_url" value="<?= htmlspecialchars($settings['appearance']['site_logo_url'] ?? 'assets/images/logo.png') ?>" class="input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Articles Per Page</label>
                <input name="setting_articles_per_page" type="number" min="4" max="48" value="<?= htmlspecialchars($settings['appearance']['articles_per_page'] ?? '12') ?>" class="input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Breaking News Ticker</label>
                <select name="setting_enable_breaking_news" class="select">
                    <option value="1" <?= ($settings['appearance']['enable_breaking_news'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                    <option value="0" <?= ($settings['appearance']['enable_breaking_news'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Live Badge in Header</label>
                <select name="setting_enable_live_badge" class="select">
                    <option value="1" <?= ($settings['appearance']['enable_live_badge'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                    <option value="0" <?= ($settings['appearance']['enable_live_badge'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                </select>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 3: MAIL & BREVO SMTP -->
    <?php if ($activeTab === 'mail'): ?>
    
    <?php if ($smtpTestResult !== null): ?>
        <?php if ($smtpTestResult['success']): ?>
            <div class="mb-6 rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-5 text-emerald-200 shadow-lg">
                <div class="flex items-start gap-3">
                    <svg class="w-6 h-6 text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="space-y-1">
                        <h4 class="font-bold text-base text-white">Brevo SMTP Connection Verified!</h4>
                        <p class="text-sm text-emerald-300/90"><?= htmlspecialchars($smtpTestResult['message']) ?></p>
                        <p class="text-xs text-slate-300 mt-2">Delivered to: <span class="font-mono text-emerald-400 font-bold"><?= htmlspecialchars($smtpTestTo) ?></span>. Check your inbox or spam folder.</p>
                    </div>
                </div>
                <?php if (!empty($smtpTestResult['debug'])): ?>
                <details class="mt-4 text-xs text-slate-400">
                    <summary class="cursor-pointer hover:text-emerald-300 font-medium select-none">View PHPMailer SMTP Handshake Log</summary>
                    <pre class="mt-2 p-3 bg-slate-950/80 rounded-lg border border-slate-800 font-mono text-[11px] text-slate-300 max-h-48 overflow-y-auto whitespace-pre-wrap"><?= htmlspecialchars($smtpTestResult['debug']) ?></pre>
                </details>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="mb-6 rounded-xl border border-rose-500/40 bg-rose-500/10 p-5 text-rose-200 shadow-lg">
                <div class="flex items-start gap-3">
                    <svg class="w-6 h-6 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <div class="space-y-3 flex-1">
                        <div>
                            <h4 class="font-bold text-base text-white">Brevo SMTP Delivery Failed</h4>
                            <p class="text-sm text-rose-300 font-mono mt-1"><?= htmlspecialchars($smtpTestResult['message']) ?></p>
                        </div>
                        
                        <?php if (str_contains($smtpTestResult['debug'] ?? '', '525 5.7.1') || str_contains($smtpTestResult['debug'] ?? '', 'Unauthorized IP')): ?>
                        <div class="p-4 bg-slate-900/90 rounded-lg border border-amber-500/30 text-xs text-slate-300 space-y-2">
                            <div class="flex items-center gap-2 text-amber-400 font-bold text-sm">
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Brevo IP Restriction Detected (Code 525 5.7.1 Unauthorized IP address)
                            </div>
                            <p class="text-slate-300">Brevo rejected the authentication attempt because your SMTP key or account has IP address restrictions enabled. Follow these quick steps to fix it:</p>
                            <ol class="list-decimal pl-5 space-y-1.5 text-slate-300">
                                <li>Log in to your <strong>Brevo dashboard</strong> at <a href="https://app.brevo.com" target="_blank" class="text-sky-400 underline font-semibold">app.brevo.com</a>.</li>
                                <li>Click your account name (top-right) &rarr; <strong>SMTP &amp; API</strong>.</li>
                                <li>Click on the <strong>SMTP</strong> tab.</li>
                                <li>Click <strong>Generate a new SMTP key</strong>. Enter a label (e.g. <em>News4Nepal Web</em>) and <strong>leave "Authorized IPs" empty</strong> so any server/device IP can connect.</li>
                                <li>Copy the new generated key (starts with <code class="text-amber-300">xsmtpsib-...</code>) and paste it into the <strong>SMTP Key / Password</strong> field below.</li>
                                <li>Make sure your sender email (<code class="text-sky-300"><?= htmlspecialchars($settings['mail']['mail_from_address'] ?? 'ranjeetpandeydigital@gmail.com') ?></code>) is verified under <strong>Senders, Domains &amp; Dedicated IPs &rarr; Senders</strong>.</li>
                                <li>Click <strong>Save &amp; Send Test Email</strong> below to verify!</li>
                            </ol>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($smtpTestResult['debug'])): ?>
                        <details class="text-xs text-slate-400 pt-1">
                            <summary class="cursor-pointer hover:text-rose-300 font-medium select-none">Show Raw SMTP Protocol Debug Conversation</summary>
                            <pre class="mt-2 p-3 bg-slate-950/90 rounded-lg border border-slate-800 font-mono text-[11px] text-slate-300 max-h-56 overflow-y-auto whitespace-pre-wrap"><?= htmlspecialchars($smtpTestResult['debug']) ?></pre>
                        </details>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <details class="mb-6 rounded-xl border border-slate-700/60 bg-slate-800/40 p-4 text-xs text-slate-300">
        <summary class="cursor-pointer font-bold text-sm text-slate-200 flex items-center justify-between select-none">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Where do I get my Brevo credentials? (Quick 1-Minute Setup Guide)
            </span>
            <span class="text-[11px] text-sky-400 underline font-normal">Click to Expand</span>
        </summary>
        <div class="mt-3 pt-3 border-t border-slate-700/50 space-y-2">
            <p>1. <strong>Sign up / Log in:</strong> Go to <a href="https://app.brevo.com" target="_blank" class="text-sky-400 underline">Brevo.com</a> (Free tier gives you 300 free transactional emails every day).</p>
            <p>2. <strong>SMTP Credentials:</strong> Click your profile name top right &rarr; <strong>SMTP &amp; API</strong> &rarr; <strong>SMTP</strong> tab.</p>
            <p>3. <strong>Host &amp; Port:</strong> Use <code class="text-sky-300">smtp-relay.brevo.com</code> on Port <code class="text-sky-300">587</code> with TLS encryption.</p>
            <p>4. <strong>Login:</strong> Copy your SMTP login email (e.g. <code class="text-sky-300">bf386f001@smtp-brevo.com</code>).</p>
            <p>5. <strong>SMTP Key:</strong> Click <em>Generate a new SMTP key</em>, leave IP restrictions blank, and copy the key into the Password field below.</p>
            <p>6. <strong>Verify Sender:</strong> Go to <em>Senders, Domains &amp; Dedicated IPs &rarr; Senders</em> and add your From Email address so Brevo permits dispatching on your behalf.</p>
        </div>
    </details>

    <div class="card">
        <div class="flex items-center justify-between mb-2">
            <h3 class="card-title text-white">
                <svg class="w-5 h-5 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Brevo SMTP &amp; Email Configuration
            </h3>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Free Tier (300/day)</span>
        </div>
        <p class="text-xs text-slate-400 mb-6">These settings route all website transactional emails (Admin OTP codes, password resets, news tips, contact desk notifications, and newsletter broadcasts) through Brevo's SMTP relay service.</p>
        
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">SMTP Host</label>
                <input name="setting_mail_host" value="<?= htmlspecialchars($settings['mail']['mail_host'] ?? 'smtp-relay.brevo.com') ?>" class="input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">SMTP Port</label>
                <input name="setting_mail_port" type="number" value="<?= htmlspecialchars($settings['mail']['mail_port'] ?? '587') ?>" class="input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">SMTP Username / Login</label>
                <input name="setting_mail_username" value="<?= htmlspecialchars($settings['mail']['mail_username'] ?? 'bf386f001@smtp-brevo.com') ?>" class="input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">SMTP Key / Password</label>
                <div class="relative">
                    <input id="smtp_pass_field" name="setting_mail_password" type="password" value="<?= htmlspecialchars($settings['mail']['mail_password'] ?? '') ?>" class="input pr-12" required>
                    <button type="button" onclick="const p=document.getElementById('smtp_pass_field'); p.type=p.type==='password'?'text':'password'; this.textContent=p.type==='password'?'Show':'Hide';" class="absolute right-3 top-2.5 text-xs text-slate-400 hover:text-white font-medium select-none">Show</button>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Encryption Protocol</label>
                <select name="setting_mail_encryption" class="select">
                    <option value="tls" <?= ($settings['mail']['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS (Port 587 - Recommended)</option>
                    <option value="ssl" <?= ($settings['mail']['mail_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (Port 465)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">From Sender Email</label>
                <input name="setting_mail_from_address" type="email" value="<?= htmlspecialchars($settings['mail']['mail_from_address'] ?? 'ranjeetpandeydigital@gmail.com') ?>" class="input" required>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">From Sender Name</label>
                <input name="setting_mail_from_name" value="<?= htmlspecialchars($settings['mail']['mail_from_name'] ?? 'News4Nepal') ?>" class="input" required>
            </div>
        </div>

        <!-- LIVE SMTP TEST EMAIL DISPATCH -->
        <div class="mt-8 pt-6 border-t border-slate-700/60">
            <div class="flex items-center justify-between mb-2">
                <h4 class="text-sm font-bold text-white flex items-center gap-2">
                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Live Brevo SMTP Connection Tester
                </h4>
                <span class="text-xs text-slate-400">Tests full TLS handshake + inbox delivery</span>
            </div>
            <p class="text-xs text-slate-400 mb-4">Enter a destination email address below. Clicking the test button will save the settings above and dispatch an authentic verification email via Brevo relay.</p>
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <input type="email" name="test_recipient" value="<?= htmlspecialchars($settings['mail']['mail_from_address'] ?? 'ranjeetpandeydigital@gmail.com') ?>" placeholder="yourname@gmail.com" class="input">
                </div>
                <button type="submit" name="action" value="test_email" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white font-semibold text-xs shadow-md transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Save &amp; Send Test Email
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 4: SEO -->
    <?php if ($activeTab === 'seo'): ?>
    <div class="card">
        <h3 class="card-title">
            <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            Search Engine Optimization & Social Sharing
        </h3>
        <div class="grid gap-5 mt-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Default Meta Title</label>
                <input name="setting_seo_meta_title" value="<?= htmlspecialchars($settings['seo']['seo_meta_title'] ?? '') ?>" class="input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Meta Description</label>
                <textarea name="setting_seo_meta_description" rows="3" class="textarea"><?= htmlspecialchars($settings['seo']['seo_meta_description'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Default Meta Keywords</label>
                <input name="setting_seo_meta_keywords" value="<?= htmlspecialchars($settings['seo']['seo_meta_keywords'] ?? '') ?>" class="input">
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">OpenGraph Social Share Image URL</label>
                    <input name="setting_seo_og_image" value="<?= htmlspecialchars($settings['seo']['seo_og_image'] ?? '') ?>" class="input" placeholder="assets/images/og-share.jpg">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Google Analytics / Tag ID</label>
                    <input name="setting_google_analytics_id" value="<?= htmlspecialchars($settings['seo']['google_analytics_id'] ?? '') ?>" class="input" placeholder="G-XXXXXXXXXX">
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 5: SOCIAL -->
    <?php if ($activeTab === 'social'): ?>
    <div class="card">
        <h3 class="card-title">
            <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
            Social Media Page Profiles
        </h3>
        <p class="text-xs text-slate-400 mb-4">These links automatically display in the website footer and social share widgets.</p>
        <div class="grid gap-5 sm:grid-cols-2 mt-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Facebook Page</label>
                <input name="setting_social_facebook" value="<?= htmlspecialchars($settings['social']['social_facebook'] ?? '') ?>" class="input" placeholder="https://facebook.com/yourpage">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Twitter / X</label>
                <input name="setting_social_twitter" value="<?= htmlspecialchars($settings['social']['social_twitter'] ?? '') ?>" class="input" placeholder="https://x.com/yourhandle">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Instagram</label>
                <input name="setting_social_instagram" value="<?= htmlspecialchars($settings['social']['social_instagram'] ?? '') ?>" class="input" placeholder="https://instagram.com/yourprofile">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">YouTube Channel</label>
                <input name="setting_social_youtube" value="<?= htmlspecialchars($settings['social']['social_youtube'] ?? '') ?>" class="input" placeholder="https://youtube.com/@channel">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">LinkedIn Page</label>
                <input name="setting_social_linkedin" value="<?= htmlspecialchars($settings['social']['social_linkedin'] ?? '') ?>" class="input" placeholder="https://linkedin.com/company/profile">
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 6: SECURITY -->
    <?php if ($activeTab === 'security'): ?>
    <div class="space-y-6">
        <div class="card">
            <h3 class="card-title">
                <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Brevo Email OTP Authentication
            </h3>
            <p class="text-xs text-slate-400 mt-1 mb-4">
                Require 6-digit verification codes delivered through your <a href="?tab=mail" class="text-sky-400 underline">Brevo SMTP relay</a> (<code class="text-slate-300"><?= htmlspecialchars($settings['mail']['mail_from_address'] ?? 'ranjeetpandeydigital@gmail.com', ENT_QUOTES, 'UTF-8') ?></code>).
            </p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Admin Login 2-Step Email OTP</label>
                    <select name="setting_brevo_email_otp_enabled" class="select">
                        <option value="1" <?= ($settings['security']['brevo_email_otp_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled (Require Password + 6-digit Brevo OTP)</option>
                        <option value="0" <?= ($settings['security']['brevo_email_otp_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled (Password only)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Passwordless Email OTP Sign-In Tab</label>
                    <select name="setting_brevo_passwordless_otp_enabled" class="select">
                        <option value="1" <?= ($settings['security']['brevo_passwordless_otp_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled (Allow Email OTP sign-in tab on login page)</option>
                        <option value="0" <?= ($settings['security']['brevo_passwordless_otp_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled (Password + OTP only)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="card-title">
                <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Security & Access Protection
            </h3>
            <div class="grid gap-5 sm:grid-cols-2 mt-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Google reCAPTCHA Site Key</label>
                    <input name="setting_recaptcha_site_key" value="<?= htmlspecialchars($settings['security']['recaptcha_site_key'] ?? '') ?>" class="input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Google reCAPTCHA Secret Key</label>
                    <input name="setting_recaptcha_secret_key" type="password" value="<?= htmlspecialchars($settings['security']['recaptcha_secret_key'] ?? '') ?>" class="input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Max Failed Login Attempts</label>
                    <input name="setting_max_login_attempts" type="number" value="<?= htmlspecialchars($settings['security']['max_login_attempts'] ?? '5') ?>" class="input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Lockout Duration (Minutes)</label>
                    <input name="setting_lockout_duration_mins" type="number" value="<?= htmlspecialchars($settings['security']['lockout_duration_mins'] ?? '15') ?>" class="input">
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB: HOMEPAGE LAYOUT & ARTICLE PLACEMENT -->
    <?php if ($activeTab === 'layout'): ?>
    <div class="space-y-6">
        <!-- HERO / TOP BANNER CONFIG -->
        <div class="card">
            <h3 class="card-title text-white">
                <svg class="w-5 h-5 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                Hero & Top Story Configuration
            </h3>
            <p class="text-xs text-slate-400 mb-4">Control how the prominent top story on the homepage is chosen and displayed.</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Hero Selection Mode</label>
                    <select name="setting_layout_hero_mode" class="select">
                        <option value="auto" <?= ($settings['layout']['layout_hero_mode'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>Auto (Latest article with "Hero Story" flag checked)</option>
                        <option value="pinned" <?= ($settings['layout']['layout_hero_mode'] ?? '') === 'pinned' ? 'selected' : '' ?>>Pinned (Manually select specific article below)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Pinned Hero Article</label>
                    <select name="setting_layout_hero_article_id" class="select">
                        <option value="">-- Choose Article (Active when Pinned is selected) --</option>
                        <?php foreach ($publishedArticles as $art): ?>
                            <option value="<?= $art['id'] ?>" <?= ($settings['layout']['layout_hero_article_id'] ?? '') === $art['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars(mb_substr($art['title'], 0, 75)) ?> (<?= htmlspecialchars(NepaliDate::format($art['published_at']), ENT_QUOTES, 'UTF-8') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Hero Section Display</label>
                    <select name="setting_layout_enable_hero" class="select">
                        <option value="1" <?= ($settings['layout']['layout_enable_hero'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                        <option value="0" <?= ($settings['layout']['layout_enable_hero'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled (Hidden)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- LATEST NEWS & DEDUPLICATION -->
        <div class="card">
            <h3 class="card-title text-white">
                <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                Latest News & Feed Deduplication
            </h3>
            <p class="text-xs text-slate-400 mb-4">Prevent articles from repeating in multiple areas and adjust display limits.</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Latest News Stories Count</label>
                    <input type="number" name="setting_layout_latest_limit" min="3" max="30" value="<?= htmlspecialchars($settings['layout']['layout_latest_limit'] ?? '6') ?>" class="input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Exclude Hero Story from Latest News</label>
                    <select name="setting_layout_latest_exclude_hero" class="select">
                        <option value="1" <?= ($settings['layout']['layout_latest_exclude_hero'] ?? '1') === '1' ? 'selected' : '' ?>>Yes (Prevent duplicate appearance on homepage)</option>
                        <option value="0" <?= ($settings['layout']['layout_latest_exclude_hero'] ?? '1') === '0' ? 'selected' : '' ?>>No (Show even if already in Hero)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Latest News Section</label>
                    <select name="setting_layout_enable_latest" class="select">
                        <option value="1" <?= ($settings['layout']['layout_enable_latest'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                        <option value="0" <?= ($settings['layout']['layout_enable_latest'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Breaking & Timelines Count</label>
                    <input type="number" name="setting_layout_headlines_limit" min="2" max="20" value="<?= htmlspecialchars($settings['layout']['layout_headlines_limit'] ?? '5') ?>" class="input">
                </div>
            </div>
        </div>

        <!-- TRENDING / MOST READ -->
        <div class="card">
            <h3 class="card-title text-white">
                <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                Trending & Popular Stories
            </h3>
            <div class="grid gap-5 sm:grid-cols-3 mt-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Trending Algorithm</label>
                    <select name="setting_layout_trending_mode" class="select">
                        <option value="views" <?= ($settings['layout']['layout_trending_mode'] ?? 'views') === 'views' ? 'selected' : '' ?>>Highest Views (Real Reader Traffic)</option>
                        <option value="flagged" <?= ($settings['layout']['layout_trending_mode'] ?? '') === 'flagged' ? 'selected' : '' ?>>Manual Flag Only (Articles marked Trending)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Number of Trending Items</label>
                    <input type="number" name="setting_layout_trending_limit" min="3" max="10" value="<?= htmlspecialchars($settings['layout']['layout_trending_limit'] ?? '5') ?>" class="input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Trending Section</label>
                    <select name="setting_layout_enable_trending" class="select">
                        <option value="1" <?= ($settings['layout']['layout_enable_trending'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                        <option value="0" <?= ($settings['layout']['layout_enable_trending'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- OTHER HOMEPAGE MODULES -->
        <div class="card">
            <h3 class="card-title text-white">
                <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                Additional Homepage Modules
            </h3>
            <div class="grid gap-5 sm:grid-cols-4 mt-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Reader Poll Section</label>
                    <select name="setting_layout_enable_poll" class="select">
                        <option value="1" <?= ($settings['layout']['layout_enable_poll'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                        <option value="0" <?= ($settings['layout']['layout_enable_poll'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Live Broadcast / Video</label>
                    <select name="setting_layout_enable_live" class="select">
                        <option value="1" <?= ($settings['layout']['layout_enable_live'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                        <option value="0" <?= ($settings['layout']['layout_enable_live'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Market Watch Block</label>
                    <select name="setting_layout_enable_market" class="select">
                        <option value="1" <?= ($settings['layout']['layout_enable_market'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                        <option value="0" <?= ($settings['layout']['layout_enable_market'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Weather Forecast Block</label>
                    <select name="setting_layout_enable_weather" class="select">
                        <option value="1" <?= ($settings['layout']['layout_enable_weather'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                        <option value="0" <?= ($settings['layout']['layout_enable_weather'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB: NEPSE & FINANCIAL MARKET TICKERS -->
    <?php if ($activeTab === 'market'): ?>
    <div class="space-y-6">
        <div class="card">
            <h3 class="card-title text-white">
                <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                Nepal Stock Exchange (NEPSE) & Bullion Rates
            </h3>
            <p class="text-xs text-slate-400 mb-4">These values directly update the utility topbar ticker and the homepage Market Watch block.</p>
            <div class="grid gap-5 sm:grid-cols-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">NEPSE Current Index</label>
                    <input name="setting_market_nepse_index" value="<?= htmlspecialchars($settings['market']['market_nepse_index'] ?? '2,684.50') ?>" class="input" placeholder="2,684.50" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">NEPSE Points Change</label>
                    <input name="setting_market_nepse_change" value="<?= htmlspecialchars($settings['market']['market_nepse_change'] ?? '+18.25') ?>" class="input" placeholder="+18.25" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">NEPSE Percent Change</label>
                    <input name="setting_market_nepse_percent" value="<?= htmlspecialchars($settings['market']['market_nepse_percent'] ?? '+0.68%') ?>" class="input" placeholder="+0.68%" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Market Trading Status</label>
                    <select name="setting_market_nepse_status" class="select">
                        <option value="OPEN" <?= ($settings['market']['market_nepse_status'] ?? 'OPEN') === 'OPEN' ? 'selected' : '' ?>>OPEN (Trading Live)</option>
                        <option value="CLOSED" <?= ($settings['market']['market_nepse_status'] ?? '') === 'CLOSED' ? 'selected' : '' ?>>CLOSED (Market Closed)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Gold Price (NPR / Tola)</label>
                    <input name="setting_market_gold_rate" value="<?= htmlspecialchars($settings['market']['market_gold_rate'] ?? 'Rs. 154,200') ?>" class="input" placeholder="Rs. 154,200" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Silver Price (NPR / Tola)</label>
                    <input name="setting_market_silver_rate" value="<?= htmlspecialchars($settings['market']['market_silver_rate'] ?? 'Rs. 1,820') ?>" class="input" placeholder="Rs. 1,820" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">USD / NPR Exchange Rate</label>
                    <input name="setting_market_usd_rate" value="<?= htmlspecialchars($settings['market']['market_usd_rate'] ?? '136.45') ?>" class="input" placeholder="136.45" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">EUR / USD Forex Rate</label>
                    <input name="setting_market_eur_rate" value="<?= htmlspecialchars($settings['market']['market_eur_rate'] ?? '1.1718') ?>" class="input" placeholder="1.1718" required>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="card-title text-white">
                <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                Global Indices & Weather Location
            </h3>
            <div class="grid gap-5 sm:grid-cols-3 mt-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">S&P 500 Index</label>
                    <input name="setting_market_sp500" value="<?= htmlspecialchars($settings['market']['market_sp500'] ?? '6,214.55 (+0.82%)') ?>" class="input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Bitcoin (BTC / USD)</label>
                    <input name="setting_market_btc" value="<?= htmlspecialchars($settings['market']['market_btc'] ?? '$118,420 (+2.14%)') ?>" class="input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Default Weather Station City</label>
                    <select name="setting_weather_default_city" class="select">
                        <option value="kathmandu" <?= ($settings['market']['weather_default_city'] ?? 'kathmandu') === 'kathmandu' ? 'selected' : '' ?>>Kathmandu (Capital)</option>
                        <option value="pokhara" <?= ($settings['market']['weather_default_city'] ?? '') === 'pokhara' ? 'selected' : '' ?>>Pokhara (Gandaki)</option>
                        <option value="biratnagar" <?= ($settings['market']['weather_default_city'] ?? '') === 'biratnagar' ? 'selected' : '' ?>>Biratnagar (Koshi)</option>
                        <option value="lalitpur" <?= ($settings['market']['weather_default_city'] ?? '') === 'lalitpur' ? 'selected' : '' ?>>Lalitpur (Patan)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="flex items-center justify-between pt-4">
        <div class="text-xs text-slate-400">
            Changes saved here update the database and sync directly across your website and mail systems.
        </div>
        <button type="submit" class="btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            Save <?= $tabs[$activeTab]['name'] ?? 'Settings' ?>
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
