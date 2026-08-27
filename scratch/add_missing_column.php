<?php
include __DIR__ . '/../config/db.php';
$check = $conn->query("SHOW COLUMNS FROM users LIKE 'student_number'");
if ($check && $check->num_rows == 0) {
    $res = $conn->query("ALTER TABLE users ADD COLUMN student_number VARCHAR(50) AFTER fullname");
    if ($res) {
        echo "Successfully added student_number column to users table.\n";
    } else {
        echo "Error adding student_number column: " . $conn->error . "\n";
    }
} else {
    echo "student_number column already exists.\n";
}
