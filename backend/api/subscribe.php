<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../include/settings_helper.php';
require_once __DIR__ . '/../core/Mailer.php';

$config = require __DIR__ . '/../config/app.php';
Database::init($config['database']);

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email address']);
    exit;
}

try {
    $db = Database::getConnection();
    $stmt = $db->prepare("SELECT id, is_active FROM subscriptions WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $existing = $stmt->fetch();

    $shouldSendWelcome = false;
    $subscriberToken = '';

    if ($existing) {
        if ($existing['is_active']) {
            echo json_encode(['success' => true, 'message' => 'Already subscribed!']);
        } else {
            $db->prepare("UPDATE subscriptions SET is_active = 1, unsubscribed_at = NULL WHERE id = :id")
               ->execute([':id' => $existing['id']]);
            $shouldSendWelcome = true;
            $subscriberToken = $existing['token'] ?? '';
            echo json_encode(['success' => true, 'message' => 'Welcome back! Subscription reactivated.']);
        }
    } else {
        $token = bin2hex(random_bytes(32));
        $db->prepare("INSERT INTO subscriptions (email, token, is_active) VALUES (:email, :token, 1)")
           ->execute([':email' => $email, ':token' => $token]);
        $shouldSendWelcome = true;
        $subscriberToken = $token;
        echo json_encode(['success' => true, 'message' => 'Successfully subscribed!']);
    }

    // Dispatch welcome email asynchronously/gracefully via Brevo
    if ($shouldSendWelcome) {
        try {
            $settings = SettingsStore::getAll();
            $siteName = $settings['site_name'] ?? 'News4Nepal';
            $siteUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/Newss channel';
            $unsubLink = $siteUrl . '/unsubscribe.php?token=' . urlencode($subscriberToken);

            $welcomeSubject = "Welcome to {$siteName} Newsletter Updates";
            $welcomeHtml = "
            <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 540px; margin: 0 auto; padding: 32px; background: #0f172a; border-radius: 12px; color: #f1f5f9;'>
                <div style='text-align: center; margin-bottom: 24px;'>
                    <h1 style='font-size: 24px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;'>{$siteName}</h1>
                    <span style='display: inline-block; padding: 4px 12px; background: #0284c7; color: white; border-radius: 9999px; font-size: 11px; font-weight: 700; text-transform: uppercase;'>Newsletter Confirmed</span>
                </div>
                <div style='background: #1e293b; border-radius: 12px; padding: 24px; text-align: left; border: 1px solid #334155; margin-bottom: 20px;'>
                    <h2 style='font-size: 18px; color: #ffffff; margin-top: 0;'>Welcome aboard!</h2>
                    <p style='color: #cbd5e1; font-size: 14px; line-height: 1.6;'>Thank you for subscribing to our newsletter. You will now receive hand-picked top stories, investigative reports, and real-time market updates straight to your inbox.</p>
                </div>
                <div style='text-align: center; margin: 24px 0;'>
                    <a href='{$siteUrl}' style='display: inline-block; padding: 12px 28px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 14px;'>Explore Latest News &rarr;</a>
                </div>
            </div>";

            Mailer::init();
            Mailer::sendNewsletter($email, $welcomeSubject, $welcomeHtml, $unsubLink);
        } catch (\Throwable $e) {
            error_log('Newsletter welcome dispatch failed: ' . $e->getMessage());
        }
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
    error_log('Subscribe API error: ' . $e->getMessage());
}
