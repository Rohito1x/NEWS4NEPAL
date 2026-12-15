<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/language.php';
require_once __DIR__ . '/backend/include/nepali_date.php';
require_once __DIR__ . '/backend/include/company_info.php';

$currentLanguage = Language::get();
require_once __DIR__ . '/backend/include/settings_helper.php';
$siteSettings = SettingsStore::getAll();
$headerColor = $siteSettings['header_color'] ?? '#27F56F';
$footerColor = $siteSettings['footer_color'] ?? '#27F56F';
$accentColor = $siteSettings['accent_color'] ?? '#e8231a';
require_once __DIR__ . '/backend/config/database.php';


$activeAds = [];
try {
    $pdo = Database::getConnection(false);
    if ($pdo) {
        $adStmt = $pdo->prepare("
            SELECT * FROM advertisements 
            WHERE is_active = 1 
              AND (start_date IS NULL OR start_date <= CURDATE()) 
              AND (end_date IS NULL OR end_date >= CURDATE()) 
            ORDER BY id DESC
        ");
        $adStmt->execute();
        $activeAds = $adStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (\Throwable $e) {
    error_log('Advertisement / DB query notice: ' . $e->getMessage());
    $activeAds = [];
}

function render_ad($ads, $position) {
    if (empty($ads)) return;

    $matchingAds = array_filter($ads, function($ad) use ($position) {
        return $ad['position'] === $position;
    });

    if (empty($matchingAds)) return;

    $ad = $matchingAds[array_rand($matchingAds)];

    echo '<div class="ad-container ad-slot-' . htmlspecialchars($position) . ' my-4 text-center">';
    echo '<span class="text-[10px] text-gray-400 uppercase tracking-widest block mb-1">Advertisement</span>';

    switch ($ad['type'] ?? 'image') {
        case 'image':
            $targetUrl = !empty($ad['link_url']) ? htmlspecialchars($ad['link_url']) : '#';
            echo '<a href="' . $targetUrl . '" target="_blank" rel="noopener noreferrer">';
            echo '<img src="' . htmlspecialchars($ad['content']) . '" ';
            echo 'alt="' . htmlspecialchars($ad['title'] ?? 'Advertisement') . '" ';
            echo 'class="mx-auto max-w-full h-auto rounded shadow-md hover:opacity-90 transition-opacity">';
            echo '</a>';
            break;

        case 'google_adsense':
        case 'custom_html':
            echo '<div class="ad-custom-code overflow-hidden">' . $ad['content'] . '</div>';
            break;
    }

    echo '</div>';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>News4Nepal</title>

    <link rel="icon" type="image/png" href="assets/images/logo.png?v=2">
    <link rel="stylesheet" href="assets/css/style.css?v=9">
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
        </div>
    </div>

    <!-- ================================
         HEADER
    ================================= -->

    <header class="main-header">

        <div class="logo">
    <img src="assets/images/logo.png?v=2" alt="News4Nepal">
</div>

        <button class="mobile-menu-btn" id="mobileMenuBtn">
    ☰
</button>

        <nav class="navigation" id="mainNavigation">
            <a href="#home" class="category-link active" data-category="all">Home</a>
            <a href="#latest" class="category-link" data-category="all">Latest</a>
            <a href="#headlines" class="category-link" data-category="all">Headlines</a>
            <a href="careers.php" class="category-link">Careers</a>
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

           <button class="search-btn" id="searchToggle" title="Search News">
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

    <!-- MOBILE MENU -->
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
            <a href="#home">Home</a>
            <a href="#latest">Latest Stories</a>
            <a href="#headlines">Headlines</a>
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
<!-- ================================
         BREAKING NEWS
    ================================= -->

    <div class="breaking-bar">

        <div class="breaking-label">
            🔴 BREAKING
        </div>

        <div class="breaking-content">

            <div class="breaking-track">

                <span>
                    Government announces new developments in Nepal
                </span>

                <span>
                    Latest updates from Kathmandu
                </span>

                <span>
                    New economic policies announced today
                </span>

                <span>
                    Stay tuned for more breaking news
                </span>

            </div>

        </div>

        <div class="breaking-live">
            LIVE UPDATES
        </div>

    </div>

<!-- SEARCH BOX -->

<div class="search-panel" id="searchPanel">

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

    <div class="search-results" id="searchResults"></div>

</div>

   
    <!-- ================================
         HERO NEWS
    ================================= -->

    <section class="hero-section" id="home">

    <div class="hero-image">
        <img
            id="heroImage"
            src="https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=1600&q=80"
            alt="News"
        >
    </div>

    <div class="hero-overlay">

        <div class="hero-category" id="heroCategory">
            TOP STORY
        </div>

        <h1 id="heroTitle">
            Latest developments shaping Nepal today
        </h1>

        <p id="heroExcerpt">
            Stay informed with the latest national and international
            developments, breaking news and important stories from Nepal.
        </p>

        <a href="article.php?slug=nepal-announces-new-development-plans" class="read-story" id="heroReadStory">
    Read Full Story →
</a>

    </div>

</section>

<!-- LATEST NEWS -->

<section class="latest-section" id="latest">

    <div class="section-header">

        <div>
            <span class="section-label">NEWS</span>
            <h2>Latest News</h2>
        </div>

        <div class="section-header-actions">
            <div class="section-cat-dropdown" id="latestCategoriesDropdownWrap">
                <button type="button" class="section-cat-btn" id="latestCategoriesBtn" aria-expanded="false" aria-haspopup="true">
                    <span>Other Categories</span>
                    <span class="nav-dropdown-caret" aria-hidden="true">▾</span>
                </button>
                <div class="section-cat-menu" id="latestCategoriesMenu" role="menu">
                    <a href="category.php?slug=technology" class="section-cat-item" role="menuitem">Technology</a>
                    <a href="category.php?slug=sports" class="section-cat-item" role="menuitem">Sports</a>
                    <a href="category.php?slug=entertainment" class="section-cat-item" role="menuitem">Entertainment</a>
                    <div class="nav-dropdown-divider"></div>
                    <a href="category.php?slug=all" class="section-cat-item nav-dropdown-all" role="menuitem">All Categories →</a>
                </div>
            </div>
            <a href="category.php?slug=all" class="view-all">View All →</a>
        </div>

    </div>


    <div class="news-grid" id="newsGrid">

        <div class="news-loading">
            Loading latest news...
        </div>

    </div>

</section>

<!-- TRENDING NEWS -->

<section class="trending-section">

    <div class="trending-header">

        <div>
            <span class="section-label">MOST READ</span>
            <h2>Trending News</h2>
        </div>

        <span class="trending-live">
            ● LIVE
        </span>

    </div>


    <div class="trending-list">

        <!-- TREND 1 -->

        <article class="trending-item">

            <span class="trend-number">
                01
            </span>

            <div class="trend-content">

                <span class="trend-category">
                    POLITICS
                </span>

              <h3>  <a href="article.php">
    Nepal announces important new political developments
</a> </h3>

                <span class="trend-time">
                    2 hours ago
                </span>

            </div>

        </article>


        <!-- TREND 2 -->

        <article class="trending-item">

            <span class="trend-number">
                02
            </span>

            <div class="trend-content">

                <span class="trend-category">
                    BUSINESS
                </span>

               <h3><a href="article.php">
    Nepal's economy shows signs of new growth
</a></h3>

                <span class="trend-time">
                    3 hours ago
                </span>

            </div>

        </article>


        <!-- TREND 3 -->

        <article class="trending-item">

            <span class="trend-number">
                03
            </span>

            <div class="trend-content">

                <span class="trend-category">
                    TECHNOLOGY
                </span>

                <h3><a href="article.php">
                    New technology is changing the way Nepal connects
</a></h3>

                <span class="trend-time">
                    4 hours ago
                </span>

            </div>

        </article>


        <!-- TREND 4 -->

        <article class="trending-item">

            <span class="trend-number">
                04
            </span>

            <div class="trend-content">

                <span class="trend-category">
                    WORLD
                </span>

                <h3> <a href="article.php">
                    World leaders meet to discuss major global challenges
                </a></h3>

                <span class="trend-time">
                    5 hours ago
                </span>

            </div>

        </article>


        <!-- TREND 5 -->

        <article class="trending-item">

            <span class="trend-number">
                05
            </span>

            <div class="trend-content">

                <span class="trend-category">
                    SPORTS
                </span>

                <h3><a href="article.php">
                    Nepal's sporting stars prepare for major upcoming events
                </a></h3>

                <span class="trend-time">
                    6 hours ago
                </span>

            </div>

        </article>

    </div>

</section>

<!-- POLL SECTION -->
<section class="poll-section" id="poll">
    <div class="container">

        <div class="section-header">
            <div>
                <span class="section-label">READER POLL</span>
                <h2>What Do You Think?</h2>
            </div>
        </div>

        <div id="poll-container">

            <div class="poll-loading">
                Loading poll...
            </div>

        </div>

    </div>
</section>

<!-- LIVE NEWS -->

<section class="live-section">

    <div class="live-section-header">

        <div>
            <span class="section-label">LIVE BROADCAST</span>
            <h2>Watch Live</h2>
        </div>

        <span class="live-status">
            <span class="live-dot"></span>
            ON AIR
        </span>

    </div>


    <div class="live-player">

        <img
            src="https://images.unsplash.com/photo-1585829365295-ab7cd400c167?auto=format&fit=crop&w=1600&q=80"
            alt="Live News">

        <div class="live-overlay">

            <div class="live-top">

                <span class="live-badge">
                    ● LIVE
                </span>

                <span class="broadcast-time">
                    14:32:08
                </span>

            </div>


            <div class="play-area">

                <button class="play-button" id="playButton">
                    ▶
                </button>

            </div>


            <div class="broadcast-info">

                <span class="broadcast-category">
                    NEWS4NEPAL LIVE
                </span>

                <h3>
                    Live coverage of the latest news from Nepal
                </h3>

                <p>
                    Kathmandu • Live Broadcast
                </p>

            </div>


            <div class="video-controls">

                <div class="progress-bar">
                    <div class="progress"></div>
                </div>

                <div class="control-row">

                    <span>
                        LIVE
                    </span>

                    <span>
                        HD
                    </span>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- ================================
     MARKET DATA
================================ -->

<section class="market-section">

    <div class="market-header">

        <div>
            <span class="section-label">MARKETS</span>
            <h2>Market Watch</h2>
        </div>

        <span class="market-status">
            ● LIVE DATA
        </span>

    </div>


    <div class="market-grid">


        <!-- S&P 500 -->

        <article class="market-card">

            <div class="market-top">

                <span class="market-name">
                    S&P 500
                </span>

                <span class="market-symbol">
                    INDEX
                </span>

            </div>

            <div class="market-value">
                6,214.55
            </div>

            <div class="market-change positive">
                ▲ 0.82%
            </div>

        </article>


        <!-- BITCOIN -->

        <article class="market-card">

            <div class="market-top">

                <span class="market-name">
                    Bitcoin
                </span>

                <span class="market-symbol">
                    BTC / USD
                </span>

            </div>

            <div class="market-value">
                $118,420
            </div>

            <div class="market-change positive">
                ▲ 2.14%
            </div>

        </article>


        <!-- EUR USD -->

        <article class="market-card">

            <div class="market-top">

                <span class="market-name">
                    EUR / USD
                </span>

                <span class="market-symbol">
                    FOREX
                </span>

            </div>

            <div class="market-value">
                1.1718
            </div>

            <div class="market-change negative">
                ▼ 0.24%
            </div>

        </article>


        <!-- NEPAL MARKET -->

        <article class="market-card">

            <div class="market-top">

                <span class="market-name">
                    NEPSE
                </span>

                <span class="market-symbol">
                    NEPAL
                </span>

            </div>

            <div class="market-value">
                2,847.31
            </div>

            <div class="market-change positive">
                ▲ 1.06%
            </div>

        </article>


    </div>

</section>

<!-- ================================
     WEATHER
================================ -->

<section class="weather-section">

    <div class="weather-header">

        <div>
            <span class="section-label">WEATHER</span>
            <h2>Today's Forecast</h2>
        </div>

        <span class="weather-updated">
            UPDATED 14:35
        </span>

    </div>


    <div class="weather-grid">


        <!-- MAIN WEATHER -->

        <div class="weather-main">

            <div class="weather-location">
    <select id="weatherLocation">

    <option value="kathmandu">
        KATHMANDU, NEPAL
    </option>

    <option value="pokhara">
        POKHARA, NEPAL
    </option>

    <option value="biratnagar">
        BIRATNAGAR, NEPAL
    </option>

    <option value="lalitpur">
        LALITPUR, NEPAL
    </option>

</select>
</div>

            <div class="weather-temperature">
                24°
            </div>

            <div class="weather-condition">
                Partly Cloudy
            </div>

            <div class="weather-range">
                H 27° &nbsp;&nbsp; L 18°
            </div>

        </div>


        <!-- WEATHER DETAILS -->

        <div class="weather-details">

            <div class="weather-detail">

                <span>
                    HUMIDITY
                </span>

                <strong>
                    68%
                </strong>

            </div>


            <div class="weather-detail">

                <span>
                    WIND
                </span>

                <strong>
                    12 km/h
                </strong>

            </div>


            <div class="weather-detail">

                <span>
                    VISIBILITY
                </span>

                <strong>
                    8 km
                </strong>

            </div>


            <div class="weather-detail">

                <span>
                    UV INDEX
                </span>

                <strong>
                    6 Moderate
                </strong>

            </div>

        </div>

    </div>

</section>

<!-- ================================
     FOOTER
================================ -->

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

        <!-- BRAND -->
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

        <!-- QUICK LINKS -->
        <div class="footer-column">
            <h3>DISCOVER</h3>
            <a href="index.php">Home Feed</a>
            <a href="#latest">Latest Stories</a>
            <a href="careers.php">Careers & Jobs</a>
            <a href="search.php">Search Archive</a>
            <a href="about.php">About Newsroom</a>
            <a href="team.php">Our Team</a>
            <a href="contact.php">Contact & News Tips</a>
            <a href="rss.php">RSS Feed</a>
        </div>

        <!-- CATEGORIES -->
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

        <!-- SOCIAL & PORTAL -->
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

    <!-- FOOTER BOTTOM -->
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

</footer>

    <!-- JAVASCRIPT -->
<script>

document.addEventListener("DOMContentLoaded", function () {
    if (typeof loadLatestNews === "function") {
        loadLatestNews();
    }
    loadHeroStory();
});

async function loadHeroStory() {

    try {

        const response = await fetch(
            "./backend/api/news.php?action=hero"
        );

        const result = await response.json();

        if (!result.success || !result.data) {
            return;
        }

        const article = Array.isArray(result.data) ? result.data[0] : result.data;
        if (!article) return;

        const heroTitle = document.getElementById("heroTitle");
        const heroExcerpt = document.getElementById("heroExcerpt");
        const heroCategory = document.getElementById("heroCategory");
        const heroImage = document.getElementById("heroImage");
        const heroReadStory = document.getElementById("heroReadStory");

        if (heroTitle) {
            heroTitle.textContent = article.title || "";
        }

        if (heroExcerpt) {
            heroExcerpt.textContent =
                article.excerpt || "";
        }

        if (heroCategory) {
            heroCategory.textContent =
                article.category_name
                    ? article.category_name.toUpperCase()
                    : "TOP STORY";
        }

        if (heroImage) {
            if (article.featured_image) {
                heroImage.src = article.featured_image;
                heroImage.classList.remove("is-logo-fallback");
            } else {
                heroImage.src = "assets/images/logo.png?v=2";
                heroImage.classList.add("is-logo-fallback");
            }
            heroImage.alt = article.title || "News4Nepal";
            heroImage.onerror = function () {
                this.src = "assets/images/logo.png?v=2";
                this.classList.add("is-logo-fallback");
            };
        }

        if (heroReadStory && article.slug) {
            heroReadStory.href =
                "article.php?slug=" +
                encodeURIComponent(article.slug);
        }

    } catch (error) {

        console.error(
            "Hero story loading error:",
            error
        );

    }

}


function formatNewsDate(dateString) {

    if (!dateString) {
        return "";
    }

    if (window.NepaliDate) {
        const bsFormatted = window.NepaliDate.format(dateString);
        if (bsFormatted) {
            return bsFormatted;
        }
    }

    return dateString;

}


function escapeHtml(text) {

    const div =
        document.createElement("div");

    div.textContent =
        text || "";

    return div.innerHTML;

}

</script>

<script src="assets/js/nepali-date.js?v=1"></script>
<script src="assets/js/script.js?v=3"></script>


</body>

</html>

