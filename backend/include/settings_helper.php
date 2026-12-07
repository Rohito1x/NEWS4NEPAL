<?php

require_once __DIR__ . '/../config/database.php';

class SettingsStore
{
    private static ?array $settings = null;
    private static string $cacheFile = __DIR__ . '/../data/settings_cache.json';

    /**
     * Default settings to fall back on if DB or cache is empty
     */
    public static function defaults(): array
    {
        return [
            'header_color' => '#27F56F',
            'footer_color' => '#27F56F',
            'accent_color' => '#e8231a',
            'site_name' => 'News4Nepal',
            'site_tagline' => 'Independent journalism with bold storytelling.',
            'site_language' => 'ne',
            'enable_breaking_news' => '1',
            'enable_live_badge' => '1',
            'site_logo_url' => 'assets/images/logo.png',
            'site_favicon_url' => 'assets/images/logo.png',
        ];
    }

    /**
     * Get all settings as key => value map
     */
    public static function getAll(): array
    {
        if (self::$settings !== null) {
            return self::$settings;
        }

        // Try reading from database first
        try {
            $pdo = Database::getConnection(false);
            if ($pdo) {
                $stmt = $pdo->query("SELECT `key`, `value` FROM settings");
                $dbSettings = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $dbSettings[$row['key']] = $row['value'];
                }
                if (!empty($dbSettings)) {
                    self::$settings = array_merge(self::defaults(), $dbSettings);
                    self::saveCache(self::$settings);
                    return self::$settings;
                }
            }
        } catch (\Throwable $e) {
            error_log('SettingsStore DB fetch notice: ' . $e->getMessage());
        }

        // Fallback: Read from JSON cache
        if (file_exists(self::$cacheFile)) {
            $cached = json_decode(file_get_contents(self::$cacheFile), true);
            if (is_array($cached)) {
                self::$settings = array_merge(self::defaults(), $cached);
                return self::$settings;
            }
        }

        self::$settings = self::defaults();
        return self::$settings;
    }

    /**
     * Get a single setting by key
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::getAll();
        return $all[$key] ?? $default;
    }

    /**
     * Force refresh cache from database
     */
    public static function refreshCache(?PDO $pdo = null): array
    {
        if ($pdo === null) {
            try {
                $pdo = Database::getConnection(false);
            } catch (\Throwable $e) {
                return self::defaults();
            }
        }

        if (!$pdo) {
            return self::defaults();
        }

        try {
            $stmt = $pdo->query("SELECT `key`, `value` FROM settings");
            $dbSettings = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dbSettings[$row['key']] = $row['value'];
            }
            self::$settings = array_merge(self::defaults(), $dbSettings);
            self::saveCache(self::$settings);
            return self::$settings;
        } catch (\Throwable $e) {
            error_log('SettingsStore refreshCache error: ' . $e->getMessage());
            return self::defaults();
        }
    }

    private static function saveCache(array $data): void
    {
        try {
            $dir = dirname(self::$cacheFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            file_put_contents(self::$cacheFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $e) {
            error_log('SettingsStore saveCache error: ' . $e->getMessage());
        }
    }

    /**
     * Render theme CSS variables and frontend JS config
     */
    public static function renderThemeHead(): void
    {
        $all = self::getAll();
        $headerColor = $all['header_color'] ?? '#27F56F';
        $footerColor = $all['footer_color'] ?? '#27F56F';
        $accentColor = $all['accent_color'] ?? '#e8231a';
        $siteLanguage = strtolower(trim((string)($all['site_language'] ?? 'ne')));
        if (!in_array($siteLanguage, ['en', 'ne'], true)) {
            $siteLanguage = 'ne';
        }
        ?>
    <!-- Admin Configured Default Appearance Theme -->
    <style id="site-theme-custom-vars">
        :root {
            --header-bg: <?= htmlspecialchars($headerColor, ENT_QUOTES, 'UTF-8') ?>;
            --footer-bg: <?= htmlspecialchars($footerColor, ENT_QUOTES, 'UTF-8') ?>;
            --primary-color: <?= htmlspecialchars($accentColor, ENT_QUOTES, 'UTF-8') ?>;
        }
        .main-header {
            background-color: var(--header-bg) !important;
        }
        .site-footer {
            background-color: var(--footer-bg, #0b1120) !important;
        }
    </style>
    <script>
        window.SITE_SETTINGS = {
            headerColor: <?= json_encode($headerColor) ?>,
            footerColor: <?= json_encode($footerColor) ?>,
            accentColor: <?= json_encode($accentColor) ?>,
            siteName: <?= json_encode($all['site_name'] ?? 'News4Nepal') ?>,
            siteLanguage: <?= json_encode($siteLanguage) ?>
        };
        (function syncDefaultLanguage() {
            var adminLang = (window.SITE_SETTINGS && window.SITE_SETTINGS.siteLanguage) ? window.SITE_SETTINGS.siteLanguage : 'ne';
            var lastAdminLang = null;
            var userHasCustomLang = false;
            var preferredLang = null;
            try {
                lastAdminLang = localStorage.getItem('news_admin_default_lang');
                userHasCustomLang = localStorage.getItem('news_user_has_custom_lang') === 'true';
                preferredLang = localStorage.getItem('news_preferred_lang');
            } catch (e) {}

            var urlParams = new URLSearchParams(window.location.search);
            var urlLang = urlParams.get('lang');
            if (urlLang) {
                preferredLang = urlLang;
                userHasCustomLang = true;
                try {
                    localStorage.setItem('news_preferred_lang', urlLang);
                    localStorage.setItem('news_user_has_custom_lang', 'true');
                } catch (e) {}
            }

            var effectiveLang = adminLang;
            if (lastAdminLang !== adminLang) {
                effectiveLang = urlLang || adminLang;
                try {
                    localStorage.setItem('news_admin_default_lang', adminLang);
                    localStorage.setItem('news_preferred_lang', effectiveLang);
                    if (!urlLang) {
                        localStorage.removeItem('news_user_has_custom_lang');
                    }
                } catch (e) {}
            } else if (userHasCustomLang && preferredLang) {
                effectiveLang = preferredLang;
            } else if (preferredLang) {
                effectiveLang = preferredLang;
            } else {
                effectiveLang = adminLang;
                try {
                    localStorage.setItem('news_preferred_lang', effectiveLang);
                } catch (e) {}
            }

            window.SITE_EFFECTIVE_LANGUAGE = effectiveLang;

            var maxAge = 365 * 24 * 3600;
            document.cookie = 'news4nepal_language=' + encodeURIComponent(effectiveLang) + '; path=/; max-age=' + maxAge;

            var host = window.location.hostname;
            if (effectiveLang === 'en') {
                document.cookie = 'googtrans=; path=/; expires=Thu, 01 Jan 1970 00:00:00 UTC;';
                if (host && host !== 'localhost' && !host.match(/^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/)) {
                    document.cookie = 'googtrans=; path=/; domain=' + host + '; expires=Thu, 01 Jan 1970 00:00:00 UTC;';
                    document.cookie = 'googtrans=; path=/; domain=.' + host + '; expires=Thu, 01 Jan 1970 00:00:00 UTC;';
                }
            } else {
                document.cookie = 'googtrans=/en/' + effectiveLang + '; path=/;';
                if (host && host !== 'localhost' && !host.match(/^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/)) {
                    document.cookie = 'googtrans=/en/' + effectiveLang + '; path=/; domain=' + host + ';';
                    document.cookie = 'googtrans=/en/' + effectiveLang + '; path=/; domain=.' + host + ';';
                }
            }
        })();
    </script>
        <?php
    }
}

/**
 * Procedural helper functions
 */
function get_site_setting(string $key, mixed $default = null): mixed
{
    return SettingsStore::get($key, $default);
}

function get_all_site_settings(): array
{
    return SettingsStore::getAll();
}
