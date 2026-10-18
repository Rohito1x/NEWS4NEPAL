<?php

class Security {
    private static array $config = [];

    public static function init(array $config = []): void {
        self::$config = $config;
    }

    public static function getConfig(): array {
        return self::$config;
    }

    public static function generateCsrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token']) || (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time'] > 3600))) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string {
        $token = self::generateCsrfToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function validateCsrf(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function requireCsrf(): void {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::validateCsrf($token)) {
            http_response_code(419);
            die('CSRF token validation failed.');
        }
    }

    public static function xssClean(string $input): string {
        return htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);
    }

    public static function sanitizeHtml(string $html): string {
        $allowedTags = '<p><br><strong><em><b><i><u><s><h1><h2><h3><h4><h5><h6><ul><ol><li><blockquote><pre><code><hr><a><img><table><thead><tbody><tr><th><td><figure><figcaption><span><div><sub><sup>';
        return strip_tags($html, $allowedTags);
    }

    public static function sanitizeFilename(string $filename): string {
        $filename = preg_replace('/[^\w\-\. ]/u', '', $filename);
        $filename = preg_replace('/\s+/', '-', $filename);
        return trim($filename, '-.');
    }

    public static function checkBruteForce(string $ip, string $action = 'login'): bool {
        try {
            $pdo = Database::getConnection();
            $maxAttempts = self::$config['bruteforce_max_attempts'] ?? 5;
            $lockoutMinutes = self::$config['bruteforce_lockout_minutes'] ?? 15;

            $stmt = $pdo->prepare("
                SELECT COUNT(*) as attempts
                FROM login_history
                WHERE ip_address = :ip
                AND status = 'failed'
                AND created_at > DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
            ");
            $stmt->execute([':ip' => $ip, ':minutes' => $lockoutMinutes]);
            $result = $stmt->fetch();

            return $result['attempts'] >= $maxAttempts;
        } catch (\Exception $e) {
            return false;
        }
    }

    public static function checkRateLimit(string $ip, int $maxPerMinute = 60): bool {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as requests
                FROM analytics_events
                WHERE ip_address = :ip
                AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
            ");
            $stmt->execute([':ip' => $ip]);
            $result = $stmt->fetch();
            return $result['requests'] < $maxPerMinute;
        } catch (\Exception $e) {
            return true;
        }
    }

    public static function requireRateLimit(int $maxPerMinute = 60): void {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (!self::checkRateLimit($ip, $maxPerMinute)) {
            http_response_code(429);
            die('Too many requests. Please slow down.');
        }
    }

    public static function requireCaptcha(): void {
        $siteKey = self::$config['recaptcha_site_key'] ?? '';
        $secretKey = self::$config['recaptcha_secret_key'] ?? '';

        if (empty($siteKey) || empty($secretKey)) {
            return;
        }

        $response = $_POST['g-recaptcha-response'] ?? '';
        if (empty($response)) {
            die('CAPTCHA verification required.');
        }

        $verify = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secretKey}&response={$response}");
        $data = json_decode($verify, true);

        if (!($data['success'] ?? false)) {
            die('CAPTCHA verification failed.');
        }
    }

    public static function captchaWidget(): string {
        $siteKey = self::$config['recaptcha_site_key'] ?? '';
        if (empty($siteKey)) {
            return '';
        }
        return '<div class="g-recaptcha" data-sitekey="' . htmlspecialchars($siteKey, ENT_QUOTES, 'UTF-8') . '"></div>';
    }

    public static function secureHeaders(): void {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

        $csp = "default-src 'self'; "
             . "script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://www.google.com https://www.gstatic.com; "
             . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
             . "img-src 'self' data: https:; "
             . "font-src 'self' https://fonts.gstatic.com; "
             . "frame-src https://www.google.com; "
             . "connect-src 'self'; "
             . "media-src 'self' https:;";
        header('Content-Security-Policy: ' . $csp);
    }

    public static function encrypt(string $data, string $key): string {
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', hex2bin($key), OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }

    public static function decrypt(string $data, string $key): string|false {
        $data = base64_decode($data);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'aes-256-cbc', hex2bin($key), OPENSSL_RAW_DATA, $iv);
    }

    public static function generateEncryptionKey(): string {
        return bin2hex(random_bytes(32));
    }

    public static function validatePassword(string $password): array {
        $errors = [];
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number.';
        }
        return $errors;
    }

    public static function isSecureProtocol(): bool {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['SERVER_PORT'] ?? 80) === 443;
    }
}
