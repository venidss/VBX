<?php
include 'db.php';
$pass = password_hash('password123', PASSWORD_DEFAULT);
$sql = "UPDATE users SET password = '$pass' WHERE username = 'jose'";
if ($conn->query($sql)) {
    echo "Success: Password updated for jose\n";
} else {
    echo "Error: " . $conn->error . "\n";
}
?>