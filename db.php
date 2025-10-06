<?php
$servername = "localhost";
$username = "root";
$password = ""; // your DB password
$dbname = "elearning";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
