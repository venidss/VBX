<?php
$db = file_get_contents('c:/xampp/htdocs/capstone/latest_database.sql');

function format_insert($sql) {
    // Format `INSERT INTO table VALUES (row1),(row2),...;` into multi-line
    if (preg_match('/^(INSERT INTO `.*?` VALUES\s*)(.*);$/s', trim($sql), $m)) {
        $prefix = $m[1];
        $values = $m[2];
        // Split by "),("
        $rows = explode('),(', substr($values, 1, -1));
        $formatted = $prefix . "\n  (" . implode("),\n  (", $rows) . ");\n";
        return $formatted;
    }
    return $sql;
}

$tables = [
    'lesson_sections',
    'section_quizzes',
    'section_quiz_questions',
    'section_quiz_choices'
];

$out = "-- ============================================================\n";
$out .= "-- RESTORE LESSON SECTIONS & QUIZZES (RUN IN HOSTINGER PHPMYADMIN)\n";
$out .= "-- Database: u251839337_elearning\n";
$out .= "-- ============================================================\n\n";
$out .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

foreach ($tables as $t) {
    if (preg_match("/(CREATE TABLE `$t`[\s\S]*?\)\s*ENGINE=InnoDB[\s\S]*?;)/", $db, $m)) {
        $out .= "DROP TABLE IF EXISTS `$t`;\n" . $m[1] . "\n\n";
    }
    if (preg_match("/(INSERT INTO `$t` VALUES\s*[\s\S]*?;\r?\n)/", $db, $m)) {
        $out .= format_insert(trim($m[1])) . "\n\n";
    }
}

$out .= "-- Ensure progress tables exist\n";
$out .= "CREATE TABLE IF NOT EXISTS `student_section_progress` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `unlocked` tinyint(1) DEFAULT 0,
  `unlocked_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_entry` (`student_id`,`section_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;\n\n";

$out .= "CREATE TABLE IF NOT EXISTS `section_quiz_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `section_quiz_id` int(11) NOT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `total_questions` int(11) NOT NULL DEFAULT 0,
  `passed` tinyint(1) DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_attempt` (`student_id`,`section_quiz_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;\n\n";

$out .= "SET FOREIGN_KEY_CHECKS = 1;\n\n";
$out .= "-- Quick Verification:\n";
$out .= "SELECT 'lesson_sections' AS `table`, COUNT(*) AS `row_count` FROM `lesson_sections`\n";
$out .= "UNION ALL\n";
$out .= "SELECT 'section_quizzes', COUNT(*) FROM `section_quizzes`\n";
$out .= "UNION ALL\n";
$out .= "SELECT 'section_quiz_questions', COUNT(*) FROM `section_quiz_questions`\n";
$out .= "UNION ALL\n";
$out .= "SELECT 'section_quiz_choices', COUNT(*) FROM `section_quiz_choices`;\n";

file_put_contents('c:/xampp/htdocs/capstone/setup/restore_missing_lessons.sql', $out);
echo "SUCCESS: Wrote " . strlen($out) . " bytes\n";
