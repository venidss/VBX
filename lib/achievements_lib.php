<?php
// achievements_lib.php

// Ensure db.php is included where this lib is used, or include it safely
require_once __DIR__ . '/../config/db.php';

/**
 * Get all achievements earned by a user
 */
function getUserAchievements($conn, $user_id) {
    try {
        $sql = "SELECT a.*, ua.earned_at 
                FROM achievements a 
                JOIN user_achievements ua ON a.id = ua.achievement_id 
                WHERE ua.user_id = ? 
                ORDER BY ua.earned_at DESC";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) return [];
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (Throwable $e) {
        error_log("getUserAchievements Exception: " . $e->getMessage());
        return [];
    }
}

/**
 * Check if user qualifies for achievements based on a criteria type
 * e.g. checkAndAwardAchievement($conn, $user_id, 'enrollments_count', 5);
 */
function checkAndAwardAchievement($conn, $user_id, $criteria_type, $current_value) {
    try {
        // 1. Find potential achievements for this type that the user meets
        // We check where criteria_value <= current_value
        $sql = "SELECT * FROM achievements 
                WHERE criteria_type = ? 
                AND criteria_value <= ?";
                
        $stmt = $conn->prepare($sql);
        if (!$stmt) return [];
        
        $stmt->bind_param("si", $criteria_type, $current_value);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $awarded = [];
        
        while ($achievement = $result->fetch_assoc()) {
            // 2. Check if user already has this specific achievement
            $check = $conn->prepare("SELECT id FROM user_achievements WHERE user_id = ? AND achievement_id = ?");
            if ($check) {
                 $check->bind_param("ii", $user_id, $achievement['id']);
                 $check->execute();
                 
                 if ($check->get_result()->num_rows == 0) {
                     // 3. Award it!
                     $insert = $conn->prepare("INSERT INTO user_achievements (user_id, achievement_id) VALUES (?, ?)");
                     if ($insert) {
                         $insert->bind_param("ii", $user_id, $achievement['id']);
                         if ($insert->execute()) {
                             $awarded[] = $achievement;
                         }
                     }
                 }
            }
        }
        
        return $awarded;
    } catch (Throwable $e) {
        // Silently fail if tables don't exist yet
        return [];
    }
}

/**
 * Helper to get enrollment count for a student
 */
function getStudentEnrollmentCount($conn, $student_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ?");
    if (!$stmt) return 0;
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['count'] ?? 0;
}

/**
 * Helper to get quiz completion count for a student
 */
function getStudentQuizCompletionCount($conn, $student_id) {
    // Count unique quizzes attempted (assuming any entry in quiz_attempts counts as completion, 
    // or checks score. For now, just attempts is fine as "completed")
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT quiz_id) as count FROM quiz_attempts WHERE student_id = ?");
    if (!$stmt) return 0;
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['count'] ?? 0;
}
?>
