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

    if ($existing) {
        if ($existing['is_active']) {
            echo json_encode(['success' => true, 'message' => 'Already subscribed!']);
        } else {
            $db->prepare("UPDATE subscriptions SET is_active = 1, unsubscribed_at = NULL WHERE id = :id")
               ->execute([':id' => $existing['id']]);
            echo json_encode(['success' => true, 'message' => 'Welcome back! Subscription reactivated.']);
        }
    } else {
        $token = bin2hex(random_bytes(32));
        $db->prepare("INSERT INTO subscriptions (email, token, is_active) VALUES (:email, :token, 1)")
           ->execute([':email' => $email, ':token' => $token]);
        echo json_encode(['success' => true, 'message' => 'Successfully subscribed!']);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
    error_log('Subscribe API error: ' . $e->getMessage());
}
