<?php
require_once __DIR__ . '/../config/db.php';

echo "<h1>Seeding Lesson 2 (Chapter 2) Sections</h1>";
echo "<style>body{font-family:Arial,sans-serif;padding:20px} .ok{color:green} .err{color:red}</style>";

// Check if Lesson 2 already seeded
$check = $conn->query("SELECT COUNT(*) as cnt FROM lesson_sections WHERE lesson_number = 2");
$cnt = $check->fetch_assoc()['cnt'];

if ($cnt > 0) {
    echo "<span style='color:#888'>Lesson 2 already seeded ($cnt sections found). Skipping.</span><br>";
    echo "<a href='/capstone/pages/student/lesson.php?lesson=2&section=1'>View Lesson 2</a>";
    exit;
}

$sec1_content = '<h3>Visual Basic .NET — Language Overview</h3>
<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>
<h4>Key Features of VB.NET</h4>
<ul>
<li><strong>Object-Oriented</strong> — supports classes, inheritance, and encapsulation.</li>
<li><strong>Event-Driven</strong> — code runs in response to user actions (clicks, key presses).</li>
<li><strong>Easy Syntax</strong> — English-like syntax makes it beginner-friendly.</li>
<li><strong>Integrated with .NET</strong> — access to thousands of .NET libraries.</li>
</ul>
<h4>The Visual Studio 2022 IDE Layout</h4>
<ul>
<li><strong>Toolbox</strong> – drag controls (buttons, textboxes, labels) onto your form.</li>
<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor for controls.</li>
<li><strong>Solution Explorer</strong> – view and manage all project files.</li>
<li><strong>Form Designer</strong> – visual design surface for building your UI.</li>
<li><strong>Code Editor</strong> – write your VB.NET logic (double-click a control to open).</li>
</ul>
<h4>Creating a New Project</h4>
<ol>
<li>Open Visual Studio 2022 and click <strong>Create a new project</strong>.</li>
<li>Search for <em>Windows Forms App</em> and select the <strong>VB</strong> (.NET) version.</li>
<li>Name your project and click <strong>Create</strong>.</li>
<li>The IDE opens with a blank Form1 ready to design.</li>
</ol>';

$sec2_content = '<h3>Basic Controls in VB.NET</h3>
<p>Controls are the building blocks of a VB.NET Windows Forms application. You drag them from the <strong>Toolbox</strong> onto your form and customize them via the <strong>Properties Window</strong>.</p>
<h4>Common Controls</h4>
<ul>
<li><strong>Button</strong> – triggers an action when clicked. Key property: <code>Text</code>.</li>
<li><strong>TextBox</strong> – allows users to enter or display text. Key property: <code>Text</code>.</li>
<li><strong>Label</strong> – displays read-only text on the form. Key property: <code>Text</code>.</li>
<li><strong>CheckBox</strong> – a toggle option (checked/unchecked). Key property: <code>Checked</code>.</li>
<li><strong>RadioButton</strong> – lets users pick one option from a group. Key property: <code>Checked</code>.</li>
<li><strong>PictureBox</strong> – displays an image. Key properties: <code>Image</code>, <code>SizeMode</code>.</li>
<li><strong>Timer</strong> – fires events at regular intervals. Key property: <code>Interval</code> (milliseconds).</li>
<li><strong>DateTimePicker</strong> – lets users select a date/time. Key property: <code>Value</code>.</li>
</ul>
<h4>Handling Events</h4>
<p>Double-click any control in the designer to auto-generate its event handler. Example for a Button:</p>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
Private Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click
    MessageBox.Show("Hello, World!")
End Sub
</pre>
<h4>Key Properties Common to All Controls</h4>
<ul>
<li><code>Name</code> – the variable name used in code.</li>
<li><code>Text</code> – the visible text label.</li>
<li><code>Visible</code> – show or hide the control.</li>
<li><code>Enabled</code> – allow or prevent user interaction.</li>
<li><code>BackColor / ForeColor</code> – background and text color.</li>
<li><code>Font</code> – font style and size.</li>
</ul>';

$pdf = 'Lectures/Lessons_2_and_3_VB.NET_Basic_Controls.pdf';

// Insert Section 1
$s1 = $conn->prepare("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES (2, 1, ?, ?, ?, 1)");
$s1_title = 'Section 1: Introduction to VB.NET and the IDE';
$s1->bind_param("sss", $s1_title, $sec1_content, $pdf);
$s1->execute();
$ls1_id = $conn->insert_id;
$s1->close();
echo "<span class='ok'>✓ Lesson 2 – Section 1 created (id=$ls1_id)</span><br>";

// Insert Section 2
$s2 = $conn->prepare("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES (2, 2, ?, ?, ?, 2)");
$s2_title = 'Section 2: Basic Controls and Their Properties';
$s2->bind_param("sss", $s2_title, $sec2_content, $pdf);
$s2->execute();
$ls2_id = $conn->insert_id;
$s2->close();
echo "<span class='ok'>✓ Lesson 2 – Section 2 created (id=$ls2_id)</span><br>";

// Quiz for Section 1
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ($ls1_id, 'Quiz: VB.NET Environment and IDE', 60)");
$q1_id = $conn->insert_id;
echo "<span class='ok'>✓ Section 1 quiz created (id=$q1_id)</span><br>";

$questions_s1 = [
    [
        'What does VB.NET stand for?',
        'multiple',
        ['Visual Browser .NET', 'Visual Basic .NET', 'Visual Build .NET', 'Virtual Basic .NET'],
        1
    ],
    [
        'Which window in Visual Studio allows you to drag controls onto a form?',
        'multiple',
        ['Properties Window', 'Solution Explorer', 'Toolbox', 'Output Window'],
        2
    ],
    [
        'What is the name of the visual surface where you design your form in Visual Studio?',
        'multiple',
        ['Code Editor', 'Form Designer', 'Class View', 'Server Explorer'],
        1
    ],
];
foreach ($questions_s1 as $q) {
    $conn->query("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES ($q1_id, '" . $conn->real_escape_string($q[0]) . "', 'multiple')");
    $qid = $conn->insert_id;
    foreach ($q[2] as $i => $choice) {
        $correct = ($i === $q[3]) ? 1 : 0;
        $conn->query("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES ($qid, '" . $conn->real_escape_string($choice) . "', $correct)");
    }
}
echo "<span class='ok'>✓ Section 1 quiz questions seeded</span><br>";

// Quiz for Section 2
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ($ls2_id, 'Quiz: Basic Controls in VB.NET', 60)");
$q2_id = $conn->insert_id;
echo "<span class='ok'>✓ Section 2 quiz created (id=$q2_id)</span><br>";

$questions_s2 = [
    [
        'Which control allows a user to enter text in a VB.NET form?',
        'multiple',
        ['Label', 'Button', 'TextBox', 'PictureBox'],
        2
    ],
    [
        'Which control is used to display an image in VB.NET?',
        'multiple',
        ['ImageBox', 'PictureBox', 'PhotoBox', 'DrawBox'],
        1
    ],
    [
        'What property of a Timer control sets how often its event fires (in milliseconds)?',
        'identification',
        ['Interval'],
        null
    ],
];
foreach ($questions_s2 as $q) {
    $type = is_null($q[3]) ? 'identification' : 'multiple';
    $conn->query("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES ($q2_id, '" . $conn->real_escape_string($q[0]) . "', '$type')");
    $qid = $conn->insert_id;
    if ($type === 'identification') {
        $conn->query("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES ($qid, '" . $conn->real_escape_string($q[2][0]) . "', 1)");
    } else {
        foreach ($q[2] as $i => $choice) {
            $correct = ($i === $q[3]) ? 1 : 0;
            $conn->query("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES ($qid, '" . $conn->real_escape_string($choice) . "', $correct)");
        }
    }
}
echo "<span class='ok'>✓ Section 2 quiz questions seeded</span><br>";

echo "<hr><br><b>Done!</b><br><br>";
echo "<a href='/capstone/pages/student/lesson.php?lesson=2&section=1'>View Lesson 2</a>&nbsp;&nbsp;";
echo "<a href='/capstone/pages/teacher/lesson_sections.php'>Manage Sections</a>";
?>
