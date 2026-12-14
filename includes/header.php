<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../backend/include/settings_helper.php';
require_once __DIR__ . '/../backend/include/nepali_date.php';
require_once __DIR__ . '/language.php';

$currentLanguage = Language::get();
$siteSettings = SettingsStore::getAll();
$headerColor = $siteSettings['header_color'] ?? '#27F56F';
$footerColor = $siteSettings['footer_color'] ?? '#27F56F';
$accentColor = $siteSettings['accent_color'] ?? '#e8231a';

if (!isset($pageTitle)) {
    $pageTitle = $siteSettings['site_name'] ?? 'News4Nepal';
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> | <?= htmlspecialchars($siteSettings['site_name'] ?? 'News4Nepal', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="assets/images/logo.png?v=2">
    <link rel="stylesheet" href="assets/css/style.css?v=3">
    <?php SettingsStore::renderThemeHead(); ?>
</head>
<body>

    <!-- ================================
         UTILITY TOPBAR (Responsive)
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
            <div class="utility-item utility-lang-wrap" title="Translate Website Language">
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
            <a href="index.php"><img src="assets/images/logo.png?v=2" alt="<?= htmlspecialchars($siteSettings['site_name'] ?? 'News4Nepal', ENT_QUOTES, 'UTF-8') ?>"></a>
        </div>

        <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open Navigation Menu" title="Menu">☰</button>

        <nav class="navigation" id="mainNavigation">
            <a href="index.php#home" class="category-link" data-category="all">Home</a>
            <a href="index.php#latest" class="category-link" data-category="all">Latest</a>
            <a href="index.php#headlines" class="category-link" data-category="all">Headlines</a>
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

            <button class="search-btn" id="searchToggle" title="Search News">⌕</button>
        </div>
    </header>

    <!-- Reading Progress Bar -->
    <div class="reading-progress-bar" id="readingProgressBar"></div>

    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTopBtn" title="Back to top">↑</button>

    <!-- Backdrop Overlay for Mobile Menu -->
    <div class="mobile-menu-backdrop" id="mobileMenuBackdrop"></div>

    <!-- MOBILE MENU (Fully Responsive for Android and Mobile) -->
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

        <!-- Navigation Links -->
        <nav>
            <div class="mobile-menu-section-title">📰 Sections & Pages</div>
            <a href="index.php#home">Home</a>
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

    <!-- SEARCH PANEL -->
    <div class="search-panel" id="searchPanel">
        <div class="search-container">
            <input type="text" id="searchInput" placeholder="Search news stories, topics, reporters...">
            <button id="searchClose">✕</button>
        </div>
        <div class="search-results" id="searchResults"></div>
    </div>
