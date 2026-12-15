<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';
require_once __DIR__ . '/../../backend/include/content_store.php';
require_once __DIR__ . '/../../backend/include/nepali_date.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);

$defaultCategories = [
    ['name' => 'Politics', 'slug' => 'politics', 'description' => 'Political news and analysis', 'parent_id' => null, 'meta_title' => 'Politics', 'meta_description' => 'Political news and analysis', 'sort_order' => 1],
    ['name' => 'Nepal', 'slug' => 'nepal', 'description' => 'News from Nepal', 'parent_id' => null, 'meta_title' => 'Nepal', 'meta_description' => 'News from Nepal', 'sort_order' => 2],
    ['name' => 'World', 'slug' => 'world', 'description' => 'World news', 'parent_id' => null, 'meta_title' => 'World', 'meta_description' => 'World news', 'sort_order' => 3],
    ['name' => 'Business', 'slug' => 'business', 'description' => 'Business and economy', 'parent_id' => null, 'meta_title' => 'Business', 'meta_description' => 'Business and economy', 'sort_order' => 4],
    ['name' => 'Technology', 'slug' => 'technology', 'description' => 'Technology updates', 'parent_id' => null, 'meta_title' => 'Technology', 'meta_description' => 'Technology updates', 'sort_order' => 5],
    ['name' => 'Sports', 'slug' => 'sports', 'description' => 'Sports coverage', 'parent_id' => null, 'meta_title' => 'Sports', 'meta_description' => 'Sports coverage', 'sort_order' => 6],
    ['name' => 'Entertainment', 'slug' => 'entertainment', 'description' => 'Entertainment news', 'parent_id' => null, 'meta_title' => 'Entertainment', 'meta_description' => 'Entertainment news', 'sort_order' => 7],
];
$existingCategorySlugs = Database::getConnection()->query("SELECT slug FROM categories WHERE slug IN ('" . implode("','", array_map(fn($cat) => $cat['slug'], $defaultCategories)) . "')")->fetchAll(PDO::FETCH_COLUMN);
if (count($existingCategorySlugs) < count($defaultCategories)) {
    $seedStmt = Database::getConnection()->prepare('INSERT INTO categories (name, slug, description, parent_id, meta_title, meta_description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
    foreach ($defaultCategories as $cat) {
        if (!in_array($cat['slug'], $existingCategorySlugs, true)) {
            $seedStmt->execute([$cat['name'], $cat['slug'], $cat['description'], $cat['parent_id'], $cat['meta_title'], $cat['meta_description'], $cat['sort_order']]);
        }
    }
}

Auth::startSession();
Auth::requireAuth();
$user = Auth::user();

$currentPage = basename($_SERVER['PHP_SELF']);
// Compute relative base path to admin/ root (handles subdirectory includes)
$scriptName = $_SERVER['SCRIPT_NAME'];
$adminPos = strpos($scriptName, '/admin/');
$adminRelBase = '';
if ($adminPos !== false) {
    $afterAdmin = substr($scriptName, $adminPos + 7);
    $depth = substr_count($afterAdmin, '/');
    if ($depth > 0) $adminRelBase = str_repeat('../', $depth);
}

$adminRelDir = ltrim(substr(dirname($scriptName), $adminPos + 7), '/');
$siteRoot = substr($scriptName, 0, $adminPos);
$menuDirMap = [
    'articles/list.php' => 'articles',
    'media/index.php' => 'media',
    'ads/index.php' => 'ads',
    'categories/index.php' => 'categories',
    'comments/index.php' => 'comments',
    'users/index.php' => 'users',
    'team/index.php' => 'team',
    'analytics/index.php' => 'analytics',
    'settings/index.php' => 'settings',
    'polls/index.php' => 'polls',
    'newsletter/index.php' => 'newsletter',
    'careers/index.php' => 'careers',
];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Dashboard' ?> | News4Nepal CMS</title>
    <link rel="icon" type="image/png" href="<?= $siteRoot ?>/assets/images/logo.png?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        brand: { 50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a' }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?= $siteRoot ?>/assets/css/admin.css">
    <script src="<?= $siteRoot ?>/assets/js/nepali-date.js?v=1"></script>
</head>
<body class="bg-slate-950 text-slate-100 font-sans antialiased">
<div class="flex h-screen overflow-hidden">
    <aside class="w-64 flex-shrink-0 bg-slate-900/80 border-r border-slate-800 flex flex-col overflow-y-auto">
        <div class="p-5 border-b border-slate-800">
            <a href="<?= $adminRelBase ?>index.php" class="flex items-center gap-3 group">
                <img src="<?= $siteRoot ?>/assets/images/logo.png?v=2" 
                     alt="News4Nepal Logo" 
                     class="h-10 w-auto object-contain transition-transform group-hover:scale-105">
                <span class="text-sm font-bold tracking-tight text-white group-hover:text-brand-400 transition">News4Nepal <span class="text-xs px-1.5 py-0.5 rounded bg-brand-500/20 text-brand-400 font-mono">CMS</span></span>
            </a>
        </div>
        <nav class="flex-1 p-3 space-y-1">
            <?php
            $menu = [
                'index.php' => ['label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                'articles/list.php' => ['label' => 'Articles', 'icon' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z'],
                'media/index.php' => ['label' => 'Media', 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
                'ads/index.php' => ['label' => 'Advertisements', 'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                'categories/index.php' => ['label' => 'Categories', 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
                'comments/index.php' => ['label' => 'Comments', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                'users/index.php' => ['label' => 'Users', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                'team/index.php' => ['label' => 'Team', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                'analytics/index.php' => ['label' => 'Analytics', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                'settings/index.php' => ['label' => 'Settings', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                'polls/index.php' => ['label' => 'Polls', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                'newsletter/index.php' => ['label' => 'Newsletter', 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                'careers/index.php' => ['label' => 'Careers & Jobs', 'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                'audit-log.php' => ['label' => 'Audit Log', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ];
            foreach ($menu as $file => $item):
                $expectedSubdir = $menuDirMap[$file] ?? '.';
                $active = $currentPage === basename($file) || ($expectedSubdir !== '.' && $adminRelDir === $expectedSubdir);
                ?>
                <a href="<?= $adminRelBase . $file ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition <?= $active ? 'bg-brand-600/20 text-brand-400' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-200' ?>">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="<?= $item['icon'] ?>"/></svg>
                    <?= $item['label'] ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="p-3 border-t border-slate-800">
            <div class="flex items-center gap-3 px-3 py-2">
                <div class="w-8 h-8 rounded-full bg-brand-600 flex items-center justify-center text-xs font-bold"><?= strtoupper(substr($user['full_name'] ?? $user['username'] ?? 'A', 0, 1)) ?></div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold truncate"><?= htmlspecialchars($user['full_name'] ?? $user['username'] ?? '') ?></div>
                    <div class="text-xs text-slate-500 truncate"><?= htmlspecialchars($user['role_name'] ?? '') ?></div>
                </div>
            </div>
            <div class="mt-2 flex gap-1">
                <a href="<?= $adminRelBase ?>../index.php" target="_blank" class="flex-1 text-center text-xs py-1.5 rounded-lg bg-slate-800 text-slate-400 hover:text-white">Site</a>
                <a href="<?= $adminRelBase ?>logout.php" class="flex-1 text-center text-xs py-1.5 rounded-lg bg-red-900/30 text-red-400 hover:bg-red-900/50">Logout</a>
            </div>
    </aside>
    <main class="flex-1 overflow-y-auto flex flex-col bg-slate-950">
        <!-- Topbar -->
        <header class="h-16 flex-shrink-0 bg-slate-900/60 backdrop-blur-md border-b border-slate-800/80 px-6 lg:px-8 flex items-center justify-between sticky top-0 z-40">
            <div class="flex items-center gap-3">
                <span class="text-xs uppercase tracking-wider font-semibold text-slate-400">Admin Portal</span>
                <span class="text-slate-600">/</span>
                <span class="text-sm font-semibold text-white"><?= $pageTitle ?? 'Dashboard' ?></span>
                <span class="hidden md:inline-flex items-center gap-1.5 ml-2 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-800/90 text-emerald-400 border border-slate-700/80">
                    📅 <?= htmlspecialchars(NepaliDate::currentBsDate(true), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <div class="flex items-center gap-3">
                <a href="<?= $adminRelBase ?>articles/create.php" class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 text-white hover:bg-brand-500 shadow-sm transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    New Article
                </a>
                <a href="<?= $adminRelBase ?>../index.php" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-800 text-slate-300 hover:text-white hover:bg-slate-700 transition">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Visit Website
                </a>
                <div class="h-4 w-px bg-slate-800 mx-1"></div>
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-full bg-gradient-to-tr from-brand-600 to-indigo-500 flex items-center justify-center text-xs font-bold text-white shadow-sm"><?= strtoupper(substr($user['full_name'] ?? $user['username'] ?? 'A', 0, 1)) ?></div>
                    <span class="hidden md:inline text-xs font-medium text-slate-300"><?= htmlspecialchars($user['username'] ?? '') ?></span>
                </div>
            </div>
        </header>

        <div class="p-6 lg:p-8 flex-1">
            <?php if (isset($_SESSION['flash'])): ?>
                <div class="mb-6 rounded-xl border px-5 py-4 text-sm font-medium <?= $_SESSION['flash']['type'] === 'success' ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300' : 'border-red-500/30 bg-red-500/10 text-red-300' ?>">
                    <?= htmlspecialchars($_SESSION['flash']['message'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>
