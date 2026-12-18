<?php

/**
 * Shared Brevo Email OTP lifecycle manager (schema, generation, cooldowns, verification).
 */
class OtpService
{
    private static bool $tableReady = false;

    /**
     * Ensure otp_tokens table exists in the current database schema.
     */
    public static function ensureTable(PDO $pdo): void
    {
        if (self::$tableReady) {
            return;
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `otp_tokens` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` CHAR(36) NOT NULL,
                `purpose` ENUM('password_reset', 'email_verification', 'two_factor', 'login') NOT NULL,
                `token` VARCHAR(64) NOT NULL,
                `expires_at` DATETIME NOT NULL,
                `is_used` TINYINT(1) DEFAULT 0,
                `attempts` INT DEFAULT 0,
                `ip_address` VARCHAR(45) NULL,
                `user_agent` TEXT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_otp_lookup` (`user_id`, `purpose`, `token`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        self::$tableReady = true;
    }

    /**
     * Mask an email address for UI feedback (e.g. "ra***l@gmail.com").
     */
    public static function maskEmail(string $email): string
    {
        $parts = explode('@', trim($email), 2);
        if (count($parts) !== 2) {
            return $email;
        }
        [$local, $domain] = $parts;
        $len = strlen($local);
        if ($len <= 2) {
            $maskedLocal = substr($local, 0, 1) . '*';
        } else {
            $maskedLocal = substr($local, 0, 2) . str_repeat('*', min(5, max(2, $len - 3))) . substr($local, -1);
        }
        return $maskedLocal . '@' . $domain;
    }

    /**
     * Issue a 6-digit OTP and send it via Brevo SMTP (or custom sender callback for tests).
     *
     * @param array{id: string, email: string} $user
     * @return array{success: bool, message: string, cooldown?: bool, wait_seconds?: int}
     */
    public static function issueAndSend(
        PDO $pdo,
        array $user,
        string $purpose,
        int $expiryMinutes = 10,
        int $cooldownSeconds = 60,
        ?callable $sender = null
    ): array {
        self::ensureTable($pdo);

        $userId = (string)($user['id'] ?? '');
        $email = trim((string)($user['email'] ?? ''));
        if ($userId === '' || $email === '') {
            return ['success' => false, 'message' => 'Valid user email is required for OTP verification.'];
        }

        // Enforce resend cooldown based on latest active unused token
        $recentStmt = $pdo->prepare("
            SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
            FROM otp_tokens
            WHERE user_id = :uid
              AND purpose = :purpose
              AND is_used = 0
              AND expires_at > NOW()
              AND created_at > DATE_SUB(NOW(), INTERVAL :cooldown SECOND)
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $recentStmt->execute([
            ':uid' => $userId,
            ':purpose' => $purpose,
            ':cooldown' => $cooldownSeconds,
        ]);
        $recent = $recentStmt->fetch(PDO::FETCH_ASSOC);
        if ($recent !== false) {
            $wait = max(1, $cooldownSeconds - (int)$recent['elapsed']);
            return [
                'success' => false,
                'cooldown' => true,
                'wait_seconds' => $wait,
                'message' => "Please wait {$wait} seconds before requesting another verification code.",
            ];
        }

        // Invalidate any previous active OTPs for this user and purpose
        $invalidateStmt = $pdo->prepare("
            UPDATE otp_tokens
            SET is_used = 1
            WHERE user_id = :uid AND purpose = :purpose AND is_used = 0
        ");
        $invalidateStmt->execute([':uid' => $userId, ':purpose' => $purpose]);

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $tokenHash = hash('sha256', $otp);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $insertStmt = $pdo->prepare("
            INSERT INTO otp_tokens (user_id, purpose, token, expires_at, ip_address, user_agent)
            VALUES (:uid, :purpose, :token, DATE_ADD(NOW(), INTERVAL :expiry MINUTE), :ip, :ua)
        ");
        $insertStmt->execute([
            ':uid' => $userId,
            ':purpose' => $purpose,
            ':token' => $tokenHash,
            ':expiry' => max(1, $expiryMinutes),
            ':ip' => $ip,
            ':ua' => $ua,
        ]);
        $tokenId = (int)$pdo->lastInsertId();

        if ($sender !== null) {
            $sent = (bool)$sender($email, $otp, $purpose);
            $errDetail = $sent ? '' : 'Custom mail sender failed.';
        } else {
            if (!class_exists('Mailer')) {
                require_once __DIR__ . '/../core/Mailer.php';
            }
            Mailer::init();
            $sent = Mailer::sendOTP($email, $otp, $purpose);
            $errDetail = Mailer::getLastError();
        }

        if (!$sent) {
            // Burn failed token so user is not blocked by resend cooldown
            $pdo->prepare("UPDATE otp_tokens SET is_used = 1 WHERE id = :id")->execute([':id' => $tokenId]);
            return [
                'success' => false,
                'message' => 'Failed to send verification code via Brevo: ' . ($errDetail ?: 'SMTP delivery error.'),
            ];
        }

        return [
            'success' => true,
            'message' => 'Verification code sent to ' . self::maskEmail($email) . '.',
        ];
    }

    /**
     * Verify a submitted 6-digit OTP code atomically with attempt throttling.
     *
     * @return array{success: bool, message?: string}
     */
    public static function verify(
        PDO $pdo,
        string $userId,
        string $purpose,
        string $otp,
        int $maxAttempts = 5
    ): array {
        self::ensureTable($pdo);

        $cleanOtp = preg_replace('/\D+/', '', trim($otp));
        if (strlen($cleanOtp) !== 6) {
            return ['success' => false, 'message' => 'Please enter a valid 6-digit verification code.'];
        }

        $stmt = $pdo->prepare("
            SELECT id, token, attempts
            FROM otp_tokens
            WHERE user_id = :uid
              AND purpose = :purpose
              AND is_used = 0
              AND expires_at > NOW()
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([':uid' => $userId, ':purpose' => $purpose]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ['success' => false, 'message' => 'Verification code is invalid or has expired. Please request a new code.'];
        }

        if ((int)$row['attempts'] >= $maxAttempts) {
            $pdo->prepare("UPDATE otp_tokens SET is_used = 1 WHERE id = :id")->execute([':id' => $row['id']]);
            return ['success' => false, 'message' => 'Too many invalid attempts. Please request a new code.'];
        }

        $submittedHash = hash('sha256', $cleanOtp);
        if (!hash_equals($row['token'], $submittedHash)) {
            $nextAttempts = (int)$row['attempts'] + 1;
            $burn = $nextAttempts >= $maxAttempts ? 1 : 0;
            $pdo->prepare("UPDATE otp_tokens SET attempts = :att, is_used = :used WHERE id = :id")
                ->execute([':att' => $nextAttempts, ':used' => $burn, ':id' => $row['id']]);

            if ($burn === 1) {
                return ['success' => false, 'message' => 'Too many invalid attempts. Please request a new code.'];
            }
            $remaining = $maxAttempts - $nextAttempts;
            return ['success' => false, 'message' => "Invalid verification code. {$remaining} attempt(s) remaining."];
        }

        $consumeStmt = $pdo->prepare("UPDATE otp_tokens SET is_used = 1 WHERE id = :id AND is_used = 0");
        $consumeStmt->execute([':id' => $row['id']]);
        if ($consumeStmt->rowCount() !== 1) {
            return ['success' => false, 'message' => 'Verification code has already been used.'];
        }

        return ['success' => true];
    }
}
