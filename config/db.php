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

// Dynamic BASE_URL detection for Localhost vs Production
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    define('BASE_URL', strpos($scriptName, '/capstone/') === 0 ? '/capstone/' : '/');
}

