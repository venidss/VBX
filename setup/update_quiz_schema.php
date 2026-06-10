<?php
include __DIR__ . '/../config/db.php';

echo "<h2>Updating Quiz Schema</h2>";

// Add question_type column to quiz_questions table
$sql = "ALTER TABLE quiz_questions ADD COLUMN question_type VARCHAR(20) DEFAULT 'multiple' AFTER question_text";

try {
    if ($conn->query($sql)) {
        echo "✓ Successfully added 'question_type' column to quiz_questions table<br>";
    }
} catch (Exception $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "✓ Column 'question_type' already exists<br>";
    } else {
        echo "✗ Error: " . $e->getMessage() . "<br>";
    }
}

// Verify the change
$result = $conn->query("DESCRIBE quiz_questions");
echo "<h3>Current quiz_questions structure:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br><a href='/capstone/pages/teacher/dashboard.php'>Back to Dashboard</a>";
?>
