<?php

class Language
{
    private static string $defaultLanguage = 'en';

    private static array $supportedLanguages = [
        'en',
        'ne'
    ];

    public static function get(): string
    {
        if (isset($_GET['lang'])) {
            $language = strtolower(trim($_GET['lang']));

            if (in_array($language, self::$supportedLanguages, true)) {
                self::set($language);
                return $language;
            }
        }

        if (isset($_SESSION['language'])) {
            $language = $_SESSION['language'];

            if (in_array($language, self::$supportedLanguages, true)) {
                return $language;
            }
        }

        if (isset($_COOKIE['news4nepal_language'])) {
            $language = $_COOKIE['news4nepal_language'];

            if (in_array($language, self::$supportedLanguages, true)) {
                $_SESSION['language'] = $language;
                return $language;
            }
        }

        return self::$defaultLanguage;
    }

    public static function set(string $language): void
    {
        $language = strtolower(trim($language));

        if (!in_array($language, self::$supportedLanguages, true)) {
            $language = self::$defaultLanguage;
        }

        $_SESSION['language'] = $language;

        setcookie(
            'news4nepal_language',
            $language,
            time() + (365 * 24 * 60 * 60),
            '/'
        );
    }

    public static function t(string $key): string
    {
        $translations = [

            'en' => [
                'home' => 'Home',
                'latest' => 'Latest',
                'headlines' => 'Headlines',
                'politics' => 'Politics',
                'business' => 'Business',
                'technology' => 'Technology',
                'world' => 'World',
                'science' => 'Science',
                'sports' => 'Sports',

                'search' => 'Search',
                'login' => 'Login',
                'logout' => 'Logout',
                'read_more' => 'Read More',
                'latest_news' => 'Latest News',
                'breaking_news' => 'Breaking News',
                'trending' => 'Trending',
                'featured' => 'Featured News',
                'most_read' => 'Most Read',
                'advertisement' => 'Advertisement',
                'live' => 'LIVE',
                'share' => 'Share',
                'comments' => 'Comments',
                'views' => 'Views',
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

                'reader_poll' => 'Reader Poll',
                'vote' => 'Vote',
                'market_watch' => 'Market Watch',
                'weather' => 'Weather',
                'live_broadcast' => 'Live Broadcast',

                'no_news' => 'No news available.',
                'no_results' => 'No results found.',
                'load_more' => 'Load More',

                'english' => 'English',
                'nepali' => 'नेपाली'
            ],

            'ne' => [
                'home' => 'गृहपृष्ठ',
                'latest' => 'ताजा',
                'headlines' => 'मुख्य समाचार',
                'politics' => 'राजनीति',
                'business' => 'व्यापार',
                'technology' => 'प्रविधि',
                'world' => 'विश्व',
                'science' => 'विज्ञान',
                'sports' => 'खेलकुद',

                'search' => 'खोज्नुहोस्',
                'login' => 'लगइन',
                'logout' => 'लगआउट',
                'read_more' => 'थप पढ्नुहोस्',
                'latest_news' => 'ताजा समाचार',
                'breaking_news' => 'ब्रेकिङ समाचार',
                'trending' => 'लोकप्रिय',
                'featured' => 'विशेष समाचार',
                'most_read' => 'धेरै पढिएका',
                'advertisement' => 'विज्ञापन',
                'live' => 'प्रत्यक्ष',
                'share' => 'सेयर गर्नुहोस्',
                'comments' => 'प्रतिक्रिया',
                'views' => 'हेराइ',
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
                'vote' => 'मतदान गर्नुहोस्',
                'market_watch' => 'बजार अवस्था',
                'weather' => 'मौसम',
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