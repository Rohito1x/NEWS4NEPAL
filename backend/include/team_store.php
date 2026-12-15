<?php

/**
 * Dynamic Team Members storage, auto-migration, and shared sanitization helpers.
 */
class TeamStore
{
    private static bool $ensured = false;

    /**
     * Create team_members table if absent and seed initial profile when table is empty.
     */
    public static function ensureTable(PDO $pdo): void
    {
        if (self::$ensured) {
            return;
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `team_members` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(150) NOT NULL,
                `role` VARCHAR(150) NOT NULL,
                `department` VARCHAR(100) DEFAULT 'Editorial',
                `bio` TEXT NULL,
                `photo` VARCHAR(255) NULL,
                `email` VARCHAR(150) NULL,
                `phone` VARCHAR(50) NULL,
                `social_facebook` VARCHAR(255) NULL,
                `social_x` VARCHAR(255) NULL,
                `social_linkedin` VARCHAR(255) NULL,
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $count = (int)$pdo->query("SELECT COUNT(*) FROM `team_members`")->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare("
                INSERT INTO `team_members` (`name`, `role`, `department`, `bio`, `photo`, `email`, `sort_order`, `is_active`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                'Ranjeet Pandey',
                'Founder & Editor-in-Chief',
                'Leadership & Editorial',
                'Leading News4Nepal (Explain Media Pvt. Ltd.) with a commitment to independent, accurate, and public-interest journalism.',
                'assets/images/ranjeet-pandey.jpg',
                'ranjeetpandeydigital@gmail.com',
                1,
                1,
            ]);
        }

        self::$ensured = true;
    }

    /**
     * Fetch team members ordered by sort_order ASC, id ASC.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAll(PDO $pdo, bool $activeOnly = true, ?int $limit = null): array
    {
        self::ensureTable($pdo);
        $sql = "SELECT * FROM `team_members`";
        if ($activeOnly) {
            $sql .= " WHERE `is_active` = 1";
        }
        $sql .= " ORDER BY `sort_order` ASC, `id` ASC";
        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch single team member by ID.
     */
    public static function getById(PDO $pdo, int $id): ?array
    {
        self::ensureTable($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `team_members` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Validate http(s) URL to prevent unsafe URI schemes in public profile links.
     */
    public static function sanitizeUrl(?string $url): ?string
    {
        $clean = trim((string)$url);
        if ($clean === '') {
            return null;
        }
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $clean) && !preg_match('#^https?://#i', $clean)) {
            return null;
        }
        if (!preg_match('#^https?://#i', $clean)) {
            $clean = 'https://' . ltrim($clean, '/');
        }
        return filter_var($clean, FILTER_VALIDATE_URL) ? $clean : null;
    }

    /**
     * Insert or update a team member record.
     */
    public static function save(PDO $pdo, array $data, int $id = 0): int
    {
        self::ensureTable($pdo);
        $fields = [
            'name'            => trim((string)($data['name'] ?? '')),
            'role'            => trim((string)($data['role'] ?? '')),
            'department'      => trim((string)($data['department'] ?? 'Editorial')) ?: 'Editorial',
            'bio'             => trim((string)($data['bio'] ?? '')) ?: null,
            'photo'           => trim((string)($data['photo'] ?? '')) ?: null,
            'email'           => trim((string)($data['email'] ?? '')) ?: null,
            'phone'           => trim((string)($data['phone'] ?? '')) ?: null,
            'social_facebook' => self::sanitizeUrl($data['social_facebook'] ?? null),
            'social_x'        => self::sanitizeUrl($data['social_x'] ?? null),
            'social_linkedin' => self::sanitizeUrl($data['social_linkedin'] ?? null),
            'sort_order'      => (int)($data['sort_order'] ?? 0),
            'is_active'       => !empty($data['is_active']) ? 1 : 0,
        ];

        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE `team_members`
                SET `name` = :name, `role` = :role, `department` = :department, `bio` = :bio,
                    `photo` = :photo, `email` = :email, `phone` = :phone,
                    `social_facebook` = :social_facebook, `social_x` = :social_x,
                    `social_linkedin` = :social_linkedin, `sort_order` = :sort_order, `is_active` = :is_active
                WHERE `id` = :id
            ");
            $fields['id'] = $id;
            $stmt->execute($fields);
            return $id;
        }

        $stmt = $pdo->prepare("
            INSERT INTO `team_members`
                (`name`, `role`, `department`, `bio`, `photo`, `email`, `phone`, `social_facebook`, `social_x`, `social_linkedin`, `sort_order`, `is_active`)
            VALUES
                (:name, :role, :department, :bio, :photo, :email, :phone, :social_facebook, :social_x, :social_linkedin, :sort_order, :is_active)
        ");
        $stmt->execute($fields);
        return (int)$pdo->lastInsertId();
    }

    /**
     * Toggle active visibility flag.
     */
    public static function toggleActive(PDO $pdo, int $id): void
    {
        self::ensureTable($pdo);
        $pdo->prepare("UPDATE `team_members` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = ?")->execute([$id]);
    }

    /**
     * Delete a team member by ID.
     */
    public static function delete(PDO $pdo, int $id): void
    {
        self::ensureTable($pdo);
        $pdo->prepare("DELETE FROM `team_members` WHERE `id` = ?")->execute([$id]);
    }
}
