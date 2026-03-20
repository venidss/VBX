<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: student_dashboard.php");
    exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$enrollment = $stmt->get_result();

if ($enrollment->num_rows === 0) {
    header("Location: student_dashboard.php");
    exit();
}

// Fetch course name
$course_stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chapters - <?= htmlspecialchars($course['course_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 60px;
        }
        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border-bottom: 3px solid #1a73e8;
        }
        .navbar .navbar-brand {
            color: #1a73e8 !important;
            font-weight: 600;
        }
        .navbar .btn {
            border: 1px solid #1a73e8;
            color: #1a73e8;
            background: #ffffff;
        }
        .navbar .btn:hover {
            background: #1a73e8;
            color: #ffffff;
        }
        .page-header {
            background: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .chapter-section {
            background: white;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .chapter-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #dee2e6;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px 8px 0 0;
        }
        .chapter-header:hover {
            opacity: 0.9;
        }
        .chapter-header i {
            transition: transform 0.3s ease;
        }
        .chapter-header.collapsed i.fa-chevron-down {
            transform: rotate(-90deg);
        }
        .topic-list {
            padding: 0;
            margin: 0;
            list-style: none;
        }
        .topic-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
            cursor: pointer;
        }
        .topic-item:last-child {
            border-bottom: none;
        }
        .topic-item:hover {
            background: #f8f9fa;
        }
        .topic-icon {
            color: #667eea;
            margin-right: 0.75rem;
            font-size: 1.1rem;
        }
        .topic-title {
            font-weight: 500;
            color: #2c3e50;
        }
        .topic-description {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="student_dashboard.php">
                <i class="fas fa-graduation-cap"></i> VB EXPLORER Student Portal
            </a>
            <div class="ms-auto">
                <a href="student_course_view.php?id=<?= $course_id ?>" class="btn btn-light me-2">
                    <i class="fas fa-arrow-left"></i> Back to Course
                </a>
                <a href="logout.php" class="btn btn-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="page-header">
            <h1><i class="fas fa-book-open"></i> Course Chapters</h1>
            <p class="text-muted mb-0"><?= htmlspecialchars($course['course_name']) ?></p>
        </div>

        <!-- Chapter 1 -->
        <div class="chapter-section">
            <div class="chapter-header" data-bs-toggle="collapse" data-bs-target="#chapter1">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-chevron-down me-2"></i> Chapter 1: Installing Visual Studio 2022</h4>
                    </div>
                    <span class="badge bg-light text-dark">1 Lesson</span>
                </div>
            </div>
            <div class="collapse show" id="chapter1">
                <ul class="topic-list">
                    <li class="topic-item">
                        <a href="#" class="text-decoration-none view-lecture" data-src="Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf" data-title="Lesson 1: How to install VB.NET using Visual Studio 2022">
                            <i class="fas fa-play-circle topic-icon"></i>
                        </a>
                        <div class="d-inline-block">
                            <a href="#" class="text-decoration-none view-lecture text-dark" data-src="Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf" data-title="Lesson 1: How to install VB.NET using Visual Studio 2022">
                                <div class="topic-title">Lesson 1: How to install VB.NET using Visual Studio 2022</div>
                            </a>
                            <div class="topic-description">Step-by-step guide to installing and setting up Visual Studio 2022 for VB.NET development</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Chapter 2 -->
        <div class="chapter-section">
            <div class="chapter-header collapsed" data-bs-toggle="collapse" data-bs-target="#chapter2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-chevron-down me-2"></i> Chapter 2: Visual Basic.Net as Programming Language</h4>
                    </div>
                    <span class="badge bg-light text-dark">2 Lessons</span>
                </div>
            </div>
            <div class="collapse" id="chapter2">
                <ul class="topic-list">
                    <li class="topic-item">
                        <a href="#" class="text-decoration-none view-lecture" data-src="Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf" data-title="Lesson 2: Visual Basic its Environment and Functions">
                            <i class="fas fa-play-circle topic-icon"></i>
                        </a>
                        <div class="d-inline-block">
                            <a href="#" class="text-decoration-none view-lecture text-dark" data-src="Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf" data-title="Lesson 2: Visual Basic its Environment and Functions">
                                <div class="topic-title">Lesson 2: Visual Basic its Environment and Functions</div>
                            </a>
                            <div class="topic-description">Introduction to VB.NET, creating new projects, and understanding the IDE</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Introduction to VB.NET</div>
                            <div class="topic-description">Overview of Visual Basic programming language</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• How to Create new project in Visual Studio 2022</div>
                            <div class="topic-description">Step-by-step project creation process</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• The Integrated Development Environment (IDE)</div>
                            <div class="topic-description">Understanding Visual Studio's interface and tools</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <a href="#" class="text-decoration-none view-lecture" data-src="Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf" data-title="Lesson 3: Basic Control and its Essence">
                            <i class="fas fa-play-circle topic-icon"></i>
                        </a>
                        <div class="d-inline-block">
                            <a href="#" class="text-decoration-none view-lecture text-dark" data-src="Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf" data-title="Lesson 3: Basic Control and its Essence">
                                <div class="topic-title">Lesson 3: Basic Control and its Essence</div>
                            </a>
                            <div class="topic-description">Working with buttons, textboxes, labels, checkboxes, radio buttons, timer, and DateTimePicker</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 1: PressMe Message Application</div>
                            <div class="topic-description">Display messages using Button and TextBox controls</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 2: Form and Label Display Application</div>
                            <div class="topic-description">Working with Form titles and Label controls</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 3: Checkbox Message Application</div>
                            <div class="topic-description">Using CheckBoxes with MessageBox and TextBox</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 4: Radio Button Image Application</div>
                            <div class="topic-description">Display images using RadioButton and PictureBox</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 5: Product Display Application</div>
                            <div class="topic-description">Complete product selection with images, prices, and discounts</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 6: System Clock Application</div>
                            <div class="topic-description">Using Timer Control to display system clock</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 7: Date Picker Display Application</div>
                            <div class="topic-description">Working with DateTimePicker control</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 8: Product Info Transfer Application</div>
                            <div class="topic-description">Transfer data between multiple forms</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Chapter 3 -->
        <div class="chapter-section">
            <div class="chapter-header collapsed" data-bs-toggle="collapse" data-bs-target="#chapter3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-chevron-down me-2"></i> Chapter 3: Variables, Constants and Data Types</h4>
                    </div>
                    <span class="badge bg-light text-dark">3 Lessons</span>
                </div>
            </div>
            <div class="collapse" id="chapter3">
                <ul class="topic-list">
                    <li class="topic-item">
                        <a href="#" class="text-decoration-none view-lecture" data-src="Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf" data-title="Lesson 4: Variable and Constant Declaration">
                            <i class="fas fa-play-circle topic-icon"></i>
                        </a>
                        <div class="d-inline-block">
                            <a href="#" class="text-decoration-none view-lecture text-dark" data-src="Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf" data-title="Lesson 4: Variable and Constant Declaration">
                                <div class="topic-title">Lesson 4: Variable and Constant Declaration</div>
                            </a>
                            <div class="topic-description">Introduction to data types, variable and constant declaration</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Introduction to Variables and Constants</div>
                            <div class="topic-description">Understanding the fundamentals</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Data Types in VB.NET</div>
                            <div class="topic-description">Integer, String, Double, Boolean, and more</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Declaration Statement of Variable and Constant</div>
                            <div class="topic-description">Syntax and general format for declarations</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 1: Basic Arithmetic Calculator App</div>
                            <div class="topic-description">Compute sum, difference, product, and quotient</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 2: Employee Net Income Application</div>
                            <div class="topic-description">Calculate and display employee net income</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 3: Sales Discount Calculator Application</div>
                            <div class="topic-description">Compute change, discount amount, and discounted price</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 4: Sales Summary and Transaction Application</div>
                            <div class="topic-description">Track and accumulate sales transactions</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 5: Employee Income Summary Application</div>
                            <div class="topic-description">Compute and display summary income of employees</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <a href="#" class="text-decoration-none view-lecture" data-src="Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf" data-title="Lesson 5: Visual Basic Operators and Data Formats">
                            <i class="fas fa-play-circle topic-icon"></i>
                        </a>
                        <div class="d-inline-block">
                            <a href="#" class="text-decoration-none view-lecture text-dark" data-src="Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf" data-title="Lesson 5: Visual Basic Operators and Data Formats">
                                <div class="topic-title">Lesson 5: Visual Basic Operators and Data Formats</div>
                            </a>
                            <div class="topic-description">Arithmetic, assignment, relational, logical operators and data formatting</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Arithmetic Operators (+, -, *, /, Mod, ^)</div>
                            <div class="topic-description">Mathematical operations in VB.NET</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Assignment Operators (=, +=, -=, etc.)</div>
                            <div class="topic-description">Assigning values to variables</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Relational Operators (=, <>, <, >, <=, >=)</div>
                            <div class="topic-description">Comparing values</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Logical Operators (And, Or, Not, AndAlso, OrElse)</div>
                            <div class="topic-description">Logical operations and conditions</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Data Formatting for Display</div>
                            <div class="topic-description">Currency, date, time, and number formats</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 1: Date and Time Display Application</div>
                            <div class="topic-description">Display formatted date and time</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 2: User-Defined Date and Time Application</div>
                            <div class="topic-description">Custom date and time formatting</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 3: Clothing Line POS System Application</div>
                            <div class="topic-description">Complete point of sale system with discounts and summaries</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <a href="#" class="text-decoration-none view-lecture" data-src="Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf" data-title="Lesson 6: Exception Handling">
                            <i class="fas fa-play-circle topic-icon"></i>
                        </a>
                        <div class="d-inline-block">
                            <a href="#" class="text-decoration-none view-lecture text-dark" data-src="Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf" data-title="Lesson 6: Exception Handling">
                                <div class="topic-title">Lesson 6: Exception Handling</div>
                            </a>
                            <div class="topic-description">Try/Catch blocks and MessageBox for error handling</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Handling Exceptions</div>
                            <div class="topic-description">Understanding error handling in VB.NET</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Try/Catch Block Structure</div>
                            <div class="topic-description">General format and usage</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• MessageBox Object</div>
                            <div class="topic-description">Displaying error messages and alerts</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 1: Basic Exception Handling Application</div>
                            <div class="topic-description">Apply Try/Catch to Clothing Line POS</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 2: Sales Discount Exception Handling</div>
                            <div class="topic-description">Handle errors in sales calculator</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 3: Employee Income Exception Handling</div>
                            <div class="topic-description">Validate employee income calculations</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Chapter 4 -->
        <div class="chapter-section">
            <div class="chapter-header collapsed" data-bs-toggle="collapse" data-bs-target="#chapter4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-chevron-down me-2"></i> Chapter 4: Conditional Statement</h4>
                    </div>
                    <span class="badge bg-light text-dark">2 Lessons</span>
                </div>
            </div>
            <div class="collapse" id="chapter4">
                <ul class="topic-list">
                    <li class="topic-item">
                        <i class="fas fa-play-circle topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">Lesson 7: Relational Operators and Logical Operators</div>
                            <div class="topic-description">Understanding comparison and logical operations</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Introduction to Conditional Statements</div>
                            <div class="topic-description">Decision making in programming</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Relational Operators Review</div>
                            <div class="topic-description">Comparison operators in depth</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Logical Operators Review</div>
                            <div class="topic-description">Combining multiple conditions</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-play-circle topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">Lesson 8: Visual Basic.Net Decision Control Structure</div>
                            <div class="topic-description">If, If/Else, If/ElseIf/Else, and Select Case statements</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• If Statement</div>
                            <div class="topic-description">Single condition decision making</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 1: Grade Checker Application</div>
                            <div class="topic-description">Display "PASSED" message if grade >= 70</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 2: Senior Citizen Discount Calculator</div>
                            <div class="topic-description">Calculate 12% discount if price > 2500</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• If/Else Statement</div>
                            <div class="topic-description">Two-way decision making</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 3: Image Guess Game</div>
                            <div class="topic-description">Match input with image display</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 4: House Floor Area Calculator</div>
                            <div class="topic-description">Determine house size based on floor area</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• If/ElseIf/Else Statement</div>
                            <div class="topic-description">Multiple condition decision making</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 5: Letter Image Selector (A-E)</div>
                            <div class="topic-description">Display different images for letters A to E</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 6: Student Prelim Grade Calculator</div>
                            <div class="topic-description">Compute prelim grade with equivalent rate conversion</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 7: Letter-Picture Matcher</div>
                            <div class="topic-description">Display picture based on first character match</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 8: Pizza Selection Application</div>
                            <div class="topic-description">Choose pizza type with ingredients and prices</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 9: Food Order Discount System</div>
                            <div class="topic-description">Calculate discounts based on quantity thresholds</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-book topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Select Case Conditional Statement</div>
                            <div class="topic-description">Multi-way branch statements</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 10: CvSU Engineering Departments</div>
                            <div class="topic-description">Display departments based on first character</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 11: Fruit Name Display by Number</div>
                            <div class="topic-description">Show fruit names based on fruit number</div>
                        </div>
                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 12: Earthquake Damage Assessor</div>
                            <div class="topic-description">Determine damage using National Information Center criteria</div>
                        </div>

                    </li>
                    <li class="topic-item">
                        <i class="fas fa-code topic-icon"></i>
                        <div class="d-inline-block">
                            <div class="topic-title">• Example 13: Employee Payroll System</div>
                            <div class="topic-description">Compute Net Income, Gross Income, and deductions (SSS, Tax, Philhealth)</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <div class="modal fade" id="lectureModal" tabindex="-1" aria-labelledby="lectureModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 90vw;">
            <div class="modal-content" style="height: 85vh;">
                <div class="modal-header bg-light">
                    <h5 class="modal-title" id="lectureModalLabel">Lecture Viewer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="background: #f8f9fa;">
                    <div id="lectureLoading" class="text-center py-5 d-none">
                         <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted">Loading content...</p>
                    </div>
                    <iframe id="lectureFrame" src="" style="width: 100%; height: 100%; border: none;" allowfullscreen></iframe>
                    <div id="lectureError" class="d-none text-center p-5">
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h5>Cannot Preview File</h5>
                        <p class="text-muted">This file type (.pptx) cannot be previewed directly in the browser on localhost.</p>
                        <a id="downloadLink" href="#" class="btn btn-primary mt-2">
                            <i class="fas fa-download"></i> Download File Instead
                        </a>
                        <p class="small text-muted mt-3">Tip: Convert presentation to PDF for seamless in-browser viewing.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var lectureModalElement = document.getElementById('lectureModal');
        var lectureModal = new bootstrap.Modal(lectureModalElement);
        var lectureFrame = document.getElementById('lectureFrame');
        var lectureError = document.getElementById('lectureError');
        var downloadLink = document.getElementById('downloadLink');
        var lectureLoading = document.getElementById('lectureLoading');

        document.querySelectorAll('.view-lecture').forEach(function(element) {
            element.addEventListener('click', function(e) {
                e.preventDefault();
                var src = this.getAttribute('data-src');
                var title = this.getAttribute('data-title');
                
                document.getElementById('lectureModalLabel').textContent = title;
                
                // Reset frame
                lectureFrame.src = '';
                
                // Show loading state
                lectureFrame.classList.add('d-none');
                lectureError.classList.add('d-none');
                lectureLoading.classList.remove('d-none');
                
                lectureModal.show();

                // Check file extension
                var ext = src.split('.').pop().toLowerCase();
                
                setTimeout(() => {
                    if (ext === 'pdf') {
                        // PDF files can be displayed natively
                        lectureFrame.src = src;
                        lectureFrame.onload = function() {
                            lectureLoading.classList.add('d-none');
                            lectureFrame.classList.remove('d-none');
                        };
                    } else if (['pptx', 'ppt', 'doc', 'docx'].includes(ext)) {
                        // Office files on localhost cannot be previewed easily
                        // If online, we could use Microsoft Office Viewer:
                        // lectureFrame.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(window.location.origin + '/capstone/' + src);
                        
                        // Since localhost, show error/download option
                        // But checking window.location.hostname
                        if (window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                            // Attempt online viewer if not localhost
                            var absoluteUrl = window.location.origin + window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/')) + '/' + src;
                            lectureFrame.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(absoluteUrl);
                            lectureFrame.classList.remove('d-none');
                            lectureLoading.classList.add('d-none');
                        } else {
                            // Localhost fallback
                            lectureLoading.classList.add('d-none');
                            lectureError.classList.remove('d-none');
                            downloadLink.href = src;
                        }
                    } else {
                        // Try to load generic files (images, etc)
                        lectureFrame.src = src;
                        lectureFrame.classList.remove('d-none');
                        lectureLoading.classList.add('d-none');
                    }
                }, 500); // Simulate check delay
            });
        });
        
        // Clear iframe when modal is hidden
        lectureModalElement.addEventListener('hidden.bs.modal', function () {
            lectureFrame.src = '';
        });
    });
    </script>
</body>
</html>
