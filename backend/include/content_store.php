<?php

require_once __DIR__ . '/../config/database.php';

class ContentStore {
    private static ?PDO $pdo = null;

    private static function db(): PDO {
        if (self::$pdo === null) {
            try {
                self::$pdo = Database::getConnection();
            } catch (\Exception $e) {
                error_log('ContentStore DB fallback: ' . $e->getMessage());
                return null;
            }
        }
        return self::$pdo;
    }

    public static function getNews(array $filters = []): array {
        $db = self::db();
        if ($db === null) return self::getNewsJson();

        $sql = "SELECT n.*, c.name as category_name, c.slug as category_slug,
                       u.full_name as author_name, u.username as author_username
                FROM news n
                LEFT JOIN categories c ON n.category_id = c.id
                LEFT JOIN users u ON n.author_id = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND n.status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['category_id'])) {
            $sql .= " AND n.category_id = :category_id";
            $params[':category_id'] = $filters['category_id'];
        }
        if (!empty($filters['is_breaking'])) {
            $sql .= " AND n.is_breaking = 1";
        }
        if (!empty($filters['is_trending'])) {
            $sql .= " AND n.is_trending = 1";
        }
        if (!empty($filters['is_featured'])) {
            $sql .= " AND n.is_featured = 1";
        }
        if (!empty($filters['is_hero'])) {
            $sql .= " AND n.is_hero = 1";
        }
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . (int)$filters['limit'];
        } else {
            $sql .= " ORDER BY n.published_at DESC LIMIT 20";
        }

        try {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            error_log('ContentStore DB query failed: ' . $e->getMessage());
            return self::getNewsJson();
        }
    }

    public static function getNewsBySlug(string $slug): ?array {
        $db = self::db();
        if ($db !== null) {
            try {
                $stmt = $db->prepare("
                    SELECT n.*, c.name as category_name, c.slug as category_slug,
                           u.full_name as author_name, u.username as author_username
                    FROM news n
                    LEFT JOIN categories c ON n.category_id = c.id
                    LEFT JOIN users u ON n.author_id = u.id
                    WHERE n.slug = :slug AND n.status = 'published'
                    LIMIT 1
                ");
                $stmt->execute([':slug' => $slug]);
                $article = $stmt->fetch();
                if ($article) return $article;
            } catch (\Exception $e) {
            }
        }

        return self::getNewsBySlugJson($slug);
    }

    public static function getCategories(): array {
        $db = self::db();
        if ($db !== null) {
            try {
                $stmt = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
                return $stmt->fetchAll();
            } catch (\Exception $e) {
            }
        }
        return self::getCategoriesJson();
    }

    public static function getAds(string $position = null): array {
        $db = self::db();
        if ($db !== null) {
            try {
                $sql = "SELECT * FROM advertisements WHERE is_active = 1 AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW())";
                $params = [];
                if ($position) {
                    $sql .= " AND position = :position";
                    $params[':position'] = $position;
                }
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                return $stmt->fetchAll();
            } catch (\Exception $e) {
            }
        }
        return self::getAdsJson($position);
    }

    public static function getNewsJson(): array {
        $data = self::loadJson();
        return $data['news'] ?? [];
    }

    public static function getNewsBySlugJson(string $slug): ?array {
        foreach (self::getNewsJson() as $article) {
            if (($article['slug'] ?? '') === $slug) {
                return $article;
            }
        }
        return null;
    }

    public static function getCategoriesJson(): array {
        $data = self::loadJson();
        return $data['categories'] ?? [];
    }

    public static function saveNews(array $newsItems): void {
        $data = self::loadJson();
        $data['news'] = $newsItems;
        self::saveJson($data);
    }

    public static function saveAds(array $adItems): void {
        $data = self::loadJson();
        $data['ads'] = $adItems;
        self::saveJson($data);
    }

    public static function getAdsJson(string $position = null): array {
        $data = self::loadJson();
        $ads = $data['ads'] ?? [];
        $active = array_values(array_filter($ads, fn($ad) => ($ad['is_active'] ?? false) === true));
        if ($position) {
            $active = array_values(array_filter($active, fn($ad) => ($ad['position'] ?? '') === $position));
        }
        return $active;
    }

    private static function saveJson(array $data): void {
        file_put_contents(self::dataPath(), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private static function loadJson(): array {
        $path = self::dataPath();
        if (!file_exists($path)) {
            return self::defaultData();
        }
        $json = file_get_contents($path);
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return self::defaultData();
        }
        return array_replace_recursive(self::defaultData(), $data);
    }

    private static function dataPath(): string {
        return dirname(__DIR__) . '/data/content.json';
    }

    public static function defaultData(): array {
        return [
            'site_name' => 'SwatantraPost',
            'tagline' => 'Independent journalism with bold storytelling.',
            'news' => [],
            'ads' => [],
            'categories' => [
                ['name' => 'Politics', 'slug' => 'politics'],
                ['name' => 'Nepal', 'slug' => 'nepal'],
                ['name' => 'Technology', 'slug' => 'technology'],
                ['name' => 'Business', 'slug' => 'business'],
                ['name' => 'Sports', 'slug' => 'sports'],
                ['name' => 'Entertainment', 'slug' => 'entertainment'],
                ['name' => 'Education', 'slug' => 'education'],
                ['name' => 'Economic', 'slug' => 'economic'],
                ['name' => 'Pradesh', 'slug' => 'pradesh'],
            ],
        ];
    }
}
