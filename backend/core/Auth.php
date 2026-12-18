<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../include/settings_helper.php';
require_once __DIR__ . '/../include/otp_helper.php';

class Auth {
    private static ?array $currentUser = null;
    private static array $roleHierarchy = [
        'super-admin' => 1,
        'editor' => 2,
        'sub-editor' => 3,
        'moderator' => 4,
        'journalist' => 5,
        'contributor' => 6,
        'ad-manager' => 7,
        'analyst' => 8,
        'support' => 9,
    ];

    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function isBrevoEmailOtpEnabled(): bool {
        return SettingsStore::get('brevo_email_otp_enabled', '1') === '1';
    }

    public static function isPasswordlessOtpEnabled(): bool {
        return SettingsStore::get('brevo_passwordless_otp_enabled', '1') === '1';
    }

    public static function login(string $email, string $password): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT u.*, r.name as role_name, r.slug as role_slug
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = :email AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            self::logLogin($user['id'] ?? null, 'failed', 'Invalid credentials');
            return ['success' => false, 'message' => 'Invalid credentials.'];
        }

        if (!$user['email_verified_at']) {
            return ['success' => false, 'message' => 'Email not verified.', 'needs_verification' => true, 'user_id' => $user['id']];
        }

        if (!empty($user['two_factor_enabled']) && !empty($user['two_factor_secret'])) {
            self::startSession();
            $_SESSION['2fa_user_id'] = $user['id'];
            $_SESSION['2fa_method'] = 'totp';
            $_SESSION['2fa_remember'] = true;
            return ['success' => false, 'needs_2fa' => true, 'method' => 'totp', 'user_id' => $user['id']];
        }

        if (self::isBrevoEmailOtpEnabled() || !empty($user['two_factor_enabled'])) {
            self::startSession();
            $otpRes = OtpService::issueAndSend($pdo, $user, 'two_factor');
            $_SESSION['2fa_user_id'] = $user['id'];
            $_SESSION['2fa_method'] = 'email_otp';
            $_SESSION['2fa_purpose'] = 'two_factor';
            $_SESSION['2fa_email_masked'] = OtpService::maskEmail($user['email']);
            $_SESSION['2fa_remember'] = true;
            if (!$otpRes['success'] && empty($otpRes['cooldown'])) {
                $_SESSION['2fa_flash_error'] = $otpRes['message'];
            } else {
                unset($_SESSION['2fa_flash_error']);
            }
            self::logLogin($user['id'], '2fa_pending', 'Brevo Email OTP required');
            return ['success' => false, 'needs_2fa' => true, 'method' => 'email_otp', 'user_id' => $user['id']];
        }

        self::createSession($user);
        self::logLogin($user['id'], 'success');

        return ['success' => true, 'user' => self::sanitizeUser($user)];
    }

    public static function startPasswordlessOtpLogin(string $email): array {
        if (!self::isPasswordlessOtpEnabled()) {
            return ['success' => false, 'message' => 'Passwordless Email OTP login is disabled.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT u.*, r.name as role_name, r.slug as role_slug
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = :email AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            self::logLogin(null, 'failed', 'Unknown email for OTP login');
            return ['success' => false, 'message' => 'No active admin account found for that email address.'];
        }

        if (!$user['email_verified_at']) {
            return ['success' => false, 'message' => 'Email not verified.', 'needs_verification' => true, 'user_id' => $user['id']];
        }

        $otpRes = OtpService::issueAndSend($pdo, $user, 'login');
        if (!$otpRes['success'] && empty($otpRes['cooldown'])) {
            return ['success' => false, 'message' => $otpRes['message']];
        }

        self::startSession();
        $_SESSION['2fa_user_id'] = $user['id'];
        $_SESSION['2fa_method'] = 'email_otp';
        $_SESSION['2fa_purpose'] = 'login';
        $_SESSION['2fa_email_masked'] = OtpService::maskEmail($user['email']);
        $_SESSION['2fa_remember'] = true;
        unset($_SESSION['2fa_flash_error']);

        self::logLogin($user['id'], '2fa_pending', 'Passwordless Brevo Email OTP issued');
        return ['success' => true, 'needs_2fa' => true, 'method' => 'email_otp', 'message' => $otpRes['message']];
    }

    public static function verifyEmailOTP(string $userId, string $code, string $purpose = 'two_factor'): array {
        $pdo = Database::getConnection();
        $user = self::fetchActiveUserById($pdo, $userId);
        if (!$user) {
            return ['success' => false, 'message' => 'Account not found or inactive.'];
        }

        $check = OtpService::verify($pdo, $userId, $purpose, $code);
        if (!$check['success']) {
            self::logLogin($userId, 'failed', 'Invalid Email OTP');
            return ['success' => false, 'message' => $check['message'] ?? 'Invalid or expired code.'];
        }

        return self::finalizeLoginUser($user);
    }

    public static function resendEmailOTP(string $userId, string $purpose = 'two_factor'): array {
        $pdo = Database::getConnection();
        $user = self::fetchActiveUserById($pdo, $userId);
        if (!$user) {
            return ['success' => false, 'message' => 'Account not found or inactive.'];
        }
        return OtpService::issueAndSend($pdo, $user, $purpose);
    }

    public static function verify2FA(string $userId, string $code): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id AND two_factor_enabled = 1 LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'User not found or 2FA not enabled.'];
        }

        $secret = (string)($user['two_factor_secret'] ?? '');
        if ($secret !== '' && self::verifyTOTP($secret, $code)) {
            $fullUser = self::fetchActiveUserById($pdo, $userId);
            if ($fullUser) {
                return self::finalizeLoginUser($fullUser);
            }
        }

        self::logLogin($userId, 'failed', 'Invalid 2FA code');
        return ['success' => false, 'message' => 'Invalid 2FA code.'];
    }

    private static function fetchActiveUserById(PDO $pdo, string $userId): ?array {
        $stmt = $pdo->prepare("
            SELECT u.*, r.name as role_name, r.slug as role_slug
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.id = :id AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function finalizeLoginUser(array $fullUser): array {
        self::createSession($fullUser);
        self::logLogin($fullUser['id'], 'success');
        unset(
            $_SESSION['2fa_user_id'],
            $_SESSION['2fa_method'],
            $_SESSION['2fa_purpose'],
            $_SESSION['2fa_email_masked'],
            $_SESSION['2fa_remember'],
            $_SESSION['2fa_flash_error']
        );
        return ['success' => true, 'user' => self::sanitizeUser($fullUser)];
    }

    public static function isLoggedIn(): bool {
        self::startSession();
        return !empty($_SESSION['user_id']);
    }

    public static function user(): ?array {
        self::startSession();
        if (self::$currentUser !== null) {
            return self::$currentUser;
        }

        if (!empty($_SESSION['user_id'])) {
            try {
                $pdo = Database::getConnection();
                $stmt = $pdo->prepare("
                    SELECT u.*, r.name as role_name, r.slug as role_slug
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    WHERE u.id = :id AND u.is_active = 1
                    LIMIT 1
                ");
                $stmt->execute([':id' => $_SESSION['user_id']]);
                $user = $stmt->fetch();

                if ($user) {
                    self::$currentUser = self::sanitizeUser($user);
                    return self::$currentUser;
                }

                self::logout();
            } catch (\Exception $e) {
                return null;
            }
        }

        return null;
    }

    public static function userId(): ?string {
        return $_SESSION['user_id'] ?? null;
    }

    public static function hasRole(string|array $roles): bool {
        $user = self::user();
        if (!$user) return false;

        $roles = (array) $roles;
        $userSlug = $user['role_slug'];

        if (in_array($userSlug, $roles, true)) {
            return true;
        }

        $userLevel = self::$roleHierarchy[$userSlug] ?? 999;
        $superAdminLevel = self::$roleHierarchy['super-admin'];

        if ($userLevel === $superAdminLevel) {
            return true;
        }

        foreach ($roles as $role) {
            $requiredLevel = self::$roleHierarchy[$role] ?? 999;
            if ($userLevel <= $requiredLevel) {
                return true;
            }
        }

        return false;
    }

    public static function requireRole(string|array $roles): void {
        if (!self::hasRole($roles)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Forbidden: insufficient permissions.']);
            exit;
        }
    }

    public static function requireAuth(): void {
        if (!self::isLoggedIn()) {
            $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
            $adminRoot = '/Newss channel/admin';

            if (preg_match('#^(.*?/admin)(?:/.*)?$#', $scriptName, $matches)) {
                $adminRoot = $matches[1];
            }

            $loginPath = $adminRoot . '/login.php';
            header('Location: ' . $loginPath);
            exit;
        }
    }

    public static function logout(): void {
        self::startSession();

        if (!empty($_SESSION['user_id'])) {
            self::logLogin($_SESSION['user_id'], 'logout');
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        session_destroy();
        self::$currentUser = null;
    }

    public static function createUser(array $data): array {
        $pdo = Database::getConnection();
        $id = self::generateUUID();

        $stmt = $pdo->prepare("
            INSERT INTO users (id, username, email, password, role_id, full_name, bio, verification_token)
            VALUES (:id, :username, :email, :password, :role_id, :full_name, :bio, :verification_token)
        ");

        $token = bin2hex(random_bytes(32));

        $stmt->execute([
            ':id' => $id,
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_ARGON2ID),
            ':role_id' => $data['role_id'] ?? 4,
            ':full_name' => $data['full_name'] ?? '',
            ':bio' => $data['bio'] ?? '',
            ':verification_token' => $token,
        ]);

        return ['id' => $id, 'verification_token' => $token];
    }

    public static function verifyEmail(string $token): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE users
            SET email_verified_at = NOW(), verification_token = NULL
            WHERE verification_token = :token AND email_verified_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':token' => $token]);
        return $stmt->rowCount() > 0;
    }

    public static function updatePassword(string $userId, string $newPassword): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id LIMIT 1");
        $stmt->execute([
            ':password' => password_hash($newPassword, PASSWORD_ARGON2ID),
            ':id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function generate2FASecret(string $userId): array {
        $pdo = Database::getConnection();
        $secret = bin2hex(random_bytes(20));
        $stmt = $pdo->prepare("UPDATE users SET two_factor_secret = :secret WHERE id = :id");
        $stmt->execute([':secret' => $secret, ':id' => $userId]);

        $user = $pdo->prepare("SELECT email FROM users WHERE id = :id");
        $user->execute([':id' => $userId]);
        $u = $user->fetch();

        return [
            'secret' => $secret,
            'email' => $u['email'],
            'qr_url' => 'otpauth://totp/SwatantraPost:' . $u['email'] . '?secret=' . $secret . '&issuer=SwatantraPost',
        ];
    }

    public static function enable2FA(string $userId): void {
        $pdo = Database::getConnection();
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = bin2hex(random_bytes(5));
        }

        $stmt = $pdo->prepare("
            UPDATE users
            SET two_factor_enabled = 1, two_factor_recovery_codes = :codes
            WHERE id = :id
        ");
        $stmt->execute([
            ':codes' => json_encode($codes),
            ':id' => $userId,
        ]);
    }

    public static function disable2FA(string $userId): void {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE users SET two_factor_enabled = 0, two_factor_secret = NULL, two_factor_recovery_codes = NULL
            WHERE id = :id
        ");
        $stmt->execute([':id' => $userId]);
    }

    public static function log(string $action, string $resourceType, ?string $resourceId = null, ?array $oldValues = null, ?array $newValues = null): void {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO audit_logs (user_id, action, resource_type, resource_id, old_values, new_values, ip_address, user_agent)
                VALUES (:user_id, :action, :resource_type, :resource_id, :old_values, :new_values, :ip_address, :user_agent)
            ");
            $stmt->execute([
                ':user_id' => self::userId(),
                ':action' => $action,
                ':resource_type' => $resourceType,
                ':resource_id' => $resourceId,
                ':old_values' => $oldValues ? json_encode($oldValues) : null,
                ':new_values' => $newValues ? json_encode($newValues) : null,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);
        } catch (\Exception $e) {
            error_log('Audit log failed: ' . $e->getMessage());
        }
    }

    private static function createSession(array $user): void {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role_slug'];
        $_SESSION['user_name'] = $user['full_name'] ?: $user['username'];
        $_SESSION['login_time'] = time();

        try {
            $pdo = Database::getConnection();
            try {
                $stmt = $pdo->prepare("
                    UPDATE users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id
                ");
                $stmt->execute([
                    ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                    ':id' => $user['id'],
                ]);
            } catch (\Throwable $colErr) {
                $stmt = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
                $stmt->execute([':id' => $user['id']]);
            }
        } catch (\Exception $e) {
        }
    }

    private static function logLogin(?string $userId, string $status, ?string $reason = null): void {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO login_history (user_id, email, ip_address, user_agent, status, fail_reason)
                VALUES (:user_id, :email, :ip, :ua, :status, :reason)
            ");
            $stmt->execute([
                ':user_id' => $userId,
                ':email' => $_POST['email'] ?? null,
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                ':status' => $status,
                ':reason' => $reason,
            ]);
        } catch (\Exception $e) {
        }
    }

    private static function verifyTOTP(string $secret, string $code): bool {
        $timeSlice = floor(time() / 30);
        for ($i = -1; $i <= 1; $i++) {
            $generated = self::generateTOTP($secret, $timeSlice + $i);
            if (hash_equals($generated, $code)) {
                return true;
            }
        }
        return false;
    }

    private static function generateTOTP(string $secret, int $timeSlice): string {
        $counter = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $counter, $secret, true);
        $offset = ord($hash[19]) & 0xf;
        $code = (
            ((ord($hash[$offset]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;
        return str_pad((string)$code, 6, '0', STR_PAD_LEFT);
    }

    private static function sanitizeUser(array $user): array {
        unset($user['password'], $user['two_factor_secret'], $user['two_factor_recovery_codes'], $user['verification_token']);
        return $user;
    }

    private static function generateUUID(): string {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
