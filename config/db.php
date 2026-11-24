<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

mysqli_report(MYSQLI_REPORT_OFF);

// Auto-detect environment configurations for Localhost XAMPP, Hostinger, & InfinityFree
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$isInfinityFree = (strpos($httpHost, 'infinityfreeapp.com') !== false || strpos($httpHost, 'epizy.com') !== false);

$configs = [];

// 1. Explicit Environment Variables (Highest Priority)
if (getenv('DB_USER')) {
    $configs[] = [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'user' => getenv('DB_USER'),
        'pass' => getenv('DB_PASS') ?: '',
        'name' => getenv('DB_NAME') ?: 'elearning',
        'port' => getenv('DB_PORT') ?: 3306
    ];
}

// 2. InfinityFree Live Production (if domain matches)
if ($isInfinityFree) {
    $configs[] = [
        'host' => "sql106.infinityfree.com",
        'user' => "if0_42736670",
        'pass' => "Passwordkois123",
        'name' => "if0_42736670_elearning",
        'port' => 3306
    ];
}

// 3. Localhost XAMPP Default Profiles (u251839337_elearning primary)
$configs[] = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'u251839337_elearning',
    'port' => 3306
];
$configs[] = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'elearning',
    'port' => 3306
];

// 4. Hostinger / Remote Production Credentials
$configs[] = [
    'host' => 'localhost',
    'user' => 'u251839337_elearning',
    'pass' => 'V8ExploR3r',
    'name' => 'u251839337_elearning',
    'port' => 3306
];

$conn = null;
$last_error = '';

foreach ($configs as $cfg) {
    $test_conn = @new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], (int) $cfg['port']);
    if (!$test_conn->connect_error) {
        $conn = $test_conn;
        break;
    }
    $last_error = $test_conn->connect_error;
}

if (!$conn) {
    die(
        '<div style="padding:20px;background:#fee2e2;color:#b91c1c;font-family:sans-serif;border-radius:8px;margin:20px;">' .
        '<h2>Database Connection Error</h2>' .
        '<p>' . htmlspecialchars($last_error) . '</p>' .
        '</div>'
    );
}

$conn->set_charset('utf8mb4');

// Auto-heal sections table: ensure grade_level exists and id is AUTO_INCREMENT PRIMARY KEY
$chkCol = $conn->query("SHOW COLUMNS FROM sections LIKE 'grade_level'");
if ($chkCol && $chkCol->num_rows === 0) {
    $conn->query("ALTER TABLE sections ADD COLUMN grade_level VARCHAR(20) NOT NULL DEFAULT 'Grade 7' AFTER name");
}
$chkKey = $conn->query("SHOW COLUMNS FROM sections LIKE 'id'");
if ($chkKey && ($rKey = $chkKey->fetch_assoc())) {
    if (strpos(strtolower($rKey['Extra'] ?? ''), 'auto_increment') === false) {
        $conn->query("DROP TABLE IF EXISTS sections_temp_upgrade");
        $conn->query("
            CREATE TABLE sections_temp_upgrade (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                grade_level VARCHAR(20) NOT NULL DEFAULT 'Grade 7',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        $conn->query("
            INSERT INTO sections_temp_upgrade (name, grade_level, created_at)
            SELECT name, 
                   IF(MAX(grade_level) != '', MAX(grade_level), 'Grade 7'), 
                   MIN(created_at)
            FROM sections
            WHERE name != ''
            GROUP BY name
            ORDER BY MIN(id) ASC
        ");
        $conn->query("
            UPDATE courses c
            JOIN sections s ON s.id = c.section_id
            JOIN sections_temp_upgrade sn ON sn.name = s.name
            SET c.section_id = sn.id
            WHERE c.section_id IS NOT NULL AND c.section_id > 0
        ");
        $conn->query("DROP TABLE sections");
        $conn->query("RENAME TABLE sections_temp_upgrade TO sections");
    }
}

// Dynamic BASE_URL detection for Localhost vs Production
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    define('BASE_URL', strpos($scriptName, '/capstone/') === 0 ? '/capstone/' : '/');
}

