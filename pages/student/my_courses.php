<?php
session_start();
include __DIR__ . '/../../config/db.php';
header("Location: " . BASE_URL . "pages/student/dashboard.php");
exit();