<?php
require_once __DIR__ . '/../backend/config/database.php';
$config = require __DIR__ . '/../backend/config/app.php';
Database::init($config['database']);
$pdo = Database::getConnection();

// 1. Careers table
$pdo->exec("
CREATE TABLE IF NOT EXISTS `careers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `department` VARCHAR(100) NOT NULL,
    `job_type` VARCHAR(50) NOT NULL DEFAULT 'Full-time',
    `location` VARCHAR(100) NOT NULL DEFAULT 'Kathmandu, Nepal',
    `experience_level` VARCHAR(50) DEFAULT 'Mid-Level',
    `salary_range` VARCHAR(100) DEFAULT 'Negotiable',
    `description` TEXT NOT NULL,
    `requirements` TEXT NOT NULL,
    `benefits` TEXT NULL,
    `deadline` DATE NULL,
    `status` ENUM('active', 'closed', 'draft') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_careers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 2. Job applications table
$pdo->exec("
CREATE TABLE IF NOT EXISTS `job_applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `career_id` INT NOT NULL,
    `applicant_name` VARCHAR(150) NOT NULL,
    `applicant_email` VARCHAR(150) NOT NULL,
    `applicant_phone` VARCHAR(50) NOT NULL,
    `portfolio_url` VARCHAR(255) NULL,
    `resume_path` VARCHAR(255) NOT NULL,
    `cover_letter` TEXT NULL,
    `status` ENUM('pending', 'reviewed', 'shortlisted', 'rejected') DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_app_career` (`career_id`),
    INDEX `idx_app_status` (`status`),
    FOREIGN KEY (`career_id`) REFERENCES `careers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 3. Seed sample careers if empty
$count = $pdo->query("SELECT COUNT(*) FROM `careers`")->fetchColumn();
if ($count == 0) {
    $stmt = $pdo->prepare("INSERT INTO `careers` (title, slug, department, job_type, location, experience_level, salary_range, description, requirements, benefits, deadline, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        'Senior Political & Investigative Journalist',
        'senior-political-investigative-journalist',
        'Editorial',
        'Full-time',
        'Kathmandu, Nepal',
        'Senior (4+ years)',
        'Rs. 75,000 - 100,000 / month',
        'We are seeking an experienced, bold investigative reporter to cover national governance, parliamentary proceedings, and socio-political developments across Nepal. You will lead impactful exposés, conduct in-depth interviews, and adhere strictly to high journalistic ethics.',
        "Bachelor's or Master's in Journalism, Mass Communication, or related field.\nMinimum 4 years proven reporting experience with prominent news outlets.\nDeep knowledge of Nepal's political structure, constitutional law, and investigative methods.\nFluent in Nepali and English with exceptional writing clarity.",
        "Comprehensive health insurance.\nPress credential sponsorship and travel allowances.\nFlexible newsroom & field schedule.\nAnnual professional development grant.",
        date('Y-m-d', strtotime('+30 days')),
        'active'
    ]);
    $stmt->execute([
        'Multimedia Video Journalist & Editor',
        'multimedia-video-journalist-editor',
        'Digital Media',
        'Full-time',
        'Kathmandu / Hybrid',
        'Mid-Level (2+ years)',
        'Rs. 50,000 - 70,000 / month',
        'News4Nepal is expanding our video storytelling desk. We need an energetic video journalist capable of shooting on-scene footage, crafting viral short-form news videos (Reels/Shorts/TikTok), and producing high-production documentary specials.',
        "Proficiency in Adobe Premiere Pro, After Effects, and audio mixing.\nDemonstrated portfolio of news/documentary video packages.\nComfortable operating Sony FX/Alpha cinema rigs, gimbals, and wireless lavaliers.\nAbility to deliver breaking news edits under rapid deadlines.",
        "Latest Mac/PC editing workstations & gear.\nPerformance incentives for viral high-impact reporting.\nMeal and transportation allowances on field assignments.",
        date('Y-m-d', strtotime('+20 days')),
        'active'
    ]);
    $stmt->execute([
        'Full Stack Digital Developer (Newsroom Tech)',
        'full-stack-digital-developer',
        'Technology',
        'Full-time',
        'Kathmandu / Remote',
        'Mid-Level (2+ years)',
        'Rs. 60,000 - 90,000 / month',
        'Join our engineering team to build lightning-fast web experiences, data visualizations, live election/market dashboards, and mobile web apps for millions of Nepali readers worldwide.',
        "Proficiency in modern PHP, JavaScript/TypeScript, MySQL, HTML5/CSS3.\nExperience with responsive mobile-first UI and page speed optimization.\nFamiliarity with REST APIs, caching, and Git workflows.\nPassion for civic technology and digital media.",
        "Remote-friendly work environment.\nHome office equipment stipend.\nAnnual performance bonuses.\nSubsidized conference & training attendance.",
        date('Y-m-d', strtotime('+45 days')),
        'active'
    ]);
    echo "Seeded 3 sample career openings.\n";
}

// 4. Default settings for layout and market
$defaultSettings = [
    // Layout & Section Placement
    ['group' => 'layout', 'key' => 'layout_hero_mode', 'value' => 'auto'],
    ['group' => 'layout', 'key' => 'layout_hero_article_id', 'value' => ''],
    ['group' => 'layout', 'key' => 'layout_latest_limit', 'value' => '6'],
    ['group' => 'layout', 'key' => 'layout_latest_exclude_hero', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_trending_mode', 'value' => 'views'],
    ['group' => 'layout', 'key' => 'layout_trending_limit', 'value' => '5'],
    ['group' => 'layout', 'key' => 'layout_headlines_limit', 'value' => '5'],
    ['group' => 'layout', 'key' => 'layout_enable_hero', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_latest', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_trending', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_poll', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_live', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_market', 'value' => '1'],
    ['group' => 'layout', 'key' => 'layout_enable_weather', 'value' => '1'],

    // Market & Financial Tickers
    ['group' => 'market', 'key' => 'market_nepse_index', 'value' => '2,684.50'],
    ['group' => 'market', 'key' => 'market_nepse_change', 'value' => '+18.25'],
    ['group' => 'market', 'key' => 'market_nepse_percent', 'value' => '+0.68%'],
    ['group' => 'market', 'key' => 'market_nepse_status', 'value' => 'OPEN'],
    ['group' => 'market', 'key' => 'market_gold_rate', 'value' => 'Rs. 154,200'],
    ['group' => 'market', 'key' => 'market_silver_rate', 'value' => 'Rs. 1,820'],
    ['group' => 'market', 'key' => 'market_usd_rate', 'value' => '136.45'],
    ['group' => 'market', 'key' => 'market_eur_rate', 'value' => '1.1718'],
    ['group' => 'market', 'key' => 'market_sp500', 'value' => '6,214.55 (+0.82%)'],
    ['group' => 'market', 'key' => 'market_btc', 'value' => '$118,420 (+2.14%)'],
    ['group' => 'market', 'key' => 'weather_default_city', 'value' => 'kathmandu'],
];

$stmt = $pdo->prepare("INSERT IGNORE INTO settings (`group`, `key`, `value`) VALUES (?, ?, ?)");
foreach ($defaultSettings as $s) {
    $stmt->execute([$s['group'], $s['key'], $s['value']]);
}

echo "Migration v2 completed successfully.\n";
