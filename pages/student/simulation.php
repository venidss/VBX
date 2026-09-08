<?php
session_start();
include __DIR__ . '/../../config/db.php';

$course_id = $_GET['course_id'] ?? ($_GET['id'] ?? null);
$redirectUrl = BASE_URL . "views/vbnet_simulation.php" . ($course_id ? "?course_id=" . urlencode($course_id) : "");

header("Location: " . $redirectUrl);
exit();
