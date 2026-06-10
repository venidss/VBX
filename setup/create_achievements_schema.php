<?php
include __DIR__ . '/../config/db.php';

// Enable error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

echo "<h1>Setting up Achievements Schema</h1>";

try {
    // 1. Create achievements table
    $sql = "CREATE TABLE IF NOT EXISTS achievements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        icon VARCHAR(50) DEFAULT 'fa-trophy',
        points INT DEFAULT 10,
        criteria_type VARCHAR(50), 
        criteria_value INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->query($sql);
    echo "✓ Created 'achievements' table<br>";

    // 2. Create user_achievements table
    $sql = "CREATE TABLE IF NOT EXISTS user_achievements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        achievement_id INT NOT NULL,
        earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_achievement (user_id, achievement_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $conn->query($sql);
    echo "✓ Created 'user_achievements' table<br>";

    // 3. Seed default achievements
    $defaults = [
        [
            'title' => 'First Steps',
            'description' => 'Enrolled in your first course',
            'icon' => 'fa-graduation-cap',
            'points' => 50,
            'criteria_type' => 'enrollments_count',
            'criteria_value' => 1
        ],
        [
            'title' => 'Course Collector',
            'description' => 'Enrolled in 3 courses',
            'icon' => 'fa-book-open',
            'points' => 100,
            'criteria_type' => 'enrollments_count',
            'criteria_value' => 3
        ],
        [
            'title' => 'Quiz Master',
            'description' => 'Completed your first quiz',
            'icon' => 'fa-star',
            'points' => 50,
            'criteria_type' => 'quiz_completed_count',
            'criteria_value' => 1
        ],
         [
            'title' => 'Dedicated Learner',
            'description' => 'Completed 5 quizzes',
            'icon' => 'fa-certificate',
            'points' => 150,
            'criteria_type' => 'quiz_completed_count',
            'criteria_value' => 5
        ]
    ];

    echo "<h3>Seeding Achievements...</h3>";
    $stmt = $conn->prepare("INSERT INTO achievements (title, description, icon, points, criteria_type, criteria_value) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE points=VALUES(points)");
    
    foreach ($defaults as $badge) {
        // Check if exists by title to avoid messy duplicates if run multiple times (though ID auto-crement would separate them, let's try to be clean)
        // simpler: just use title to check or clear table. For now, let's just insert ignore or similar logic if we had unique constraints on title. 
        // We don't have unique constraint on title in schema above.
        // Let's just check before insert
        
        $check = $conn->prepare("SELECT id FROM achievements WHERE title = ?");
        $check->bind_param("s", $badge['title']);
        $check->execute();
        if ($check->get_result()->num_rows == 0) {
            $stmt->bind_param("sssisih", $badge['title'], $badge['description'], $badge['icon'], $badge['points'], $badge['criteria_type'], $badge['criteria_value']); // Wait, bind_param types: s s s i s i. 
            // Correct bind string: sssisi
             $stmt->bind_param("sssisi", 
                $badge['title'], 
                $badge['description'], 
                $badge['icon'], 
                $badge['points'], 
                $badge['criteria_type'], 
                $badge['criteria_value']
            );
            $stmt->execute();
            echo "+ Added badge: {$badge['title']}<br>";
        } else {
            echo "~ Skipped existing badge: {$badge['title']}<br>";
        }
    }
    
    echo "<br><b>Database setup completed successfully!</b>";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage();
}

echo "<br><a href='/capstone/pages/student/dashboard.php'>Go to Dashboard</a>";
?>
