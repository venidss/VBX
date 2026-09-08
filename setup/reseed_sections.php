<?php
include __DIR__ . '/../config/db.php';

// Truncate and re-seed sections cleanly with 1-6
$conn->query("TRUNCATE TABLE sections");
$conn->query("INSERT INTO sections (id, name) VALUES 
(1, 'Luna'),
(2, 'Rizal'),
(3, 'Mabini'),
(4, 'Palma'),
(5, 'Bonifacio'),
(6, 'grade 11')");

echo "Re-seeded 6 unique sections successfully.\n";
