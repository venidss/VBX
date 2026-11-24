<?php
require_once __DIR__ . '/../config/db.php';

echo "<h1>Seeding Lesson 3 (Chapter 3) Sections</h1>";
echo "<style>body{font-family:Arial,sans-serif;padding:20px} .ok{color:green} .err{color:red}</style>";

// Check if Lesson 3 already seeded
$check = $conn->query("SELECT COUNT(*) as cnt FROM lesson_sections WHERE lesson_number = 3");
$cnt = $check->fetch_assoc()['cnt'];

if ($cnt > 0) {
    echo "<span style='color:#888'>Lesson 3 already seeded ($cnt sections found). Skipping.</span><br>";
    echo "<a href='/capstone/pages/student/lesson.php?lesson=3&section=1'>View Lesson 3</a>";
    exit;
}

$sec1_content = '<h3>Lesson 4: Variable and Constant Declaration</h3>
<p>Variables and constants are essentially "containers" for storing data values. In VB.NET, they must be declared before they can be used.</p>

<h4>Data Types in VB.NET</h4>
<ul>
<li><strong>Integer</strong> – whole numbers (e.g., 10, -5).</li>
<li><strong>Double / Decimal</strong> – numbers with decimals (e.g., 19.99).</li>
<li><strong>String</strong> – text enclosed in double quotes (e.g., "Hello").</li>
<li><strong>Boolean</strong> – True or False values.</li>
<li><strong>Char</strong> – a single character (e.g., "A").</li>
</ul>

<h4>Declaring Variables</h4>
<p>Use the <code>Dim</code> keyword to declare a variable whose user-facing value can change during execution.</p>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
Dim age As Integer = 25
Dim name As String = "John Doe"
</pre>

<h4>Declaring Constants</h4>
<p>Use the <code>Const</code> keyword to declare a value that cannot be changed once the program is running.</p>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
Const PI As Double = 3.14159
Const VAT_RATE As Decimal = 0.12
</pre>

<h4>Naming Rules</h4>
<ul>
<li>Must begin with a letter or underscore.</li>
<li>Cannot contain spaces or special characters like @, #, %.</li>
<li>Cannot be a reserved keyword (like Dim, Sub, Integer).</li>
</ul>';

$sec2_content = '<h3>Lesson 5: Visual Basic Operators and Data Formats</h3>
<p>Operators are symbols used to perform operations on variables and values.</p>

<h4>Arithmetic Operators</h4>
<ul>
<li><strong>+</strong> (Addition)</li>
<li><strong>-</strong> (Subtraction)</li>
<li><strong>*</strong> (Multiplication)</li>
<li><strong>/</strong> (Division)</li>
<li><strong>Mod</strong> (Modulo / Remainder)</li>
<li><strong>^</strong> (Exponentiation)</li>
</ul>

<h4>Assignment Operators</h4>
<p>Used to assign values to variables, often combined with arithmetic.</p>
<ul>
<li><strong>=</strong> (Assign)</li>
<li><strong>+=</strong> (Add and assign, e.g., <code>x += 5</code> is same as <code>x = x + 5</code>)</li>
<li><strong>-=</strong> (Subtract and assign)</li>
</ul>

<h4>Relational & Logical Operators</h4>
<ul>
<li><strong>Relational:</strong> <code>=</code> (Equal), <code>&lt;&gt;</code> (Not Equal), <code>&gt;</code>, <code>&lt;</code>, <code>&gt;=</code>, <code>&lt;=</code></li>
<li><strong>Logical:</strong> <code>And</code>, <code>Or</code>, <code>Not</code>, <code>AndAlso</code>, <code>OrElse</code></li>
</ul>

<h4>Data Formatting</h4>
<p>You can format numbers as currencies, percentages, or customize date displays using the <code>.ToString()</code> method or built-in functions like <code>FormatCurrency()</code>.</p>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
Dim price As Decimal = 1500
MessageBox.Show(FormatCurrency(price)) \' Displays: $1,500.00
</pre>';

$sec3_content = '<h3>Lesson 6: Exception Handling</h3>
<p>Exception handling ensures your program doesn\'t crash when it encounters an unexpected error (like dividing by zero or entering text instead of a number).</p>

<h4>The Try...Catch Block</h4>
<p>The standard way to handle errors in VB.NET is using a Try...Catch structure.</p>

<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
Try
    \' Code that might cause an error
    Dim result As Integer = 10 / 0
Catch ex As Exception
    \' Code that runs if an error occurs
    MessageBox.Show("An error occurred: " & ex.Message)
Finally
    \' Code that always runs (optional)
End Try
</pre>

<h4>Using MessageBox for Alerts</h4>
<p>The <code>MessageBox.Show()</code> method is effectively used within Catch blocks to inform the user what went wrong without breaking the application flow.</p>';

$pdf = 'Lectures/Lessons_4_5_6_VB.NET_Fundamentals.pdf';

// Insert Section 1
$s1 = $conn->prepare("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES (3, 1, ?, ?, ?, 1)");
$s1_title = 'Section 1: Variable and Constant Declaration';
$s1->bind_param("sss", $s1_title, $sec1_content, $pdf);
$s1->execute();
$ls1_id = $conn->insert_id;
$s1->close();
echo "<span class='ok'>✓ Lesson 3 – Section 1 created (id=$ls1_id)</span><br>";

// Insert Section 2
$s2 = $conn->prepare("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES (3, 2, ?, ?, ?, 2)");
$s2_title = 'Section 2: Operators and Data Formats';
$s2->bind_param("sss", $s2_title, $sec2_content, $pdf);
$s2->execute();
$ls2_id = $conn->insert_id;
$s2->close();
echo "<span class='ok'>✓ Lesson 3 – Section 2 created (id=$ls2_id)</span><br>";

// Insert Section 3
$s3 = $conn->prepare("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES (3, 3, ?, ?, ?, 3)");
$s3_title = 'Section 3: Exception Handling';
$s3->bind_param("sss", $s3_title, $sec3_content, $pdf);
$s3->execute();
$ls3_id = $conn->insert_id;
$s3->close();
echo "<span class='ok'>✓ Lesson 3 – Section 3 created (id=$ls3_id)</span><br>";

// --- Quizzes ---

// Quiz Section 1
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ($ls1_id, 'Quiz: Variables and Constants', 60)");
$q1_id = $conn->insert_id;
$questions_s1 = [
    ['Which keyword is used to declare a variable whose value can change?', 'multiple', ['Const', 'Dim', 'Var', 'Let'], 1],
    ['Which data type is best for storing text like a name?', 'multiple', ['Integer', 'Boolean', 'String', 'Double'], 2],
    ['Which keyword is used to declare a value that cannot be changed?', 'identification', ['Const'], null]
];
foreach ($questions_s1 as $q) {
    // ... inserting questions as before ...
    $type = is_null($q[3]) ? 'identification' : 'multiple';
    $conn->query("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES ($q1_id, '" . $conn->real_escape_string($q[0]) . "', '$type')");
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
echo "<span class='ok'>✓ Section 1 quiz questions seeded</span><br>";

// Quiz Section 2
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ($ls2_id, 'Quiz: Operators and Formats', 60)");
$q2_id = $conn->insert_id;
$questions_s2 = [
    ['What operator is used for Exponentiation in VB.NET?', 'multiple', ['*', '^', '**', 'Exp'], 1],
    ['Which is a Logical operator?', 'multiple', ['=', '+', 'And', '<>'], 2],
    ['What function can format a number as currency?', 'identification', ['FormatCurrency'], null]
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

// Quiz Section 3
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ($ls3_id, 'Quiz: Exception Handling', 60)");
$q3_id = $conn->insert_id;
$questions_s3 = [
    ['Which block contains the code that might cause an error?', 'multiple', ['Try', 'Catch', 'When', 'Finally'], 0],
    ['Which block runs if an error actually occurs?', 'multiple', ['Try', 'Catch', 'Finally', 'If'], 1],
    ['What method is commonly used to inform the user of an error in Windows Forms?', 'identification', ['MessageBox.Show'], null]
];
foreach ($questions_s3 as $q) {
    $type = is_null($q[3]) ? 'identification' : 'multiple';
    $conn->query("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES ($q3_id, '" . $conn->real_escape_string($q[0]) . "', '$type')");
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
echo "<span class='ok'>✓ Section 3 quiz questions seeded</span><br>";

echo "<hr><br><b>Done!</b><br><br>";
echo "<a href='/capstone/pages/student/lesson.php?lesson=3&section=1'>View Lesson 3</a><br>";
?>