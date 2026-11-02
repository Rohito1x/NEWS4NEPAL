<?php

// Automatically parse .env file if it exists in the root directory
$envFile = dirname(__DIR__, 2) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($envKey, $envVal) = explode('=', $line, 2);
            $envKey = trim($envKey);
            $envVal = trim($envVal, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($envKey, $_ENV) && !array_key_exists($envKey, $_SERVER)) {
                putenv("$envKey=$envVal");
                $_ENV[$envKey] = $envVal;
                $_SERVER[$envKey] = $envVal;
            }
        }
    }
}

// Determine default host and protocol dynamically
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dynamicUrl = $scheme . $httpHost;

return [
    'app' => [
        'name' => getenv('APP_NAME') ?: 'news4nepal',
        'tagline' => 'Independent journalism with bold storytelling.',
        'url' => getenv('APP_URL') ?: $dynamicUrl,
        'timezone' => 'Asia/Kathmandu',
        'language' => 'en',
        'debug' => getenv('APP_DEBUG') === 'true',
    ],

    'database' => [
        'host' => 'localhost',
        'name' => 'u609186578_news4nepal',
        'username' => 'u609186578_Nepal',
        'password' => 'Nepal@98185@#',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        'driver' => 'smtp',
        'host' => getenv('MAIL_HOST') ?: 'smtp-relay.brevo.com',
        'port' => getenv('MAIL_PORT') ? (int)getenv('MAIL_PORT') : 587,
        'username' => getenv('MAIL_USER') ?: 'bf386f001@smtp-brevo.com',
        'password' => getenv('MAIL_PASS') ?: 'xsmtpsib-e393057d734949d445691ec4357ba3c8483d4fb8a73ae7e05b565e3fac99aa28-7CBQQMZcqAQ5mEAe',
        'encryption' => 'tls',
        'from_address' => getenv('MAIL_FROM') ?: 'ranjeetpandeydigital@gmail.com',
        'from_name' => 'News4Nepal',
    ],

    'facebook' => [
        'page_id' => getenv('FB_PAGE_ID') ?: '',
        'page_access_token' => getenv('FB_PAGE_ACCESS_TOKEN') ?: '',
        'api_version' => getenv('FB_API_VERSION') ?: 'v19.0',
    ],

    'security' => [
        'password_algorithm' => defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT,
        'session_lifetime' => 7200,
        'remember_lifetime' => 1209600,
        'bruteforce_max_attempts' => 5,
        'bruteforce_lockout_minutes' => 15,
        'csrf_lifetime' => 3600,
        'rate_limit_per_minute' => 60,
    ],

    'otp' => [
        'length' => 6,
        'expiry_minutes' => 10,
        'resend_cooldown_seconds' => 60,
    ],

    'jwt' => [
        'secret' => 'sp_' . bin2hex(random_bytes(32)),
        'algo' => 'HS256',
        'expiry' => 86400,
    ],

    'recaptcha' => [
        'site_key' => '',
        'secret_key' => '',
        'threshold_attempts' => 3,
    ],

    'upload' => [
        'max_size' => 10 * 1024 * 1024,
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'mp4', 'webm', 'pdf', 'doc', 'docx'],
        'image_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'webp_quality' => 85,
        'thumbnail_width' => 300,
        'thumbnail_height' => 200,
    ],

    'analytics' => [
        'track_events' => true,
        'anonymize_ip' => true,
    ],
];
