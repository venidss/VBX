<?php
$db = file_get_contents('c:/xampp/htdocs/capstone/latest_database.sql');
$tables = [
    'lesson_sections',
    'section_quizzes',
    'section_quiz_questions',
    'section_quiz_choices',
    'student_section_progress',
    'section_quiz_attempts'
];

$out = "-- ============================================================\n";
$out .= "-- RESTORE LESSONS & QUIZZES DATA\n";
$out .= "-- Database: u251839337_elearning (Hostinger)\n";
$out .= "-- Run this in Hostinger phpMyAdmin > SQL tab\n";
$out .= "-- ============================================================\n\n";
$out .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

foreach ($tables as $t) {
    if (preg_match("/(CREATE TABLE `$t`[\s\S]*?\)\s*ENGINE=InnoDB[\s\S]*?;)/", $db, $m)) {
        $out .= "DROP TABLE IF EXISTS `$t`;\n" . $m[1] . "\n\n";
    }
    // Only insert content for lessons and quizzes, keep student progress clean
    if (!in_array($t, ['student_section_progress', 'section_quiz_attempts'])) {
        if (preg_match("/(INSERT INTO `$t` VALUES\s*[\s\S]*?;\r?\n)/", $db, $m)) {
            $out .= trim($m[1]) . "\n\n";
        }
    }
}

$out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
file_put_contents('c:/xampp/htdocs/capstone/setup/restore_lessons_and_quizzes.sql', $out);
echo "SUCCESS: Wrote " . strlen($out) . " bytes to restore_lessons_and_quizzes.sql\n";
