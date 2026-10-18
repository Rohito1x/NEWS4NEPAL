<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$cities = [
    'kathmandu' => ['name' => 'Kathmandu', 'full_name' => 'KATHMANDU, NEPAL', 'lat' => 27.7172, 'lon' => 85.3240],
    'pokhara' => ['name' => 'Pokhara', 'full_name' => 'POKHARA, NEPAL', 'lat' => 28.2096, 'lon' => 83.9856],
    'biratnagar' => ['name' => 'Biratnagar', 'full_name' => 'BIRATNAGAR, NEPAL', 'lat' => 26.4525, 'lon' => 87.2718],
    'lalitpur' => ['name' => 'Lalitpur', 'full_name' => 'LALITPUR, NEPAL', 'lat' => 27.6710, 'lon' => 85.3220],
];

$cityKey = strtolower(trim($_GET['city'] ?? 'kathmandu'));
if (!isset($cities[$cityKey])) {
    $cityKey = 'kathmandu';
}

$cityInfo = $cities[$cityKey];

$cacheDir = __DIR__ . '/../data';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}
$cacheFile = $cacheDir . '/weather_' . $cityKey . '.json';
$cacheTtl = 900; // 15 minutes

// Check cache
if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTtl)) {
    $cached = @file_get_contents($cacheFile);
    if ($cached) {
        $data = json_decode($cached, true);
        if ($data) {
            echo json_encode($data);
            exit;
        }
    }
}

// Function to translate WMO weather codes
function decodeWmo($code) {
    if ($code === 0) return ['Clear Sky', '☀️'];
    if ($code >= 1 && $code <= 2) return ['Mainly Clear', '🌤️'];
    if ($code === 3) return ['Partly Cloudy', '⛅'];
    if ($code >= 45 && $code <= 48) return ['Foggy', '🌫️'];
    if ($code >= 51 && $code <= 57) return ['Light Drizzle', '🌦️'];
    if ($code >= 61 && $code <= 67) return ['Rain', '🌧️'];
    if ($code >= 71 && $code <= 77) return ['Snow Flurries', '❄️'];
    if ($code >= 80 && $code <= 82) return ['Heavy Showers', '🌧️'];
    if ($code >= 95) return ['Thunderstorm', '⛈️'];
    return ['Partly Cloudy', '⛅'];
}

$url = "https://api.open-meteo.com/v1/forecast?latitude={$cityInfo['lat']}&longitude={$cityInfo['lon']}&current_weather=true&daily=temperature_2m_max,temperature_2m_min&timezone=Asia%2FKathmandu";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 4);
curl_setopt($ch, CURLOPT_USERAGENT, 'News4Nepal/2.0');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$weatherData = null;

if ($httpCode === 200 && $response) {
    $res = json_decode($response, true);
    if (isset($res['current_weather'])) {
        $cur = $res['current_weather'];
        $temp = round((float)$cur['temperature']);
        $wCode = (int)($cur['weathercode'] ?? 0);
        list($condition, $icon) = decodeWmo($wCode);
        $wind = round((float)($cur['windspeed'] ?? 10)) . ' km/h';

        $high = isset($res['daily']['temperature_2m_max'][0]) ? round((float)$res['daily']['temperature_2m_max'][0]) : ($temp + 4);
        $low = isset($res['daily']['temperature_2m_min'][0]) ? round((float)$res['daily']['temperature_2m_min'][0]) : ($temp - 6);

        // Approximate humidity estimate based on condition
        $humidity = ($wCode >= 61) ? '82%' : (($wCode === 3) ? '64%' : '52%');

        $weatherData = [
            'success' => true,
            'city_key' => $cityKey,
            'city_name' => $cityInfo['name'],
            'location_full' => $cityInfo['full_name'],
            'temp' => $temp,
            'temp_str' => $temp . '°C',
            'condition' => $condition,
            'icon' => $icon,
            'high' => $high,
            'low' => $low,
            'range_str' => "H {$high}°  L {$low}°",
            'humidity' => $humidity,
            'wind' => $wind,
            'visibility' => '10 km',
            'uv_index' => '6 (Moderate)',
            'updated_time' => date('H:i') . ' NPT',
            'source' => 'live'
        ];

        @file_put_contents($cacheFile, json_encode($weatherData));
    }
}

// Fallback if live call failed
if (!$weatherData) {
    if (file_exists($cacheFile)) {
        $cached = @file_get_contents($cacheFile);
        if ($cached) {
            $weatherData = json_decode($cached, true);
        }
    }

    if (!$weatherData) {
        $weatherData = [
            'success' => true,
            'city_key' => $cityKey,
            'city_name' => $cityInfo['name'],
            'location_full' => $cityInfo['full_name'],
            'temp' => 22,
            'temp_str' => '22°C',
            'condition' => 'Partly Cloudy',
            'icon' => '⛅',
            'high' => 25,
            'low' => 15,
            'range_str' => 'H 25°  L 15°',
            'humidity' => '62%',
            'wind' => '10 km/h',
            'visibility' => '10 km',
            'uv_index' => '5 (Moderate)',
            'updated_time' => date('H:i') . ' NPT',
            'source' => 'fallback'
        ];
    }
}

echo json_encode($weatherData, JSON_UNESCAPED_UNICODE);
