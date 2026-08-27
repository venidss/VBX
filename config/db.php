<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

mysqli_report(MYSQLI_REPORT_OFF);

// Auto-detect environment: InfinityFree Live Production vs Localhost XAMPP
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$isInfinityFree = (strpos($httpHost, 'infinityfreeapp.com') !== false || strpos($httpHost, 'epizy.com') !== false);

if ($isInfinityFree) {
    $servername = getenv('DB_HOST') ?: "sql106.infinityfree.com";
    $username   = getenv('DB_USER') ?: "if0_42736670";
    $password   = getenv('DB_PASS') ?: "Passwordkois123";
    $dbname     = getenv('DB_NAME') ?: "if0_42736670_elearning";
    $port       = getenv('DB_PORT') ?: 3306;
} else {
    $servername = getenv('DB_HOST') ?: "localhost";
    $username   = getenv('DB_USER') ?: "root";
    $password   = getenv('DB_PASS') ?: "";
    $dbname     = getenv('DB_NAME') ?: "elearning";
    $port       = getenv('DB_PORT') ?: 3306;
}

$conn = @new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    die("<div style='padding:20px;background:#fee2e2;color:#b91c1c;font-family:sans-serif;border-radius:8px;margin:20px;'><h2>Database Connection Error</h2><p>" . htmlspecialchars($conn->connect_error) . "</p><p>Attempted Host: <b>" . htmlspecialchars($servername) . "</b> | User: <b>" . htmlspecialchars($username) . "</b> | DB: <b>" . htmlspecialchars($dbname) . "</b></p></div>");
}

// Dynamic BASE_URL detection for Localhost vs Production (InfinityFree)
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (strpos($scriptName, '/capstone/') === 0) {
        define('BASE_URL', '/capstone/');
    } else {
        define('BASE_URL', '/');
    }
}
