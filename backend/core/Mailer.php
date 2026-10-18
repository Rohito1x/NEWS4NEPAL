<?php

class Mailer {
    private static array $config = [];
    private static ?PHPMailer\PHPMailer\PHPMailer $mailer = null;

    public static function init(array $config = []): void {
        self::$config = $config;
    }

    private static function getMailer(): PHPMailer\PHPMailer\PHPMailer {
        if (self::$mailer === null) {
            if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                require_once __DIR__ . '/../../vendor/autoload.php';
            }

            $mail = new PHPMailer\PHPMailer\PHPMailer(true);

            if (!empty(self::$config['host'])) {
                $mail->isSMTP();
                $mail->Host = self::$config['host'] ?? 'smtp-relay.brevo.com';
                $mail->SMTPAuth = true;
                $mail->AuthType = 'LOGIN';
                $mail->Username = self::$config['username'] ?? '';
                $mail->Password = self::$config['password'] ?? '';
                $mail->SMTPSecure = self::$config['encryption'] ?? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = self::$config['port'] ?? 587;
            } else {
                $mail->isMail();
            }

            $mail->setFrom(
                self::$config['from_address'] ?? 'noreply@swatantrapost.com',
                self::$config['from_name'] ?? 'SwatantraPost'
            );
            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);

            self::$mailer = $mail;
        }

        return clone self::$mailer;
    }

    public static function send(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool {
        try {
            $mail = self::getMailer();
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody ?? strip_tags($htmlBody);
            $mail->send();
            return true;
        } catch (\Exception $e) {
            error_log('Mailer error: ' . $e->getMessage());
            return false;
        }
    }

    public static function sendOTP(string $to, string $otp, string $purpose = 'verification'): bool {
        $subject = 'Your SwatantraPost ' . ucfirst(str_replace('_', ' ', $purpose)) . ' Code';
        $body = "
        <div style='font-family: Inter, sans-serif; max-width: 480px; margin: 0 auto; padding: 32px; background: #f8fafc; border-radius: 16px;'>
            <div style='text-align: center; margin-bottom: 24px;'>
                <h1 style='font-size: 24px; font-weight: 800; color: #0f172a; letter-spacing: -0.5px;'>SwatantraPost</h1>
                <p style='color: #64748b; font-size: 14px;'>Independent journalism with bold storytelling.</p>
            </div>
            <div style='background: white; border-radius: 12px; padding: 32px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1);'>
                <h2 style='font-size: 18px; color: #0f172a; margin-bottom: 8px;'>Your " . ucfirst(str_replace('_', ' ', $purpose)) . " Code</h2>
                <p style='color: #64748b; font-size: 14px; margin-bottom: 24px;'>Enter this code to complete your request. It expires in 10 minutes.</p>
                <div style='background: #f1f5f9; border-radius: 12px; padding: 16px; margin-bottom: 24px;'>
                    <span style='font-size: 36px; font-weight: 800; letter-spacing: 8px; color: #0284c7; font-family: monospace;'>{$otp}</span>
                </div>
                <p style='color: #94a3b8; font-size: 12px;'>If you did not request this code, please ignore this email.</p>
            </div>
            <div style='text-align: center; margin-top: 24px;'>
                <p style='color: #94a3b8; font-size: 12px;'>&copy; 2026 SwatantraPost. All rights reserved.</p>
            </div>
        </div>";

        return self::send($to, $subject, $body);
    }

    public static function sendWelcome(string $to, string $name, string $verificationLink): bool {
        $subject = 'Welcome to SwatantraPost — Verify Your Email';
        $body = "
        <div style='font-family: Inter, sans-serif; max-width: 480px; margin: 0 auto; padding: 32px;'>
            <h1 style='font-size: 24px; font-weight: 800; color: #0f172a;'>Welcome to SwatantraPost</h1>
            <p>Hi {$name},</p>
            <p>Thank you for joining. Please verify your email address by clicking the button below:</p>
            <div style='text-align: center; margin: 24px 0;'>
                <a href='{$verificationLink}' style='display: inline-block; padding: 12px 32px; background: #0284c7; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;'>Verify Email</a>
            </div>
            <p style='color: #64748b; font-size: 13px;'>This link expires in 24 hours.</p>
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
        <div style='text-align: center; margin-top: 32px; padding-top: 16px; border-top: 1px solid #e2e8f0;'>
            <p style='color: #94a3b8; font-size: 12px;'>
                <a href='{$unsubscribeLink}' style='color: #0284c7;'>Unsubscribe</a>
            </p>
        </div>";

        return self::send($to, $subject, $body);
    }
}
