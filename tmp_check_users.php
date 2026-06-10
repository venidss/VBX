<?php
include 'db.php';
$res = $conn->query('SELECT id, fullname, username, role FROM users');
while ($row = $res->fetch_assoc()) {
    echo "ID: {$row['id']} | Name: {$row['fullname']} | User: {$row['username']} | Role: {$row['role']}\n";
}
?>