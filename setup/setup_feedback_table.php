<?php
session_start();
include __DIR__ . '/../config/db.php';

// Enable error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

echo "<h1>Setting up Feedback System</h1>";

// Create lecture_feedback table
echo "<h2>1. Creating lecture_feedback table...</h2>";
try {
    // Check if table exists
    $result = $conn->query("SHOW TABLES LIKE 'lecture_feedback'");
    
    if ($result->num_rows === 0) {
        $sql = "CREATE TABLE lecture_feedback (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            lecture_id INT NOT NULL,
            course_id INT NOT NULL,
            rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_feedback (student_id, lecture_id),
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (lecture_id) REFERENCES lectures(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            INDEX idx_lecture (lecture_id),
            INDEX idx_student (student_id),
            INDEX idx_course (course_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $conn->query($sql);
        echo "✓ Created lecture_feedback table<br>";
    } else {
        echo "✓ lecture_feedback table already exists<br>";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

// Create activity_feedback table
echo "<h2>2. Creating activity_feedback table...</h2>";
try {
    $result = $conn->query("SHOW TABLES LIKE 'activity_feedback'");
    
    if ($result->num_rows === 0) {
        $sql = "CREATE TABLE activity_feedback (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            activity_id INT NOT NULL,
            course_id INT NOT NULL,
            rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_feedback (student_id, activity_id),
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            INDEX idx_activity (activity_id),
            INDEX idx_student (student_id),
            INDEX idx_course (course_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $conn->query($sql);
        echo "✓ Created activity_feedback table<br>";
    } else {
        echo "✓ activity_feedback table already exists<br>";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

// Verify table structures
echo "<h2>3. Lecture Feedback Table Structure</h2>";
$result = $conn->query("DESCRIBE lecture_feedback");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "- {$row['Field']}: {$row['Type']} (Null: {$row['Null']}, Key: {$row['Key']})<br>";
    }
} else {
    echo "Table not found<br>";
}

echo "<h2>4. Activity Feedback Table Structure</h2>";
$result = $conn->query("DESCRIBE activity_feedback");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "- {$row['Field']}: {$row['Type']} (Null: {$row['Null']}, Key: {$row['Key']})<br>";
    }
} else {
    echo "Table not found<br>";
}

echo "<br><hr>";
echo "<a href='/capstone/pages/student/lectures.php'>Back to Lectures</a>";
?>
