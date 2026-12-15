<?php

/**
 * Shared helper for optional per-article author_name column support.
 */
class AuthorHelper
{
    private static ?bool $hasColumn = null;

    /**
     * Check whether news.author_name exists on the current database schema.
     */
    public static function hasAuthorNameColumn(PDO $pdo): bool
    {
        if (self::$hasColumn !== null) {
            return self::$hasColumn;
        }
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM news LIKE 'author_name'");
            self::$hasColumn = (bool)$stmt->fetch();
        } catch (\Throwable $e) {
            self::$hasColumn = false;
        }
        return self::$hasColumn;
    }

    /**
     * Ensure news.author_name exists so custom article bylines can be stored.
     */
    public static function ensureAuthorNameColumn(PDO $pdo): bool
    {
        if (self::hasAuthorNameColumn($pdo)) {
            return true;
        }
        try {
            $pdo->exec("ALTER TABLE news ADD COLUMN author_name VARCHAR(150) NULL DEFAULT NULL AFTER author_id");
            self::$hasColumn = true;
            return true;
        } catch (\Throwable $e) {
            self::$hasColumn = null;
            return self::hasAuthorNameColumn($pdo);
        }
    }

    /**
     * Normalize optional custom author name input to trimmed 150-char string or null.
     */
    public static function normalizeAuthorName(?string $raw): ?string
    {
        $clean = trim((string)$raw);
        if ($clean === '') {
            return null;
        }
        return function_exists('mb_substr') ? mb_substr($clean, 0, 150, 'UTF-8') : substr($clean, 0, 150);
    }

    /**
     * SQL projection resolving custom byline before user full_name/username.
     */
    public static function selectExpr(PDO $pdo): string
    {
        if (self::hasAuthorNameColumn($pdo)) {
            return "COALESCE(NULLIF(TRIM(n.author_name), ''), u.full_name, u.username) as author_name";
        }
        return "COALESCE(u.full_name, u.username) as author_name";
    }
}
