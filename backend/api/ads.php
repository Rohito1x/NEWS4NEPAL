<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

$config = require __DIR__ . '/../config/app.php';

Database::init($config['database']);

$pdo = Database::getConnection();

try {

    $position = $_GET['position'] ?? '';

    $allowedPositions = [
        'header',
        'sidebar',
        'content-top',
        'content-middle',
        'content-bottom',
        'popup',
        'footer',
        'in-article',
        'sticky'
    ];

    if ($position && !in_array($position, $allowedPositions, true)) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid advertisement position.'
        ]);
        exit;
    }

    /*
     * Only show advertisements that:
     * 1. Are active
     * 2. Have reached their start date (or have no start date)
     * 3. Have not passed their end date (or have no end date)
     */

    $sql = "
        SELECT
            id,
            title,
            position,
            type,
            content,
            link_url,
            device_target,
            start_date,
            end_date
        FROM advertisements
        WHERE is_active = 1
        AND (start_date IS NULL OR start_date <= CURDATE())
        AND (end_date IS NULL OR end_date >= CURDATE())
    ";

    $params = [];

    if ($position) {
        $sql .= " AND position = :position";
        $params[':position'] = $position;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $ads
    ]);

} catch (Throwable $e) {

    error_log('Advertisement API error: ' . $e->getMessage());

    echo json_encode([
        'success' => false,
        'error' => 'Unable to load advertisements.'
    ]);
}