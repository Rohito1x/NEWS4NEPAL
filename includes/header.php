<?php
if (!isset($pageTitle)) {
    $pageTitle = 'News4Nepal';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> | News4Nepal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- ================================
         UTILITY TOPBAR
    ================================= -->
    <div class="news-utility-bar">
        <div class="news-utility-left">
            <div class="utility-item" id="liveClockWidget">
                <span>📅</span>
                <span id="currentDateDisplay"><?= date('l, F j, Y') ?></span>
                <span class="text-slate-500">•</span>
                <span id="currentTimeDisplay" style="font-weight:700; color:#f1f5f9;"><?= date('H:i') ?> NPT</span>
            </div>
            <div class="utility-item" id="topbarWeatherWidget">
                <span>📍</span>
                <span>Kathmandu: <strong>14°C</strong> Partly Cloudy</span>
            </div>
        </div>

        <div class="news-utility-right">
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
            <a href="index.php"><img src="assets/images/logo.png" alt="News4Nepal"></a>
        </div>

        <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>

        <nav class="navigation" id="mainNavigation">
            <a href="index.php#home" class="category-link" data-category="all">Home</a>
            <a href="index.php#latest" class="category-link" data-category="all">Latest</a>
            <a href="index.php#headlines" class="category-link" data-category="all">Headlines</a>
            <a href="careers.php" class="category-link">Careers</a>
            <span id="databaseCategories"></span>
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
                            <input type="color" id="headerColorPicker" class="theme-native-color-picker" value="#27F56F" title="Choose custom header color">
                        </div>
                    </div>

                    <div class="custom-color-row">
                        <span>Footer Color</span>
                        <div class="custom-color-input-wrap">
                            <input type="color" id="footerColorPicker" class="theme-native-color-picker" value="#27F56F" title="Choose custom footer color">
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
                </div>
            </div>

            <button class="search-btn" id="searchToggle" title="Search News">⌕</button>
        </div>
    </header>

    <!-- Reading Progress Bar -->
    <div class="reading-progress-bar" id="readingProgressBar"></div>

    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTopBtn" title="Back to top">↑</button>

    <!-- MOBILE MENU -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-header">
            <span>MENU</span>
            <button id="mobileMenuClose">✕</button>
        </div>
        <nav>
            <a href="index.php#home">Home</a>
            <a href="index.php#latest">Latest</a>
            <a href="category.php?slug=politics">Politics</a>
            <a href="category.php?slug=nepal">Nepal</a>
            <a href="category.php?slug=world">World</a>
            <a href="category.php?slug=business">Business</a>
            <a href="category.php?slug=technology">Technology</a>
            <a href="category.php?slug=sports">Sports</a>
        </nav>
    </div>

    <!-- SEARCH PANEL -->
    <div class="search-panel" id="searchPanel">
        <div class="search-container">
            <input type="text" id="searchInput" placeholder="Search news...">
            <button id="searchClose">✕</button>
        </div>
        <div class="search-results" id="searchResults"></div>
    </div>
