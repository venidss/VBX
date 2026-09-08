<?php
// Exporter script for u251839337_elearning
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'elearning';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    // Try u251839337_elearning as fallback source
    $db = 'u251839337_elearning';
    $conn = new mysqli($host, $user, $pass, $db);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
}

$conn->set_charset("utf8mb4");

// Create target database if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS `u251839337_elearning` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

$output = "-- Clean SQL Dump for Hostinger (u251839337_elearning)\n";
$output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$output .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

$tablesResult = $conn->query("SHOW TABLES");
while ($row = $tablesResult->fetch_row()) {
    $table = $row[0];

    // Also sync table structure and data to local u251839337_elearning
    if ($db !== 'u251839337_elearning') {
        $conn->query("CREATE TABLE IF NOT EXISTS `u251839337_elearning`.`$table` LIKE `$db`.`$table`");
        $conn->query("INSERT IGNORE INTO `u251839337_elearning`.`$table` SELECT * FROM `$db`.`$table`");
    }

    $output .= "-- --------------------------------------------------------\n";
    $output .= "-- Table structure for `$table`\n";
    $output .= "-- --------------------------------------------------------\n";
    $output .= "DROP TABLE IF EXISTS `$table`;\n";

    $createResult = $conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc();
    $output .= $createResult['Create Table'] . ";\n\n";

    $output .= "-- Dumping data for table `$table`\n";
    $dataResult = $conn->query("SELECT * FROM `$table`");
    if ($dataResult->num_rows > 0) {
        $fields = [];
        $fieldsMeta = $dataResult->fetch_fields();
        foreach ($fieldsMeta as $meta) {
            $fields[] = "`" . $meta->name . "`";
        }
        $fieldsStr = implode(', ', $fields);

        while ($dataRow = $dataResult->fetch_assoc()) {
            $values = [];
            foreach ($dataRow as $val) {
                if ($val === null) {
                    $values[] = "NULL";
                } else {
                    $values[] = "'" . $conn->real_escape_string($val) . "'";
                }
            }
            $valStr = implode(', ', $values);
            $output .= "INSERT INTO `$table` ($fieldsStr) VALUES ($valStr);\n";
        }
    }
    $output .= "\n";
}

$output .= "SET FOREIGN_KEY_CHECKS = 1;\n";

file_put_contents(__DIR__ . '/../u251839337_elearning.sql', $output);
echo "SUCCESS: u251839337_elearning.sql generated successfully (" . round(strlen($output) / 1024, 2) . " KB)";
