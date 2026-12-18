<?php

class Mailer {
    private static array $config = [];
    private static ?PHPMailer\PHPMailer\PHPMailer $mailer = null;
    private static string $lastError = '';

    public static function init(array $config = []): void {
        self::$config = $config;
        if (!class_exists('SettingsStore') && file_exists(__DIR__ . '/../include/settings_helper.php')) {
            require_once __DIR__ . '/../include/settings_helper.php';
        }
        if (class_exists('SettingsStore')) {
            $settings = SettingsStore::getAll();
            if (!empty($settings['mail_host'])) {
                self::$config['driver'] = $settings['mail_driver'] ?? (self::$config['driver'] ?? 'smtp');
                self::$config['host'] = $settings['mail_host'];
                self::$config['port'] = (int)($settings['mail_port'] ?? (self::$config['port'] ?? 587));
                self::$config['username'] = $settings['mail_username'] ?? (self::$config['username'] ?? '');
                self::$config['password'] = $settings['mail_password'] ?? (self::$config['password'] ?? '');
                self::$config['encryption'] = $settings['mail_encryption'] ?? (self::$config['encryption'] ?? 'tls');
                self::$config['from_address'] = $settings['mail_from_address'] ?? (self::$config['from_address'] ?? 'ranjeetpandeydigital@gmail.com');
                self::$config['from_name'] = $settings['mail_from_name'] ?? (self::$config['from_name'] ?? 'News4Nepal');
            }
        }
        self::$mailer = null; // Reset cached instance
    }

    public static function getLastError(): string {
        return self::$lastError;
    }

    public static function getConfig(): array {
        if (!empty(self::$config) && !empty(self::$config['host'])) {
            return self::$config;
        }

        // Try SettingsStore first (DB settings cache)
        if (!class_exists('SettingsStore') && file_exists(__DIR__ . '/../include/settings_helper.php')) {
            require_once __DIR__ . '/../include/settings_helper.php';
        }
        if (class_exists('SettingsStore')) {
            $settings = SettingsStore::getAll();
            if (!empty($settings['mail_host'])) {
                self::$config = [
                    'driver'       => $settings['mail_driver'] ?? 'smtp',
                    'host'         => $settings['mail_host'] ?? 'smtp-relay.brevo.com',
                    'port'         => (int)($settings['mail_port'] ?? 587),
                    'username'     => $settings['mail_username'] ?? '',
                    'password'     => $settings['mail_password'] ?? '',
                    'encryption'   => $settings['mail_encryption'] ?? 'tls',
                    'from_address' => $settings['mail_from_address'] ?? 'ranjeetpandeydigital@gmail.com',
                    'from_name'    => $settings['mail_from_name'] ?? 'News4Nepal',
                ];
                return self::$config;
            }
        }

        // Fall back to backend/config/app.php
        $appConfigFile = __DIR__ . '/../config/app.php';
        if (file_exists($appConfigFile)) {
            $appConfig = require $appConfigFile;
            self::$config = $appConfig['mail'] ?? [];
            return self::$config;
        }

        return self::$config;
    }

    private static function getMailer(): PHPMailer\PHPMailer\PHPMailer {
        $cfg = self::getConfig();

        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            require_once __DIR__ . '/../../vendor/autoload.php';
        }

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        if (!empty($cfg['host'])) {
            $mail->isSMTP();
            $mail->Host = $cfg['host'] ?? 'smtp-relay.brevo.com';
            $mail->SMTPAuth = true;
            $mail->AuthType = 'LOGIN';
            $mail->Username = $cfg['username'] ?? '';
            $mail->Password = $cfg['password'] ?? '';
            $mail->SMTPSecure = ($cfg['encryption'] ?? 'tls') === 'ssl'
                ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int)($cfg['port'] ?? 587);
            $mail->Timeout = 15;
        } else {
            $mail->isMail();
        }

        $mail->setFrom(
            $cfg['from_address'] ?? 'ranjeetpandeydigital@gmail.com',
            $cfg['from_name'] ?? 'News4Nepal'
        );
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);

        return $mail;
    }

    public static function send(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool {
        self::$lastError = '';
        try {
            $mail = self::getMailer();
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody ?? strip_tags($htmlBody);
            $mail->send();
            return true;
        } catch (\Exception $e) {
            self::$lastError = $e->getMessage();
            error_log('Mailer send error to ' . $to . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Test SMTP Connection & Send Test Email
     */
    public static function testConnection(string $to): array {
        $debugOutput = '';
        self::$lastError = '';

        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            require_once __DIR__ . '/../../vendor/autoload.php';
        }

        $cfg = self::getConfig();
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        // Capture SMTP debug output
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = function($str, $level) use (&$debugOutput) {
            $debugOutput .= "[$level] " . trim($str) . "\n";
        };

        try {
            $mail->isSMTP();
            $mail->Host = $cfg['host'] ?? 'smtp-relay.brevo.com';
            $mail->SMTPAuth = true;
            $mail->AuthType = 'LOGIN';
            $mail->Username = $cfg['username'] ?? '';
            $mail->Password = $cfg['password'] ?? '';
            $mail->SMTPSecure = ($cfg['encryption'] ?? 'tls') === 'ssl'
                ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int)($cfg['port'] ?? 587);
            $mail->Timeout = 12;

            $fromEmail = $cfg['from_address'] ?? 'ranjeetpandeydigital@gmail.com';
            $fromName  = $cfg['from_name'] ?? 'News4Nepal';

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            $mail->Subject = 'News4Nepal — Brevo SMTP Test Successful';
            $mail->Body = "
            <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 32px; background: #0f172a; border-radius: 12px; color: #f1f5f9;'>
                <h2 style='color: #22c55e; margin-top: 0;'>✅ Brevo SMTP Connected Successfully!</h2>
                <p style='color: #cbd5e1; font-size: 14px; line-height: 1.6;'>This test message verifies that your website is correctly communicating with <strong>Brevo's SMTP relay service</strong>.</p>
                <div style='background: #1e293b; padding: 16px; border-radius: 8px; font-family: monospace; font-size: 12px; color: #94a3b8; margin: 20px 0;'>
                    <div><strong>SMTP Server:</strong> " . htmlspecialchars($cfg['host']) . "</div>
                    <div><strong>Port:</strong> " . htmlspecialchars((string)$cfg['port']) . " (" . htmlspecialchars($cfg['encryption']) . ")</div>
                    <div><strong>Username:</strong> " . htmlspecialchars($cfg['username']) . "</div>
                    <div><strong>From:</strong> " . htmlspecialchars($fromName . " <" . $fromEmail . ">") . "</div>
                    <div><strong>Delivered At:</strong> " . date('Y-m-d H:i:s T') . "</div>
                </div>
                <p style='color: #64748b; font-size: 12px;'>News4Nepal Network &bull; Automated System Verification</p>
            </div>";
            $mail->AltBody = "Brevo SMTP Test Successful. SMTP Server: " . $cfg['host'] . " Port: " . $cfg['port'];

            $mail->send();
            return [
                'success' => true,
                'message' => 'Test email sent successfully to ' . htmlspecialchars($to) . ' via Brevo!',
                'debug'   => $debugOutput,
            ];
        } catch (\Exception $e) {
            self::$lastError = $e->getMessage();
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'debug'   => $debugOutput,
            ];
        }
    }

    public static function sendOTP(string $to, string $otp, string $purpose = 'verification'): bool {
        $cfg = self::getConfig();
        $siteName = $cfg['from_name'] ?? 'News4Nepal';
        $purposeLabels = [
            'two_factor'         => 'Login Verification',
            'login'              => 'One-Time Sign-In',
            'password_reset'     => 'Password Reset',
            'email_verification' => 'Email Verification',
        ];
        $label = $purposeLabels[$purpose] ?? ucfirst(str_replace('_', ' ', $purpose));
        $subject = 'Your ' . $siteName . ' ' . $label . ' Code';
        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
        $body = "
        <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 32px; background: #0f172a; border-radius: 16px; color: #f1f5f9;'>
            <div style='text-align: center; margin-bottom: 24px;'>
                <h1 style='font-size: 24px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;'>{$siteName}</h1>
                <p style='color: #94a3b8; font-size: 13px;'>Independent journalism with bold storytelling.</p>
            </div>
            <div style='background: #1e293b; border-radius: 12px; padding: 32px; text-align: center; border: 1px solid #334155;'>
                <h2 style='font-size: 18px; color: #ffffff; margin-bottom: 8px;'>Your {$label} Code</h2>
                <p style='color: #94a3b8; font-size: 14px; margin-bottom: 24px;'>Enter this 6-digit code to verify your sign-in. It expires in 10 minutes.</p>
                <div style='background: #0f172a; border: 1px solid #475569; border-radius: 12px; padding: 16px; margin-bottom: 24px;'>
                    <span style='font-size: 36px; font-weight: 800; letter-spacing: 8px; color: #38bdf8; font-family: monospace;'>{$safeOtp}</span>
                </div>
                <p style='color: #64748b; font-size: 12px;'>If you did not request this code, you can safely ignore this email.</p>
            </div>
            <div style='text-align: center; margin-top: 24px;'>
                <p style='color: #64748b; font-size: 12px;'>&copy; " . date('Y') . " {$siteName}. All rights reserved.</p>
            </div>
        </div>";

        return self::send($to, $subject, $body);
    }

    public static function sendWelcome(string $to, string $name, string $verificationLink): bool {
        $cfg = self::getConfig();
        $siteName = $cfg['from_name'] ?? 'News4Nepal';
        $subject = 'Welcome to ' . $siteName . ' — Verify Your Email';
        $body = "
        <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 32px; background: #0f172a; border-radius: 16px; color: #f1f5f9;'>
            <h1 style='font-size: 24px; font-weight: 800; color: #ffffff;'>Welcome to {$siteName}</h1>
            <p style='color: #cbd5e1;'>Hi " . htmlspecialchars($name) . ",</p>
            <p style='color: #cbd5e1;'>Thank you for joining our news platform. Please verify your email address by clicking the button below:</p>
            <div style='text-align: center; margin: 28px 0;'>
                <a href='{$verificationLink}' style='display: inline-block; padding: 12px 32px; background: #2563eb; color: white; text-decoration: none; border-radius: 8px; font-weight: 700;'>Verify My Email</a>
            </div>
            <p style='color: #64748b; font-size: 12px;'>This link will expire in 24 hours.</p>
        </div>";

        return self::send($to, $subject, $body);
    }

    public static function sendPasswordReset(string $to, string $otp): bool {
        return self::sendOTP($to, $otp, 'password_reset');
    }

    public static function sendNotification(string $to, string $subject, string $message): bool {
        return self::send($to, $subject, $message);
    }

    public static function sendNewsletter(string $to, string $subject, string $htmlContent, string $unsubscribeLink): bool {
        $body = $htmlContent . "
        <div style='text-align: center; margin-top: 32px; padding-top: 16px; border-top: 1px solid #334155;'>
            <p style='color: #94a3b8; font-size: 12px;'>
                You received this email because you subscribed to News4Nepal updates.
                <br>
                <a href='{$unsubscribeLink}' style='color: #38bdf8; text-decoration: underline;'>Unsubscribe from newsletter</a>
            </p>
        </div>";

        return self::send($to, $subject, $body);
    }
}
