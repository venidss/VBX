<?php
require_once __DIR__ . '/../config/db.php';

echo "<h1>Seeding Lesson 4 (Chapter 4) Sections</h1>";
echo "<style>body{font-family:Arial,sans-serif;padding:20px} .ok{color:green} .err{color:red}</style>";

// Check if Lesson 4 already seeded
$check = $conn->query("SELECT COUNT(*) as cnt FROM lesson_sections WHERE lesson_number = 4");
$cnt = $check->fetch_assoc()['cnt'];

if ($cnt > 0) {
    echo "<span style='color:#888'>Lesson 4 already seeded ($cnt sections found). Skipping.</span><br>";
    echo "<a href='/capstone/pages/student/lesson.php?lesson=4&section=1'>View Lesson 4</a>";
    exit;
}

$sec1_content = '<h3>Lesson 7: Relational Operators and Logical Operators</h3>
<p>Decision making is a crucial aspect of programming. Before jumping into "If Statements", we must fully understand the operators used to compare values and evaluate logic.</p>

<h4>Relational (Comparison) Operators</h4>
<p>These operators compare two values and result in either <b>True</b> or <b>False</b>.</p>
<ul>
<li><strong>=</strong> : Equal to</li>
<li><strong>&lt;&gt;</strong> : Not equal to</li>
<li><strong>&gt;</strong> : Greater than</li>
<li><strong>&lt;</strong> : Less than</li>
<li><strong>&gt;=</strong> : Greater than or equal to</li>
<li><strong>&lt;=</strong> : Less than or equal to</li>
</ul>

<h4>Logical Operators</h4>
<p>These operators let you combine multiple conditions.</p>
<ul>
<li><strong>And</strong> : True only if ALL conditions are true.</li>
<li><strong>Or</strong> : True if AT LEAST ONE condition is true.</li>
<li><strong>Not</strong> : Reverses the logical state (True becomes False).</li>
<li><strong>AndAlso</strong> : Short-circuiting version of And (stops checking if the first condition is false).</li>
<li><strong>OrElse</strong> : Short-circuiting version of Or.</li>
</ul>';

$sec2_content = '<h3>Lesson 8: The If Statement</h3>
<p>The <code>If</code> condition evaluates an expression. If the expression is true, it executes the code block inside it. If it is false, it skips the code block.</p>

<h4>Simple If Statement</h4>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
If grade >= 75 Then
    MessageBox.Show("You passed!")
End If
</pre>

<h4>If...Else Statement</h4>
<p>Provides a two-way branch. If the condition is true, block 1 executes. Otherwise, block 2 executes.</p>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
If age >= 18 Then
    MessageBox.Show("You are an adult.")
Else
    MessageBox.Show("You are a minor.")
End If
</pre>';

$sec3_content = '<h3>If...ElseIf...Else Statement</h3>
<p>When you have multiple, distinct conditions to check, the <code>If...ElseIf...Else</code> ladder is the perfect tool.</p>

<h4>Structure</h4>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
If grade >= 90 Then
    MessageBox.Show("Excellent!")
ElseIf grade >= 80 Then
    MessageBox.Show("Good!")
ElseIf grade >= 75 Then
    MessageBox.Show("Passed!")
Else
    MessageBox.Show("Failed.")
End If
</pre>

<p>The program checks conditions from top to bottom. The first True condition it finds will be executed, and the rest will be completely ignored, even if subsequent conditions are also True.</p>';

$sec4_content = '<h3>The Select Case Statement</h3>
<p>When you need to test a single variable against many different possible exact values, `Select Case` is often cleaner and easier to read than a massive chain of `ElseIf` statements.</p>

<h4>Structure</h4>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
Select Case fruitNumber
    Case 1
        MessageBox.Show("Apple")
    Case 2
        MessageBox.Show("Banana")
    Case 3
        MessageBox.Show("Orange")
    Case Else
        MessageBox.Show("Unknown fruit")
End Select
</pre>

<p>You can also check ranges or lists of items:</p>
<pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:.85rem">
Select Case age
    Case 0 To 12
        MessageBox.Show("Child")
    Case 13, 14, 15, 16, 17, 18, 19
        MessageBox.Show("Teenager")
    Case Is > 19
        MessageBox.Show("Adult")
End Select
</pre>';

// Sections
$sections_data = [
    [4, 1, 'Section 1: Relational & Logical Operators', $sec1_content, 'Lectures/Conditional-Statements.pdf'],
    [4, 2, 'Section 2: The If Statement', $sec2_content, 'Lectures/_Introduction-to-If...Then...Else.pdf'],
    [4, 3, 'Section 3: If...ElseIf...Else Statement', $sec3_content, 'Lectures/If-elseif-else.pdf'],
    [4, 4, 'Section 4: The Select Case Statement', $sec4_content, 'Lectures/The-Select-Case-Statement.pdf']
];

$section_ids = [];

foreach ($sections_data as $i => $s) {
    $stmt = $conn->prepare("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
    $sort = $i + 1;
    $stmt->bind_param("iisssi", $s[0], $s[1], $s[2], $s[3], $s[4], $sort);
    $stmt->execute();
    $section_ids[] = $conn->insert_id;
    echo "<span class='ok'>✓ Lesson 4 – {$s[2]} created (id={$conn->insert_id})</span><br>";
}

// --- Quizzes ---

// Quiz 1
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ({$section_ids[0]}, 'Quiz: Operators', 60)");
$q1_id = $conn->insert_id;
$questions_s1 = [
    ['What operator does VB.NET use for "Not Equal to"?', 'multiple', ['!=', '<>', '!==', 'NOT_EQ'], 1],
    ['Which logical operator requires ALL conditions to be True?', 'multiple', ['Or', 'AndAlso', 'And', 'Not'], 2],
    ['What is the short-circuiting version of Or?', 'identification', ['OrElse'], null]
];

// Quiz 2
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ({$section_ids[1]}, 'Quiz: If Statements', 60)");
$q2_id = $conn->insert_id;
$questions_s2 = [
    ['What represents the two-way decision making structure?', 'multiple', ['If...Else', 'If', 'Select Case', 'For...Next'], 0],
    ['What keyword ends an If block?', 'identification', ['End If'], null],
    ['Which block runs if the condition in a simple If is False and there is no Else block?', 'multiple', ['It crashes', 'It skips the block', 'It runs anyway', 'It prompts the user'], 1]
];

// Quiz 3
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ({$section_ids[2]}, 'Quiz: ElseIf Ladders', 60)");
$q3_id = $conn->insert_id;
$questions_s3 = [
    ['What keyword is used to chain multiple conditions after an initial If?', 'identification', ['ElseIf'], null],
    ['If the first condition is True, will the next ElseIf condition be checked in VB.NET?', 'multiple', ['Yes', 'No', 'Depends on the compiler', 'Only if it is also True'], 1],
    ['In an If...ElseIf...Else ladder, which block acts as the fallback if all conditions fail?', 'multiple', ['If', 'ElseIf', 'Else', 'End If'], 2]
];

// Quiz 4
$conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ({$section_ids[3]}, 'Quiz: Select Case', 60)");
$q4_id = $conn->insert_id;
$questions_s4 = [
    ['What keyword ends a Select Case structure?', 'identification', ['End Select'], null],
    ['Which of these allows you to check a range of numbers in a Select Case?', 'multiple', ['Case 0 To 10', 'Case 0-10', 'Case Range(0,10)', 'Case In 0...10'], 0],
    ['What acts as the final fallback in a Select Case (similar to Else)?', 'multiple', ['Otherwise', 'Case Else', 'Default', 'None'], 1]
];

$all_questions = [
    [$q1_id, $questions_s1],
    [$q2_id, $questions_s2],
    [$q3_id, $questions_s3],
    [$q4_id, $questions_s4]
];

foreach ($all_questions as $quizData) {
    $quiz_id = $quizData[0];
    foreach ($quizData[1] as $q) {
        $type = is_null($q[3]) ? 'identification' : 'multiple';
        $conn->query("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES ($quiz_id, '" . $conn->real_escape_string($q[0]) . "', '$type')");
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
}
echo "<span class='ok'>✓ Quiz questions seeded successfully!</span><br>";

echo "<hr><br><b>Done!</b><br><br>";
echo "<a href='/capstone/pages/student/lesson.php?lesson=4&section=1'>View Lesson 4</a><br>";
?>