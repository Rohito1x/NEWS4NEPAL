<?php

class Database {
    private static ?PDO $instance = null;
    private static array $config = [];

    public static function init(array $config = []): void {
        self::$config = $config;
    }

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $cfg = self::$config;
            $host = $cfg['host'] ?? 'localhost';
            $name = $cfg['name'] ?? 'news4nepal_db';
            $user = $cfg['username'] ?? 'root';
            $pass = $cfg['password'] ?? '';
            $charset = $cfg['charset'] ?? 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";

            try {
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]);
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                throw new RuntimeException('Database connection failed. Please try again later.');
            }
        }

        return self::$instance;
    }

    public static function beginTransaction(): void {
        self::getConnection()->beginTransaction();
    }

    public static function commit(): void {
        self::getConnection()->commit();
    }

    public static function rollback(): void {
        if (self::getConnection()->inTransaction()) {
            self::getConnection()->rollBack();
        }
    }

    public static function close(): void {
        self::$instance = null;
    }
}
