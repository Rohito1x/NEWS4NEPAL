<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/language.php';
require_once __DIR__ . '/backend/include/settings_helper.php';
require_once __DIR__ . '/backend/include/nepali_date.php';
require_once __DIR__ . '/backend/include/company_info.php';

$currentLanguage = Language::get();
$siteSettings = SettingsStore::getAll();
$headerColor = $siteSettings['header_color'] ?? '#27F56F';
$footerColor = $siteSettings['footer_color'] ?? '#27F56F';
$accentColor = $siteSettings['accent_color'] ?? '#e8231a';

// Database & App configuration for server-side SEO & Open Graph tags
require_once __DIR__ . '/backend/config/database.php';
$appConfig = require __DIR__ . '/backend/config/app.php';
Database::init($appConfig['database']);
$pdo = Database::getConnection(false);

$siteName = $siteSettings['site_name'] ?? ($appConfig['app']['name'] ?? 'News4Nepal');
$siteUrl = rtrim($appConfig['app']['url'] ?? '', '/');
if (empty($siteUrl)) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $siteUrl = $scheme . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

// Fetch Article metadata for server-side dynamic Open Graph (OG) & SEO tags
$slugParam = trim($_GET['slug'] ?? '');
$idParam   = trim($_GET['id'] ?? '');
$ogArticle = null;

if ($pdo && (!empty($slugParam) || !empty($idParam))) {
    try {
        if (!empty($slugParam)) {
            $ogStmt = $pdo->prepare("SELECT id, title, subtitle, slug, excerpt, content, featured_image, og_image, meta_title, meta_description, published_at FROM news WHERE slug = ? LIMIT 1");
            $ogStmt->execute([$slugParam]);
            $ogArticle = $ogStmt->fetch();
        } elseif (!empty($idParam)) {
            $ogStmt = $pdo->prepare("SELECT id, title, subtitle, slug, excerpt, content, featured_image, og_image, meta_title, meta_description, published_at FROM news WHERE id = ? LIMIT 1");
            $ogStmt->execute([$idParam]);
            $ogArticle = $ogStmt->fetch();
        }
    } catch (\Throwable $e) {
        $ogArticle = null;
    }
}

if ($ogArticle) {
    // 1. og:title -> Article Headline
    $ogHeadline = !empty($ogArticle['meta_title']) ? $ogArticle['meta_title'] : $ogArticle['title'];
    $pageTitle = $ogHeadline . ' | ' . $siteName;

    // 2. og:description -> Article Summary / Subheadline
    $rawDesc = !empty($ogArticle['meta_description'])
        ? $ogArticle['meta_description']
        : (!empty($ogArticle['excerpt'])
            ? $ogArticle['excerpt']
            : (!empty($ogArticle['subtitle']) ? $ogArticle['subtitle'] : strip_tags($ogArticle['content'])));
    $ogDescription = mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags($rawDesc))), 0, 200, '...');

    // 3. og:url -> Canonical link to the article
    $canonicalSlug = !empty($ogArticle['slug']) ? $ogArticle['slug'] : $slugParam;
    $canonicalUrl  = $siteUrl . '/article.php?slug=' . urlencode($canonicalSlug);

    // 4. og:image -> Absolute URL of Featured Image
    $rawImage = !empty($ogArticle['og_image']) ? $ogArticle['og_image'] : $ogArticle['featured_image'];
    if (!empty($rawImage)) {
        if (preg_match('#^https?://#i', $rawImage)) {
            $ogImage = $rawImage;
        } else {
            $ogImage = $siteUrl . '/' . ltrim($rawImage, '/');
        }
    } else {
        $ogImage = $siteUrl . '/assets/images/logo.png';
    }

    // 5. og:type -> article
    $ogType = 'article';
} else {
    $pageTitle     = 'Article | ' . $siteName;
    $ogHeadline    = 'News4Nepal - Independent Journalism';
    $ogDescription = $siteSettings['site_tagline'] ?? 'Independent journalism with bold storytelling.';
    $canonicalUrl  = $siteUrl . '/article.php' . (!empty($slugParam) ? '?slug=' . urlencode($slugParam) : '');
    $ogImage       = $siteUrl . '/assets/images/logo.png';
    $ogType        = 'website';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="assets/images/logo.png?v=2">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Open Graph (OG) Meta Tags for Meta / Facebook Graph API Crawlers -->
    <meta property="og:site_name" content="<?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="<?= htmlspecialchars($ogType, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($ogHeadline, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($ogDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image:alt" content="<?= htmlspecialchars($ogHeadline, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($ogHeadline, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($ogDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($ogArticle && !empty($ogArticle['published_at'])): ?>
    <meta property="article:published_time" content="<?= date('c', strtotime($ogArticle['published_at'])) ?>">
<?php endif; ?>

    <link rel="stylesheet"
          href="assets/css/style.css?v=9">
    <?php SettingsStore::renderThemeHead(); ?>

</head>

<body>

<!-- ================================
     UTILITY TOPBAR
================================= -->
<div class="news-utility-bar">
    <div class="news-utility-left">
        <div class="utility-item" id="liveClockWidget">
            <span>📅</span>
            <span id="currentDateDisplay"><?= htmlspecialchars(NepaliDate::currentBsDate(true), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="text-slate-500">•</span>
            <span id="currentTimeDisplay" style="font-weight:700; color:#f1f5f9;"><?= htmlspecialchars(NepaliDate::toDevanagariDigits(date('H:i')), ENT_QUOTES, 'UTF-8') ?> NPT</span>
        </div>
        <div class="utility-item" id="topbarWeatherWidget">
            <span>📍</span>
            <span>Kathmandu: <strong>14°C</strong> Partly Cloudy</span>
        </div>
    </div>

    <div class="news-utility-right">
        <!-- Multi-Language Translator Dropdown -->
        <div class="utility-item utility-lang-wrap">
            <span class="lang-icon">🌐</span>
            <div id="google_translate_element" class="lang-google-widget"></div>
            <select id="quickLangSelect" class="utility-lang-dropdown" title="Select Website Language" onchange="changeWebsiteLanguage(this.value)">
                <option value="en">English</option>
                <option value="ne">नेपाली (Nepali)</option>
                <option value="hi">हिन्दी (Hindi)</option>
                <option value="es">Español</option>
                <option value="fr">Français</option>
                <option value="de">Deutsch</option>
                <option value="zh-CN">中文 (Chinese)</option>
                <option value="ja">日本語 (Japanese)</option>
                <option value="ar">العربية (Arabic)</option>
            </select>
        </div>

        <div class="utility-item utility-stock-wrap">
            <span>📈 <strong>NEPSE</strong> 2,684.50 <span class="utility-stock-tag up">+18.25 (+0.68%)</span></span>
            <span style="opacity:0.3; margin:0 4px;">|</span>
            <span><strong>GOLD</strong> Rs. 154,200</span>
        </div>
        <div class="utility-social-links">
            <a href="https://facebook.com" target="_blank" title="Facebook">FB</a>
            <a href="https://x.com" target="_blank" title="X / Twitter">X</a>
            <a href="https://youtube.com" target="_blank" title="YouTube">YT</a>
        </div>
        <!-- Quick Admin Edit Link if logged in -->
        <a id="adminQuickEditBtn" href="#" class="quick-admin-edit-badge hidden" title="Edit this article in Admin Panel">
            ✏️ Edit Article
        </a>
    </div>
</div>

<!-- =================================
     HEADER
================================= -->

<header class="main-header">

    <div class="logo">
    <img src="assets/images/logo.png?v=2" alt="News4Nepal">
</div>

    <button class="mobile-menu-btn"
            id="mobileMenuBtn">
        ☰
    </button>

    <nav class="navigation" id="mainNavigation">

        <a href="index.php" class="category-link" data-category="all">Home</a>

        <a href="index.php#latest" class="category-link" data-category="all">
            Latest
        </a>

        <a href="index.php#headlines" class="category-link" data-category="all">
            Headlines
        </a>

        <a href="careers.php" class="category-link">
            Careers
        </a>

        <span id="databaseCategories"></span>

        <div class="nav-dropdown" id="otherCategoriesDropdownWrap">
            <button type="button" class="nav-dropdown-btn" id="otherCategoriesBtn" aria-expanded="false" aria-haspopup="true">
                <span>Other Categories</span>
                <span class="nav-dropdown-caret" aria-hidden="true">▾</span>
            </button>
            <div class="nav-dropdown-menu" id="otherCategoriesMenu" role="menu">
                <a href="category.php?slug=technology" class="nav-dropdown-item" role="menuitem">Technology</a>
                <a href="category.php?slug=sports" class="nav-dropdown-item" role="menuitem">Sports</a>
                <a href="category.php?slug=entertainment" class="nav-dropdown-item" role="menuitem">Entertainment</a>
                <div class="nav-dropdown-divider"></div>
                <a href="category.php?slug=all" class="nav-dropdown-item nav-dropdown-all" role="menuitem">All Categories →</a>
            </div>
        </div>

    </nav>


    <div class="header-right">

        <span class="live">

            <span class="live-dot"></span>

            LIVE
        </span>

        <!-- THEME SWITCHER -->
        <div class="theme-switcher-wrapper">
            <button class="theme-btn-trigger" id="themePickerBtn" title="Change Theme & Appearance">
                <span class="theme-color-dot"></span>
                <span>Theme</span>
            </button>
            <div class="theme-dropdown" id="themeDropdown">
                <div class="theme-dropdown-header">Accent Color</div>
                <div class="theme-color-options">
                    <button class="color-circle-btn active" data-color="red" style="background:#e8231a;" title="Crimson Red"></button>
                    <button class="color-circle-btn" data-color="blue" style="background:#0d6efd;" title="Ocean Blue"></button>
                    <button class="color-circle-btn" data-color="emerald" style="background:#059669;" title="Emerald Green"></button>
                    <button class="color-circle-btn" data-color="purple" style="background:#7c3aed;" title="Royal Purple"></button>
                    <button class="color-circle-btn" data-color="amber" style="background:#d97706;" title="Warm Amber"></button>
                </div>

                <div class="custom-color-row">
                    <span>Header Color</span>
                    <div class="custom-color-input-wrap">
                        <input type="color" id="headerColorPicker" class="theme-native-color-picker" value="<?= htmlspecialchars($headerColor) ?>" title="Choose custom header color">
                    </div>
                </div>

                <div class="custom-color-row">
                    <span>Footer Color</span>
                    <div class="custom-color-input-wrap">
                        <input type="color" id="footerColorPicker" class="theme-native-color-picker" value="<?= htmlspecialchars($footerColor) ?>" title="Choose custom footer color">
                    </div>
                </div>

                <div class="theme-dropdown-header" style="margin-top: 10px; margin-bottom: 6px;">Quick Presets</div>
                <div class="theme-quick-swatches">
                    <button class="swatch-mini-btn" data-header="#27F56F" data-footer="#27F56F" style="background:#27F56F;" title="Neon Green"></button>
                    <button class="swatch-mini-btn" data-header="#0a0a0a" data-footer="#0a0a0a" style="background:#0a0a0a;" title="Midnight Dark"></button>
                    <button class="swatch-mini-btn" data-header="#0d6efd" data-footer="#0d6efd" style="background:#0d6efd;" title="Ocean Blue"></button>
                    <button class="swatch-mini-btn" data-header="#e8231a" data-footer="#e8231a" style="background:#e8231a;" title="Crimson Red"></button>
                    <button class="swatch-mini-btn" data-header="#7c3aed" data-footer="#7c3aed" style="background:#7c3aed;" title="Royal Purple"></button>
                </div>

                <div class="theme-mode-row">
                    <span>🌙 Dark Mode</span>
                    <div class="dark-toggle-switch" id="darkModeToggle" title="Toggle Dark/Light Mode"></div>
                </div>
                <button type="button" id="resetToAdminThemeBtn" class="reset-admin-theme-btn" title="Reset custom colors to admin default">↺ Reset to Default Color</button>
            </div>
        </div>

        <button class="login"
                id="loginButton">

            Login

        </button>

        <button class="search-btn"
                id="searchToggle">

            ⌕

        </button>

    </div>

</header>

<!-- Reading Progress Bar -->
<div class="reading-progress-bar" id="readingProgressBar"></div>

<!-- Back to Top Button -->
<button class="back-to-top" id="backToTopBtn" title="Back to top">↑</button>


<!-- Backdrop Overlay for Mobile Menu -->
<div class="mobile-menu-backdrop" id="mobileMenuBackdrop"></div>

<!-- =================================
     MOBILE MENU
================================= -->
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-menu-header">
        <span>MENU &bull; NEWS4NEPAL</span>
        <button id="mobileMenuClose" aria-label="Close Navigation Menu">✕</button>
    </div>

    <!-- Search inside Mobile Menu -->
    <div class="mobile-menu-search">
        <form action="search.php" method="get" style="display:flex; width:100%; gap:6px;">
            <input type="text" name="q" placeholder="Search news, topics..." required>
            <button type="submit">🔍</button>
        </form>
    </div>

    <!-- Multi-Language Translator for Android & Mobile -->
    <div class="mobile-menu-section mobile-lang-section">
        <div class="mobile-menu-section-title">🌐 Language / भाषा परिवर्तन</div>
        <div class="mobile-lang-select-wrap">
            <select id="mobileLangSelect" class="mobile-lang-dropdown" onchange="changeWebsiteLanguage(this.value)">
                <option value="en">English (English)</option>
                <option value="ne">नेपाली (Nepali)</option>
                <option value="hi">हिन्दी (Hindi)</option>
                <option value="es">Español (Spanish)</option>
                <option value="fr">Français (French)</option>
                <option value="de">Deutsch (German)</option>
                <option value="zh-CN">中文 (Chinese)</option>
                <option value="ja">日本語 (Japanese)</option>
                <option value="ar">العربية (Arabic)</option>
            </select>
        </div>
        <div class="mobile-lang-chips">
            <button type="button" class="mobile-lang-chip" data-lang="en" onclick="changeWebsiteLanguage('en')">English</button>
            <button type="button" class="mobile-lang-chip" data-lang="ne" onclick="changeWebsiteLanguage('ne')">नेपाली</button>
            <button type="button" class="mobile-lang-chip" data-lang="hi" onclick="changeWebsiteLanguage('hi')">हिन्दी</button>
            <button type="button" class="mobile-lang-chip" data-lang="es" onclick="changeWebsiteLanguage('es')">Español</button>
            <button type="button" class="mobile-lang-chip" data-lang="zh-CN" onclick="changeWebsiteLanguage('zh-CN')">中文</button>
        </div>
    </div>

    <nav>
        <div class="mobile-menu-section-title">📰 Sections & Pages</div>
        <a href="index.php">Home</a>
        <a href="index.php#latest">Latest Stories</a>
        <a href="index.php#headlines">Headlines</a>
        <a href="careers.php">Careers & Jobs</a>
        <div id="mobileDatabaseCategories">
            <a href="category.php?slug=politics">Politics</a>
            <a href="category.php?slug=nepal">Nepal</a>
            <a href="category.php?slug=world">World</a>
            <a href="category.php?slug=business">Business</a>
        </div>
        <div class="mobile-dropdown" id="mobileOtherCatWrap">
            <button type="button" class="mobile-dropdown-btn" id="mobileOtherCatBtn" aria-expanded="false">
                <span>Other Categories</span>
                <span class="nav-dropdown-caret" aria-hidden="true">▾</span>
            </button>
            <div class="mobile-dropdown-list" id="mobileOtherCategories">
                <a href="category.php?slug=technology">Technology</a>
                <a href="category.php?slug=sports">Sports</a>
                <a href="category.php?slug=entertainment">Entertainment</a>
                <a href="category.php?slug=all">All Categories →</a>
            </div>
        </div>
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact & Tips</a>
    </nav>

    <!-- Quick Theme Switch in Mobile Menu -->
    <div class="mobile-menu-section" style="padding-top:12px; border-top:1px solid rgba(255,255,255,0.1);">
        <div class="mobile-menu-section-title">🎨 Appearance</div>
        <button type="button" class="mobile-menu-theme-btn" id="mobileDarkToggleBtn" style="width:100%; padding:10px; background:#1e293b; color:#fff; border:1px solid #334155; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer;">
            🌙 Toggle Dark / Light Mode
        </button>
    </div>
</div>
<!-- =================================
     SEARCH
================================= -->

<div class="search-panel"
     id="searchPanel">

    <div class="search-container">

        <input
            type="text"
            id="searchInput"
            placeholder="Search news..."
        >

        <button id="searchClose">
            ✕
        </button>

    </div>

</div>


<!-- =================================
     ARTICLE
================================= -->

<main class="article-page">


    <!-- BREADCRUMB -->

    <div class="article-breadcrumb">

        <a href="index.php">
            Home
        </a>

        <span>→</span>

        <span>Politics</span>

    </div>


    <!-- ARTICLE HEADER -->

    <header class="article-header">

    <div class="article-category" id="articleCategory">
        Loading...
    </div>

    <h1 id="articleTitle">
        Loading article...
    </h1>

    <p class="article-lead" id="articleExcerpt">
        Loading...
    </p>

    <div class="article-info">

        <div class="article-author">

            <div class="author-avatar" id="authorAvatar">
                <img src="assets/images/logo.png?v=2" alt="News4Nepal">
            </div>

            <div class="article-author-details">

                <strong id="articleAuthor">
                    News4Nepal
                </strong>

                <span id="articleDate" class="article-publish-date">
                    Loading...
                </span>

            </div>

        </div>

        <div class="article-engagement">

            <div class="article-stat">

                <span class="stat-icon">👁</span>

                <strong id="articleViews">
                    0
                </strong>

                <span>
                    Views
                </span>

            </div>

            <button
                class="article-stat like-button"
                id="likeButton"
                type="button"
                title="Like this article">

                <span id="likeIcon">♡</span>

                <strong id="likeCount">
                    0
                </strong>

                <span>
                    Likes
                </span>

            </button>

            <button
                class="article-stat share-button"
                id="shareButton"
                type="button"
                title="Share article">

                <span>↗</span>

                <span>
                    Share
                </span>

            </button>

        </div>

        <div class="article-actions-bar">
            <div class="article-time">
                ⏱️ <span id="articleReadingTime">1 MIN READ</span>
            </div>

            <!-- Reading Tools: Font Resizer, Audio, Print -->
            <div class="article-reading-tools">
                <div class="font-resizer" title="Adjust text size">
                    <button type="button" id="fontDecreaseBtn" title="Decrease font size">A-</button>
                    <span class="font-size-indicator" id="fontSizeIndicator">100%</span>
                    <button type="button" id="fontIncreaseBtn" title="Increase font size">A+</button>
                </div>

                <button type="button" class="tool-btn" id="ttsAudioBtn" title="Listen to this article">
                    <span id="ttsIcon">🔊</span>
                    <span id="ttsText">Listen</span>
                </button>

                <button type="button" class="tool-btn" id="printArticleBtn" title="Print this story">
                    <span>🖨️</span>
                    <span>Print</span>
                </button>
            </div>
        </div>

    </div>

</header>


    <!-- ARTICLE IMAGE -->

    <figure class="article-image">

    <img
        id="articleImage"
        src=""
        alt="News4Nepal article">

    <figcaption id="articleCaption">
    </figcaption>

</figure>


    <!-- ARTICLE BODY -->

    <div class="article-layout">


        <!-- SHARE SIDEBAR -->

        <aside class="article-share">

            <span>
                SHARE
            </span>

            <button type="button" class="article-share-btn share-fb" data-platform="fb" title="Share on Facebook">
                f
            </button>

            <button type="button" class="article-share-btn share-x" data-platform="x" title="Share on X / Twitter">
                X
            </button>

            <button type="button" class="article-share-btn share-wa" data-platform="wa" title="Share via WhatsApp">
                WA
            </button>

            <button type="button" class="article-share-btn share-copy" data-platform="copy" title="Copy article link">
                🔗
            </button>

        </aside>


        <!-- CONTENT -->

        <div class="article-body-column">
            <article
                class="article-content"
                id="articleContent">

                <p>
                    Loading article...
                </p>

            </article>

            <div class="article-end-author" id="articleEndAuthor">
                <div class="author-avatar article-end-author-avatar">
                    <img id="articleEndAuthorImg" src="assets/images/ranjeet-pandey.jpg?v=1" alt="Ranjeet Pandey" onerror="this.src='assets/images/logo.png?v=2';">
                </div>
                <div class="article-end-author-info">
                    <span class="article-end-author-label">Author</span>
                    <strong id="articleEndAuthorName">Ranjeet Pandey</strong>
                </div>
            </div>
        </div>
    </div>


    <!-- RELATED STORIES -->

    <section class="related-section">

        <div class="related-header">

            <span>
                MORE NEWS
            </span>

            <h2>
                Related Stories
            </h2>

        </div>


        <div class="related-grid" id="relatedNewsGrid">

            <article class="related-card">

                <img
                    src="https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=800&q=80"
                    alt="Business news">

                <div>

                    <span>
                        BUSINESS
                    </span>

                    <h3>
                        Nepal's economy shows signs of new growth
                    </h3>

                    <a href="#">
                        Read Story →
                    </a>

                </div>

            </article>


            <article class="related-card">

                <img
                    src="https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=800&q=80"
                    alt="Technology news">

                <div>

                    <span>
                        TECHNOLOGY
                    </span>

                    <h3>
                        New technology is changing the way Nepal connects
                    </h3>

                    <a href="#">
                        Read Story →
                    </a>

                </div>

            </article>


            <article class="related-card">

                <img
                    src="https://images.unsplash.com/photo-1495020689067-958852a7765e?auto=format&fit=crop&w=800&q=80"
                    alt="World news">

                <div>

                    <span>
                        WORLD
                    </span>

                    <h3>
                        Important international developments to watch
                    </h3>

                    <a href="#">
                        Read Story →
                    </a>

                </div>

            </article>

        </div>

    </section>

    <!-- READER DISCUSSION & COMMENTS -->
    <section class="article-comments-section" id="commentsSection">
        <div class="comments-header-row">
            <div>
                <span class="section-label">COMMUNITY VOICES</span>
                <h3 style="font-size:24px; font-weight:800; margin-top:4px;">Reader Discussion</h3>
            </div>
            <span class="comments-count-pill" id="commentsCountBadge">0 Comments</span>
        </div>

        <!-- Comment Form -->
        <div class="comment-form-box">
            <h4 style="font-size:16px; font-weight:800; margin-bottom:12px;">Join the Conversation</h4>
            <div id="commentAlert" style="display:none;" class="apply-alert-msg"></div>
            <form id="articleCommentForm" class="apply-form-grid">
                <!-- Anti-spam Honeypot -->
                <input type="text" name="website_url" style="display:none;" tabindex="-1" autocomplete="off">
                <input type="hidden" name="news_id" id="commentNewsId" value="">
                <input type="hidden" name="news_slug" id="commentNewsSlug" value="">

                <div>
                    <label class="apply-label">Your Name *</label>
                    <input type="text" name="author_name" class="apply-input" placeholder="e.g. Ramesh Karki" required>
                </div>
                <div>
                    <label class="apply-label">Email Address (Kept Private) *</label>
                    <input type="email" name="author_email" class="apply-input" placeholder="e.g. ramesh@example.com" required>
                </div>
                <div class="apply-col-span-2">
                    <label class="apply-label">Your Comment & Perspective *</label>
                    <textarea name="content" rows="3" class="apply-textarea" placeholder="Share your insights respectfully..." required></textarea>
                </div>
                <div class="apply-col-span-2">
                    <button type="submit" id="submitCommentBtn" class="btn-primary-glow" style="cursor:pointer; border:none;">
                        Post Comment →
                    </button>
                </div>
            </form>
        </div>

        <!-- Comments List -->
        <div class="comments-list" id="commentsListContainer">
            <div style="text-align:center; padding:25px; color:#94a3b8; font-size:14px;">
                Be the first to share your thoughts on this story.
            </div>
        </div>
    </section>

</main>


<!-- =================================
     FOOTER
================================= -->

<footer class="site-footer">

    <div class="footer-top-banner">
        <div class="footer-banner-content">
            <div class="footer-banner-text">
                <span class="footer-sparkle">✨ STAY INFORMED</span>
                <h4>Never miss breaking news from Nepal & across the globe</h4>
                <p>Delivered straight to your inbox every morning with verified insights & unbiased reporting.</p>
            </div>
            <form class="footer-subscribe-form newsletter-form">
                <input type="email" placeholder="Enter your email address..." required>
                <button type="submit">Subscribe Free →</button>
            </form>
        </div>
    </div>

    <div class="footer-main">

        <div class="footer-brand">

            <div class="logo">
                <img src="assets/images/logo.png?v=2" alt="News4Nepal">
            </div>

            <p class="footer-tagline">
                Uncompromising Truth. Fearless Journalism. Delivering 24/7 verified news, deep analysis, and live updates across Nepal and worldwide.
            </p>

            <div class="footer-status-pill">
                <span class="live-dot-pulse"></span>
                <strong>NEWS4NEPAL VERIFIED DESK</strong> &bull; 24/7 LIVE
            </div>
            <?= CompanyInfo::renderFooterContact(SettingsStore::contactInfo()) ?>

        </div>


        <div class="footer-column">
            <h3>DISCOVER</h3>
            <a href="index.php">Home Feed</a>
            <a href="index.php#latest">Latest Stories</a>
            <a href="careers.php">Careers & Jobs</a>
            <a href="search.php">Search Archive</a>
            <a href="about.php">About Newsroom</a>
            <a href="team.php">Our Team</a>
            <a href="contact.php">Contact & News Tips</a>
            <a href="rss.php">RSS Feed</a>
        </div>

        <div class="footer-column">
            <h3>EDITORIAL SECTIONS</h3>
            <a href="category.php?slug=politics">Politics & Policy</a>
            <a href="category.php?slug=nepal">Nepal</a>
            <a href="category.php?slug=world">World Affairs</a>
            <a href="category.php?slug=business">Economy & Markets</a>
            <div class="footer-other-cats" id="footerOtherCatWrap">
                <button type="button" class="footer-other-cat-btn" id="footerOtherCatBtn" aria-expanded="false">
                    <span>Other Categories</span>
                    <span class="nav-dropdown-caret" aria-hidden="true">▾</span>
                </button>
                <div class="footer-other-cat-menu" id="footerOtherCategories">
                    <a href="category.php?slug=technology">Technology</a>
                    <a href="category.php?slug=sports">Sports</a>
                    <a href="category.php?slug=entertainment">Entertainment</a>
                    <a href="category.php?slug=all">All Categories →</a>
                </div>
            </div>
        </div>

        <div class="footer-column">
            <h3>CONNECT WITH US</h3>
            <a href="https://facebook.com" target="_blank" rel="noopener">
                <span class="social-icon-badge">FB</span> Facebook
            </a>
            <a href="https://x.com" target="_blank" rel="noopener">
                <span class="social-icon-badge">X</span> X / Twitter
            </a>
            <a href="https://youtube.com" target="_blank" rel="noopener">
                <span class="social-icon-badge">YT</span> YouTube
            </a>
            <a href="https://instagram.com" target="_blank" rel="noopener">
                <span class="social-icon-badge">IG</span> Instagram
            </a>
            <a href="admin/login.php" class="admin-portal-link">
                🔐 Staff & Admin Portal
            </a>
        </div>

    </div>

    <div class="footer-bottom">
        <div class="footer-copyright">
            <span>© 2026 <strong><?= htmlspecialchars(CompanyInfo::BRAND_NAME, ENT_QUOTES, 'UTF-8') ?></strong> &bull; <?= htmlspecialchars(CompanyInfo::NAME, ENT_QUOTES, 'UTF-8') ?>. All rights reserved.</span>
            <span class="footer-subtext footer-reg-line"><?= htmlspecialchars(CompanyInfo::footerMetaLine(), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="footer-legal-links">
            <a href="about.php">Editorial Standards</a>
            <a href="contact.php">Send a Tip</a>
            <a href="sitemap.php">XML Sitemap</a>
            <a href="rss.php">RSS</a>
        </div>

        </div>

    </div>

</footer>


<!-- LOGIN MODAL -->

<div class="login-modal"
     id="loginModal">

    <div class="login-box">

        <button class="login-close"
                id="loginClose">

            ✕

        </button>

        <div class="login-logo">
            News4Nepal
        </div>

        <span class="login-label">
            MEMBER ACCESS
        </span>

        <h2>
            Welcome Back
        </h2>

        <p class="login-description">
            Sign in to access your News4Nepal account.
        </p>

        <form id="loginForm">

            <label for="loginEmail">
                Email Address
            </label>

            <input
                type="email"
                id="loginEmail"
                placeholder="you@example.com"
                required
            >

            <label for="loginPassword">
                Password
            </label>

            <input
                type="password"
                id="loginPassword"
                placeholder="Enter your password"
                required
            >

            <button
                type="submit"
                class="login-submit">

                LOGIN →

            </button>

        </form>

        <p class="login-note">
            Frontend demo — authentication will be connected later.
        </p>

    </div>

</div>

<script>

document.addEventListener("DOMContentLoaded", async function () {

    /*
    |--------------------------------------------------------------------------
    | GET ARTICLE SLUG FROM URL
    |--------------------------------------------------------------------------
    */

    const params = new URLSearchParams(window.location.search);

    const slug = params.get("slug");

    if (!slug) {

        showArticleError("No article was specified.");

        return;
    }


    /*
    |--------------------------------------------------------------------------
    | API URL
    |--------------------------------------------------------------------------
    */

   const apiUrl =
    "./backend/api/news.php?action=single&slug="
    + encodeURIComponent(slug);

    /*
    |--------------------------------------------------------------------------
    | LOAD ARTICLE
    |--------------------------------------------------------------------------
    */

    try {

        const response = await fetch(apiUrl);

        const result = await response.json();


        if (!result.success || !result.data) {

            showArticleError(
                result.error || "Article not found."
            );

            return;
        }


        const article = result.data;


        /*
        |--------------------------------------------------------------------------
        | ARTICLE DATA
        |--------------------------------------------------------------------------
        */

        document.title =
            article.title + " | News4Nepal";


        document.getElementById("articleCategory").textContent =
            article.category_name || "NEWS";


        document.getElementById("articleTitle").textContent =
            article.title || "";


        document.getElementById("articleExcerpt").textContent =
            article.excerpt || "";


        const resolvedAuthor = resolveAuthorName(article);

        document.getElementById("articleAuthor").textContent =
            "News4Nepal";

        const endAuthorNameEl = document.getElementById("articleEndAuthorName");
        if (endAuthorNameEl) {
            endAuthorNameEl.textContent = resolvedAuthor;
        }
        const endAuthorImgEl = document.getElementById("articleEndAuthorImg");
        if (endAuthorImgEl) {
            if (resolvedAuthor === "Ranjeet Pandey") {
                endAuthorImgEl.src = "assets/images/ranjeet-pandey.jpg?v=1";
                endAuthorImgEl.alt = "Ranjeet Pandey";
                endAuthorImgEl.classList.remove("is-logo-mode");
            } else {
                endAuthorImgEl.src = "assets/images/logo.png?v=2";
                endAuthorImgEl.alt = resolvedAuthor;
                endAuthorImgEl.classList.add("is-logo-mode");
            }
        }


        document.getElementById("articleDate").textContent =
            formatDate(article.published_at);


        document.getElementById("articleViews").textContent =
            Number(article.views || 0).toLocaleString();


        document.getElementById("articleReadingTime").textContent =
            (article.reading_time || 1) + " MIN READ";


        /*
        |--------------------------------------------------------------------------
        | ARTICLE IMAGE
        |--------------------------------------------------------------------------
        */

        const articleImage =
            document.getElementById("articleImage");


        if (article.featured_image) {

            articleImage.src =
                article.featured_image;
            articleImage.classList.remove("is-logo-fallback");

        } else {

            articleImage.src =
                "assets/images/logo.png?v=2";
            articleImage.classList.add("is-logo-fallback");
        }
        articleImage.onerror = function () {
            this.src = "assets/images/logo.png?v=2";
            this.classList.add("is-logo-fallback");
        };


        articleImage.alt =
            article.title || "News4Nepal";


        document.getElementById("articleCaption").textContent =
            article.title || "";


        /*
        |--------------------------------------------------------------------------
        | ARTICLE CONTENT
        |--------------------------------------------------------------------------
        */

        const content =
            document.getElementById("articleContent");


        if (article.content) {

            content.innerHTML = article.content;

        } else {

            content.innerHTML =
                "<p>No article content available.</p>";
        }


        /*
        |--------------------------------------------------------------------------
        | BREADCRUMB
        |--------------------------------------------------------------------------
        */

        const breadcrumb =
            document.querySelector(".article-breadcrumb span:last-child");


        if (breadcrumb) {

            breadcrumb.textContent =
                article.category_name || "News";
        }


        /*
        |--------------------------------------------------------------------------
        | READING TIME CALCULATION
        |--------------------------------------------------------------------------
        */
        const textToCount = (article.title || "") + " " + (article.excerpt || "") + " " + (content ? content.innerText : "");
        const wordCount = textToCount.trim().split(/\s+/).filter(Boolean).length;
        const calculatedMinutes = Math.max(1, Math.ceil(wordCount / 200));
        const readingTimeEl = document.getElementById("articleReadingTime");
        if (readingTimeEl) {
            readingTimeEl.textContent = calculatedMinutes + " MIN READ (" + wordCount + " words)";
        }

        /*
        |--------------------------------------------------------------------------
        | QUICK EDIT LINK
        |--------------------------------------------------------------------------
        */
        const quickEditBtn = document.getElementById("adminQuickEditBtn");
        if (quickEditBtn && article.id) {
            quickEditBtn.href = "admin/articles/edit.php?id=" + encodeURIComponent(article.id);
            quickEditBtn.classList.remove("hidden");
        }

        /*
        |--------------------------------------------------------------------------
        | LOAD RELATED STORIES
        |--------------------------------------------------------------------------
        */
        loadRelatedStories(article.category_slug, article.id);

        /* Initialize comments */
        const cNewsId = document.getElementById("commentNewsId");
        const cNewsSlug = document.getElementById("commentNewsSlug");
        if (cNewsId) cNewsId.value = article.id;
        if (cNewsSlug) cNewsSlug.value = article.slug;
        loadArticleComments(article.id);

        /* Inject SEO Schema.org structured data */
        injectSchemaOrg(article);
    } catch (error) {

        console.error(
            "Article loading error:",
            error
        );

        showArticleError(
            "Unable to load this article."
        );
    }


    /*
    |--------------------------------------------------------------------------
    | FONT RESIZER
    |--------------------------------------------------------------------------
    */
    let currentFontScale = 100;
    const fontDecreaseBtn = document.getElementById("fontDecreaseBtn");
    const fontIncreaseBtn = document.getElementById("fontIncreaseBtn");
    const fontSizeIndicator = document.getElementById("fontSizeIndicator");
    const articleContentEl = document.getElementById("articleContent");

    if (fontDecreaseBtn && fontIncreaseBtn && articleContentEl) {
        fontDecreaseBtn.addEventListener("click", function () {
            if (currentFontScale > 80) {
                currentFontScale -= 10;
                applyFontScale();
            }
        });

        fontIncreaseBtn.addEventListener("click", function () {
            if (currentFontScale < 150) {
                currentFontScale += 10;
                applyFontScale();
            }
        });

        function applyFontScale() {
            articleContentEl.style.fontSize = (currentFontScale / 100) * 18 + "px";
            if (fontSizeIndicator) {
                fontSizeIndicator.textContent = currentFontScale + "%";
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | TEXT TO SPEECH (AUDIO READER)
    |--------------------------------------------------------------------------
    */
    const ttsAudioBtn = document.getElementById("ttsAudioBtn");
    const ttsIcon = document.getElementById("ttsIcon");
    const ttsText = document.getElementById("ttsText");
    let isSpeaking = false;

    if (ttsAudioBtn && "speechSynthesis" in window) {
        ttsAudioBtn.addEventListener("click", function () {
            if (isSpeaking) {
                window.speechSynthesis.cancel();
                isSpeaking = false;
                if (ttsIcon) ttsIcon.textContent = "🔊";
                if (ttsText) ttsText.textContent = "Listen";
                ttsAudioBtn.classList.remove("active");
            } else {
                window.speechSynthesis.cancel();
                const title = document.getElementById("articleTitle")?.textContent || "";
                const bodyText = document.getElementById("articleContent")?.innerText || "";
                const fullText = title + ". " + bodyText;

                if (!fullText.trim()) return;

                const utterance = new SpeechSynthesisUtterance(fullText);
                utterance.rate = 0.95;
                utterance.pitch = 1.0;

                utterance.onend = function () {
                    isSpeaking = false;
                    if (ttsIcon) ttsIcon.textContent = "🔊";
                    if (ttsText) ttsText.textContent = "Listen";
                    ttsAudioBtn.classList.remove("active");
                };

                utterance.onerror = function () {
                    isSpeaking = false;
                    if (ttsIcon) ttsIcon.textContent = "🔊";
                    if (ttsText) ttsText.textContent = "Listen";
                    ttsAudioBtn.classList.remove("active");
                };

                window.speechSynthesis.speak(utterance);
                isSpeaking = true;
                if (ttsIcon) ttsIcon.textContent = "⏹️";
                if (ttsText) ttsText.textContent = "Stop";
                ttsAudioBtn.classList.add("active");
            }
        });
    } else if (ttsAudioBtn) {
        ttsAudioBtn.style.display = "none";
    }


    /*
    |--------------------------------------------------------------------------
    | PRINT ARTICLE
    |--------------------------------------------------------------------------
    */
    const printArticleBtn = document.getElementById("printArticleBtn");
    if (printArticleBtn) {
        printArticleBtn.addEventListener("click", function () {
            window.print();
        });
    }


    /*
    |--------------------------------------------------------------------------
    | SIDEBAR SOCIAL SHARE BUTTONS
    |--------------------------------------------------------------------------
    */
    const shareBtns = document.querySelectorAll(".article-share-btn");
    shareBtns.forEach(btn => {
        btn.addEventListener("click", function () {
            const platform = this.dataset.platform;
            const currentUrl = encodeURIComponent(window.location.href);
            const currentTitle = encodeURIComponent(document.title);

            let shareUrl = "";
            if (platform === "fb") {
                shareUrl = "https://www.facebook.com/sharer/sharer.php?u=" + currentUrl;
                window.open(shareUrl, "_blank", "width=600,height=400");
            } else if (platform === "x") {
                shareUrl = "https://twitter.com/intent/tweet?url=" + currentUrl + "&text=" + currentTitle;
                window.open(shareUrl, "_blank", "width=600,height=400");
            } else if (platform === "wa") {
                shareUrl = "https://api.whatsapp.com/send?text=" + currentTitle + "%20" + currentUrl;
                window.open(shareUrl, "_blank");
            } else if (platform === "copy") {
                navigator.clipboard.writeText(window.location.href).then(() => {
                    const originalText = this.innerHTML;
                    this.innerHTML = "✓";
                    setTimeout(() => {
                        this.innerHTML = originalText;
                    }, 2000);
                }).catch(() => {
                    alert("Article link copied!");
                });
            }
        });
    });


    /*
    |--------------------------------------------------------------------------
    | LIKE BUTTON
    |--------------------------------------------------------------------------
    */

    const likeButton =
        document.getElementById("likeButton");

    const likeCount =
        document.getElementById("likeCount");

    const likeIcon =
        document.getElementById("likeIcon");


    let liked = false;


    if (likeButton) {

        likeButton.addEventListener(
            "click",
            function () {

                if (!liked) {

                    const currentLikes =
                        Number(likeCount.textContent) || 0;

                    likeCount.textContent =
                        currentLikes + 1;

                    likeIcon.textContent = "♥";

                    likeButton.classList.add("liked");

                    liked = true;

                } else {

                    const currentLikes =
                        Number(likeCount.textContent) || 0;

                    likeCount.textContent =
                        Math.max(0, currentLikes - 1);

                    likeIcon.textContent = "♡";

                    likeButton.classList.remove("liked");

                    liked = false;
                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | GENERAL SHARE BUTTON
    |--------------------------------------------------------------------------
    */

    const shareButton =
        document.getElementById("shareButton");


    if (shareButton) {

        shareButton.addEventListener(
            "click",
            async function () {

                const articleUrl =
                    window.location.href;


                if (navigator.share) {

                    try {

                        await navigator.share({

                            title:
                                document.title,

                            text:
                                "Read this story on News4Nepal",

                            url:
                                articleUrl

                        });

                    } catch (error) {

                        console.log(
                            "Share cancelled."
                        );
                    }

                } else {

                    try {

                        await navigator.clipboard.writeText(
                            articleUrl
                        );

                        alert(
                            "Article link copied!"
                        );

                    } catch (error) {

                        alert(
                            "Unable to copy article link."
                        );
                    }

                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | HELPER FUNCTIONS
    |--------------------------------------------------------------------------
    */

    function resolveAuthorName(article) {
        const rawAuthor = (article && article.author_name ? String(article.author_name) : "").trim();
        if (!rawAuthor || rawAuthor === "News4Nepal Admin" || rawAuthor === "News4Nepal Desk") {
            return "Ranjeet Pandey";
        }
        return rawAuthor;
    }

    function formatDate(dateString) {

        if (!dateString) {
            return "";
        }

        if (window.NepaliDate) {
            const bs = window.NepaliDate.format(dateString);
            if (bs) {
                return bs;
            }
        }

        return dateString;
    }


    function showArticleError(message) {

        const content =
            document.getElementById("articleContent");

        if (content) {

            content.innerHTML = `
                <div class="article-error">
                    <h2>Article unavailable</h2>
                    <p>${message}</p>
                    <a href="index.php">
                        ← Back to News4Nepal
                    </a>
                </div>
            `;
        }

    }

    async function loadRelatedStories(categorySlug, currentId) {
        const relatedGrid = document.getElementById("relatedNewsGrid");
        if (!relatedGrid) return;

        try {
            let fetchUrl = "./backend/api/news.php?action=list&limit=4";
            if (categorySlug) {
                fetchUrl += "&category=" + encodeURIComponent(categorySlug);
            }

            const res = await fetch(fetchUrl);
            const data = await res.json();

            if (data.success && Array.isArray(data.data)) {
                const stories = data.data.filter(item => item.id !== currentId).slice(0, 3);
                if (stories.length > 0) {
                    relatedGrid.innerHTML = stories.map(story => {
                        const hasImg = Boolean(story.featured_image && String(story.featured_image).trim() !== '');
                        const imgSrc = hasImg ? story.featured_image : 'assets/images/logo.png?v=2';
                        const imgCls = hasImg ? '' : 'is-logo-fallback';
                        return `
                        <article class="related-card">
                            <img src="${imgSrc}" class="${imgCls}" alt="${escapeHtmlText(story.title)}" onerror="this.src='assets/images/logo.png?v=2'; this.classList.add('is-logo-fallback');">
                            <div>
                                <span>${escapeHtmlText(story.category_name || 'NEWS')}</span>
                                <h3>${escapeHtmlText(story.title)}</h3>
                                <a href="article.php?slug=${encodeURIComponent(story.slug)}">Read Story →</a>
                            </div>
                        </article>
                    `;
                    }).join('');
                }
            }
        } catch (err) {
            console.log("Error loading related stories:", err);
        }
    }

    function escapeHtmlText(str) {
        if (!str) return '';
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }
    /*
    |--------------------------------------------------------------------------
    | COMMENTS HANDLING & SCHEMA.ORG
    |--------------------------------------------------------------------------
    */
    async function loadArticleComments(newsId) {
        const listContainer = document.getElementById("commentsListContainer");
        const badge = document.getElementById("commentsCountBadge");
        if (!listContainer || !newsId) return;

        try {
            const res = await fetch("./backend/api/comments.php?action=list&news_id=" + encodeURIComponent(newsId));
            const data = await res.json();

            if (data.success && Array.isArray(data.data)) {
                if (badge) badge.textContent = data.count + (data.count === 1 ? " Comment" : " Comments");

                if (data.data.length === 0) {
                    listContainer.innerHTML = '<div style="text-align:center; padding:25px; color:#94a3b8; font-size:14px;">Be the first to share your perspective on this report.</div>';
                    return;
                }

                listContainer.innerHTML = data.data.map(c => `
                    <div class="comment-item">
                        <div class="comment-author-row">
                            <div class="comment-avatar">${escapeHtmlText(c.author_name ? c.author_name.charAt(0).toUpperCase() : 'U')}</div>
                            <div class="comment-author-meta">
                                <h5>${escapeHtmlText(c.author_name)}</h5>
                                <span class="comment-time">${formatDate(c.created_at)}</span>
                            </div>
                        </div>
                        <div class="comment-text">${escapeHtmlText(c.content).replace(/\\n/g, '<br>')}</div>
                    </div>
                `).join('');
            }
        } catch (err) {
            console.error("Comments error:", err);
        }
    }

    const commentForm = document.getElementById("articleCommentForm");
    const commentAlert = document.getElementById("commentAlert");
    const submitCommentBtn = document.getElementById("submitCommentBtn");

    if (commentForm) {
        commentForm.addEventListener("submit", async function(e) {
            e.preventDefault();
            if (commentAlert) commentAlert.style.display = "none";
            if (submitCommentBtn) {
                submitCommentBtn.disabled = true;
                submitCommentBtn.textContent = "Posting...";
            }

            const formData = new FormData(commentForm);

            try {
                const res = await fetch("./backend/api/comments.php?action=create", {
                    method: "POST",
                    body: formData
                });
                const result = await res.json();

                if (result.success) {
                    if (commentAlert) {
                        commentAlert.className = "apply-alert-msg success";
                        commentAlert.textContent = result.message || "Comment posted!";
                        commentAlert.style.display = "block";
                    }
                    commentForm.reset();
                } else {
                    if (commentAlert) {
                        commentAlert.className = "apply-alert-msg error";
                        commentAlert.textContent = result.error || "Failed to submit comment.";
                        commentAlert.style.display = "block";
                    }
                }
            } catch (err) {
                if (commentAlert) {
                    commentAlert.className = "apply-alert-msg error";
                    commentAlert.textContent = "Unable to connect. Please try again.";
                    commentAlert.style.display = "block";
                }
            } finally {
                if (submitCommentBtn) {
                    submitCommentBtn.disabled = false;
                    submitCommentBtn.textContent = "Post Comment →";
                }
            }
        });
    }

    function injectSchemaOrg(article) {
        try {
            const script = document.createElement("script");
            script.type = "application/ld+json";
            script.textContent = JSON.stringify({
                "@context": "https://schema.org",
                "@type": "NewsArticle",
                "headline": article.title,
                "image": [article.featured_image || "assets/images/logo.png"],
                "datePublished": article.published_at,
                "dateModified": article.updated_at || article.published_at,
                "author": [{
                    "@type": "Person",
                    "name": resolveAuthorName(article)
                }],
                "publisher": {
                    "@type": "Organization",
                    "name": "News4Nepal",
                    "logo": {
                        "@type": "ImageObject",
                        "url": window.location.origin + "/assets/images/logo.png"
                    }
                },
                "description": article.excerpt
            });
            document.head.appendChild(script);
        } catch (e) {}
    }

});

</script>

<script src="assets/js/nepali-date.js?v=1"></script>
<script src="assets/js/script.js?v=3"></script>

</body>

</html>