-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: u251839337_elearning
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `achievements`
--

DROP TABLE IF EXISTS `achievements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `achievements`
--

LOCK TABLES `achievements` WRITE;
/*!40000 ALTER TABLE `achievements` DISABLE KEYS */;
INSERT INTO `achievements` VALUES (1,'First Steps','Enrolled in your first course','fa-graduation-cap',50,'enrollments_count',1,'2026-08-12 13:11:39'),(2,'Course Collector','Enrolled in 3 courses','fa-book-open',100,'enrollments_count',3,'2026-08-12 13:11:39'),(3,'Quiz Master','Completed your first quiz','fa-star',50,'quiz_completed_count',1,'2026-08-12 13:11:39'),(4,'Dedicated Learner','Completed 5 quizzes','fa-certificate',150,'quiz_completed_count',5,'2026-08-12 13:11:39');
/*!40000 ALTER TABLE `achievements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activities`
--

DROP TABLE IF EXISTS `activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activities`
--

LOCK TABLES `activities` WRITE;
/*!40000 ALTER TABLE `activities` DISABLE KEYS */;
INSERT INTO `activities` VALUES (1,3,'activity 1','create a time machine','2025-05-31 15:19:23'),(2,5,'activity 1','make a time machine using python','2025-05-31 16:24:40'),(3,5,'Activity 2','create a simple calculator in vb.net','2025-06-01 15:46:27'),(4,4,'TEST 1','test','2025-11-05 09:14:31'),(5,8,'Act 1','just do it','2025-11-18 03:03:19');
/*!40000 ALTER TABLE `activities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_feedback`
--

DROP TABLE IF EXISTS `activity_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  KEY `idx_course` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_feedback`
--

LOCK TABLES `activity_feedback` WRITE;
/*!40000 ALTER TABLE `activity_feedback` DISABLE KEYS */;
INSERT INTO `activity_feedback` VALUES (1,22,5,8,5,'test 123','2025-11-18 15:03:08','2025-11-18 15:03:08');
/*!40000 ALTER TABLE `activity_feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_submissions`
--

DROP TABLE IF EXISTS `activity_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  KEY `student_id` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_submissions`
--

LOCK TABLES `activity_submissions` WRITE;
/*!40000 ALTER TABLE `activity_submissions` DISABLE KEYS */;
INSERT INTO `activity_submissions` VALUES (1,2,14,'uploads/submissions/1748760203_683bf68b25172.pdf','print(\"hello World\"','2025-06-01 14:46:37',97.00,'good job bert?','graded'),(2,2,3,'uploads/submissions/1748762446_683bff4edd6e9.jpg','test','2025-09-18 01:54:58',75.00,'test??','graded'),(3,2,21,'uploads/submissions/1748823683_683cee83ec4ab.docx','Hoy yung mga barkada mo nambabato sa bahay namin!!','2025-06-02 08:21:23',100.00,'Bat ganyan yan?? ulitin mo yan','graded'),(4,3,14,'uploads/submissions/1748827614_683cfdde21965.docx','test','2025-06-02 09:26:54',100.00,'ge','graded'),(5,4,22,'','test','2025-11-05 17:15:05',100.00,'test','graded'),(6,5,22,'uploads/submissions/1770684285_698a7f7de91c7.pdf','test','2026-06-10 16:27:50',100.00,'nice','graded');
/*!40000 ALTER TABLE `activity_submissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `teacher_id` int(11) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `code` varchar(10) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courses`
--

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES (1,2,'','BDC015',NULL),(2,2,'','FD23EA',NULL),(3,12,'science','08096B',NULL),(5,13,'VBX','08E095',NULL),(6,13,'luna','847A09',NULL),(8,11,'LUNA','4A34E4',NULL),(13,8,'dfghj','945E5A',NULL),(14,8,'ghjkl','AEA97A',NULL),(15,8,'dfghj','754E69',NULL),(22,13,'VBX_Luna','75E87F',1),(100,26,'Test','2A9284',NULL),(102,11,'tesr','A31C60',4),(104,11,'new','F55DD6',6);
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `enrollments`
--

DROP TABLE IF EXISTS `enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_enrollment` (`course_id`,`student_id`),
  KEY `student_id` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enrollments`
--

LOCK TABLES `enrollments` WRITE;
/*!40000 ALTER TABLE `enrollments` DISABLE KEYS */;
INSERT INTO `enrollments` VALUES (1,3,3),(4,5,14),(6,5,21),(12,8,15),(8,8,22),(9,8,23),(13,8,24),(10,100,27),(14,102,30),(15,102,31),(17,104,35);
/*!40000 ALTER TABLE `enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leave_requests`
--

DROP TABLE IF EXISTS `leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leave_requests`
--

LOCK TABLES `leave_requests` WRITE;
/*!40000 ALTER TABLE `leave_requests` DISABLE KEYS */;
INSERT INTO `leave_requests` VALUES (1,3,5,'fdadadfad','approved','','2026-08-22 19:04:26','2026-08-22 19:22:59'),(0,3,5,'fghj','approved','','2026-09-08 16:27:28','2026-09-09 03:19:29'),(1,3,5,'fdadadfad','approved','','2026-08-22 19:04:26','2026-08-22 19:22:59');
/*!40000 ALTER TABLE `leave_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lecture_feedback`
--

DROP TABLE IF EXISTS `lecture_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  KEY `idx_course` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lecture_feedback`
--

LOCK TABLES `lecture_feedback` WRITE;
/*!40000 ALTER TABLE `lecture_feedback` DISABLE KEYS */;
INSERT INTO `lecture_feedback` VALUES (3,22,9,8,4,'sample','2025-11-18 03:11:58','2026-02-10 00:44:20'),(4,22,10,8,4,'test','2026-02-09 12:17:48','2026-02-09 12:17:48');
/*!40000 ALTER TABLE `lecture_feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lectures`
--

DROP TABLE IF EXISTS `lectures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lectures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lectures`
--

LOCK TABLES `lectures` WRITE;
/*!40000 ALTER TABLE `lectures` DISABLE KEYS */;
INSERT INTO `lectures` VALUES (1,3,'LECTURE 1','uploads/lectures/1748704363_smartwatch.pdf','2025-05-31 15:12:43'),(2,5,'LECTURE 1','uploads/lectures/1748708660_LEC-4.pptx','2025-05-31 16:24:20'),(3,3,'tesr','easdasdasfasfasf','2025-09-17 16:59:11'),(9,8,'Programming','this is new','2025-11-18 03:10:41'),(10,8,'Sample','uploads/lectures/1770639380_Lessons_2_and_3_VB.NET_Basic_Controls.pdf','2026-02-09 12:16:20'),(11,5,'Conditional Statements','Lectures/Conditional-Statements.pdf','2026-06-15 03:27:03'),(12,5,'Introduction to If...Then...Else','Lectures/_Introduction-to-If...Then...Else.pdf','2026-06-15 03:27:03'),(13,5,'If-elseif-else','Lectures/If-elseif-else.pdf','2026-06-15 03:27:03'),(14,5,'The Select Case Statement','Lectures/The-Select-Case-Statement.pdf','2026-06-15 03:27:03'),(15,8,'Lesson 1','uploads/lectures/1787123604_PHFMD_HANDBOON_AMEE_2.pdf','2026-08-19 07:13:24'),(16,100,'test','this sample activity','2026-08-19 08:01:15');
/*!40000 ALTER TABLE `lectures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lesson_sections`
--

DROP TABLE IF EXISTS `lesson_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lesson_sections`
--

LOCK TABLES `lesson_sections` WRITE;
/*!40000 ALTER TABLE `lesson_sections` DISABLE KEYS */;
INSERT INTO `lesson_sections` VALUES (1,1,1,'Section 1: Installing Visual Studio 2022','<h3>Installing Visual Studio 2022 for VB.NET Development</h3>\r\n<p>Visual Studio 2022 is the recommended IDE for VB.NET programming. It provides a powerful integrated development environment that makes building Windows applications easy.</p>\r\n<h4>System Requirements</h4>\r\n<ul>\r\n<li>Windows 10 version 1903 or higher, or Windows 11</li>\r\n<li>At least 4 GB RAM (8 GB recommended)</li>\r\n<li>800 MB to 210 GB of disk space depending on features</li>\r\n</ul>\r\n<h4>Installation Steps</h4>\r\n<ol>\r\n<li>Go to <strong>visualstudio.microsoft.com</strong> and download the <em>Community Edition</em> (free).</li>\r\n<li>Run the installer and select the <strong>\".NET desktop development\"</strong> workload.</li>\r\n<li>Click Install. The process will take 15–30 minutes depending on your connection.</li>\r\n<li>Once installed, launch Visual Studio 2022 and sign in with a Microsoft account (optional).</li>\r\n</ol>\r\n<p>After installation you should see the Visual Studio start page where you can create or open projects.</p>','Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf',1,'2026-06-10 14:17:37'),(2,1,2,'Section 2: Getting Started with VB.NET Basics','<h3>VB.NET Basics — Your First Program</h3>\r\n<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>\r\n<h4>Creating Your First Project</h4>\r\n<ol>\r\n<li>Open Visual Studio 2022.</li>\r\n<li>Click <strong>\"Create a new project\"</strong>.</li>\r\n<li>Search for <em>\"Windows Forms App\"</em> and select the <strong>VB</strong> version.</li>\r\n<li>Name your project (e.g., <em>HelloWorld</em>) and click <strong>Create</strong>.</li>\r\n</ol>\r\n<h4>The VB.NET IDE Layout</h4>\r\n<ul>\r\n<li><strong>Toolbox</strong> – drag controls (buttons, textboxes) onto your form.</li>\r\n<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor.</li>\r\n<li><strong>Solution Explorer</strong> – view project files.</li>\r\n<li><strong>Code Editor</strong> – write your VB.NET code (double-click a control to open).</li>\r\n</ul>\r\n<h4>Basic Button Code Example</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px\">\r\nPrivate Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click\r\n    MessageBox.Show(\"Hello, World!\")\r\nEnd Sub\r\n</pre>\r\n<p>Run the project with <strong>F5</strong> and click the button to see your first message box!</p>','Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf',2,'2026-06-10 14:17:37'),(3,2,1,'Section 1: Introduction to VB.NET and the IDE','<h3>Visual Basic .NET — Language Overview</h3>\r\n<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>\r\n<h4>Key Features of VB.NET</h4>\r\n<ul>\r\n<li><strong>Object-Oriented</strong> — supports classes, inheritance, and encapsulation.</li>\r\n<li><strong>Event-Driven</strong> — code runs in response to user actions (clicks, key presses).</li>\r\n<li><strong>Easy Syntax</strong> — English-like syntax makes it beginner-friendly.</li>\r\n<li><strong>Integrated with .NET</strong> — access to thousands of .NET libraries.</li>\r\n</ul>\r\n<h4>The Visual Studio 2022 IDE Layout</h4>\r\n<ul>\r\n<li><strong>Toolbox</strong> – drag controls (buttons, textboxes, labels) onto your form.</li>\r\n<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor for controls.</li>\r\n<li><strong>Solution Explorer</strong> – view and manage all project files.</li>\r\n<li><strong>Form Designer</strong> – visual design surface for building your UI.</li>\r\n<li><strong>Code Editor</strong> – write your VB.NET logic (double-click a control to open).</li>\r\n</ul>\r\n<h4>Creating a New Project</h4>\r\n<ol>\r\n<li>Open Visual Studio 2022 and click <strong>Create a new project</strong>.</li>\r\n<li>Search for <em>Windows Forms App</em> and select the <strong>VB</strong> (.NET) version.</li>\r\n<li>Name your project and click <strong>Create</strong>.</li>\r\n<li>The IDE opens with a blank Form1 ready to design.</li>\r\n</ol>','Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf',1,'2026-06-14 04:23:23'),(4,2,2,'Section 2: Basic Controls and Their Properties','<h3>Basic Controls in VB.NET</h3>\r\n<p>Controls are the building blocks of a VB.NET Windows Forms application. You drag them from the <strong>Toolbox</strong> onto your form and customize them via the <strong>Properties Window</strong>.</p>\r\n<h4>Common Controls</h4>\r\n<ul>\r\n<li><strong>Button</strong> – triggers an action when clicked. Key property: <code>Text</code>.</li>\r\n<li><strong>TextBox</strong> – allows users to enter or display text. Key property: <code>Text</code>.</li>\r\n<li><strong>Label</strong> – displays read-only text on the form. Key property: <code>Text</code>.</li>\r\n<li><strong>CheckBox</strong> – a toggle option (checked/unchecked). Key property: <code>Checked</code>.</li>\r\n<li><strong>RadioButton</strong> – lets users pick one option from a group. Key property: <code>Checked</code>.</li>\r\n<li><strong>PictureBox</strong> – displays an image. Key properties: <code>Image</code>, <code>SizeMode</code>.</li>\r\n<li><strong>Timer</strong> – fires events at regular intervals. Key property: <code>Interval</code> (milliseconds).</li>\r\n<li><strong>DateTimePicker</strong> – lets users select a date/time. Key property: <code>Value</code>.</li>\r\n</ul>\r\n<h4>Handling Events</h4>\r\n<p>Double-click any control in the designer to auto-generate its event handler. Example for a Button:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nPrivate Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click\r\n    MessageBox.Show(\"Hello, World!\")\r\nEnd Sub\r\n</pre>\r\n<h4>Key Properties Common to All Controls</h4>\r\n<ul>\r\n<li><code>Name</code> – the variable name used in code.</li>\r\n<li><code>Text</code> – the visible text label.</li>\r\n<li><code>Visible</code> – show or hide the control.</li>\r\n<li><code>Enabled</code> – allow or prevent user interaction.</li>\r\n<li><code>BackColor / ForeColor</code> – background and text color.</li>\r\n<li><code>Font</code> – font style and size.</li>\r\n</ul>','Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf',2,'2026-06-14 04:23:23'),(5,3,1,'Section 1: Variable and Constant Declaration','<h3>Lesson 4: Variable and Constant Declaration</h3>\r\n<p>Variables and constants are essentially \"containers\" for storing data values. In VB.NET, they must be declared before they can be used.</p>\r\n\r\n<h4>Data Types in VB.NET</h4>\r\n<ul>\r\n<li><strong>Integer</strong> – whole numbers (e.g., 10, -5).</li>\r\n<li><strong>Double / Decimal</strong> – numbers with decimals (e.g., 19.99).</li>\r\n<li><strong>String</strong> – text enclosed in double quotes (e.g., \"Hello\").</li>\r\n<li><strong>Boolean</strong> – True or False values.</li>\r\n<li><strong>Char</strong> – a single character (e.g., \"A\").</li>\r\n</ul>\r\n\r\n<h4>Declaring Variables</h4>\r\n<p>Use the <code>Dim</code> keyword to declare a variable whose user-facing value can change during execution.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim age As Integer = 25\r\nDim name As String = \"John Doe\"\r\n</pre>\r\n\r\n<h4>Declaring Constants</h4>\r\n<p>Use the <code>Const</code> keyword to declare a value that cannot be changed once the program is running.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nConst PI As Double = 3.14159\r\nConst VAT_RATE As Decimal = 0.12\r\n</pre>\r\n\r\n<h4>Naming Rules</h4>\r\n<ul>\r\n<li>Must begin with a letter or underscore.</li>\r\n<li>Cannot contain spaces or special characters like @, #, %.</li>\r\n<li>Cannot be a reserved keyword (like Dim, Sub, Integer).</li>\r\n</ul>','Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf',1,'2026-06-14 04:35:01'),(6,3,2,'Section 2: Operators and Data Formats','<h3>Lesson 5: Visual Basic Operators and Data Formats</h3>\r\n<p>Operators are symbols used to perform operations on variables and values.</p>\r\n\r\n<h4>Arithmetic Operators</h4>\r\n<ul>\r\n<li><strong>+</strong> (Addition)</li>\r\n<li><strong>-</strong> (Subtraction)</li>\r\n<li><strong>*</strong> (Multiplication)</li>\r\n<li><strong>/</strong> (Division)</li>\r\n<li><strong>Mod</strong> (Modulo / Remainder)</li>\r\n<li><strong>^</strong> (Exponentiation)</li>\r\n</ul>\r\n\r\n<h4>Assignment Operators</h4>\r\n<p>Used to assign values to variables, often combined with arithmetic.</p>\r\n<ul>\r\n<li><strong>=</strong> (Assign)</li>\r\n<li><strong>+=</strong> (Add and assign, e.g., <code>x += 5</code> is same as <code>x = x + 5</code>)</li>\r\n<li><strong>-=</strong> (Subtract and assign)</li>\r\n</ul>\r\n\r\n<h4>Relational & Logical Operators</h4>\r\n<ul>\r\n<li><strong>Relational:</strong> <code>=</code> (Equal), <code>&lt;&gt;</code> (Not Equal), <code>&gt;</code>, <code>&lt;</code>, <code>&gt;=</code>, <code>&lt;=</code></li>\r\n<li><strong>Logical:</strong> <code>And</code>, <code>Or</code>, <code>Not</code>, <code>AndAlso</code>, <code>OrElse</code></li>\r\n</ul>\r\n\r\n<h4>Data Formatting</h4>\r\n<p>You can format numbers as currencies, percentages, or customize date displays using the <code>.ToString()</code> method or built-in functions like <code>FormatCurrency()</code>.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim price As Decimal = 1500\r\nMessageBox.Show(FormatCurrency(price)) \' Displays: $1,500.00\r\n</pre>','Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf',2,'2026-06-14 04:35:01'),(7,3,3,'Section 3: Exception Handling','<h3>Lesson 6: Exception Handling</h3>\r\n<p>Exception handling ensures your program doesn\'t crash when it encounters an unexpected error (like dividing by zero or entering text instead of a number).</p>\r\n\r\n<h4>The Try...Catch Block</h4>\r\n<p>The standard way to handle errors in VB.NET is using a Try...Catch structure.</p>\r\n\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nTry\r\n    \' Code that might cause an error\r\n    Dim result As Integer = 10 / 0\r\nCatch ex As Exception\r\n    \' Code that runs if an error occurs\r\n    MessageBox.Show(\"An error occurred: \" & ex.Message)\r\nFinally\r\n    \' Code that always runs (optional)\r\nEnd Try\r\n</pre>\r\n\r\n<h4>Using MessageBox for Alerts</h4>\r\n<p>The <code>MessageBox.Show()</code> method is effectively used within Catch blocks to inform the user what went wrong without breaking the application flow.</p>','Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf',3,'2026-06-14 04:35:01'),(8,4,1,'Section 1: Relational & Logical Operators','<h3>Lesson 7: Relational Operators and Logical Operators</h3>\r\n<p>Decision making is a crucial aspect of programming. Before jumping into \"If Statements\", we must fully understand the operators used to compare values and evaluate logic.</p>\r\n\r\n<h4>Relational (Comparison) Operators</h4>\r\n<p>These operators compare two values and result in either <b>True</b> or <b>False</b>.</p>\r\n<ul>\r\n<li><strong>=</strong> : Equal to</li>\r\n<li><strong>&lt;&gt;</strong> : Not equal to</li>\r\n<li><strong>&gt;</strong> : Greater than</li>\r\n<li><strong>&lt;</strong> : Less than</li>\r\n<li><strong>&gt;=</strong> : Greater than or equal to</li>\r\n<li><strong>&lt;=</strong> : Less than or equal to</li>\r\n</ul>\r\n\r\n<h4>Logical Operators</h4>\r\n<p>These operators let you combine multiple conditions.</p>\r\n<ul>\r\n<li><strong>And</strong> : True only if ALL conditions are true.</li>\r\n<li><strong>Or</strong> : True if AT LEAST ONE condition is true.</li>\r\n<li><strong>Not</strong> : Reverses the logical state (True becomes False).</li>\r\n<li><strong>AndAlso</strong> : Short-circuiting version of And (stops checking if the first condition is false).</li>\r\n<li><strong>OrElse</strong> : Short-circuiting version of Or.</li>\r\n</ul>','Lectures/Conditional-Statements.pdf',1,'2026-06-15 03:38:47'),(9,4,2,'Section 2: The If Statement','<h3>Lesson 8: The If Statement</h3>\r\n<p>The <code>If</code> condition evaluates an expression. If the expression is true, it executes the code block inside it. If it is false, it skips the code block.</p>\r\n\r\n<h4>Simple If Statement</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf grade >= 75 Then\r\n    MessageBox.Show(\"You passed!\")\r\nEnd If\r\n</pre>\r\n\r\n<h4>If...Else Statement</h4>\r\n<p>Provides a two-way branch. If the condition is true, block 1 executes. Otherwise, block 2 executes.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf age >= 18 Then\r\n    MessageBox.Show(\"You are an adult.\")\r\nElse\r\n    MessageBox.Show(\"You are a minor.\")\r\nEnd If\r\n</pre>','Lectures/_Introduction-to-If...Then...Else.pdf',2,'2026-06-15 03:38:47'),(10,4,3,'Section 3: If...ElseIf...Else Statement','<h3>If...ElseIf...Else Statement</h3>\r\n<p>When you have multiple, distinct conditions to check, the <code>If...ElseIf...Else</code> ladder is the perfect tool.</p>\r\n\r\n<h4>Structure</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf grade >= 90 Then\r\n    MessageBox.Show(\"Excellent!\")\r\nElseIf grade >= 80 Then\r\n    MessageBox.Show(\"Good!\")\r\nElseIf grade >= 75 Then\r\n    MessageBox.Show(\"Passed!\")\r\nElse\r\n    MessageBox.Show(\"Failed.\")\r\nEnd If\r\n</pre>\r\n\r\n<p>The program checks conditions from top to bottom. The first True condition it finds will be executed, and the rest will be completely ignored, even if subsequent conditions are also True.</p>','Lectures/If-elseif-else.pdf',3,'2026-06-15 03:38:47'),(11,4,4,'Section 4: The Select Case Statement','<h3>The Select Case Statement</h3>\r\n<p>When you need to test a single variable against many different possible exact values, `Select Case` is often cleaner and easier to read than a massive chain of `ElseIf` statements.</p>\r\n\r\n<h4>Structure</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nSelect Case fruitNumber\r\n    Case 1\r\n        MessageBox.Show(\"Apple\")\r\n    Case 2\r\n        MessageBox.Show(\"Banana\")\r\n    Case 3\r\n        MessageBox.Show(\"Orange\")\r\n    Case Else\r\n        MessageBox.Show(\"Unknown fruit\")\r\nEnd Select\r\n</pre>\r\n\r\n<p>You can also check ranges or lists of items:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nSelect Case age\r\n    Case 0 To 12\r\n        MessageBox.Show(\"Child\")\r\n    Case 13, 14, 15, 16, 17, 18, 19\r\n        MessageBox.Show(\"Teenager\")\r\n    Case Is > 19\r\n        MessageBox.Show(\"Adult\")\r\nEnd Select\r\n</pre>','Lectures/The-Select-Case-Statement.pdf',4,'2026-06-15 03:38:47'),(12,5,1,'Section 1: Introduction to Arrays','<h3>Lesson 11: Introduction to Arrays</h3>\r\n<p>An array is a collection of variables of the same type, referenced by a common name. Arrays allow you to store multiple items under one variable name, reducing the need to declare dozens of individual variables.</p>\r\n\r\n<h4>Declaring Arrays</h4>\r\n<p>To declare an array in VB.NET, specify the array name, index limits, and data type:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim scores(4) As Integer\r\n</pre>\r\n<p>This declares an array of 5 elements, because indexing starts at <b>0</b>. The indexes are 0, 1, 2, 3, and 4.</p>\r\n\r\n<h4>Assigning and Accessing Values</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nscores(0) = 90\r\nscores(1) = 85\r\nDim firstScore As Integer = scores(0)\r\n</pre>','Lectures/2D-Lesson-VBEx.pdf',1,'2026-07-31 07:24:23'),(13,5,2,'Section 2: 2D Arrays — Detailed Lesson','<h3>Lesson 12: 2D Arrays</h3>\r\n<p>A two-dimensional (2D) array represents a table of values consisting of rows and columns. In VB.NET, you specify both row and column boundaries during declaration.</p>\r\n\r\n<h4>Declaring 2D Arrays</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim matrix(2, 3) As Integer\r\n</pre>\r\n<p>This declares a matrix with 3 rows (indices 0 to 2) and 4 columns (indices 0 to 3), for a total of 12 elements.</p>\r\n\r\n<h4>Accessing 2D Array Fields</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nmatrix(0, 0) = 10\r\nmatrix(1, 2) = 25\r\nDim val As Integer = matrix(1, 2)\r\n</pre>','Lectures/2D-Arrays.pdf',2,'2026-07-31 07:24:23'),(14,5,3,'Section 3: Static vs. Dynamic Arrays','<h3>Lesson 13: Static vs. Dynamic Arrays</h3>\r\n<p>In VB.NET, arrays can either be static (fixed-size) or dynamic (resizable at runtime).</p>\r\n\r\n<h4>Dynamic Arrays</h4>\r\n<p>If you don\'t specify the size during declaration, the array is dynamic:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim students() As String\r\n</pre>\r\n\r\n<h4>ReDim Statement</h4>\r\n<p>Use the <code>ReDim</code> statement to allocate number of elements at runtime:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nReDim students(9) \' Resize to 10 elements\r\n</pre>\r\n<p><strong>Note:</strong> Calling ReDim clears all existing values in the array! To preserve existing data, use the <code>Preserve</code> keyword:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nReDim Preserve students(14)\r\n</pre>','Lectures/Static-vs.-Dynamic-Lesson-VBEx.pdf',3,'2026-07-31 07:24:24'),(15,5,4,'Section 4: ListBox with Arrays','<h3>Lesson 14: ListBox with Arrays</h3>\r\n<p>A ListBox control is used to display a list of items to the user. Combining ListBox controls with arrays is a powerful way to list and manage collections of values.</p>\r\n\r\n<h4>Adding Array Items to a ListBox</h4>\r\n<p>Loop through the array and add elements to the ListBox <code>Items</code> collection:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim fruits() As String = {\"Apple\", \"Banana\", \"Orange\"}\r\nFor i As Integer = 0 To fruits.Length - 1\r\n    ListBox1.Items.Add(fruits(i))\r\nNext\r\n</pre>\r\n\r\n<h4>Clearing ListBox Items</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nListBox1.Items.Clear()\r\n</pre>','Lectures/Listbox-lesson_vbex.pdf',4,'2026-07-31 07:24:24');
/*!40000 ALTER TABLE `lesson_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_attempt_answers`
--

DROP TABLE IF EXISTS `quiz_attempt_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_attempt_answers`
--

LOCK TABLES `quiz_attempt_answers` WRITE;
/*!40000 ALTER TABLE `quiz_attempt_answers` DISABLE KEYS */;
INSERT INTO `quiz_attempt_answers` VALUES (1,1,1,'A',1,'a'),(2,3,2,'A',1,'bert'),(3,3,3,'C',1,'asibor'),(4,4,4,'D',1,'magelan'),(5,4,5,'A',1,'bert'),(6,4,6,'C',1,'2'),(7,5,7,'A',1,'Visual Basic'),(8,6,8,'B',1,'bert'),(9,6,9,'VENIDA',1,'VENIDA'),(10,7,10,'What',1,'What'),(11,8,11,'(Incorrect Answer)',0,'What'),(12,9,12,'(Incorrect Answer)',0,'When'),(13,10,13,'B',1,'b'),(14,11,14,'C',1,'tama'),(15,11,15,'A',1,'tana'),(16,12,16,'venida',1,'venida');
/*!40000 ALTER TABLE `quiz_attempt_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_attempts`
--

DROP TABLE IF EXISTS `quiz_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` int(11) NOT NULL,
  `total_questions` int(11) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attempt` (`student_id`,`quiz_id`),
  KEY `quiz_id` (`quiz_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_attempts`
--

LOCK TABLES `quiz_attempts` WRITE;
/*!40000 ALTER TABLE `quiz_attempts` DISABLE KEYS */;
INSERT INTO `quiz_attempts` VALUES (1,3,1,1,1,'2025-05-31 15:47:59'),(2,14,2,1,2,'2025-05-31 16:29:04'),(3,3,2,2,2,'2025-06-01 07:20:29'),(4,14,3,3,3,'2025-06-01 16:14:52'),(5,14,4,1,1,'2025-06-02 01:31:34'),(6,22,8,2,2,'2025-11-17 08:30:25'),(7,22,9,1,1,'2025-11-18 03:06:29'),(8,22,10,0,1,'2025-11-18 03:09:05'),(9,22,11,0,1,'2025-11-18 03:09:20'),(10,22,12,1,1,'2026-02-01 11:40:56'),(11,22,13,2,2,'2026-02-01 11:44:36'),(12,22,14,1,1,'2026-08-22 04:42:03');
/*!40000 ALTER TABLE `quiz_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_choices`
--

DROP TABLE IF EXISTS `quiz_choices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_choices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `choice_text` text NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_choices`
--

LOCK TABLES `quiz_choices` WRITE;
/*!40000 ALTER TABLE `quiz_choices` DISABLE KEYS */;
INSERT INTO `quiz_choices` VALUES (1,1,'a',1),(2,1,'b',0),(3,1,'c',0),(4,1,'d',0),(5,2,'bert',1),(6,2,'jester',0),(7,2,'asibor',0),(8,2,'joanna',0),(9,3,'bert',0),(10,3,'jester',0),(11,3,'asibor',1),(12,3,'joanna',0),(21,4,'asibor',0),(22,4,'vincent',0),(23,4,'mark',0),(24,4,'magelan',1),(25,5,'bert',1),(26,5,'jester',0),(27,5,'joanna',0),(28,5,'asibor',0),(29,6,'3',0),(30,6,'535',0),(31,6,'2',1),(32,6,'93',0),(33,7,'Visual Basic',1),(34,7,'Visual Back',0),(35,7,'Visual Barrier',0),(36,7,'Visual Barricade',0),(37,8,'bert',0),(38,8,'bert',1),(39,8,'sac',0),(40,8,'dsad',0),(41,9,'VENIDA',1),(42,10,'What',1),(43,11,'What',1),(44,11,'How',0),(45,11,'Why',1),(46,11,'When',0),(47,12,'When',1),(48,13,'a',0),(49,13,'b',1),(50,13,'c',0),(51,13,'d',0),(52,14,'q',0),(53,14,'a',0),(54,14,'tama',1),(55,14,'fa',0),(56,15,'tana',1),(57,15,'faf',0),(58,15,'ag',0),(59,15,'vcv',0),(60,16,'venida',1);
/*!40000 ALTER TABLE `quiz_choices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_questions`
--

DROP TABLE IF EXISTS `quiz_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` varchar(20) DEFAULT 'multiple',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_questions`
--

LOCK TABLES `quiz_questions` WRITE;
/*!40000 ALTER TABLE `quiz_questions` DISABLE KEYS */;
INSERT INTO `quiz_questions` VALUES (1,1,'test','multiple'),(2,2,'sino ang gumawa nito?','multiple'),(3,2,'sino ang kupal dito?','multiple'),(4,3,'sino pumatay kay lapu-lapu','multiple'),(5,3,'sino ang pogi','multiple'),(6,3,'what is 1+1','multiple'),(7,4,'What\'s VB?','multiple'),(8,8,'Test1','multiple'),(9,8,'bert','identification'),(10,9,'What is?','identification'),(11,10,'What is?','multiple'),(12,11,'When is?','identification'),(13,12,'pogi','multiple'),(14,13,'Test 1','multiple'),(15,13,'test3','multiple'),(16,14,'test 124','identification');
/*!40000 ALTER TABLE `quiz_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quizzes`
--

DROP TABLE IF EXISTS `quizzes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quizzes`
--

LOCK TABLES `quizzes` WRITE;
/*!40000 ALTER TABLE `quizzes` DISABLE KEYS */;
INSERT INTO `quizzes` VALUES (1,3,'quiz 1',NULL,'2025-05-31 15:31:11'),(2,5,'quiz 1',NULL,'2025-05-31 16:28:24'),(3,5,'Quiz 2',NULL,'2025-06-01 15:44:40'),(4,5,'Q3',NULL,'2025-06-02 01:30:55'),(8,4,'Q3',NULL,'2025-11-17 08:27:38'),(9,8,'Q1',NULL,'2025-11-18 03:05:56'),(10,8,'Q2',NULL,'2025-11-18 03:07:02'),(11,8,'Q3',NULL,'2025-11-18 03:07:28'),(12,8,'QUIZ 4',NULL,'2025-11-19 15:21:59'),(13,8,'TEST',NULL,'2026-02-01 11:43:57'),(14,8,'test quiz',NULL,'2026-08-22 04:40:21');
/*!40000 ALTER TABLE `quizzes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `section_quiz_attempts`
--

DROP TABLE IF EXISTS `section_quiz_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `section_quiz_attempts`
--

LOCK TABLES `section_quiz_attempts` WRITE;
/*!40000 ALTER TABLE `section_quiz_attempts` DISABLE KEYS */;
INSERT INTO `section_quiz_attempts` VALUES (1,3,1,3,3,1,'2026-06-10 14:41:27'),(2,3,2,2,3,1,'2026-06-10 14:57:08'),(3,3,3,2,3,1,'2026-06-14 04:26:31'),(4,3,4,2,3,1,'2026-06-14 04:27:47'),(5,3,5,2,3,1,'2026-06-14 04:39:42'),(6,3,8,2,3,1,'2026-06-15 07:38:56'),(7,3,6,2,3,1,'2026-07-27 11:30:57'),(8,3,7,3,3,1,'2026-07-27 11:32:44'),(9,3,9,3,3,1,'2026-07-27 11:35:09'),(10,3,12,3,3,1,'2026-07-31 07:32:39'),(11,35,1,2,3,1,'2026-09-09 03:33:09'),(12,35,2,2,3,1,'2026-09-09 03:33:43'),(13,35,3,2,3,1,'2026-09-09 05:39:56'),(14,35,4,2,3,1,'2026-09-09 05:40:37');
/*!40000 ALTER TABLE `section_quiz_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `section_quiz_choices`
--

DROP TABLE IF EXISTS `section_quiz_choices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `section_quiz_choices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `choice_text` varchar(500) NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `question_id` (`question_id`)
) ENGINE=InnoDB AUTO_INCREMENT=157 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `section_quiz_choices`
--

LOCK TABLES `section_quiz_choices` WRITE;
/*!40000 ALTER TABLE `section_quiz_choices` DISABLE KEYS */;
INSERT INTO `section_quiz_choices` VALUES (1,1,'.NET desktop development',1),(2,1,'ASP.NET and web development',0),(3,1,'Mobile development',0),(4,1,'Game development with Unity',0),(5,2,'Windows 7',0),(6,2,'Windows 8.1',0),(7,2,'Windows 10 version 1903',1),(8,2,'Windows XP',0),(9,3,'True',1),(10,3,'False',0),(11,3,'Only for students',0),(12,3,'Only in trial mode',0),(13,4,'Internal Development Engine',0),(14,4,'Integrated Development Environment',1),(15,4,'Internet Design Extension',0),(16,4,'Interface Design Editor',0),(17,5,'Solution Explorer',0),(18,5,'Properties Window',0),(19,5,'Toolbox',1),(20,5,'Output Window',0),(21,6,'F5',1),(22,7,'Visual Browser .NET',0),(23,7,'Visual Basic .NET',1),(24,7,'Visual Build .NET',0),(25,7,'Virtual Basic .NET',0),(26,8,'Properties Window',0),(27,8,'Solution Explorer',0),(28,8,'Toolbox',1),(29,8,'Output Window',0),(30,9,'Code Editor',0),(31,9,'Form Designer',1),(32,9,'Class View',0),(33,9,'Server Explorer',0),(34,10,'Label',0),(35,10,'Button',0),(36,10,'TextBox',1),(37,10,'PictureBox',0),(38,11,'ImageBox',0),(39,11,'PictureBox',1),(40,11,'PhotoBox',0),(41,11,'DrawBox',0),(42,12,'Interval',1),(43,13,'Const',0),(44,13,'Dim',1),(45,13,'Var',0),(46,13,'Let',0),(47,14,'Integer',0),(48,14,'Boolean',0),(49,14,'String',1),(50,14,'Double',0),(51,15,'Const',1),(52,16,'*',0),(53,16,'^',1),(54,16,'**',0),(55,16,'Exp',0),(56,17,'=',0),(57,17,'+',0),(58,17,'And',1),(59,17,'<>',0),(60,18,'FormatCurrency',1),(61,19,'Try',1),(62,19,'Catch',0),(63,19,'When',0),(64,19,'Finally',0),(65,20,'Try',0),(66,20,'Catch',1),(67,20,'Finally',0),(68,20,'If',0),(69,21,'MessageBox.Show',1),(70,22,'!=',0),(71,22,'<>',1),(72,22,'!==',0),(73,22,'NOT_EQ',0),(74,23,'Or',0),(75,23,'AndAlso',0),(76,23,'And',1),(77,23,'Not',0),(78,24,'OrElse',1),(79,25,'If...Else',1),(80,25,'If',0),(81,25,'Select Case',0),(82,25,'For...Next',0),(83,26,'End If',1),(84,27,'It crashes',0),(85,27,'It skips the block',1),(86,27,'It runs anyway',0),(87,27,'It prompts the user',0),(88,28,'ElseIf',1),(89,29,'Yes',0),(90,29,'No',1),(91,29,'Depends on the compiler',0),(92,29,'Only if it is also True',0),(93,30,'If',0),(94,30,'ElseIf',0),(95,30,'Else',1),(96,30,'End If',0),(97,31,'End Select',1),(98,32,'Case 0 To 10',1),(99,32,'Case 0-10',0),(100,32,'Case Range(0,10)',0),(101,32,'Case In 0...10',0),(102,33,'Otherwise',0),(103,33,'Case Else',1),(104,33,'Default',0),(105,33,'None',0),(106,34,'0',1),(107,34,'1',0),(108,34,'-1',0),(109,34,'Any number',0),(110,35,'Create',0),(111,35,'Dim',1),(112,35,'Array',0),(113,35,'Define',0),(114,36,'Length',1),(115,37,'Dim arr(2, 3) As Integer',1),(116,37,'Dim arr(3, 4) As Integer',0),(117,37,'Dim arr[3][4] As Integer',0),(118,37,'Dim arr(3; 4) As Integer',0),(119,38,'Row-index',1),(120,38,'Column-index',0),(121,38,'Value',0),(122,38,'Length',0),(123,39,'Nested loops',1),(124,40,'ReDim',1),(125,40,'Resize',0),(126,40,'pres',0),(127,40,'Dim',0),(128,41,'Preserve',1),(129,41,'Keep',0),(130,41,'Save',0),(131,41,'Hold',0),(132,42,'Yes',0),(133,42,'No',1),(134,42,'Only if the array is empty',0),(135,42,'Only for 1D arrays',0),(136,43,'Items',1),(137,43,'List',0),(138,43,'Text',0),(139,43,'Values',0),(140,44,'Clear',1),(141,45,'SelectedIndex',1),(142,45,'SelectedItem',0),(143,45,'ItemIndex',0),(144,45,'SelectedIndexes',0),(145,46,'test1',1),(146,46,'mai',0),(147,46,'mali',0),(148,46,'mali',0),(149,47,'test',1),(150,47,'test',0),(151,47,'test',0),(152,47,'test',0),(153,48,'test',0),(154,48,'test',0),(155,48,'test',0),(156,48,'test',0);
/*!40000 ALTER TABLE `section_quiz_choices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `section_quiz_questions`
--

DROP TABLE IF EXISTS `section_quiz_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `section_quiz_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple','identification') DEFAULT 'multiple',
  PRIMARY KEY (`id`),
  KEY `section_quiz_id` (`section_quiz_id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `section_quiz_questions`
--

LOCK TABLES `section_quiz_questions` WRITE;
/*!40000 ALTER TABLE `section_quiz_questions` DISABLE KEYS */;
INSERT INTO `section_quiz_questions` VALUES (1,1,'Which workload should be selected when installing VS 2022 for VB.NET?','multiple'),(2,1,'What is the minimum Windows version required to run Visual Studio 2022?','multiple'),(3,1,'Visual Studio 2022 Community Edition is free to download.','multiple'),(4,2,'What does IDE stand for?','multiple'),(5,2,'Which panel in VS 2022 allows you to drag controls onto a form?','multiple'),(6,2,'What keyboard shortcut runs (starts) a VB.NET project in Visual Studio?','identification'),(7,3,'What does VB.NET stand for?','multiple'),(8,3,'Which window in Visual Studio allows you to drag controls onto a form?','multiple'),(9,3,'What is the name of the visual surface where you design your form in Visual Studio?','multiple'),(10,4,'Which control allows a user to enter text in a VB.NET form?','multiple'),(11,4,'Which control is used to display an image in VB.NET?','multiple'),(12,4,'What property of a Timer control sets how often its event fires (in milliseconds)?','identification'),(13,5,'Which keyword is used to declare a variable whose value can change?','multiple'),(14,5,'Which data type is best for storing text like a name?','multiple'),(15,5,'Which keyword is used to declare a value that cannot be changed?','identification'),(16,6,'What operator is used for Exponentiation in VB.NET?','multiple'),(17,6,'Which is a Logical operator?','multiple'),(18,6,'What function can format a number as currency?','identification'),(19,7,'Which block contains the code that might cause an error?','multiple'),(20,7,'Which block runs if an error actually occurs?','multiple'),(21,7,'What method is commonly used to inform the user of an error in Windows Forms?','identification'),(22,8,'What operator does VB.NET use for \"Not Equal to\"?','multiple'),(23,8,'Which logical operator requires ALL conditions to be True?','multiple'),(24,8,'What is the short-circuiting version of Or?','identification'),(25,9,'What represents the two-way decision making structure?','multiple'),(26,9,'What keyword ends an If block?','identification'),(27,9,'Which block runs if the condition in a simple If is False and there is no Else block?','multiple'),(28,10,'What keyword is used to chain multiple conditions after an initial If?','identification'),(29,10,'If the first condition is True, will the next ElseIf condition be checked in VB.NET?','multiple'),(30,10,'In an If...ElseIf...Else ladder, which block acts as the fallback if all conditions fail?','multiple'),(31,11,'What keyword ends a Select Case structure?','identification'),(32,11,'Which of these allows you to check a range of numbers in a Select Case?','multiple'),(33,11,'What acts as the final fallback in a Select Case (similar to Else)?','multiple'),(34,12,'What is the default first index (lower bound) of an array in VB.NET?','multiple'),(35,12,'Which keyword is used to declare an array in VB.NET?','multiple'),(36,12,'What property returns the total number of elements in an array?','identification'),(37,13,'Which declaration establishes a 2D array with 3 rows and 4 columns?','multiple'),(38,13,'What does the first index represent in an access like arr(x, y)?','multiple'),(39,13,'What control structure is typically nested to traverse all elements of a 2D array?','identification'),(40,14,'Which statement is used to allocate space or resize a dynamic array at runtime?','multiple'),(41,14,'What keyword must be specified with ReDim to keep the existing values of the array?','multiple'),(42,14,'Can the number of dimensions of an array be changed using ReDim?','multiple'),(43,15,'Which ListBox property returns the collection of items to which you can add elements?','multiple'),(44,15,'What method removes all elements from a ListBox?','identification'),(45,15,'Which property returns the index of the currently selected element in a ListBox?','multiple'),(46,16,'test','multiple'),(47,17,'test','multiple'),(48,18,'test','multiple');
/*!40000 ALTER TABLE `section_quiz_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `section_quizzes`
--

DROP TABLE IF EXISTS `section_quizzes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `section_quizzes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `pass_score` int(11) DEFAULT 60,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `section_id` (`section_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `section_quizzes`
--

LOCK TABLES `section_quizzes` WRITE;
/*!40000 ALTER TABLE `section_quizzes` DISABLE KEYS */;
INSERT INTO `section_quizzes` VALUES (1,1,'Section 1 Quiz: Installing Visual Studio',60,'2026-06-10 14:17:37'),(2,2,'Section 2 Quiz: VB.NET Basics',60,'2026-06-10 14:17:37'),(3,3,'Quiz: VB.NET Environment and IDE',60,'2026-06-14 04:23:23'),(4,4,'Quiz: Basic Controls in VB.NET',60,'2026-06-14 04:23:23'),(5,5,'Quiz: Variables and Constants',60,'2026-06-14 04:35:01'),(6,6,'Quiz: Operators and Formats',60,'2026-06-14 04:35:01'),(7,7,'Quiz: Exception Handling',60,'2026-06-14 04:35:01'),(8,8,'Quiz: Operators',60,'2026-06-15 03:38:47'),(9,9,'Quiz: If Statements',60,'2026-06-15 03:38:47'),(10,10,'Quiz: ElseIf Ladders',60,'2026-06-15 03:38:47'),(11,11,'Quiz: Select Case',60,'2026-06-15 03:38:47'),(12,12,'Quiz: Introduction to Arrays',60,'2026-07-31 07:24:24'),(13,13,'Quiz: 2D Arrays',60,'2026-07-31 07:24:24'),(14,14,'Quiz: Static vs. Dynamic Arrays',60,'2026-07-31 07:24:24'),(15,15,'Quiz: ListBox with Arrays',60,'2026-07-31 07:24:24');
/*!40000 ALTER TABLE `section_quizzes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sections`
--

DROP TABLE IF EXISTS `sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `grade_level` varchar(20) NOT NULL DEFAULT 'Grade 7',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sections`
--

LOCK TABLES `sections` WRITE;
/*!40000 ALTER TABLE `sections` DISABLE KEYS */;
INSERT INTO `sections` VALUES (1,'Luna','2026-09-08 16:31:45'),(2,'Rizal','2026-09-08 16:31:45'),(3,'Mabini','2026-09-08 16:31:45'),(4,'Palma','2026-09-08 16:31:45'),(5,'Bonifacio','2026-09-08 16:31:45'),(6,'grade 11','2026-09-08 16:31:45'),(1,'Luna','2026-08-22 18:42:09'),(2,'Rizal','2026-08-22 18:42:09'),(3,'Mabini','2026-08-22 18:42:09'),(4,'Palma','2026-08-22 18:42:09'),(5,'Bonifacio','2026-08-22 18:42:09'),(6,'grade 11','2026-08-22 18:42:09');
/*!40000 ALTER TABLE `sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_section_progress`
--

DROP TABLE IF EXISTS `student_section_progress`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_section_progress` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `unlocked` tinyint(1) DEFAULT 0,
  `unlocked_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_entry` (`student_id`,`section_id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_section_progress`
--

LOCK TABLES `student_section_progress` WRITE;
/*!40000 ALTER TABLE `student_section_progress` DISABLE KEYS */;
INSERT INTO `student_section_progress` VALUES (1,3,1,1,'2026-06-10 14:41:27'),(2,3,2,1,'2026-06-10 14:57:08'),(4,3,3,1,'2026-06-14 04:26:31'),(5,3,4,1,'2026-06-14 04:27:47'),(7,3,5,1,'2026-06-14 04:39:42'),(8,3,6,1,'2026-07-27 11:30:57'),(9,3,8,1,'2026-06-15 07:38:56'),(10,3,9,1,'2026-07-27 11:35:09'),(12,3,7,1,'2026-07-27 11:32:44'),(15,3,10,1,'2026-07-27 11:35:09'),(16,3,12,1,'2026-07-31 07:32:39'),(17,3,13,1,'2026-07-31 07:32:39'),(18,35,1,1,'2026-09-09 03:33:09'),(19,35,2,1,'2026-09-09 03:33:43'),(21,35,3,1,'2026-09-09 05:39:56'),(22,35,4,1,'2026-09-09 05:40:37');
/*!40000 ALTER TABLE `student_section_progress` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_simulations`
--

DROP TABLE IF EXISTS `student_simulations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_simulations` (
  `student_id` int(11) NOT NULL,
  `last_code` text DEFAULT NULL,
  PRIMARY KEY (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_simulations`
--

LOCK TABLES `student_simulations` WRITE;
/*!40000 ALTER TABLE `student_simulations` DISABLE KEYS */;
INSERT INTO `student_simulations` VALUES (14,'');
/*!40000 ALTER TABLE `student_simulations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `student_no` varchar(20) NOT NULL,
  `grade_section` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `students`
--

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES (1,3,'nawaf jose','202204747','9 sampaguita');
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_achievements`
--

DROP TABLE IF EXISTS `user_achievements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_achievement` (`user_id`,`achievement_id`),
  KEY `achievement_id` (`achievement_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_achievements`
--

LOCK TABLES `user_achievements` WRITE;
/*!40000 ALTER TABLE `user_achievements` DISABLE KEYS */;
INSERT INTO `user_achievements` VALUES (1,35,1,'2026-09-08 05:54:25'),(2,3,1,'2026-09-08 14:02:06');
/*!40000 ALTER TABLE `user_achievements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `student_number` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `grade_section` varchar(50) DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `department` varchar(100) DEFAULT '',
  `bio` text DEFAULT NULL,
  `office_hours` varchar(255) DEFAULT '',
  `last_login` datetime DEFAULT NULL,
  `email_notifications` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (2,'bert','$2y$10$u/zJAdmYfJZi1i/i7fD7geU0PALdbG34xuHcYNxkAhrU8.R7E.KOC','teacher','gilbert venida',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(3,'jose','$2y$10$VMQ2dl59X00NsQbrhi6fqOQYfa8bYYlRHVvww1PpzeFQwuHy6lu4e','student','nawaf jose','260001','aniverse@gmail.com','Luna','uploads/avatars/avatar_3_1788925526.jpg','',NULL,'',NULL,1),(6,'admin','$2y$10$BmOYMQGSZkGxLkMFBjb.COlPvBJ250uVXd4/Ihs0ooyQzVNRnVYjK','admin',NULL,NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(8,'asibor','$2y$10$UBKukqmsp2I/VVqz4V75p.nfSF/JIh08saufsXue5pDzBuGv25pTm','teacher','mark vincent',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(11,'teacher1','$2y$10$QiXJsN7iSYe6FksEiNGK9uQPMjtHWdY2u6SFCNict2CXCC9LjBwYW','teacher','alyssa',NULL,'',NULL,NULL,'it',NULL,'2-3','2026-09-10 01:26:46',1),(12,'teacher2','$2y$10$QFK6AX.1C2nkrj848zf8je7K3hrsiKhrUyuBLhbRURUA/iOcrRfAm','teacher','teacher2',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(13,'teacher3','$2y$10$Yk5rYUAQGi5SadhXCS7aW.eqBdmlig7NOIIdCeTAwN77FiwBnp.Qm','teacher','teacher 3',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(14,'berthings','$2y$10$KUWDpj3jrzcs4Oynb1fFUeocYAmgyGMwg9fU49.4nZWLYrADy00z2','student','Gilbert Venida',NULL,'202204747','Rizal',NULL,'',NULL,'',NULL,1),(15,'asibor1','$2y$10$UBkq6fL8FEIqaPVfOBimNuKnoDdg2ZHdspoiqax7FcwU7r7JZgINa','student','Mark Vincent Asibor',NULL,'202204382','Palma',NULL,'',NULL,'',NULL,1),(16,'jester1','$2y$10$y.W.8pEYm0mq55wsaj0qTuJNhq44HFxMVQiWTn9q4y.ZMg5Zqq9k.','teacher','justine escarial',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(19,'wilbert','$2y$10$xDC/ZgPsa6ZbcCyonmf0GubKay4coNpHYd8t9bDcWqG1.ymeLuK.i','teacher','wilbert venida',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(20,'joanna','$2y$10$LhZXKE1.CU6L3KDP5tplmeq8.4064maSC2jSnee1nWwTmghIgSaV.','teacher','joanna',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(21,'Leclerc','$2y$10$vEmpDzPPfw51CP4wy4JM9uaRuWnJO0319gQv1iKxlYlDZqKEmEjMK','student','Makmak',NULL,'202405579','Bonifacio',NULL,'',NULL,'',NULL,1),(22,'user1','$2y$10$DRQAPzJqovdvmrcBHWiu9eQ.HrWFWUhG3rxc8PFjsl6ovd6xDrZvC','student','Gilbert Venida',NULL,'202204747','Luna',NULL,'',NULL,'',NULL,1),(23,'bert1','$2y$10$UQ00uVNzebueTqFamg5n/efnnJVml9JrAn80LNjTBdea4E1xMLgoy','student','bert',NULL,'202204747','grade 11',NULL,'',NULL,'',NULL,1),(24,'mark','$2y$10$CvxAbAfsdXYuvV6b4xzjd./MthYUNSijDFQdTQNXqY/v4RWvVhX7W','student','mark',NULL,'12332145','Bonifacio',NULL,'',NULL,'',NULL,1),(25,'mark31','$2y$10$RdEOye.BLb2hUTsAWNN7guBZng.udnDF1WwWM6cL9aqRInT0Sgk.S','student','mark',NULL,'123365','Luna',NULL,'',NULL,'',NULL,1),(26,'venidss1','$2y$10$eEOIG7bdmxPRJBYN6hzDH.Fk0bZN1q6kxvZOWd8.nDkygBxAsVWTG','teacher','gilberto',NULL,NULL,NULL,NULL,'',NULL,'',NULL,1),(27,'vicente12','$2y$10$hjD9OxaShSOp/ZHC07kVt.0ApojII0ir7zl41yO34Oki2PtOy60yO','student','asibor test',NULL,'20191919','Mabini',NULL,'',NULL,'',NULL,1),(28,'student_test','$2y$10$VV3JfiAgjaD0oORckENMyeknp/k525ZgxDQI37jaMjRpalHUBUe9m','student','Student Test',NULL,'STU12345','Luna',NULL,'',NULL,'',NULL,1),(29,'kyky','$2y$10$/QLF7q8MyGfvX5eMmFRZsOFrrz8yETlHnO6nLem9wd9BxpW96.Ojq','student','kayla',NULL,'29191919','Mabini',NULL,'',NULL,'',NULL,1),(30,'rizal','$2y$10$/EfjYSdNaQpF74HHL7qyn.XfZM2yzZX7YR6u6afgF03m0ufWaGnka','student','not palma',NULL,'2101020','Rizal',NULL,'',NULL,'',NULL,1),(31,'palmas','$2y$10$fw4l8QmjZwTUa4eIe7fJpOe361u2YEIX300K0Pr6ViOYOQemFLAYG','student','palma ako',NULL,'12245','Palma',NULL,'',NULL,'',NULL,1),(32,'venidab','$2y$10$eB0cbx0rImYlBIckxoh5BO7Un8VVTpc6QM.x5YtWMLttz6GTIlDDi','student','gilbert','324091','venidagilbert916@gmail.com','Palma',NULL,'',NULL,'',NULL,1),(33,'markasibor','$2y$10$oFpb5U8Fz/Yojb1HbLclaOvaagoGzEy/3CV6yRg0joXSHGTuIoH96','student','Mark Vincent Asibor','20202020','asibormarkvincent@gmail.com','Palma',NULL,'',NULL,'',NULL,1),(34,'testemail','$2y$10$U1cslgttAyAGvvGM2V3O..v0SiRgajOJU4a1WHGY80qU6rByQl8xC','student','testemail','000000','vincentasibor31@gmail.com','Mabini',NULL,'',NULL,'',NULL,1),(35,'01kazuya23@gmail.com','$2y$10$4tkf1HPdS5Pkq22fL5QHcuOyPySo4mj7o1WxlSBAK1kxn2ZcdIE6a','student','Mark A. Vincent','260002','01kazuya23@gmail.com','grade 11',NULL,'',NULL,'',NULL,1);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vbnet_simulation_attempts`
--

DROP TABLE IF EXISTS `vbnet_simulation_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vbnet_simulation_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `problem_id` varchar(50) NOT NULL,
  `tab_switches` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_student_problem_attempt` (`student_id`,`problem_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vbnet_simulation_attempts`
--

LOCK TABLES `vbnet_simulation_attempts` WRITE;
/*!40000 ALTER TABLE `vbnet_simulation_attempts` DISABLE KEYS */;
INSERT INTO `vbnet_simulation_attempts` VALUES (1,35,'var1',1,'2026-09-08 05:58:37'),(2,3,'str2',3,'2026-09-09 10:08:19');
/*!40000 ALTER TABLE `vbnet_simulation_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vbnet_simulations`
--

DROP TABLE IF EXISTS `vbnet_simulations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vbnet_simulations`
--

LOCK TABLES `vbnet_simulations` WRITE;
/*!40000 ALTER TABLE `vbnet_simulations` DISABLE KEYS */;
INSERT INTO `vbnet_simulations` VALUES (1,'22','var1','dim name as string\nname = \"Your Name\"\nConsole.WriteLine(name)',0,'00:00','2026-06-10 09:16:46'),(2,'22','var2','\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)',0,'00:00','2026-06-15 06:53:33'),(3,'22','var3','Dim number As string\n\' Fix the error: you cannot assign text to an Integer\nnumber = \"hello\"',0,'00:00','2026-06-15 06:55:53'),(4,'22','if1','Dim age As Integer\nage = 20\n\' Fix the syntax error in the If statement\nIf age > 18\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If',0,'00:00','2026-06-15 07:10:52'),(5,'22','if2','Dim score As Integer\nscore = 85\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\n\' Complete the statement to check if score >= 80\n___ score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If',0,'00:00','2026-06-15 07:11:27'),(6,'22','loop1','Next\nFor i As Integer = 1 To 5\n    Console.WriteLine(i)\nEnd',0,'00:00','2026-06-15 07:17:07'),(8,'22','loop2','Dim sum As Integer = 0\nFor i As Integer = 1 To 10\n    \' Fix the error: add i to the sum\nsum += i\nNext\nConsole.WriteLine(sum)',0,'00:00','2026-06-15 07:19:36'),(9,'22','str1','Dim firstName As String\nDim lastName As String\nfirstName = \"John\"\nlastName = \"Doe\"\n\' Fix the error: use the correct operator to combine strings\nConsole.WriteLine(firstName & \" \" & lastName)',0,'00:00','2026-06-15 07:21:19'),(10,'22','str2','Dim name As String\nDim age As Integer\nname = \"John\"\nage = 25\n\' Fix the error: concatenate the text correctly\nConsole.WriteLine(\"Name: \" & name & \", Age: \" & age)',0,'00:00','2026-06-15 07:22:32'),(12,'22','gui1','Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    \' Fix the error: set the text of the label\n    ___ = \"Button Clicked!\"\nEnd Sub\n\n\' Simulate button click\nbtnSubmit_Click()',0,'00:00','2026-06-15 07:22:47'),(15,'3','l3_ex1','Dim btnPressMe As Button\nDim txtDisplay As TextBox\n\nbtnPressMe.Text = \"PressMe\"\ntxtDisplay.Text = \"\"\n\nSub btnPressMe_Click()\n    txtDisplay.Text = \"Hello Visual Basic 2022!!! Here I am\"\nEnd Sub\n\nbtnPressMe_Click()',0,'00:00','2026-06-30 09:39:42'),(16,'3','l3_ex2','Dim Label1 As Label\n\nSub Form_Load()\n    Label1.Text = \"Cavite State University\"\nEnd Sub\n\nForm_Load()',0,'00:00','2026-06-30 09:39:52'),(17,'3','l3_ex3','Dim chkOption1 As CheckBox\nDim chkOption2 As CheckBox\nDim txtDisplay As TextBox\nDim btnShow As Button\n\nchkOption1.Text = \"Bold\"\nchkOption2.Text = \"Italic\"\nchkOption1.Checked = True\nchkOption2.Checked = False\ntxtDisplay.Text = \"\"\n\nSub btnShow_Click()\n    Dim msg As String\n    msg = \"\"\n    If chkOption1.Checked = True Then\n        msg = msg & \"Bold is checked. \"\n    End If\n    If chkOption2.Checked = True Then\n        msg = msg & \"Italic is checked.\"\n    End If\n    txtDisplay.Text = msg\nEnd Sub\n\nbtnShow_Click()',0,'00:00','2026-06-30 09:39:57'),(20,'3','l3_ex4','Dim rdoRed As RadioButton\nDim rdoBlue As RadioButton\nDim rdoGreen As RadioButton\nDim txtPicture As TextBox\nDim btnSelect As Button\n\nrdoRed.Text = \"Red\"\nrdoBlue.Text = \"Blue\"\nrdoGreen.Text = \"Green\"\nrdoRed.Checked = True\n\nSub btnSelect_Click()\n    If rdoRed.Checked = True Then\n        txtPicture.Text = \"Showing: Red Image\"\n    ElseIf rdoBlue.Checked = True Then\n        txtPicture.Text = \"Showing: Blue Image\"\n    ElseIf rdoGreen.Checked = True Then\n        txtPicture.Text = \"Showing: Green Image\"\n    End If\nEnd Sub\n\nbtnSelect_Click()',0,'00:00','2026-06-30 09:40:20'),(21,'3','l3_ex5','Dim rdoProductA As RadioButton\nDim rdoProductB As RadioButton\nDim txtPrice As TextBox\nDim txtDiscount As TextBox\nDim chkFeature1 As CheckBox\nDim chkFeature2 As CheckBox\nDim btnSelect As Button\n\nrdoProductA.Text = \"Product A\"\nrdoProductB.Text = \"Product B\"\nrdoProductA.Checked = True\n\nSub btnSelect_Click()\n    If rdoProductA.Checked = True Then\n        txtPrice.Text = \"999.00\"\n        txtDiscount.Text = \"10%\"\n        chkFeature1.Checked = True\n        chkFeature2.Checked = False\n    ElseIf rdoProductB.Checked = True Then\n        txtPrice.Text = \"1499.00\"\n        txtDiscount.Text = \"15%\"\n        chkFeature1.Checked = True\n        chkFeature2.Checked = True\n    End If\nEnd Sub\n\nbtnSelect_Click()',0,'00:00','2026-06-30 09:40:27'),(22,'3','l3_ex6','Dim lblClock As Label\nDim tmrClock As String\n\n\' Timer Tick Event - fires every second\nSub tmrClock_Tick()\n    lblClock.Text = \"Current Time: \" & \"08:00:00 AM\"\nEnd Sub\n\n\' Simulate one tick\ntmrClock_Tick()',0,'00:00','2026-06-30 09:41:12'),(23,'3','l3_ex7','Dim txtDate As TextBox\nDim btnShow As Button\n\n\' Simulate DateTimePicker value\nDim selectedDate As String\nselectedDate = \"June 30, 2025\"\n\nSub btnShow_Click()\n    txtDate.Text = selectedDate\nEnd Sub\n\nbtnShow_Click()',0,'00:00','2026-06-30 09:41:18'),(24,'3','l3_ex8','Dim rdoItem1 As RadioButton\nDim rdoItem2 As RadioButton\nDim txtPrice As TextBox\nDim txtQuantity As TextBox\nDim txtItemName As TextBox\nDim txtTime As TextBox\nDim btnSubmit As Button\n\nrdoItem1.Text = \"Laptop\"\nrdoItem2.Text = \"Phone\"\nrdoItem1.Checked = True\n\nSub rdoItem1_Click()\n    txtItemName.Text = \"Laptop\"\n    txtPrice.Text = \"45000.00\"\n    txtQuantity.Text = \"1\"\n    txtTime.Text = \"08:30:00 AM\"\nEnd Sub\n\nSub rdoItem2_Click()\n    txtItemName.Text = \"Phone\"\n    txtPrice.Text = \"18000.00\"\n    txtQuantity.Text = \"2\"\n    txtTime.Text = \"08:30:00 AM\"\nEnd Sub\n\n\' Simulate clicking Item 1\nrdoItem1_Click()',0,'00:00','2026-06-30 09:41:26'),(25,'3','l4_ex1','Dim num1 As Integer\nDim num2 As Integer\nDim sum As Integer\nDim difference As Integer\nDim product As Integer\nDim quotient As Integer\n\nnum1 = 20\nnum2 = 5\n\nsum = num1 + num2\ndifference = num1 - num2\nproduct = num1 * num2\nquotient = num1 / num2\n\nConsole.WriteLine(\"Sum: \" & sum)\nConsole.WriteLine(\"Difference: \" & difference)\nConsole.WriteLine(\"Product: \" & product)\nConsole.WriteLine(\"Quotient: \" & quotient)',0,'00:00','2026-06-30 09:41:35'),(26,'3','l4_ex2','Dim grossIncome As Integer\nDim sss As Integer\nDim philhealth As Integer\nDim pagibig As Integer\nDim totalDeductions As Integer\nDim netIncome As Integer\n\ngrossIncome = 25000\nsss = 1125\nphilhealth = 500\npagibig = 100\n\ntotalDeductions = sss + philhealth + pagibig\nnetIncome = grossIncome - totalDeductions\n\nConsole.WriteLine(\"Gross Income: \" & grossIncome)\nConsole.WriteLine(\"Total Deductions: \" & totalDeductions)\nConsole.WriteLine(\"Net Income: \" & netIncome)',0,'00:00','2026-06-30 09:41:41'),(27,'3','l4_ex3','Dim saleAmount As Integer\nDim discountRate As Integer\nDim discountAmount As Integer\nDim discountedAmount As Integer\nDim amountPaid As Integer\nDim change As Integer\nDim 100 As Interger\nsaleAmount = 5000\ndiscountRate = 10\namountPaid = 6000\n\ndiscountAmount = saleAmount * discountRate / 100\ndiscountedAmount = saleAmount - discountAmount\nchange = amountPaid - discountedAmount\n\nConsole.WriteLine(\"Sale Amount: \" & saleAmount)\nConsole.WriteLine(\"Discount Amount: \" & discountAmount)\nConsole.WriteLine(\"Discounted Amount: \" & discountedAmount)\nConsole.WriteLine(\"Change: \" & change)',0,'00:00','2026-06-30 09:42:45'),(30,'3','l4_ex4','Dim price As Integer\nDim quantity As Integer\nDim totalSale As Integer\nDim grandTotal As Integer\nDim transactionCount As Integer\n\ngrandTotal = 0\ntransactionCount = 0\n\n\' Transaction 1\nprice = 250\nquantity = 3\ntotalSale = price * quantity\ngrandTotal = grandTotal + totalSale\ntransactionCount = transactionCount + 1\nConsole.WriteLine(\"Transaction 1 Total: \" & totalSale)\n\n\' Transaction 2\nprice = 500\nquantity = 2\ntotalSale = price * quantity\ngrandTotal = grandTotal + totalSale\ntransactionCount = transactionCount + 1\nConsole.WriteLine(\"Transaction 2 Total: \" & totalSale)\n\nConsole.WriteLine(\"Grand Total: \" & grandTotal)\nConsole.WriteLine(\"No. of Transactions: \" & transactionCount)',0,'00:00','2026-06-30 09:45:57'),(31,'3','l4_ex5','Dim dailyRate As Integer\nDim daysWorked As Integer\nDim overtimePay As Integer\nDim grossPay As Integer\nDim deductions As Integer\nDim netPay As Integer\n\ndailyRate = 600\ndaysWorked = 22\novertimePay = 1500\ndeductions = 875\n\ngrossPay = dailyRate * daysWorked + overtimePay\nnetPay = grossPay - deductions\n\nConsole.WriteLine(\"Daily Rate: \" & dailyRate)\nConsole.WriteLine(\"Days Worked: \" & daysWorked)\nConsole.WriteLine(\"Overtime Pay: \" & overtimePay)\nConsole.WriteLine(\"Gross Pay: \" & grossPay)\nConsole.WriteLine(\"Deductions: \" & deductions)\nConsole.WriteLine(\"Net Pay: \" & netPay)',0,'00:00','2026-06-30 09:46:14'),(32,'3','l5_ex1','Dim lblDate As Label\nDim lblTime As Label\nDim btnShow As Button\n\nSub btnShow_Click()\n    lblDate.Text = \"Date: June 30, 2025\"\n    lblTime.Text = \"Time: 08:30:00 AM\"\nEnd Sub\n\nbtnShow_Click()',0,'00:00','2026-06-30 09:46:20'),(34,'3','l5_ex2','Dim lblOutput As Label\nDim btnDisplay As Button\n\nSub btnDisplay_Click()\n    \' User-defined formats\n    Dim dateStr As String\n    Dim timeStr As String\n    dateStr = \"Monday, June 30, 2025\"\n    timeStr = \"08:30:00 AM\"\n    lblOutput.Text = dateStr & \" \" & timeStr\nEnd Sub\n\nbtnDisplay_Click()',0,'00:00','2026-06-30 09:46:28'),(35,'3','l5_ex3','Dim itemPrice As Integer\nDim quantity As Integer\nDim discountRate As Integer\nDim discountAmount As Integer\nDim discountedPrice As Integer\nDim amountDue As Integer\nDim totalItems As Integer\nDim totalDiscounts As Integer\nDim totalSales As Integer\n\n\' Initialize accumulators\ntotalItems = 0\ntotalDiscounts = 0\ntotalSales = 0\n\n\' Transaction 1: T-shirt, Qty 2, 20% discount\nitemPrice = 350\nquantity = 2\ndiscountRate = 20\n\namountDue = itemPrice * quantity\ndiscountAmount = amountDue * discountRate / 100\ndiscountedPrice = amountDue - discountAmount\n\ntotalItems = totalItems + quantity\ntotalDiscounts = totalDiscounts + discountAmount\ntotalSales = totalSales + discountedPrice\n\nConsole.WriteLine(\"Item Price: \" & itemPrice)\nConsole.WriteLine(\"Quantity: \" & quantity)\nConsole.WriteLine(\"Discount Rate: \" & discountRate & \"%\")\nConsole.WriteLine(\"Discount Amount: \" & discountAmount)\nConsole.WriteLine(\"Discounted Price: \" & discountedPrice)\nConsole.WriteLine(\"--- Daily Summary ---\")\nConsole.WriteLine(\"Total Items: \" & totalItems)\nConsole.WriteLine(\"Total Discounts: \" & totalDiscounts)\nConsole.WriteLine(\"Total Sales: \" & totalSales)',0,'00:00','2026-06-30 09:46:40'),(36,'3','l5_ex4','Dim txtLength As TextBox\nDim txtWidth As TextBox\nDim lblArea As Label\nDim btnCalc As Button\n\ntxtLength.Text = \"15\"\ntxtWidth.Text = \"5\"\n\nSub btnCalc_Click()\n    Dim length As Integer = CInt(txtLength.Text)\n    Dim width As Integer = CInt(txtWidth.Text)\n    Dim area As Integer\n    \n    \' Calculate area\n    \n    lblArea.Text = \"Area: \" & area\nEnd Sub\n\nbtnCalc_Click()',0,'00:00','2026-06-30 09:46:53'),(37,'3','l5_ex5','Dim txtCel As TextBox\nDim lblFah As Label\nDim btnConvert As Button\n\ntxtCel.Text = \"30\"\n\nSub btnConvert_Click()\n    Dim cel As Integer = CInt(txtCel.Text)\n    Dim fah As Integer\n    \n    \' fah = (cel * 9 / 5) + 32\n    \n    lblFah.Text = \"Fahrenheit: \" & fah\nEnd Sub\n\nbtnConvert_Click()',0,'00:00','2026-06-30 09:47:12'),(38,'3','l6_ex1','Dim txtPrice As TextBox\nDim txtQuantity As TextBox\nDim lblResult As Label\nDim btnCalculate As Button\n\ntxtPrice.Text = \"350\"\ntxtQuantity.Text = \"2\"\n\nSub btnCalculate_Click()\n    Dim price As Integer\n    Dim quantity As Integer\n    Dim total As Integer\n\n    \' Try/Catch block for exception handling\n    If txtPrice.Text = \"\" Then\n        lblResult.Text = \"Error: Please enter a price.\"\n    ElseIf txtQuantity.Text = \"\" Then\n        lblResult.Text = \"Error: Please enter a quantity.\"\n    Else\n        price = CInt(txtPrice.Text)\n        quantity = CInt(txtQuantity.Text)\n        total = price * quantity\n        lblResult.Text = \"Total: \" & total\n    End If\nEnd Sub\n\nbtnCalculate_Click()',0,'00:00','2026-06-30 09:47:18'),(39,'3','l6_ex2','Dim txtSaleAmount As TextBox\nDim rdoDiscount10 As RadioButton\nDim rdoDiscount20 As RadioButton\nDim lblResult As Label\nDim btnCalculate As Button\n\ntxtSaleAmount.Text = \"5000\"\nrdoDiscount10.Checked = True\nrdoDiscount20.Checked = False\n\nSub btnCalculate_Click()\n    Dim saleAmount As Integer\n    Dim discountRate As Integer\n    Dim discountAmount As Integer\n    Dim discountedAmount As Integer\n\n    If txtSaleAmount.Text = \"\" Then\n        lblResult.Text = \"Error: Please enter a sale amount.\"\n    ElseIf rdoDiscount10.Checked = False Then\n        If rdoDiscount20.Checked = False Then\n            lblResult.Text = \"Error: Please select a discount rate.\"\n        End If\n    Else\n        saleAmount = CInt(txtSaleAmount.Text)\n        If rdoDiscount10.Checked = True Then\n            discountRate = 10\n        ElseIf rdoDiscount20.Checked = True Then\n            discountRate = 20\n        End If\n        discountAmount = saleAmount * discountRate / 100\n        discountedAmount = saleAmount - discountAmount\n        lblResult.Text = \"Discounted: \" & discountedAmount\n    End If\nEnd Sub\n\nbtnCalculate_Click()',0,'00:00','2026-06-30 09:47:23'),(41,'3','l6_ex3','Dim txtDailyRate As TextBox\nDim txtDaysWorked As TextBox\nDim txtOvertimePay As TextBox\nDim lblNetPay As Label\nDim btnCalculate As Button\n\ntxtDailyRate.Text = \"600\"\ntxtDaysWorked.Text = \"22\"\ntxtOvertimePay.Text = \"1500\"\n\nSub btnCalculate_Click()\n    Dim dailyRate As Integer\n    Dim daysWorked As Integer\n    Dim overtimePay As Integer\n    Dim grossPay As Integer\n    Dim deductions As Integer\n    Dim netPay As Integer\n\n    If txtDailyRate.Text = \"\" Then\n        lblNetPay.Text = \"Error: Daily Rate is required.\"\n    ElseIf txtDaysWorked.Text = \"\" Then\n        lblNetPay.Text = \"Error: Days Worked is required.\"\n    Else\n        dailyRate = CInt(txtDailyRate.Text)\n        daysWorked = CInt(txtDaysWorked.Text)\n        overtimePay = CInt(txtOvertimePay.Text)\n        grossPay = dailyRate * daysWorked + overtimePay\n        deductions = 875\n        netPay = grossPay - deductions\n        lblNetPay.Text = \"Net Pay: \" & netPay\n    End If\nEnd Sub\n\nbtnCalculate_Click()',0,'00:00','2026-06-30 09:47:54'),(42,'3','l6_ex4','Dim txtNum As TextBox\nDim txtDiv As TextBox\nDim lblRes As Label\nDim btnDiv As Button\n\ntxtNum.Text = \"100\"\ntxtDiv.Text = \"0\"\n\nSub btnDiv_Click()\n    Dim num As Integer = CInt(txtNum.Text)\n    Dim div As Integer = CInt(txtDiv.Text)\n    \n    \' Prevent division by zero\n    If div = 0 Then\n        lblRes.Text = \"Error: Division by zero!\"\n    Else\n        \n    End If\nEnd Sub\n\nbtnDiv_Click()',0,'00:00','2026-06-30 09:47:59'),(43,'3','l6_ex5','Dim txtInput As TextBox\nDim lblOutput As Label\nDim btnProcess As Button\n\ntxtInput.Text = \"\"\n\nSub btnProcess_Click()\n    \' Check if txtInput.Text is empty\n    \nEnd Sub\n\nbtnProcess_Click()',0,'00:00','2026-06-30 09:48:04'),(44,'3','l8_ex1','Dim txtAge As TextBox\nDim lblResult As Label\nDim btnCheck As Button\n\ntxtAge.Text = \"20\"\n\nSub btnCheck_Click()\n    Dim age As Integer = CInt(txtAge.Text)\n    \' Use If/Else to check if age is >= 18\n    \nEnd Sub\n\nbtnCheck_Click()',0,'00:00','2026-06-30 09:48:16'),(45,'3','var1','Dim name as string\nname = \"Your Name\"\nConsole.WriteLine(name)',0,'00:00','2026-06-30 09:50:59'),(48,'22','gui2','Dim txtName As TextBox\nDim lblDisplay As Label\nDim btnCopy As Button\n\ntxtName.Text = \"John Doe\"\nlblDisplay.Text = \"\"\n\n\' Button Click Event\nSub btnCopy_Click()\n    \' Fix the error: get the text from the TextBox\n    lblDisplay.Text = ___\nEnd Sub\n\n\' Simulate button click\nbtnCopy_Click()',0,'00:00','2026-06-30 11:44:11'),(50,'22','gui3','Dim txtNum1 As TextBox\nDim txtNum2 As TextBox\nDim lblResult As Label\nDim btnAdd As Button\n\ntxtNum1.Text = \"10\"\ntxtNum2.Text = \"20\"\nlblResult.Text = \"\"\n\n\' Button Click Event\nSub btnAdd_Click()\n    Dim num1 As Integer\n    Dim num2 As Integer\n    Dim result As Integer\n    \n    \' Fix the error: convert the TextBox text to Integer using CInt()\n    num1 = txtNum1.Text\n    num2 = txtNum2.Text\n    result = num1 + num2\n    \n    \' Fix the error: convert the result back to String using CStr()\n    lblResult.Text = result\nEnd Sub\n\n\' Simulate button click\nbtnAdd_Click()',0,'00:00','2026-07-08 05:30:28'),(51,'22','gui4','Dim chkAgree As CheckBox\nDim lblStatus As Label\n\nchkAgree.Text = \"I Agree\"\nchkAgree.Checked = False\nlblStatus.Text = \"\"\n\n\' CheckBox CheckedChanged Event\nSub chkAgree_CheckedChanged()\n    \' Fix the error: check if the checkbox is checked\n    If chkAgree.___ = True Then\n        lblStatus.Text = \"Checked\"\n    Else\n        lblStatus.Text = \"Unchecked\"\n    End If\nEnd Sub\n\n\' Simulate checking the checkbox\nchkAgree.Checked = True\nchkAgree_CheckedChanged()',0,'00:00','2026-07-08 05:30:33'),(53,'22','var4','Dim price As integer\n\' Assign 19.99 to price and print it\nprice = 19.99\nConsole.WriteLine(price)',0,'00:00','2026-07-08 05:54:26'),(55,'22','var5','Dim isReady As string\n\' Assign True to isReady and print it\nisReady = True\nConsole.WriteLine(isReady)',0,'00:00','2026-07-08 05:54:59'),(56,'22','if3','Dim num As Integer\nnum = 50\n\' Fill in the missing logical operator\nIf num > 0 AND num < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If',0,'00:00','2026-07-08 05:55:39'),(57,'22','if4','Dim day As String\nday = \"Saturday\"\n\' Fill in the missing logical operator\nIf day = \"Saturday\" OR day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If',0,'00:00','2026-07-08 05:55:57'),(58,'22','if5','Dim loggedIn As Boolean = True\nDim role As String = \"Admin\"\n\' Complete the nested if statement\nIf loggedIn = True Then\n    If roled = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If',0,'00:00','2026-07-08 05:56:25'),(59,'22','loop3','Dim count As Integer = 3\n\nWhile count > 0\n    Console.WriteLine(count)\n    count = count - 1\nEnd While',0,'00:00','2026-07-08 06:00:33'),(72,'22','loop4','\' Add the Step keyword to increment by 2\nFor i As Integer = 2 To 6 step 2\n    Console.WriteLine(i)\nNext',0,'00:00','2026-07-08 06:01:31'),(73,'22','loop5','Dim x As Integer = 10\nDo\n    Console.WriteLine(x)\n    x = x + 1\n\' Fill in the loop condition\nLoop while x < 10',0,'00:00','2026-07-08 06:02:02'),(74,'22','str3','Dim word As String = \"Apple\"\n\' Use the Length property\nDim len As Integer = word.___\nConsole.WriteLine(len)',0,'00:00','2026-07-08 06:02:18'),(75,'22','str4','Dim text As String = \"Programming\"\n\' Use Substring(startIndex, length)\nDim part As String = text.Substring(0, ___)\nConsole.WriteLine(part)',0,'00:00','2026-07-08 06:02:29'),(76,'22','str5','Dim word As String = \"hello\"\n\' Use ToUpper() method\nDim upperWord As String = word.___\nConsole.WriteLine(upperWord)',0,'00:00','2026-07-08 06:02:39'),(77,'22','gui5','Dim rdoMale As RadioButton\nDim rdoFemale As RadioButton\nDim lblGender As Label\nDim btnSubmit As Button\n\nrdoMale.Text = \"Male\"\nrdoFemale.Text = \"Female\"\nrdoMale.Checked = True\nrdoFemale.Checked = False\nlblGender.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    \' Fix the error: complete the condition for rdoFemale\n    If rdoMale.Checked = True Then\n        lblGender.Text = \"Male\"\n    ElseIf ___ = True Then\n        lblGender.Text = \"Female\"\n    End If\nEnd Sub\n\n\' Simulate button click\nbtnSubmit_Click()',0,'00:00','2026-07-08 06:02:58'),(78,'22','gui6','Dim lstFruits As ListBox\nDim lblSelected As Label\nDim btnShow As Button\n\nlstFruits.Items = \"Apple,Banana,Orange\"\nlstFruits.SelectedItem = \"Banana\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnShow_Click()\n    \' Fix the error: get the selected item from the ListBox\n    lblSelected.Text = lstFruits.SelectedItem.ToString()\nEnd Sub\n\n\' Simulate button click\nbtnShow_Click()',0,'00:00','2026-07-08 06:59:44'),(79,'22','gui7','Dim cmbColors As ComboBox\nDim lblChoice As Label\nDim btnSelect As Button\n\ncmbColors.Items = \"Red,Green,Blue\"\ncmbColors.SelectedItem = \"Blue\"\nlblChoice.Text = \"\"\n\n\' Button Click Event\nSub btnSelect_Click()\n    \' Get the SelectedItem\n    lblChoice.Text = cmbColors.SelectedItem.ToString()\nEnd Sub\n\n\' Simulate button click\nbtnSelect_Click()',0,'00:00','2026-07-08 07:12:40'),(80,'22','gui8','Dim chkCheese As CheckBox\nDim chkBacon As CheckBox\nDim lblTotal As Label\nDim btnCalc As Button\n\nchkCheese.Checked = True\nchkBacon.Checked = True\n\n\' Button Click Event\nSub btnCalc_Click()\n    Dim total As Integer = 100\n    If chkCheese.Checked = True Then\n        total = total + 20\n    End If\n    \' Add condition for Bacon (+30)\n    If chkBacon.Checked = True Then\n        total = total + 30\n    End If\n    lblTotal.Text = CStr(total)\nEnd Sub\n\nbtnCalc_Click()',0,'00:00','2026-07-08 07:22:20'),(81,'22','gui9','Dim txtQty As TextBox\nDim txtPrice As TextBox\nDim lblTotal As Label\nDim btnCalculate As Button\n\ntxtQty.Text = \"5\"\ntxtPrice.Text = \"10\"\n\n\' Button Click Event\nSub btnCalculate_Click()\n    Dim qty As Integer\n    Dim price As Integer\n    Dim total As Integer\n    \n    qty = CInt(txtQty.Text)\n    price = CInt(txtPrice.Text)\n    \n    \' Fix the math operation\n    total = qty * price	\n    \n    lblTotal.Text = CStr(total)\nEnd Sub\n\nbtnCalculate_Click()',0,'00:00','2026-07-08 07:41:36'),(82,'22','gui10','Dim txtUser As TextBox\nDim txtPass As TextBox\nDim lblMsg As Label\nDim btnLogin As Button\n\ntxtUser.Text = \"admin\"\ntxtPass.Text = \"1234\"\n\nSub btnLogin_Click()\n    \' Check both username and password\n    If txtUser.Text = \"admin\" And txtPass.Text = \"1234\" Then\n        lblMsg.Text = \"Success\"\n    Else\n        lblMsg.Text = \"Failed\"\n    End If\nEnd Sub\n\nbtnLogin_Click()',0,'00:00','2026-07-08 07:42:19'),(84,'22','arr1','Dim Subjects() As String = {English, Math, Science, Programming}\n\' Print the first item\nConsole.WriteLine(Subjects(0))',0,'00:00','2026-08-12 10:43:38'),(85,'22','arr2','Dim lstFruits As ListBox\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\", \"Mango\"}\n\n\' Fix the For loop syntax\nFor i = 0 To Fruits.Length - 1\n    lstFruits.Items.Add(Fruits(i))\nNext',0,'00:00','2026-08-12 10:46:11'),(86,'22','arr3','Dim cmbLangs As ComboBox\nDim Languages() As String = {\"VB.NET\", \"Java\", \"Python\", \"C#\"}\n\n\' Fix the For Each loop\nFor Each Language As String In Languages\ncmbLangs.Items.Add(cscaasd)\nNext',0,'00:00','2026-08-12 10:47:54'),(89,'22','arr4','Dim lstFruits As ListBox\nDim lblSelected As Label\nlstFruits.Items = \"Apple,Banana,Orange,Mango\"\n\n\' Set the selected index to 2 (which is Orange)\nlstFruits.SelectedIndex = 2\n\n\' Fix the error: get the selected item\nlblSelected.Text = lstFruits.SelectedItem\n',0,'00:00','2026-08-12 12:22:53'),(90,'22','arr5','Dim lstDays As ListBox\nDim Days() As String = {\n    \"Monday\",\n    \"Tuesday\",\n    \"Wednesday\",\n    \"Thursday\",\n    \"Friday\"\n}\n\n\' Loop through the Days array and add to ListBox\nFor Each Day As String In Days\n    lstDays.Items.Add(Day)\nNext\n',0,'00:00','2026-08-12 12:23:16'),(91,'22','1d_arr1','Dim lstScores As ListBox\nDim Scores() As Integer = {10, 20, 30, 40, 50}\n\n\' Loop through the scores and add each to lstScores\nFor Each Score As Integer In Scores\n    lstScores.Items.Add(Score)\nNext\n',0,'00:00','2026-08-12 12:23:35'),(92,'22','1d_arr2','Dim lblTotal As Label\nDim Scores() As Integer = {85, 90, 78, 95, 88}\nDim Total As Integer = 0\n\nFor Each Score As Integer In Scores\n    \' Add the current score to Total\n    Total += Score\nNext\n\nlblTotal.Text = \"Total = \" & Total\n',0,'00:00','2026-08-12 12:24:02'),(93,'22','1d_arr3','Dim lblStatus As Label\nDim Students() As String = {\"John\", \"Maria\", \"Peter\", \"Anna\"}\n\nFor Each Student As String In Students\n    If Student = \"Maria\" Then\n        lblStatus.Text = \"Student Found!\"\n    End If\nNext\n',0,'00:00','2026-08-12 12:24:21'),(94,'22','1d_arr4','Dim lblFruit As Label\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\"}\n\n\' Change \"Banana\" (index 1) to \"Mango\"\nFruits(1) = \"Mango\"\n\nlblFruit.Text = Fruits(1)\n',0,'00:00','2026-08-12 12:24:42'),(96,'22','1d_arr5','Dim lblMax As Label\nDim Scores() As Integer = {78, 95, 88, 91, 84}\nDim Highest As Integer = Scores(0)\n\n\' Start the loop from index 1 to the end of the array\nFor i As Integer = 1 To 4\nIf Scores(i) > Highest Then\n        Highest = Scores(i)\n    End If\nNext\n\nlblMax.Text = Highest',0,'00:00','2026-08-12 12:29:48'),(97,'22','2d_arr1','Dim lstGrades As ListBox\nDim Grades(,) As Integer = {\n    {90, 85, 88},\n    {78, 92, 80},\n    {95, 89, 91}\n}\n\n\' Use nested loops to process rows and columns\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        lstGrades.Items.Add(Grades(i, j))\n    Next\nNext',0,'00:00','2026-08-12 12:35:31'),(98,'22','2d_arr2','Dim lstTable As ListBox\nDim Table(2, 2) As Integer\n\n\' Generate the table\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Table(i, j) = (i + 1) * (j + 1)\n    Next\nNext\n\n\' Format and display the table\nFor i As Integer = 0 To 2\n    Dim Row As String = \"\"\n    For j As Integer = 0 To 2\n        \' Append to the Row string with a space\nRow &= Table(i , j) & \" \"\n    Next\n    lstTable.Items.Add(Row)\nNext',0,'00:00','2026-08-12 12:36:03'),(99,'22','2d_arr3','Dim lstSalary As ListBox\nDim Salary(,) As Integer = {\n    {15000, 17000},\n    {18000, 20000},\n    {22000, 25000}\n}\n\nFor i As Integer = 0 To 2\n    \' Complete the string concatenation\n  Dim entry As String = \"Employee \" & (i + 1) & \": \" & Salary(i, 0) & \" - \" & Salary(i, 1)\n    lstSalary.Items.Add(entry)\nNext',0,'00:00','2026-08-12 12:36:28'),(100,'22','2d_arr4','Dim lblTotal As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Total As Integer = 0\n\n\' Fix the nested loops\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Total += Scores(i, j)\n    Next\nNext\n\nlblTotal.Text = \"Total = \" & Total',0,'00:00','2026-08-12 12:36:58'),(101,'22','2d_arr5','Dim lblHighest As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Highest As Integer = Scores(0, 0)\n\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        \' Compare the current element to the highest found so far\nIf Scores(i, j) > Highest Then\n    Highest = Scores(i, j)\nEnd If\n    Next\nNext\n\nlblHighest.Text = Highest',0,'00:00','2026-08-12 12:37:22'),(102,'22','dyn_arr1','Dim lstColors As ListBox\n\' Declare a static array with highest index 2\nDim Colors(2) As String\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext',0,'00:00','2026-08-12 12:37:45'),(103,'22','dyn_arr2','Dim lstColors As ListBox\n\' Declare a dynamic array (empty parentheses)\nDim Colors() As String\n\n\' Allocate memory for 3 elements (index 0 to 2)\nReDim Colors(2)\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext',0,'00:00','2026-08-12 12:38:07'),(105,'22','dyn_arr3','Dim lstColors As ListBox\nDim Colors() As String\n\nReDim Colors(2)\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\n\' Resize the array while preserving the existing data\nReDim Preserve Colors(4)\n\nColors(3) = \"Yellow\"\nColors(4) = \"Black\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext',0,'00:00','2026-08-12 12:38:49'),(110,'22','dyn_arr4','Dim lblOutput As Label\nDim Numbers() As Integer\n\nReDim Numbers(2)\nNumbers(0) = 10\nNumbers(1) = 20\nNumbers(2) = 30\n\n\' Resize WITHOUT Preserve to 5 elements (index 5)\nReDim Numbers(5)\n\n\' Print the first element, which has been reset!\nlblOutput.Text = Numbers(0)',0,'00:00','2026-08-12 12:44:23'),(112,'2','gui1','Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    lblMessage.Text = \"Button Clicked!\"\nEnd Sub',0,'00:00','2026-08-22 05:41:45'),(114,'27','var1','Dim name As String\nname = \"Your Name\"\nConsole.WriteLine(name)',0,'00:00','2026-08-22 05:46:10'),(115,'27','var2','\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)',0,'00:00','2026-08-22 05:47:59'),(116,'27','var3','Dim number As Integer\n\' Fix the error: you cannot assign text to an Integer\nnumber = 123',0,'00:00','2026-08-22 05:54:43'),(117,'3','var2','Dim age As Integer\nage = 25\nConsole.WriteLine(age)',0,'00:00','2026-08-22 05:59:03'),(118,'3','var3','Dim number As Integer\nnumber = 123',0,'00:00','2026-08-22 06:00:01'),(119,'3','var4','Dim price As Double\nprice = 19.99\nConsole.WriteLine(price)',0,'00:00','2026-08-22 06:01:08'),(120,'27','var4','Dim price As Double\n\' Assign 19.99 to price and print it\nprice = 19.99\nConsole.WriteLine(price)',0,'00:00','2026-08-22 06:54:55'),(121,'3','var5','Dim isReady As Boolean\nisReady = True\nConsole.WriteLine(\"True\")',0,'00:00','2026-08-22 07:01:08'),(122,'27','var5','Dim isReady As Boolean\n\' Assign True to isReady and print it\nisReady = True\nConsole.WriteLine(isReady)',0,'00:00','2026-08-22 07:12:14'),(123,'27','if1','Dim age As Integer\nage = 20\n\' Fix the syntax error in the If statement\nIf age > 18 then\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If',0,'00:00','2026-08-22 07:12:58'),(124,'27','if2','Dim score As Integer\nscore = 85\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\n\' Complete the statement to check if score >= 80\nElseif score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If',0,'00:00','2026-08-22 07:15:10'),(125,'27','if3','Dim number As Integer = 50\n\nIf number > 0 And number < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If',0,'00:00','2026-08-22 07:25:38'),(126,'27','if4','Dim day As String = \"Saturday\"\n\nIf day = \"Saturday\" Or day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If',0,'00:00','2026-08-22 07:28:02'),(127,'27','if5','Dim isLoggedIn As Boolean = True\nDim userRole As String = \"Admin\"\n\nIf isLoggedIn Then\n    If userRole = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If',0,'00:00','2026-08-22 07:29:29'),(128,'27','loop1','For i As Integer = 1 To 5\n    Console.WriteLine(i)\nNext',0,'00:00','2026-08-22 07:30:32'),(129,'27','loop2','Dim sum As Integer = 0\n\nFor i As Integer = 1 To 10\n    sum += i\nNext\n\nConsole.WriteLine(sum)',0,'00:00','2026-08-22 07:31:13'),(130,'27','loop3','Dim i As Integer = 3\n\nWhile i >= 1\n    Console.WriteLine(i)\n    i -= 1\nEnd While',0,'00:00','2026-08-22 07:34:07'),(131,'27','loop4','For i As Integer = 2 To 6 Step 2\n    Console.WriteLine(i)\nNext',0,'00:00','2026-08-22 07:35:02'),(132,'27','loop5','Dim x As Integer = 10\n\nDo\n    Console.WriteLine(x)\nLoop While x > 10',0,'00:00','2026-08-22 07:37:40'),(133,'27','str1','Dim firstName As String = \"John\"\nDim lastName As String = \"Doe\"\n\nConsole.WriteLine(firstName & \" \" & lastName)',0,'00:00','2026-08-22 07:39:42'),(134,'27','str2','Dim name As String\nDim age As Integer\n\nname = \"John\"\nage = 25\n\nConsole.WriteLine(\"Name: \" & name & \", Age: \" & age)',0,'00:00','2026-08-22 07:40:40'),(135,'27','str3','Dim word As String = \"Apple\"\nDim len As Integer = word.Length\nConsole.WriteLine(len)',0,'00:00','2026-08-22 07:42:31'),(136,'27','str4','Dim text As String = \"Programming\"\nDim part As String = text.Substring(0, 3)\n\nConsole.WriteLine(part)',0,'00:00','2026-08-22 07:46:23'),(137,'27','str5','Dim word As String = \"hello\"\n\nDim upperWord As String = word.ToUpper()\nConsole.WriteLine(upperWord)',0,'00:00','2026-08-22 07:48:31'),(138,'27','gui1','Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    lblMessage.Text = \"Button Clicked!\"\nEnd Sub',0,'00:00','2026-08-22 07:49:21'),(139,'27','gui2','Dim txtName As TextBox\nDim lblDisplay As Label\nDim btnCopy As Button\n\ntxtName.Text = \"John Doe\"\nlblDisplay.Text = \"\"\n\n\' Button Click Event\nSub btnCopy_Click()\n    lblDisplay.Text = txtName.Text\nEnd Sub',0,'00:00','2026-08-22 08:06:31'),(140,'27','gui3','Dim txtNum1 As TextBox\nDim txtNum2 As TextBox\nDim lblResult As Label\nDim btnAdd As Button\n\ntxtNum1.Text = \"10\"\ntxtNum2.Text = \"20\"\nlblResult.Text = \"\"\n\nSub btnAdd_Click()\n    Dim num1 As Integer\n    Dim num2 As Integer\n    Dim result As Integer\n    \n    num1 = CInt(txtNum1.Text)\n    num2 = CInt(txtNum2.Text)\n    result = num1 + num2\n    \n    lblResult.Text = CStr(result)\nEnd Sub',0,'00:00','2026-08-22 08:07:00'),(141,'27','gui4','Dim chkAgree As CheckBox\nDim lblStatus As Label\n\nchkAgree.Text = \"I Agree\"\nchkAgree.Checked = False\nlblStatus.Text = \"\"\n\n\' CheckBox CheckedChanged Event\nSub chkAgree_CheckedChanged()\n    \' Fix the error: check if the checkbox is checked\n    If chkAgree.___ = True Then\n        lblStatus.Text = \"Checked\"\n    Else\n        lblStatus.Text = \"Unchecked\"\n    End If\nEnd Sub',0,'00:00','2026-08-22 08:07:15'),(142,'27','gui5','Dim rdoMale As RadioButton\nDim rdoFemale As RadioButton\nDim lblGender As Label\nDim btnSubmit As Button\n\nrdoMale.Text = \"Male\"\nrdoFemale.Text = \"Female\"\n\nrdoMale.Checked = True\nrdoFemale.Checked = False\n\nlblGender.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    If rdoMale.Checked = True Then\n        lblGender.Text = \"Male\"\n    ElseIf rdoFemale.Checked = True Then\n        lblGender.Text = \"Female\"\n    End If\nEnd Sub',0,'00:00','2026-08-22 08:09:11'),(143,'27','gui6','Dim lstFruits As ListBox\nDim lblSelected As Label\nDim btnShow As Button\n\nlstFruits.Items = \"Apple,Banana,Orange\"\nlstFruits.SelectedItem = \"Banana\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnShow_Click()\n    lblSelected.Text = lstFruits.SelectedItem\nEnd Sub',0,'00:00','2026-08-22 08:09:49'),(144,'27','gui7','Dim cmbColors As ComboBox\nDim lblChoice As Label\nDim btnSelect As Button\n\ncmbColors.Items = \"Red,Green,Blue\"\ncmbColors.SelectedItem = \"Blue\"\nlblChoice.Text = \"\"\n\n\' Button Click Event\nSub btnSelect_Click()\n    \' Get the SelectedItem\n    lblChoice.Text = cmbColors.SelectedItem\nEnd Sub',0,'00:00','2026-08-22 08:10:19'),(145,'27','gui8','Dim chkCheese As CheckBox\nDim chkBacon As CheckBox\nDim lblTotal As Label\nDim btnCalc As Button\n\nchkCheese.Checked = True\nchkBacon.Checked = True\n\n\' Button Click Event\nSub btnCalc_Click()\n    Dim total As Integer = 100\n\n    If chkCheese.Checked = True Then\n        total = total + 20\n    End If\n\n    \' Add condition for Bacon (+30)\n    If chkBacon.Checked = True Then\n        total = total + 30\n    End If\n\n    lblTotal.Text = CStr(total)\nEnd Sub',0,'00:00','2026-08-22 08:11:36'),(146,'27','gui9','Dim txtQty As TextBox\nDim txtPrice As TextBox\nDim lblTotal As Label\nDim btnCalculate As Button\n\ntxtQty.Text = \"5\"\ntxtPrice.Text = \"10\"\n\n\' Button Click Event\nSub btnCalculate_Click()\n    Dim qty As Integer\n    Dim price As Integer\n    Dim total As Integer\n    \n    qty = CInt(txtQty.Text)\n    price = CInt(txtPrice.Text)\n    \n    \' Fix the math operation\n    total = qty * price\n    \n    lblTotal.Text = CStr(total)\nEnd Sub',0,'00:00','2026-08-22 08:11:53'),(147,'27','gui10','Dim txtUser As TextBox\nDim txtPass As TextBox\nDim lblMsg As Label\nDim btnLogin As Button\n\ntxtUser.Text = \"admin\"\ntxtPass.Text = \"1234\"\n\nSub btnLogin_Click()\n    \' Check both username and password\n    If txtUser.Text = \"admin\" And txtPass.Text = \"1234\" Then\n        lblMsg.Text = \"Success\"\n    Else\n        lblMsg.Text = \"Failed\"\n    End If\nEnd Sub',0,'00:00','2026-08-22 08:12:16'),(148,'27','arr1','Dim Subjects() As String = {\"English\", \"Math\", \"Science\", \"Programming\"}\n\n\' Print the first item\nConsole.WriteLine(Subjects(0))',0,'00:00','2026-08-22 08:17:54'),(149,'27','arr2','Dim lstFruits As ListBox\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\", \"Mango\"}\n\n\' Fix the For loop syntax\nFor i = 0 To Fruits.Length - 1\n    lstFruits.Items.Add(Fruits(i))\nNext',0,'00:00','2026-08-22 08:18:12'),(150,'27','arr3','Dim cmbLangs As ComboBox\nDim Languages() As String = {\"VB.NET\", \"Java\", \"Python\", \"C#\"}\n\n\' Fix the For Each loop\nFor Each Language As String In Languages\n    cmbLangs.Items.Add(Language)\nNext',0,'00:00','2026-08-22 08:18:31'),(151,'27','arr4','Dim lstFruits As ListBox\nDim lblSelected As Label\n\nlstFruits.Items = \"Apple,Banana,Orange,Mango\"\n\n\' Set the selected index to 2 (which is Orange)\nlstFruits.SelectedIndex = 2\n\n\' Get the selected item\nlblSelected.Text = lstFruits.SelectedItem',0,'00:00','2026-08-22 08:18:51'),(152,'27','arr5','Dim lstDays As ListBox\nDim Days() As String = {\n    \"Monday\",\n    \"Tuesday\",\n    \"Wednesday\",\n    \"Thursday\",\n    \"Friday\"\n}\n\n\' Loop through the Days array and add to ListBox\nFor Each Day As String In Days\n    lstDays.Items.Add(Day)\nNext',0,'00:00','2026-08-22 08:19:29'),(153,'27','1d_arr1','Dim lstScores As ListBox\nDim Scores() As Integer = {85, 90, 78, 95, 88}\n\n\' Loop through the scores and add each to lstScores\nFor Each Score As Integer In Scores\n    lstScores.Items.Add(Score)\nNext',0,'00:00','2026-08-22 08:20:10'),(154,'27','1d_arr2','Dim lblTotal As Label\nDim Scores() As Integer = {85, 90, 78, 95, 88}\nDim Total As Integer = 0\n\nFor Each Score As Integer In Scores\n    \' Add the current score to Total\n    Total += Score\nNext\n\nlblTotal.Text = \"Total = \" & Total',0,'00:00','2026-08-22 08:20:31'),(155,'27','1d_arr3','Dim lblStatus As Label\nDim Students() As String = {\"John\", \"Maria\", \"Peter\", \"Anna\"}\n\nFor Each Student As String In Students\n    \' Fix the If statement condition\n    If Student = \"Maria\" Then\n        lblStatus.Text = \"Student Found!\"\n    End If\nNext',0,'00:00','2026-08-22 08:20:53'),(156,'27','1d_arr4','Dim lblFruit As Label\nDim Fruits() As String = {\"Apple\", \"Banana\", \"Orange\"}\n\n\' Change \"Banana\" (index 1) to \"Mango\"\nFruits(1) = \"Mango\"\n\nlblFruit.Text = Fruits(1)',0,'00:00','2026-08-22 08:21:12'),(157,'27','1d_arr5','Dim lblMax As Label\nDim Scores() As Integer = {78, 95, 88, 91, 84}\nDim Highest As Integer = Scores(0)\n\n\' Start the loop from index 1 to the end of the array\nFor i As Integer = 1 To 4\n    If Scores(i) > Highest Then\n        Highest = Scores(i)\n    End If\nNext\n\nlblMax.Text = Highest',0,'00:00','2026-08-22 08:21:33'),(158,'27','2d_arr1','Dim lstGrades As ListBox\nDim Grades(,) As Integer = {\n    {90, 85, 88},\n    {78, 92, 80},\n    {95, 89, 91}\n}\n\n\' Use nested loops to process rows and columns\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        lstGrades.Items.Add(Grades(i, j))\n    Next\nNext',0,'00:00','2026-08-22 08:21:58'),(159,'27','2d_arr2','Dim lstTable As ListBox\nDim Table(2, 2) As Integer\n\n\' Generate the table\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Table(i, j) = (i + 1) * (j + 1)\n    Next\nNext\n\n\' Format and display the table\nFor i As Integer = 0 To 2\n    Dim Row As String = \"\"\n    For j As Integer = 0 To 2\n        \' Append to the Row string with a space\n        Row &= Table(i, j) & \" \"\n    Next\n    lstTable.Items.Add(Row)\nNext',0,'00:00','2026-08-22 08:22:15'),(160,'27','2d_arr3','Dim lstSalary As ListBox\nDim Salary(,) As Integer = {\n    {15000, 17000},\n    {18000, 20000},\n    {22000, 25000}\n}\n\nFor i As Integer = 0 To 2\n    \' Complete the string concatenation\n    Dim entry As String = \"Employee \" & (i + 1) & \": \" & Salary(i, 0) & \" - \" & Salary(i, 1)\n    lstSalary.Items.Add(entry)\nNext',0,'00:00','2026-08-22 08:22:31'),(161,'27','2d_arr4','Dim lblTotal As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Total As Integer = 0\n\n\' Fix the nested loops\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        Total += Scores(i, j)\n    Next\nNext\n\nlblTotal.Text = \"Total = \" & Total',0,'00:00','2026-08-22 08:23:16'),(162,'27','2d_arr5','Dim lblHighest As Label\nDim Scores(,) As Integer = {\n    {85, 90, 88},\n    {78, 92, 81},\n    {95, 89, 87}\n}\nDim Highest As Integer = Scores(0, 0)\n\nFor i As Integer = 0 To 2\n    For j As Integer = 0 To 2\n        \' Compare the current element to the highest found so far\n        If Scores(i, j) > Highest Then\n            Highest = Scores(i, j)\n        End If\n    Next\nNext\n\nlblHighest.Text = Highest',0,'00:00','2026-08-22 08:23:34'),(163,'27','dyn_arr1','Dim lstColors As ListBox\n\n\' Declare a static array with highest index 2\nDim Colors(2) As String\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext',0,'00:00','2026-08-22 08:23:52'),(164,'27','dyn_arr2','Dim lstColors As ListBox\n\n\' Declare a dynamic array (empty parentheses)\nDim Colors() As String\n\n\' Allocate memory for 3 elements (index 0 to 2)\nReDim Colors(2)\n\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext',0,'00:00','2026-08-22 08:24:08'),(165,'27','dyn_arr3','Dim lstColors As ListBox\nDim Colors() As String\n\nReDim Colors(2)\nColors(0) = \"Red\"\nColors(1) = \"Blue\"\nColors(2) = \"Green\"\n\n\' Resize the array while preserving the existing data\nReDim Preserve Colors(4)\n\nColors(3) = \"Yellow\"\nColors(4) = \"Black\"\n\nFor Each Color As String In Colors\n    lstColors.Items.Add(Color)\nNext',0,'00:00','2026-08-22 08:24:34'),(166,'27','dyn_arr4','Dim lblOutput As Label\nDim Numbers() As Integer\n\nReDim Numbers(2)\nNumbers(0) = 10\nNumbers(1) = 20\nNumbers(2) = 30\n\n\' Resize WITHOUT Preserve to 5 elements (index 5)\nReDim Numbers(5)\n\n\' Print the first element, which has been reset!\nlblOutput.Text = Numbers(0)',0,'00:00','2026-08-22 08:24:54'),(167,'3','if1','Dim age As Integer\nage = 20\n\nIf age > 18 Then\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If',0,'00:00','2026-08-22 08:32:20'),(168,'3','if2','Dim score As Integer\nscore = 85\n\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\nElseIf score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If',0,'00:00','2026-08-22 08:32:45'),(169,'3','if3','Dim num As Integer\nnum = 50\n\nIf num > 0 And num < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If',0,'00:00','2026-08-22 08:33:05'),(170,'3','if4','Dim day As String\nday = \"Saturday\"\n\nIf day = \"Saturday\" Or day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If',0,'00:00','2026-08-22 08:42:35'),(171,'3','if5','Dim loggedIn As Boolean = True\nDim role As String = \"Admin\"\n\nIf loggedIn = True Then\n    If role = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If',0,'00:00','2026-08-22 08:42:59'),(172,'3','loop1','For i As Integer = 1 To 5\n    Console.WriteLine(i)\nNext',0,'00:00','2026-08-22 08:45:26'),(173,'3','loop2','Dim sum As Integer = 0\n\nFor i As Integer = 1 To 10\n    \' Add i to the sum\n    sum = sum + i\nNext\n\nConsole.WriteLine(sum)',0,'00:00','2026-08-22 08:47:07'),(174,'3','loop3','Dim count As Integer = 3\n\nWhile count >= 1\n    Console.WriteLine(count)\n    count = count - 1\nEnd While',0,'00:00','2026-08-22 08:55:46'),(175,'3','loop4','For i As Integer = 2 To 6 Step 2\n    Console.WriteLine(i)\nNext',0,'00:00','2026-08-22 08:56:16'),(176,'3','loop5','Dim x As Integer = 10\n\nDo\n    Console.WriteLine(x)\n    x = x + 1\nLoop While x < 10',0,'00:00','2026-08-22 09:18:34'),(177,'3','str1','Dim firstName As String\nDim lastName As String\n\nfirstName = \"John\"\nlastName = \"Doe\"\n\n\' Fix the error: use the correct operator to combine strings\nConsole.WriteLine(firstName & \" \" & lastName)',0,'00:00','2026-08-24 06:16:24'),(178,'30','var1','Dim name As String\nname = \"Your Name\"\nConsole.WriteLine(name)',0,'00:00','2026-08-27 06:21:09'),(179,'30','var2','\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)',0,'00:00','2026-08-27 06:21:23'),(180,'30','var3','Dim number As Integer\n\' Fix the error: you cannot assign text to an Integer\nnumber = 123\nConsole.WriteLine(number)',0,'00:00','2026-08-27 06:26:52'),(181,'31','var1','Dim name As String\nname = \"Your Name\"\nConsole.WriteLine(name)',0,'00:00','2026-08-27 06:30:01'),(182,'31','var2','\' Fix the error: replace ___ with the correct data type\nDim age As Integer\nage = 25\nConsole.WriteLine(age)',0,'00:00','2026-08-27 06:30:18'),(183,'31','var3','Dim number As Integer\nnumber = 123\n\nConsole.WriteLine(number)',0,'00:00','2026-08-27 06:31:15'),(184,'31','var4','Dim price As Double\n\' Assign 19.99 to price and print it\nprice = 19.99\nConsole.WriteLine(price)',0,'00:00','2026-08-27 06:31:53'),(185,'31','var5','Dim isReady As Boolean\n\' Assign True to isReady and print it\nisReady = True\nConsole.WriteLine(isReady)',0,'00:00','2026-08-27 06:32:25'),(186,'31','if1','Dim age As Integer\nage = 20\n\nIf age > 18 Then\n    Console.WriteLine(\"Adult\")\nElse\n    Console.WriteLine(\"Minor\")\nEnd If',0,'00:00','2026-08-27 06:33:06'),(187,'31','if2','Dim score As Integer\nscore = 85\n\nIf score >= 90 Then\n    Console.WriteLine(\"A\")\nElseIf score >= 80 Then\n    Console.WriteLine(\"B\")\nElseIf score >= 70 Then\n    Console.WriteLine(\"C\")\nElse\n    Console.WriteLine(\"F\")\nEnd If',0,'00:00','2026-08-27 06:33:30'),(188,'31','if3','Dim num As Integer\nnum = 50\n\nIf num > 0 And num < 100 Then\n    Console.WriteLine(\"Valid\")\nEnd If',0,'00:00','2026-08-27 06:34:02'),(189,'31','if4','Dim day As String\nday = \"Saturday\"\n\nIf day = \"Saturday\" Or day = \"Sunday\" Then\n    Console.WriteLine(\"Weekend\")\nEnd If',0,'00:00','2026-08-27 06:34:35'),(190,'31','if5','Dim loggedIn As Boolean = True\nDim role As String = \"Admin\"\n\nIf loggedIn = True Then\n    If role = \"Admin\" Then\n        Console.WriteLine(\"Welcome Admin\")\n    End If\nEnd If',0,'00:00','2026-08-27 06:35:00'),(191,'31','loop1','For i As Integer = 1 To 5\n    Console.WriteLine(i)\nNext',0,'00:00','2026-08-27 06:35:30'),(192,'31','loop2','Dim sum As Integer = 0\nFor i As Integer = 1 To 10\n    sum = sum + i\nNext\nConsole.WriteLine(sum)',0,'00:00','2026-08-27 06:35:51'),(193,'31','loop3','Dim count As Integer = 3\n\nWhile count > 0\n    Console.WriteLine(count)\n    count = count - 1\nEnd While',0,'00:00','2026-08-27 06:36:15'),(194,'31','loop4','For i As Integer = 2 To 6 Step 2\n    Console.WriteLine(i)\nNext',0,'00:00','2026-08-27 06:36:40'),(195,'31','loop5','Dim x As Integer = 10\nDo\n    Console.WriteLine(x)\n    x = x + 1\nLoop While x < 10',0,'00:00','2026-08-27 06:37:06'),(196,'31','str1','Dim firstName As String\nDim lastName As String\nfirstName = \"John\"\nlastName = \"Doe\"\n\nConsole.WriteLine(firstName & \" \" & lastName)',0,'00:00','2026-08-27 06:37:37'),(197,'31','str2','Dim name As String\nDim age As Integer\nname = \"John\"\nage = 25\n\nConsole.WriteLine(\"Name: \" & name & \", Age: \" & age)',0,'00:00','2026-08-27 06:38:02'),(198,'31','str3','Dim word As String = \"Apple\"\nDim len As Integer = word.Length\nConsole.WriteLine(len)',0,'00:00','2026-08-27 06:38:38'),(199,'31','str4','Dim text As String = \"Programming\"\nDim part As String = text.Substring(0,3)\nConsole.WriteLine(part)',0,'00:00','2026-08-27 06:39:32'),(200,'31','str5','Dim word As String = \"hello\"\nDim upperWord As String = word.ToUpper()\nConsole.WriteLine(upperWord)',0,'00:00','2026-08-27 06:40:36'),(201,'31','gui1','Dim btnSubmit As Button\nDim lblMessage As Label\n\nbtnSubmit.Text = \"Click Me\"\nlblMessage.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    lblMessage.Text = \"Button Clicked!\"\nEnd Sub',0,'00:00','2026-08-27 06:41:47'),(202,'31','gui2','Dim txtName As TextBox\nDim lblDisplay As Label\nDim btnCopy As Button\n\ntxtName.Text = \"John Doe\"\nlblDisplay.Text = \"\"\n\n\' Button Click Event\nSub btnCopy_Click()\n    lblDisplay.Text = txtName.Text\nEnd Sub',0,'00:00','2026-08-27 06:42:46'),(203,'31','gui3','Dim txtNum1 As TextBox\nDim txtNum2 As TextBox\nDim lblResult As Label\nDim btnAdd As Button\n\ntxtNum1.Text = \"10\"\ntxtNum2.Text = \"20\"\nlblResult.Text = \"\"\n\n\' Button Click Event\nSub btnAdd_Click()\n    Dim num1 As Integer\n    Dim num2 As Integer\n    Dim result As Integer\n    \n    \' Convert TextBox text to Integer\n    num1 = CInt(txtNum1.Text)\n    num2 = CInt(txtNum2.Text)\n    \n    result = num1 + num2\n    \n    \' Convert Integer result to String\n    lblResult.Text = CStr(result)\nEnd Sub',0,'00:00','2026-08-27 06:43:16'),(204,'31','gui4','Dim chkAgree As CheckBox\nDim lblStatus As Label\n\nchkAgree.Text = \"I Agree\"\nchkAgree.Checked = False\nlblStatus.Text = \"\"\n\nSub chkAgree_CheckedChanged()\n    If chkAgree.Checked = True Then\n        lblStatus.Text = \"Checked\"\n    Else\n        lblStatus.Text = \"Unchecked\"\n    End If\nEnd Sub',0,'00:00','2026-08-27 06:52:17'),(205,'31','gui5','Dim rdoMale As RadioButton\nDim rdoFemale As RadioButton\nDim lblGender As Label\nDim btnSubmit As Button\n\nrdoMale.Text = \"Male\"\nrdoFemale.Text = \"Female\"\nrdoMale.Checked = True\nrdoFemale.Checked = False\nlblGender.Text = \"\"\n\n\' Button Click Event\nSub btnSubmit_Click()\n    If rdoMale.Checked = True Then\n        lblGender.Text = \"Male\"\n    ElseIf rdoFemale.Checked = True Then\n        lblGender.Text = \"Female\"\n    End If\nEnd Sub',0,'00:00','2026-08-27 06:53:04'),(206,'31','gui6','Dim lstFruits As ListBox\nDim lblSelected As Label\nDim btnShow As Button\n\nlstFruits.Items = \"Apple,Banana,Orange\"\nlstFruits.SelectedItem = \"Banana\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnShow_Click()\n    lblSelected.Text = lstFruits.SelectedItem\nEnd Sub\n\n',2,'00:00','2026-08-27 07:06:35'),(207,'31','gui7','Dim cboColors As ComboBox\nDim lblSelected As Label\nDim btnSelect As Button\n\ncboColors.Items = \"Red,Green,Blue\"\ncboColors.SelectedItem = \"Blue\"\nlblSelected.Text = \"\"\n\n\' Button Click Event\nSub btnSelect_Click()\n    lblSelected.Text = cboColors.SelectedItem\nEnd Sub\n',5,'00:00','2026-08-27 07:11:28'),(208,'31','gui8','Dim chkCheese As CheckBox\nDim chkBacon As CheckBox\nDim lblTotal As Label\nDim btnCalc As Button\n\nchkCheese.Checked = True\nchkBacon.Checked = True\n\n\' Button Click Event\nSub btnCalc_Click()\n    Dim total As Integer = 100\n    \n    If chkCheese.Checked = True Then\n        total = total + 20\n    End If\n    \n    \' Add condition for Bacon (+30)\n    If chkBacon.Checked = True Then\n        total = total + 30\n    End If\n    \n    lblTotal.Text = CStr(total)\nEnd Sub',0,'00:00','2026-08-27 07:27:32'),(209,'31','gui9','Dim txtQty As TextBox\nDim txtPrice As TextBox\nDim lblTotal As Label\nDim btnCalculate As Button\n\ntxtQty.Text = \"5\"\ntxtPrice.Text = \"10\"\n\n\' Button Click Event\nSub btnCalculate_Click()\n    Dim qty As Integer\n    Dim price As Integer\n    Dim total As Integer\n    \n    qty = CInt(txtQty.Text)\n    price = CInt(txtPrice.Text)\n    \n    \' Fix the math operation\n    total = qty * price\n    \n    lblTotal.Text = CStr(total)\nEnd Sub',0,'00:00','2026-08-27 07:36:28'),(210,'31','gui10','Dim txtUser As TextBox\nDim txtPass As TextBox\nDim lblMsg As Label\nDim btnLogin As Button\n\ntxtUser.Text = \"admin\"\ntxtPass.Text = \"1234\"\n\nSub btnLogin_Click()\n    \' Check both username and password\n    If txtUser.Text = \"admin\" And txtPass.Text = \"1234\" Then\n        lblMsg.Text = \"Success\"\n    Else\n        lblMsg.Text = \"Failed\"\n    End If\nEnd Sub\n',3,'00:00','2026-08-27 07:44:28');
/*!40000 ALTER TABLE `vbnet_simulations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-09-10  2:21:53
