<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
$config = require __DIR__ . '/../config/app.php';
Database::init($config['database']);

try {
    $db = Database::getConnection();
    $stmt = $db->query("SELECT `key`, `value` FROM settings WHERE `group` = 'market'");
    $market = [];
    while ($row = $stmt->fetch()) {
        $market[$row['key']] = $row['value'];
    }

    $nepseIndex = $market['market_nepse_index'] ?? '2,684.50';
    $nepseChange = $market['market_nepse_change'] ?? '+18.25';
    $nepsePercent = $market['market_nepse_percent'] ?? '+0.68%';
    $nepseStatus = $market['market_nepse_status'] ?? 'OPEN';
    $isPositive = !str_starts_with(trim($nepseChange), '-');

    $goldRate = $market['market_gold_rate'] ?? 'Rs. 154,200';
    $silverRate = $market['market_silver_rate'] ?? 'Rs. 1,820';
    $usdRate = $market['market_usd_rate'] ?? '136.45';
    $eurRate = $market['market_eur_rate'] ?? '1.1718';
    $sp500 = $market['market_sp500'] ?? '6,214.55 (+0.82%)';
    $btc = $market['market_btc'] ?? '$118,420 (+2.14%)';

    echo json_encode([
        'success' => true,
        'nepse' => [
            'index' => $nepseIndex,
            'change' => $nepseChange,
            'percent' => $nepsePercent,
            'is_positive' => $isPositive,
            'status' => $nepseStatus,
            'formatted' => "{$nepseIndex} {$nepseChange} ({$nepsePercent})"
        ],
        'gold' => [
            'rate' => $goldRate,
            'unit' => 'Tola'
        ],
        'silver' => [
            'rate' => $silverRate,
            'unit' => 'Tola'
        ],
        'forex' => [
            'usd_npr' => $usdRate,
            'eur_usd' => $eurRate
        ],
        'indices' => [
            'sp500' => $sp500,
            'btc' => $btc
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (\Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
