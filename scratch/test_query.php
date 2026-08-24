<?php
include 'db.php';

echo "<h1>Direct Database Query Test</h1>";

// Test 1: Check if enrollments table exists
echo "<h2>1. Check enrollments table structure</h2>";
$result = $conn->query("DESCRIBE enrollments");
if ($result === false) {
    echo "❌ Table doesn't exist or error: " . $conn->error . "<br>";
} else {
    echo "✓ Table exists with columns:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- {$row['Field']} ({$row['Type']})<br>";
    }
}

// Test 2: Count all enrollments
echo "<h2>2. All enrollments in database</h2>";
$result = $conn->query("SELECT * FROM enrollments");
echo "Total rows: " . $result->num_rows . "<br>";
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "- Student ID: {$row['student_id']}, Course ID: {$row['course_id']}, Date: {$row['enrolled_at']}<br>";
    }
}

// Test 3: Check course 4 specifically
echo "<h2>3. Enrollments for course_id=4</h2>";
$result = $conn->query("SELECT * FROM enrollments WHERE course_id = 4");
echo "Total rows: " . $result->num_rows . "<br>";
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "- ID: {$row['id']}, Student ID: {$row['student_id']}, Course ID: {$row['course_id']}, Date: {$row['enrolled_at']}<br>";
    }
}

// Test 4: Try the JOIN query
echo "<h2>4. JOIN query test for course_id=4</h2>";
$sql = "SELECT u.id, u.fullname, u.username, e.enrolled_at 
        FROM enrollments e 
        INNER JOIN users u ON u.id = e.student_id 
        WHERE e.course_id = 4";

$result = $conn->query($sql);
if ($result === false) {
    echo "❌ Query error: " . $conn->error . "<br>";
} else {
    echo "✓ Query executed, rows found: " . $result->num_rows . "<br>";
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "- {$row['fullname']} ({$row['username']}), Enrolled: {$row['enrolled_at']}<br>";
        }
    } else {
        echo "⚠️ No rows returned<br>";
    }
}

// Test 5: Check all users
echo "<h2>5. All users in database</h2>";
$result = $conn->query("SELECT id, fullname, username, role FROM users LIMIT 10");
echo "Users (limited to 10):<br>";
while ($row = $result->fetch_assoc()) {
    echo "- ID {$row['id']}: {$row['fullname']} ({$row['username']}) - {$row['role']}<br>";
}

// Test 6: Check all courses
echo "<h2>6. All courses in database</h2>";
$result = $conn->query("SELECT id, title, code FROM courses LIMIT 10");
echo "Courses (limited to 10):<br>";
while ($row = $result->fetch_assoc()) {
    echo "- ID {$row['id']}: {$row['title']} ({$row['code']})<br>";
}
?>
