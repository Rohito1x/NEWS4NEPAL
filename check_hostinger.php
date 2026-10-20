<?php
/**
 * Hostinger & Production Environment Diagnostics Tool
 * Run this by visiting: https://news4nepal.com/check_hostinger.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$appConfig = require __DIR__ . '/backend/config/app.php';
$dbCfg = $appConfig['database'] ?? [];

$checks = [];

// 1. PHP Version
$phpVersion = PHP_VERSION;
$phpOk = version_compare($phpVersion, '7.4.0', '>=');
$checks[] = [
    'title' => 'PHP Version',
    'status' => $phpOk ? 'pass' : 'fail',
    'value' => "PHP {$phpVersion}",
    'help' => $phpOk ? 'Meets requirements (PHP 7.4+).' : 'Please switch PHP to 8.1, 8.2, or 8.3 in Hostinger hPanel &rarr; Advanced &rarr; PHP Configuration.'
];

// 2. Extensions
$requiredExts = ['pdo', 'pdo_mysql', 'mbstring', 'curl', 'json', 'openssl'];
$missingExts = [];
foreach ($requiredExts as $ext) {
    if (!extension_loaded($ext)) {
        $missingExts[] = $ext;
    }
}
$checks[] = [
    'title' => 'Required PHP Extensions',
    'status' => empty($missingExts) ? 'pass' : 'fail',
    'value' => empty($missingExts) ? implode(', ', $requiredExts) : 'Missing: ' . implode(', ', $missingExts),
    'help' => empty($missingExts) ? 'All essential extensions active.' : 'Enable missing extensions in Hostinger PHP Configuration &rarr; PHP Extensions.'
];

// 3. Write Permissions
$dirsToCheck = [
    'uploads' => __DIR__ . '/uploads',
    'uploads/news' => __DIR__ . '/uploads/news',
    'uploads/resumes' => __DIR__ . '/uploads/resumes',
    'backend/data' => __DIR__ . '/backend/data',
];
$unwritableDirs = [];
foreach ($dirsToCheck as $rel => $abs) {
    if (!file_exists($abs)) {
        @mkdir($abs, 0755, true);
    }
    if (!is_writable($abs)) {
        $unwritableDirs[] = $rel;
    }
}
$checks[] = [
    'title' => 'Directory Write Permissions',
    'status' => empty($unwritableDirs) ? 'pass' : 'warn',
    'value' => empty($unwritableDirs) ? 'All writable (755/775)' : 'Unwritable: ' . implode(', ', $unwritableDirs),
    'help' => empty($unwritableDirs) ? 'Uploads and weather cache directories are properly writable.' : 'Set folder permissions to 755 in Hostinger File Manager.'
];

// 4. Configuration Source
$envFileExists = file_exists(__DIR__ . '/.env');
$checks[] = [
    'title' => 'Configuration File',
    'status' => 'info',
    'value' => $envFileExists ? '.env file found' : 'Using backend/config/app.php',
    'help' => $envFileExists ? 'Loading credentials from .env.' : 'You can create a .env file or edit backend/config/app.php.'
];

// Core System Classes Check
require_once __DIR__ . '/includes/language.php';
$langClassOk = class_exists('Language');
$checks[] = [
    'title' => 'Core System Classes',
    'status' => $langClassOk ? 'pass' : 'fail',
    'value' => $langClassOk ? 'Language class loaded successfully' : 'Class Language missing in includes/language.php',
    'help' => $langClassOk ? 'Core translation and helper classes are verified.' : 'Verify includes/language.php.'
];

// 5. Database Connection Test
$dbHost = $dbCfg['host'] ?? 'localhost';
$dbName = $dbCfg['name'] ?? 'u609186578_news4nepal';
$dbUser = $dbCfg['username'] ?? 'u609186578_Nepal';
$dbPass = $dbCfg['password'] ?? 'Nepal@98185@#';
$dbCharset = $dbCfg['charset'] ?? 'utf8mb4';

$dbConnected = false;
$dbError = '';
$tableStatus = [];
$requiredTables = ['users', 'news', 'categories', 'settings', 'careers', 'comments', 'advertisements'];

try {
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $dbConnected = true;

    // Check tables
    $stmt = $pdo->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($requiredTables as $t) {
        $tableStatus[$t] = in_array($t, $existingTables);
    }
} catch (PDOException $e) {
    $dbError = $e->getMessage();
}

$checks[] = [
    'title' => 'MySQL Database Connection',
    'status' => $dbConnected ? 'pass' : 'fail',
    'value' => $dbConnected ? "Connected to database '{$dbName}' as '{$dbUser}'" : "Connection Failed: {$dbError}",
    'help' => $dbConnected
        ? 'MySQL connection successful.'
        : "Check DB_NAME, DB_USER, and DB_PASS in Hostinger File Manager &rarr; backend/config/app.php (or .env). Hostinger databases always require a user and password."
];

$missingTables = array_keys(array_filter($tableStatus, fn($status) => !$status));
if ($dbConnected) {
    $checks[] = [
        'title' => 'Database Schema & Tables',
        'status' => empty($missingTables) ? 'pass' : 'fail',
        'value' => empty($missingTables) ? 'All essential tables present (' . implode(', ', $requiredTables) . ')' : 'Missing tables: ' . implode(', ', $missingTables),
        'help' => empty($missingTables) ? 'Database schema is fully populated.' : 'Open Hostinger phpMyAdmin and import sql/database.sql and sql/migration_full.sql.'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostinger Deployment Diagnostics | News4Nepal</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #0b0f19;
            color: #f1f5f9;
            margin: 0;
            padding: 40px 20px;
        }
        .container {
            max-width: 860px;
            margin: 0 auto;
        }
        .header {
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 14px;
            padding: 30px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        .header h1 {
            font-size: 24px;
            margin: 0 0 8px;
            color: #ffffff;
        }
        .header p {
            margin: 0;
            color: #94a3b8;
            font-size: 14px;
        }
        .grid {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .card {
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 12px;
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
        }
        .card-main {
            flex: 1;
        }
        .card-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #f8fafc;
        }
        .card-value {
            font-family: monospace;
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 8px;
            word-break: break-all;
        }
        .card-help {
            font-size: 13px;
            color: #64748b;
            line-height: 1.5;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        .status-pass {
            background: rgba(34, 197, 94, 0.15);
            border: 1px solid #22c55e;
            color: #4ade80;
        }
        .status-fail {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid #ef4444;
            color: #f87171;
        }
        .status-warn {
            background: rgba(234, 179, 8, 0.15);
            border: 1px solid #eab308;
            color: #fde047;
        }
        .status-info {
            background: rgba(56, 189, 248, 0.15);
            border: 1px solid #0284c7;
            color: #38bdf8;
        }
        .action-box {
            background: linear-gradient(135deg, rgba(39, 245, 111, 0.08), rgba(15, 23, 42, 0.4));
            border: 1px solid rgba(39, 245, 111, 0.3);
            border-radius: 12px;
            padding: 24px;
            margin-top: 30px;
        }
        .action-box h3 {
            margin: 0 0 10px;
            color: #27F56F;
            font-size: 17px;
        }
        .action-box ol {
            margin: 0;
            padding-left: 20px;
            color: #cbd5e1;
            font-size: 14px;
            line-height: 1.8;
        }
        .action-box ol strong {
            color: #ffffff;
        }
        .btn-row {
            margin-top: 20px;
            display: flex;
            gap: 12px;
        }
        .btn {
            display: inline-block;
            background: #e8231a;
            color: #ffffff;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Hostinger Live Environment Check</h1>
                <p>Diagnostic verification for News4Nepal on news4nepal.com</p>
            </div>
            <div>
                <a href="index.php" class="btn" style="background:#2563eb;">&larr; Return to Homepage</a>
            </div>
        </div>

        <div class="grid">
            <?php foreach ($checks as $c): ?>
                <div class="card">
                    <div class="card-main">
                        <div class="card-title"><?= htmlspecialchars($c['title']) ?></div>
                        <div class="card-value"><?= htmlspecialchars($c['value']) ?></div>
                        <div class="card-help"><?= $c['help'] ?></div>
                    </div>
                    <div>
                        <span class="status-pill status-<?= $c['status'] ?>">
                            <?= strtoupper($c['status']) ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="action-box">
            <h3>How to configure your Hostinger MySQL Database:</h3>
            <ol>
                <li>In Hostinger hPanel, go to <strong>Databases &rarr; MySQL Databases</strong>.</li>
                <li>Find your database details:
                    <ul>
                        <li><strong>Database Name:</strong> typically looks like <code>u123456789_news</code></li>
                        <li><strong>Username:</strong> typically looks like <code>u123456789_admin</code></li>
                        <li><strong>Password:</strong> the password you chose when creating the database</li>
                    </ul>
                </li>
                <li>Open Hostinger <strong>File Manager</strong>, open <code>public_html/backend/config/app.php</code> and enter these credentials under <code>'database'</code> (or create a <code>.env</code> file).</li>
                <li>Open <strong>phpMyAdmin</strong> from Hostinger and import <code>sql/database.sql</code>.</li>
            </ol>
            <div class="btn-row">
                <a href="check_hostinger.php" class="btn">Re-test Diagnostics &#8635;</a>
                <a href="index.php" class="btn" style="background:#059669;">Test Homepage &rarr;</a>
            </div>
        </div>
    </div>
</body>
</html>
