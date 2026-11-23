-- ============================================================
-- CLEANUP SCRIPT: Delete all data EXCEPT admin user (id=6)
-- Database: u251839337_elearning (Hostinger)
-- Run this on Hostinger phpMyAdmin > SQL tab
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Clear all dependent/child tables first
TRUNCATE TABLE `user_achievements`;
TRUNCATE TABLE `vbnet_simulation_attempts`;
TRUNCATE TABLE `student_simulations`;
TRUNCATE TABLE `student_section_progress`;
TRUNCATE TABLE `section_quiz_attempts`;
TRUNCATE TABLE `section_quiz_choices`;
TRUNCATE TABLE `section_quiz_questions`;
TRUNCATE TABLE `section_quizzes`;
TRUNCATE TABLE `quiz_attempt_answers`;
TRUNCATE TABLE `quiz_attempts`;
TRUNCATE TABLE `quiz_choices`;
TRUNCATE TABLE `quiz_questions`;
TRUNCATE TABLE `quizzes`;
TRUNCATE TABLE `activity_feedback`;
TRUNCATE TABLE `activity_submissions`;
TRUNCATE TABLE `activities`;
TRUNCATE TABLE `lecture_feedback`;
TRUNCATE TABLE `lectures`;
TRUNCATE TABLE `lesson_sections`;
TRUNCATE TABLE `sections`;
TRUNCATE TABLE `enrollments`;
TRUNCATE TABLE `leave_requests`;
TRUNCATE TABLE `vbnet_simulations`;
TRUNCATE TABLE `courses`;
TRUNCATE TABLE `achievements`;
TRUNCATE TABLE `students`;

-- Delete all users EXCEPT the admin (role = 'admin')
DELETE FROM `users` WHERE `role` != 'admin';

-- Reset auto_increment on users to avoid gaps (optional but clean)
ALTER TABLE `users` AUTO_INCREMENT = 7;

SET FOREIGN_KEY_CHECKS = 1;

-- Verify: should return only the admin row
SELECT id, username, role FROM `users`;
