<?php
require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/core/Auth.php';

$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);

echo "Seeding admin user...\n";

try {
    $result = Auth::createUser([
        'username' => 'admin',
        'email' => 'admin@swatantrapost.com',
        'password' => 'Admin@123',
        'role_id' => 1,
        'full_name' => 'Super Admin',
        'bio' => 'System administrator',
    ]);

    echo "Admin user created successfully!\n";
    echo "ID: {$result['id']}\n";
    echo "Verification token: {$result['verification_token']}\n";

    $pdo = Database::getConnection();
    $pdo->prepare("UPDATE users SET email_verified_at = NOW(), verification_token = NULL WHERE id = :id")
        ->execute([':id' => $result['id']]);

    echo "Email auto-verified for testing.\n";
    echo "\nLogin credentials:\n";
    echo "  Email: admin@swatantrapost.com\n";
    echo "  Password: Admin@123\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
