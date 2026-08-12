-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 12, 2026 at 02:57 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `elearning`
--

-- --------------------------------------------------------

--
-- Table structure for table `achievements`
--

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fa-trophy',
  `points` int(11) DEFAULT 10,
  `criteria_type` varchar(50) DEFAULT NULL,
  `criteria_value` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`id`, `course_id`, `title`, `instructions`, `created_at`) VALUES
(1, 3, 'activity 1', 'create a time machine', '2025-05-31 15:19:23'),
(2, 5, 'activity 1', 'make a time machine using python', '2025-05-31 16:24:40'),
(3, 5, 'Activity 2', 'create a simple calculator in vb.net', '2025-06-01 15:46:27'),
(4, 4, 'TEST 1', 'test', '2025-11-05 09:14:31'),
(5, 8, 'Act 1', 'just do it', '2025-11-18 03:03:19');

-- --------------------------------------------------------

--
-- Table structure for table `activity_feedback`
--

CREATE TABLE `activity_feedback` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `activity_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_feedback`
--

INSERT INTO `activity_feedback` (`id`, `student_id`, `activity_id`, `course_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 22, 5, 8, 5, 'test 123', '2025-11-18 15:03:08', '2025-11-18 15:03:08');

-- --------------------------------------------------------

--
-- Table structure for table `activity_submissions`
--

CREATE TABLE `activity_submissions` (
  `id` int(11) NOT NULL,
  `activity_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submission_file` varchar(255) DEFAULT NULL,
  `submission_text` text DEFAULT NULL,
  `submission_date` datetime DEFAULT current_timestamp(),
  `grade` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `status` enum('submitted','graded','resubmit') DEFAULT 'submitted'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_submissions`
--

INSERT INTO `activity_submissions` (`id`, `activity_id`, `student_id`, `submission_file`, `submission_text`, `submission_date`, `grade`, `feedback`, `status`) VALUES
(1, 2, 14, 'uploads/submissions/1748760203_683bf68b25172.pdf', 'print(\"hello World\"', '2025-06-01 14:46:37', 97.00, 'good job bert?', 'graded'),
(2, 2, 3, 'uploads/submissions/1748762446_683bff4edd6e9.jpg', 'test', '2025-09-18 01:54:58', 75.00, 'test??', 'graded'),
(3, 2, 21, 'uploads/submissions/1748823683_683cee83ec4ab.docx', 'Hoy yung mga barkada mo nambabato sa bahay namin!!', '2025-06-02 08:21:23', 100.00, 'Bat ganyan yan?? ulitin mo yan', 'graded'),
(4, 3, 14, 'uploads/submissions/1748827614_683cfdde21965.docx', 'test', '2025-06-02 09:26:54', 100.00, 'ge', 'graded'),
(5, 4, 22, '', 'test', '2025-11-05 17:15:05', 100.00, 'test', 'graded'),
(6, 5, 22, 'uploads/submissions/1770684285_698a7f7de91c7.pdf', 'test', '2026-06-10 16:27:50', 100.00, 'nice', 'graded');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `code` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `teacher_id`, `course_name`, `code`) VALUES
(1, 2, '', 'BDC015'),
(2, 2, '', 'FD23EA'),
(3, 12, 'science', '08096B'),
(5, 13, 'VBX', '08E095'),
(6, 13, 'luna', '847A09'),
(8, 11, 'LUNA', '4A34E4');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`id`, `course_id`, `student_id`) VALUES
(1, 3, 3),
(5, 5, 3),
(4, 5, 14),
(6, 5, 21),
(8, 8, 22),
(9, 8, 23);

-- --------------------------------------------------------

--
-- Table structure for table `lectures`
--

CREATE TABLE `lectures` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lectures`
--

INSERT INTO `lectures` (`id`, `course_id`, `title`, `content`, `created_at`) VALUES
(1, 3, 'LECTURE 1', 'uploads/lectures/1748704363_smartwatch.pdf', '2025-05-31 15:12:43'),
(2, 5, 'LECTURE 1', 'uploads/lectures/1748708660_LEC-4.pptx', '2025-05-31 16:24:20'),
(3, 3, 'tesr', 'easdasdasfasfasf', '2025-09-17 16:59:11'),
(9, 8, 'Programming', 'this is new', '2025-11-18 03:10:41'),
(10, 8, 'Sample', 'uploads/lectures/1770639380_Lessons_2_and_3_VB.NET_Basic_Controls.pdf', '2026-02-09 12:16:20'),
(11, 5, 'Conditional Statements', 'Lectures/Conditional-Statements.pdf', '2026-06-15 03:27:03'),
(12, 5, 'Introduction to If...Then...Else', 'Lectures/_Introduction-to-If...Then...Else.pdf', '2026-06-15 03:27:03'),
(13, 5, 'If-elseif-else', 'Lectures/If-elseif-else.pdf', '2026-06-15 03:27:03'),
(14, 5, 'The Select Case Statement', 'Lectures/The-Select-Case-Statement.pdf', '2026-06-15 03:27:03');

-- --------------------------------------------------------

--
-- Table structure for table `lecture_feedback`
--

CREATE TABLE `lecture_feedback` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `lecture_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lecture_feedback`
--

INSERT INTO `lecture_feedback` (`id`, `student_id`, `lecture_id`, `course_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(3, 22, 9, 8, 4, 'sample', '2025-11-18 03:11:58', '2026-02-10 00:44:20'),
(4, 22, 10, 8, 4, 'test', '2026-02-09 12:17:48', '2026-02-09 12:17:48');

-- --------------------------------------------------------

--
-- Table structure for table `lesson_sections`
--

CREATE TABLE `lesson_sections` (
  `id` int(11) NOT NULL,
  `lesson_number` int(11) NOT NULL,
  `section_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content_text` text DEFAULT NULL,
  `pdf_path` varchar(500) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lesson_sections`
--

INSERT INTO `lesson_sections` (`id`, `lesson_number`, `section_number`, `title`, `content_text`, `pdf_path`, `sort_order`, `created_at`) VALUES
(1, 1, 1, 'Section 1: Installing Visual Studio 2022', '<h3>Installing Visual Studio 2022 for VB.NET Development</h3>\r\n<p>Visual Studio 2022 is the recommended IDE for VB.NET programming. It provides a powerful integrated development environment that makes building Windows applications easy.</p>\r\n<h4>System Requirements</h4>\r\n<ul>\r\n<li>Windows 10 version 1903 or higher, or Windows 11</li>\r\n<li>At least 4 GB RAM (8 GB recommended)</li>\r\n<li>800 MB to 210 GB of disk space depending on features</li>\r\n</ul>\r\n<h4>Installation Steps</h4>\r\n<ol>\r\n<li>Go to <strong>visualstudio.microsoft.com</strong> and download the <em>Community Edition</em> (free).</li>\r\n<li>Run the installer and select the <strong>\".NET desktop development\"</strong> workload.</li>\r\n<li>Click Install. The process will take 15–30 minutes depending on your connection.</li>\r\n<li>Once installed, launch Visual Studio 2022 and sign in with a Microsoft account (optional).</li>\r\n</ol>\r\n<p>After installation you should see the Visual Studio start page where you can create or open projects.</p>', 'Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf', 1, '2026-06-10 14:17:37'),
(2, 1, 2, 'Section 2: Getting Started with VB.NET Basics', '<h3>VB.NET Basics — Your First Program</h3>\r\n<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>\r\n<h4>Creating Your First Project</h4>\r\n<ol>\r\n<li>Open Visual Studio 2022.</li>\r\n<li>Click <strong>\"Create a new project\"</strong>.</li>\r\n<li>Search for <em>\"Windows Forms App\"</em> and select the <strong>VB</strong> version.</li>\r\n<li>Name your project (e.g., <em>HelloWorld</em>) and click <strong>Create</strong>.</li>\r\n</ol>\r\n<h4>The VB.NET IDE Layout</h4>\r\n<ul>\r\n<li><strong>Toolbox</strong> – drag controls (buttons, textboxes) onto your form.</li>\r\n<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor.</li>\r\n<li><strong>Solution Explorer</strong> – view project files.</li>\r\n<li><strong>Code Editor</strong> – write your VB.NET code (double-click a control to open).</li>\r\n</ul>\r\n<h4>Basic Button Code Example</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px\">\r\nPrivate Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click\r\n    MessageBox.Show(\"Hello, World!\")\r\nEnd Sub\r\n</pre>\r\n<p>Run the project with <strong>F5</strong> and click the button to see your first message box!</p>', 'Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf', 2, '2026-06-10 14:17:37'),
(3, 2, 1, 'Section 1: Introduction to VB.NET and the IDE', '<h3>Visual Basic .NET — Language Overview</h3>\r\n<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>\r\n<h4>Key Features of VB.NET</h4>\r\n<ul>\r\n<li><strong>Object-Oriented</strong> — supports classes, inheritance, and encapsulation.</li>\r\n<li><strong>Event-Driven</strong> — code runs in response to user actions (clicks, key presses).</li>\r\n<li><strong>Easy Syntax</strong> — English-like syntax makes it beginner-friendly.</li>\r\n<li><strong>Integrated with .NET</strong> — access to thousands of .NET libraries.</li>\r\n</ul>\r\n<h4>The Visual Studio 2022 IDE Layout</h4>\r\n<ul>\r\n<li><strong>Toolbox</strong> – drag controls (buttons, textboxes, labels) onto your form.</li>\r\n<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor for controls.</li>\r\n<li><strong>Solution Explorer</strong> – view and manage all project files.</li>\r\n<li><strong>Form Designer</strong> – visual design surface for building your UI.</li>\r\n<li><strong>Code Editor</strong> – write your VB.NET logic (double-click a control to open).</li>\r\n</ul>\r\n<h4>Creating a New Project</h4>\r\n<ol>\r\n<li>Open Visual Studio 2022 and click <strong>Create a new project</strong>.</li>\r\n<li>Search for <em>Windows Forms App</em> and select the <strong>VB</strong> (.NET) version.</li>\r\n<li>Name your project and click <strong>Create</strong>.</li>\r\n<li>The IDE opens with a blank Form1 ready to design.</li>\r\n</ol>', 'Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf', 1, '2026-06-14 04:23:23'),
(4, 2, 2, 'Section 2: Basic Controls and Their Properties', '<h3>Basic Controls in VB.NET</h3>\r\n<p>Controls are the building blocks of a VB.NET Windows Forms application. You drag them from the <strong>Toolbox</strong> onto your form and customize them via the <strong>Properties Window</strong>.</p>\r\n<h4>Common Controls</h4>\r\n<ul>\r\n<li><strong>Button</strong> – triggers an action when clicked. Key property: <code>Text</code>.</li>\r\n<li><strong>TextBox</strong> – allows users to enter or display text. Key property: <code>Text</code>.</li>\r\n<li><strong>Label</strong> – displays read-only text on the form. Key property: <code>Text</code>.</li>\r\n<li><strong>CheckBox</strong> – a toggle option (checked/unchecked). Key property: <code>Checked</code>.</li>\r\n<li><strong>RadioButton</strong> – lets users pick one option from a group. Key property: <code>Checked</code>.</li>\r\n<li><strong>PictureBox</strong> – displays an image. Key properties: <code>Image</code>, <code>SizeMode</code>.</li>\r\n<li><strong>Timer</strong> – fires events at regular intervals. Key property: <code>Interval</code> (milliseconds).</li>\r\n<li><strong>DateTimePicker</strong> – lets users select a date/time. Key property: <code>Value</code>.</li>\r\n</ul>\r\n<h4>Handling Events</h4>\r\n<p>Double-click any control in the designer to auto-generate its event handler. Example for a Button:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nPrivate Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click\r\n    MessageBox.Show(\"Hello, World!\")\r\nEnd Sub\r\n</pre>\r\n<h4>Key Properties Common to All Controls</h4>\r\n<ul>\r\n<li><code>Name</code> – the variable name used in code.</li>\r\n<li><code>Text</code> – the visible text label.</li>\r\n<li><code>Visible</code> – show or hide the control.</li>\r\n<li><code>Enabled</code> – allow or prevent user interaction.</li>\r\n<li><code>BackColor / ForeColor</code> – background and text color.</li>\r\n<li><code>Font</code> – font style and size.</li>\r\n</ul>', 'Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf', 2, '2026-06-14 04:23:23'),
(5, 3, 1, 'Section 1: Variable and Constant Declaration', '<h3>Lesson 4: Variable and Constant Declaration</h3>\r\n<p>Variables and constants are essentially \"containers\" for storing data values. In VB.NET, they must be declared before they can be used.</p>\r\n\r\n<h4>Data Types in VB.NET</h4>\r\n<ul>\r\n<li><strong>Integer</strong> – whole numbers (e.g., 10, -5).</li>\r\n<li><strong>Double / Decimal</strong> – numbers with decimals (e.g., 19.99).</li>\r\n<li><strong>String</strong> – text enclosed in double quotes (e.g., \"Hello\").</li>\r\n<li><strong>Boolean</strong> – True or False values.</li>\r\n<li><strong>Char</strong> – a single character (e.g., \"A\").</li>\r\n</ul>\r\n\r\n<h4>Declaring Variables</h4>\r\n<p>Use the <code>Dim</code> keyword to declare a variable whose user-facing value can change during execution.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim age As Integer = 25\r\nDim name As String = \"John Doe\"\r\n</pre>\r\n\r\n<h4>Declaring Constants</h4>\r\n<p>Use the <code>Const</code> keyword to declare a value that cannot be changed once the program is running.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nConst PI As Double = 3.14159\r\nConst VAT_RATE As Decimal = 0.12\r\n</pre>\r\n\r\n<h4>Naming Rules</h4>\r\n<ul>\r\n<li>Must begin with a letter or underscore.</li>\r\n<li>Cannot contain spaces or special characters like @, #, %.</li>\r\n<li>Cannot be a reserved keyword (like Dim, Sub, Integer).</li>\r\n</ul>', 'Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf', 1, '2026-06-14 04:35:01'),
(6, 3, 2, 'Section 2: Operators and Data Formats', '<h3>Lesson 5: Visual Basic Operators and Data Formats</h3>\r\n<p>Operators are symbols used to perform operations on variables and values.</p>\r\n\r\n<h4>Arithmetic Operators</h4>\r\n<ul>\r\n<li><strong>+</strong> (Addition)</li>\r\n<li><strong>-</strong> (Subtraction)</li>\r\n<li><strong>*</strong> (Multiplication)</li>\r\n<li><strong>/</strong> (Division)</li>\r\n<li><strong>Mod</strong> (Modulo / Remainder)</li>\r\n<li><strong>^</strong> (Exponentiation)</li>\r\n</ul>\r\n\r\n<h4>Assignment Operators</h4>\r\n<p>Used to assign values to variables, often combined with arithmetic.</p>\r\n<ul>\r\n<li><strong>=</strong> (Assign)</li>\r\n<li><strong>+=</strong> (Add and assign, e.g., <code>x += 5</code> is same as <code>x = x + 5</code>)</li>\r\n<li><strong>-=</strong> (Subtract and assign)</li>\r\n</ul>\r\n\r\n<h4>Relational & Logical Operators</h4>\r\n<ul>\r\n<li><strong>Relational:</strong> <code>=</code> (Equal), <code>&lt;&gt;</code> (Not Equal), <code>&gt;</code>, <code>&lt;</code>, <code>&gt;=</code>, <code>&lt;=</code></li>\r\n<li><strong>Logical:</strong> <code>And</code>, <code>Or</code>, <code>Not</code>, <code>AndAlso</code>, <code>OrElse</code></li>\r\n</ul>\r\n\r\n<h4>Data Formatting</h4>\r\n<p>You can format numbers as currencies, percentages, or customize date displays using the <code>.ToString()</code> method or built-in functions like <code>FormatCurrency()</code>.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim price As Decimal = 1500\r\nMessageBox.Show(FormatCurrency(price)) \' Displays: $1,500.00\r\n</pre>', 'Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf', 2, '2026-06-14 04:35:01'),
(7, 3, 3, 'Section 3: Exception Handling', '<h3>Lesson 6: Exception Handling</h3>\r\n<p>Exception handling ensures your program doesn\'t crash when it encounters an unexpected error (like dividing by zero or entering text instead of a number).</p>\r\n\r\n<h4>The Try...Catch Block</h4>\r\n<p>The standard way to handle errors in VB.NET is using a Try...Catch structure.</p>\r\n\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nTry\r\n    \' Code that might cause an error\r\n    Dim result As Integer = 10 / 0\r\nCatch ex As Exception\r\n    \' Code that runs if an error occurs\r\n    MessageBox.Show(\"An error occurred: \" & ex.Message)\r\nFinally\r\n    \' Code that always runs (optional)\r\nEnd Try\r\n</pre>\r\n\r\n<h4>Using MessageBox for Alerts</h4>\r\n<p>The <code>MessageBox.Show()</code> method is effectively used within Catch blocks to inform the user what went wrong without breaking the application flow.</p>', 'Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf', 3, '2026-06-14 04:35:01'),
(8, 4, 1, 'Section 1: Relational & Logical Operators', '<h3>Lesson 7: Relational Operators and Logical Operators</h3>\r\n<p>Decision making is a crucial aspect of programming. Before jumping into \"If Statements\", we must fully understand the operators used to compare values and evaluate logic.</p>\r\n\r\n<h4>Relational (Comparison) Operators</h4>\r\n<p>These operators compare two values and result in either <b>True</b> or <b>False</b>.</p>\r\n<ul>\r\n<li><strong>=</strong> : Equal to</li>\r\n<li><strong>&lt;&gt;</strong> : Not equal to</li>\r\n<li><strong>&gt;</strong> : Greater than</li>\r\n<li><strong>&lt;</strong> : Less than</li>\r\n<li><strong>&gt;=</strong> : Greater than or equal to</li>\r\n<li><strong>&lt;=</strong> : Less than or equal to</li>\r\n</ul>\r\n\r\n<h4>Logical Operators</h4>\r\n<p>These operators let you combine multiple conditions.</p>\r\n<ul>\r\n<li><strong>And</strong> : True only if ALL conditions are true.</li>\r\n<li><strong>Or</strong> : True if AT LEAST ONE condition is true.</li>\r\n<li><strong>Not</strong> : Reverses the logical state (True becomes False).</li>\r\n<li><strong>AndAlso</strong> : Short-circuiting version of And (stops checking if the first condition is false).</li>\r\n<li><strong>OrElse</strong> : Short-circuiting version of Or.</li>\r\n</ul>', 'Lectures/Conditional-Statements.pdf', 1, '2026-06-15 03:38:47'),
(9, 4, 2, 'Section 2: The If Statement', '<h3>Lesson 8: The If Statement</h3>\r\n<p>The <code>If</code> condition evaluates an expression. If the expression is true, it executes the code block inside it. If it is false, it skips the code block.</p>\r\n\r\n<h4>Simple If Statement</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf grade >= 75 Then\r\n    MessageBox.Show(\"You passed!\")\r\nEnd If\r\n</pre>\r\n\r\n<h4>If...Else Statement</h4>\r\n<p>Provides a two-way branch. If the condition is true, block 1 executes. Otherwise, block 2 executes.</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf age >= 18 Then\r\n    MessageBox.Show(\"You are an adult.\")\r\nElse\r\n    MessageBox.Show(\"You are a minor.\")\r\nEnd If\r\n</pre>', 'Lectures/_Introduction-to-If...Then...Else.pdf', 2, '2026-06-15 03:38:47'),
(10, 4, 3, 'Section 3: If...ElseIf...Else Statement', '<h3>If...ElseIf...Else Statement</h3>\r\n<p>When you have multiple, distinct conditions to check, the <code>If...ElseIf...Else</code> ladder is the perfect tool.</p>\r\n\r\n<h4>Structure</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nIf grade >= 90 Then\r\n    MessageBox.Show(\"Excellent!\")\r\nElseIf grade >= 80 Then\r\n    MessageBox.Show(\"Good!\")\r\nElseIf grade >= 75 Then\r\n    MessageBox.Show(\"Passed!\")\r\nElse\r\n    MessageBox.Show(\"Failed.\")\r\nEnd If\r\n</pre>\r\n\r\n<p>The program checks conditions from top to bottom. The first True condition it finds will be executed, and the rest will be completely ignored, even if subsequent conditions are also True.</p>', 'Lectures/If-elseif-else.pdf', 3, '2026-06-15 03:38:47'),
(11, 4, 4, 'Section 4: The Select Case Statement', '<h3>The Select Case Statement</h3>\r\n<p>When you need to test a single variable against many different possible exact values, `Select Case` is often cleaner and easier to read than a massive chain of `ElseIf` statements.</p>\r\n\r\n<h4>Structure</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nSelect Case fruitNumber\r\n    Case 1\r\n        MessageBox.Show(\"Apple\")\r\n    Case 2\r\n        MessageBox.Show(\"Banana\")\r\n    Case 3\r\n        MessageBox.Show(\"Orange\")\r\n    Case Else\r\n        MessageBox.Show(\"Unknown fruit\")\r\nEnd Select\r\n</pre>\r\n\r\n<p>You can also check ranges or lists of items:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nSelect Case age\r\n    Case 0 To 12\r\n        MessageBox.Show(\"Child\")\r\n    Case 13, 14, 15, 16, 17, 18, 19\r\n        MessageBox.Show(\"Teenager\")\r\n    Case Is > 19\r\n        MessageBox.Show(\"Adult\")\r\nEnd Select\r\n</pre>', 'Lectures/The-Select-Case-Statement.pdf', 4, '2026-06-15 03:38:47'),
(12, 5, 1, 'Section 1: Introduction to Arrays', '<h3>Lesson 11: Introduction to Arrays</h3>\r\n<p>An array is a collection of variables of the same type, referenced by a common name. Arrays allow you to store multiple items under one variable name, reducing the need to declare dozens of individual variables.</p>\r\n\r\n<h4>Declaring Arrays</h4>\r\n<p>To declare an array in VB.NET, specify the array name, index limits, and data type:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim scores(4) As Integer\r\n</pre>\r\n<p>This declares an array of 5 elements, because indexing starts at <b>0</b>. The indexes are 0, 1, 2, 3, and 4.</p>\r\n\r\n<h4>Assigning and Accessing Values</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nscores(0) = 90\r\nscores(1) = 85\r\nDim firstScore As Integer = scores(0)\r\n</pre>', 'Lectures/2D-Arrays.pdf', 1, '2026-07-31 07:24:23'),
(13, 5, 2, 'Section 2: 2D Arrays — Detailed Lesson', '<h3>Lesson 12: 2D Arrays</h3>\r\n<p>A two-dimensional (2D) array represents a table of values consisting of rows and columns. In VB.NET, you specify both row and column boundaries during declaration.</p>\r\n\r\n<h4>Declaring 2D Arrays</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim matrix(2, 3) As Integer\r\n</pre>\r\n<p>This declares a matrix with 3 rows (indices 0 to 2) and 4 columns (indices 0 to 3), for a total of 12 elements.</p>\r\n\r\n<h4>Accessing 2D Array Fields</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nmatrix(0, 0) = 10\r\nmatrix(1, 2) = 25\r\nDim val As Integer = matrix(1, 2)\r\n</pre>', 'Lectures/2D-Lesson-VBEx.pdf', 2, '2026-07-31 07:24:23'),
(14, 5, 3, 'Section 3: Static vs. Dynamic Arrays', '<h3>Lesson 13: Static vs. Dynamic Arrays</h3>\r\n<p>In VB.NET, arrays can either be static (fixed-size) or dynamic (resizable at runtime).</p>\r\n\r\n<h4>Dynamic Arrays</h4>\r\n<p>If you don\'t specify the size during declaration, the array is dynamic:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim students() As String\r\n</pre>\r\n\r\n<h4>ReDim Statement</h4>\r\n<p>Use the <code>ReDim</code> statement to allocate number of elements at runtime:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nReDim students(9) \' Resize to 10 elements\r\n</pre>\r\n<p><strong>Note:</strong> Calling ReDim clears all existing values in the array! To preserve existing data, use the <code>Preserve</code> keyword:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nReDim Preserve students(14)\r\n</pre>', 'Lectures/Static-vs.-Dynamic-Lesson-VBEx.pdf', 3, '2026-07-31 07:24:24'),
(15, 5, 4, 'Section 4: ListBox with Arrays', '<h3>Lesson 14: ListBox with Arrays</h3>\r\n<p>A ListBox control is used to display a list of items to the user. Combining ListBox controls with arrays is a powerful way to list and manage collections of values.</p>\r\n\r\n<h4>Adding Array Items to a ListBox</h4>\r\n<p>Loop through the array and add elements to the ListBox <code>Items</code> collection:</p>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nDim fruits() As String = {\"Apple\", \"Banana\", \"Orange\"}\r\nFor i As Integer = 0 To fruits.Length - 1\r\n    ListBox1.Items.Add(fruits(i))\r\nNext\r\n</pre>\r\n\r\n<h4>Clearing ListBox Items</h4>\r\n<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem\">\r\nListBox1.Items.Clear()\r\n</pre>', 'Lectures/Listbox-lesson_vbex.pdf', 4, '2026-07-31 07:24:24');

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quizzes`
--

INSERT INTO `quizzes` (`id`, `course_id`, `title`, `created_at`) VALUES
(1, 3, 'quiz 1', '2025-05-31 15:31:11'),
(2, 5, 'quiz 1', '2025-05-31 16:28:24'),
(3, 5, 'Quiz 2', '2025-06-01 15:44:40'),
(4, 5, 'Q3', '2025-06-02 01:30:55'),
(8, 4, 'Q3', '2025-11-17 08:27:38'),
(9, 8, 'Q1', '2025-11-18 03:05:56'),
(10, 8, 'Q2', '2025-11-18 03:07:02'),
(11, 8, 'Q3', '2025-11-18 03:07:28'),
(12, 8, 'QUIZ 4', '2025-11-19 15:21:59'),
(13, 8, 'TEST', '2026-02-01 11:43:57');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_attempts`
--

CREATE TABLE `quiz_attempts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` int(11) NOT NULL,
  `total_questions` int(11) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quiz_attempts`
--

INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `total_questions`, `submission_date`) VALUES
(1, 3, 1, 1, 1, '2025-05-31 15:47:59'),
(2, 14, 2, 1, 2, '2025-05-31 16:29:04'),
(3, 3, 2, 2, 2, '2025-06-01 07:20:29'),
(4, 14, 3, 3, 3, '2025-06-01 16:14:52'),
(5, 14, 4, 1, 1, '2025-06-02 01:31:34'),
(6, 22, 8, 2, 2, '2025-11-17 08:30:25'),
(7, 22, 9, 1, 1, '2025-11-18 03:06:29'),
(8, 22, 10, 0, 1, '2025-11-18 03:09:05'),
(9, 22, 11, 0, 1, '2025-11-18 03:09:20'),
(10, 22, 12, 1, 1, '2026-02-01 11:40:56'),
(11, 22, 13, 2, 2, '2026-02-01 11:44:36');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_choices`
--

CREATE TABLE `quiz_choices` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `choice_text` text NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quiz_choices`
--

INSERT INTO `quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES
(1, 1, 'a', 1),
(2, 1, 'b', 0),
(3, 1, 'c', 0),
(4, 1, 'd', 0),
(5, 2, 'bert', 1),
(6, 2, 'jester', 0),
(7, 2, 'asibor', 0),
(8, 2, 'joanna', 0),
(9, 3, 'bert', 0),
(10, 3, 'jester', 0),
(11, 3, 'asibor', 1),
(12, 3, 'joanna', 0),
(21, 4, 'asibor', 0),
(22, 4, 'vincent', 0),
(23, 4, 'mark', 0),
(24, 4, 'magelan', 1),
(25, 5, 'bert', 1),
(26, 5, 'jester', 0),
(27, 5, 'joanna', 0),
(28, 5, 'asibor', 0),
(29, 6, '3', 0),
(30, 6, '535', 0),
(31, 6, '2', 1),
(32, 6, '93', 0),
(33, 7, 'Visual Basic', 1),
(34, 7, 'Visual Back', 0),
(35, 7, 'Visual Barrier', 0),
(36, 7, 'Visual Barricade', 0),
(37, 8, 'bert', 0),
(38, 8, 'bert', 1),
(39, 8, 'sac', 0),
(40, 8, 'dsad', 0),
(41, 9, 'VENIDA', 1),
(42, 10, 'What', 1),
(43, 11, 'What', 1),
(44, 11, 'How', 0),
(45, 11, 'Why', 1),
(46, 11, 'When', 0),
(47, 12, 'When', 1),
(48, 13, 'a', 0),
(49, 13, 'b', 1),
(50, 13, 'c', 0),
(51, 13, 'd', 0),
(52, 14, 'q', 0),
(53, 14, 'a', 0),
(54, 14, 'tama', 1),
(55, 14, 'fa', 0),
(56, 15, 'tana', 1),
(57, 15, 'faf', 0),
(58, 15, 'ag', 0),
(59, 15, 'vcv', 0);

-- --------------------------------------------------------

--
-- Table structure for table `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` varchar(20) DEFAULT 'multiple'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quiz_questions`
--

INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_text`, `question_type`) VALUES
(1, 1, 'test', 'multiple'),
(2, 2, 'sino ang gumawa nito?', 'multiple'),
(3, 2, 'sino ang kupal dito?', 'multiple'),
(4, 3, 'sino pumatay kay lapu-lapu', 'multiple'),
(5, 3, 'sino ang pogi', 'multiple'),
(6, 3, 'what is 1+1', 'multiple'),
(7, 4, 'What\'s VB?', 'multiple'),
(8, 8, 'Test1', 'multiple'),
(9, 8, 'bert', 'identification'),
(10, 9, 'What is?', 'identification'),
(11, 10, 'What is?', 'multiple'),
(12, 11, 'When is?', 'identification'),
(13, 12, 'pogi', 'multiple'),
(14, 13, 'Test 1', 'multiple'),
(15, 13, 'test3', 'multiple');

-- --------------------------------------------------------

--
-- Table structure for table `section_quizzes`
--

CREATE TABLE `section_quizzes` (
  `id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `pass_score` int(11) DEFAULT 60,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section_quizzes`
--

INSERT INTO `section_quizzes` (`id`, `section_id`, `title`, `pass_score`, `created_at`) VALUES
(1, 1, 'Section 1 Quiz: Installing Visual Studio', 60, '2026-06-10 14:17:37'),
(2, 2, 'Section 2 Quiz: VB.NET Basics', 60, '2026-06-10 14:17:37'),
(3, 3, 'Quiz: VB.NET Environment and IDE', 60, '2026-06-14 04:23:23'),
(4, 4, 'Quiz: Basic Controls in VB.NET', 60, '2026-06-14 04:23:23'),
(5, 5, 'Quiz: Variables and Constants', 60, '2026-06-14 04:35:01'),
(6, 6, 'Quiz: Operators and Formats', 60, '2026-06-14 04:35:01'),
(7, 7, 'Quiz: Exception Handling', 60, '2026-06-14 04:35:01'),
(8, 8, 'Quiz: Operators', 60, '2026-06-15 03:38:47'),
(9, 9, 'Quiz: If Statements', 60, '2026-06-15 03:38:47'),
(10, 10, 'Quiz: ElseIf Ladders', 60, '2026-06-15 03:38:47'),
(11, 11, 'Quiz: Select Case', 60, '2026-06-15 03:38:47'),
(12, 12, 'Quiz: Introduction to Arrays', 60, '2026-07-31 07:24:24'),
(13, 13, 'Quiz: 2D Arrays', 60, '2026-07-31 07:24:24'),
(14, 14, 'Quiz: Static vs. Dynamic Arrays', 60, '2026-07-31 07:24:24'),
(15, 15, 'Quiz: ListBox with Arrays', 60, '2026-07-31 07:24:24');

-- --------------------------------------------------------

--
-- Table structure for table `section_quiz_attempts`
--

CREATE TABLE `section_quiz_attempts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `section_quiz_id` int(11) NOT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `total_questions` int(11) NOT NULL DEFAULT 0,
  `passed` tinyint(1) DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section_quiz_attempts`
--

INSERT INTO `section_quiz_attempts` (`id`, `student_id`, `section_quiz_id`, `score`, `total_questions`, `passed`, `attempted_at`) VALUES
(1, 3, 1, 3, 3, 1, '2026-06-10 14:41:27'),
(2, 3, 2, 2, 3, 1, '2026-06-10 14:57:08'),
(3, 3, 3, 2, 3, 1, '2026-06-14 04:26:31'),
(4, 3, 4, 2, 3, 1, '2026-06-14 04:27:47'),
(5, 3, 5, 2, 3, 1, '2026-06-14 04:39:42'),
(6, 3, 8, 2, 3, 1, '2026-06-15 07:38:56'),
(7, 3, 6, 2, 3, 1, '2026-07-27 11:30:57'),
(8, 3, 7, 3, 3, 1, '2026-07-27 11:32:44'),
(9, 3, 9, 3, 3, 1, '2026-07-27 11:35:09'),
(10, 3, 12, 3, 3, 1, '2026-07-31 07:32:39');

-- --------------------------------------------------------

--
-- Table structure for table `section_quiz_choices`
--

CREATE TABLE `section_quiz_choices` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `choice_text` varchar(500) NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section_quiz_choices`
--

INSERT INTO `section_quiz_choices` (`id`, `question_id`, `choice_text`, `is_correct`) VALUES
(1, 1, '.NET desktop development', 1),
(2, 1, 'ASP.NET and web development', 0),
(3, 1, 'Mobile development', 0),
(4, 1, 'Game development with Unity', 0),
(5, 2, 'Windows 7', 0),
(6, 2, 'Windows 8.1', 0),
(7, 2, 'Windows 10 version 1903', 1),
(8, 2, 'Windows XP', 0),
(9, 3, 'True', 1),
(10, 3, 'False', 0),
(11, 3, 'Only for students', 0),
(12, 3, 'Only in trial mode', 0),
(13, 4, 'Internal Development Engine', 0),
(14, 4, 'Integrated Development Environment', 1),
(15, 4, 'Internet Design Extension', 0),
(16, 4, 'Interface Design Editor', 0),
(17, 5, 'Solution Explorer', 0),
(18, 5, 'Properties Window', 0),
(19, 5, 'Toolbox', 1),
(20, 5, 'Output Window', 0),
(21, 6, 'F5', 1),
(22, 7, 'Visual Browser .NET', 0),
(23, 7, 'Visual Basic .NET', 1),
(24, 7, 'Visual Build .NET', 0),
(25, 7, 'Virtual Basic .NET', 0),
(26, 8, 'Properties Window', 0),
(27, 8, 'Solution Explorer', 0),
(28, 8, 'Toolbox', 1),
(29, 8, 'Output Window', 0),
(30, 9, 'Code Editor', 0),
(31, 9, 'Form Designer', 1),
(32, 9, 'Class View', 0),
(33, 9, 'Server Explorer', 0),
(34, 10, 'Label', 0),
(35, 10, 'Button', 0),
(36, 10, 'TextBox', 1),
(37, 10, 'PictureBox', 0),
(38, 11, 'ImageBox', 0),
(39, 11, 'PictureBox', 1),
(40, 11, 'PhotoBox', 0),
(41, 11, 'DrawBox', 0),
(42, 12, 'Interval', 1),
(43, 13, 'Const', 0),
(44, 13, 'Dim', 1),
(45, 13, 'Var', 0),
(46, 13, 'Let', 0),
(47, 14, 'Integer', 0),
(48, 14, 'Boolean', 0),
(49, 14, 'String', 1),
(50, 14, 'Double', 0),
(51, 15, 'Const', 1),
(52, 16, '*', 0),
(53, 16, '^', 1),
(54, 16, '**', 0),
(55, 16, 'Exp', 0),
(56, 17, '=', 0),
(57, 17, '+', 0),
(58, 17, 'And', 1),
(59, 17, '<>', 0),
(60, 18, 'FormatCurrency', 1),
(61, 19, 'Try', 1),
(62, 19, 'Catch', 0),
(63, 19, 'When', 0),
(64, 19, 'Finally', 0),
(65, 20, 'Try', 0),
(66, 20, 'Catch', 1),
(67, 20, 'Finally', 0),
(68, 20, 'If', 0),
(69, 21, 'MessageBox.Show', 1),
(70, 22, '!=', 0),
(71, 22, '<>', 1),
(72, 22, '!==', 0),
(73, 22, 'NOT_EQ', 0),
(74, 23, 'Or', 0),
(75, 23, 'AndAlso', 0),
(76, 23, 'And', 1),
(77, 23, 'Not', 0),
(78, 24, 'OrElse', 1),
(79, 25, 'If...Else', 1),
(80, 25, 'If', 0),
(81, 25, 'Select Case', 0),
(82, 25, 'For...Next', 0),
(83, 26, 'End If', 1),
(84, 27, 'It crashes', 0),
(85, 27, 'It skips the block', 1),
(86, 27, 'It runs anyway', 0),
(87, 27, 'It prompts the user', 0),
(88, 28, 'ElseIf', 1),
(89, 29, 'Yes', 0),
(90, 29, 'No', 1),
(91, 29, 'Depends on the compiler', 0),
(92, 29, 'Only if it is also True', 0),
(93, 30, 'If', 0),
(94, 30, 'ElseIf', 0),
(95, 30, 'Else', 1),
(96, 30, 'End If', 0),
(97, 31, 'End Select', 1),
(98, 32, 'Case 0 To 10', 1),
(99, 32, 'Case 0-10', 0),
(100, 32, 'Case Range(0,10)', 0),
(101, 32, 'Case In 0...10', 0),
(102, 33, 'Otherwise', 0),
(103, 33, 'Case Else', 1),
(104, 33, 'Default', 0),
(105, 33, 'None', 0),
(106, 34, '0', 1),
(107, 34, '1', 0),
(108, 34, '-1', 0),
(109, 34, 'Any number', 0),
(110, 35, 'Create', 0),
(111, 35, 'Dim', 1),
(112, 35, 'Array', 0),
(113, 35, 'Define', 0),
(114, 36, 'Length', 1),
(115, 37, 'Dim arr(2, 3) As Integer', 1),
(116, 37, 'Dim arr(3, 4) As Integer', 0),
(117, 37, 'Dim arr[3][4] As Integer', 0),
(118, 37, 'Dim arr(3; 4) As Integer', 0),
(119, 38, 'Row-index', 1),
(120, 38, 'Column-index', 0),
(121, 38, 'Value', 0),
(122, 38, 'Length', 0),
(123, 39, 'Nested loops', 1),
(124, 40, 'ReDim', 1),
(125, 40, 'Resize', 0),
(126, 40, 'pres', 0),
(127, 40, 'Dim', 0),
(128, 41, 'Preserve', 1),
(129, 41, 'Keep', 0),
(130, 41, 'Save', 0),
(131, 41, 'Hold', 0),
(132, 42, 'Yes', 0),
(133, 42, 'No', 1),
(134, 42, 'Only if the array is empty', 0),
(135, 42, 'Only for 1D arrays', 0),
(136, 43, 'Items', 1),
(137, 43, 'List', 0),
(138, 43, 'Text', 0),
(139, 43, 'Values', 0),
(140, 44, 'Clear', 1),
(141, 45, 'SelectedIndex', 1),
(142, 45, 'SelectedItem', 0),
(143, 45, 'ItemIndex', 0),
(144, 45, 'SelectedIndexes', 0);

-- --------------------------------------------------------

--
-- Table structure for table `section_quiz_questions`
--

CREATE TABLE `section_quiz_questions` (
  `id` int(11) NOT NULL,
  `section_quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple','identification') DEFAULT 'multiple'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section_quiz_questions`
--

INSERT INTO `section_quiz_questions` (`id`, `section_quiz_id`, `question_text`, `question_type`) VALUES
(1, 1, 'Which workload should be selected when installing VS 2022 for VB.NET?', 'multiple'),
(2, 1, 'What is the minimum Windows version required to run Visual Studio 2022?', 'multiple'),
(3, 1, 'Visual Studio 2022 Community Edition is free to download.', 'multiple'),
(4, 2, 'What does IDE stand for?', 'multiple'),
(5, 2, 'Which panel in VS 2022 allows you to drag controls onto a form?', 'multiple'),
(6, 2, 'What keyboard shortcut runs (starts) a VB.NET project in Visual Studio?', 'identification'),
(7, 3, 'What does VB.NET stand for?', 'multiple'),
(8, 3, 'Which window in Visual Studio allows you to drag controls onto a form?', 'multiple'),
(9, 3, 'What is the name of the visual surface where you design your form in Visual Studio?', 'multiple'),
(10, 4, 'Which control allows a user to enter text in a VB.NET form?', 'multiple'),
(11, 4, 'Which control is used to display an image in VB.NET?', 'multiple'),
(12, 4, 'What property of a Timer control sets how often its event fires (in milliseconds)?', 'identification'),
(13, 5, 'Which keyword is used to declare a variable whose value can change?', 'multiple'),
(14, 5, 'Which data type is best for storing text like a name?', 'multiple'),
(15, 5, 'Which keyword is used to declare a value that cannot be changed?', 'identification'),
(16, 6, 'What operator is used for Exponentiation in VB.NET?', 'multiple'),
(17, 6, 'Which is a Logical operator?', 'multiple'),
(18, 6, 'What function can format a number as currency?', 'identification'),
(19, 7, 'Which block contains the code that might cause an error?', 'multiple'),
(20, 7, 'Which block runs if an error actually occurs?', 'multiple'),
(21, 7, 'What method is commonly used to inform the user of an error in Windows Forms?', 'identification'),
(22, 8, 'What operator does VB.NET use for \"Not Equal to\"?', 'multiple'),
(23, 8, 'Which logical operator requires ALL conditions to be True?', 'multiple'),
(24, 8, 'What is the short-circuiting version of Or?', 'identification'),
(25, 9, 'What represents the two-way decision making structure?', 'multiple'),
(26, 9, 'What keyword ends an If block?', 'identification'),
(27, 9, 'Which block runs if the condition in a simple If is False and there is no Else block?', 'multiple'),
(28, 10, 'What keyword is used to chain multiple conditions after an initial If?', 'identification'),
(29, 10, 'If the first condition is True, will the next ElseIf condition be checked in VB.NET?', 'multiple'),
(30, 10, 'In an If...ElseIf...Else ladder, which block acts as the fallback if all conditions fail?', 'multiple'),
(31, 11, 'What keyword ends a Select Case structure?', 'identification'),
(32, 11, 'Which of these allows you to check a range of numbers in a Select Case?', 'multiple'),
(33, 11, 'What acts as the final fallback in a Select Case (similar to Else)?', 'multiple'),
(34, 12, 'What is the default first index (lower bound) of an array in VB.NET?', 'multiple'),
(35, 12, 'Which keyword is used to declare an array in VB.NET?', 'multiple'),
(36, 12, 'What property returns the total number of elements in an array?', 'identification'),
(37, 13, 'Which declaration establishes a 2D array with 3 rows and 4 columns?', 'multiple'),
(38, 13, 'What does the first index represent in an access like arr(x, y)?', 'multiple'),
(39, 13, 'What control structure is typically nested to traverse all elements of a 2D array?', 'identification'),
(40, 14, 'Which statement is used to allocate space or resize a dynamic array at runtime?', 'multiple'),
(41, 14, 'What keyword must be specified with ReDim to keep the existing values of the array?', 'multiple'),
(42, 14, 'Can the number of dimensions of an array be changed using ReDim?', 'multiple'),
(43, 15, 'Which ListBox property returns the collection of items to which you can add elements?', 'multiple'),
(44, 15, 'What method removes all elements from a ListBox?', 'identification'),
(45, 15, 'Which property returns the index of the currently selected element in a ListBox?', 'multiple');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `student_no` varchar(20) NOT NULL,
  `grade_section` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `fullname`, `student_no`, `grade_section`) VALUES
(1, 3, 'nawaf jose', '202204747', '9 sampaguita'),
(2, 9, 'jester', '202204646', '9 luna');

-- --------------------------------------------------------

--
-- Table structure for table `student_section_progress`
--

CREATE TABLE `student_section_progress` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `unlocked` tinyint(1) DEFAULT 0,
  `unlocked_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_section_progress`
--

INSERT INTO `student_section_progress` (`id`, `student_id`, `section_id`, `unlocked`, `unlocked_at`) VALUES
(1, 3, 1, 1, '2026-06-10 14:41:27'),
(2, 3, 2, 1, '2026-06-10 14:57:08'),
(4, 3, 3, 1, '2026-06-14 04:26:31'),
(5, 3, 4, 1, '2026-06-14 04:27:47'),
(7, 3, 5, 1, '2026-06-14 04:39:42'),
(8, 3, 6, 1, '2026-07-27 11:30:57'),
(9, 3, 8, 1, '2026-06-15 07:38:56'),
(10, 3, 9, 1, '2026-07-27 11:35:09'),
(12, 3, 7, 1, '2026-07-27 11:32:44'),
(15, 3, 10, 1, '2026-07-27 11:35:09'),
(16, 3, 12, 1, '2026-07-31 07:32:39'),
(17, 3, 13, 1, '2026-07-31 07:32:39');

-- --------------------------------------------------------

--
-- Table structure for table `student_simulations`
--

CREATE TABLE `student_simulations` (
  `student_id` int(11) NOT NULL,
  `last_code` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_simulations`
--

INSERT INTO `student_simulations` (`student_id`, `last_code`) VALUES
(14, '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `student_number` varchar(20) DEFAULT NULL,
  `grade_section` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `fullname`, `student_number`, `grade_section`) VALUES
(2, 'bert', '$2y$10$f4uI0iGxJlufdNuLbhyDEeBGNcq/h/lKx0Ol4H2lrxoIYJ/gBvPD6', 'teacher', 'gilbert venida', NULL, NULL),
(3, 'jose', '$2y$10$TbIhoapwBfVu02Lm994oVOBFSBcLP2g.5EiEZFv3Rvl5.3xysrqMa', 'student', 'nawaf jose', '202107979', 'Luna'),
(6, 'admin', '$2y$10$BmOYMQGSZkGxLkMFBjb.COlPvBJ250uVXd4/Ihs0ooyQzVNRnVYjK', 'admin', NULL, NULL, NULL),
(8, 'asibor', '$2y$10$UBKukqmsp2I/VVqz4V75p.nfSF/JIh08saufsXue5pDzBuGv25pTm', 'teacher', 'mark vincent', NULL, NULL),
(9, 'jester', '$2y$10$Fs/fz0pmrY9x.VGAhewbL.yyfJVHy5NhdhjvH88Go5jV3XvAq7s/i', 'student', NULL, NULL, NULL),
(10, 'arman', '$2y$10$E4AYT/EFSdKFK2Zi9V1dae3SL/q1XovIqszoII99AN4yWWTWqBHLe', 'student', 'armando', '202203939', 'Luna'),
(11, 'teacher1', '$2y$10$4m89bFs1VnblTaNtEbpXC.11oGGAI3BBrsuW9nI2LBMp2AkidtCa6', 'teacher', 'alyssa', NULL, NULL),
(12, 'teacher2', '$2y$10$QFK6AX.1C2nkrj848zf8je7K3hrsiKhrUyuBLhbRURUA/iOcrRfAm', 'teacher', 'teacher2', NULL, NULL),
(13, 'teacher3', '$2y$10$mCG/6TL8gvBgiGsDdojP6OKKd6vof6T6OaS4CFTzc1geUje91oEC6', 'teacher', 'teacher 3', NULL, NULL),
(14, 'berthings', '$2y$10$KUWDpj3jrzcs4Oynb1fFUeocYAmgyGMwg9fU49.4nZWLYrADy00z2', 'student', 'Gilbert Venida', '202204747', 'Rizal'),
(15, 'asibor1', '$2y$10$UBkq6fL8FEIqaPVfOBimNuKnoDdg2ZHdspoiqax7FcwU7r7JZgINa', 'student', 'Mark Vincent Asibor', '202204382', 'Palma'),
(16, 'jester1', '$2y$10$y.W.8pEYm0mq55wsaj0qTuJNhq44HFxMVQiWTn9q4y.ZMg5Zqq9k.', 'teacher', 'justine escarial', NULL, NULL),
(19, 'wilbert', '$2y$10$xDC/ZgPsa6ZbcCyonmf0GubKay4coNpHYd8t9bDcWqG1.ymeLuK.i', 'teacher', 'wilbert venida', NULL, NULL),
(20, 'joanna', '$2y$10$LhZXKE1.CU6L3KDP5tplmeq8.4064maSC2jSnee1nWwTmghIgSaV.', 'teacher', 'joanna', NULL, NULL),
(21, 'Leclerc', '$2y$10$vEmpDzPPfw51CP4wy4JM9uaRuWnJO0319gQv1iKxlYlDZqKEmEjMK', 'student', 'Makmak', '202405579', 'Bonifacio'),
(22, 'user1', '$2y$10$DRQAPzJqovdvmrcBHWiu9eQ.HrWFWUhG3rxc8PFjsl6ovd6xDrZvC', 'student', 'Gilbert Venida', '202204747', 'Luna'),
(23, 'bert1', '$2y$10$UQ00uVNzebueTqFamg5n/efnnJVml9JrAn80LNjTBdea4E1xMLgoy', 'student', 'bert', '202204747', 'grade 11'),
(24, 'mark', '$2y$10$3TFf4JmYSaAtPlp5.l9.QuY24T0aVE/0RhFJN/HvntKIdjZbHohoa', 'student', 'mark', '12332145', 'Bonifacio');

-- --------------------------------------------------------

--
-- Table structure for table `user_achievements`
--

CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vbnet_simulations`
--

CREATE TABLE `vbnet_simulations` (
  `id` int(11) NOT NULL,
  `student_id` varchar(191) NOT NULL,
  `problem_id` varchar(50) NOT NULL,
  `code` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vbnet_simulations`
--

INSERT INTO `vbnet_simulations` (`id`, `student_id`, `problem_id`, `code`, `updated_at`) VALUES
(1, '22', 'var1', 'dim name as string\nname = \"Your Name\"\nConsole.WriteLine(name)', '2026-06-10 09:16:46'),
(2, '3', 'var1', '\' Fix the error: \"name\" is not declared!\nDim name As String = \"Your Name\"\nConsole.WriteLine(name)', '2026-07-31 07:45:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `activity_feedback`
--
ALTER TABLE `activity_feedback`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_feedback` (`student_id`,`activity_id`),
  ADD KEY `idx_activity` (`activity_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_course` (`course_id`);

--
-- Indexes for table `activity_submissions`
--
ALTER TABLE `activity_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `activity_id` (`activity_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`course_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `lectures`
--
ALTER TABLE `lectures`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lecture_feedback`
--
ALTER TABLE `lecture_feedback`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_feedback` (`student_id`,`lecture_id`),
  ADD KEY `idx_lecture` (`lecture_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_course` (`course_id`);

--
-- Indexes for table `lesson_sections`
--
ALTER TABLE `lesson_sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lesson` (`lesson_number`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attempt` (`student_id`,`quiz_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `quiz_choices`
--
ALTER TABLE `quiz_choices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `section_quizzes`
--
ALTER TABLE `section_quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `section_quiz_attempts`
--
ALTER TABLE `section_quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_attempt` (`student_id`,`section_quiz_id`);

--
-- Indexes for table `section_quiz_choices`
--
ALTER TABLE `section_quiz_choices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `section_quiz_questions`
--
ALTER TABLE `section_quiz_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `section_quiz_id` (`section_quiz_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `student_section_progress`
--
ALTER TABLE `student_section_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_entry` (`student_id`,`section_id`);

--
-- Indexes for table `student_simulations`
--
ALTER TABLE `student_simulations`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_achievement` (`user_id`,`achievement_id`),
  ADD KEY `achievement_id` (`achievement_id`);

--
-- Indexes for table `vbnet_simulations`
--
ALTER TABLE `vbnet_simulations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_student_problem` (`student_id`,`problem_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `activity_feedback`
--
ALTER TABLE `activity_feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `activity_submissions`
--
ALTER TABLE `activity_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `lectures`
--
ALTER TABLE `lectures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `lecture_feedback`
--
ALTER TABLE `lecture_feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `lesson_sections`
--
ALTER TABLE `lesson_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `quiz_choices`
--
ALTER TABLE `quiz_choices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `section_quizzes`
--
ALTER TABLE `section_quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `section_quiz_attempts`
--
ALTER TABLE `section_quiz_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `section_quiz_choices`
--
ALTER TABLE `section_quiz_choices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=145;

--
-- AUTO_INCREMENT for table `section_quiz_questions`
--
ALTER TABLE `section_quiz_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_section_progress`
--
ALTER TABLE `student_section_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `user_achievements`
--
ALTER TABLE `user_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vbnet_simulations`
--
ALTER TABLE `vbnet_simulations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_feedback`
--
ALTER TABLE `activity_feedback`
  ADD CONSTRAINT `activity_feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `activity_feedback_ibfk_2` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `activity_feedback_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `activity_submissions`
--
ALTER TABLE `activity_submissions`
  ADD CONSTRAINT `activity_submissions_ibfk_1` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`),
  ADD CONSTRAINT `activity_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lecture_feedback`
--
ALTER TABLE `lecture_feedback`
  ADD CONSTRAINT `lecture_feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecture_feedback_ibfk_2` FOREIGN KEY (`lecture_id`) REFERENCES `lectures` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecture_feedback_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD CONSTRAINT `quiz_attempts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `quiz_attempts_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`);

--
-- Constraints for table `section_quizzes`
--
ALTER TABLE `section_quizzes`
  ADD CONSTRAINT `section_quizzes_ibfk_1` FOREIGN KEY (`section_id`) REFERENCES `lesson_sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `section_quiz_choices`
--
ALTER TABLE `section_quiz_choices`
  ADD CONSTRAINT `section_quiz_choices_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `section_quiz_questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `section_quiz_questions`
--
ALTER TABLE `section_quiz_questions`
  ADD CONSTRAINT `section_quiz_questions_ibfk_1` FOREIGN KEY (`section_quiz_id`) REFERENCES `section_quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD CONSTRAINT `user_achievements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
