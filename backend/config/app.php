<?php

return [
    'app' => [
    'name' => 'news4nepal',
    'tagline' => 'Independent journalism with bold storytelling.',
    'url' => 'http://localhost/Newss channel',
    'timezone' => 'Asia/Kathmandu',
    'language' => 'en',
    'debug' => false,
],

    'database' => [
        'host' => 'localhost',
        'name' => 'news4nepal_db',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        'driver' => 'smtp',
        'host' => 'smtp-relay.brevo.com',
        'port' => 587,
        'username' => 'bafae4001@smtp-brevo.com',
        'password' => 'xsmtpsib-04ce1477455b213c097f5ba34b1fc8872b090791f066dab7550f596d285ecbd2-IYqTf4KyqkI29p5S',
        'encryption' => 'tls',
        'from_address' => 'ranjeetpandeydigital@gmail.com',
        'from_name' => 'News4Nepal',
    ],

    'security' => [
        'password_algorithm' => PASSWORD_ARGON2ID,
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
