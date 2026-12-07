<?php

class Language
{
    private static string $defaultLanguage = 'ne';

    private static array $supportedLanguages = [
        'en',
        'ne'
    ];

    private static array $translatorLanguages = [
        'en',
        'ne',
        'hi',
        'es',
        'fr',
        'de',
        'zh-CN',
        'ja',
        'ar'
    ];

    private static bool $adminDefaultReset = false;

    /**
     * Get the site-wide default language configured in Admin Panel (CMS Settings),
     * falling back to Nepali ('ne').
     */
    public static function getDefault(): string
    {
        if (!class_exists('SettingsStore')) {
            $helperPath = __DIR__ . '/../backend/include/settings_helper.php';
            if (file_exists($helperPath)) {
                require_once $helperPath;
            }
        }

        if (class_exists('SettingsStore')) {
            $configured = strtolower(trim((string) SettingsStore::get('site_language', self::$defaultLanguage)));
            if (in_array($configured, self::$supportedLanguages, true)) {
                return $configured;
            }
        }

        return self::$defaultLanguage;
    }

    /**
     * Match a language code against supported Google Translate codes (case-insensitively).
     */
    private static function matchTranslatorLanguage(string $lang): ?string
    {
        $lang = trim($lang);
        foreach (self::$translatorLanguages as $allowed) {
            if (strcasecmp($lang, $allowed) === 0) {
                return $allowed;
            }
        }
        return null;
    }

    /**
     * Returns the active UI / Google Translate language code (e.g. 'ne', 'en', 'hi', etc.).
     */
    public static function getTranslatorLanguage(): string
    {
        $adminDefault = self::getDefault();
        $hasSession = (session_status() === PHP_SESSION_ACTIVE);

        if (isset($_GET['lang'])) {
            $matched = self::matchTranslatorLanguage((string) $_GET['lang']);
            if ($matched !== null) {
                return $matched;
            }
        }

        if (self::$adminDefaultReset || ($hasSession && isset($_SESSION['admin_default_language']) && $_SESSION['admin_default_language'] !== $adminDefault)) {
            return $adminDefault;
        }

        if (isset($_COOKIE['news4nepal_language'])) {
            $matched = self::matchTranslatorLanguage((string) $_COOKIE['news4nepal_language']);
            if ($matched !== null) {
                return $matched;
            }
        }

        if ($hasSession && isset($_SESSION['language'])) {
            $matched = self::matchTranslatorLanguage((string) $_SESSION['language']);
            if ($matched !== null) {
                return $matched;
            }
        }

        return $adminDefault;
    }

    public static function get(): string
    {
        $adminDefault = self::getDefault();
        $hasSession = (session_status() === PHP_SESSION_ACTIVE);

        if ($hasSession && !isset($_SESSION['admin_default_language'])) {
            $_SESSION['admin_default_language'] = $adminDefault;
        }

        if (isset($_GET['lang'])) {
            $matched = self::matchTranslatorLanguage((string) $_GET['lang']);
            if ($matched !== null) {
                self::set($matched);
                return in_array($matched, self::$supportedLanguages, true) ? $matched : 'en';
            }
        }

        // If admin updated default language in CMS, reset stale session/cookie override
        if ($hasSession && isset($_SESSION['admin_default_language']) && $_SESSION['admin_default_language'] !== $adminDefault) {
            self::$adminDefaultReset = true;
            $_SESSION['admin_default_language'] = $adminDefault;
            $_SESSION['language'] = $adminDefault;
            $_COOKIE['news4nepal_language'] = $adminDefault;
            if (!headers_sent()) {
                setcookie('news4nepal_language', $adminDefault, time() + (365 * 24 * 60 * 60), '/');
            }
            return $adminDefault;
        }

        // Check cookie BEFORE session so client-side dropdown changes take effect immediately
        if (isset($_COOKIE['news4nepal_language'])) {
            $matched = self::matchTranslatorLanguage((string) $_COOKIE['news4nepal_language']);
            if ($matched !== null) {
                if ($hasSession) {
                    $_SESSION['language'] = $matched;
                }
                return in_array($matched, self::$supportedLanguages, true) ? $matched : 'en';
            }
        }

        if ($hasSession && isset($_SESSION['language'])) {
            $matched = self::matchTranslatorLanguage((string) $_SESSION['language']);
            if ($matched !== null) {
                return in_array($matched, self::$supportedLanguages, true) ? $matched : 'en';
            }
        }

        return $adminDefault;
    }

    public static function set(string $language): void
    {
        $matched = self::matchTranslatorLanguage($language);
        $language = $matched ?? self::getDefault();

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['language'] = $language;
        }
        $_COOKIE['news4nepal_language'] = $language;

        if (!headers_sent()) {
            setcookie(
                'news4nepal_language',
                $language,
                time() + (365 * 24 * 60 * 60),
                '/'
            );
        }
    }

    /**
     * Render <option> tags for language switcher dropdowns.
     */
    public static function renderOptions(string $selectedLang, bool $verboseEnglish = false): string
    {
        $options = [
            'ne'    => 'नेपाली (Nepali)',
            'en'    => $verboseEnglish ? 'English (English)' : 'English',
            'hi'    => $verboseEnglish ? 'हिन्दी (Hindi)' : 'हिन्दी (Hindi)',
            'es'    => $verboseEnglish ? 'Español (Spanish)' : 'Español',
            'fr'    => $verboseEnglish ? 'Français (French)' : 'Français',
            'de'    => $verboseEnglish ? 'Deutsch (German)' : 'Deutsch',
            'zh-CN' => $verboseEnglish ? '中文 (Chinese)' : '中文 (Chinese)',
            'ja'    => $verboseEnglish ? '日本語 (Japanese)' : '日本語 (Japanese)',
            'ar'    => $verboseEnglish ? 'العربية (Arabic)' : 'العربية (Arabic)',
        ];

        $html = '';
        foreach ($options as $code => $label) {
            $sel = (strcasecmp($selectedLang, $code) === 0) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>'
                . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>' . "\n";
        }
        return $html;
    }

    public static function t(string $key): string
    {
        $translations = [

            'en' => [
                'home' => 'Home',
                'home_feed' => 'Home Feed',
                'latest' => 'Latest',
                'latest_stories' => 'Latest Stories',
                'headlines' => 'Headlines',
                'politics' => 'Politics',
                'nepal' => 'Nepal',
                'business' => 'Business',
                'technology' => 'Technology',
                'world' => 'World',
                'science' => 'Science',
                'sports' => 'Sports',
                'careers' => 'Careers',
                'careers_jobs' => 'Careers & Jobs',
                'about_us' => 'About Us',
                'contact_tips' => 'Contact & Tips',

                'search' => 'Search',
                'search_placeholder' => 'Search news...',
                'login' => 'Login',
                'logout' => 'Logout',
                'read_more' => 'Read More',
                'read_full_story' => 'Read Full Story',
                'latest_news' => 'Latest News',
                'breaking_news' => 'Breaking News',
                'breaking' => 'BREAKING',
                'live_updates' => 'LIVE UPDATES',
                'top_story' => 'TOP STORY',
                'news' => 'NEWS',
                'view_all' => 'View All',
                'trending' => 'Trending',
                'trending_news' => 'Trending News',
                'featured' => 'Featured News',
                'most_read' => 'MOST READ',
                'advertisement' => 'Advertisement',
                'live' => 'LIVE',
                'on_air' => 'ON AIR',
                'watch_live' => 'Watch Live',
                'markets' => 'MARKETS',
                'live_data' => 'LIVE DATA',
                'share' => 'Share',
                'comments' => 'Comments',
                'views' => 'Views',
                'likes' => 'Likes',
                'print' => 'Print',
                'listen' => 'Listen',
                'related_stories' => 'Related Stories',
                'more_news' => 'MORE NEWS',
                'read' => 'Read',
                'minutes' => 'minutes',
                'by' => 'By',
                'published' => 'Published',
                'subscribe' => 'Subscribe',
                'newsletter' => 'Newsletter',
                'submit' => 'Submit',
                'close' => 'Close',
                'cancel' => 'Cancel',
                'save' => 'Save',
                'edit' => 'Edit',
                'delete' => 'Delete',

                'reader_poll' => 'READER POLL',
                'what_do_you_think' => 'What Do You Think?',
                'vote' => 'Vote',
                'market_watch' => 'Market Watch',
                'weather' => 'WEATHER',
                'todays_forecast' => "Today's Forecast",
                'live_broadcast' => 'LIVE BROADCAST',

                'no_news' => 'No news available.',
                'no_results' => 'No results found.',
                'load_more' => 'Load More',

                'english' => 'English',
                'nepali' => 'नेपाली'
            ],

            'ne' => [
                'home' => 'गृहपृष्ठ',
                'home_feed' => 'गृहपृष्ठ',
                'latest' => 'ताजा',
                'latest_stories' => 'ताजा समाचार',
                'headlines' => 'मुख्य समाचार',
                'politics' => 'राजनीति',
                'nepal' => 'नेपाल',
                'business' => 'व्यापार',
                'technology' => 'प्रविधि',
                'world' => 'विश्व',
                'science' => 'विज्ञान',
                'sports' => 'खेलकुद',
                'careers' => 'रोजगारी',
                'careers_jobs' => 'रोजगारी तथा अवसर',
                'about_us' => 'हाम्रो बारेमा',
                'contact_tips' => 'सम्पर्क र सुझाव',

                'search' => 'खोज्नुहोस्',
                'search_placeholder' => 'समाचार खोज्नुहोस्...',
                'login' => 'लगइन',
                'logout' => 'लगआउट',
                'read_more' => 'थप पढ्नुहोस्',
                'read_full_story' => 'पूरा समाचार पढ्नुहोस्',
                'latest_news' => 'ताजा समाचार',
                'breaking_news' => 'ब्रेकिङ समाचार',
                'breaking' => 'ब्रेकिङ',
                'live_updates' => 'ताजा अपडेट',
                'top_story' => 'मुख्य खबर',
                'news' => 'समाचार',
                'view_all' => 'सबै हेर्नुहोस्',
                'trending' => 'लोकप्रिय',
                'trending_news' => 'लोकप्रिय समाचार',
                'featured' => 'विशेष समाचार',
                'most_read' => 'धेरै पढिएका',
                'advertisement' => 'विज्ञापन',
                'live' => 'प्रत्यक्ष',
                'on_air' => 'प्रत्यक्ष प्रसारण',
                'watch_live' => 'प्रत्यक्ष हेर्नुहोस्',
                'markets' => 'बजार',
                'live_data' => 'प्रत्यक्ष डाटा',
                'share' => 'सेयर गर्नुहोस्',
                'comments' => 'प्रतिक्रिया',
                'views' => 'हेराइ',
                'likes' => 'मनपराइएका',
                'print' => 'प्रिन्ट',
                'listen' => 'सुन्नुहोस्',
                'related_stories' => 'सम्बन्धित समाचार',
                'more_news' => 'थप समाचार',
                'read' => 'पढ्न',
                'minutes' => 'मिनेट',
                'by' => 'लेखक',
                'published' => 'प्रकाशित',
                'subscribe' => 'सदस्य बन्नुहोस्',
                'newsletter' => 'न्युजलेटर',
                'submit' => 'पेश गर्नुहोस्',
                'close' => 'बन्द गर्नुहोस्',
                'cancel' => 'रद्द गर्नुहोस्',
                'save' => 'सुरक्षित गर्नुहोस्',
                'edit' => 'सम्पादन',
                'delete' => 'मेटाउनुहोस्',

                'reader_poll' => 'पाठक सर्वेक्षण',
                'what_do_you_think' => 'तपाईंको विचार के छ?',
                'vote' => 'मतदान गर्नुहोस्',
                'market_watch' => 'बजार अवस्था',
                'weather' => 'मौसम',
                'todays_forecast' => 'आजको मौसम',
                'live_broadcast' => 'प्रत्यक्ष प्रसारण',

                'no_news' => 'कुनै समाचार उपलब्ध छैन।',
                'no_results' => 'कुनै नतिजा भेटिएन।',
                'load_more' => 'थप हेर्नुहोस्',

                'english' => 'English',
                'nepali' => 'नेपाली'
            ]

        ];

        $language = self::get();

        return $translations[$language][$key]
            ?? $translations['en'][$key]
            ?? $key;
    }

    public static function supported(): array
    {
        return self::$supportedLanguages;
    }
}
