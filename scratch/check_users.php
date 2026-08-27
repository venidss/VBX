<?php
include __DIR__ . '/../config/db.php';
$res = $conn->query("SELECT id, username, fullname, email, role FROM users");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "Error querying users table: " . $conn->error . "\n";
}
