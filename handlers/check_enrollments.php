<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    die("No course_id provided");
}

echo "<h2>Diagnostics for Course ID: " . htmlspecialchars($course_id) . "</h2>";

// Create table if needed
$conn->query("CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Check if course exists
$result = $conn->query("SELECT * FROM courses WHERE id = " . intval($course_id) . " AND teacher_id = " . intval($teacher_id));
if ($result->num_rows == 0) {
    echo "<p style='color: red;'>Course not found or access denied</p>";
} else {
    $course = $result->fetch_assoc();
    echo "<p>Course: " . htmlspecialchars($course['title']) . "</p>";
}

// Check all enrollments in this course
echo "<h3>All Enrollments for this Course:</h3>";
$result = $conn->query("SELECT e.id, e.student_id, e.course_id, u.fullname, u.username FROM enrollments e LEFT JOIN users u ON e.student_id = u.id WHERE e.course_id = " . intval($course_id));

if ($result === false) {
    echo "<p style='color: red;'><strong>Query Error:</strong> " . htmlspecialchars($conn->error) . "</p>";
} else {
    echo "<p>Found: <strong>" . $result->num_rows . "</strong> enrollments</p>";
    if ($result->num_rows > 0) {
        echo "<table border='1' cellpadding='10' style='width:100%; border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Student ID</th><th>Student Name</th><th>Username</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['student_id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['fullname'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($row['username'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'><strong>No enrollments found for this course.</strong></p>";
    }
}

// Check all students
echo "<h3>All Students in Database:</h3>";
$result = $conn->query("SELECT id, fullname, username, role FROM users WHERE role = 'student' LIMIT 10");
echo "<p>Found: " . $result->num_rows . " students</p>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
    echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
    echo "<td>" . htmlspecialchars($row['username']) . "</td>";
    echo "<td>" . htmlspecialchars($row['role']) . "</td>";
    echo "</tr>";
}
echo "</table>";

?>