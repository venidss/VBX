<?php
ob_start();
session_start();
include __DIR__ . '/../../config/db.php';

ob_clean();
header('Content-Type: application/json');

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id    = intval($_POST['id'] ?? 0);
$email = trim($_POST['email'] ?? '');

if (!$id || $email === '') {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit();
}

// Check for duplicate email
$dup = $conn->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1');
$dup->bind_param('si', $email, $id);
$dup->execute();
if ($dup->get_result()->fetch_assoc()) {
    echo json_encode(['success' => false, 'message' => 'That email address is already used by another account.']);
    exit();
}
$dup->close();

// Update email only
$stmt = $conn->prepare('UPDATE users SET email = ? WHERE id = ?');
$stmt->bind_param('si', $email, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Email updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
}
$stmt->close();
