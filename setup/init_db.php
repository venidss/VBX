<?php
session_start();
include __DIR__ . '/../config/db.php';

// Enable error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

echo "<h1>Database Diagnostics</h1>";

// Try to drop and recreate the table cleanly
echo "<h2>1. Recreating enrollments table...</h2>";
try {
    $conn->query("DROP TABLE IF EXISTS enrollments");
    echo "✓ Dropped old enrollments table (if it existed)<br>";
    
    $sql = "CREATE TABLE enrollments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        course_id INT NOT NULL,
        enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_enrollment (student_id, course_id),
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->query($sql);
    echo "✓ Created fresh enrollments table<br>";
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

// Verify table structure
echo "<h2>2. Table Structure</h2>";
$result = $conn->query("DESCRIBE enrollments");
while ($row = $result->fetch_assoc()) {
    echo "- {$row['Field']}: {$row['Type']} (Null: {$row['Null']}, Key: {$row['Key']})<br>";
}

// Check users
echo "<h2>3. Users in Database</h2>";
$result = $conn->query("SELECT id, fullname, username, role FROM users LIMIT 5");
if ($result->num_rows === 0) {
    echo "No users found!";
} else {
    while ($row = $result->fetch_assoc()) {
        echo "- ID {$row['id']}: {$row['fullname']} ({$row['username']}) - Role: {$row['role']}<br>";
    }
}

// Check courses
echo "<h2>4. Courses in Database</h2>";
$result = $conn->query("SELECT id, title, code, teacher_id FROM courses LIMIT 5");
if ($result->num_rows === 0) {
    echo "No courses found!";
} else {
    while ($row = $result->fetch_assoc()) {
        echo "- ID {$row['id']}: {$row['title']} ({$row['code']}) - Teacher ID: {$row['teacher_id']}<br>";
    }
}

// Check current enrollments (should be empty after table drop)
echo "<h2>5. Current Enrollments</h2>";
$result = $conn->query("SELECT * FROM enrollments");
echo "Total enrollments: " . $result->num_rows . "<br>";

// Test JOIN query
echo "<h2>6. Test JOIN Query</h2>";
if (isset($_GET['course_id'])) {
    $course_id = intval($_GET['course_id']);
    $sql = "SELECT u.id, u.fullname, u.username 
            FROM enrollments e 
            INNER JOIN users u ON u.id = e.student_id 
            WHERE e.course_id = " . $course_id;
    
    $result = $conn->query($sql);
    echo "Query for course_id=$course_id: " . $result->num_rows . " results<br>";
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "✓ {$row['fullname']} ({$row['username']})<br>";
        }
    }
} else {
    echo "Add ?course_id=X to test the JOIN query<br>";
}

echo "<br><hr>";
echo "<a href='javascript:location.reload()'>Refresh</a> | ";
echo "<a href='/capstone/pages/teacher/dashboard.php'>Back to Dashboard</a>";
?>
