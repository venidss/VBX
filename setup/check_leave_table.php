<?php
include __DIR__ . '/../config/db.php';
echo "=== leave_requests columns ===\n";
$r = $conn->query('SHOW COLUMNS FROM leave_requests');
while ($row = $r->fetch_row()) {
    echo implode(' | ', $row) . "\n";
}

echo "\n=== Sample rows ===\n";
$r2 = $conn->query('SELECT * FROM leave_requests LIMIT 5');
while ($row = $r2->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
