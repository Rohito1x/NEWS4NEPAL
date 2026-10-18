<?php

class AuthHelper {
    private static ?array $config = null;

    private static function loadConfig(): void {
        if (self::$config === null) {
            $app = require __DIR__ . '/../config/app.php';
            self::$config = $app['jwt'] ?? ['secret' => 'default_dev_secret', 'algo' => 'HS256', 'expiry' => 86400];
        }
    }

    public static function generateJWT(array $payload): string {
        self::loadConfig();
        $header = json_encode(['typ' => 'JWT', 'alg' => self::$config['algo']]);
        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, self::$config['secret'], true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    public static function verifyJWT(string $jwt) {
        self::loadConfig();
        $tokenParts = explode('.', $jwt);
        if (count($tokenParts) != 3) return false;

        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[1])), true);
        if (!$payload) return false;

        if (isset($payload['exp']) && $payload['exp'] < time()) return false;

        $base64UrlHeader = $tokenParts[0];
        $base64UrlPayload = $tokenParts[1];
        $signatureProvided = $tokenParts[2];
        $signatureCheck = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, self::$config['secret'], true)));

        if (hash_equals($signatureCheck, $signatureProvided)) {
            return $payload;
        }
        return false;
    }

    public static function getBearerToken(): ?string {
        $headers = getallheaders();
        if (isset($headers['Authorization'])) {
            if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
                return $matches[1];
            }
        }
        return null;
    }
}
?>
