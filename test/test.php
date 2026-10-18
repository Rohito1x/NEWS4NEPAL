<?php
require_once __DIR__ . '/../backend/config/database.php';
$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);
$p = Database::getConnection();

echo "TABLES & COUNTS:\n";
foreach ($p->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) as $tbl) {
    try {
        $cnt = $p->query("SELECT COUNT(*) FROM `$tbl`")->fetchColumn();
        echo " - $tbl: $cnt\n";
    } catch (Exception $e) {
        echo " - $tbl: ERROR " . $e->getMessage() . "\n";
    }
}

echo "\nPUBLISH POSITIONS:\n";
try {
    $positions = $p->query("SELECT * FROM publish_positions")->fetchAll(PDO::FETCH_ASSOC);
    print_r($positions);
} catch (Exception $e) {
    echo "No publish_positions table: " . $e->getMessage() . "\n";
}

echo "\nNEWS SAMPLE (first 3):\n";
try {
    $news = $p->query("SELECT id, title, slug, status, category_id, is_breaking, is_featured, is_trending, is_hero FROM news LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    print_r($news);
} catch (Exception $e) {
    echo "News query error: " . $e->getMessage() . "\n";
}