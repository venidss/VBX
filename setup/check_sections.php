<?php
include __DIR__ . '/../config/db.php';
$r = $conn->query('SELECT * FROM sections');
if ($r) {
    echo "Count: " . $r->num_rows . "\n";
    while ($row = $r->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
} else {
    echo "Query error: " . $conn->error;
}
