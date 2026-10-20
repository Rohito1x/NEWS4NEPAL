<?php

class Database {
    private static ?PDO $instance = null;
    private static array $config = [];
    private static ?string $lastError = null;

    public static function init(array $config = []): void {
        self::$config = $config;
    }

    public static function getLastError(): ?string {
        return self::$lastError;
    }

    public static function isConnected(): bool {
        try {
            return self::getConnection(false) !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function getConnection(bool $renderErrorScreen = true): ?PDO {
        if (self::$instance === null) {
            if (empty(self::$config)) {
                $appConfigPath = __DIR__ . '/app.php';
                if (file_exists($appConfigPath)) {
                    $appConfig = require $appConfigPath;
                    self::$config = $appConfig['database'] ?? [];
                }
            }

            $cfg = self::$config;
            $host = $cfg['host'] ?? 'localhost';
            $name = $cfg['name'] ?? 'u609186578_news4nepal';
            $user = $cfg['username'] ?? 'u609186578_Nepal';
            $pass = $cfg['password'] ?? 'Nepal@98185@#';
            $charset = $cfg['charset'] ?? 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";

            try {
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]);
                self::$lastError = null;
            } catch (PDOException $e) {
                // Dual-environment fallback (Hostinger production u609186578_news4nepal <-> local XAMPP news4nepal_db)
                $candidates = [
                    ['host' => $host, 'name' => 'u609186578_news4nepal', 'username' => 'u609186578_Nepal', 'password' => 'Nepal@98185@#'],
                    ['host' => $host, 'name' => 'u413826287_Rohit', 'username' => 'u609186578_rohit', 'password' => 'Rohit98185@#'],
                    ['host' => $host, 'name' => 'news4nepal_db', 'username' => 'root', 'password' => ''],
                ];

                $fallbackSuccess = false;
                foreach ($candidates as $cand) {
                    if ($cand['name'] === $name && $cand['username'] === $user) {
                        continue;
                    }
                    try {
                        $candDsn = "mysql:host={$cand['host']};dbname={$cand['name']};charset={$charset}";
                        self::$instance = new PDO($candDsn, $cand['username'], $cand['password'], [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_EMULATE_PREPARES => false,
                            PDO::ATTR_STRINGIFY_FETCHES => false,
                        ]);
                        self::$lastError = null;
                        self::$config['name'] = $cand['name'];
                        self::$config['username'] = $cand['username'];
                        self::$config['password'] = $cand['password'];
                        $fallbackSuccess = true;
                        break;
                    } catch (PDOException $candEx) {
                        // Continue to next candidate
                    }
                }

                if ($fallbackSuccess) {
                    return self::$instance;
                }

                self::$lastError = $e->getMessage();
                error_log('Database connection failed: ' . $e->getMessage());

                if (!$renderErrorScreen) {
                    return null;
                }

                // Check if this is an API call
                $isApi = (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                         (isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], '/api/') !== false);

                if ($isApi) {
                    if (!headers_sent()) {
                        header('Content-Type: application/json; charset=utf-8');
                        http_response_code(503);
                    }
                    echo json_encode([
                        'success' => false,
                        'message' => 'Database connection failed. Please verify MySQL credentials in backend/config/app.php or .env.',
                        'error_code' => 'DB_CONNECTION_FAILED',
                    ]);
                    exit;
                }

                // If this is a web browser request, show a helpful setup screen rather than raw HTTP 500 error
                self::renderSetupErrorScreen($host, $name, $user, $e->getMessage());
                exit;
            }
        }

        return self::$instance;
    }

    private static function renderSetupErrorScreen(string $host, string $name, string $user, string $error): void {
        if (!headers_sent()) {
            http_response_code(503);
        }
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup Required | News4Nepal</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #0f172a;
            color: #f1f5f9;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .setup-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            max-width: 680px;
            width: 100%;
            padding: 36px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid #ef4444;
            color: #f87171;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 16px;
        }
        h1 { font-size: 24px; font-weight: 800; margin: 0 0 12px; color: #ffffff; }
        p { color: #94a3b8; font-size: 15px; line-height: 1.6; margin: 0 0 20px; }
        .code-box {
            background: #0b0f19;
            border: 1px solid #1e293b;
            border-radius: 8px;
            padding: 16px;
            font-family: monospace;
            font-size: 13px;
            color: #38bdf8;
            overflow-x: auto;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        .steps {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 20px 24px;
            margin-bottom: 24px;
        }
        .steps ol { margin: 0; padding-left: 20px; color: #cbd5e1; font-size: 14px; line-height: 1.8; }
        .steps ol strong { color: #22c55e; }
        .btn {
            display: inline-block;
            background: #e8231a;
            color: #ffffff;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            transition: 0.2s;
        }
        .btn:hover { background: #dc2626; }
    </style>
</head>
<body>
    <div class="setup-card">
        <span class="badge">Hostinger Configuration Required</span>
        <h1>MySQL Database Setup Needed</h1>
        <p>The News4Nepal portal is deployed, but it cannot connect to your MySQL database. This is normal on fresh hosting deployments until database credentials are configured.</p>
        
        <div class="code-box">
            <strong>Target:</strong> <?= htmlspecialchars($user) ?>@<?= htmlspecialchars($host) ?> (Database: <?= htmlspecialchars($name) ?>)<br>
            <strong>MySQL status:</strong> <?= htmlspecialchars($error) ?>
        </div>

        <div class="steps">
            <h3 style="margin-top:0; color:#fff; font-size:16px;">Quick Fix on Hostinger (3 Steps):</h3>
            <ol>
                <li>Open <strong>Hostinger hPanel</strong> &rarr; <strong>Databases</strong> &rarr; <strong>MySQL Databases</strong> and note your Database Name, Username, and Password.</li>
                <li>In Hostinger <strong>File Manager</strong>, create a <code>.env</code> file in <code>public_html/</code> (or edit <code>backend/config/app.php</code>) with:
                    <div style="background:#090d16; padding:8px 12px; margin:8px 0; border-radius:6px; font-family:monospace; color:#22c55e;">
                        DB_HOST=localhost<br>
                        DB_NAME=your_hostinger_database<br>
                        DB_USER=your_hostinger_username<br>
                        DB_PASS=your_hostinger_password
                    </div>
                </li>
                <li>Go to <strong>phpMyAdmin</strong> in Hostinger and import <code>sql/database.sql</code>.</li>
            </ol>
        </div>

        <a href="check_hostinger.php" class="btn">Run Hostinger Diagnostics &rarr;</a>
    </div>
</body>
</html>
        <?php
    }

    public static function beginTransaction(): void {
        $conn = self::getConnection();
        if ($conn) $conn->beginTransaction();
    }

    public static function commit(): void {
        $conn = self::getConnection();
        if ($conn) $conn->commit();
    }

    public static function rollback(): void {
        $conn = self::getConnection();
        if ($conn && $conn->inTransaction()) {
            $conn->rollBack();
        }
    }

    public static function close(): void {
        self::$instance = null;
    }
}
