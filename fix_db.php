<?php
require 'c:\xampp\htdocs\capstone\config\db.php';
$conn->query("TRUNCATE TABLE vbnet_simulations");
$sql = "ALTER TABLE vbnet_simulations ADD UNIQUE KEY idx_student_problem (student_id, problem_id)";
if ($conn->query($sql)) {
    echo "Added unique key.\n";
} else {
    echo "Error adding key: " . $conn->error . "\n";
}
?>
