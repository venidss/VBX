-- Clean SQL Dump for Hostinger (u251839337_elearning)
-- Generated: 2026-09-08 18:32:58
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for `achievements`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `achievements`;
CREATE TABLE `achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fa-trophy',
  `points` int(11) DEFAULT 10,
  `criteria_type` varchar(50) DEFAULT NULL,
  `criteria_value` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `achievements`
INSERT INTO `achievements` (`id`, `title`, `description`, `icon`, `points`, `criteria_type`, `criteria_value`, `created_at`) VALUES ('1', 'First Steps', 'Enrolled in your first course', 'fa-graduation-cap', '50', 'enrollments_count', '1', '2026-08-12 21:11:39');
INSERT INTO `achievements` (`id`, `title`, `description`, `icon`, `points`, `criteria_type`, `criteria_value`, `created_at`) VALUES ('2', 'Course Collector', 'Enrolled in 3 courses', 'fa-book-open', '100', 'enrollments_count', '3', '2026-08-12 21:11:39');
INSERT INTO `achievements` (`id`, `title`, `description`, `icon`, `points`, `criteria_type`, `criteria_value`, `created_at`) VALUES ('3', 'Quiz Master', 'Completed your first quiz', 'fa-star', '50', 'quiz_completed_count', '1', '2026-08-12 21:11:39');
INSERT INTO `achievements` (`id`, `title`, `description`, `icon`, `points`, `criteria_type`, `criteria_value`, `created_at`) VALUES ('4', 'Dedicated Learner', 'Completed 5 quizzes', 'fa-certificate', '150', 'quiz_completed_count', '5', '2026-08-12 21:11:39');

-- --------------------------------------------------------
-- Table structure for `activities`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `activities`;
CREATE TABLE `activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `activities`
INSERT INTO `activities` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('1', '3', 'activity 1', 'create a time machine', '2025-05-31 23:19:23');
INSERT INTO `activities` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('2', '5', 'activity 1', 'make a time machine using python', '2025-06-01 00:24:40');
INSERT INTO `activities` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('3', '5', 'Activity 2', 'create a simple calculator in vb.net', '2025-06-01 23:46:27');
INSERT INTO `activities` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('4', '4', 'TEST 1', 'test', '2025-11-05 17:14:31');
INSERT INTO `activities` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('5', '8', 'Act 1', 'just do it', '2025-11-18 11:03:19');
INSERT INTO `activities` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('9', '21', 'test', 'test', '2026-08-23 19:09:36');

-- --------------------------------------------------------
-- Table structure for `activity_feedback`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `activity_feedback`;
CREATE TABLE `activity_feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `activity_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_feedback` (`student_id`,`activity_id`),
  KEY `idx_activity` (`activity_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_course` (`course_id`),
  CONSTRAINT `activity_feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_feedback_ibfk_2` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_feedback_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `activity_feedback`
INSERT INTO `activity_feedback` (`id`, `student_id`, `activity_id`, `course_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES ('1', '22', '5', '8', '5', 'test 123', '2025-11-18 23:03:08', '2025-11-18 23:03:08');

-- --------------------------------------------------------
-- Table structure for `activity_submissions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `activity_submissions`;
CREATE TABLE `activity_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submission_file` varchar(255) DEFAULT NULL,
  `submission_text` text DEFAULT NULL,
  `submission_date` datetime DEFAULT current_timestamp(),
  `grade` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `status` enum('submitted','graded','resubmit') DEFAULT 'submitted',
  PRIMARY KEY (`id`),
  KEY `activity_id` (`activity_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `activity_submissions_ibfk_1` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`),
  CONSTRAINT `activity_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `activity_submissions`
INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `submission_file`, `submission_text`, `submission_date`, `grade`, `feedback`, `status`) VALUES ('1', '2', '14', 'uploads/submissions/1748760203_683bf68b25172.pdf', 'print(\"hello World\"', '2025-06-01 14:46:37', '97.00', 'good job bert?', 'graded');
INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `submission_file`, `submission_text`, `submission_date`, `grade`, `feedback`, `status`) VALUES ('2', '2', '3', 'uploads/submissions/1748762446_683bff4edd6e9.jpg', 'test', '2025-09-18 01:54:58', '75.00', 'test??', 'graded');
INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `submission_file`, `submission_text`, `submission_date`, `grade`, `feedback`, `status`) VALUES ('3', '2', '21', 'uploads/submissions/1748823683_683cee83ec4ab.docx', 'Hoy yung mga barkada mo nambabato sa bahay namin!!', '2025-06-02 08:21:23', '100.00', 'Bat ganyan yan?? ulitin mo yan', 'graded');
INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `submission_file`, `submission_text`, `submission_date`, `grade`, `feedback`, `status`) VALUES ('4', '3', '14', 'uploads/submissions/1748827614_683cfdde21965.docx', 'test', '2025-06-02 09:26:54', '100.00', 'ge', 'graded');
INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `submission_file`, `submission_text`, `submission_date`, `grade`, `feedback`, `status`) VALUES ('5', '4', '22', '', 'test', '2025-11-05 17:15:05', '100.00', 'test', 'graded');
INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `submission_file`, `submission_text`, `submission_date`, `grade`, `feedback`, `status`) VALUES ('6', '5', '22', 'uploads/submissions/1770684285_698a7f7de91c7.pdf', 'test', '2026-06-10 16:27:50', '100.00', 'nice', 'graded');

-- --------------------------------------------------------
-- Table structure for `courses`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `code` varchar(10) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `courses`
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('1', '2', '', 'BDC015', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('2', '2', '', 'FD23EA', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('3', '12', 'science', '08096B', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('5', '13', 'VBX', '08E095', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('6', '13', 'luna', '847A09', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('8', '11', 'LUNA', '4A34E4', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('13', '8', 'dfghj', '945E5A', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('14', '8', 'ghjkl', 'AEA97A', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('15', '8', 'dfghj', '754E69', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('21', '11', 'TESTres', 'B5391B', '1');
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('22', '13', 'VBX_Luna', '75E87F', '1');
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('100', '26', 'Test', '2A9284', NULL);
INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`, `section_id`) VALUES ('102', '11', 'tesr', 'A31C60', '4');

-- --------------------------------------------------------
-- Table structure for `enrollments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `enrollments`;
CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_enrollment` (`course_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `enrollments`
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('1', '3', '3');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('5', '5', '3');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('4', '5', '14');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('6', '5', '21');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('12', '8', '15');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('8', '8', '22');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('9', '8', '23');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('13', '8', '24');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('11', '21', '3');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('10', '100', '27');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('14', '102', '30');
INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES ('15', '102', '31');

-- --------------------------------------------------------
-- Table structure for `leave_requests`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `leave_requests`;
CREATE TABLE `leave_requests` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `teacher_note` varchar(255) DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `leave_requests`
INSERT INTO `leave_requests` (`id`, `student_id`, `course_id`, `reason`, `status`, `teacher_note`, `requested_at`, `reviewed_at`) VALUES ('1', '3', '5', 'fdadadfad', 'approved', '', '2026-08-23 03:04:26', '2026-08-23 03:22:59');

-- --------------------------------------------------------
-- Table structure for `lecture_feedback`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lecture_feedback`;
CREATE TABLE `lecture_feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `lecture_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_feedback` (`student_id`,`lecture_id`),
  KEY `idx_lecture` (`lecture_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_course` (`course_id`),
  CONSTRAINT `lecture_feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lecture_feedback_ibfk_2` FOREIGN KEY (`lecture_id`) REFERENCES `lectures` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lecture_feedback_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `lecture_feedback`
INSERT INTO `lecture_feedback` (`id`, `student_id`, `lecture_id`, `course_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES ('3', '22', '9', '8', '4', 'sample', '2025-11-18 11:11:58', '2026-02-10 08:44:20');
INSERT INTO `lecture_feedback` (`id`, `student_id`, `lecture_id`, `course_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES ('4', '22', '10', '8', '4', 'test', '2026-02-09 20:17:48', '2026-02-09 20:17:48');

-- --------------------------------------------------------
-- Table structure for `lectures`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lectures`;
CREATE TABLE `lectures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `lectures`
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('1', '3', 'LECTURE 1', 'uploads/lectures/1748704363_smartwatch.pdf', '2025-05-31 23:12:43');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('2', '5', 'LECTURE 1', 'uploads/lectures/1748708660_LEC-4.pptx', '2025-06-01 00:24:20');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('3', '3', 'tesr', 'easdasdasfasfasf', '2025-09-18 00:59:11');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('9', '8', 'Programming', 'this is new', '2025-11-18 11:10:41');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('10', '8', 'Sample', 'uploads/lectures/1770639380_Lessons_2_and_3_VB.NET_Basic_Controls.pdf', '2026-02-09 20:16:20');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('11', '5', 'Conditional Statements', 'Lectures/Conditional-Statements.pdf', '2026-06-15 11:27:03');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('12', '5', 'Introduction to If...Then...Else', 'Lectures/_Introduction-to-If...Then...Else.pdf', '2026-06-15 11:27:03');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('13', '5', 'If-elseif-else', 'Lectures/If-elseif-else.pdf', '2026-06-15 11:27:03');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('14', '5', 'The Select Case Statement', 'Lectures/The-Select-Case-Statement.pdf', '2026-06-15 11:27:03');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('15', '8', 'Lesson 1', 'uploads/lectures/1787123604_PHFMD_HANDBOON_AMEE_2.pdf', '2026-08-19 15:13:24');
INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES ('16', '100', 'test', 'this sample activity', '2026-08-19 16:01:15');

-- --------------------------------------------------------
-- Table structure for `lesson_sections`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lesson_sections`;
CREATE TABLE `lesson_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `lesson_number` int(11) NOT NULL,
  `section_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content_text` text DEFAULT NULL,
  `pdf_path` varchar(500) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lesson` (`lesson_number`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `lesson_sections`
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('1', '1', '1', 'Section 1: Installing Visual Studio 2022', '<h3>Installing Visual Studio 2022 for VB.NET Development</h3>\r\n<p>Visual Studio 2022 is the recommended IDE for VB.NET programming. It provides a powerful integrated development environment that makes building Windows applications easy.</p>\r\n<h4>System Requirements</h4>\r\n<ul>\r\n<li>Windows 10 version 1903 or higher, or Windows 11</li>\r\n<li>At least 4 GB RAM (8 GB recommended)</li>\r\n<li>800 MB to 210 GB of disk space depending on features</li>\r\n</ul>\r\n<h4>Installation Steps</h4>\r\n<ol>\r\n<li>Go to <strong>visualstudio.microsoft.com</strong> and download the <em>Community Edition</em> (free).</li>\r\n<li>Run the installer and select the <strong>\".NET desktop development\"</strong> workload.</li>\r\n<li>Click Install. The process will take 15–30 minutes depending on your connection.</li>\r\n<li>Once installed, launch Visual Studio 2022 and sign in with a Microsoft account (optional).</li>\r\n</ol>\r\n<p>After installation you should see the Visual Studio start page where you can create or open projects.</p>', 'Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf', '1', '2026-06-10 22:17:37');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('2', '1', '2', 'Section 2: Getting Started with VB.NET Basics', '<h3>VB.NET Basics — Your First Program</h3>\r\n<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>\r\n<h4>Creating Your First Project</h4>\r\n<ol>\r\n<li>Open Visual Studio 2022.</li>\r\n<li>Click <strong>\"Create a new project\"</strong>.</li>\r\n<li>Search for <em>\"Windows Forms App\"</em> and select the <strong>VB</strong> version.</li>\r\n<li>Name your project (e.g., <em>HelloWorld</em>) and click <strong>Create</strong>.</li>\r\n</ol>\r\n<h4>The VB.NET IDE Layout</h4>\r\n<ul>\r\n<li><strong>Toolbox</strong> – drag controls (buttons, textboxes) onto your form.</li>\r\n<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor.</li>\r\n<li><strong>Solution Explorer</strong> – view project files.</li>\r\n<li><strong>Code Editor</strong> – write your VB.NET code (double-click a control to open).</li>\r\n</ul>\r\n<h4>Basic Button Code Example</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px\">\r\nPrivate Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click\r\n    MessageBox.Show(\"Hello, World!\")\r\nEnd Sub\r\n</pre>\r\n<p>Run the project with <strong>F5</strong> and click the button to see your first message box!</p>', 'Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf', '2', '2026-06-10 22:17:37');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('3', '2', '1', 'Section 1: Introduction to VB.NET and the IDE', '<h3>Visual Basic .NET — Language Overview</h3>\r\n<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>\r\n<h4>Key Features of VB.NET</h4>\r\n<ul>\r\n<li><strong>Object-Oriented</strong> — supports classes, inheritance, and encapsulation.</li>\r\n<li><strong>Event-Driven</strong> — code runs in response to user actions (clicks, key presses).</li>\r\n<li><strong>Easy Syntax</strong> — English-like syntax makes it beginner-friendly.</li>\r\n<li><strong>Integrated with .NET</strong> — access to thousands of .NET libraries.</li>\r\n</ul>\r\n<h4>The Visual Studio 2022 IDE Layout</h4>\r\n<ul>\r\n<li><strong>Toolbox</strong> – drag controls (buttons, textboxes, labels) onto your form.</li>\r\n<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor for controls.</li>\r\n<li><strong>Solution Explorer</strong> – view and manage all project files.</li>\r\n<li><strong>Form Designer</strong> – visual design surface for building your UI.</li>\r\n<li><strong>Code Editor</strong> – write your VB.NET logic (double-click a control to open).</li>\r\n</ul>\r\n<h4>Creating a New Project</h4>\r\n<ol>\r\n<li>Open Visual Studio 2022 and click <strong>Create a new project</strong>.</li>\r\n<li>Search for <em>Windows Forms App</em> and select the <strong>VB</strong> (.NET) version.</li>\r\n<li>Name your project and click <strong>Create</strong>.</li>\r\n<li>The IDE opens with a blank Form1 ready to design.</li>\r\n</ol>', 'Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf', '1', '2026-06-14 12:23:23');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('4', '2', '2', 'Section 2: Basic Controls and Their Properties', '<h3>Basic Controls in VB.NET</h3>\r\n<p>Controls are the building blocks of a VB.NET Windows Forms application. You drag them from the <strong>Toolbox</strong> onto your form and customize them via the <strong>Properties Window</strong>.</p>\r\n<h4>Common Controls</h4>\r\n<ul>\r\n<li><strong>Button</strong> – triggers an action when clicked. Key property: <code>Text</code>.</li>\r\n<li><strong>TextBox</strong> – allows users to enter or display text. Key property: <code>Text</code>.</li>\r\n<li><strong>Label</strong> – displays read-only text on the form. Key property: <code>Text</code>.</li>\r\n<li><strong>CheckBox</strong> – a toggle option (checked/unchecked). Key property: <code>Checked</code>.</li>\r\n<li><strong>RadioButton</strong> – lets users pick one option from a group. Key property: <code>Checked</code>.</li>\r\n<li><strong>PictureBox</strong> – displays an image. Key properties: <code>Image</code>, <code>SizeMode</code>.</li>\r\n<li><strong>Timer</strong> – fires events at regular intervals. Key property: <code>Interval</code> (milliseconds).</li>\r\n<li><strong>DateTimePicker</strong> – lets users select a date/time. Key property: <code>Value</code>.</li>\r\n</ul>\r\n<h4>Handling Events</h4>\r\n<p>Double-click any control in the designer to auto-generate its event handler. Example for a Button:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nPrivate Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click\r\n    MessageBox.Show(\"Hello, World!\")\r\nEnd Sub\r\n</pre>\r\n<h4>Key Properties Common to All Controls</h4>\r\n<ul>\r\n<li><code>Name</code> – the variable name used in code.</li>\r\n<li><code>Text</code> – the visible text label.</li>\r\n<li><code>Visible</code> – show or hide the control.</li>\r\n<li><code>Enabled</code> – allow or prevent user interaction.</li>\r\n<li><code>BackColor / ForeColor</code> – background and text color.</li>\r\n<li><code>Font</code> – font style and size.</li>\r\n</ul>', 'Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf', '2', '2026-06-14 12:23:23');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('5', '3', '1', 'Section 1: Variable and Constant Declaration', '<h3>Lesson 4: Variable and Constant Declaration</h3>\r\n<p>Variables and constants are essentially \"containers\" for storing data values. In VB.NET, they must be declared before they can be used.</p>\r\n\r\n<h4>Data Types in VB.NET</h4>\r\n<ul>\r\n<li><strong>Integer</strong> – whole numbers (e.g., 10, -5).</li>\r\n<li><strong>Double / Decimal</strong> – numbers with decimals (e.g., 19.99).</li>\r\n<li><strong>String</strong> – text enclosed in double quotes (e.g., \"Hello\").</li>\r\n<li><strong>Boolean</strong> – True or False values.</li>\r\n<li><strong>Char</strong> – a single character (e.g., \"A\").</li>\r\n</ul>\r\n\r\n<h4>Declaring Variables</h4>\r\n<p>Use the <code>Dim</code> keyword to declare a variable whose user-facing value can change during execution.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim age As Integer = 25\r\nDim name As String = \"John Doe\"\r\n</pre>\r\n\r\n<h4>Declaring Constants</h4>\r\n<p>Use the <code>Const</code> keyword to declare a value that cannot be changed once the program is running.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nConst PI As Double = 3.14159\r\nConst VAT_RATE As Decimal = 0.12\r\n</pre>\r\n\r\n<h4>Naming Rules</h4>\r\n<ul>\r\n<li>Must begin with a letter or underscore.</li>\r\n<li>Cannot contain spaces or special characters like @, #, %.</li>\r\n<li>Cannot be a reserved keyword (like Dim, Sub, Integer).</li>\r\n</ul>', 'Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf', '1', '2026-06-14 12:35:01');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('6', '3', '2', 'Section 2: Operators and Data Formats', '<h3>Lesson 5: Visual Basic Operators and Data Formats</h3>\r\n<p>Operators are symbols used to perform operations on variables and values.</p>\r\n\r\n<h4>Arithmetic Operators</h4>\r\n<ul>\r\n<li><strong>+</strong> (Addition)</li>\r\n<li><strong>-</strong> (Subtraction)</li>\r\n<li><strong>*</strong> (Multiplication)</li>\r\n<li><strong>/</strong> (Division)</li>\r\n<li><strong>Mod</strong> (Modulo / Remainder)</li>\r\n<li><strong>^</strong> (Exponentiation)</li>\r\n</ul>\r\n\r\n<h4>Assignment Operators</h4>\r\n<p>Used to assign values to variables, often combined with arithmetic.</p>\r\n<ul>\r\n<li><strong>=</strong> (Assign)</li>\r\n<li><strong>+=</strong> (Add and assign, e.g., <code>x += 5</code> is same as <code>x = x + 5</code>)</li>\r\n<li><strong>-=</strong> (Subtract and assign)</li>\r\n</ul>\r\n\r\n<h4>Relational & Logical Operators</h4>\r\n<ul>\r\n<li><strong>Relational:</strong> <code>=</code> (Equal), <code>&lt;&gt;</code> (Not Equal), <code>&gt;</code>, <code>&lt;</code>, <code>&gt;=</code>, <code>&lt;=</code></li>\r\n<li><strong>Logical:</strong> <code>And</code>, <code>Or</code>, <code>Not</code>, <code>AndAlso</code>, <code>OrElse</code></li>\r\n</ul>\r\n\r\n<h4>Data Formatting</h4>\r\n<p>You can format numbers as currencies, percentages, or customize date displays using the <code>.ToString()</code> method or built-in functions like <code>FormatCurrency()</code>.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim price As Decimal = 1500\r\nMessageBox.Show(FormatCurrency(price)) \' Displays: $1,500.00\r\n</pre>', 'Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf', '2', '2026-06-14 12:35:01');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('7', '3', '3', 'Section 3: Exception Handling', '<h3>Lesson 6: Exception Handling</h3>\r\n<p>Exception handling ensures your program doesn\'t crash when it encounters an unexpected error (like dividing by zero or entering text instead of a number).</p>\r\n\r\n<h4>The Try...Catch Block</h4>\r\n<p>The standard way to handle errors in VB.NET is using a Try...Catch structure.</p>\r\n\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nTry\r\n    \' Code that might cause an error\r\n    Dim result As Integer = 10 / 0\r\nCatch ex As Exception\r\n    \' Code that runs if an error occurs\r\n    MessageBox.Show(\"An error occurred: \" & ex.Message)\r\nFinally\r\n    \' Code that always runs (optional)\r\nEnd Try\r\n</pre>\r\n\r\n<h4>Using MessageBox for Alerts</h4>\r\n<p>The <code>MessageBox.Show()</code> method is effectively used within Catch blocks to inform the user what went wrong without breaking the application flow.</p>', 'Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf', '3', '2026-06-14 12:35:01');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('8', '4', '1', 'Section 1: Relational & Logical Operators', '<h3>Lesson 7: Relational Operators and Logical Operators</h3>\r\n<p>Decision making is a crucial aspect of programming. Before jumping into \"If Statements\", we must fully understand the operators used to compare values and evaluate logic.</p>\r\n\r\n<h4>Relational (Comparison) Operators</h4>\r\n<p>These operators compare two values and result in either <b>True</b> or <b>False</b>.</p>\r\n<ul>\r\n<li><strong>=</strong> : Equal to</li>\r\n<li><strong>&lt;&gt;</strong> : Not equal to</li>\r\n<li><strong>&gt;</strong> : Greater than</li>\r\n<li><strong>&lt;</strong> : Less than</li>\r\n<li><strong>&gt;=</strong> : Greater than or equal to</li>\r\n<li><strong>&lt;=</strong> : Less than or equal to</li>\r\n</ul>\r\n\r\n<h4>Logical Operators</h4>\r\n<p>These operators let you combine multiple conditions.</p>\r\n<ul>\r\n<li><strong>And</strong> : True only if ALL conditions are true.</li>\r\n<li><strong>Or</strong> : True if AT LEAST ONE condition is true.</li>\r\n<li><strong>Not</strong> : Reverses the logical state (True becomes False).</li>\r\n<li><strong>AndAlso</strong> : Short-circuiting version of And (stops checking if the first condition is false).</li>\r\n<li><strong>OrElse</strong> : Short-circuiting version of Or.</li>\r\n</ul>', 'Lectures/Conditional-Statements.pdf', '1', '2026-06-15 11:38:47');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('9', '4', '2', 'Section 2: The If Statement', '<h3>Lesson 8: The If Statement</h3>\r\n<p>The <code>If</code> condition evaluates an expression. If the expression is true, it executes the code block inside it. If it is false, it skips the code block.</p>\r\n\r\n<h4>Simple If Statement</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf grade >= 75 Then\r\n    MessageBox.Show(\"You passed!\")\r\nEnd If\r\n</pre>\r\n\r\n<h4>If...Else Statement</h4>\r\n<p>Provides a two-way branch. If the condition is true, block 1 executes. Otherwise, block 2 executes.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf age >= 18 Then\r\n    MessageBox.Show(\"You are an adult.\")\r\nElse\r\n    MessageBox.Show(\"You are a minor.\")\r\nEnd If\r\n</pre>', 'Lectures/_Introduction-to-If...Then...Else.pdf', '2', '2026-06-15 11:38:47');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('10', '4', '3', 'Section 3: If...ElseIf...Else Statement', '<h3>If...ElseIf...Else Statement</h3>\r\n<p>When you have multiple, distinct conditions to check, the <code>If...ElseIf...Else</code> ladder is the perfect tool.</p>\r\n\r\n<h4>Structure</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf grade >= 90 Then\r\n    MessageBox.Show(\"Excellent!\")\r\nElseIf grade >= 80 Then\r\n    MessageBox.Show(\"Good!\")\r\nElseIf grade >= 75 Then\r\n    MessageBox.Show(\"Passed!\")\r\nElse\r\n    MessageBox.Show(\"Failed.\")\r\nEnd If\r\n</pre>\r\n\r\n<p>The program checks conditions from top to bottom. The first True condition it finds will be executed, and the rest will be completely ignored, even if subsequent conditions are also True.</p>', 'Lectures/If-elseif-else.pdf', '3', '2026-06-15 11:38:47');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('11', '4', '4', 'Section 4: The Select Case Statement', '<h3>The Select Case Statement</h3>\r\n<p>When you need to test a single variable against many different possible exact values, `Select Case` is often cleaner and easier to read than a massive chain of `ElseIf` statements.</p>\r\n\r\n<h4>Structure</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nSelect Case fruitNumber\r\n    Case 1\r\n        MessageBox.Show(\"Apple\")\r\n    Case 2\r\n        MessageBox.Show(\"Banana\")\r\n    Case 3\r\n        MessageBox.Show(\"Orange\")\r\n    Case Else\r\n        MessageBox.Show(\"Unknown fruit\")\r\nEnd Select\r\n</pre>\r\n\r\n<p>You can also check ranges or lists of items:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nSelect Case age\r\n    Case 0 To 12\r\n        MessageBox.Show(\"Child\")\r\n    Case 13, 14, 15, 16, 17, 18, 19\r\n        MessageBox.Show(\"Teenager\")\r\n    Case Is > 19\r\n        MessageBox.Show(\"Adult\")\r\nEnd Select\r\n</pre>', 'Lectures/The-Select-Case-Statement.pdf', '4', '2026-06-15 11:38:47');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('12', '5', '1', 'Section 1: Introduction to Arrays', '<h3>Lesson 11: Introduction to Arrays</h3>\r\n<p>An array is a collection of variables of the same type, referenced by a common name. Arrays allow you to store multiple items under one variable name, reducing the need to declare dozens of individual variables.</p>\r\n\r\n<h4>Declaring Arrays</h4>\r\n<p>To declare an array in VB.NET, specify the array name, index limits, and data type:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim scores(4) As Integer\r\n</pre>\r\n<p>This declares an array of 5 elements, because indexing starts at <b>0</b>. The indexes are 0, 1, 2, 3, and 4.</p>\r\n\r\n<h4>Assigning and Accessing Values</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nscores(0) = 90\r\nscores(1) = 85\r\nDim firstScore As Integer = scores(0)\r\n</pre>', 'Lectures/2D-Arrays.pdf', '1', '2026-07-31 15:24:23');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('13', '5', '2', 'Section 2: 2D Arrays — Detailed Lesson', '<h3>Lesson 12: 2D Arrays</h3>\r\n<p>A two-dimensional (2D) array represents a table of values consisting of rows and columns. In VB.NET, you specify both row and column boundaries during declaration.</p>\r\n\r\n<h4>Declaring 2D Arrays</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim matrix(2, 3) As Integer\r\n</pre>\r\n<p>This declares a matrix with 3 rows (indices 0 to 2) and 4 columns (indices 0 to 3), for a total of 12 elements.</p>\r\n\r\n<h4>Accessing 2D Array Fields</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nmatrix(0, 0) = 10\r\nmatrix(1, 2) = 25\r\nDim val As Integer = matrix(1, 2)\r\n</pre>', 'Lectures/2D-Lesson-VBEx.pdf', '2', '2026-07-31 15:24:23');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('14', '5', '3', 'Section 3: Static vs. Dynamic Arrays', '<h3>Lesson 13: Static vs. Dynamic Arrays</h3>\r\n<p>In VB.NET, arrays can either be static (fixed-size) or dynamic (resizable at runtime).</p>\r\n\r\n<h4>Dynamic Arrays</h4>\r\n<p>If you don\'t specify the size during declaration, the array is dynamic:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim students() As String\r\n</pre>\r\n\r\n<h4>ReDim Statement</h4>\r\n<p>Use the <code>ReDim</code> statement to allocate number of elements at runtime:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nReDim students(9) \' Resize to 10 elements\r\n</pre>\r\n<p><strong>Note:</strong> Calling ReDim clears all existing values in the array! To preserve existing data, use the <code>Preserve</code> keyword:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nReDim Preserve students(14)\r\n</pre>', 'Lectures/Static-vs.-Dynamic-Lesson-VBEx.pdf', '3', '2026-07-31 15:24:24');
INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES ('15', '5', '4', 'Section 4: ListBox with Arrays', '<h3>Lesson 14: ListBox with Arrays</h3>\r\n<p>A ListBox control is used to display a list of items to the user. Combining ListBox controls with arrays is a powerful way to list and manage collections of values.</p>\r\n\r\n<h4>Adding Array Items to a ListBox</h4>\r\n<p>Loop through the array and add elements to the ListBox <code>Items</code> collection:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim fruits() As String = {\"Apple\", \"Banana\", \"Orange\"}\r\nFor i As Integer = 0 To fruits.Length - 1\r\n    ListBox1.Items.Add(fruits(i))\r\nNext\r\n</pre>\r\n\r\n<h4>Clearing ListBox Items</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nListBox1.Items.Clear()\r\n</pre>', 'Lectures/Listbox-lesson_vbex.pdf', '4', '2026-07-31 15:24:24');

-- --------------------------------------------------------
-- Table structure for `quiz_attempt_answers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `quiz_attempt_answers`;
CREATE TABLE `quiz_attempt_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `attempt_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `student_answer` text DEFAULT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `correct_answer` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attempt` (`attempt_id`),
  KEY `idx_question` (`question_id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `quiz_attempt_answers`
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('1', '1', '1', 'A', '1', 'a');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('2', '3', '2', 'A', '1', 'bert');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('3', '3', '3', 'C', '1', 'asibor');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('4', '4', '4', 'D', '1', 'magelan');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('5', '4', '5', 'A', '1', 'bert');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('6', '4', '6', 'C', '1', '2');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('7', '5', '7', 'A', '1', 'Visual Basic');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('8', '6', '8', 'B', '1', 'bert');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('9', '6', '9', 'VENIDA', '1', 'VENIDA');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('10', '7', '10', 'What', '1', 'What');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('11', '8', '11', '(Incorrect Answer)', '0', 'What');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('12', '9', '12', '(Incorrect Answer)', '0', 'When');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('13', '10', '13', 'B', '1', 'b');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('14', '11', '14', 'C', '1', 'tama');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('15', '11', '15', 'A', '1', 'tana');
INSERT INTO `quiz_attempt_answers` (`id`, `attempt_id`, `question_id`, `student_answer`, `is_correct`, `correct_answer`) VALUES ('16', '12', '16', 'venida', '1', 'venida');

-- --------------------------------------------------------
-- Table structure for `quiz_attempts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `quiz_attempts`;
CREATE TABLE `quiz_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` int(11) NOT NULL,
  `total_questions` int(11) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attempt` (`student_id`,`quiz_id`),
  KEY `quiz_id` (`quiz_id`),
  CONSTRAINT `quiz_attempts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `quiz_attempts_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `quiz_attempts`
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('1', '3', '1', '1', '1', '2025-05-31 23:47:59');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('2', '14', '2', '1', '2', '2025-06-01 00:29:04');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('3', '3', '2', '2', '2', '2025-06-01 15:20:29');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('4', '14', '3', '3', '3', '2025-06-02 00:14:52');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('5', '14', '4', '1', '1', '2025-06-02 09:31:34');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('6', '22', '8', '2', '2', '2025-11-17 16:30:25');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('7', '22', '9', '1', '1', '2025-11-18 11:06:29');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('8', '22', '10', '0', '1', '2025-11-18 11:09:05');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('9', '22', '11', '0', '1', '2025-11-18 11:09:20');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('10', '22', '12', '1', '1', '2026-02-01 19:40:56');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('11', '22', '13', '2', '2', '2026-02-01 19:44:36');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('12', '22', '14', '1', '1', '2026-08-22 12:42:03');
INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES ('15', '3', '18', '2', '2', '2026-08-23 19:08:30');

-- --------------------------------------------------------
-- Table structure for `quiz_choices`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `quiz_choices`;
CREATE TABLE `quiz_choices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `choice_text` text NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `quiz_choices`
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('1', '1', 'a', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('2', '1', 'b', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('3', '1', 'c', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('4', '1', 'd', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('5', '2', 'bert', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('6', '2', 'jester', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('7', '2', 'asibor', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('8', '2', 'joanna', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('9', '3', 'bert', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('10', '3', 'jester', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('11', '3', 'asibor', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('12', '3', 'joanna', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('21', '4', 'asibor', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('22', '4', 'vincent', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('23', '4', 'mark', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('24', '4', 'magelan', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('25', '5', 'bert', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('26', '5', 'jester', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('27', '5', 'joanna', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('28', '5', 'asibor', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('29', '6', '3', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('30', '6', '535', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('31', '6', '2', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('32', '6', '93', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('33', '7', 'Visual Basic', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('34', '7', 'Visual Back', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('35', '7', 'Visual Barrier', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('36', '7', 'Visual Barricade', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('37', '8', 'bert', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('38', '8', 'bert', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('39', '8', 'sac', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('40', '8', 'dsad', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('41', '9', 'VENIDA', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('42', '10', 'What', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('43', '11', 'What', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('44', '11', 'How', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('45', '11', 'Why', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('46', '11', 'When', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('47', '12', 'When', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('48', '13', 'a', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('49', '13', 'b', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('50', '13', 'c', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('51', '13', 'd', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('52', '14', 'q', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('53', '14', 'a', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('54', '14', 'tama', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('55', '14', 'fa', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('56', '15', 'tana', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('57', '15', 'faf', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('58', '15', 'ag', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('59', '15', 'vcv', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('60', '16', 'venida', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('62', '19', '1', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('63', '19', '2', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('64', '19', '3', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('65', '19', '4', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('66', '20', '1', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('67', '20', '2', '1');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('68', '20', '3', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('69', '20', '4', '0');
INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('70', '21', 'venida', '1');

-- --------------------------------------------------------
-- Table structure for `quiz_questions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `quiz_questions`;
CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` varchar(20) DEFAULT 'multiple',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `quiz_questions`
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('1', '1', 'test', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('2', '2', 'sino ang gumawa nito?', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('3', '2', 'sino ang kupal dito?', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('4', '3', 'sino pumatay kay lapu-lapu', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('5', '3', 'sino ang pogi', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('6', '3', 'what is 1+1', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('7', '4', 'What\'s VB?', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('8', '8', 'Test1', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('9', '8', 'bert', 'identification');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('10', '9', 'What is?', 'identification');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('11', '10', 'What is?', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('12', '11', 'When is?', 'identification');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('13', '12', 'pogi', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('14', '13', 'Test 1', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('15', '13', 'test3', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('16', '14', 'test 124', 'identification');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('19', '18', '1', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('20', '18', '2', 'multiple');
INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES ('21', '19', 'sample 1', 'identification');

-- --------------------------------------------------------
-- Table structure for `quizzes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `quizzes`;
CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `quizzes`
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('1', '3', 'quiz 1', NULL, '2025-05-31 23:31:11');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('2', '5', 'quiz 1', NULL, '2025-06-01 00:28:24');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('3', '5', 'Quiz 2', NULL, '2025-06-01 23:44:40');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('4', '5', 'Q3', NULL, '2025-06-02 09:30:55');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('8', '4', 'Q3', NULL, '2025-11-17 16:27:38');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('9', '8', 'Q1', NULL, '2025-11-18 11:05:56');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('10', '8', 'Q2', NULL, '2025-11-18 11:07:02');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('11', '8', 'Q3', NULL, '2025-11-18 11:07:28');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('12', '8', 'QUIZ 4', NULL, '2025-11-19 23:21:59');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('13', '8', 'TEST', NULL, '2026-02-01 19:43:57');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('14', '8', 'test quiz', NULL, '2026-08-22 12:40:21');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('18', '21', '12', NULL, '2026-08-23 19:07:55');
INSERT INTO `quizzes` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES ('19', '21', 'sample', 'testing 123', '2026-08-24 14:09:58');

-- --------------------------------------------------------
-- Table structure for `section_quiz_attempts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `section_quiz_attempts`;
CREATE TABLE `section_quiz_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `section_quiz_id` int(11) NOT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `total_questions` int(11) NOT NULL DEFAULT 0,
  `passed` tinyint(1) DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_attempt` (`student_id`,`section_quiz_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `section_quiz_attempts`
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('1', '3', '1', '3', '3', '1', '2026-06-10 22:41:27');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('2', '3', '2', '2', '3', '1', '2026-06-10 22:57:08');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('3', '3', '3', '2', '3', '1', '2026-06-14 12:26:31');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('4', '3', '4', '2', '3', '1', '2026-06-14 12:27:47');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('5', '3', '5', '2', '3', '1', '2026-06-14 12:39:42');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('6', '3', '8', '2', '3', '1', '2026-06-15 15:38:56');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('7', '3', '6', '2', '3', '1', '2026-07-27 19:30:57');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('8', '3', '7', '3', '3', '1', '2026-07-27 19:32:44');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('9', '3', '9', '3', '3', '1', '2026-07-27 19:35:09');
INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES ('10', '3', '12', '3', '3', '1', '2026-07-31 15:32:39');

-- --------------------------------------------------------
-- Table structure for `section_quiz_choices`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `section_quiz_choices`;
CREATE TABLE `section_quiz_choices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `choice_text` varchar(500) NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `question_id` (`question_id`),
  CONSTRAINT `section_quiz_choices_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `section_quiz_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=145 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `section_quiz_choices`
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('1', '1', '.NET desktop development', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('2', '1', 'ASP.NET and web development', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('3', '1', 'Mobile development', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('4', '1', 'Game development with Unity', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('5', '2', 'Windows 7', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('6', '2', 'Windows 8.1', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('7', '2', 'Windows 10 version 1903', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('8', '2', 'Windows XP', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('9', '3', 'True', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('10', '3', 'False', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('11', '3', 'Only for students', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('12', '3', 'Only in trial mode', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('13', '4', 'Internal Development Engine', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('14', '4', 'Integrated Development Environment', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('15', '4', 'Internet Design Extension', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('16', '4', 'Interface Design Editor', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('17', '5', 'Solution Explorer', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('18', '5', 'Properties Window', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('19', '5', 'Toolbox', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('20', '5', 'Output Window', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('21', '6', 'F5', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('22', '7', 'Visual Browser .NET', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('23', '7', 'Visual Basic .NET', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('24', '7', 'Visual Build .NET', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('25', '7', 'Virtual Basic .NET', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('26', '8', 'Properties Window', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('27', '8', 'Solution Explorer', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('28', '8', 'Toolbox', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('29', '8', 'Output Window', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('30', '9', 'Code Editor', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('31', '9', 'Form Designer', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('32', '9', 'Class View', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('33', '9', 'Server Explorer', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('34', '10', 'Label', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('35', '10', 'Button', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('36', '10', 'TextBox', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('37', '10', 'PictureBox', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('38', '11', 'ImageBox', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('39', '11', 'PictureBox', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('40', '11', 'PhotoBox', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('41', '11', 'DrawBox', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('42', '12', 'Interval', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('43', '13', 'Const', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('44', '13', 'Dim', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('45', '13', 'Var', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('46', '13', 'Let', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('47', '14', 'Integer', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('48', '14', 'Boolean', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('49', '14', 'String', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('50', '14', 'Double', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('51', '15', 'Const', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('52', '16', '*', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('53', '16', '^', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('54', '16', '**', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('55', '16', 'Exp', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('56', '17', '=', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('57', '17', '+', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('58', '17', 'And', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('59', '17', '<>', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('60', '18', 'FormatCurrency', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('61', '19', 'Try', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('62', '19', 'Catch', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('63', '19', 'When', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('64', '19', 'Finally', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('65', '20', 'Try', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('66', '20', 'Catch', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('67', '20', 'Finally', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('68', '20', 'If', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('69', '21', 'MessageBox.Show', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('70', '22', '!=', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('71', '22', '<>', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('72', '22', '!==', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('73', '22', 'NOT_EQ', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('74', '23', 'Or', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('75', '23', 'AndAlso', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('76', '23', 'And', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('77', '23', 'Not', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('78', '24', 'OrElse', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('79', '25', 'If...Else', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('80', '25', 'If', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('81', '25', 'Select Case', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('82', '25', 'For...Next', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('83', '26', 'End If', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('84', '27', 'It crashes', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('85', '27', 'It skips the block', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('86', '27', 'It runs anyway', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('87', '27', 'It prompts the user', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('88', '28', 'ElseIf', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('89', '29', 'Yes', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('90', '29', 'No', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('91', '29', 'Depends on the compiler', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('92', '29', 'Only if it is also True', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('93', '30', 'If', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('94', '30', 'ElseIf', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('95', '30', 'Else', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('96', '30', 'End If', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('97', '31', 'End Select', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('98', '32', 'Case 0 To 10', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('99', '32', 'Case 0-10', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('100', '32', 'Case Range(0,10)', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('101', '32', 'Case In 0...10', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('102', '33', 'Otherwise', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('103', '33', 'Case Else', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('104', '33', 'Default', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('105', '33', 'None', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('106', '34', '0', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('107', '34', '1', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('108', '34', '-1', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('109', '34', 'Any number', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('110', '35', 'Create', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('111', '35', 'Dim', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('112', '35', 'Array', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('113', '35', 'Define', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('114', '36', 'Length', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('115', '37', 'Dim arr(2, 3) As Integer', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('116', '37', 'Dim arr(3, 4) As Integer', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('117', '37', 'Dim arr[3][4] As Integer', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('118', '37', 'Dim arr(3; 4) As Integer', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('119', '38', 'Row-index', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('120', '38', 'Column-index', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('121', '38', 'Value', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('122', '38', 'Length', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('123', '39', 'Nested loops', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('124', '40', 'ReDim', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('125', '40', 'Resize', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('126', '40', 'pres', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('127', '40', 'Dim', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('128', '41', 'Preserve', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('129', '41', 'Keep', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('130', '41', 'Save', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('131', '41', 'Hold', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('132', '42', 'Yes', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('133', '42', 'No', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('134', '42', 'Only if the array is empty', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('135', '42', 'Only for 1D arrays', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('136', '43', 'Items', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('137', '43', 'List', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('138', '43', 'Text', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('139', '43', 'Values', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('140', '44', 'Clear', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('141', '45', 'SelectedIndex', '1');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('142', '45', 'SelectedItem', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('143', '45', 'ItemIndex', '0');
INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES ('144', '45', 'SelectedIndexes', '0');

-- --------------------------------------------------------
-- Table structure for `section_quiz_questions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `section_quiz_questions`;
CREATE TABLE `section_quiz_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple','identification') DEFAULT 'multiple',
  PRIMARY KEY (`id`),
  KEY `section_quiz_id` (`section_quiz_id`),
  CONSTRAINT `section_quiz_questions_ibfk_1` FOREIGN KEY (`section_quiz_id`) REFERENCES `section_quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `section_quiz_questions`
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('1', '1', 'Which workload should be selected when installing VS 2022 for VB.NET?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('2', '1', 'What is the minimum Windows version required to run Visual Studio 2022?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('3', '1', 'Visual Studio 2022 Community Edition is free to download.', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('4', '2', 'What does IDE stand for?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('5', '2', 'Which panel in VS 2022 allows you to drag controls onto a form?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('6', '2', 'What keyboard shortcut runs (starts) a VB.NET project in Visual Studio?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('7', '3', 'What does VB.NET stand for?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('8', '3', 'Which window in Visual Studio allows you to drag controls onto a form?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('9', '3', 'What is the name of the visual surface where you design your form in Visual Studio?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('10', '4', 'Which control allows a user to enter text in a VB.NET form?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('11', '4', 'Which control is used to display an image in VB.NET?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('12', '4', 'What property of a Timer control sets how often its event fires (in milliseconds)?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('13', '5', 'Which keyword is used to declare a variable whose value can change?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('14', '5', 'Which data type is best for storing text like a name?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('15', '5', 'Which keyword is used to declare a value that cannot be changed?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('16', '6', 'What operator is used for Exponentiation in VB.NET?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('17', '6', 'Which is a Logical operator?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('18', '6', 'What function can format a number as currency?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('19', '7', 'Which block contains the code that might cause an error?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('20', '7', 'Which block runs if an error actually occurs?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('21', '7', 'What method is commonly used to inform the user of an error in Windows Forms?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('22', '8', 'What operator does VB.NET use for \"Not Equal to\"?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('23', '8', 'Which logical operator requires ALL conditions to be True?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('24', '8', 'What is the short-circuiting version of Or?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('25', '9', 'What represents the two-way decision making structure?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('26', '9', 'What keyword ends an If block?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('27', '9', 'Which block runs if the condition in a simple If is False and there is no Else block?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('28', '10', 'What keyword is used to chain multiple conditions after an initial If?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('29', '10', 'If the first condition is True, will the next ElseIf condition be checked in VB.NET?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('30', '10', 'In an If...ElseIf...Else ladder, which block acts as the fallback if all conditions fail?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('31', '11', 'What keyword ends a Select Case structure?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('32', '11', 'Which of these allows you to check a range of numbers in a Select Case?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('33', '11', 'What acts as the final fallback in a Select Case (similar to Else)?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('34', '12', 'What is the default first index (lower bound) of an array in VB.NET?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('35', '12', 'Which keyword is used to declare an array in VB.NET?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('36', '12', 'What property returns the total number of elements in an array?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('37', '13', 'Which declaration establishes a 2D array with 3 rows and 4 columns?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('38', '13', 'What does the first index represent in an access like arr(x, y)?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('39', '13', 'What control structure is typically nested to traverse all elements of a 2D array?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('40', '14', 'Which statement is used to allocate space or resize a dynamic array at runtime?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('41', '14', 'What keyword must be specified with ReDim to keep the existing values of the array?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('42', '14', 'Can the number of dimensions of an array be changed using ReDim?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('43', '15', 'Which ListBox property returns the collection of items to which you can add elements?', 'multiple');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('44', '15', 'What method removes all elements from a ListBox?', 'identification');
INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES ('45', '15', 'Which property returns the index of the currently selected element in a ListBox?', 'multiple');

-- --------------------------------------------------------
-- Table structure for `section_quizzes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `section_quizzes`;
CREATE TABLE `section_quizzes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `pass_score` int(11) DEFAULT 60,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `section_id` (`section_id`),
  CONSTRAINT `section_quizzes_ibfk_1` FOREIGN KEY (`section_id`) REFERENCES `lesson_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `section_quizzes`
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('1', '1', 'Section 1 Quiz: Installing Visual Studio', '60', '2026-06-10 22:17:37');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('2', '2', 'Section 2 Quiz: VB.NET Basics', '60', '2026-06-10 22:17:37');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('3', '3', 'Quiz: VB.NET Environment and IDE', '60', '2026-06-14 12:23:23');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('4', '4', 'Quiz: Basic Controls in VB.NET', '60', '2026-06-14 12:23:23');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('5', '5', 'Quiz: Variables and Constants', '60', '2026-06-14 12:35:01');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('6', '6', 'Quiz: Operators and Formats', '60', '2026-06-14 12:35:01');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('7', '7', 'Quiz: Exception Handling', '60', '2026-06-14 12:35:01');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('8', '8', 'Quiz: Operators', '60', '2026-06-15 11:38:47');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('9', '9', 'Quiz: If Statements', '60', '2026-06-15 11:38:47');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('10', '10', 'Quiz: ElseIf Ladders', '60', '2026-06-15 11:38:47');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('11', '11', 'Quiz: Select Case', '60', '2026-06-15 11:38:47');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('12', '12', 'Quiz: Introduction to Arrays', '60', '2026-07-31 15:24:24');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('13', '13', 'Quiz: 2D Arrays', '60', '2026-07-31 15:24:24');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('14', '14', 'Quiz: Static vs. Dynamic Arrays', '60', '2026-07-31 15:24:24');
INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES ('15', '15', 'Quiz: ListBox with Arrays', '60', '2026-07-31 15:24:24');

-- --------------------------------------------------------
-- Table structure for `sections`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `sections`;
CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `sections`
INSERT INTO `sections` (`id`, `name`, `created_at`) VALUES ('1', 'Luna', '2026-08-23 02:42:09');
INSERT INTO `sections` (`id`, `name`, `created_at`) VALUES ('2', 'Rizal', '2026-08-23 02:42:09');
INSERT INTO `sections` (`id`, `name`, `created_at`) VALUES ('3', 'Mabini', '2026-08-23 02:42:09');
INSERT INTO `sections` (`id`, `name`, `created_at`) VALUES ('4', 'Palma', '2026-08-23 02:42:09');
INSERT INTO `sections` (`id`, `name`, `created_at`) VALUES ('5', 'Bonifacio', '2026-08-23 02:42:09');
INSERT INTO `sections` (`id`, `name`, `created_at`) VALUES ('6', 'grade 11', '2026-08-23 02:42:09');

-- --------------------------------------------------------
-- Table structure for `student_section_progress`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_section_progress`;
CREATE TABLE `student_section_progress` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `unlocked` tinyint(1) DEFAULT 0,
  `unlocked_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_entry` (`student_id`,`section_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `student_section_progress`
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('1', '3', '1', '1', '2026-06-10 22:41:27');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('2', '3', '2', '1', '2026-06-10 22:57:08');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('4', '3', '3', '1', '2026-06-14 12:26:31');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('5', '3', '4', '1', '2026-06-14 12:27:47');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('7', '3', '5', '1', '2026-06-14 12:39:42');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('8', '3', '6', '1', '2026-07-27 19:30:57');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('9', '3', '8', '1', '2026-06-15 15:38:56');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('10', '3', '9', '1', '2026-07-27 19:35:09');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('12', '3', '7', '1', '2026-07-27 19:32:44');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('15', '3', '10', '1', '2026-07-27 19:35:09');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('16', '3', '12', '1', '2026-07-31 15:32:39');
INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES ('17', '3', '13', '1', '2026-07-31 15:32:39');

-- --------------------------------------------------------
-- Table structure for `student_simulations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_simulations`;
CREATE TABLE `student_simulations` (
  `student_id` int(11) NOT NULL,
  `last_code` text DEFAULT NULL,
  PRIMARY KEY (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `student_simulations`
INSERT INTO `student_simulations` (`student_id`, `last_code`) VALUES ('14', '');

-- --------------------------------------------------------
-- Table structure for `students`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `student_no` varchar(20) NOT NULL,
  `grade_section` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `students`
INSERT INTO `students` (`id`, `user_id`, `fullname`, `student_no`, `grade_section`) VALUES ('1', '3', 'nawaf jose', '202204747', '9 sampaguita');

-- --------------------------------------------------------
-- Table structure for `user_achievements`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `user_achievements`;
CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_achievement` (`user_id`,`achievement_id`),
  KEY `achievement_id` (`achievement_id`),
  CONSTRAINT `user_achievements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `user_achievements`

-- --------------------------------------------------------
-- Table structure for `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `student_number` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `grade_section` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `users`
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('2', 'bert', '$2y$10$u/zJAdmYfJZi1i/i7fD7geU0PALdbG34xuHcYNxkAhrU8.R7E.KOC', 'teacher', 'gilbert venida', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('3', 'jose', '$2y$10$4ICP4owkIrBud7ueqJupBeIt9cDoINufsB1oh1dCZgoa/JLP4hI.6', 'student', 'nawaf jose', '', '202107979', 'Luna');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('6', 'admin', '$2y$10$BmOYMQGSZkGxLkMFBjb.COlPvBJ250uVXd4/Ihs0ooyQzVNRnVYjK', 'admin', NULL, NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('8', 'asibor', '$2y$10$UBKukqmsp2I/VVqz4V75p.nfSF/JIh08saufsXue5pDzBuGv25pTm', 'teacher', 'mark vincent', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('11', 'teacher1', '$2y$10$4m89bFs1VnblTaNtEbpXC.11oGGAI3BBrsuW9nI2LBMp2AkidtCa6', 'teacher', 'alyssa', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('12', 'teacher2', '$2y$10$QFK6AX.1C2nkrj848zf8je7K3hrsiKhrUyuBLhbRURUA/iOcrRfAm', 'teacher', 'teacher2', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('13', 'teacher3', '$2y$10$mCG/6TL8gvBgiGsDdojP6OKKd6vof6T6OaS4CFTzc1geUje91oEC6', 'teacher', 'teacher 3', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('14', 'berthings', '$2y$10$KUWDpj3jrzcs4Oynb1fFUeocYAmgyGMwg9fU49.4nZWLYrADy00z2', 'student', 'Gilbert Venida', NULL, '202204747', 'Rizal');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('15', 'asibor1', '$2y$10$UBkq6fL8FEIqaPVfOBimNuKnoDdg2ZHdspoiqax7FcwU7r7JZgINa', 'student', 'Mark Vincent Asibor', NULL, '202204382', 'Palma');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('16', 'jester1', '$2y$10$y.W.8pEYm0mq55wsaj0qTuJNhq44HFxMVQiWTn9q4y.ZMg5Zqq9k.', 'teacher', 'justine escarial', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('19', 'wilbert', '$2y$10$xDC/ZgPsa6ZbcCyonmf0GubKay4coNpHYd8t9bDcWqG1.ymeLuK.i', 'teacher', 'wilbert venida', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('20', 'joanna', '$2y$10$LhZXKE1.CU6L3KDP5tplmeq8.4064maSC2jSnee1nWwTmghIgSaV.', 'teacher', 'joanna', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('21', 'Leclerc', '$2y$10$vEmpDzPPfw51CP4wy4JM9uaRuWnJO0319gQv1iKxlYlDZqKEmEjMK', 'student', 'Makmak', NULL, '202405579', 'Bonifacio');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('22', 'user1', '$2y$10$DRQAPzJqovdvmrcBHWiu9eQ.HrWFWUhG3rxc8PFjsl6ovd6xDrZvC', 'student', 'Gilbert Venida', NULL, '202204747', 'Luna');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('23', 'bert1', '$2y$10$UQ00uVNzebueTqFamg5n/efnnJVml9JrAn80LNjTBdea4E1xMLgoy', 'student', 'bert', NULL, '202204747', 'grade 11');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('24', 'mark', '$2y$10$CvxAbAfsdXYuvV6b4xzjd./MthYUNSijDFQdTQNXqY/v4RWvVhX7W', 'student', 'mark', NULL, '12332145', 'Bonifacio');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('25', 'mark31', '$2y$10$RdEOye.BLb2hUTsAWNN7guBZng.udnDF1WwWM6cL9aqRInT0Sgk.S', 'student', 'mark', NULL, '123365', 'Luna');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('26', 'venidss1', '$2y$10$eEOIG7bdmxPRJBYN6hzDH.Fk0bZN1q6kxvZOWd8.nDkygBxAsVWTG', 'teacher', 'gilberto', NULL, NULL, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('27', 'vicente12', '$2y$10$hjD9OxaShSOp/ZHC07kVt.0ApojII0ir7zl41yO34Oki2PtOy60yO', 'student', 'asibor test', NULL, '20191919', 'Mabini');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('28', 'student_test', '$2y$10$VV3JfiAgjaD0oORckENMyeknp/k525ZgxDQI37jaMjRpalHUBUe9m', 'student', 'Student Test', NULL, 'STU12345', 'Luna');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('29', 'kyky', '$2y$10$/QLF7q8MyGfvX5eMmFRZsOFrrz8yETlHnO6nLem9wd9BxpW96.Ojq', 'student', 'kayla', NULL, '29191919', 'Mabini');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('30', 'rizal', '$2y$10$/EfjYSdNaQpF74HHL7qyn.XfZM2yzZX7YR6u6afgF03m0ufWaGnka', 'student', 'not palma', NULL, '2101020', 'Rizal');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('31', 'palmas', '$2y$10$fw4l8QmjZwTUa4eIe7fJpOe361u2YEIX300K0Pr6ViOYOQemFLAYG', 'student', 'palma ako', NULL, '12245', 'Palma');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('32', 'venidab', '$2y$10$eB0cbx0rImYlBIckxoh5BO7Un8VVTpc6QM.x5YtWMLttz6GTIlDDi', 'student', 'gilbert', '324091', 'venidagilbert916@gmail.com', 'Palma');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('33', 'markasibor', '$2y$10$oFpb5U8Fz/Yojb1HbLclaOvaagoGzEy/3CV6yRg0joXSHGTuIoH96', 'student', 'Mark Vincent Asibor', '20202020', 'asibormarkvincent@gmail.com', 'Palma');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('34', 'testemail', '$2y$10$U1cslgttAyAGvvGM2V3O..v0SiRgajOJU4a1WHGY80qU6rByQl8xC', 'student', 'testemail', '000000', 'vincentasibor31@gmail.com', 'Mabini');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `email`, `grade_section`) VALUES ('35', '01kazuya23@gmail.com', '$2y$10$Zdo6L5S/FW839jAJpEToGeYVCIxvPvRTFg5CoJvxojzelEsR04v72', 'student', 'Mark A. Vincent', NULL, '01kazuya23@gmail.com', 'grade 11');

-- --------------------------------------------------------
-- Table structure for `vbnet_simulation_attempts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `vbnet_simulation_attempts`;
CREATE TABLE `vbnet_simulation_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `problem_id` varchar(50) NOT NULL,
  `tab_switches` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_student_problem_attempt` (`student_id`,`problem_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `vbnet_simulation_attempts`

-- --------------------------------------------------------
-- Table structure for `vbnet_simulations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `vbnet_simulations`;
CREATE TABLE `vbnet_simulations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(191) NOT NULL,
  `problem_id` varchar(50) NOT NULL,
  `code` text DEFAULT NULL,
  `tab_switches` int(11) DEFAULT 0,
  `time_taken` varchar(10) DEFAULT '00:00',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_student_problem` (`student_id`,`problem_id`)
) ENGINE=InnoDB AUTO_INCREMENT=211 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `vbnet_simulations`
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('1', '22', 'var1', 'dim name as string\nname = \"Your Name\"\nConsole.WriteLine(name)', '0', '00:00', '2026-06-10 17:16:46');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('2', '22', 'var2', '\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)', '0', '00:00', '2026-06-15 14:53:33');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('3', '22', 'var3', 'Dim number As string\n\' Fix the error: you cannot assign text to an Integer\nnumber = \"hello\"', '0', '00:00', '2026-06-15 14:55:53');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('4', '22', 'if1', 'Dim age As Integer\nage = 20\n\' Fix the syntax error in the If statement\nIf age > 18\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If', '0', '00:00', '2026-06-15 15:10:52');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('5', '22', 'if2', 'Dim score As Integer\nscore = 85\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\n\' Complete the statement to check if score >= 80\n___ score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If', '0', '00:00', '2026-06-15 15:11:27');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('6', '22', 'loop1', 'Next\nFor i As Integer = 1 To 5\n    Console.WriteLine(i)\nEnd', '0', '00:00', '2026-06-15 15:17:07');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('8', '22', 'loop2', 'Dim sum As Integer = 0\nFor i As Integer = 1 To 10\n    \' Fix the error: add i to the sum\nsum += i\nNext\nConsole.WriteLine(sum)', '0', '00:00', '2026-06-15 15:19:36');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('9', '22', 'str1', 'Dim firstName As String\nDim lastName As String\nfirstName = \"John\"\nlastName = \"Doe\"\n\' Fix the error: use the correct operator to combine strings\nConsole.WriteLine(firstName & \" \" & lastName)', '0', '00:00', '2026-06-15 15:21:19');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('10', '22', 'str2', 'Dim name As String\nDim age As Integer\nname = \"John\"\nage = 25\n\' Fix the error: concatenate the text correctly\nConsole.WriteLine(\"Name: \" & name & \", Age: \" & age)', '0', '00:00', '2026-06-15 15:22:32');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('12', '22', 'gui1', 'Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    \' Fix the error: set the text of the label\n    ___ = \"Button Clicked!\"\nEnd Sub\n\n\' Simulate button click\nbtnSubmit_Click()', '0', '00:00', '2026-06-15 15:22:47');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('15', '3', 'l3_ex1', 'Dim btnPressMe As Button\nDim txtDisplay As TextBox\n\nbtnPressMe.Text = \"PressMe\"\ntxtDisplay.Text = \"\"\n\nSub btnPressMe_Click()\n    txtDisplay.Text = \"Hello Visual Basic 2022!!! Here I am\"\nEnd Sub\n\nbtnPressMe_Click()', '0', '00:00', '2026-06-30 17:39:42');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('16', '3', 'l3_ex2', 'Dim Label1 As Label\n\nSub Form_Load()\n    Label1.Text = \"Cavite State University\"\nEnd Sub\n\nForm_Load()', '0', '00:00', '2026-06-30 17:39:52');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('17', '3', 'l3_ex3', 'Dim chkOption1 As CheckBox\nDim chkOption2 As CheckBox\nDim txtDisplay As TextBox\nDim btnShow As Button\n\nchkOption1.Text = \"Bold\"\nchkOption2.Text = \"Italic\"\nchkOption1.Checked = True\nchkOption2.Checked = False\ntxtDisplay.Text = \"\"\n\nSub btnShow_Click()\n    Dim msg As String\n    msg = \"\"\n    If chkOption1.Checked = True Then\n        msg = msg & \"Bold is checked. \"\n    End If\n    If chkOption2.Checked = True Then\n        msg = msg & \"Italic is checked.\"\n    End If\n    txtDisplay.Text = msg\nEnd Sub\n\nbtnShow_Click()', '0', '00:00', '2026-06-30 17:39:57');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('20', '3', 'l3_ex4', 'Dim rdoRed As RadioButton\nDim rdoBlue As RadioButton\nDim rdoGreen As RadioButton\nDim txtPicture As TextBox\nDim btnSelect As Button\n\nrdoRed.Text = \"Red\"\nrdoBlue.Text = \"Blue\"\nrdoGreen.Text = \"Green\"\nrdoRed.Checked = True\n\nSub btnSelect_Click()\n    If rdoRed.Checked = True Then\n        txtPicture.Text = \"Showing: Red Image\"\n    ElseIf rdoBlue.Checked = True Then\n        txtPicture.Text = \"Showing: Blue Image\"\n    ElseIf rdoGreen.Checked = True Then\n        txtPicture.Text = \"Showing: Green Image\"\n    End If\nEnd Sub\n\nbtnSelect_Click()', '0', '00:00', '2026-06-30 17:40:20');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('21', '3', 'l3_ex5', 'Dim rdoProductA As RadioButton\nDim rdoProductB As RadioButton\nDim txtPrice As TextBox\nDim txtDiscount As TextBox\nDim chkFeature1 As CheckBox\nDim chkFeature2 As CheckBox\nDim btnSelect As Button\n\nrdoProductA.Text = \"Product A\"\nrdoProductB.Text = \"Product B\"\nrdoProductA.Checked = True\n\nSub btnSelect_Click()\n    If rdoProductA.Checked = True Then\n        txtPrice.Text = \"999.00\"\n        txtDiscount.Text = \"10%\"\n        chkFeature1.Checked = True\n        chkFeature2.Checked = False\n    ElseIf rdoProductB.Checked = True Then\n        txtPrice.Text = \"1499.00\"\n        txtDiscount.Text = \"15%\"\n        chkFeature1.Checked = True\n        chkFeature2.Checked = True\n    End If\nEnd Sub\n\nbtnSelect_Click()', '0', '00:00', '2026-06-30 17:40:27');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('22', '3', 'l3_ex6', 'Dim lblClock As Label\nDim tmrClock As String\n\n\' Timer Tick Event - fires every second\nSub tmrClock_Tick()\n    lblClock.Text = \"Current Time: \" & \"08:00:00 AM\"\nEnd Sub\n\n\' Simulate one tick\ntmrClock_Tick()', '0', '00:00', '2026-06-30 17:41:12');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('23', '3', 'l3_ex7', 'Dim txtDate As TextBox\nDim btnShow As Button\n\n\' Simulate DateTimePicker value\nDim selectedDate As String\nselectedDate = \"June 30, 2025\"\n\nSub btnShow_Click()\n    txtDate.Text = selectedDate\nEnd Sub\n\nbtnShow_Click()', '0', '00:00', '2026-06-30 17:41:18');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('24', '3', 'l3_ex8', 'Dim rdoItem1 As RadioButton\nDim rdoItem2 As RadioButton\nDim txtPrice As TextBox\nDim txtQuantity As TextBox\nDim txtItemName As TextBox\nDim txtTime As TextBox\nDim btnSubmit As Button\n\nrdoItem1.Text = \"Laptop\"\nrdoItem2.Text = \"Phone\"\nrdoItem1.Checked = True\n\nSub rdoItem1_Click()\n    txtItemName.Text = \"Laptop\"\n    txtPrice.Text = \"45000.00\"\n    txtQuantity.Text = \"1\"\n    txtTime.Text = \"08:30:00 AM\"\nEnd Sub\n\nSub rdoItem2_Click()\n    txtItemName.Text = \"Phone\"\n    txtPrice.Text = \"18000.00\"\n    txtQuantity.Text = \"2\"\n    txtTime.Text = \"08:30:00 AM\"\nEnd Sub\n\n\' Simulate clicking Item 1\nrdoItem1_Click()', '0', '00:00', '2026-06-30 17:41:26');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('25', '3', 'l4_ex1', 'Dim num1 As Integer\nDim num2 As Integer\nDim sum As Integer\nDim difference As Integer\nDim product As Integer\nDim quotient As Integer\n\nnum1 = 20\nnum2 = 5\n\nsum = num1 + num2\ndifference = num1 - num2\nproduct = num1 * num2\nquotient = num1 / num2\n\nConsole.WriteLine(\"Sum: \" & sum)\nConsole.WriteLine(\"Difference: \" & difference)\nConsole.WriteLine(\"Product: \" & product)\nConsole.WriteLine(\"Quotient: \" & quotient)', '0', '00:00', '2026-06-30 17:41:35');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('26', '3', 'l4_ex2', 'Dim grossIncome As Integer\nDim sss As Integer\nDim philhealth As Integer\nDim pagibig As Integer\nDim totalDeductions As Integer\nDim netIncome As Integer\n\ngrossIncome = 25000\nsss = 1125\nphilhealth = 500\npagibig = 100\n\ntotalDeductions = sss + philhealth + pagibig\nnetIncome = grossIncome - totalDeductions\n\nConsole.WriteLine(\"Gross Income: \" & grossIncome)\nConsole.WriteLine(\"Total Deductions: \" & totalDeductions)\nConsole.WriteLine(\"Net Income: \" & netIncome)', '0', '00:00', '2026-06-30 17:41:41');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('27', '3', 'l4_ex3', 'Dim saleAmount As Integer\nDim discountRate As Integer\nDim discountAmount As Integer\nDim discountedAmount As Integer\nDim amountPaid As Integer\nDim change As Integer\nDim 100 As Interger\nsaleAmount = 5000\ndiscountRate = 10\namountPaid = 6000\n\ndiscountAmount = saleAmount * discountRate / 100\ndiscountedAmount = saleAmount - discountAmount\nchange = amountPaid - discountedAmount\n\nConsole.WriteLine(\"Sale Amount: \" & saleAmount)\nConsole.WriteLine(\"Discount Amount: \" & discountAmount)\nConsole.WriteLine(\"Discounted Amount: \" & discountedAmount)\nConsole.WriteLine(\"Change: \" & change)', '0', '00:00', '2026-06-30 17:42:45');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('30', '3', 'l4_ex4', 'Dim price As Integer\nDim quantity As Integer\nDim totalSale As Integer\nDim grandTotal As Integer\nDim transactionCount As Integer\n\ngrandTotal = 0\ntransactionCount = 0\n\n\' Transaction 1\nprice = 250\nquantity = 3\ntotalSale = price * quantity\ngrandTotal = grandTotal + totalSale\ntransactionCount = transactionCount + 1\nConsole.WriteLine(\"Transaction 1 Total: \" & totalSale)\n\n\' Transaction 2\nprice = 500\nquantity = 2\ntotalSale = price * quantity\ngrandTotal = grandTotal + totalSale\ntransactionCount = transactionCount + 1\nConsole.WriteLine(\"Transaction 2 Total: \" & totalSale)\n\nConsole.WriteLine(\"Grand Total: \" & grandTotal)\nConsole.WriteLine(\"No. of Transactions: \" & transactionCount)', '0', '00:00', '2026-06-30 17:45:57');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('31', '3', 'l4_ex5', 'Dim dailyRate As Integer\nDim daysWorked As Integer\nDim overtimePay As Integer\nDim grossPay As Integer\nDim deductions As Integer\nDim netPay As Integer\n\ndailyRate = 600\ndaysWorked = 22\novertimePay = 1500\ndeductions = 875\n\ngrossPay = dailyRate * daysWorked + overtimePay\nnetPay = grossPay - deductions\n\nConsole.WriteLine(\"Daily Rate: \" & dailyRate)\nConsole.WriteLine(\"Days Worked: \" & daysWorked)\nConsole.WriteLine(\"Overtime Pay: \" & overtimePay)\nConsole.WriteLine(\"Gross Pay: \" & grossPay)\nConsole.WriteLine(\"Deductions: \" & deductions)\nConsole.WriteLine(\"Net Pay: \" & netPay)', '0', '00:00', '2026-06-30 17:46:14');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('32', '3', 'l5_ex1', 'Dim lblDate As Label\nDim lblTime As Label\nDim btnShow As Button\n\nSub btnShow_Click()\n    lblDate.Text = \"Date: June 30, 2025\"\n    lblTime.Text = \"Time: 08:30:00 AM\"\nEnd Sub\n\nbtnShow_Click()', '0', '00:00', '2026-06-30 17:46:20');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('34', '3', 'l5_ex2', 'Dim lblOutput As Label\nDim btnDisplay As Button\n\nSub btnDisplay_Click()\n    \' User-defined formats\n    Dim dateStr As String\n    Dim timeStr As String\n    dateStr = \"Monday, June 30, 2025\"\n    timeStr = \"08:30:00 AM\"\n    lblOutput.Text = dateStr & \" \" & timeStr\nEnd Sub\n\nbtnDisplay_Click()', '0', '00:00', '2026-06-30 17:46:28');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('35', '3', 'l5_ex3', 'Dim itemPrice As Integer\nDim quantity As Integer\nDim discountRate As Integer\nDim discountAmount As Integer\nDim discountedPrice As Integer\nDim amountDue As Integer\nDim totalItems As Integer\nDim totalDiscounts As Integer\nDim totalSales As Integer\n\n\' Initialize accumulators\ntotalItems = 0\ntotalDiscounts = 0\ntotalSales = 0\n\n\' Transaction 1: T-shirt, Qty 2, 20% discount\nitemPrice = 350\nquantity = 2\ndiscountRate = 20\n\namountDue = itemPrice * quantity\ndiscountAmount = amountDue * discountRate / 100\ndiscountedPrice = amountDue - discountAmount\n\ntotalItems = totalItems + quantity\ntotalDiscounts = totalDiscounts + discountAmount\ntotalSales = totalSales + discountedPrice\n\nConsole.WriteLine(\"Item Price: \" & itemPrice)\nConsole.WriteLine(\"Quantity: \" & quantity)\nConsole.WriteLine(\"Discount Rate: \" & discountRate & \"%\")\nConsole.WriteLine(\"Discount Amount: \" & discountAmount)\nConsole.WriteLine(\"Discounted Price: \" & discountedPrice)\nConsole.WriteLine(\"--- Daily Summary ---\")\nConsole.WriteLine(\"Total Items: \" & totalItems)\nConsole.WriteLine(\"Total Discounts: \" & totalDiscounts)\nConsole.WriteLine(\"Total Sales: \" & totalSales)', '0', '00:00', '2026-06-30 17:46:40');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('36', '3', 'l5_ex4', 'Dim txtLength As TextBox\nDim txtWidth As TextBox\nDim lblArea As Label\nDim btnCalc As Button\n\ntxtLength.Text = \"15\"\ntxtWidth.Text = \"5\"\n\nSub btnCalc_Click()\n    Dim length As Integer = CInt(txtLength.Text)\n    Dim width As Integer = CInt(txtWidth.Text)\n    Dim area As Integer\n    \n    \' Calculate area\n    \n    lblArea.Text = \"Area: \" & area\nEnd Sub\n\nbtnCalc_Click()', '0', '00:00', '2026-06-30 17:46:53');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('37', '3', 'l5_ex5', 'Dim txtCel As TextBox\nDim lblFah As Label\nDim btnConvert As Button\n\ntxtCel.Text = \"30\"\n\nSub btnConvert_Click()\n    Dim cel As Integer = CInt(txtCel.Text)\n    Dim fah As Integer\n    \n    \' fah = (cel * 9 / 5) + 32\n    \n    lblFah.Text = \"Fahrenheit: \" & fah\nEnd Sub\n\nbtnConvert_Click()', '0', '00:00', '2026-06-30 17:47:12');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('38', '3', 'l6_ex1', 'Dim txtPrice As TextBox\nDim txtQuantity As TextBox\nDim lblResult As Label\nDim btnCalculate As Button\n\ntxtPrice.Text = \"350\"\ntxtQuantity.Text = \"2\"\n\nSub btnCalculate_Click()\n    Dim price As Integer\n    Dim quantity As Integer\n    Dim total As Integer\n\n    \' Try/Catch block for exception handling\n    If txtPrice.Text = \"\" Then\n        lblResult.Text = \"Error: Please enter a price.\"\n    ElseIf txtQuantity.Text = \"\" Then\n        lblResult.Text = \"Error: Please enter a quantity.\"\n    Else\n        price = CInt(txtPrice.Text)\n        quantity = CInt(txtQuantity.Text)\n        total = price * quantity\n        lblResult.Text = \"Total: \" & total\n    End If\nEnd Sub\n\nbtnCalculate_Click()', '0', '00:00', '2026-06-30 17:47:18');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('39', '3', 'l6_ex2', 'Dim txtSaleAmount As TextBox\nDim rdoDiscount10 As RadioButton\nDim rdoDiscount20 As RadioButton\nDim lblResult As Label\nDim btnCalculate As Button\n\ntxtSaleAmount.Text = \"5000\"\nrdoDiscount10.Checked = True\nrdoDiscount20.Checked = False\n\nSub btnCalculate_Click()\n    Dim saleAmount As Integer\n    Dim discountRate As Integer\n    Dim discountAmount As Integer\n    Dim discountedAmount As Integer\n\n    If txtSaleAmount.Text = \"\" Then\n        lblResult.Text = \"Error: Please enter a sale amount.\"\n    ElseIf rdoDiscount10.Checked = False Then\n        If rdoDiscount20.Checked = False Then\n            lblResult.Text = \"Error: Please select a discount rate.\"\n        End If\n    Else\n        saleAmount = CInt(txtSaleAmount.Text)\n        If rdoDiscount10.Checked = True Then\n            discountRate = 10\n        ElseIf rdoDiscount20.Checked = True Then\n            discountRate = 20\n        End If\n        discountAmount = saleAmount * discountRate / 100\n        discountedAmount = saleAmount - discountAmount\n        lblResult.Text = \"Discounted: \" & discountedAmount\n    End If\nEnd Sub\n\nbtnCalculate_Click()', '0', '00:00', '2026-06-30 17:47:23');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('41', '3', 'l6_ex3', 'Dim txtDailyRate As TextBox\nDim txtDaysWorked As TextBox\nDim txtOvertimePay As TextBox\nDim lblNetPay As Label\nDim btnCalculate As Button\n\ntxtDailyRate.Text = \"600\"\ntxtDaysWorked.Text = \"22\"\ntxtOvertimePay.Text = \"1500\"\n\nSub btnCalculate_Click()\n    Dim dailyRate As Integer\n    Dim daysWorked As Integer\n    Dim overtimePay As Integer\n    Dim grossPay As Integer\n    Dim deductions As Integer\n    Dim netPay As Integer\n\n    If txtDailyRate.Text = \"\" Then\n        lblNetPay.Text = \"Error: Daily Rate is required.\"\n    ElseIf txtDaysWorked.Text = \"\" Then\n        lblNetPay.Text = \"Error: Days Worked is required.\"\n    Else\n        dailyRate = CInt(txtDailyRate.Text)\n        daysWorked = CInt(txtDaysWorked.Text)\n        overtimePay = CInt(txtOvertimePay.Text)\n        grossPay = dailyRate * daysWorked + overtimePay\n        deductions = 875\n        netPay = grossPay - deductions\n        lblNetPay.Text = \"Net Pay: \" & netPay\n    End If\nEnd Sub\n\nbtnCalculate_Click()', '0', '00:00', '2026-06-30 17:47:54');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('42', '3', 'l6_ex4', 'Dim txtNum As TextBox\nDim txtDiv As TextBox\nDim lblRes As Label\nDim btnDiv As Button\n\ntxtNum.Text = \"100\"\ntxtDiv.Text = \"0\"\n\nSub btnDiv_Click()\n    Dim num As Integer = CInt(txtNum.Text)\n    Dim div As Integer = CInt(txtDiv.Text)\n    \n    \' Prevent division by zero\n    If div = 0 Then\n        lblRes.Text = \"Error: Division by zero!\"\n    Else\n        \n    End If\nEnd Sub\n\nbtnDiv_Click()', '0', '00:00', '2026-06-30 17:47:59');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('43', '3', 'l6_ex5', 'Dim txtInput As TextBox\nDim lblOutput As Label\nDim btnProcess As Button\n\ntxtInput.Text = \"\"\n\nSub btnProcess_Click()\n    \' Check if txtInput.Text is empty\n    \nEnd Sub\n\nbtnProcess_Click()', '0', '00:00', '2026-06-30 17:48:04');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('44', '3', 'l8_ex1', 'Dim txtAge As TextBox\nDim lblResult As Label\nDim btnCheck As Button\n\ntxtAge.Text = \"20\"\n\nSub btnCheck_Click()\n    Dim age As Integer = CInt(txtAge.Text)\n    \' Use If/Else to check if age is >= 18\n    \nEnd Sub\n\nbtnCheck_Click()', '0', '00:00', '2026-06-30 17:48:16');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('45', '3', 'var1', 'Dim name as string\nname = \"Your Name\"\nConsole.WriteLine(name)', '0', '00:00', '2026-06-30 17:50:59');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('48', '22', 'gui2', 'Dim txtName As TextBox\nDim lblDisplay As Label\nDim btnCopy As Button\n\ntxtName.Text = \"John Doe\"\nlblDisplay.Text = \"\"\n\n\' Button Click Event\nSub btnCopy_Click()\n    \' Fix the error: get the text from the TextBox\n    lblDisplay.Text = ___\nEnd Sub\n\n\' Simulate button click\nbtnCopy_Click()', '0', '00:00', '2026-06-30 19:44:11');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('50', '22', 'gui3', 'Dim txtNum1 As TextBox\nDim txtNum2 As TextBox\nDim lblResult As Label\nDim btnAdd As Button\n\ntxtNum1.Text = \"10\"\ntxtNum2.Text = \"20\"\nlblResult.Text = \"\"\n\n\' Button Click Event\nSub btnAdd_Click()\n    Dim num1 As Integer\n    Dim num2 As Integer\n    Dim result As Integer\n    \n    \' Fix the error: convert the TextBox text to Integer using CInt()\n    num1 = txtNum1.Text\n    num2 = txtNum2.Text\n    result = num1 + num2\n    \n    \' Fix the error: convert the result back to String using CStr()\n    lblResult.Text = result\nEnd Sub\n\n\' Simulate button click\nbtnAdd_Click()', '0', '00:00', '2026-07-08 13:30:28');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('51', '22', 'gui4', 'Dim chkAgree As CheckBox\nDim lblStatus As Label\n\nchkAgree.Text = \"I Agree\"\nchkAgree.Checked = False\nlblStatus.Text = \"\"\n\n\' CheckBox CheckedChanged Event\nSub chkAgree_CheckedChanged()\n    \' Fix the error: check if the checkbox is checked\n    If chkAgree.___ = True Then\n        lblStatus.Text = \"Checked\"\n    Else\n        lblStatus.Text = \"Unchecked\"\n    End If\nEnd Sub\n\n\' Simulate checking the checkbox\nchkAgree.Checked = True\nchkAgree_CheckedChanged()', '0', '00:00', '2026-07-08 13:30:33');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('53', '22', 'var4', 'Dim price As integer\n\' Assign 19.99 to price and print it\nprice = 19.99\nConsole.WriteLine(price)', '0', '00:00', '2026-07-08 13:54:26');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('55', '22', 'var5', 'Dim isReady As string\n\' Assign True to isReady and print it\nisReady = True\nConsole.WriteLine(isReady)', '0', '00:00', '2026-07-08 13:54:59');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('56', '22', 'if3', 'Dim num As Integer\nnum = 50\n\' Fill in the missing logical operator\nIf num > 0 AND num < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If', '0', '00:00', '2026-07-08 13:55:39');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('57', '22', 'if4', 'Dim day As String\nday = \"Saturday\"\n\' Fill in the missing logical operator\nIf day = \"Saturday\" OR day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If', '0', '00:00', '2026-07-08 13:55:57');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('58', '22', 'if5', 'Dim loggedIn As Boolean = True\nDim role As String = \"Admin\"\n\' Complete the nested if statement\nIf loggedIn = True Then\n    If roled = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If', '0', '00:00', '2026-07-08 13:56:25');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('59', '22', 'loop3', 'Dim count As Integer = 3\n\nWhile count > 0\n    Console.WriteLine(count)\n    count = count - 1\nEnd While', '0', '00:00', '2026-07-08 14:00:33');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('72', '22', 'loop4', '\' Add the Step keyword to increment by 2\nFor i As Integer = 2 To 6 step 2\n    Console.WriteLine(i)\nNext', '0', '00:00', '2026-07-08 14:01:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('73', '22', 'loop5', 'Dim x As Integer = 10\nDo\n    Console.WriteLine(x)\n    x = x + 1\n\' Fill in the loop condition\nLoop while x < 10', '0', '00:00', '2026-07-08 14:02:02');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('74', '22', 'str3', 'Dim word As String = \"Apple\"\n\' Use the Length property\nDim len As Integer = word.___\nConsole.WriteLine(len)', '0', '00:00', '2026-07-08 14:02:18');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('75', '22', 'str4', 'Dim text As String = \"Programming\"\n\' Use Substring(startIndex, length)\nDim part As String = text.Substring(0, ___)\nConsole.WriteLine(part)', '0', '00:00', '2026-07-08 14:02:29');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('76', '22', 'str5', 'Dim word As String = \"hello\"\n\' Use ToUpper() method\nDim upperWord As String = word.___\nConsole.WriteLine(upperWord)', '0', '00:00', '2026-07-08 14:02:39');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('77', '22', 'gui5', 'Dim rdoMale As RadioButton\nDim rdoFemale As RadioButton\nDim lblGender As Label\nDim btnSubmit As Button\n\nrdoMale.Text = \"Male\"\nrdoFemale.Text = \"Female\"\nrdoMale.Checked = True\nrdoFemale.Checked = False\nlblGender.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    \' Fix the error: complete the condition for rdoFemale\n    If rdoMale.Checked = True Then\n        lblGender.Text = \"Male\"\n    ElseIf ___ = True Then\n        lblGender.Text = \"Female\"\n    End If\nEnd Sub\n\n\' Simulate button click\nbtnSubmit_Click()', '0', '00:00', '2026-07-08 14:02:58');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('78', '22', 'gui6', 'Dim lstFruits As ListBox\nDim lblSelected As Label\nDim btnShow As Button\n\nlstFruits.Items = \"Apple,Banana,Orange\"\nlstFruits.SelectedItem = \"Banana\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnShow_Click()\n    \' Fix the error: get the selected item from the ListBox\n    lblSelected.Text = lstFruits.SelectedItem.ToString()\nEnd Sub\n\n\' Simulate button click\nbtnShow_Click()', '0', '00:00', '2026-07-08 14:59:44');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('79', '22', 'gui7', 'Dim cmbColors As ComboBox\nDim lblChoice As Label\nDim btnSelect As Button\n\ncmbColors.Items = \"Red,Green,Blue\"\ncmbColors.SelectedItem = \"Blue\"\nlblChoice.Text = \"\"\n\n\' Button Click Event\nSub btnSelect_Click()\n    \' Get the SelectedItem\n    lblChoice.Text = cmbColors.SelectedItem.ToString()\nEnd Sub\n\n\' Simulate button click\nbtnSelect_Click()', '0', '00:00', '2026-07-08 15:12:40');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('80', '22', 'gui8', 'Dim chkCheese As CheckBox\nDim chkBacon As CheckBox\nDim lblTotal As Label\nDim btnCalc As Button\n\nchkCheese.Checked = True\nchkBacon.Checked = True\n\n\' Button Click Event\nSub btnCalc_Click()\n    Dim total As Integer = 100\n    If chkCheese.Checked = True Then\n        total = total + 20\n    End If\n    \' Add condition for Bacon (+30)\n    If chkBacon.Checked = True Then\n        total = total + 30\n    End If\n    lblTotal.Text = CStr(total)\nEnd Sub\n\nbtnCalc_Click()', '0', '00:00', '2026-07-08 15:22:20');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('81', '22', 'gui9', 'Dim txtQty As TextBox\nDim txtPrice As TextBox\nDim lblTotal As Label\nDim btnCalculate As Button\n\ntxtQty.Text = \"5\"\ntxtPrice.Text = \"10\"\n\n\' Button Click Event\nSub btnCalculate_Click()\n    Dim qty As Integer\n    Dim price As Integer\n    Dim total As Integer\n    \n    qty = CInt(txtQty.Text)\n    price = CInt(txtPrice.Text)\n    \n    \' Fix the math operation\n    total = qty * price	\n    \n    lblTotal.Text = CStr(total)\nEnd Sub\n\nbtnCalculate_Click()', '0', '00:00', '2026-07-08 15:41:36');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('82', '22', 'gui10', 'Dim txtUser As TextBox\nDim txtPass As TextBox\nDim lblMsg As Label\nDim btnLogin As Button\n\ntxtUser.Text = \"admin\"\ntxtPass.Text = \"1234\"\n\nSub btnLogin_Click()\n    \' Check both username and password\n    If txtUser.Text = \"admin\" And txtPass.Text = \"1234\" Then\n        lblMsg.Text = \"Success\"\n    Else\n        lblMsg.Text = \"Failed\"\n    End If\nEnd Sub\n\nbtnLogin_Click()', '0', '00:00', '2026-07-08 15:42:19');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('84', '22', 'arr1', 'Dim Subjects() As String = {English, Math, Science, Programming}\n\' Print the first item\nConsole.WriteLine(Subjects(0))', '0', '00:00', '2026-08-12 18:43:38');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('85', '22', 'arr2', 'Dim lstFruits As ListBox\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\", \"Mango\"}\n\n\' Fix the For loop syntax\nFor i = 0 To Fruits.Length - 1\n    lstFruits.Items.Add(Fruits(i))\nNext', '0', '00:00', '2026-08-12 18:46:11');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('86', '22', 'arr3', 'Dim cmbLangs As ComboBox\nDim Languages() As String = {\"VB.NET\", \"Java\", \"Python\", \"C#\"}\n\n\' Fix the For Each loop\nFor Each Language As String In Languages\ncmbLangs.Items.Add(cscaasd)\nNext', '0', '00:00', '2026-08-12 18:47:54');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('89', '22', 'arr4', 'Dim lstFruits As ListBox\nDim lblSelected As Label\nlstFruits.Items = \"Apple,Banana,Orange,Mango\"\n\n\' Set the selected index to 2 (which is Orange)\nlstFruits.SelectedIndex = 2\n\n\' Fix the error: get the selected item\nlblSelected.Text = lstFruits.SelectedItem\n', '0', '00:00', '2026-08-12 20:22:53');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('90', '22', 'arr5', 'Dim lstDays As ListBox\nDim Days() As String = {\n    \"Monday\",\n    \"Tuesday\",\n    \"Wednesday\",\n    \"Thursday\",\n    \"Friday\"\n}\n\n\' Loop through the Days array and add to ListBox\nFor Each Day As String In Days\n    lstDays.Items.Add(Day)\nNext\n', '0', '00:00', '2026-08-12 20:23:16');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('91', '22', '1d_arr1', 'Dim lstScores As ListBox\nDim Scores() As Integer = {10, 20, 30, 40, 50}\n\n\' Loop through the scores and add each to lstScores\nFor Each Score As Integer In Scores\n    lstScores.Items.Add(Score)\nNext\n', '0', '00:00', '2026-08-12 20:23:35');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('92', '22', '1d_arr2', 'Dim lblTotal As Label\nDim Scores() As Integer = {85, 90, 78, 95, 88}\nDim Total As Integer = 0\n\nFor Each Score As Integer In Scores\n    \' Add the current score to Total\n    Total += Score\nNext\n\nlblTotal.Text = \"Total = \" & Total\n', '0', '00:00', '2026-08-12 20:24:02');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('93', '22', '1d_arr3', 'Dim lblStatus As Label\nDim Students() As String = {\"John\", \"Maria\", \"Peter\", \"Anna\"}\n\nFor Each Student As String In Students\n    If Student = \"Maria\" Then\n        lblStatus.Text = \"Student Found!\"\n    End If\nNext\n', '0', '00:00', '2026-08-12 20:24:21');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('94', '22', '1d_arr4', 'Dim lblFruit As Label\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\"}\n\n\' Change \"Banana\" (index 1) to \"Mango\"\nFruits(1) = \"Mango\"\n\nlblFruit.Text = Fruits(1)\n', '0', '00:00', '2026-08-12 20:24:42');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('96', '22', '1d_arr5', 'Dim lblMax As Label\nDim Scores() As Integer = {78, 95, 88, 91, 84}\nDim Highest As Integer = Scores(0)\n\n\' Start the loop from index 1 to the end of the array\nFor i As Integer = 1 To 4\nIf Scores(i) > Highest Then\n        Highest = Scores(i)\n    End If\nNext\n\nlblMax.Text = Highest', '0', '00:00', '2026-08-12 20:29:48');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('97', '22', '2d_arr1', 'Dim lstGrades As ListBox\nDim Grades(,) As Integer = {\n    {90, 85, 88},\n    {78, 92, 80},\n    {95, 89, 91}\n}\n\n\' Use nested loops to process rows and columns\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        lstGrades.Items.Add(Grades(i, j))\n    Next\nNext', '0', '00:00', '2026-08-12 20:35:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('98', '22', '2d_arr2', 'Dim lstTable As ListBox\nDim Table(2, 2) As Integer\n\n\' Generate the table\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Table(i, j) = (i + 1) * (j + 1)\n    Next\nNext\n\n\' Format and display the table\nFor i As Integer = 0 To 2\n    Dim Row As String = \"\"\n    For j As Integer = 0 To 2\n        \' Append to the Row string with a space\nRow &= Table(i , j) & \" \"\n    Next\n    lstTable.Items.Add(Row)\nNext', '0', '00:00', '2026-08-12 20:36:03');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('99', '22', '2d_arr3', 'Dim lstSalary As ListBox\nDim Salary(,) As Integer = {\n    {15000, 17000},\n    {18000, 20000},\n    {22000, 25000}\n}\n\nFor i As Integer = 0 To 2\n    \' Complete the string concatenation\n  Dim entry As String = \"Employee \" & (i + 1) & \": \" & Salary(i, 0) & \" - \" & Salary(i, 1)\n    lstSalary.Items.Add(entry)\nNext', '0', '00:00', '2026-08-12 20:36:28');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('100', '22', '2d_arr4', 'Dim lblTotal As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Total As Integer = 0\n\n\' Fix the nested loops\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Total += Scores(i, j)\n    Next\nNext\n\nlblTotal.Text = \"Total = \" & Total', '0', '00:00', '2026-08-12 20:36:58');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('101', '22', '2d_arr5', 'Dim lblHighest As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Highest As Integer = Scores(0, 0)\n\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        \' Compare the current element to the highest found so far\nIf Scores(i, j) > Highest Then\n    Highest = Scores(i, j)\nEnd If\n    Next\nNext\n\nlblHighest.Text = Highest', '0', '00:00', '2026-08-12 20:37:22');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('102', '22', 'dyn_arr1', 'Dim lstColors As ListBox\n\' Declare a static array with highest index 2\nDim Colors(2) As String\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext', '0', '00:00', '2026-08-12 20:37:45');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('103', '22', 'dyn_arr2', 'Dim lstColors As ListBox\n\' Declare a dynamic array (empty parentheses)\nDim Colors() As String\n\n\' Allocate memory for 3 elements (index 0 to 2)\nReDim Colors(2)\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext', '0', '00:00', '2026-08-12 20:38:07');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('105', '22', 'dyn_arr3', 'Dim lstColors As ListBox\nDim Colors() As String\n\nReDim Colors(2)\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\n\' Resize the array while preserving the existing data\nReDim Preserve Colors(4)\n\nColors(3) = \"Yellow\"\nColors(4) = \"Black\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext', '0', '00:00', '2026-08-12 20:38:49');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('110', '22', 'dyn_arr4', 'Dim lblOutput As Label\nDim Numbers() As Integer\n\nReDim Numbers(2)\nNumbers(0) = 10\nNumbers(1) = 20\nNumbers(2) = 30\n\n\' Resize WITHOUT Preserve to 5 elements (index 5)\nReDim Numbers(5)\n\n\' Print the first element, which has been reset!\nlblOutput.Text = Numbers(0)', '0', '00:00', '2026-08-12 20:44:23');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('112', '2', 'gui1', 'Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    lblMessage.Text = \"Button Clicked!\"\nEnd Sub', '0', '00:00', '2026-08-22 13:41:45');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('114', '27', 'var1', 'Dim name As String\nname = \"Your Name\"\nConsole.WriteLine(name)', '0', '00:00', '2026-08-22 13:46:10');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('115', '27', 'var2', '\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)', '0', '00:00', '2026-08-22 13:47:59');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('116', '27', 'var3', 'Dim number As Integer\n\' Fix the error: you cannot assign text to an Integer\nnumber = 123', '0', '00:00', '2026-08-22 13:54:43');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('117', '3', 'var2', 'Dim age As Integer\nage = 25\nConsole.WriteLine(age)', '0', '00:00', '2026-08-22 13:59:03');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('118', '3', 'var3', 'Dim number As Integer\nnumber = 123', '0', '00:00', '2026-08-22 14:00:01');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('119', '3', 'var4', 'Dim price As Double\nprice = 19.99\nConsole.WriteLine(price)', '0', '00:00', '2026-08-22 14:01:08');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('120', '27', 'var4', 'Dim price As Double\n\' Assign 19.99 to price and print it\nprice = 19.99\nConsole.WriteLine(price)', '0', '00:00', '2026-08-22 14:54:55');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('121', '3', 'var5', 'Dim isReady As Boolean\nisReady = True\nConsole.WriteLine(\"True\")', '0', '00:00', '2026-08-22 15:01:08');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('122', '27', 'var5', 'Dim isReady As Boolean\n\' Assign True to isReady and print it\nisReady = True\nConsole.WriteLine(isReady)', '0', '00:00', '2026-08-22 15:12:14');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('123', '27', 'if1', 'Dim age As Integer\nage = 20\n\' Fix the syntax error in the If statement\nIf age > 18 then\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If', '0', '00:00', '2026-08-22 15:12:58');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('124', '27', 'if2', 'Dim score As Integer\nscore = 85\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\n\' Complete the statement to check if score >= 80\nElseif score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If', '0', '00:00', '2026-08-22 15:15:10');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('125', '27', 'if3', 'Dim number As Integer = 50\n\nIf number > 0 And number < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If', '0', '00:00', '2026-08-22 15:25:38');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('126', '27', 'if4', 'Dim day As String = \"Saturday\"\n\nIf day = \"Saturday\" Or day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If', '0', '00:00', '2026-08-22 15:28:02');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('127', '27', 'if5', 'Dim isLoggedIn As Boolean = True\nDim userRole As String = \"Admin\"\n\nIf isLoggedIn Then\n    If userRole = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If', '0', '00:00', '2026-08-22 15:29:29');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('128', '27', 'loop1', 'For i As Integer = 1 To 5\n    Console.WriteLine(i)\nNext', '0', '00:00', '2026-08-22 15:30:32');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('129', '27', 'loop2', 'Dim sum As Integer = 0\n\nFor i As Integer = 1 To 10\n    sum += i\nNext\n\nConsole.WriteLine(sum)', '0', '00:00', '2026-08-22 15:31:13');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('130', '27', 'loop3', 'Dim i As Integer = 3\n\nWhile i >= 1\n    Console.WriteLine(i)\n    i -= 1\nEnd While', '0', '00:00', '2026-08-22 15:34:07');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('131', '27', 'loop4', 'For i As Integer = 2 To 6 Step 2\n    Console.WriteLine(i)\nNext', '0', '00:00', '2026-08-22 15:35:02');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('132', '27', 'loop5', 'Dim x As Integer = 10\n\nDo\n    Console.WriteLine(x)\nLoop While x > 10', '0', '00:00', '2026-08-22 15:37:40');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('133', '27', 'str1', 'Dim firstName As String = \"John\"\nDim lastName As String = \"Doe\"\n\nConsole.WriteLine(firstName & \" \" & lastName)', '0', '00:00', '2026-08-22 15:39:42');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('134', '27', 'str2', 'Dim name As String\nDim age As Integer\n\nname = \"John\"\nage = 25\n\nConsole.WriteLine(\"Name: \" & name & \", Age: \" & age)', '0', '00:00', '2026-08-22 15:40:40');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('135', '27', 'str3', 'Dim word As String = \"Apple\"\nDim len As Integer = word.Length\nConsole.WriteLine(len)', '0', '00:00', '2026-08-22 15:42:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('136', '27', 'str4', 'Dim text As String = \"Programming\"\nDim part As String = text.Substring(0, 3)\n\nConsole.WriteLine(part)', '0', '00:00', '2026-08-22 15:46:23');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('137', '27', 'str5', 'Dim word As String = \"hello\"\n\nDim upperWord As String = word.ToUpper()\nConsole.WriteLine(upperWord)', '0', '00:00', '2026-08-22 15:48:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('138', '27', 'gui1', 'Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    lblMessage.Text = \"Button Clicked!\"\nEnd Sub', '0', '00:00', '2026-08-22 15:49:21');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('139', '27', 'gui2', 'Dim txtName As TextBox\nDim lblDisplay As Label\nDim btnCopy As Button\n\ntxtName.Text = \"John Doe\"\nlblDisplay.Text = \"\"\n\n\' Button Click Event\nSub btnCopy_Click()\n    lblDisplay.Text = txtName.Text\nEnd Sub', '0', '00:00', '2026-08-22 16:06:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('140', '27', 'gui3', 'Dim txtNum1 As TextBox\nDim txtNum2 As TextBox\nDim lblResult As Label\nDim btnAdd As Button\n\ntxtNum1.Text = \"10\"\ntxtNum2.Text = \"20\"\nlblResult.Text = \"\"\n\nSub btnAdd_Click()\n    Dim num1 As Integer\n    Dim num2 As Integer\n    Dim result As Integer\n    \n    num1 = CInt(txtNum1.Text)\n    num2 = CInt(txtNum2.Text)\n    result = num1 + num2\n    \n    lblResult.Text = CStr(result)\nEnd Sub', '0', '00:00', '2026-08-22 16:07:00');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('141', '27', 'gui4', 'Dim chkAgree As CheckBox\nDim lblStatus As Label\n\nchkAgree.Text = \"I Agree\"\nchkAgree.Checked = False\nlblStatus.Text = \"\"\n\n\' CheckBox CheckedChanged Event\nSub chkAgree_CheckedChanged()\n    \' Fix the error: check if the checkbox is checked\n    If chkAgree.___ = True Then\n        lblStatus.Text = \"Checked\"\n    Else\n        lblStatus.Text = \"Unchecked\"\n    End If\nEnd Sub', '0', '00:00', '2026-08-22 16:07:15');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('142', '27', 'gui5', 'Dim rdoMale As RadioButton\nDim rdoFemale As RadioButton\nDim lblGender As Label\nDim btnSubmit As Button\n\nrdoMale.Text = \"Male\"\nrdoFemale.Text = \"Female\"\n\nrdoMale.Checked = True\nrdoFemale.Checked = False\n\nlblGender.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    If rdoMale.Checked = True Then\n        lblGender.Text = \"Male\"\n    ElseIf rdoFemale.Checked = True Then\n        lblGender.Text = \"Female\"\n    End If\nEnd Sub', '0', '00:00', '2026-08-22 16:09:11');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('143', '27', 'gui6', 'Dim lstFruits As ListBox\nDim lblSelected As Label\nDim btnShow As Button\n\nlstFruits.Items = \"Apple,Banana,Orange\"\nlstFruits.SelectedItem = \"Banana\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnShow_Click()\n    lblSelected.Text = lstFruits.SelectedItem\nEnd Sub', '0', '00:00', '2026-08-22 16:09:49');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('144', '27', 'gui7', 'Dim cmbColors As ComboBox\nDim lblChoice As Label\nDim btnSelect As Button\n\ncmbColors.Items = \"Red,Green,Blue\"\ncmbColors.SelectedItem = \"Blue\"\nlblChoice.Text = \"\"\n\n\' Button Click Event\nSub btnSelect_Click()\n    \' Get the SelectedItem\n    lblChoice.Text = cmbColors.SelectedItem\nEnd Sub', '0', '00:00', '2026-08-22 16:10:19');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('145', '27', 'gui8', 'Dim chkCheese As CheckBox\nDim chkBacon As CheckBox\nDim lblTotal As Label\nDim btnCalc As Button\n\nchkCheese.Checked = True\nchkBacon.Checked = True\n\n\' Button Click Event\nSub btnCalc_Click()\n    Dim total As Integer = 100\n\n    If chkCheese.Checked = True Then\n        total = total + 20\n    End If\n\n    \' Add condition for Bacon (+30)\n    If chkBacon.Checked = True Then\n        total = total + 30\n    End If\n\n    lblTotal.Text = CStr(total)\nEnd Sub', '0', '00:00', '2026-08-22 16:11:36');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('146', '27', 'gui9', 'Dim txtQty As TextBox\nDim txtPrice As TextBox\nDim lblTotal As Label\nDim btnCalculate As Button\n\ntxtQty.Text = \"5\"\ntxtPrice.Text = \"10\"\n\n\' Button Click Event\nSub btnCalculate_Click()\n    Dim qty As Integer\n    Dim price As Integer\n    Dim total As Integer\n    \n    qty = CInt(txtQty.Text)\n    price = CInt(txtPrice.Text)\n    \n    \' Fix the math operation\n    total = qty * price\n    \n    lblTotal.Text = CStr(total)\nEnd Sub', '0', '00:00', '2026-08-22 16:11:53');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('147', '27', 'gui10', 'Dim txtUser As TextBox\nDim txtPass As TextBox\nDim lblMsg As Label\nDim btnLogin As Button\n\ntxtUser.Text = \"admin\"\ntxtPass.Text = \"1234\"\n\nSub btnLogin_Click()\n    \' Check both username and password\n    If txtUser.Text = \"admin\" And txtPass.Text = \"1234\" Then\n        lblMsg.Text = \"Success\"\n    Else\n        lblMsg.Text = \"Failed\"\n    End If\nEnd Sub', '0', '00:00', '2026-08-22 16:12:16');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('148', '27', 'arr1', 'Dim Subjects() As String = {\"English\", \"Math\", \"Science\", \"Programming\"}\n\n\' Print the first item\nConsole.WriteLine(Subjects(0))', '0', '00:00', '2026-08-22 16:17:54');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('149', '27', 'arr2', 'Dim lstFruits As ListBox\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\", \"Mango\"}\n\n\' Fix the For loop syntax\nFor i = 0 To Fruits.Length - 1\n    lstFruits.Items.Add(Fruits(i))\nNext', '0', '00:00', '2026-08-22 16:18:12');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('150', '27', 'arr3', 'Dim cmbLangs As ComboBox\nDim Languages() As String = {\"VB.NET\", \"Java\", \"Python\", \"C#\"}\n\n\' Fix the For Each loop\nFor Each Language As String In Languages\n    cmbLangs.Items.Add(Language)\nNext', '0', '00:00', '2026-08-22 16:18:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('151', '27', 'arr4', 'Dim lstFruits As ListBox\nDim lblSelected As Label\n\nlstFruits.Items = \"Apple,Banana,Orange,Mango\"\n\n\' Set the selected index to 2 (which is Orange)\nlstFruits.SelectedIndex = 2\n\n\' Get the selected item\nlblSelected.Text = lstFruits.SelectedItem', '0', '00:00', '2026-08-22 16:18:51');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('152', '27', 'arr5', 'Dim lstDays As ListBox\nDim Days() As String = {\n    \"Monday\",\n    \"Tuesday\",\n    \"Wednesday\",\n    \"Thursday\",\n    \"Friday\"\n}\n\n\' Loop through the Days array and add to ListBox\nFor Each Day As String In Days\n    lstDays.Items.Add(Day)\nNext', '0', '00:00', '2026-08-22 16:19:29');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('153', '27', '1d_arr1', 'Dim lstScores As ListBox\nDim Scores() As Integer = {85, 90, 78, 95, 88}\n\n\' Loop through the scores and add each to lstScores\nFor Each Score As Integer In Scores\n    lstScores.Items.Add(Score)\nNext', '0', '00:00', '2026-08-22 16:20:10');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('154', '27', '1d_arr2', 'Dim lblTotal As Label\nDim Scores() As Integer = {85, 90, 78, 95, 88}\nDim Total As Integer = 0\n\nFor Each Score As Integer In Scores\n    \' Add the current score to Total\n    Total += Score\nNext\n\nlblTotal.Text = \"Total = \" & Total', '0', '00:00', '2026-08-22 16:20:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('155', '27', '1d_arr3', 'Dim lblStatus As Label\nDim Students() As String = {\"John\", \"Maria\", \"Peter\", \"Anna\"}\n\nFor Each Student As String In Students\n    \' Fix the If statement condition\n    If Student = \"Maria\" Then\n        lblStatus.Text = \"Student Found!\"\n    End If\nNext', '0', '00:00', '2026-08-22 16:20:53');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('156', '27', '1d_arr4', 'Dim lblFruit As Label\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\"}\n\n\' Change \"Banana\" (index 1) to \"Mango\"\nFruits(1) = \"Mango\"\n\nlblFruit.Text = Fruits(1)', '0', '00:00', '2026-08-22 16:21:12');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('157', '27', '1d_arr5', 'Dim lblMax As Label\nDim Scores() As Integer = {78, 95, 88, 91, 84}\nDim Highest As Integer = Scores(0)\n\n\' Start the loop from index 1 to the end of the array\nFor i As Integer = 1 To 4\n    If Scores(i) > Highest Then\n        Highest = Scores(i)\n    End If\nNext\n\nlblMax.Text = Highest', '0', '00:00', '2026-08-22 16:21:33');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('158', '27', '2d_arr1', 'Dim lstGrades As ListBox\nDim Grades(,) As Integer = {\n    {90, 85, 88},\n    {78, 92, 80},\n    {95, 89, 91}\n}\n\n\' Use nested loops to process rows and columns\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        lstGrades.Items.Add(Grades(i, j))\n    Next\nNext', '0', '00:00', '2026-08-22 16:21:58');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('159', '27', '2d_arr2', 'Dim lstTable As ListBox\nDim Table(2, 2) As Integer\n\n\' Generate the table\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Table(i, j) = (i + 1) * (j + 1)\n    Next\nNext\n\n\' Format and display the table\nFor i As Integer = 0 To 2\n    Dim Row As String = \"\"\n    For j As Integer = 0 To 2\n        \' Append to the Row string with a space\n        Row &= Table(i, j) & \" \"\n    Next\n    lstTable.Items.Add(Row)\nNext', '0', '00:00', '2026-08-22 16:22:15');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('160', '27', '2d_arr3', 'Dim lstSalary As ListBox\nDim Salary(,) As Integer = {\n    {15000, 17000},\n    {18000, 20000},\n    {22000, 25000}\n}\n\nFor i As Integer = 0 To 2\n    \' Complete the string concatenation\n    Dim entry As String = \"Employee \" & (i + 1) & \": \" & Salary(i, 0) & \" - \" & Salary(i, 1)\n    lstSalary.Items.Add(entry)\nNext', '0', '00:00', '2026-08-22 16:22:31');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('161', '27', '2d_arr4', 'Dim lblTotal As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Total As Integer = 0\n\n\' Fix the nested loops\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Total += Scores(i, j)\n    Next\nNext\n\nlblTotal.Text = \"Total = \" & Total', '0', '00:00', '2026-08-22 16:23:16');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('162', '27', '2d_arr5', 'Dim lblHighest As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Highest As Integer = Scores(0, 0)\n\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        \' Compare the current element to the highest found so far\n        If Scores(i, j) > Highest Then\n            Highest = Scores(i, j)\n        End If\n    Next\nNext\n\nlblHighest.Text = Highest', '0', '00:00', '2026-08-22 16:23:34');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('163', '27', 'dyn_arr1', 'Dim lstColors As ListBox\n\n\' Declare a static array with highest index 2\nDim Colors(2) As String\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext', '0', '00:00', '2026-08-22 16:23:52');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('164', '27', 'dyn_arr2', 'Dim lstColors As ListBox\n\n\' Declare a dynamic array (empty parentheses)\nDim Colors() As String\n\n\' Allocate memory for 3 elements (index 0 to 2)\nReDim Colors(2)\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext', '0', '00:00', '2026-08-22 16:24:08');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('165', '27', 'dyn_arr3', 'Dim lstColors As ListBox\nDim Colors() As String\n\nReDim Colors(2)\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\n\' Resize the array while preserving the existing data\nReDim Preserve Colors(4)\n\nColors(3) = \"Yellow\"\nColors(4) = \"Black\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext', '0', '00:00', '2026-08-22 16:24:34');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('166', '27', 'dyn_arr4', 'Dim lblOutput As Label\nDim Numbers() As Integer\n\nReDim Numbers(2)\nNumbers(0) = 10\nNumbers(1) = 20\nNumbers(2) = 30\n\n\' Resize WITHOUT Preserve to 5 elements (index 5)\nReDim Numbers(5)\n\n\' Print the first element, which has been reset!\nlblOutput.Text = Numbers(0)', '0', '00:00', '2026-08-22 16:24:54');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('167', '3', 'if1', 'Dim age As Integer\nage = 20\n\nIf age > 18 Then\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If', '0', '00:00', '2026-08-22 16:32:20');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('168', '3', 'if2', 'Dim score As Integer\nscore = 85\n\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\nElseIf score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If', '0', '00:00', '2026-08-22 16:32:45');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('169', '3', 'if3', 'Dim num As Integer\nnum = 50\n\nIf num > 0 And num < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If', '0', '00:00', '2026-08-22 16:33:05');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('170', '3', 'if4', 'Dim day As String\nday = \"Saturday\"\n\nIf day = \"Saturday\" Or day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If', '0', '00:00', '2026-08-22 16:42:35');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('171', '3', 'if5', 'Dim loggedIn As Boolean = True\nDim role As String = \"Admin\"\n\nIf loggedIn = True Then\n    If role = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If', '0', '00:00', '2026-08-22 16:42:59');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('172', '3', 'loop1', 'For i As Integer = 1 To 5\n    Console.WriteLine(i)\nNext', '0', '00:00', '2026-08-22 16:45:26');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('173', '3', 'loop2', 'Dim sum As Integer = 0\n\nFor i As Integer = 1 To 10\n    \' Add i to the sum\n    sum = sum + i\nNext\n\nConsole.WriteLine(sum)', '0', '00:00', '2026-08-22 16:47:07');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('174', '3', 'loop3', 'Dim count As Integer = 3\n\nWhile count >= 1\n    Console.WriteLine(count)\n    count = count - 1\nEnd While', '0', '00:00', '2026-08-22 16:55:46');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('175', '3', 'loop4', 'For i As Integer = 2 To 6 Step 2\n    Console.WriteLine(i)\nNext', '0', '00:00', '2026-08-22 16:56:16');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('176', '3', 'loop5', 'Dim x As Integer = 10\n\nDo\n    Console.WriteLine(x)\n    x = x + 1\nLoop While x < 10', '0', '00:00', '2026-08-22 17:18:34');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('177', '3', 'str1', 'Dim firstName As String\nDim lastName As String\n\nfirstName = \"John\"\nlastName = \"Doe\"\n\n\' Fix the error: use the correct operator to combine strings\nConsole.WriteLine(firstName & \" \" & lastName)', '0', '00:00', '2026-08-24 14:16:24');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('178', '30', 'var1', 'Dim name As String\nname = \"Your Name\"\nConsole.WriteLine(name)', '0', '00:00', '2026-08-27 14:21:09');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('179', '30', 'var2', '\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)', '0', '00:00', '2026-08-27 14:21:23');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('180', '30', 'var3', 'Dim number As Integer\n\' Fix the error: you cannot assign text to an Integer\nnumber = 123\nConsole.WriteLine(number)', '0', '00:00', '2026-08-27 14:26:52');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('181', '31', 'var1', 'Dim name As String\nname = \"Your Name\"\nConsole.WriteLine(name)', '0', '00:00', '2026-08-27 14:30:01');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('182', '31', 'var2', '\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)', '0', '00:00', '2026-08-27 14:30:18');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('183', '31', 'var3', 'Dim number As Integer\nnumber = 123\n\nConsole.WriteLine(number)', '0', '00:00', '2026-08-27 14:31:15');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('184', '31', 'var4', 'Dim price As Double\n\' Assign 19.99 to price and print it\nprice = 19.99\nConsole.WriteLine(price)', '0', '00:00', '2026-08-27 14:31:53');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('185', '31', 'var5', 'Dim isReady As Boolean\n\' Assign True to isReady and print it\nisReady = True\nConsole.WriteLine(isReady)', '0', '00:00', '2026-08-27 14:32:25');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('186', '31', 'if1', 'Dim age As Integer\nage = 20\n\nIf age > 18 Then\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If', '0', '00:00', '2026-08-27 14:33:06');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('187', '31', 'if2', 'Dim score As Integer\nscore = 85\n\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\nElseIf score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If', '0', '00:00', '2026-08-27 14:33:30');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('188', '31', 'if3', 'Dim num As Integer\nnum = 50\n\nIf num > 0 And num < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If', '0', '00:00', '2026-08-27 14:34:02');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('189', '31', 'if4', 'Dim day As String\nday = \"Saturday\"\n\nIf day = \"Saturday\" Or day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If', '0', '00:00', '2026-08-27 14:34:35');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('190', '31', 'if5', 'Dim loggedIn As Boolean = True\nDim role As String = \"Admin\"\n\nIf loggedIn = True Then\n    If role = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If', '0', '00:00', '2026-08-27 14:35:00');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('191', '31', 'loop1', 'For i As Integer = 1 To 5\n    Console.WriteLine(i)\nNext', '0', '00:00', '2026-08-27 14:35:30');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('192', '31', 'loop2', 'Dim sum As Integer = 0\nFor i As Integer = 1 To 10\n    sum = sum + i\nNext\nConsole.WriteLine(sum)', '0', '00:00', '2026-08-27 14:35:51');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('193', '31', 'loop3', 'Dim count As Integer = 3\n\nWhile count > 0\n    Console.WriteLine(count)\n    count = count - 1\nEnd While', '0', '00:00', '2026-08-27 14:36:15');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('194', '31', 'loop4', 'For i As Integer = 2 To 6 Step 2\n    Console.WriteLine(i)\nNext', '0', '00:00', '2026-08-27 14:36:40');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('195', '31', 'loop5', 'Dim x As Integer = 10\nDo\n    Console.WriteLine(x)\n    x = x + 1\nLoop While x < 10', '0', '00:00', '2026-08-27 14:37:06');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('196', '31', 'str1', 'Dim firstName As String\nDim lastName As String\nfirstName = \"John\"\nlastName = \"Doe\"\n\nConsole.WriteLine(firstName & \" \" & lastName)', '0', '00:00', '2026-08-27 14:37:37');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('197', '31', 'str2', 'Dim name As String\nDim age As Integer\nname = \"John\"\nage = 25\n\nConsole.WriteLine(\"Name: \" & name & \", Age: \" & age)', '0', '00:00', '2026-08-27 14:38:02');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('198', '31', 'str3', 'Dim word As String = \"Apple\"\nDim len As Integer = word.Length\nConsole.WriteLine(len)', '0', '00:00', '2026-08-27 14:38:38');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('199', '31', 'str4', 'Dim text As String = \"Programming\"\nDim part As String = text.Substring(0,3)\nConsole.WriteLine(part)', '0', '00:00', '2026-08-27 14:39:32');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('200', '31', 'str5', 'Dim word As String = \"hello\"\nDim upperWord As String = word.ToUpper()\nConsole.WriteLine(upperWord)', '0', '00:00', '2026-08-27 14:40:36');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('201', '31', 'gui1', 'Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    lblMessage.Text = \"Button Clicked!\"\nEnd Sub', '0', '00:00', '2026-08-27 14:41:47');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('202', '31', 'gui2', 'Dim txtName As TextBox\nDim lblDisplay As Label\nDim btnCopy As Button\n\ntxtName.Text = \"John Doe\"\nlblDisplay.Text = \"\"\n\n\' Button Click Event\nSub btnCopy_Click()\n    lblDisplay.Text = txtName.Text\nEnd Sub', '0', '00:00', '2026-08-27 14:42:46');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('203', '31', 'gui3', 'Dim txtNum1 As TextBox\nDim txtNum2 As TextBox\nDim lblResult As Label\nDim btnAdd As Button\n\ntxtNum1.Text = \"10\"\ntxtNum2.Text = \"20\"\nlblResult.Text = \"\"\n\n\' Button Click Event\nSub btnAdd_Click()\n    Dim num1 As Integer\n    Dim num2 As Integer\n    Dim result As Integer\n    \n    \' Convert TextBox text to Integer\n    num1 = CInt(txtNum1.Text)\n    num2 = CInt(txtNum2.Text)\n    \n    result = num1 + num2\n    \n    \' Convert Integer result to String\n    lblResult.Text = CStr(result)\nEnd Sub', '0', '00:00', '2026-08-27 14:43:16');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('204', '31', 'gui4', 'Dim chkAgree As CheckBox\nDim lblStatus As Label\n\nchkAgree.Text = \"I Agree\"\nchkAgree.Checked = False\nlblStatus.Text = \"\"\n\nSub chkAgree_CheckedChanged()\n    If chkAgree.Checked = True Then\n        lblStatus.Text = \"Checked\"\n    Else\n        lblStatus.Text = \"Unchecked\"\n    End If\nEnd Sub', '0', '00:00', '2026-08-27 14:52:17');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('205', '31', 'gui5', 'Dim rdoMale As RadioButton\nDim rdoFemale As RadioButton\nDim lblGender As Label\nDim btnSubmit As Button\n\nrdoMale.Text = \"Male\"\nrdoFemale.Text = \"Female\"\nrdoMale.Checked = True\nrdoFemale.Checked = False\nlblGender.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    If rdoMale.Checked = True Then\n        lblGender.Text = \"Male\"\n    ElseIf rdoFemale.Checked = True Then\n        lblGender.Text = \"Female\"\n    End If\nEnd Sub', '0', '00:00', '2026-08-27 14:53:04');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('206', '31', 'gui6', 'Dim lstFruits As ListBox\nDim lblSelected As Label\nDim btnShow As Button\n\nlstFruits.Items = \"Apple,Banana,Orange\"\nlstFruits.SelectedItem = \"Banana\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnShow_Click()\n    lblSelected.Text = lstFruits.SelectedItem\nEnd Sub\n\n', '2', '00:00', '2026-08-27 15:06:35');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('207', '31', 'gui7', 'Dim cboColors As ComboBox\nDim lblSelected As Label\nDim btnSelect As Button\n\ncboColors.Items = \"Red,Green,Blue\"\ncboColors.SelectedItem = \"Blue\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnSelect_Click()\n    lblSelected.Text = cboColors.SelectedItem\nEnd Sub\n', '5', '00:00', '2026-08-27 15:11:28');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('208', '31', 'gui8', 'Dim chkCheese As CheckBox\nDim chkBacon As CheckBox\nDim lblTotal As Label\nDim btnCalc As Button\n\nchkCheese.Checked = True\nchkBacon.Checked = True\n\n\' Button Click Event\nSub btnCalc_Click()\n    Dim total As Integer = 100\n    \n    If chkCheese.Checked = True Then\n        total = total + 20\n    End If\n    \n    \' Add condition for Bacon (+30)\n    If chkBacon.Checked = True Then\n        total = total + 30\n    End If\n    \n    lblTotal.Text = CStr(total)\nEnd Sub', '0', '00:00', '2026-08-27 15:27:32');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('209', '31', 'gui9', 'Dim txtQty As TextBox\nDim txtPrice As TextBox\nDim lblTotal As Label\nDim btnCalculate As Button\n\ntxtQty.Text = \"5\"\ntxtPrice.Text = \"10\"\n\n\' Button Click Event\nSub btnCalculate_Click()\n    Dim qty As Integer\n    Dim price As Integer\n    Dim total As Integer\n    \n    qty = CInt(txtQty.Text)\n    price = CInt(txtPrice.Text)\n    \n    \' Fix the math operation\n    total = qty * price\n    \n    lblTotal.Text = CStr(total)\nEnd Sub', '0', '00:00', '2026-08-27 15:36:28');
INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `tab_switches`, `time_taken`, `updated_at`) VALUES ('210', '31', 'gui10', 'Dim txtUser As TextBox\nDim txtPass As TextBox\nDim lblMsg As Label\nDim btnLogin As Button\n\ntxtUser.Text = \"admin\"\ntxtPass.Text = \"1234\"\n\nSub btnLogin_Click()\n    \' Check both username and password\n    If txtUser.Text = \"admin\" And txtPass.Text = \"1234\" Then\n        lblMsg.Text = \"Success\"\n    Else\n        lblMsg.Text = \"Failed\"\n    End If\nEnd Sub\n', '3', '00:00', '2026-08-27 15:44:28');

SET FOREIGN_KEY_CHECKS = 1;
