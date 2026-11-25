<?php
// vbnet_simulation.php
// Interactive topic-based VB.NET simulation with problem scenarios.

session_start();

include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/gemini_grader.php';

// Allow the shared Code Lab for students and teachers, with role-specific UI.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['student', 'teacher', 'admin'], true)) {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$is_teacher = ($user_role === 'teacher' || $user_role === 'admin');
$student_id = $user_id;
$course_id = $_GET['course_id'] ?? null;

// Include DB connection if available
if (file_exists(__DIR__ . '/../config/db.php')) {
    include __DIR__ . '/../config/db.php';

    // Ensure table exists
    $createSql = "CREATE TABLE IF NOT EXISTS vbnet_simulations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        problem_id VARCHAR(50) NOT NULL,
        code TEXT,
        tab_switches INT DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY idx_student_problem (student_id, problem_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createSql);

    // Ensure attempts table exists for active focus-loss counts
    $createAttemptsSql = "CREATE TABLE IF NOT EXISTS vbnet_simulation_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        problem_id VARCHAR(50) NOT NULL,
        tab_switches INT DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY idx_student_problem_attempt (student_id, problem_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createAttemptsSql);

    // Quick migration: only add columns if they don't already exist
    $colCheck = $conn->query("SHOW COLUMNS FROM vbnet_simulations LIKE 'problem_id'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE vbnet_simulations ADD COLUMN problem_id VARCHAR(50) NOT NULL AFTER student_id, ADD UNIQUE KEY idx_student_problem (student_id, problem_id)");
    }

    $tabCheck = $conn->query("SHOW COLUMNS FROM vbnet_simulations LIKE 'tab_switches'");
    if ($tabCheck && $tabCheck->num_rows === 0) {
        $conn->query("ALTER TABLE vbnet_simulations ADD COLUMN tab_switches INT DEFAULT 0 AFTER code");
    }

    // Sidebar vars
    $u = $conn->prepare("SELECT fullname, grade_section FROM users WHERE id=?");
    $u->bind_param("i", $student_id);
    $u->execute();
    $uRow = $u->get_result()->fetch_assoc();
    $student_name = $uRow['fullname'] ?? 'Student';
    $student_sec = $uRow['grade_section'] ?? '';
    $nameParts = explode(' ', trim($student_name));
    $initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

    // Course name
    if ($course_id) {
        $c = $conn->prepare("SELECT course_name FROM courses WHERE id=?");
        $c->bind_param("i", $course_id);
        $c->execute();
        $course = $c->get_result()->fetch_assoc();
    }

    // Fetch completed problems
    $completedProblems = [];
    $compQ = $conn->prepare("SELECT problem_id, code FROM vbnet_simulations WHERE student_id = ?");
    if ($compQ) {
        $compQ->bind_param("i", $student_id);
        $compQ->execute();
        $res = $compQ->get_result();
        while ($row = $res->fetch_assoc()) {
            $completedProblems[$row['problem_id']] = $row['code'];
        }
    }

    // Fetch in-progress simulation attempts
    $simulationAttempts = [];
    $attQ = $conn->prepare("SELECT problem_id, tab_switches FROM vbnet_simulation_attempts WHERE student_id = ?");
    if ($attQ) {
        $attQ->bind_param("i", $student_id);
        $attQ->execute();
        $res = $attQ->get_result();
        while ($row = $res->fetch_assoc()) {
            $simulationAttempts[$row['problem_id']] = (int) $row['tab_switches'];
        }
    }
}

// Define interactive topics with problems
// Define interactive topics with problems
$topics = [
    'variables' => [
        'title' => 'Variables & Data Types',
        'difficulty' => 'Beginner',
        'description' => 'Learn to declare and use variables in VB.NET with proper data types',
        'problems' => [
            [
                'id' => 'var1',
                'title' => 'Declare String Variable',
                'description' => 'Create a program that declares a string variable called "name" and prints it.',
                'starter_code' => '\' Fix the error: "name" is not declared!
name = "Your Name"
Console.WriteLine(name)',
                'expected_output' => 'Your Name',
                'solution_code' => 'Dim name As String
name = "Your Name"
Console.WriteLine(name)',
                'hints' => '🎒 Imagine you\'re in class and the teacher asks you to label your notebook before writing in it. In VB.NET, you need to <strong>declare</strong> a variable before using it — think of <strong>Dim</strong> as labeling a new notebook, and <strong>As String</strong> as saying "this notebook is for text!" Try adding a declaration line before the assignment!',
                'validation_rules' => [
                    'required_variables' => ['name'],
                    'required_types' => ['name' => 'string'],
                    'required_output' => 'Your Name'
                ]
            ],
            [
                'id' => 'var2',
                'title' => 'Declare Integer Variable',
                'description' => 'Create a program that declares an integer variable called "age" and prints it.',
                'starter_code' => '\' Fix the error: replace ___ with the correct data type
Dim age As ___
age = 25
Console.WriteLine(age)',
                'expected_output' => '25',
                'solution_code' => 'Dim age As Integer
age = 25
Console.WriteLine(age)',
                'hints' => '🔢 Picture a birthday invitation where you write your age — you\'d never write "twenty-five," right? You\'d write <strong>25</strong>! In VB.NET, when a variable holds whole numbers like age, we use <strong>Integer</strong> as the data type. Replace the blank with the correct type that stores whole numbers!',
                'validation_rules' => [
                    'required_variables' => ['age'],
                    'required_types' => ['age' => 'integer'],
                    'required_output' => '25'
                ]
            ],
            [
                'id' => 'var3',
                'title' => 'Type Mismatch Prevention',
                'description' => 'Try to assign a string to an integer variable and see the error.',
                'starter_code' => 'Dim number As Integer
\' Fix the error: you cannot assign text to an Integer
number = "hello"',
                'expected_output' => '',
                'solution_code' => 'Dim number As Integer
number = 123',
                'hints' => '🚫 Imagine trying to fit a basketball into a coffee cup — it just doesn\'t fit! That\'s what happens when you try to put text like <strong>"hello"</strong> into an <strong>Integer</strong> variable. Integers only hold numbers! Fix the value so it matches the variable\'s type.',
                'validation_rules' => [
                    'required_variables' => ['number'],
                    'required_types' => ['number' => 'integer'],
                    'required_output' => '123'
                ]
            ],
            [
                'id' => 'var4',
                'title' => 'Declare Double Variable',
                'description' => 'Create a program that declares a double variable called "price" and assigns it 19.99.',
                'starter_code' => 'Dim price As ___
\' Assign 19.99 to price and print it
price = ___
Console.WriteLine(price)',
                'expected_output' => '19.99',
                'solution_code' => 'Dim price As Double
price = 19.99
Console.WriteLine(price)',
                'hints' => '💰 You\'re building a price tag for an online store. The price is <strong>19.99</strong> — that\'s a number with a decimal point! In VB.NET, <strong>Double</strong> is the data type designed for numbers that have decimal places. Fill in both blanks: the type and the value!',
                'validation_rules' => [
                    'required_variables' => ['price'],
                    'required_types' => ['price' => 'double'],
                    'required_output' => '19.99'
                ]
            ],
            [
                'id' => 'var5',
                'title' => 'Declare Boolean Variable',
                'description' => 'Create a boolean variable called "isReady" and assign it True.',
                'starter_code' => 'Dim isReady As ___
\' Assign True to isReady and print it
isReady = ___
Console.WriteLine(isReady)',
                'expected_output' => 'True',
                'solution_code' => 'Dim isReady As Boolean
isReady = True
Console.WriteLine(isReady)',
                'hints' => '✅ Think of a light switch — it\'s either <strong>ON</strong> or <strong>OFF</strong>, nothing in between! In VB.NET, a <strong>Boolean</strong> variable works the same way: it can only be <strong>True</strong> or <strong>False</strong>. Set the type to Boolean and the value to True!',
                'validation_rules' => [
                    'required_variables' => ['isReady'],
                    'required_types' => ['isReady' => 'boolean'],
                    'required_output' => 'True'
                ]
            ]
        ]
    ],
    'conditionals' => [
        'title' => 'If/Else Statements',
        'difficulty' => 'Intermediate',
        'description' => 'Master conditional logic with If/Else/ElseIf',
        'problems' => [
            [
                'id' => 'if1',
                'title' => 'Simple If Statement',
                'description' => 'Write code that checks if age is greater than 18. If yes, print "Adult", otherwise print "Minor".',
                'starter_code' => 'Dim age As Integer
age = 20
\' Fix the syntax error in the If statement
If age > 18
    Console.WriteLine("Adult")
Else
    Console.WriteLine("Minor")
End If',
                'expected_output' => 'Adult',
                'solution_code' => 'Dim age As Integer
age = 20
If age > 18 Then
    Console.WriteLine("Adult")
Else
    Console.WriteLine("Minor")
End If',
                'hints' => '🚦 Imagine a security guard at a club entrance — he checks your age and either lets you in or turns you away. In VB.NET, the <strong>If...Then</strong> structure works the same way! The guard is missing the word <strong>Then</strong> after the condition. Add it so the program knows what to do when the condition is true!',
                'validation_rules' => [
                    'required_keywords' => ['If', 'Then', 'Else', 'End If'],
                    'required_condition' => 'age > 18',
                    'required_output' => 'Adult'
                ]
            ],
            [
                'id' => 'if2',
                'title' => 'ElseIf Statement',
                'description' => 'Check grade: A (90+), B (80-89), C (70-79), F (below 70).',
                'starter_code' => 'Dim score As Integer
score = 85
If score >= 90 Then
    Console.WriteLine("A")
\' Complete the statement to check if score >= 80
___ score >= 80 Then
    Console.WriteLine("B")
ElseIf score >= 70 Then
    Console.WriteLine("C")
Else
    Console.WriteLine("F")
End If',
                'expected_output' => 'B',
                'solution_code' => 'Dim score As Integer
score = 85
If score >= 90 Then
    Console.WriteLine("A")
ElseIf score >= 80 Then
    Console.WriteLine("B")
ElseIf score >= 70 Then
    Console.WriteLine("C")
Else
    Console.WriteLine("F")
End If',
                'hints' => '🎯 Think of a grading system at school: the teacher checks your score against multiple thresholds, one by one. In VB.NET, when you need to check more than two possibilities, use <strong>ElseIf</strong> between If and Else. It\'s like the teacher saying "or else, if your score is at least 80..." Fill in the missing keyword!',
                'validation_rules' => [
                    'required_keywords' => ['If', 'ElseIf', 'Else', 'End If'],
                    'required_conditions' => ['score >= 90', 'score >= 80', 'score >= 70'],
                    'required_output' => 'B'
                ]
            ],
            [
                'id' => 'if3',
                'title' => 'Logical AND Operator',
                'description' => 'Print "Valid" if a number is greater than 0 AND less than 100.',
                'starter_code' => 'Dim num As Integer
num = 50
\' Fill in the missing logical operator
If num > 0 ___ num < 100 Then
    Console.WriteLine("Valid")
End If',
                'expected_output' => 'Valid',
                'solution_code' => 'Dim num As Integer
num = 50
If num > 0 And num < 100 Then
    Console.WriteLine("Valid")
End If',
                'hints' => '🔗 Picture a movie theater that requires you to be at least 13 years old <strong>AND</strong> have a ticket. Both conditions must be true! In VB.NET, the <strong>And</strong> operator combines two conditions so that both must be met. Replace the blank with the logical operator!',
                'validation_rules' => [
                    'required_keywords' => ['If', 'Then', 'And', 'End If'],
                    'required_output' => 'Valid'
                ]
            ],
            [
                'id' => 'if4',
                'title' => 'Logical OR Operator',
                'description' => 'Print "Weekend" if the day is "Saturday" OR "Sunday".',
                'starter_code' => 'Dim day As String
day = "Saturday"
\' Fill in the missing logical operator
If day = "Saturday" ___ day = "Sunday" Then
    Console.WriteLine("Weekend")
End If',
                'expected_output' => 'Weekend',
                'solution_code' => 'Dim day As String
day = "Saturday"
If day = "Saturday" Or day = "Sunday" Then
    Console.WriteLine("Weekend")
End If',
                'hints' => '🏖️ Imagine asking: "Is it Saturday <strong>OR</strong> Sunday?" — if either one is true, then it\'s the weekend! The <strong>Or</strong> operator lets you check if at least one of the conditions is true. Fill in the blank with the logical operator that means "either this or that."',
                'validation_rules' => [
                    'required_keywords' => ['If', 'Then', 'Or', 'End If'],
                    'required_output' => 'Weekend'
                ]
            ],
            [
                'id' => 'if5',
                'title' => 'Nested If Statements',
                'description' => 'Check if a user is logged in. If true, then check if they are "Admin" and print "Welcome Admin".',
                'starter_code' => 'Dim loggedIn As Boolean = True
Dim role As String = "Admin"
\' Complete the nested if statement
If loggedIn = True Then
    If ___ = "Admin" Then
        Console.WriteLine("Welcome Admin")
    End If
End If',
                'expected_output' => 'Welcome Admin',
                'solution_code' => 'Dim loggedIn As Boolean = True
Dim role As String = "Admin"
If loggedIn = True Then
    If role = "Admin" Then
        Console.WriteLine("Welcome Admin")
    End If
End If',
                'hints' => '🏠 Think of it like entering a building: first, you need to get past the front door (are you logged in?), and <strong>then</strong> the security desk checks your ID badge (are you an Admin?). That\'s a nested If — an If statement <strong>inside</strong> another If statement! Fill in the blank with the variable that stores the user\'s role.',
                'validation_rules' => [
                    'required_keywords' => ['If', 'Then', 'End If'],
                    'required_output' => 'Welcome Admin'
                ]
            ]
        ]
    ],
    'loops' => [
        'title' => 'Loops (For, While)',
        'difficulty' => 'Intermediate',
        'description' => 'Repeat code using For and While loops',
        'problems' => [
            [
                'id' => 'loop1',
                'title' => 'For Loop - Count to 5',
                'description' => 'Write a For loop that prints numbers 1 to 5, each on a new line.',
                'starter_code' => '\' Fix the error: the loop syntax is incomplete
For i As Integer = 1 To 5
    Console.WriteLine(i)
___',
                'expected_output' => "1\n2\n3\n4\n5",
                'solution_code' => 'For i As Integer = 1 To 5
    Console.WriteLine(i)
Next',
                'hints' => '🔁 Imagine a PE teacher counting push-ups: "1... 2... 3... 4... 5!" A <strong>For</strong> loop does exactly that — it repeats a block of code a set number of times. But every For loop needs a closing keyword to tell VB.NET where the loop ends. What keyword closes a For loop? Fill in the blank!',
                'validation_rules' => [
                    'required_keywords' => ['For', 'To', 'Next'],
                    'required_loop' => 'For i As Integer = 1 To 5',
                    'required_output' => "1\n2\n3\n4\n5"
                ]
            ],
            [
                'id' => 'loop2',
                'title' => 'For Loop - Sum Numbers',
                'description' => 'Write a For loop that sums numbers 1 to 10.',
                'starter_code' => 'Dim sum As Integer = 0
For i As Integer = 1 To 10
    \' Fix the error: add i to the sum
    sum = ___
Next
Console.WriteLine(sum)',
                'expected_output' => '55',
                'solution_code' => 'Dim sum As Integer = 0
For i As Integer = 1 To 10
    sum = sum + i
Next
Console.WriteLine(sum)',
                'hints' => '🧩 Imagine you\'re collecting coins from 10 treasure chests. Each time you open a chest, you add the coins to your bag. In programming, you <strong>accumulate</strong> a total by adding the current value to what you already have: <strong>sum = sum + i</strong>. Replace the blank with the expression that adds i to sum!',
                'validation_rules' => [
                    'required_keywords' => ['For', 'To', 'Next'],
                    'required_variables' => ['sum'],
                    'required_output' => '55'
                ]
            ],
            [
                'id' => 'loop3',
                'title' => 'While Loop',
                'description' => 'Use a While loop to print numbers from 3 down to 1.',
                'starter_code' => 'Dim count As Integer = 3
\' Fill in the missing condition
While count ___ 0
    Console.WriteLine(count)
    count = count - 1
End While',
                'expected_output' => "3\n2\n1",
                'solution_code' => 'Dim count As Integer = 3
While count > 0
    Console.WriteLine(count)
    count = count - 1
End While',
                'hints' => '⏳ Think of a countdown at a rocket launch: "3... 2... 1... Liftoff!" A <strong>While</strong> loop keeps running as long as a condition is true. We want to count down while the number is still <strong>greater than 0</strong>. What comparison operator means "greater than"? Fill in the blank!',
                'validation_rules' => [
                    'required_keywords' => ['While', 'End While'],
                    'required_output' => "3\n2\n1"
                ]
            ],
            [
                'id' => 'loop4',
                'title' => 'For Loop with Step',
                'description' => 'Print even numbers from 2 to 6 using Step 2.',
                'starter_code' => '\' Add the Step keyword to increment by 2
For i As Integer = 2 To 6 ___ 2
    Console.WriteLine(i)
Next',
                'expected_output' => "2\n4\n6",
                'solution_code' => 'For i As Integer = 2 To 6 Step 2
    Console.WriteLine(i)
Next',
                'hints' => '👣 Imagine walking up stairs but skipping every other step — you go 2, 4, 6 instead of 1, 2, 3, 4, 5, 6. In VB.NET, the <strong>Step</strong> keyword tells the For loop how much to increment by each time. Add the keyword that sets the increment to 2!',
                'validation_rules' => [
                    'required_keywords' => ['For', 'To', 'Step', 'Next'],
                    'required_output' => "2\n4\n6"
                ]
            ],
            [
                'id' => 'loop5',
                'title' => 'Do While Loop',
                'description' => 'Use a Do...Loop While structure to print 10 at least once.',
                'starter_code' => 'Dim x As Integer = 10
Do
    Console.WriteLine(x)
    x = x + 1
\' Fill in the loop condition
Loop ___ x < 10',
                'expected_output' => "10",
                'solution_code' => 'Dim x As Integer = 10
Do
    Console.WriteLine(x)
    x = x + 1
Loop While x < 10',
                'hints' => '🎲 Imagine a game where you must roll the dice at least once, and then check if you should keep playing. A <strong>Do...Loop While</strong> always runs the code <strong>at least once</strong> before checking the condition. The condition goes at the end with <strong>Loop While</strong>. Fill in the blank with the keyword that goes before the condition!',
                'validation_rules' => [
                    'required_keywords' => ['Do', 'Loop', 'While'],
                    'required_output' => "10"
                ]
            ]
        ]
    ],
    'strings' => [
        'title' => 'String Operations',
        'difficulty' => 'Intermediate',
        'description' => 'Concatenate and manipulate strings',
        'problems' => [
            [
                'id' => 'str1',
                'title' => 'String Concatenation',
                'description' => 'Create two variables (firstName and lastName) and print them together.',
                'starter_code' => 'Dim firstName As String
Dim lastName As String
firstName = "John"
lastName = "Doe"
\' Fix the error: use the correct operator to combine strings
Console.WriteLine(firstName + " " + lastName)',
                'expected_output' => 'John Doe',
                'solution_code' => 'Dim firstName As String
Dim lastName As String
firstName = "John"
lastName = "Doe"
Console.WriteLine(firstName & " " & lastName)',
                'hints' => '🧳 Imagine you\'re making a name tag: you write your first name, add a space, then your last name. In VB.NET, the <strong>&</strong> operator is like the glue that sticks strings together! Instead of using +, try using <strong>&</strong> to combine firstName, a space, and lastName into one string.',
                'validation_rules' => [
                    'required_variables' => ['firstName', 'lastName'],
                    'required_operation' => 'concatenation',
                    'required_output' => 'John Doe'
                ]
            ],
            [
                'id' => 'str2',
                'title' => 'String and Number Concatenation',
                'description' => 'Combine a string with a number using concatenation.',
                'starter_code' => 'Dim name As String
Dim age As Integer
name = "John"
age = 25
\' Fix the error: concatenate the text correctly
Console.WriteLine("Name: " ___ name ___ ", Age: " ___ age)',
                'expected_output' => 'Name: John, Age: 25',
                'solution_code' => 'Dim name As String
Dim age As Integer
name = "John"
age = 25
Console.WriteLine("Name: " & name & ", Age: " & age)',
                'hints' => '📝 Imagine filling out a form that says: "Name: ____, Age: ____" — you\'re mixing text and numbers together! In VB.NET, the <strong>&</strong> operator can glue text and numbers seamlessly. Replace each blank with the <strong>&</strong> operator to connect all the pieces into one message!',
                'validation_rules' => [
                    'required_variables' => ['name', 'age'],
                    'required_types' => ['name' => 'string', 'age' => 'integer'],
                    'required_output' => 'Name: John, Age: 25'
                ]
            ],
            [
                'id' => 'str3',
                'title' => 'String Length',
                'description' => 'Print the number of characters in the word "Apple".',
                'starter_code' => 'Dim word As String = "Apple"
\' Use the Length property
Dim len As Integer = word.___
Console.WriteLine(len)',
                'expected_output' => '5',
                'solution_code' => 'Dim word As String = "Apple"
Dim len As Integer = word.Length
Console.WriteLine(len)',
                'hints' => '📏 Think of measuring the length of a word on a ruler — "Apple" has 5 letters! In VB.NET, every string has a built-in <strong>.Length</strong> property that tells you exactly how many characters it contains. Type the property name after the dot!',
                'validation_rules' => [
                    'required_keywords' => ['Length'],
                    'required_output' => '5'
                ]
            ],
            [
                'id' => 'str4',
                'title' => 'Substring',
                'description' => 'Extract the first 3 letters of "Programming".',
                'starter_code' => 'Dim text As String = "Programming"
\' Use Substring(startIndex, length)
Dim part As String = text.Substring(0, ___)
Console.WriteLine(part)',
                'expected_output' => 'Pro',
                'solution_code' => 'Dim text As String = "Programming"
Dim part As String = text.Substring(0, 3)
Console.WriteLine(part)',
                'hints' => '✂️ Imagine cutting out the first few letters of a word with scissors. <strong>Substring(startIndex, length)</strong> lets you extract a piece of a string. You want the first 3 characters, starting at position 0. How many characters do you need? Replace the blank with that number!',
                'validation_rules' => [
                    'required_keywords' => ['Substring'],
                    'required_output' => 'Pro'
                ]
            ],
            [
                'id' => 'str5',
                'title' => 'String ToUpper',
                'description' => 'Convert "hello" to uppercase.',
                'starter_code' => 'Dim word As String = "hello"
\' Use ToUpper() method
Dim upperWord As String = word.___
Console.WriteLine(upperWord)',
                'expected_output' => 'HELLO',
                'solution_code' => 'Dim word As String = "hello"
Dim upperWord As String = word.ToUpper()
Console.WriteLine(upperWord)',
                'hints' => '📢 Imagine you\'re writing a title for a poster and you want it ALL IN CAPITAL LETTERS! In VB.NET, the <strong>.ToUpper()</strong> method converts any string to uppercase. Don\'t forget the parentheses at the end — it\'s a method call!',
                'validation_rules' => [
                    'required_keywords' => ['ToUpper'],
                    'required_output' => 'HELLO'
                ]
            ]
        ]
    ],
    'gui' => [
        'title' => 'GUI Programming',
        'difficulty' => 'Advanced',
        'description' => 'Create interactive Windows Forms applications with buttons, textboxes, and labels',
        'problems' => [
            [
                'id' => 'gui1',
                'title' => 'Button Click Event',
                'description' => 'Create a button click event that displays "Button Clicked!" in a label when the button is pressed.',
                'starter_code' => 'Dim btnSubmit As Button
Dim lblMessage As Label

btnSubmit.Text = "Click Me"
lblMessage.Text = ""

\' Button Click Event
Sub btnSubmit_Click()
    \' Fix the error: set the text of the label
    ___ = "Button Clicked!"
End Sub',
                'expected_output' => 'Label: Button Clicked!',
                'solution_code' => 'Dim btnSubmit As Button
Dim lblMessage As Label

btnSubmit.Text = "Click Me"
lblMessage.Text = ""

\' Button Click Event
Sub btnSubmit_Click()
    lblMessage.Text = "Button Clicked!"
End Sub',
                'hints' => '🔘 Imagine pressing an elevator button — when you press it, the floor display changes! In VB.NET, a <strong>Sub</strong> creates an event handler (like the button\'s reaction), and inside it you set <strong>lblMessage.Text</strong> to change what the label shows. Replace the blank with the label\'s Text property!',
                'validation_rules' => [
                    'required_keywords' => ['Sub', 'lblMessage.Text'],
                    'required_output' => 'Label: Button Clicked!'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Form1</div>
                    <button class="gui-button" id="preview-btn-1" onclick="document.getElementById(\'preview-lbl-1\').innerText = \'Button Clicked!\'">Click Me</button>
                    <div class="gui-label" id="preview-lbl-1" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                    <small style="color: #666; display: block; margin-top: 10px;">↑ lblMessage (Label)</small>
                </div>'
            ],
            [
                'id' => 'gui2',
                'title' => 'TextBox to Label',
                'description' => 'Create a button that copies text from a TextBox to a Label when clicked.',
                'starter_code' => 'Dim txtName As TextBox
Dim lblDisplay As Label
Dim btnCopy As Button

txtName.Text = "John Doe"
lblDisplay.Text = ""

\' Button Click Event
Sub btnCopy_Click()
    \' Fix the error: get the text from the TextBox
    lblDisplay.Text = ___
End Sub',
                'expected_output' => 'Label: John Doe',
                'solution_code' => 'Dim txtName As TextBox
Dim lblDisplay As Label
Dim btnCopy As Button

txtName.Text = "John Doe"
lblDisplay.Text = ""

\' Button Click Event
Sub btnCopy_Click()
    lblDisplay.Text = txtName.Text
End Sub',
                'hints' => '📋 Imagine copying text from a sticky note to a whiteboard. The sticky note is your <strong>TextBox</strong> and the whiteboard is your <strong>Label</strong>. To read what\'s on the sticky note, use <strong>txtName.Text</strong>. Assign that to the label to "copy" the text over!',
                'validation_rules' => [
                    'required_keywords' => ['Sub', 'txtName.Text', 'lblDisplay.Text'],
                    'required_output' => 'Label: John Doe'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Form1</div>
                    <label style="color: #000; font-size: 11px;">txtName (TextBox):</label>
                    <input type="text" class="gui-textbox" id="preview-txt-2" value="John Doe">
                    <button class="gui-button" id="preview-btn-2" style="margin-top: 10px;" onclick="document.getElementById(\'preview-lbl-2\').innerText = document.getElementById(\'preview-txt-2\').value">Copy Text</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblDisplay (Label):</label>
                    <div class="gui-label" id="preview-lbl-2" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => 'gui3',
                'title' => 'Simple Calculator',
                'description' => 'Create two TextBoxes for numbers, a button to add them, and display the result in a Label.',
                'starter_code' => 'Dim txtNum1 As TextBox
Dim txtNum2 As TextBox
Dim lblResult As Label
Dim btnAdd As Button

txtNum1.Text = "10"
txtNum2.Text = "20"
lblResult.Text = ""

\' Button Click Event
Sub btnAdd_Click()
    Dim num1 As Integer
    Dim num2 As Integer
    Dim result As Integer
    
    \' Fix the error: convert the TextBox text to Integer using CInt()
    num1 = txtNum1.Text
    num2 = txtNum2.Text
    result = num1 + num2
    
    \' Fix the error: convert the result back to String using CStr()
    lblResult.Text = result
End Sub',
                'expected_output' => 'Label: 30',
                'solution_code' => 'Dim txtNum1 As TextBox
Dim txtNum2 As TextBox
Dim lblResult As Label
Dim btnAdd As Button

txtNum1.Text = "10"
txtNum2.Text = "20"
lblResult.Text = ""

\' Button Click Event
Sub btnAdd_Click()
    Dim num1 As Integer
    Dim num2 As Integer
    Dim result As Integer
    
    num1 = CInt(txtNum1.Text)
    num2 = CInt(txtNum2.Text)
    result = num1 + num2
    
    lblResult.Text = CStr(result)
End Sub',
                'hints' => '🧮 Picture a calculator app: you type in two numbers, press a button, and see the answer! But text and numbers are different types — you need <strong>CInt()</strong> to convert text to a number for math, and <strong>CStr()</strong> to convert the result back to text for display. Wrap the TextBox values with CInt() and the result with CStr()!',
                'validation_rules' => [
                    'required_keywords' => ['CInt', 'CStr', 'Sub'],
                    'required_output' => 'Label: 30'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Simple Calculator</div>
                    <label style="color: #000; font-size: 11px;">Number 1:</label>
                    <input type="number" class="gui-textbox" id="preview-txt-3a" value="10" style="width: 100px;">
                    <label style="color: #000; font-size: 11px; margin-top: 5px;">Number 2:</label>
                    <input type="number" class="gui-textbox" id="preview-txt-3b" value="20" style="width: 100px;">
                    <button class="gui-button" style="margin-top: 10px;" onclick="document.getElementById(\'preview-lbl-3\').innerText = parseInt(document.getElementById(\'preview-txt-3a\').value || 0) + parseInt(document.getElementById(\'preview-txt-3b\').value || 0)">Add</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Result:</label>
                    <div class="gui-label" id="preview-lbl-3" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px; width: 100px;"></div>
                </div>'
            ],
            [
                'id' => 'gui4',
                'title' => 'CheckBox Toggle',
                'description' => 'Create a CheckBox that shows "Checked" or "Unchecked" in a Label based on its state.',
                'starter_code' => 'Dim chkAgree As CheckBox
Dim lblStatus As Label

chkAgree.Text = "I Agree"
chkAgree.Checked = False
lblStatus.Text = ""

\' CheckBox CheckedChanged Event
Sub chkAgree_CheckedChanged()
    \' Fix the error: check if the checkbox is checked
    If chkAgree.___ = True Then
        lblStatus.Text = "Checked"
    Else
        lblStatus.Text = "Unchecked"
    End If
End Sub',
                'expected_output' => 'Label: Checked',
                'solution_code' => 'Dim chkAgree As CheckBox
Dim lblStatus As Label

chkAgree.Text = "I Agree"
chkAgree.Checked = False
lblStatus.Text = ""

\' CheckBox CheckedChanged Event
Sub chkAgree_CheckedChanged()
    If chkAgree.Checked = True Then
        lblStatus.Text = "Checked"
    Else
        lblStatus.Text = "Unchecked"
    End If
End Sub',
                'hints' => '☑️ Think of a terms-and-conditions checkbox on a website — the page needs to know if you ticked it or not! A CheckBox has a <strong>.Checked</strong> property that is either <strong>True</strong> (ticked) or <strong>False</strong> (not ticked). Use that property in your If condition to check the box\'s state!',
                'validation_rules' => [
                    'required_keywords' => ['If', 'chkAgree.Checked', 'Then'],
                    'required_output' => 'Label: Checked'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Form1</div>
                    <div class="gui-checkbox">
                        <input type="checkbox" id="preview-chk-4" onclick="document.getElementById(\'preview-lbl-4\').innerText = this.checked ? \'Checked\' : \'Unchecked\'">
                        <label>I Agree</label>
                    </div>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Status:</label>
                    <div class="gui-label" id="preview-lbl-4" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;">Unchecked</div>
                </div>'
            ],
            [
                'id' => 'gui5',
                'title' => 'RadioButton Selection',
                'description' => 'Create two RadioButtons (Male/Female) and display the selected option in a Label.',
                'starter_code' => 'Dim rdoMale As RadioButton
Dim rdoFemale As RadioButton
Dim lblGender As Label
Dim btnSubmit As Button

rdoMale.Text = "Male"
rdoFemale.Text = "Female"
rdoMale.Checked = True
rdoFemale.Checked = False
lblGender.Text = ""

\' Button Click Event
Sub btnSubmit_Click()
    \' Fix the error: complete the condition for rdoFemale
    If rdoMale.Checked = True Then
        lblGender.Text = "Male"
    ElseIf ___ = True Then
        lblGender.Text = "Female"
    End If
End Sub',
                'expected_output' => 'Label: Male',
                'solution_code' => 'Dim rdoMale As RadioButton
Dim rdoFemale As RadioButton
Dim lblGender As Label
Dim btnSubmit As Button

rdoMale.Text = "Male"
rdoFemale.Text = "Female"
rdoMale.Checked = True
rdoFemale.Checked = False
lblGender.Text = ""

\' Button Click Event
Sub btnSubmit_Click()
    If rdoMale.Checked = True Then
        lblGender.Text = "Male"
    ElseIf rdoFemale.Checked = True Then
        lblGender.Text = "Female"
    End If
End Sub',
                'hints' => '🔘 Imagine a survey form asking "Male or Female" with radio buttons — only one can be selected at a time! Each RadioButton has a <strong>.Checked</strong> property. Check which one is selected using <strong>rdoMale.Checked</strong> and <strong>rdoFemale.Checked</strong> in your If/ElseIf statement.',
                'validation_rules' => [
                    'required_keywords' => ['If', 'rdoMale.Checked', 'rdoFemale.Checked'],
                    'required_output' => 'Label: Male'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Gender Selection</div>
                    <div class="gui-radio">
                        <input type="radio" name="gender5" id="rdoMale5" checked>
                        <label>Male</label>
                    </div>
                    <div class="gui-radio">
                        <input type="radio" name="gender5" id="rdoFemale5">
                        <label>Female</label>
                    </div>
                    <button class="gui-button" style="margin-top: 10px;" onclick="document.getElementById(\'preview-lbl-5\').innerText = document.getElementById(\'rdoMale5\').checked ? \'Male\' : \'Female\'">Submit</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Selected:</label>
                    <div class="gui-label" id="preview-lbl-5" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => 'gui6',
                'title' => 'ListBox Selection',
                'description' => 'Create a ListBox with items and display the selected item in a Label when button is clicked.',
                'starter_code' => 'Dim lstFruits As ListBox
Dim lblSelected As Label
Dim btnShow As Button

lstFruits.Items = "Apple,Banana,Orange"
lstFruits.SelectedItem = "Banana"
lblSelected.Text = ""

\' Button Click Event
Sub btnShow_Click()
    \' Fix the error: get the selected item from the ListBox
    lblSelected.Text = ___
End Sub',
                'expected_output' => 'Label: Banana',
                'solution_code' => 'Dim lstFruits As ListBox
Dim lblSelected As Label
Dim btnShow As Button

lstFruits.Items = "Apple,Banana,Orange"
lstFruits.SelectedItem = "Banana"
lblSelected.Text = ""

\' Button Click Event
Sub btnShow_Click()
    lblSelected.Text = lstFruits.SelectedItem
End Sub',
                'hints' => '🍎 Think of a fruit basket with a label showing which fruit you picked. A ListBox stores multiple items, and <strong>.SelectedItem</strong> tells you which one is currently highlighted. Set the label\'s text to <strong>lstFruits.SelectedItem</strong> to display the chosen fruit!',
                'validation_rules' => [
                    'required_keywords' => ['Sub', 'lstFruits.SelectedItem'],
                    'required_output' => 'Label: Banana'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Fruit Selector</div>
                    <label style="color: #000; font-size: 11px;">lstFruits (ListBox):</label>
                    <select id="preview-lst-6" style="width: 100px; padding: 5px; border: 1px solid #ccc;">
                        <option value="Apple">Apple</option>
                        <option value="Banana" selected>Banana</option>
                        <option value="Orange">Orange</option>
                    </select>
                    <button class="gui-button" style="margin-top: 10px;" onclick="var e = document.getElementById(\'preview-lst-6\'); document.getElementById(\'preview-lbl-6\').innerText = e.options[e.selectedIndex].text;">Show Selected</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Selected Fruit:</label>
                    <div class="gui-label" id="preview-lbl-6" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => 'gui7',
                'title' => 'ComboBox Selection',
                'description' => 'Read the selected item from a ComboBox and output it to a Label.',
                'starter_code' => 'Dim cmbColors As ComboBox
Dim lblChoice As Label
Dim btnSelect As Button

cmbColors.Items = "Red,Green,Blue"
cmbColors.SelectedItem = "Blue"
lblChoice.Text = ""

\' Button Click Event
Sub btnSelect_Click()
    \' Get the SelectedItem
    lblChoice.Text = cmbColors.___
End Sub',
                'expected_output' => 'Label: Blue',
                'solution_code' => 'Dim cmbColors As ComboBox
Dim lblChoice As Label
Dim btnSelect As Button

cmbColors.Items = "Red,Green,Blue"
cmbColors.SelectedItem = "Blue"
lblChoice.Text = ""

\' Button Click Event
Sub btnSelect_Click()
    lblChoice.Text = cmbColors.SelectedItem
End Sub',
                'hints' => '🎨 Imagine a dropdown menu at a restaurant — you pick your drink and the waiter notes it down. A ComboBox works the same way! Use the <strong>.SelectedItem</strong> property to read what the user chose from the dropdown list.',
                'validation_rules' => [
                    'required_keywords' => ['SelectedItem'],
                    'required_output' => 'Label: Blue'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Color Picker</div>
                    <select id="preview-cmb-7" style="width: 100%; padding: 5px; margin-bottom: 10px;">
                        <option>Red</option>
                        <option>Green</option>
                        <option selected>Blue</option>
                    </select>
                    <button class="gui-button" onclick="var e = document.getElementById(\'preview-cmb-7\'); document.getElementById(\'preview-lbl-7\').innerText = e.options[e.selectedIndex].text;">Select</button>
                    <div class="gui-label" id="preview-lbl-7" style="margin-top:10px; min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => 'gui8',
                'title' => 'Multiple CheckBoxes (Add-ons)',
                'description' => 'Calculate total price. Base price is 100. If Extra Cheese (20) and Bacon (30) are checked, add them to total.',
                'starter_code' => 'Dim chkCheese As CheckBox
Dim chkBacon As CheckBox
Dim lblTotal As Label
Dim btnCalc As Button

chkCheese.Checked = True
chkBacon.Checked = True

\' Button Click Event
Sub btnCalc_Click()
    Dim total As Integer = 100
    If chkCheese.Checked = True Then
        total = total + 20
    End If
    \' Add condition for Bacon (+30)
    If ___ Then
        total = total + 30
    End If
    lblTotal.Text = CStr(total)
End Sub',
                'expected_output' => 'Label: 150',
                'solution_code' => 'Dim chkCheese As CheckBox
Dim chkBacon As CheckBox
Dim lblTotal As Label
Dim btnCalc As Button

chkCheese.Checked = True
chkBacon.Checked = True

\' Button Click Event
Sub btnCalc_Click()
    Dim total As Integer = 100
    If chkCheese.Checked = True Then
        total = total + 20
    End If
    If chkBacon.Checked = True Then
        total = total + 30
    End If
    lblTotal.Text = CStr(total)
End Sub',
                'hints' => '🍔 You\'re building a burger order form! The base price is 100, and each topping adds extra. You already handled the cheese — now do the same for bacon! Check if <strong>chkBacon.Checked = True</strong> and add 30 to the total if it is.',
                'validation_rules' => [
                    'required_keywords' => ['chkBacon.Checked', 'If'],
                    'required_output' => 'Label: 150'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Burger Order</div>
                    <p style="margin: 0 0 5px 0; font-size: 12px;">Base Burger: 0</p>
                    <div class="gui-checkbox"><input type="checkbox" id="chkCheese8" checked> <label>Extra Cheese ()</label></div>
                    <div class="gui-checkbox"><input type="checkbox" id="chkBacon8" checked> <label>Bacon ()</label></div>
                    <button class="gui-button" style="margin-top: 10px;" onclick="var t=100; if(document.getElementById(\'chkCheese8\').checked) t+=20; if(document.getElementById(\'chkBacon8\').checked) t+=30; document.getElementById(\'preview-lbl-8\').innerText = t;">Calculate Total</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Total:</label>
                    <div class="gui-label" id="preview-lbl-8" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => 'gui9',
                'title' => 'Text Box Math',
                'description' => 'Two text boxes for Quantity and Price; clicking a button calculates Total = Quantity * Price.',
                'starter_code' => 'Dim txtQty As TextBox
Dim txtPrice As TextBox
Dim lblTotal As Label
Dim btnCalculate As Button

txtQty.Text = "5"
txtPrice.Text = "10"

\' Button Click Event
Sub btnCalculate_Click()
    Dim qty As Integer
    Dim price As Integer
    Dim total As Integer
    
    qty = CInt(txtQty.Text)
    price = CInt(txtPrice.Text)
    
    \' Fix the math operation
    total = ___
    
    lblTotal.Text = CStr(total)
End Sub',
                'expected_output' => 'Label: 50',
                'solution_code' => 'Dim txtQty As TextBox
Dim txtPrice As TextBox
Dim lblTotal As Label
Dim btnCalculate As Button

txtQty.Text = "5"
txtPrice.Text = "10"

\' Button Click Event
Sub btnCalculate_Click()
    Dim qty As Integer
    Dim price As Integer
    Dim total As Integer
    
    qty = CInt(txtQty.Text)
    price = CInt(txtPrice.Text)
    
    total = qty * price
    
    lblTotal.Text = CStr(total)
End Sub',
                'hints' => '🛒 You\'re building a shopping cart! To find the total cost, you multiply the quantity by the price — just like in real life. Use the <strong>*</strong> (asterisk) operator to multiply qty and price together.',
                'validation_rules' => [
                    'required_keywords' => ['*'],
                    'required_output' => 'Label: 50'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Order Total</div>
                    <label style="font-size: 11px;">Quantity:</label>
                    <input type="number" id="txtQty9" value="5" class="gui-textbox" style="margin-bottom: 5px; width: 60px;">
                    <label style="font-size: 11px;">Price:</label>
                    <input type="number" id="txtPrice9" value="10" class="gui-textbox" style="margin-bottom: 5px; width: 60px;">
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-9\').innerText = parseInt(document.getElementById(\'txtQty9\').value||0) * parseInt(document.getElementById(\'txtPrice9\').value||0)">Calculate</button>
                    <div class="gui-label" id="preview-lbl-9" style="margin-top:10px; min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => 'gui10',
                'title' => 'Login Simulator',
                'description' => 'A login form where Username must be "admin" and Password must be "1234". Show "Success" or "Failed" in a Label.',
                'starter_code' => 'Dim txtUser As TextBox
Dim txtPass As TextBox
Dim lblMsg As Label
Dim btnLogin As Button

txtUser.Text = "admin"
txtPass.Text = "1234"

Sub btnLogin_Click()
    \' Check both username and password
    If txtUser.Text = "admin" And ___ = "1234" Then
        lblMsg.Text = "Success"
    Else
        lblMsg.Text = "Failed"
    End If
End Sub',
                'expected_output' => 'Label: Success',
                'solution_code' => 'Dim txtUser As TextBox
Dim txtPass As TextBox
Dim lblMsg As Label
Dim btnLogin As Button

txtUser.Text = "admin"
txtPass.Text = "1234"

Sub btnLogin_Click()
    If txtUser.Text = "admin" And txtPass.Text = "1234" Then
        lblMsg.Text = "Success"
    Else
        lblMsg.Text = "Failed"
    End If
End Sub',
                'hints' => '🔐 Imagine a login screen: the system checks both your username <strong>AND</strong> your password. You\'ve got the username check done — now add the password check! Use <strong>txtPass.Text</strong> to access what was typed in the password field, and compare it to "1234".',
                'validation_rules' => [
                    'required_keywords' => ['txtPass.Text', 'And'],
                    'required_output' => 'Label: Success'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Login</div>
                    <input type="text" id="txtUser10" value="admin" class="gui-textbox" placeholder="Username" style="margin-bottom: 5px;">
                    <input type="password" id="txtPass10" value="1234" class="gui-textbox" placeholder="Password" style="margin-bottom: 5px;">
                    <button class="gui-button" onclick="var u=document.getElementById(\'txtUser10\').value, p=document.getElementById(\'txtPass10\').value; document.getElementById(\'preview-lbl-10\').innerText = (u===\'admin\' && p===\'1234\') ? \'Success\' : \'Failed\';">Login</button>
                    <div class="gui-label" id="preview-lbl-10" style="margin-top:10px; min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ]
        ]
    ],
    'arrays' => [
        'title' => 'Arrays & List Controls',
        'difficulty' => 'Intermediate',
        'description' => 'Learn to store multiple values in arrays and display them in ListBox and ComboBox controls',
        'problems' => [
            [
                'id' => 'arr1',
                'title' => 'Declare an Array',
                'description' => 'Declare an array named "Subjects" that contains "English", "Math", "Science", and "Programming". Print the first subject.',
                'starter_code' => 'Dim Subjects() As String = {___, ___, ___, ___}
\' Print the first item
Console.WriteLine(Subjects(___))',
                'expected_output' => 'English',
                'solution_code' => 'Dim Subjects() As String = {"English", "Math", "Science", "Programming"}
Console.WriteLine(Subjects(0))',
                'hints' => '📚 Imagine a row of lockers at school, numbered starting from <strong>0</strong>. The first locker is locker #0, the second is #1, and so on. Arrays work the same way! Fill in the items inside the curly braces with quoted strings, and access the first one using index <strong>0</strong>.',
                'validation_rules' => [
                    'required_variables' => ['Subjects'],
                    'required_output' => 'English'
                ]
            ],
            [
                'id' => 'arr2',
                'title' => 'Array to ListBox (For Loop)',
                'description' => 'Store fruit names in an array and use a For loop to add them to a ListBox.',
                'starter_code' => 'Dim lstFruits As ListBox
Dim Fruits() As String = {"Apple", "Banana", "Orange", "Mango"}

\' Fix the For loop syntax
For i = ___ To Fruits.Length - 1
    lstFruits.Items.Add(Fruits(___))
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstFruits As ListBox
Dim Fruits() As String = {"Apple", "Banana", "Orange", "Mango"}

For i As Integer = 0 To Fruits.Length - 1
    lstFruits.Items.Add(Fruits(i))
Next',
                'hints' => '🍌 Imagine you\'re a teacher reading names from a class list and writing each one on the whiteboard. The loop starts from <strong>0</strong> (the first student) and goes through the whole list. Use <strong>Fruits(i)</strong> to grab the current fruit and add it to the ListBox!',
                'validation_rules' => [
                    'required_keywords' => ['For', 'lstFruits.Items.Add']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Fruits</div>
                    <label style="color: #000; font-size: 11px;">lstFruits (ListBox):</label>
                    <select id="preview-lst-arr2" size="4" style="width: 100px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px;" onclick="var s=document.getElementById(\'preview-lst-arr2\'); s.innerHTML=\'\'; [\'Apple\',\'Banana\',\'Orange\',\'Mango\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => 'arr3',
                'title' => 'Array to ComboBox',
                'description' => 'Store programming languages in an array and add them to a ComboBox using a For Each loop.',
                'starter_code' => 'Dim cmbLangs As ComboBox
Dim Languages() As String = {"VB.NET", "Java", "Python", "C#"}

\' Fix the For Each loop
For Each Language As String ___ Languages
    cmbLangs.Items.Add(___)
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim cmbLangs As ComboBox
Dim Languages() As String = {"VB.NET", "Java", "Python", "C#"}

For Each Language As String In Languages
    cmbLangs.Items.Add(Language)
Next',
                'hints' => '🌍 Think of a tour guide who visits each city <strong>In</strong> a travel list. A <strong>For Each</strong> loop does exactly that — it goes through each item one by one. You need the keyword <strong>In</strong> to say "for each item IN this collection." Add the loop variable name to tell VB.NET what to add to the ComboBox!',
                'validation_rules' => [
                    'required_keywords' => ['For Each', 'In', 'cmbLangs.Items.Add']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Languages</div>
                    <label style="color: #000; font-size: 11px;">cmbLangs (ComboBox):</label>
                    <select id="preview-cmb-arr3" style="width: 150px; padding: 5px; border: 1px solid #ccc;"></select>
                    <br>
                    <button class="gui-button" style="margin-top: 10px;" onclick="var s=document.getElementById(\'preview-cmb-arr3\'); s.innerHTML=\'\'; [\'VB.NET\',\'Java\',\'Python\',\'C#\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => 'arr4',
                'title' => 'SelectedItem Property',
                'description' => 'Given a ListBox populated with Fruits, simulate selecting the third item ("Orange") and display it in a label.',
                'starter_code' => 'Dim lstFruits As ListBox
Dim lblSelected As Label
lstFruits.Items = "Apple,Banana,Orange,Mango"

\' Set the selected index to 2 (which is Orange)
lstFruits.SelectedIndex = 2

\' Fix the error: get the selected item
lblSelected.Text = lstFruits.___',
                'expected_output' => 'Label: Orange',
                'solution_code' => 'Dim lstFruits As ListBox
Dim lblSelected As Label
lstFruits.Items = "Apple,Banana,Orange,Mango"

lstFruits.SelectedIndex = 2

lblSelected.Text = lstFruits.SelectedItem',
                'hints' => '👆 Imagine a vending machine with items lined up — when you select one, the screen shows what you picked! In VB.NET, the <strong>.SelectedItem</strong> property gives you the currently highlighted item from a ListBox. Use it to set the label\'s text!',
                'validation_rules' => [
                    'required_keywords' => ['SelectedItem']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Fruit Selector</div>
                    <label style="color: #000; font-size: 11px;">lstFruits (ListBox):</label>
                    <select id="preview-lst-arr4" size="4" style="width: 100px; padding: 5px; border: 1px solid #ccc;">
                        <option value="Apple">Apple</option>
                        <option value="Banana">Banana</option>
                        <option value="Orange" selected>Orange</option>
                        <option value="Mango">Mango</option>
                    </select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="document.getElementById(\'preview-lbl-arr4\').innerText = document.getElementById(\'preview-lst-arr4\').value;">Get Selected</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblSelected:</label>
                    <div class="gui-label" id="preview-lbl-arr4" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => 'arr5',
                'title' => 'Days of the Week',
                'description' => 'Declare an array of Days from Monday to Friday, loop through it and add to a ListBox.',
                'starter_code' => 'Dim lstDays As ListBox
Dim Days() As String = {
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday"
}

\' Loop through the Days array and add to ListBox
___',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstDays As ListBox
Dim Days() As String = {"Monday", "Tuesday", "Wednesday", "Thursday", "Friday"}

For Each Day As String In Days
    lstDays.Items.Add(Day)
Next',
                'hints' => '📅 You\'re a secretary adding each day of the work week to a schedule board. Use a <strong>For Each</strong> loop to go through each Day in the Days array, and <strong>lstDays.Items.Add(Day)</strong> to put it on the board. You\'ve got this!',
                'validation_rules' => [
                    'required_keywords' => ['lstDays.Items.Add']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Days</div>
                    <label style="color: #000; font-size: 11px;">lstDays (ListBox):</label>
                    <select id="preview-lst-arr5" size="5" style="width: 100px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-arr5\'); s.innerHTML=\'\'; [\'Monday\',\'Tuesday\',\'Wednesday\',\'Thursday\',\'Friday\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ]
        ]
    ],
    '1d_arrays' => [
        'title' => 'One-Dimensional Arrays',
        'difficulty' => 'Intermediate',
        'description' => 'Learn to declare, initialize, and process single-sequence collections of data.',
        'problems' => [
            [
                'id' => '1d_arr1',
                'title' => 'Student Scores',
                'description' => 'Declare an integer array of Scores {85, 90, 78, 95, 88} and use a For Each loop to print each score.',
                'starter_code' => 'Dim lstScores As ListBox
Dim Scores() As Integer = {___, ___, ___, ___, ___}

\' Loop through the scores and add each to lstScores
For Each Score As Integer ___ Scores
    lstScores.Items.Add(Score)
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstScores As ListBox
Dim Scores() As Integer = {85, 90, 78, 95, 88}

For Each Score As Integer In Scores
    lstScores.Items.Add(Score)
Next',
                'hints' => '🏃 You\'re a coach recording your students\' test scores. Fill in the blanks with the five scores: 85, 90, 78, 95, 88. Then use the keyword <strong>In</strong> to tell the For Each loop to go through each score in the array. You\'re doing great — almost there!',
                'validation_rules' => [
                    'required_keywords' => ['For Each', 'In', 'lstScores.Items.Add']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Student Scores</div>
                    <label style="color: #000; font-size: 11px;">lstScores (ListBox):</label>
                    <select id="preview-lst-1d1" size="5" style="width: 100px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-1d1\'); s.innerHTML=\'\'; [\'85\',\'90\',\'78\',\'95\',\'88\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => '1d_arr2',
                'title' => 'Calculate Total Score',
                'description' => 'Calculate the sum of the array {85, 90, 78, 95, 88} and display it in a label.',
                'starter_code' => 'Dim lblTotal As Label
Dim Scores() As Integer = {85, 90, 78, 95, 88}
Dim Total As Integer = 0

For Each Score As Integer In Scores
    \' Add the current score to Total
    ___ += Score
Next

lblTotal.Text = "Total = " & ___',
                'expected_output' => 'Label: Total = 436',
                'solution_code' => 'Dim lblTotal As Label
Dim Scores() As Integer = {85, 90, 78, 95, 88}
Dim Total As Integer = 0

For Each Score As Integer In Scores
    Total += Score
Next

lblTotal.Text = "Total = " & Total',
                'hints' => '💰 Imagine you\'re a cashier counting money from multiple envelopes. Each time you open one, you add the amount to your running total. In code, <strong>Total += Score</strong> is shorthand for "add this Score to the Total." Use the same pattern, and then display the final Total in the label!',
                'validation_rules' => [
                    'required_keywords' => ['Total += Score']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Sum Calculator</div>
                    <p style="color: #666; font-size: 11px; margin-bottom: 5px;">Scores: {85, 90, 78, 95, 88}</p>
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-1d2\').innerText = \'Total = 436\';">Calculate</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblTotal:</label>
                    <div class="gui-label" id="preview-lbl-1d2" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => '1d_arr3',
                'title' => 'Search for a Name',
                'description' => 'Given an array of students, write an If statement inside the loop to display "Student Found!" in a label when "Maria" is found.',
                'starter_code' => 'Dim lblStatus As Label
Dim Students() As String = {"John", "Maria", "Peter", "Anna"}

For Each Student As String In Students
    \' Fix the If statement condition
    If ___ = "Maria" Then
        lblStatus.Text = "Student Found!"
    End If
Next',
                'expected_output' => 'Label: Student Found!',
                'solution_code' => 'Dim lblStatus As Label
Dim Students() As String = {"John", "Maria", "Peter", "Anna"}

For Each Student As String In Students
    If Student = "Maria" Then
        lblStatus.Text = "Student Found!"
    End If
Next',
                'hints' => '🔍 Imagine you\'re a teacher checking attendance by calling out each name. When you hear "Maria," you mark her as found! In the loop, compare the current <strong>Student</strong> variable to the name "Maria" using an If statement. Replace the blank with the loop variable!',
                'validation_rules' => [
                    'required_keywords' => ['If', 'Then', 'End If']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Student Search</div>
                    <p style="color: #666; font-size: 11px; margin-bottom: 5px;">Searching for: "Maria"</p>
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-1d3\').innerText = \'Student Found!\';">Search Array</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblStatus:</label>
                    <div class="gui-label" id="preview-lbl-1d3" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => '1d_arr4',
                'title' => 'Modify Array Elements',
                'description' => 'Change the second element of the Fruits array to "Mango", then display the new value in a label.',
                'starter_code' => 'Dim lblFruit As Label
Dim Fruits() As String = {"Apple", "Banana", "Orange"}

\' Change "Banana" (index 1) to "Mango"
Fruits(___) = "Mango"

lblFruit.Text = Fruits(1)',
                'expected_output' => 'Label: Mango',
                'solution_code' => 'Dim lblFruit As Label
Dim Fruits() As String = {"Apple", "Banana", "Orange"}

Fruits(1) = "Mango"

lblFruit.Text = Fruits(1)',
                'hints' => '🍎 Think of replacing a student\'s answer on a test. The second answer (index <strong>1</strong>) was wrong, so you erase it and write the correct one. Remember, arrays start counting at <strong>0</strong>, so the second element is at index 1!',
                'validation_rules' => [
                    'required_keywords' => ['Fruits(1)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Modify Array</div>
                    <p style="color: #666; font-size: 11px; margin-bottom: 5px;">Index 1 = ?</p>
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-1d4\').innerText = \'Mango\';">Modify & Get Index 1</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblFruit:</label>
                    <div class="gui-label" id="preview-lbl-1d4" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => '1d_arr5',
                'title' => 'Find the Largest Value',
                'description' => 'Use a For loop to find the highest score in the array and display it.',
                'starter_code' => 'Dim lblMax As Label
Dim Scores() As Integer = {78, 95, 88, 91, 84}
Dim Highest As Integer = Scores(0)

\' Start the loop from index 1 to the end of the array
For i As Integer = 1 To 4
    If Scores(i) ___ Highest Then
        Highest = Scores(i)
    End If
Next

lblMax.Text = Highest',
                'expected_output' => 'Label: 95',
                'solution_code' => 'Dim lblMax As Label
Dim Scores() As Integer = {78, 95, 88, 91, 84}
Dim Highest As Integer = Scores(0)

For i As Integer = 1 To 4
    If Scores(i) > Highest Then
        Highest = Scores(i)
    End If
Next

lblMax.Text = Highest',
                'hints' => '🏆 Imagine you\'re judging a talent show and looking for the highest score. You start by assuming the first contestant\'s score is the best. Then for each new score, you ask: "Is this one <strong>greater than</strong> the current highest?" Use the <strong>></strong> operator to make that comparison!',
                'validation_rules' => [
                    'required_keywords' => ['Highest', 'If', 'Then']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Highest Score Finder</div>
                    <p style="color: #666; font-size: 11px; margin-bottom: 5px;">Scores: {78, 95, 88, 91, 84}</p>
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-1d5\').innerText = \'95\';">Find Max</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblMax:</label>
                    <div class="gui-label" id="preview-lbl-1d5" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ]
        ]
    ],
    '2d_arrays' => [
        'title' => 'Two-Dimensional Arrays',
        'difficulty' => 'Advanced',
        'description' => 'Learn to work with tabular data using matrices (rows and columns) and nested loops.',
        'problems' => [
            [
                'id' => '2d_arr1',
                'title' => 'Student Grades',
                'description' => 'Declare a 3x3 2D array of Grades and use nested For loops to add them to a ListBox.',
                'starter_code' => 'Dim lstGrades As ListBox
Dim Grades(,) As Integer = {
    {90, 85, 88},
    {78, 92, 80},
    {95, 89, 91}
}

\' Use nested loops to process rows and columns
For i As Integer = ___ To 2
    For j As Integer = ___ To 2
        lstGrades.Items.Add(Grades(i, j))
    Next
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstGrades As ListBox
Dim Grades(,) As Integer = {
    {90, 85, 88},
    {78, 92, 80},
    {95, 89, 91}
}

For i As Integer = 0 To 2
    For j As Integer = 0 To 2
        lstGrades.Items.Add(Grades(i, j))
    Next
Next',
                'hints' => '📊 Imagine a spreadsheet with 3 rows and 3 columns of grades. To visit every cell, you need two loops: one for rows and one for columns. Since there are 3 of each (indexed 0, 1, 2), both loops go from <strong>0 To 2</strong>. Fill in the starting index!',
                'validation_rules' => [
                    'required_keywords' => ['For', 'lstGrades.Items.Add']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Student Grades</div>
                    <label style="color: #000; font-size: 11px;">lstGrades (ListBox):</label>
                    <select id="preview-lst-2d1" size="9" style="width: 100px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-2d1\'); s.innerHTML=\'\'; [90,85,88,78,92,80,95,89,91].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => '2d_arr2',
                'title' => 'Multiplication Table',
                'description' => 'Generate a 3x3 multiplication table and format each row into a string to display in a ListBox.',
                'starter_code' => 'Dim lstTable As ListBox
Dim Table(2, 2) As Integer

\' Generate the table
For i As Integer = 0 To 2
    For j As Integer = 0 To 2
        Table(i, j) = (i + 1) * (j + 1)
    Next
Next

\' Format and display the table
For i As Integer = 0 To 2
    Dim Row As String = ""
    For j As Integer = 0 To 2
        \' Append to the Row string with a space
        Row &= Table(___, ___) & " "
    Next
    lstTable.Items.Add(Row)
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstTable As ListBox
Dim Table(2, 2) As Integer

For i As Integer = 0 To 2
    For j As Integer = 0 To 2
        Table(i, j) = (i + 1) * (j + 1)
    Next
Next

For i As Integer = 0 To 2
    Dim Row As String = ""
    For j As Integer = 0 To 2
        Row &= Table(i, j) & " "
    Next
    lstTable.Items.Add(Row)
Next',
                'hints' => '📝 Imagine reading a grid of numbers row by row and writing each value down. To get the value at a specific row and column, you use <strong>Table(i, j)</strong> where <strong>i</strong> is the row and <strong>j</strong> is the column. Replace the blanks with these loop variables!',
                'validation_rules' => [
                    'required_keywords' => ['Table(i, j)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Multiplication Table</div>
                    <label style="color: #000; font-size: 11px;">lstTable (ListBox):</label>
                    <select id="preview-lst-2d2" size="3" style="width: 150px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-2d2\'); s.innerHTML=\'\'; [\'1 2 3 \', \'2 4 6 \', \'3 6 9 \'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => '2d_arr3',
                'title' => 'Employee Salary Table',
                'description' => 'Extract ranges from a Salary table where column 0 is the minimum and column 1 is the maximum salary.',
                'starter_code' => 'Dim lstSalary As ListBox
Dim Salary(,) As Integer = {
    {15000, 17000},
    {18000, 20000},
    {22000, 25000}
}

For i As Integer = 0 To 2
    \' Complete the string concatenation
    Dim entry As String = "Employee " & (i + 1) & ": " & Salary(i, ___) & " - " & Salary(i, ___)
    lstSalary.Items.Add(entry)
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstSalary As ListBox
Dim Salary(,) As Integer = {
    {15000, 17000},
    {18000, 20000},
    {22000, 25000}
}

For i As Integer = 0 To 2
    Dim entry As String = "Employee " & (i + 1) & ": " & Salary(i, 0) & " - " & Salary(i, 1)
    lstSalary.Items.Add(entry)
Next',
                'hints' => '💼 Think of an employee table where each row has two columns: minimum salary (column <strong>0</strong>) and maximum salary (column <strong>1</strong>). Use <strong>Salary(i, 0)</strong> for the minimum and <strong>Salary(i, 1)</strong> for the maximum. Fill in the column indexes!',
                'validation_rules' => [
                    'required_keywords' => ['Salary(i, 0)', 'Salary(i, 1)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Employee Salary</div>
                    <label style="color: #000; font-size: 11px;">lstSalary (ListBox):</label>
                    <select id="preview-lst-2d3" size="3" style="width: 200px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-2d3\'); s.innerHTML=\'\'; [\'Employee 1: 15000 - 17000\',\'Employee 2: 18000 - 20000\',\'Employee 3: 22000 - 25000\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => '2d_arr4',
                'title' => 'Total of All Elements',
                'description' => 'Calculate the sum of all elements in a 3x3 matrix and display it in a label.',
                'starter_code' => 'Dim lblTotal As Label
Dim Scores(,) As Integer = {
    {85, 90, 88},
    {78, 92, 81},
    {95, 89, 87}
}
Dim Total As Integer = 0

\' Fix the nested loops
For i As Integer = 0 To 2
    For j As Integer = 0 To ___
        Total += Scores(i, j)
    Next
Next

lblTotal.Text = "Total = " & Total',
                'expected_output' => 'Label: Total = 785',
                'solution_code' => 'Dim lblTotal As Label
Dim Scores(,) As Integer = {
    {85, 90, 88},
    {78, 92, 81},
    {95, 89, 87}
}
Dim Total As Integer = 0

For i As Integer = 0 To 2
    For j As Integer = 0 To 2
        Total += Scores(i, j)
    Next
Next

lblTotal.Text = "Total = " & Total',
                'hints' => '🧮 Think of adding up every number on a 3×3 bingo card. You visit each row and each column, adding the value to a running total. Since it\'s a 3×3 grid, both the row loop and the column loop go from 0 To <strong>2</strong>. Fill in the upper bound!',
                'validation_rules' => [
                    'required_keywords' => ['Total += Scores(i, j)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Matrix Sum</div>
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-2d4\').innerText = \'Total = 785\';">Calculate Sum</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblTotal:</label>
                    <div class="gui-label" id="preview-lbl-2d4" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ],
            [
                'id' => '2d_arr5',
                'title' => 'Highest Value in Matrix',
                'description' => 'Find the highest value in a 2D array and display it.',
                'starter_code' => 'Dim lblHighest As Label
Dim Scores(,) As Integer = {
    {85, 90, 88},
    {78, 92, 81},
    {95, 89, 87}
}
Dim Highest As Integer = Scores(0, 0)

For i As Integer = 0 To 2
    For j As Integer = 0 To 2
        \' Compare the current element to the highest found so far
        If Scores(i, j) ___ Highest Then
            Highest = Scores(i, j)
        End If
    Next
Next

lblHighest.Text = Highest',
                'expected_output' => 'Label: 95',
                'solution_code' => 'Dim lblHighest As Label
Dim Scores(,) As Integer = {
    {85, 90, 88},
    {78, 92, 81},
    {95, 89, 87}
}
Dim Highest As Integer = Scores(0, 0)

For i As Integer = 0 To 2
    For j As Integer = 0 To 2
        If Scores(i, j) > Highest Then
            Highest = Scores(i, j)
        End If
    Next
Next

lblHighest.Text = Highest',
                'hints' => '🥇 Imagine you\'re searching for the best score on a test with 9 questions arranged in a grid. Start by assuming the first one is the best, then compare each cell. If the current value is <strong>greater than</strong> the highest so far, update it! Use the <strong>></strong> operator.',
                'validation_rules' => [
                    'required_keywords' => ['If', 'Then', 'Highest = Scores(i, j)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Max Value</div>
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-2d5\').innerText = \'95\';">Find Highest</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblHighest:</label>
                    <div class="gui-label" id="preview-lbl-2d5" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ]
        ]
    ],
    'dynamic_arrays' => [
        'title' => 'Static vs Dynamic Arrays',
        'difficulty' => 'Intermediate',
        'description' => 'Learn the difference between fixed-size static arrays and resizable dynamic arrays using ReDim and ReDim Preserve.',
        'problems' => [
            [
                'id' => 'dyn_arr1',
                'title' => 'Static Array',
                'description' => 'Declare a static array of Colors with a fixed size of 3 elements (index 0 to 2) and assign values to it.',
                'starter_code' => 'Dim lstColors As ListBox
\' Declare a static array with highest index 2
Dim Colors(___) As String

Colors(0) = "Red"
Colors(1) = "Blue"
Colors(2) = "Green"

For Each Color As String In Colors
    lstColors.Items.Add(Color)
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstColors As ListBox
Dim Colors(2) As String

Colors(0) = "Red"
Colors(1) = "Blue"
Colors(2) = "Green"

For Each Color As String In Colors
    lstColors.Items.Add(Color)
Next',
                'hints' => '🧱 Imagine buying a bookshelf with exactly 3 shelves — no more, no less. That\'s a <strong>static array</strong>! You declare its size upfront by putting the highest index (<strong>2</strong>) inside the parentheses. Since indexes start at 0, index 2 means 3 slots total.',
                'validation_rules' => [
                    'required_keywords' => ['Dim Colors(2) As String']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Static Array</div>
                    <label style="color: #000; font-size: 11px;">lstColors (ListBox):</label>
                    <select id="preview-lst-dyn1" size="3" style="width: 100px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-dyn1\'); s.innerHTML=\'\'; [\'Red\',\'Blue\',\'Green\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => 'dyn_arr2',
                'title' => 'Dynamic Array (ReDim)',
                'description' => 'Declare a dynamic array and allocate memory for 3 elements using ReDim.',
                'starter_code' => 'Dim lstColors As ListBox
\' Declare a dynamic array (empty parentheses)
Dim Colors() As String

\' Allocate memory for 3 elements (index 0 to 2)
___ Colors(2)

Colors(0) = "Red"
Colors(1) = "Blue"
Colors(2) = "Green"

For Each Color As String In Colors
    lstColors.Items.Add(Color)
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstColors As ListBox
Dim Colors() As String

ReDim Colors(2)

Colors(0) = "Red"
Colors(1) = "Blue"
Colors(2) = "Green"

For Each Color As String In Colors
    lstColors.Items.Add(Color)
Next',
                'hints' => '📦 Imagine you have an empty moving box and you need to decide how much to put in it later. A <strong>dynamic array</strong> starts empty, and you use <strong>ReDim</strong> to allocate space when you\'re ready. Think of ReDim as expanding or shrinking the box. Use it before assigning values!',
                'validation_rules' => [
                    'required_keywords' => ['ReDim', 'Colors(2)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Dynamic Array</div>
                    <label style="color: #000; font-size: 11px;">lstColors (ListBox):</label>
                    <select id="preview-lst-dyn2" size="3" style="width: 100px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-dyn2\'); s.innerHTML=\'\'; [\'Red\',\'Blue\',\'Green\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => 'dyn_arr3',
                'title' => 'ReDim Preserve',
                'description' => 'Resize an existing dynamic array to hold 5 elements (up to index 4) without losing the existing colors.',
                'starter_code' => 'Dim lstColors As ListBox
Dim Colors() As String

ReDim Colors(2)
Colors(0) = "Red"
Colors(1) = "Blue"
Colors(2) = "Green"

\' Resize the array while preserving the existing data
___ ___ Colors(4)

Colors(3) = "Yellow"
Colors(4) = "Black"

For Each Color As String In Colors
    lstColors.Items.Add(Color)
Next',
                'expected_output' => 'Label: Done',
                'solution_code' => 'Dim lstColors As ListBox
Dim Colors() As String

ReDim Colors(2)
Colors(0) = "Red"
Colors(1) = "Blue"
Colors(2) = "Green"

ReDim Preserve Colors(4)

Colors(3) = "Yellow"
Colors(4) = "Black"

For Each Color As String In Colors
    lstColors.Items.Add(Color)
Next',
                'hints' => '📦➕ Imagine you packed 3 books in a box and now need room for 2 more. If you just get a new box, you lose the old books! <strong>ReDim Preserve</strong> is like expanding the box while keeping everything inside. Use both keywords together to resize without losing data!',
                'validation_rules' => [
                    'required_keywords' => ['ReDim Preserve', 'Colors(4)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Preserving Data</div>
                    <label style="color: #000; font-size: 11px;">lstColors (ListBox):</label>
                    <select id="preview-lst-dyn3" size="5" style="width: 100px; padding: 5px; border: 1px solid #ccc;"></select>
                    <button class="gui-button" style="margin-top: 10px; display:block;" onclick="var s=document.getElementById(\'preview-lst-dyn3\'); s.innerHTML=\'\'; [\'Red\',\'Blue\',\'Green\', \'Yellow\', \'Black\'].forEach(f=>s.innerHTML+=\'<option>\'+f+\'</option>\');">Run Code</button>
                </div>'
            ],
            [
                'id' => 'dyn_arr4',
                'title' => 'Data Loss without Preserve',
                'description' => 'What happens if you use ReDim without Preserve? Simulate this by replacing Preserve with ReDim only.',
                'starter_code' => 'Dim lblOutput As Label
Dim Numbers() As Integer

ReDim Numbers(2)
Numbers(0) = 10
Numbers(1) = 20
Numbers(2) = 30

\' Resize WITHOUT Preserve to 5 elements (index 5)
___ Numbers(5)

\' Print the first element, which has been reset!
lblOutput.Text = Numbers(0)',
                'expected_output' => 'Label: 0',
                'solution_code' => 'Dim lblOutput As Label
Dim Numbers() As Integer

ReDim Numbers(2)
Numbers(0) = 10
Numbers(1) = 20
Numbers(2) = 30

ReDim Numbers(5)

lblOutput.Text = Numbers(0)',
                'hints' => '⚠️ Fill in the blank with <strong>ReDim</strong> to resize the array to 5 elements without Preserve. Notice how omitting Preserve resets all existing elements back to 0!',
                'validation_rules' => [
                    'required_keywords' => ['ReDim Numbers(5)']
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Data Loss Demo</div>
                    <button class="gui-button" onclick="document.getElementById(\'preview-lbl-dyn4\').innerText = \'0\';">Run Code</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblOutput (Index 0 is erased):</label>
                    <div class="gui-label" id="preview-lbl-dyn4" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
                </div>'
            ]
        ]
    ]
];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Basic sanitization and validation for incoming POST fields
    $action = $_POST['action'];

    if ($action === 'execute_problem') {
        $topic = isset($_POST['topic']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['topic']) : '';
        $problem_id = isset($_POST['problem_id']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['problem_id']) : '';
        $code = isset($_POST['code']) ? (string) $_POST['code'] : '';

        // Basic input validation
        if ($topic === '' || $problem_id === '') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'output' => '', 'expected' => '', 'message' => 'Missing topic or problem id']);
            exit;
        }

        if (strlen($code) > 20000) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'output' => '', 'expected' => '', 'message' => 'Code too long']);
            exit;
        }

        try {
            $result = executeProblemCode($code, $topics, $topic, $problem_id);
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'output' => '', 'expected' => '', 'message' => 'Execution error: ' . $e->getMessage()]);
            exit;
        }

    } elseif ($action === 'execute_gui_event') {
        $code = isset($_POST['code']) ? (string) $_POST['code'] : '';
        $event = isset($_POST['event']) ? (string) $_POST['event'] : '';
        $stateJson = isset($_POST['state']) ? (string) $_POST['state'] : '{}';
        $guiState = json_decode($stateJson, true);

        try {
            // Modify code to run only the specific event
            // Remove any global XYZ_Click() calls
            $modifiedCode = preg_replace('/^[a-zA-Z_]\w*_Click\s*\(\s*\)/m', '', $code);
            // Add the target event call
            $modifiedCode .= "\n" . $event . "()";

            // Execute with injected state
            $output = executeSimulation($modifiedCode, $guiState);

            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'output' => $output]);
        } catch (Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;

    } elseif ($action === 'validate_code') {
        $topic = isset($_POST['topic']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['topic']) : '';
        $problem_id = isset($_POST['problem_id']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['problem_id']) : '';
        $code = isset($_POST['code']) ? (string) $_POST['code'] : '';

        $validation = validateCodeStructure($code, $topics, $topic, $problem_id);
        header('Content-Type: application/json');
        echo json_encode($validation);
        exit;

    } elseif ($action === 'save_code') {
        $problem_id = isset($_POST['problem_id']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['problem_id']) : '';
        $code = isset($_POST['code']) ? (string) $_POST['code'] : '';
        $tab_switches = isset($_POST['tab_switches']) ? (int) $_POST['tab_switches'] : 0;
        header('Content-Type: application/json');

        if ($problem_id === '') {
            echo json_encode(['ok' => false, 'message' => 'Missing problem_id']);
            exit;
        }

        try {
            if (isset($conn)) {
                $ins = $conn->prepare('INSERT INTO vbnet_simulations (student_id, problem_id, code, tab_switches) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE code = VALUES(code), tab_switches = VALUES(tab_switches)');
                if ($ins) {
                    $ins->bind_param('issi', $student_id, $problem_id, $code, $tab_switches);
                    $ok = $ins->execute();
                    $ins->close();

                    // Delete temporary active attempt record
                    $delAtt = $conn->prepare('DELETE FROM vbnet_simulation_attempts WHERE student_id = ? AND problem_id = ?');
                    if ($delAtt) {
                        $delAtt->bind_param('is', $student_id, $problem_id);
                        $delAtt->execute();
                        $delAtt->close();
                    }

                    echo json_encode(['ok' => $ok]);
                    exit;
                }
            }
            echo json_encode(['ok' => false, 'message' => 'Database unavailable']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'message' => 'Save failed: ' . $e->getMessage()]);
            exit;
        }
    } elseif ($action === 'get_teacher_submissions') {
        header('Content-Type: application/json');
        if (!$is_teacher) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $problem_id = isset($_POST['problem_id']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['problem_id']) : '';
        if ($problem_id === '') {
            echo json_encode(['success' => false, 'message' => 'Missing problem_id']);
            exit;
        }

        try {
            if (isset($conn)) {
                $q = $conn->prepare('
                    SELECT u.fullname, u.grade_section, sim.code, sim.updated_at, sim.tab_switches
                    FROM vbnet_simulations sim
                    JOIN users u ON sim.student_id = u.id
                    WHERE sim.problem_id = ?
                      AND EXISTS (
                          SELECT 1 FROM enrollments e
                          JOIN courses c ON c.id = e.course_id
                          WHERE e.student_id = sim.student_id AND c.teacher_id = ?
                      )
                    ORDER BY sim.updated_at DESC
                ');
                if ($q) {
                    $q->bind_param('si', $problem_id, $user_id);
                    $q->execute();
                    $res = $q->get_result();
                    $submissions = [];
                    while ($row = $res->fetch_assoc()) {
                        $submissions[] = [
                            'fullname' => $row['fullname'],
                            'grade_section' => $row['grade_section'],
                            'code' => $row['code'],
                            'submitted_at' => date('M d, Y h:i A', strtotime($row['updated_at'])),
                            'tab_switches' => (int) $row['tab_switches']
                        ];
                    }
                    $q->close();
                    echo json_encode(['success' => true, 'submissions' => $submissions]);
                    exit;
                }
            }
            echo json_encode(['success' => false, 'message' => 'Database unavailable']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    } elseif ($action === 'reset_code') {
        $problem_id = isset($_POST['problem_id']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['problem_id']) : '';
        header('Content-Type: application/json');

        if ($problem_id === '') {
            echo json_encode(['ok' => false, 'message' => 'Missing problem_id']);
            exit;
        }

        try {
            if (isset($conn)) {
                $del = $conn->prepare('DELETE FROM vbnet_simulations WHERE student_id = ? AND problem_id = ?');
                if ($del) {
                    $del->bind_param('is', $student_id, $problem_id);
                    $ok = $del->execute();
                    $del->close();

                    // Also delete temporary active attempt record
                    $delAtt = $conn->prepare('DELETE FROM vbnet_simulation_attempts WHERE student_id = ? AND problem_id = ?');
                    if ($delAtt) {
                        $delAtt->bind_param('is', $student_id, $problem_id);
                        $delAtt->execute();
                        $delAtt->close();
                    }

                    echo json_encode(['ok' => $ok]);
                    exit;
                }
            }
            echo json_encode(['ok' => false, 'message' => 'Database unavailable']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'message' => 'Reset failed: ' . $e->getMessage()]);
            exit;
        }
    } elseif ($action === 'update_attempt') {
        $problem_id = isset($_POST['problem_id']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['problem_id']) : '';
        $tab_switches = isset($_POST['tab_switches']) ? (int) $_POST['tab_switches'] : 0;
        header('Content-Type: application/json');

        if ($problem_id === '') {
            echo json_encode(['ok' => false, 'message' => 'Missing problem_id']);
            exit;
        }

        try {
            if (isset($conn)) {
                $stmt = $conn->prepare("INSERT INTO vbnet_simulation_attempts (student_id, problem_id, tab_switches) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tab_switches = VALUES(tab_switches)");
                if ($stmt) {
                    $stmt->bind_param("isi", $student_id, $problem_id, $tab_switches);
                    $ok = $stmt->execute();
                    $stmt->close();
                    echo json_encode(['ok' => $ok]);
                    exit;
                }
            }
            echo json_encode(['ok' => false, 'message' => 'Database unavailable']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
}

/**
 * Automatically appends the required event trigger for GUI simulation problems
 * so the student does not have to write or see top-level execution calls.
 */
function appendGuiEventSimulationIfMissing($code, $problemId)
{
    $simMap = [
        'gui1' => 'btnSubmit_Click()',
        'gui2' => 'btnCopy_Click()',
        'gui3' => 'btnAdd_Click()',
        'gui4' => "chkAgree.Checked = True\nchkAgree_CheckedChanged()",
        'gui5' => 'btnSubmit_Click()',
        'gui6' => 'btnShow_Click()',
        'gui7' => 'btnSelect_Click()',
        'gui8' => 'btnCalc_Click()',
        'gui9' => 'btnCalculate_Click()',
        'gui10' => 'btnLogin_Click()',
    ];

    if (isset($simMap[$problemId])) {
        $simCode = $simMap[$problemId];
        $normalizedCode = str_replace("\r\n", "\n", $code);

        $lines = explode("\n", $normalizedCode);
        $hasSimCall = false;

        $targetCall = explode("\n", $simCode);
        $lastCallLine = trim(end($targetCall));
        $callNameOnly = preg_replace('/\s*\(\s*\)/', '', $lastCallLine);

        foreach ($lines as $line) {
            $trimmedLine = trim($line);
            if (
                stripos($trimmedLine, $callNameOnly) !== false
                && !preg_match('/^\s*\'/i', $trimmedLine)
                && !preg_match('/^\s*(Private\s+|Public\s+)?Sub\s+/i', $trimmedLine)
            ) {
                $hasSimCall = true;
                break;
            }
        }

        if (!$hasSimCall) {
            $code = rtrim($code) . "\n\n" . $simCode;
        }
    }
    return $code;
}

/**
 * Execute VB.NET code and validate correctness using AI checker.
 * The AI is the primary judge of whether the code correctly solves the problem
 * based on its description, expected output, and validation rules.
 */
function executeProblemCode($code, $topics, $topicKey, $problemId)
{
    // Find the problem
    if (!isset($topics[$topicKey])) {
        return ['success' => false, 'output' => '', 'expected' => '', 'message' => 'Topic not found'];
    }

    $problems = $topics[$topicKey]['problems'];
    $problem = null;
    foreach ($problems as $p) {
        if ($p['id'] === $problemId) {
            $problem = $p;
            break;
        }
    }

    if (!$problem) {
        return ['success' => false, 'output' => '', 'expected' => '', 'message' => 'Problem not found'];
    }

    $expectedOutput = $problem['expected_output'] ?? '';

    try {
        // ── Step 1: Validate code structure (keywords, variables, conditions) ──
        // Quick local check for required syntax elements before calling AI.
        $validation = validateCodeAgainstRules($code, $problem);
        if (!$validation['success']) {
            return [
                'success' => false,
                'output' => '',
                'expected' => $expectedOutput,
                'message' => $validation['message']
            ];
        }

        // Also check if they are trying to cheat by hardcoding the output
        $bypassCheck = checkHardcodedBypass($code, $problem);
        if (!$bypassCheck['success']) {
            return [
                'success' => false,
                'output' => '',
                'expected' => $expectedOutput,
                'message' => $bypassCheck['message']
            ];
        }

        // ── Step 2: Execute the code through the simulation engine ──
        // This catches syntax errors, undeclared variables, type mismatches, etc.
        $code = appendGuiEventSimulationIfMissing($code, $problemId);
        $output = executeSimulation($code);
        $cleanOutput = cleanOutputForComparison($output);

        // ── Step 3: Auto-pass for "Label: Done" problems ──
        // These are array-to-ListBox problems that just need to run without error + keywords.
        $isListDoneProblem = ($expectedOutput === 'Label: Done');
        if ($isListDoneProblem) {
            return [
                'success' => true,
                'output' => $cleanOutput ?: 'Code executed successfully.',
                'expected' => $expectedOutput,
                'message' => '✓ Correct! Your code runs without errors and uses the correct syntax!'
            ];
        }

        // ── Step 4: AI Checker is the primary judge of correctness ──
        // The AI evaluates whether the student's code genuinely solves the problem
        // based on the problem description, expected behavior, and validation rules.
        // This replaces rigid output-matching which fails on edge cases.
        $aiGrade = gradeWithGemini($problem, $code, $cleanOutput);

        // Check if the AI returned a failure message indicating the API is down, offline, or unconfigured.
        $isAiError = (!$aiGrade['success'] && (
            strpos($aiGrade['message'], 'unconfigured') !== false ||
            strpos($aiGrade['message'], 'failed') !== false ||
            strpos($aiGrade['message'], 'unavailable') !== false ||
            strpos($aiGrade['message'], 'invalid') !== false ||
            strpos($aiGrade['message'], 'contact your teacher') !== false
        ));

        if ($isAiError) {
            // Run local checker fallback (Same as the original checker before AI was added)
            $isGuiProblem = (stripos($expectedOutput, 'Label:') === 0);

            // Normalize outputs for comparison
            $normalizedActual = normalizeOutputForComparison($cleanOutput);
            $normalizedExpected = normalizeOutputForComparison($expectedOutput);

            if ($isGuiProblem) {
                // GUI problems: extract "Label: xxx" from output
                $labelOutput = '';
                foreach (explode("\n", $cleanOutput) as $line) {
                    $line = trim($line);
                    if (stripos($line, 'Label:') === 0) {
                        $labelOutput = $line;
                    }
                }
                $normalizedActual = normalizeOutputForComparison($labelOutput);

                if ($normalizedActual !== $normalizedExpected) {
                    return [
                        'success' => false,
                        'output' => $cleanOutput,
                        'expected' => $expectedOutput,
                        'message' => "✗ Output mismatch! Your label shows \"" . trim($labelOutput) . "\" but expected \"" . trim($expectedOutput) . "\". Check your logic and try again! (AI Offline Fallback)"
                    ];
                }
            } else {
                // Console problems: compare output directly
                if ($normalizedActual !== $normalizedExpected) {
                    return [
                        'success' => false,
                        'output' => $cleanOutput,
                        'expected' => $expectedOutput,
                        'message' => "✗ Almost there! Your code output doesn't match what's expected. Compare your output carefully and try again! (AI Offline Fallback)"
                    ];
                }
            }

            // Everything passed!
            return [
                'success' => true,
                'output' => $output,
                'expected' => $expectedOutput,
                'message' => '✓ Correct! Your code produces the right output! (AI Offline Fallback)'
            ];
        }

        if (!$aiGrade['success']) {
            // Show the student's output and expected output for context
            return [
                'success' => false,
                'output' => $cleanOutput,
                'expected' => $expectedOutput,
                'message' => '✗ ' . $aiGrade['message']
            ];
        }

        // ── Step 5: AI approved! The client will save and unlock next. ──
        return [
            'success' => true,
            'output' => $output,
            'expected' => $expectedOutput,
            'message' => '✓ ' . $aiGrade['message']
        ];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'output' => '',
            'expected' => $expectedOutput,
            'message' => '⚠ ' . $e->getMessage()
        ];
    }
}

/**
 * Detects if a student has hardcoded the expected result value inside the code
 * to cheat/bypass the actual calculations or logic (e.g. loops or math).
 */
function checkHardcodedBypass($code, $problem)
{
    $problemId = $problem['id'] ?? '';

    // Define expected static output values for math, calculation, and loop problems
    $mathProblems = [
        'loop2' => '15',
        'gui3' => '30',
        'gui8' => '50',
        'gui9' => '100',
    ];

    if (isset($mathProblems[$problemId])) {
        $val = $mathProblems[$problemId];

        // Match things like Console.WriteLine(15), Console.WriteLine("15"), 
        // lblResult.Text = 30, lblResult.Text = "30", result = 30, sum = 15, etc.
        $patterns = [
            '/\bConsole\.WriteLine\s*\(\s*["\']?' . $val . '["\']?\s*\)/i',
            '/[\.\w]+\.Text\s*=\s*["\']?' . $val . '["\']?/i',
            '/\b(result|interest|area|sum)\s*=\s*["\']?' . $val . '["\']?/i',
            '/\bDim\s+(result|interest|area|sum)\b.*?=\s*["\']?' . $val . '["\']?/i'
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $code)) {
                return [
                    'success' => false,
                    'message' => '✗ Cheating detected: Please use variables and calculations instead of hardcoding the expected output value "' . $val . '" directly!'
                ];
            }
        }
    }

    return ['success' => true];
}

/**
 * Normalize output string for comparison (trim, lowercase, collapse whitespace)
 */
function normalizeOutputForComparison($str)
{
    $str = trim($str);
    $lines = explode("\n", $str);
    $filtered = [];
    foreach ($lines as $line) {
        $t = trim($line);
        if ($t !== '' && stripos($t, 'GUI_STATE:') !== 0) {
            $filtered[] = $t;
        }
    }
    $str = implode("\n", $filtered);
    $str = preg_replace('/[ \t]+/', ' ', $str);
    $str = str_replace(["\r\n", "\r"], "\n", $str);
    $lines = array_map('trim', explode("\n", $str));
    return strtolower(implode("\n", $lines));
}

/**
 * Clean output for comparison by removing GUI_STATE line
 */
function cleanOutputForComparison($output)
{
    $lines = explode("\n", $output);
    $cleanLines = [];
    foreach ($lines as $line) {
        $trimmedLine = trim($line);
        if (substr($trimmedLine, 0, 10) !== 'GUI_STATE:') {
            $cleanLines[] = $line;
        }
    }
    return implode("\n", $cleanLines);
}

/**
 * Validate code structure against problem requirements
 */
function validateCodeStructure($code, $topics, $topicKey, $problemId)
{
    if (!isset($topics[$topicKey])) {
        return ['success' => false, 'message' => 'Topic not found'];
    }

    $problems = $topics[$topicKey]['problems'];
    $problem = null;
    foreach ($problems as $p) {
        if ($p['id'] === $problemId) {
            $problem = $p;
            break;
        }
    }

    if (!$problem) {
        return ['success' => false, 'message' => 'Problem not found'];
    }

    // First check basic structure rules
    $structureCheck = validateCodeAgainstRules($code, $problem);
    if (!$structureCheck['success']) {
        return $structureCheck;
    }

    // Then try to execute the code to catch runtime/syntax errors
    try {
        $code = appendGuiEventSimulationIfMissing($code, $problemId);
        executeSimulation($code);
        return ['success' => true, 'message' => '✓ Code is valid'];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

/**
 * Validate code against specific problem rules
 */
function validateCodeAgainstRules($code, $problem)
{
    $code = trim($code);

    // Basic syntax validation
    if (empty($code)) {
        return ['success' => false, 'message' => 'Code cannot be empty'];
    }

    // Check for required keywords based on topic
    if (isset($problem['validation_rules']['required_keywords'])) {
        foreach ($problem['validation_rules']['required_keywords'] as $keyword) {
            if (stripos($code, $keyword) === false) {
                return [
                    'success' => false,
                    'message' => "Missing required keyword: '$keyword'. Make sure you're using the correct VB.NET syntax."
                ];
            }
        }
    }

    // Check for required variables
    if (isset($problem['validation_rules']['required_variables'])) {
        foreach ($problem['validation_rules']['required_variables'] as $variable) {
            if (!preg_match('/\bDim\s+' . preg_quote($variable, '/') . '(?:\s*\([^\)]*\))?\s+As/i', $code)) {
                return [
                    'success' => false,
                    'message' => "Missing required variable declaration: '$variable'. Use 'Dim $variable As [Type]' to declare it."
                ];
            }
        }

        // Check for required variable types
        if (isset($problem['validation_rules']['required_types'])) {
            foreach ($problem['validation_rules']['required_types'] as $varName => $expectedType) {
                $pattern = '/\bDim\s+' . preg_quote($varName, '/') . '(?:\s*\([^\)]*\))?\s+As\s+(\w+)/i';
                if (preg_match($pattern, $code, $typeMatch)) {
                    if (strtolower($typeMatch[1]) !== strtolower($expectedType)) {
                        return [
                            'success' => false,
                            'message' => "Variable '$varName' should be declared as '$expectedType', but you used '{$typeMatch[1]}'. Check the data type!"
                        ];
                    }
                }
            }
        }
    }

    // Check for required conditions in if statements
    if (isset($problem['validation_rules']['required_condition'])) {
        $condition = $problem['validation_rules']['required_condition'];
        if (stripos($code, $condition) === false) {
            return [
                'success' => false,
                'message' => "Missing required condition: '$condition'. Check your if statement condition."
            ];
        }
    }

    if (isset($problem['validation_rules']['required_conditions'])) {
        foreach ($problem['validation_rules']['required_conditions'] as $condition) {
            if (stripos($code, $condition) === false) {
                return [
                    'success' => false,
                    'message' => "Missing required condition: '$condition'. Check your if/elseif conditions."
                ];
            }
        }
    }

    // Check for loop structure
    if (isset($problem['validation_rules']['required_loop'])) {
        $loop = $problem['validation_rules']['required_loop'];
        if (stripos($code, $loop) === false) {
            return [
                'success' => false,
                'message' => "Missing required loop structure. Look for: '$loop'"
            ];
        }
    }

    // Check for string concatenation
    if (
        isset($problem['validation_rules']['required_operation']) &&
        $problem['validation_rules']['required_operation'] === 'concatenation'
    ) {
        if (strpos($code, '&') === false) {
            return [
                'success' => false,
                'message' => "Missing string concatenation. Use the '&' operator to combine strings."
            ];
        }
    }

    return ['success' => true, 'message' => 'Code structure looks good!'];
}

/**
 * Normalize output for comparison
 */
function normalizeOutput($output)
{
    return trim(preg_replace('/\s+/', ' ', $output));
}

/**
 * Simple VB.NET simulation engine with strict type checking
 */
/**
 * Simple VB.NET simulation engine with strict type checking and block validation
 */

/**
 * Array literal & multiline preprocessing helpers
 */
function parseArrayLiteral($expr, $type)
{
    $expr = trim($expr);
    if (substr($expr, 0, 1) !== '{' || substr($expr, -1) !== '}') {
        throw new Exception("Invalid array literal: $expr");
    }
    $items = splitTopLevelItems(substr($expr, 1, -1));
    $result = [];
    foreach ($items as $item) {
        $item = trim($item);
        if ($item === '')
            continue;
        $result[] = (substr($item, 0, 1) === '{') ? parseArrayLiteral($item, $type) : parseLiteralValue($item, $type);
    }
    return $result;
}

function splitTopLevelItems($str)
{
    $items = [];
    $depth = 0;
    $inString = false;
    $current = '';
    for ($i = 0; $i < strlen($str); $i++) {
        $ch = $str[$i];
        if ($ch === '"') {
            $inString = !$inString;
            $current .= $ch;
            continue;
        }
        if (!$inString) {
            if ($ch === '{')
                $depth++;
            if ($ch === '}')
                $depth--;
            if ($ch === ',' && $depth === 0) {
                $items[] = $current;
                $current = '';
                continue;
            }
        }
        $current .= $ch;
    }
    if (trim($current) !== '')
        $items[] = $current;
    return $items;
}

function parseLiteralValue($item, $type)
{
    $item = trim($item);
    if (substr($item, 0, 1) === '"' && substr($item, -1) === '"')
        return substr($item, 1, -1);
    if (strtolower($item) === 'true')
        return true;
    if (strtolower($item) === 'false')
        return false;
    if (is_numeric($item))
        return (strtolower($type) === 'double') ? floatval($item) : intval($item);
    return $item;
}

function preprocessMultilineStatements($lines)
{
    $result = [];
    $buffer = null;
    $depth = 0;
    foreach ($lines as $line) {
        if ($buffer === null) {
            $open = substr_count($line, '{');
            $close = substr_count($line, '}');
            if ($open > $close) {
                $buffer = $line;
                $depth = $open - $close;
                $result[] = '';
                continue;
            }
            $result[] = $line;
        } else {
            $buffer .= ' ' . trim($line);
            $depth += substr_count($line, '{') - substr_count($line, '}');
            if ($depth <= 0) {
                $result[count($result) - 1] = $buffer;
                $buffer = null;
                $depth = 0;
            } else {
                $result[] = '';
            }
        }
    }
    if ($buffer !== null)
        $result[count($result) - 1] = $buffer;
    return $result;
}
function executeSimulation($code, $injectedState = null)
{
    $output = [];
    $variables = [];
    $variableTypes = [];
    $guiComponents = []; // Store GUI components

    $lines = preprocessMultilineStatements(explode("\n", $code));

    // We wrap the code parsing into a recursive function to properly handle all nesting and blocks
    try {
        parseBlock($lines, 0, count($lines), $variables, $variableTypes, $guiComponents, $output, 1, true, $injectedState);
    } catch (Exception $e) {
        throw $e;
    }

    // Output GUI component states at the end
    $guiOutput = [];
    foreach ($guiComponents as $name => $type) {
        $componentState = [];
        $componentState['type'] = $type;
        if (isset($variables[$name]['Text'])) {
            $componentState['Text'] = $variables[$name]['Text'];
        }
        if (isset($variables[$name]['Checked'])) {
            $componentState['Checked'] = $variables[$name]['Checked'];
        }
        if (!empty($componentState) && count($componentState) > 1) {
            $guiOutput[$name] = $componentState;
        }
    }
    if (!empty($guiOutput)) {
        $output[] = "GUI_STATE:" . json_encode($guiOutput);
    }
    foreach ($guiComponents as $name => $type) {
        if (isset($variables[$name]['Text']) && in_array($type, ['Label', 'label'])) {
            $output[] = "Label: " . $variables[$name]['Text'];
        }
    }
    return implode("\n", $output);
}

/**
 * Parses and executes a block of code lines
 */
function parseBlock($lines, $startIndex, $endIndex, &$variables, &$variableTypes, &$guiComponents, &$output, $startLineNumber, $isExecuting = true, $injectedState = null)
{
    $i = $startIndex;

    while ($i < $endIndex) {
        $lineNumber = $startLineNumber + $i;
        $line = rtrim($lines[$i]);
        $trimmed = trim($line);

        if (empty($trimmed) || substr($trimmed, 0, 1) === "'") {
            $i++;
            continue; // Skip empty lines and comments
        }

        // GUI Component declarations
        if (preg_match('/^\s*Dim\s+(\w+)\s+As\s+(Button|Label|TextBox|CheckBox|RadioButton|ComboBox|ListBox)/i', $line, $matches)) {
            if ($isExecuting) {
                $varName = $matches[1];
                $varType = $matches[2];
                $variables[$varName] = createGUIComponent($varType);

                // INJECT FRONTEND STATE IF PROVIDED
                if ($injectedState && isset($injectedState[$varName])) {
                    foreach ($injectedState[$varName] as $k => $v) {
                        $variables[$varName][$k] = $v;
                    }
                }
                $variableTypes[$varName] = strtolower($varType);
                $guiComponents[$varName] = $varType;
            }
            $i++;
            continue;
        }

        // GUI property assignments
        if (preg_match('/^\s*(\w+)\.(Text|Checked|Items|SelectedItem|SelectedIndex|Value|Enabled)\s*=\s*(.+)/i', $line, $matches)) {
            if ($isExecuting) {
                $componentName = $matches[1];
                $property = $matches[2];
                $value = evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber);

                // Ensure component array exists
                if (!isset($variables[$componentName]) || !is_array($variables[$componentName])) {
                    $variables[$componentName] = [];
                    $guiComponents[$componentName] = 'Unknown';
                }

                $variables[$componentName][$property] = $value;

                // Auto-update SelectedItem if SelectedIndex is set
                if (strtolower($property) === 'selectedindex') {
                    $items = isset($variables[$componentName]['Items']) ? explode(',', $variables[$componentName]['Items']) : [];
                    $idx = intval($value);
                    if ($idx >= 0 && $idx < count($items)) {
                        $variables[$componentName]['SelectedItem'] = trim($items[$idx]);
                    }
                }

                // Track label outputs for validation
                if (strtolower($property) === 'text' && stripos($componentName, 'lbl') !== false) {
                    $valStr = is_bool($value) ? ($value ? 'True' : 'False') : strval($value);
                    $output[] = "Label: " . $valStr;
                }
            }
            $i++;
            continue;
        }

        // GUI method calls (.Items.Add)
        if (preg_match('/^\s*(\w+)\.Items\.Add\s*\((.*)\)\s*$/i', $line, $matches)) {
            if ($isExecuting) {
                $componentName = $matches[1];
                $value = evaluateSimulation($matches[2], $variables, $variableTypes, $lineNumber);

                if (!isset($variables[$componentName]) || !is_array($variables[$componentName])) {
                    $variables[$componentName] = [];
                    $guiComponents[$componentName] = 'Unknown';
                }

                if (!isset($variables[$componentName]['Items']) || $variables[$componentName]['Items'] === '') {
                    $variables[$componentName]['Items'] = strval($value);
                } else {
                    $variables[$componentName]['Items'] .= ',' . strval($value);
                }
            }
            $i++;
            continue;
        }

        // Sub procedure declarations
        if (preg_match('/^\s*Sub\s+(\w+)\s*\(\s*\)/i', $line, $matches)) {
            $subStartLine = $lineNumber;
            $subName = $matches[1];
            $i++;
            $subBodyEnd = -1;
            $depth = 1;

            while ($i < $endIndex) {
                $subLine = trim($lines[$i]);
                if (preg_match('/^\s*Sub\s+/i', $subLine)) {
                    $depth++;
                } elseif (preg_match('/^\s*End\s+Sub\b/i', $subLine)) {
                    $depth--;
                    if ($depth === 0) {
                        $subBodyEnd = $i;
                        break;
                    }
                }
                $i++;
            }

            if ($subBodyEnd === -1) {
                throw new Exception("Syntax Error: Missing 'End Sub' for 'Sub' starting at line $subStartLine");
            }

            if ($isExecuting) {
                $variables[$subName] = [
                    'type' => 'subroutine',
                    'startIndex' => $subStartLine - $startLineNumber,
                    'endIndex' => $subBodyEnd
                ];
            }
            $i++;
            continue;
        }

        // Subroutine calls
        if (preg_match('/^\s*(\w+)\s*\(\s*\)/i', $line, $matches)) {
            if ($isExecuting) {
                $subName = $matches[1];
                if (isset($variables[$subName]) && is_array($variables[$subName]) && $variables[$subName]['type'] === 'subroutine') {
                    parseBlock($lines, $variables[$subName]['startIndex'] + 1, $variables[$subName]['endIndex'], $variables, $variableTypes, $guiComponents, $output, $startLineNumber, true, $injectedState);
                }
            }
            $i++;
            continue;
        }

        // Array declaration (e.g. Dim Colors(2) As String, Dim Fruits() As String = {"Apple", "Banana"}, Dim Table(2, 2) As Integer)
        if (preg_match('/^\s*Dim\s+(\w+)\s*\(([\d,\s]*)\)\s+As\s+(\w+)(?:\s*=\s*(.+))?$/is', $line, $matches)) {
            if ($isExecuting) {
                $varName = $matches[1];
                $dimsSpec = trim($matches[2]);
                $varType = strtolower(trim($matches[3]));
                $initExpr = isset($matches[4]) ? trim($matches[4]) : null;
                if ($initExpr !== null && substr($initExpr, 0, 1) === '{') {
                    $arrayValue = parseArrayLiteral($initExpr, $varType);
                } else {
                    $dimParts = $dimsSpec === '' ? [] : array_map('trim', explode(',', $dimsSpec));
                    if (count($dimParts) <= 1) {
                        $size = ($dimParts && $dimParts[0] !== '') ? intval($dimParts[0]) + 1 : 0;
                        $arrayValue = array_fill(0, $size, getDefaultValue($varType));
                    } else {
                        $rows = intval($dimParts[0]) + 1;
                        $cols = intval($dimParts[1]) + 1;
                        $arrayValue = [];
                        for ($r = 0; $r < $rows; $r++)
                            $arrayValue[$r] = array_fill(0, $cols, getDefaultValue($varType));
                    }
                }
                $variables[$varName] = $arrayValue;
                $variableTypes[$varName] = 'array_' . $varType;
            }
            $i++;
            continue;
        }

        // ReDim / ReDim Preserve
        if (preg_match('/^\s*ReDim\s+(Preserve\s+)?(\w+)\s*\(([^)]*)\)\s*$/i', $line, $matches)) {
            if ($isExecuting) {
                $preserve = !empty($matches[1]);
                $varName = $matches[2];
                $dimParts = trim($matches[3]) === '' ? [] : array_map('trim', explode(',', $matches[3]));
                $type = (isset($variableTypes[$varName]) && strpos($variableTypes[$varName], 'array_') === 0)
                    ? substr($variableTypes[$varName], 6) : 'string';
                if (count($dimParts) <= 1) {
                    $newSize = ($dimParts && $dimParts[0] !== '') ? intval(evaluateSimulation($dimParts[0], $variables, $variableTypes, $lineNumber)) + 1 : 0;
                    $old = ($preserve && isset($variables[$varName]) && is_array($variables[$varName])) ? $variables[$varName] : [];
                    $new = array_fill(0, $newSize, getDefaultValue($type));
                    for ($k = 0; $k < min($newSize, count($old)); $k++)
                        $new[$k] = $old[$k];
                    $variables[$varName] = $new;
                } else {
                    $rows = intval(evaluateSimulation($dimParts[0], $variables, $variableTypes, $lineNumber)) + 1;
                    $cols = intval(evaluateSimulation($dimParts[1], $variables, $variableTypes, $lineNumber)) + 1;
                    $new = [];
                    for ($r = 0; $r < $rows; $r++)
                        $new[$r] = array_fill(0, $cols, getDefaultValue($type));
                    $variables[$varName] = $new;
                }
                $variableTypes[$varName] = 'array_' . $type;
            }
            $i++;
            continue;
        }

        // Array element assignment: Name(idx) = value / Name(i,j) = value
        if (preg_match('/^\s*(\w+)\s*\(([^)]+)\)\s*=\s*(.+)$/i', $line, $matches)) {
            if ($isExecuting) {
                $varName = $matches[1];
                if (!isset($variables[$varName]) || !is_array($variables[$varName])) {
                    throw new Exception("Line $lineNumber: '$varName' is not an array.");
                }
                $indices = array_map('trim', explode(',', $matches[2]));
                $value = evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber);
                $idx1 = intval(evaluateSimulation($indices[0], $variables, $variableTypes, $lineNumber));
                if (count($indices) === 1) {
                    $variables[$varName][$idx1] = $value;
                } else {
                    $idx2 = intval(evaluateSimulation($indices[1], $variables, $variableTypes, $lineNumber));
                    $variables[$varName][$idx1][$idx2] = $value;
                }
            }
            $i++;
            continue;
        }

        // For Each loop
        if (preg_match('/^\s*For\s+Each\s+(\w+)\s+As\s+(\w+)\s+In\s+(\w+)\s*$/i', $line, $matches)) {
            $forStartLine = $lineNumber;
            $loopVar = $matches[1];
            $loopVarType = strtolower($matches[2]);
            $arrName = $matches[3];
            $i++;
            $loopBodyEnd = -1;
            $depth = 1;
            $bodyStartIndex = $i;

            while ($i < $endIndex) {
                $loopLine = trim($lines[$i]);
                if (preg_match('/^\s*For\s+/i', $loopLine)) {
                    $depth++;
                } elseif (preg_match('/^\s*Next\b/i', $loopLine)) {
                    $depth--;
                    if ($depth === 0) {
                        $loopBodyEnd = $i;
                        break;
                    }
                }
                $i++;
            }

            if ($loopBodyEnd === -1) {
                throw new Exception("Syntax Error: Missing 'Next' for 'For Each' starting at line $forStartLine");
            }

            if ($isExecuting) {
                if (!isset($variables[$arrName]) || !is_array($variables[$arrName])) {
                    throw new Exception("Line $lineNumber: '$arrName' is not an array or collection.");
                }
                $origVal = $variables[$loopVar] ?? null;
                $origType = $variableTypes[$loopVar] ?? null;
                $variableTypes[$loopVar] = $loopVarType;

                foreach ($variables[$arrName] as $item) {
                    $variables[$loopVar] = $item;
                    parseBlock($lines, $bodyStartIndex, $loopBodyEnd, $variables, $variableTypes, $guiComponents, $output, $startLineNumber, true, $injectedState);
                }

                if ($origVal !== null) {
                    $variables[$loopVar] = $origVal;
                    $variableTypes[$loopVar] = $origType;
                } else {
                    unset($variables[$loopVar]);
                    unset($variableTypes[$loopVar]);
                }
            }
            $i++;
            continue;
        }

        // Compound assignment: += -= *= /= &=
        if (preg_match('/^\s*(\w+)\s*(\+=|-=|\*=|\/=|&=)\s*(.+)$/i', $line, $matches)) {
            if ($isExecuting) {
                $varName = $matches[1];
                $op = substr($matches[2], 0, 1);
                $rhs = evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber);
                if (!isset($variableTypes[$varName])) {
                    throw new Exception("Line $lineNumber: Variable '$varName' is not declared.");
                }
                $current = $variables[$varName] ?? getDefaultValue($variableTypes[$varName]);
                switch ($op) {
                    case '+':
                        $newVal = (is_string($current) || is_string($rhs)) ? $current . $rhs : $current + $rhs;
                        break;
                    case '-':
                        $newVal = $current - $rhs;
                        break;
                    case '*':
                        $newVal = $current * $rhs;
                        break;
                    case '/':
                        $newVal = $current / $rhs;
                        break;
                    default:
                        $newVal = strval($current) . strval($rhs); // '&='
                }
                $variables[$varName] = $newVal;
            }
            $i++;
            continue;
        }

        // Variable declaration
        if (preg_match('/^\s*Dim\s+(\w+)(?:\(\))?\s+As\s+(\w+)(?:\s*=\s*(.+))?/i', $line, $matches)) {
            if ($isExecuting) {
                $varName = $matches[1];
                $varType = strtolower(trim($matches[2]));
                $varValue = isset($matches[3]) ? evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber) : getDefaultValue($varType);

                if (isset($matches[3])) {
                    $assignedValue = evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber);
                    $assignedType = getValueType($assignedValue);
                    if (!isTypeCompatible($varType, $assignedType, $assignedValue)) {
                        throw new Exception("Line $lineNumber: Type mismatch! Cannot assign " . getTypeDescription($assignedType) . " to variable '$varName' of type '$varType'");
                    }
                    $varValue = $assignedValue;
                }
                $variables[$varName] = $varValue;
                $variableTypes[$varName] = $varType;
            }
            $i++;
            continue;
        }

        // Variable assignment
        if (preg_match('/^\s*(\w+)\s*=\s*(.+)/i', $line, $matches)) {
            if ($isExecuting) {
                $varName = $matches[1];
                $varValue = evaluateSimulation($matches[2], $variables, $variableTypes, $lineNumber);

                if (!isset($variableTypes[$varName])) {
                    throw new Exception("Line $lineNumber: Variable '$varName' is not declared. Use 'Dim $varName As [Type]' first.");
                }
                $expectedType = $variableTypes[$varName];
                $assignedType = getValueType($varValue);
                if (!isTypeCompatible($expectedType, $assignedType, $varValue)) {
                    throw new Exception("Line $lineNumber: Type mismatch! Cannot assign " . getTypeDescription($assignedType) . " to variable '$varName' of type '$expectedType'");
                }
                $variables[$varName] = $varValue;
            }
            $i++;
            continue;
        }

        // Console.WriteLine
        if (preg_match('/Console\.WriteLine\s*\((.*)\)/i', $line, $matches)) {
            if ($isExecuting) {
                $expr = trim($matches[1]);
                $result = evaluateSimulation($expr, $variables, $variableTypes, $lineNumber);
                if (is_bool($result)) {
                    $result = $result ? 'True' : 'False';
                }
                $output[] = $result;
            }
            $i++;
            continue;
        }

        // For loops (with optional Step)
        if (preg_match('/^\s*For\s+(\w+)(?:\s+As\s+Integer)?\s*=\s*(.+?)\s+To\s+(.+?)(?:\s+Step\s+(.+?))?$/i', $line, $matches)) {
            $forStartLine = $lineNumber;
            $loopVar = $matches[1];
            // If the start or end ends with a comment, strip it
            $startExpr = explode("'", $matches[2])[0];
            $endExpr = explode("'", $matches[3])[0];

            $start = intval(evaluateSimulation($startExpr, $variables, $variableTypes, $lineNumber));
            $end = intval(evaluateSimulation($endExpr, $variables, $variableTypes, $lineNumber));
            $step = isset($matches[4]) ? intval(evaluateSimulation(explode("'", $matches[4])[0], $variables, $variableTypes, $lineNumber)) : 1;

            $i++;
            $loopBodyEnd = -1;
            $depth = 1;
            $bodyStartIndex = $i;

            while ($i < $endIndex) {
                $loopLine = trim($lines[$i]);
                if (preg_match('/^\s*For\s+/i', $loopLine)) {
                    $depth++;
                } elseif (preg_match('/^\s*Next\b/i', $loopLine)) {
                    $depth--;
                    if ($depth === 0) {
                        $loopBodyEnd = $i;
                        break;
                    }
                }
                $i++;
            }

            if ($loopBodyEnd === -1) {
                throw new Exception("Syntax Error: Missing 'Next' for 'For' loop starting at line $forStartLine");
            }

            if ($isExecuting) {
                $originalValue = isset($variables[$loopVar]) ? $variables[$loopVar] : null;
                $originalType = isset($variableTypes[$loopVar]) ? $variableTypes[$loopVar] : null;
                $variableTypes[$loopVar] = 'integer';

                for ($j = $start; $j <= $end; $j += $step) {
                    $variables[$loopVar] = $j;
                    parseBlock($lines, $bodyStartIndex, $loopBodyEnd, $variables, $variableTypes, $guiComponents, $output, $startLineNumber, true, $injectedState);
                }

                if ($originalValue !== null) {
                    $variables[$loopVar] = $originalValue;
                    $variableTypes[$loopVar] = $originalType;
                } else {
                    unset($variables[$loopVar]);
                    unset($variableTypes[$loopVar]);
                }
            }
            $i++;
            continue;
        }

        // While loop
        if (preg_match('/^While\s+(.+)/i', $line, $matches)) {
            $whileStartLine = $lineNumber;
            $condition = trim($matches[1]);

            $i++;
            $loopBodyEnd = -1;
            $depth = 1;
            $bodyStartIndex = $i;

            while ($i < $endIndex) {
                $loopLine = trim($lines[$i]);
                if (preg_match('/^\s*While\s+/i', $loopLine)) {
                    $depth++;
                } elseif (preg_match('/^\s*End\s+While\b/i', $loopLine)) {
                    $depth--;
                    if ($depth === 0) {
                        $loopBodyEnd = $i;
                        break;
                    }
                }
                $i++;
            }

            if ($loopBodyEnd === -1) {
                throw new Exception("Syntax Error: Missing 'End While' for 'While' loop starting at line $whileStartLine");
            }

            if ($isExecuting) {
                $loopCount = 0;
                while (evaluateConditionSimulation($condition, $variables, $variableTypes, $lineNumber)) {
                    parseBlock($lines, $bodyStartIndex, $loopBodyEnd, $variables, $variableTypes, $guiComponents, $output, $startLineNumber, true, $injectedState);
                    $loopCount++;
                    if ($loopCount > 1000) {
                        throw new Exception("Infinite loop detected.");
                    }
                }
            }
            $i++;
            continue;
        }

        // Do Loop
        if (preg_match('/^\s*Do\b/i', $line)) {
            $doStartLine = $lineNumber;
            $i++;
            $loopBodyEnd = -1;
            $depth = 1;
            $condition = "";
            $bodyStartIndex = $i;

            while ($i < $endIndex) {
                $loopLine = trim($lines[$i]);
                if (preg_match('/^\s*Do\b/i', $loopLine)) {
                    $depth++;
                } elseif (preg_match('/^Loop\s+While\s+(.+)/i', $loopLine, $m)) {
                    $depth--;
                    if ($depth === 0) {
                        $loopBodyEnd = $i;
                        $condition = trim($m[1]);
                        break;
                    }
                }
                $i++;
            }

            if ($loopBodyEnd === -1) {
                throw new Exception("Syntax Error: Missing 'Loop While' for 'Do' block starting at line $doStartLine");
            }

            if ($isExecuting) {
                $loopCount = 0;
                do {
                    parseBlock($lines, $bodyStartIndex, $loopBodyEnd, $variables, $variableTypes, $guiComponents, $output, $startLineNumber, true, $injectedState);
                    $loopCount++;
                    if ($loopCount > 1000) {
                        throw new Exception("Infinite loop detected.");
                    }
                } while (evaluateConditionSimulation($condition, $variables, $variableTypes, $lineNumber));
            }
            $i++;
            continue;
        }

        // If statements
        if (preg_match('/^\s*If\s+(.+?)\s+Then/i', $line, $matches)) {
            $ifStartLine = $lineNumber;
            $initialCondition = trim($matches[1]);

            $i++;
            $depth = 1;
            $blocks = []; // [ ['cond' => result, 'start' => x, 'end' => y], ... ]
            $currentBlockStart = $i;

            $condResult = false;
            if ($isExecuting) {
                $condResult = evaluateConditionSimulation($initialCondition, $variables, $variableTypes, $lineNumber);
            }

            $currentCond = $condResult;
            $foundEnd = false;

            while ($i < $endIndex) {
                $ifLine = trim($lines[$i]);
                if (preg_match('/^\s*If\s+(.+?)\s+Then/i', $ifLine)) {
                    $depth++;
                } elseif (preg_match('/^\s*End\s+If/i', $ifLine)) {
                    $depth--;
                    if ($depth === 0) {
                        $blocks[] = ['exec' => $currentCond, 'start' => $currentBlockStart, 'end' => $i];
                        $foundEnd = true;
                        break;
                    }
                } elseif ($depth === 1) {
                    if (preg_match('/^\s*ElseIf\s+(.+?)\s+Then/i', $ifLine, $elseIfMatches)) {
                        $blocks[] = ['exec' => $currentCond, 'start' => $currentBlockStart, 'end' => $i];
                        $currentBlockStart = $i + 1;
                        if ($isExecuting) {
                            // Only true if no previous block was true, and this one is true
                            $hasPreviousTrue = false;
                            foreach ($blocks as $b) {
                                if ($b['exec'])
                                    $hasPreviousTrue = true;
                            }
                            if (!$hasPreviousTrue) {
                                $currentCond = evaluateConditionSimulation(trim($elseIfMatches[1]), $variables, $variableTypes, $lineNumber);
                            } else {
                                $currentCond = false;
                            }
                        }
                    } elseif (preg_match('/^\s*Else\b/i', $ifLine)) {
                        $blocks[] = ['exec' => $currentCond, 'start' => $currentBlockStart, 'end' => $i];
                        $currentBlockStart = $i + 1;
                        if ($isExecuting) {
                            $hasPreviousTrue = false;
                            foreach ($blocks as $b) {
                                if ($b['exec'])
                                    $hasPreviousTrue = true;
                            }
                            $currentCond = !$hasPreviousTrue;
                        }
                    }
                }
                $i++;
            }

            if (!$foundEnd) {
                throw new Exception("Syntax Error: Missing 'End If' for 'If' statement starting at line $ifStartLine");
            }

            if ($isExecuting) {
                foreach ($blocks as $block) {
                    if ($block['exec']) {
                        parseBlock($lines, $block['start'], $block['end'], $variables, $variableTypes, $guiComponents, $output, $startLineNumber, true, $injectedState);
                        break;
                    }
                }
            }
            $i++;
            continue;
        }

        // Skip End If, End Sub, Next, etc if they somehow got here (e.g. dangling endings)
        if (preg_match('/^(else|elseif|end\s+if|end\s+sub|next|end\s+while|loop\s+while)\b/i', $trimmed)) {
            throw new Exception("Line $lineNumber: Unexpected '$trimmed' without a matching start statement.");
        }

        throw new Exception("Line $lineNumber: Unrecognized statement or invalid placement - '$line'");
    }
}

/**
 * Create a GUI component with default properties
 */
function createGUIComponent($type)
{
    switch ($type) {
        case 'Button':
            return ['Text' => '', 'Enabled' => true];
        case 'Label':
            return ['Text' => ''];
        case 'TextBox':
            return ['Text' => ''];
        case 'CheckBox':
            return ['Text' => '', 'Checked' => false];
        case 'RadioButton':
            return ['Text' => '', 'Checked' => false];
        case 'ComboBox':
            return ['Items' => '', 'SelectedItem' => ''];
        case 'ListBox':
            return ['Items' => '', 'SelectedItem' => ''];
        default:
            return [];
    }
}

/**
 * Get default value for data type
 */
function getDefaultValue($type)
{
    switch (strtolower($type)) {
        case 'integer':
            return 0;
        case 'string':
            return '';
        case 'boolean':
            return false;
        case 'double':
            return 0.0;
        default:
            return '';
    }
}

/**
 * Get the type of a value
 */
function getValueType($value)
{
    if (is_array($value))
        return 'array';
    if (is_array($value)) {
        return 'array';
    } elseif (is_numeric($value)) {
        return 'integer';
    } elseif (is_string($value)) {
        return 'string';
    } elseif (is_bool($value)) {
        return 'boolean';
    } elseif (is_float($value)) {
        return 'double';
    }
    return 'string';
}

/**
 * Check if types are compatible
 */
function isTypeCompatible($expectedType, $assignedType, $value)
{
    if (strpos($expectedType, 'array') === 0 || $assignedType === 'array') {
        return true;
    }

    // String can accept anything (converts to string)
    if ($expectedType === 'string') {
        return true;
    }

    // Integer can only accept integers
    if ($expectedType === 'integer') {
        return $assignedType === 'integer' && is_numeric($value) && intval($value) == $value;
    }

    // Boolean can only accept boolean values
    if ($expectedType === 'boolean') {
        return $assignedType === 'boolean';
    }

    // Double can accept integers and doubles
    if ($expectedType === 'double') {
        return $assignedType === 'integer' || $assignedType === 'double';
    }

    return $expectedType === $assignedType;
}

/**
 * Get type description for error messages
 */
function getTypeDescription($type)
{
    switch ($type) {
        case 'integer':
            return 'an integer value';
        case 'string':
            return 'a string value';
        case 'boolean':
            return 'a boolean value';
        case 'double':
            return 'a decimal value';
        default:
            return 'an unknown type';
    }
}

/**
 * Evaluate expressions (arithmetic, concatenation, variables) with type checking
 */
function evaluateSimulation($expr, $variables, $variableTypes, $lineNumber)
{
    $expr = trim($expr);

    // Pre-process .Length (handles both array length and string length)
    $expr = preg_replace_callback('/(\w+)\.Length/i', function ($m) use ($variables) {
        $varName = $m[1];
        if (isset($variables[$varName])) {
            $val = $variables[$varName];
            if (is_array($val))
                return count($val);
            if (is_string($val))
                return strlen($val);
        }
        return 0;
    }, $expr);

    // Handle array literals: { "Apple", "Banana" } or { { 1, 2 }, { 3, 4 } }
    if (substr($expr, 0, 1) === '{' && substr($expr, -1) === '}') {
        return parseArrayLiteral($expr, 'string');
    }

    // Handle array element access: Fruits(i) or Table(i, j)
    if (preg_match('/^(\w+)\s*\(([^()]+)\)$/', $expr, $matches)) {
        $arrName = $matches[1];
        if (isset($variables[$arrName]) && is_array($variables[$arrName]) && !isset($guiComponents[$arrName])) {
            $indices = array_map('trim', explode(',', $matches[2]));
            $idx1 = intval(evaluateSimulation($indices[0], $variables, $variableTypes, $lineNumber));
            if (count($indices) === 1) {
                if (!array_key_exists($idx1, $variables[$arrName])) {
                    throw new Exception("Line $lineNumber: Index $idx1 out of bounds for '$arrName'");
                }
                return $variables[$arrName][$idx1];
            }
            $idx2 = intval(evaluateSimulation($indices[1], $variables, $variableTypes, $lineNumber));
            if (!isset($variables[$arrName][$idx1][$idx2])) {
                throw new Exception("Line $lineNumber: Index ($idx1,$idx2) out of bounds for '$arrName'");
            }
            return $variables[$arrName][$idx1][$idx2];
        }
    }

    // Handle string literals
    if (
        (substr($expr, 0, 1) === '"' && substr($expr, -1) === '"') ||
        (substr($expr, 0, 1) === "'" && substr($expr, -1) === "'")
    ) {
        return substr($expr, 1, -1);
    }

    // Handle numbers
    if (is_numeric($expr)) {
        return (strpos($expr, '.') !== false) ? floatval($expr) : intval($expr);
    }

    // Handle boolean values
    if (strtolower($expr) === 'true')
        return true;
    if (strtolower($expr) === 'false')
        return false;

    // Handle GUI component property access (e.g., txtName.Text or lstFruits.SelectedItem.ToString())
    if (preg_match('/^(\w+)\.(Text|Checked|SelectedItem|Items)(?:\.ToString\(\))?$/i', $expr, $matches)) {
        $componentName = $matches[1];
        $property = $matches[2];

        if (isset($variables[$componentName]) && is_array($variables[$componentName])) {
            $val = $variables[$componentName][$property] ?? '';
            return strval($val);
        }
    }

    // Handle .Substring(startIndex, length)
    if (preg_match('/^(\w+)\.Substring\s*\(\s*(.+?)\s*(?:,\s*(.+?)\s*)?\)$/i', $expr, $matches)) {
        $varName = $matches[1];
        if (isset($variables[$varName])) {
            $strVal = (string) $variables[$varName];
            $start = intval(evaluateSimulation($matches[2], $variables, $variableTypes, $lineNumber));
            if (isset($matches[3]) && $matches[3] !== '') {
                $len = intval(evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber));
                return substr($strVal, $start, $len);
            }
            return substr($strVal, $start);
        }
    }

    // Handle .ToUpper()
    if (preg_match('/^(\w+)\.ToUpper\s*\(\s*\)$/i', $expr, $matches)) {
        $varName = $matches[1];
        if (isset($variables[$varName])) {
            return strtoupper((string) $variables[$varName]);
        }
    }

    // Handle .ToLower()
    if (preg_match('/^(\w+)\.ToLower\s*\(\s*\)$/i', $expr, $matches)) {
        $varName = $matches[1];
        if (isset($variables[$varName])) {
            return strtolower((string) $variables[$varName]);
        }
    }

    // Handle .ToString() on any expression
    if (preg_match('/^(.*?)\.ToString\(\)$/i', $expr, $matches)) {
        $innerVal = evaluateSimulation($matches[1], $variables, $variableTypes, $lineNumber);
        return strval($innerVal);
    }

    // Handle type conversion functions
    if (preg_match('/^CInt\s*\(\s*(.+?)\s*\)$/i', $expr, $matches)) {
        $innerExpr = evaluateSimulation($matches[1], $variables, $variableTypes, $lineNumber);
        return intval($innerExpr);
    }

    if (preg_match('/^CStr\s*\(\s*(.+?)\s*\)$/i', $expr, $matches)) {
        $innerExpr = evaluateSimulation($matches[1], $variables, $variableTypes, $lineNumber);
        return strval($innerExpr);
    }

    // Handle string concatenation with &
    if (strpos($expr, '&') !== false) {
        $parts = array_map('trim', explode('&', $expr));
        $result = '';
        foreach ($parts as $part) {
            $result .= (string) evaluateSimulation($part, $variables, $variableTypes, $lineNumber);
        }
        return $result;
    }

    // Handle arithmetic - only for numeric types
    if (preg_match('/[\+\-\*\/]/', $expr)) {
        $expr = preg_replace_callback('/\b([a-zA-Z_]\w*)\b/', function ($m) use ($variables, $variableTypes, $lineNumber) {
            if (isset($variables[$m[1]])) {
                $value = $variables[$m[1]];
                $type = $variableTypes[$m[1]] ?? 'string';

                // Only allow numeric types in arithmetic
                if ($type !== 'integer' && $type !== 'double') {
                    throw new Exception("Line $lineNumber: Variable '{$m[1]}' of type '$type' cannot be used in arithmetic operations");
                }
                return $value;
            }
            throw new Exception("Line $lineNumber: Variable '{$m[1]}' is not defined");
        }, $expr);

        try {
            $res = safe_eval('return ' . $expr . ';');
            return $res;
        } catch (Throwable $e) {
            throw new Exception('Arithmetic error: ' . $e->getMessage() . " in expression: $expr");
        }
    }

    // Handle variable references
    if (isset($variables[$expr])) {
        return $variables[$expr];
    }

    throw new Exception("Line $lineNumber: Undefined variable or invalid expression: $expr");
}

/**
 * Evaluate conditional expressions with type checking
 */
function evaluateConditionSimulation($condition, $variables, $variableTypes, $lineNumber)
{
    // 1. Replace array element indexing in conditions (e.g. Scores(i) or Matrix(i, j))
    $condition = preg_replace_callback('/(\w+)\s*\(([^()]+)\)/', function ($m) use ($variables, $variableTypes, $lineNumber) {
        $varName = $m[1];
        if (isset($variables[$varName]) && is_array($variables[$varName]) && !isset($guiComponents[$varName])) {
            $indices = array_map('trim', explode(',', $m[2]));
            $idx1 = intval(evaluateSimulation($indices[0], $variables, $variableTypes, $lineNumber));
            if (count($indices) === 1) {
                if (!array_key_exists($idx1, $variables[$varName])) {
                    throw new Exception("Line $lineNumber: Index $idx1 out of bounds for '$varName'");
                }
                $val = $variables[$varName][$idx1];
            } else {
                $idx2 = intval(evaluateSimulation($indices[1], $variables, $variableTypes, $lineNumber));
                if (!isset($variables[$varName][$idx1][$idx2])) {
                    throw new Exception("Line $lineNumber: Index ($idx1,$idx2) out of bounds for '$varName'");
                }
                $val = $variables[$varName][$idx1][$idx2];
            }
            if (is_bool($val))
                return $val ? 'true' : 'false';
            if (is_string($val))
                return "'" . addslashes($val) . "'";
            return $val;
        }
        return $m[0];
    }, $condition);

    // 2. Replace GUI component property access (e.g., chkAgree.Checked)
    $condition = preg_replace_callback('/(\w+)\.(Text|Checked|SelectedItem)/i', function ($m) use ($variables, $lineNumber) {
        $componentName = $m[1];
        $property = $m[2];

        if (isset($variables[$componentName]) && is_array($variables[$componentName])) {
            $val = $variables[$componentName][$property] ?? '';

            if (is_bool($val)) {
                return $val ? 'true' : 'false';
            } elseif (is_string($val)) {
                return "'" . addslashes($val) . "'";
            }
            return $val;
        }
        throw new Exception("Line $lineNumber: Component '{$componentName}' is not defined");
    }, $condition);

    // 3. Pre-process .Length on strings/arrays
    $condition = preg_replace_callback('/(\w+)\.Length/i', function ($m) use ($variables) {
        $varName = $m[1];
        if (isset($variables[$varName])) {
            $val = $variables[$varName];
            if (is_array($val))
                return count($val);
            if (is_string($val))
                return strlen($val);
        }
        return 0;
    }, $condition);

    // 4. Replace variables with values
    $condition = preg_replace_callback('/\b([a-zA-Z_]\w*)\b/', function ($m) use ($variables, $variableTypes, $lineNumber) {
        $varName = $m[1];
        $lower = strtolower($varName);
        if (in_array($lower, ['and', 'or', 'not', 'true', 'false', 'cint', 'cstr'])) {
            return $m[1];
        }
        if (isset($variables[$varName])) {
            $val = $variables[$varName];

            if (is_array($val)) {
                return $m[1];
            }

            $type = $variableTypes[$varName] ?? (is_numeric($val) ? 'integer' : 'string');

            if (is_string($val) && $type === 'string') {
                return "'" . addslashes($val) . "'";
            } elseif (is_bool($val) || $type === 'boolean') {
                return $val ? 'true' : 'false';
            }
            return $val;
        }
        return $m[1];
    }, $condition);

    // 5. Map VB operators to PHP operators securely using word boundaries
    $condition = preg_replace('/\bAnd\b/i', '&&', $condition);
    $condition = preg_replace('/\bOr\b/i', '||', $condition);
    $condition = preg_replace('/\bNot\b/i', '!', $condition);
    $condition = str_replace('<>', '!=', $condition);
    // Replace '=' with '==' only when not already part of '==', '<=', '>=', '!='
    $condition = preg_replace('/(?<![<>=!])=(?![=])/', '==', $condition);

    try {
        $res = safe_eval('return ' . $condition . ';');
        return (bool) $res;
    } catch (Throwable $e) {
        throw new Exception('Condition evaluation error: ' . $e->getMessage() . " in condition: $condition");
    }
}

/**
 * Evaluate PHP code safely by converting errors to exceptions while running eval.
 */
function safe_eval($code)
{
    $prev = set_error_handler(function ($severity, $message, $file, $line) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
    try {
        $result = eval ($code);
    } finally {
        restore_error_handler();
    }
    return $result;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VB.NET Interactive Simulator - VB EXPLORER</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/app-alert.css">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/logo.png">
    <?php if ($is_teacher): ?>
        <?php
        $teacher_name = $student_name ?? 'Teacher';
        include __DIR__ . '/../pages/teacher/includes/sidebar.php';
        ?>
    <?php else: ?>
        <?php include __DIR__ . '/../pages/student/includes/sidebar.php'; ?>
    <?php endif; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/theme/visual-studio.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --dark-bg: #1e1e1e;
            --sidebar-bg: #252526;
            --text-light: #d4d4d4;
            --border-color: #454545;
            --success: #4ec9b0;
            --error: #f48771;
            --warning: #ce9178;
        }

        html,
        body {
            height: 100%;
            margin: 0;
        }

        .main {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            flex-shrink: 0;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
        }

        .content {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding: 0;
        }

        /* Simulator Specifics overrides */
        .simulator-container {
            display: flex;
            flex: 1;
            background: var(--dark-bg);
            color: var(--text-light);
            overflow: hidden;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Sidebar with Topics */
        .topics-sidebar {
            width: 250px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border-color);
            overflow-y: auto;
            padding: 15px;
        }

        .topics-sidebar h6 {
            color: white;
            margin-bottom: 15px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .problem-item.completed-problem {
            border-left: 3px solid var(--success);
            color: var(--success);
        }

        .problem-item.completed-problem.active {
            background: rgba(78, 201, 176, 0.1);
        }

        .locked-item {
            opacity: 0.5;
            cursor: not-allowed !important;
            color: #888;
        }

        .topic-btn {
            width: 100%;
            text-align: left;
            padding: 10px;
            margin-bottom: 8px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            color: var(--text-light);
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }

        .topic-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: #888;
        }

        .topic-btn.active {
            background: rgba(106, 90, 224, 0.2);
            border-color: #6A5AE0;
            color: white;
        }

        /* Sidebar Locking */
        .sidebar-locked {
            pointer-events: none;
            opacity: 0.5;
            filter: grayscale(100%);
        }

        /* Timer Badge */
        .timer-badge {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: white;
            padding: 5px 12px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 14px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Success Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
        }

        .modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .success-modal {
            background: #252526;
            border: 2px solid #4ec9b0;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            max-width: 400px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            transform: translateY(20px);
            transition: transform 0.3s;
        }

        .modal-overlay.active .success-modal {
            transform: translateY(0);
        }

        .success-modal i {
            font-size: 4rem;
            color: #4ec9b0;
            margin-bottom: 20px;
        }

        .success-modal h3 {
            color: white;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }

        .success-modal p {
            color: #d4d4d4;
            margin-bottom: 25px;
            font-size: 1.1rem;
        }

        .success-modal .time-taken {
            font-size: 1.5rem;
            color: #4ec9b0;
            font-family: monospace;
            font-weight: bold;
            display: block;
            margin-top: 10px;
        }

        .success-modal button {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: white;
            border: none;
            padding: 10px 30px;
            font-size: 1.1rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.2s;
        }

        .success-modal button:hover {
            opacity: 0.88;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .header {
            background: var(--sidebar-bg);
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h3 {
            margin: 0;
            font-size: 18px;
        }

        .difficulty-badge {
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .difficulty-beginner {
            background: rgba(76, 201, 176, 0.2);
            color: var(--success);
        }

        .difficulty-intermediate {
            background: rgba(206, 145, 120, 0.2);
            color: var(--warning);
        }

        .problems-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            min-height: 0;
        }

        /* Problems list */
        .problems-list {
            width: 200px;
            background: #1a1a1a;
            border-right: 1px solid var(--border-color);
            overflow-y: auto;
            padding: 10px;
        }

        .problem-item {
            padding: 8px;
            margin-bottom: 8px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s;
        }

        .problem-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .problem-item.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        /* Editor and Output */
        .editor-panel {
            flex: 1;
            width: 100%;
            min-height: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .problem-description {
            padding: 15px;
            background: var(--sidebar-bg);
            border-bottom: 1px solid var(--border-color);
            font-size: 13px;
            line-height: 1.5;
            flex-shrink: 0;
        }

        .editor-wrapper {
            flex: 1;
            width: 100%;
            min-height: 0;
            display: flex;
            gap: 10px;
            padding: 10px;
            overflow: hidden;
        }

        .gui-preview {
            width: 280px;
            background: #2d2d30;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            display: none;
            flex-direction: column;
        }

        .gui-preview.active {
            display: flex;
        }

        .gui-preview-header {
            background: var(--sidebar-bg);
            padding: 10px;
            border-bottom: 1px solid var(--border-color);
            font-size: 12px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .demo-btn {
            background: rgba(78, 201, 176, 0.2);
            border: 1px solid var(--success);
            color: var(--success);
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .demo-btn:hover:not(:disabled) {
            background: rgba(78, 201, 176, 0.3);
        }

        .demo-btn:disabled {
            background: rgba(100, 100, 100, 0.2);
            border-color: #666;
            color: #666;
            cursor: not-allowed;
            opacity: 0.5;
        }

        .gui-preview-content {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
        }

        .gui-form {
            background: #f0f0f0;
            border: 2px solid #0078d4;
            border-radius: 4px;
            padding: 20px;
            font-family: 'Segoe UI', sans-serif;
            min-height: 300px;
            transition: opacity 0.2s ease-in-out;
        }

        .gui-form.disabled-preview {
            opacity: 0.55 !important;
            pointer-events: none !important;
            cursor: not-allowed !important;
        }

        .gui-form.disabled-preview * {
            pointer-events: none !important;
            cursor: not-allowed !important;
        }

        .gui-form-title {
            background: #0078d4;
            color: white;
            padding: 8px;
            margin: -20px -20px 15px -20px;
            border-radius: 2px 2px 0 0;
            font-size: 13px;
            font-weight: bold;
        }

        .gui-button {
            background: #e1e1e1;
            border: 1px solid #adadad;
            padding: 6px 12px;
            border-radius: 3px;
            font-size: 12px;
            color: #000;
            cursor: pointer;
            display: inline-block;
            margin: 5px 5px 5px 0;
        }

        .gui-button:hover {
            background: #bee6fd;
            border-color: #0078d4;
        }

        .gui-label {
            color: #000;
            font-size: 12px;
            margin: 8px 0;
            display: block;
        }

        .gui-textbox {
            background: white;
            border: 1px solid #ababab;
            padding: 4px 6px;
            font-size: 12px;
            width: 200px;
            display: block;
            margin: 5px 0;
            color: #000;
        }

        .gui-checkbox {
            margin: 8px 0;
            color: #000;
            font-size: 12px;
        }

        .gui-checkbox input {
            margin-right: 5px;
        }

        .gui-radio {
            margin: 5px 0;
            color: #000;
            font-size: 12px;
        }

        .gui-radio input {
            margin-right: 5px;
        }

        .gui-listbox {
            background: white;
            border: 1px solid #ababab;
            padding: 5px;
            font-size: 12px;
            width: 200px;
            height: 100px;
            overflow-y: auto;
            color: #000;
        }

        .gui-listbox-item {
            padding: 3px 5px;
            cursor: pointer;
        }

        .gui-listbox-item:hover {
            background: #bee6fd;
        }

        .gui-listbox-item.selected {
            background: #0078d4;
            color: white;
        }

        /* Problem Brief / Machine Problem View */
        .problem-brief-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: var(--dark-bg);
            padding: 40px;
            text-align: center;
            overflow-y: auto;
            min-height: 0;
        }

        .problem-brief-card {
            background: var(--sidebar-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 30px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .problem-brief-title {
            font-size: 1.5rem;
            color: white;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .problem-brief-desc {
            font-size: 1rem;
            color: #bbb;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .problem-brief-expected {
            background: rgba(0, 0, 0, 0.2);
            padding: 15px;
            border-radius: 6px;
            border-left: 3px solid #6A5AE0;
            margin-bottom: 25px;
            text-align: left;
            font-family: monospace;
            color: #ddd;
        }

        .btn-start-coding {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: white;
            border: none;
            padding: 12px 24px;
            font-size: 1.1rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-start-coding:hover {
            opacity: 0.88;
            transform: translateY(-2px);
        }

        .code-editor {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--dark-bg);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            overflow: hidden;
        }

        .CodeMirror {
            height: 100% !important;
            font-family: 'Courier New', monospace !important;
            font-size: 13px !important;
        }

        .output-panel {
            width: 250px;
            min-width: 0;
            background: #1a1a1a;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            display: flex;
            flex-direction: column;
        }

        .output-header {
            background: var(--sidebar-bg);
            padding: 10px;
            border-bottom: 1px solid var(--border-color);
            font-size: 12px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .output-content {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            font-size: 12px;
            font-family: 'Courier New', monospace;
        }

        .output-success {
            color: var(--success);
        }

        .output-error {
            color: var(--error);
        }

        .output-warning {
            color: var(--warning);
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 10px;
            background: var(--sidebar-bg);
            border-top: 1px solid var(--border-color);
        }

        .button-group .btn-sm {
            flex: 1 1 80px;
        }

        .btn-sm {
            flex: 1;
            padding: 8px;
            font-size: 12px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-run {
            background: var(--success);
            color: black;
            font-weight: bold;
        }

        .btn-run:hover {
            background: #5edcc4;
        }

        .btn-validate {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: white;
        }

        .btn-validate:hover {
            opacity: 0.88;
        }

        .btn-hint {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-light);
        }

        .btn-hint:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .hint-box {
            background: rgba(206, 145, 120, 0.1);
            border: 1px solid var(--warning);
            padding: 10px;
            margin-top: 10px;
            border-radius: 4px;
            font-size: 12px;
            color: var(--warning);
        }

        /* ── Comic Hint Popup ── */
        .hint-comic-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 2000;
            display: flex;
            align-items: flex-end;
            /* Ground the character */
            justify-content: center;
            padding: 0 40px 40px 40px;
            /* Added bottom padding to prevent cutting off the name tag */
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .hint-comic-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .hint-comic-scene {
            display: flex;
            align-items: flex-end;
            /* Ground both items so they align properly */
            flex-direction: row-reverse;
            /* Character left, Bubble right */
            gap: 15px;
            transform: translateY(60px);
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            width: 100%;
            max-width: 1000px;
            justify-content: center;
        }

        .hint-comic-overlay.active .hint-comic-scene {
            transform: translateY(0);
        }

        .hint-character {
            width: 450px;
            /* Made even taller as requested */
            flex-shrink: 0;
            filter: drop-shadow(0 15px 35px rgba(0, 0, 0, 0.5));
            animation: charBounce 0.6s ease forwards;
        }

        @keyframes charBounce {
            0% {
                transform: translateY(20px) scale(0.9);
                opacity: 0;
            }

            60% {
                transform: translateY(-8px) scale(1.04);
                opacity: 1;
            }

            100% {
                transform: translateY(0) scale(1);
                opacity: 1;
            }
        }

        .hint-bubble-wrap {
            position: relative;
            margin-bottom: 240px;
            /* Adjusted to match taller character head height */
            z-index: 10;
            flex: 1;
            /* Allow bubble to take up remaining space */
            max-width: 550px;
        }

        /* Comic tail pointing left toward character */
        .hint-bubble-wrap::after {
            content: '';
            position: absolute;
            bottom: 40px;
            /* Tail at the bottom section of the bubble */
            left: -18px;
            width: 0;
            height: 0;
            border-top: 12px solid transparent;
            border-bottom: 12px solid transparent;
            border-right: 18px solid rgba(255, 255, 255, 0.25);
            filter: drop-shadow(-2px 2px 3px rgba(0, 0, 0, 0.15));
        }

        .hint-bubble {
            background: rgba(255, 255, 255, 0.13);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            border-radius: 22px;
            padding: 30px 35px;
            max-width: 100%;
            min-width: 300px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.2);
            position: relative;
        }

        .hint-bubble-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #fbbf24;
            margin-bottom: 10px;
        }

        .hint-bubble-label span {
            font-size: 15px;
        }

        .hint-bubble-text {
            font-size: 16px;
            color: #fff;
            line-height: 1.6;
            font-family: 'Segoe UI', sans-serif;
            font-weight: 500;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
        }

        .hint-bubble-close {
            position: absolute;
            top: 10px;
            right: 12px;
            background: rgba(255, 255, 255, 0.15);
            border: none;
            color: #fff;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .hint-bubble-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .hint-name-tag {
            font-size: 18px;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            padding: 6px 24px;
            border-radius: 12px;
            text-align: center;
            margin-top: -30px;
            letter-spacing: 0.05em;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 20;
        }

        .solution-box {
            background: rgba(78, 201, 176, 0.1);
            border: 1px solid var(--success);
            padding: 10px;
            margin-top: 10px;
            border-radius: 4px;
            font-size: 12px;
            color: var(--success);
            max-height: 200px;
            overflow-y: auto;
        }

        .validation-result {
            padding: 8px;
            margin: 5px 0;
            border-radius: 4px;
            font-size: 11px;
        }

        .validation-success {
            background: rgba(78, 201, 176, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }

        .validation-error {
            background: rgba(244, 135, 113, 0.1);
            border: 1px solid var(--error);
            color: var(--error);
        }

        /* ── Problems Rectangle Cards Bar Styles ── */
        .problems-cards-wrapper {
            position: relative;
            width: 100%;
            flex-shrink: 0;
            padding: 10px 14px;
            background: rgba(15, 23, 42, 0.75);
            border-bottom: 1px solid var(--border-color);
            z-index: 100;
        }

        .problems-cards-container {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            overflow-y: hidden;
            padding-bottom: 4px;
            scrollbar-width: thin;
            scrollbar-color: rgba(106, 90, 224, 0.5) rgba(15, 23, 42, 0.4);
            align-items: stretch;
        }

        .problems-cards-container::-webkit-scrollbar {
            height: 6px;
        }

        .problems-cards-container::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.4);
            border-radius: 4px;
        }

        .problems-cards-container::-webkit-scrollbar-thumb {
            background: rgba(106, 90, 224, 0.5);
            border-radius: 4px;
        }

        .problems-cards-container::-webkit-scrollbar-thumb:hover {
            background: rgba(106, 90, 224, 0.8);
        }

        .problem-card {
            flex: 1 1 0;
            min-width: 170px;
            max-width: 260px;
            background: #1e1b4b;
            border: 1.5px solid rgba(106, 90, 224, 0.35);
            border-radius: 10px;
            padding: 9px 12px;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 6px;
            user-select: none;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.25);
            position: relative;
            overflow: hidden;
        }

        .problem-card:hover {
            transform: translateY(-2px);
            border-color: #818cf8;
            background: #272268;
            box-shadow: 0 6px 16px rgba(106, 90, 224, 0.3);
        }

        .problem-card.active {
            background: linear-gradient(135deg, rgba(106, 90, 224, 0.42), rgba(79, 140, 255, 0.25));
            border-color: #6A5AE0;
            border-width: 2px;
            box-shadow: 0 0 0 1px #6A5AE0, 0 8px 20px rgba(106, 90, 224, 0.4);
        }

        .problem-card.completed {
            border-color: rgba(34, 197, 94, 0.45);
            background: rgba(34, 197, 94, 0.08);
        }

        .problem-card.completed:hover {
            border-color: #22c55e;
            background: rgba(34, 197, 94, 0.16);
            box-shadow: 0 6px 16px rgba(34, 197, 94, 0.25);
        }

        .problem-card.completed.active {
            border-color: #22c55e;
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.22), rgba(16, 185, 129, 0.12));
            box-shadow: 0 0 0 1px #22c55e, 0 8px 20px rgba(34, 197, 94, 0.35);
        }

        .problem-card.locked-card {
            opacity: 0.5;
            cursor: not-allowed;
            background: rgba(30, 41, 59, 0.45) !important;
            border: 1.5px dashed rgba(148, 163, 184, 0.25) !important;
            transform: none !important;
            box-shadow: none !important;
        }

        .problem-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 0.75rem;
        }

        .problem-card-num {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            color: #a5b4fc;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .problem-card.completed .problem-card-num {
            color: #4ade80;
        }

        .problem-card.locked-card .problem-card-num {
            color: #64748b;
        }

        .problem-card-badge {
            font-size: 0.68rem;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .problem-card-badge.badge-done {
            background: rgba(34, 197, 94, 0.2);
            color: #4ade80;
            border: 1px solid rgba(34, 197, 94, 0.35);
        }

        .problem-card-badge.badge-active {
            background: rgba(106, 90, 224, 0.35);
            color: #c7d2fe;
            border: 1px solid rgba(106, 90, 224, 0.55);
        }

        .problem-card-badge.badge-ready {
            background: rgba(99, 102, 241, 0.15);
            color: #a5b4fc;
            border: 1px solid rgba(99, 102, 241, 0.25);
        }

        .problem-card-badge.badge-locked {
            background: rgba(100, 116, 139, 0.2);
            color: #94a3b8;
            border: 1px solid rgba(100, 116, 139, 0.2);
        }

        .problem-card-title {
            font-size: 0.85rem;
            font-weight: 600;
            color: #f1f5f9;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }

        .problem-card.completed .problem-card-title {
            color: #ffffff;
        }

        .problem-card.locked-card .problem-card-title {
            color: #64748b;
        }

        @media (max-width: 1200px) {
            .topics-sidebar {
                width: 200px;
            }

            .problems-list {
                width: 150px;
            }

            .output-panel {
                width: 200px;
            }
        }

        /* ── Pure Mobile Responsiveness Layout Engine (<= 992px) ── */
        @media (max-width: 992px) {

            html,
            body {
                height: auto !important;
                min-height: 100vh !important;
                overflow-x: hidden !important;
                overflow-y: auto !important;
            }

            .main {
                height: auto !important;
                min-height: 100vh !important;
            }

            .content {
                overflow: visible !important;
            }

            .simulator-container {
                flex-direction: column !important;
                height: auto !important;
                overflow: visible !important;
            }

            /* Navigation Links inside Sidebar on Mobile */
            #topbarLinks {
                flex-direction: row !important;
                gap: 8px !important;
                margin-bottom: 8px !important;
                padding-bottom: 8px !important;
                width: 100% !important;
            }

            #topbarLinks a {
                flex: 1 !important;
                justify-content: center !important;
                padding: 6px 10px !important;
                font-size: 11px !important;
                white-space: nowrap !important;
            }

            /* Topics Sidebar on Mobile */
            .topics-sidebar {
                width: 100% !important;
                height: auto !important;
                border-right: none !important;
                border-bottom: 1px solid var(--border-color) !important;
                padding: 10px 12px !important;
                display: flex !important;
                flex-direction: column !important;
            }

            .topics-sidebar h6 {
                margin-bottom: 6px !important;
                font-size: 11px !important;
                letter-spacing: 1px !important;
            }

            #topicsContainer {
                display: flex !important;
                flex-direction: row !important;
                overflow-x: auto !important;
                gap: 8px !important;
                padding-bottom: 6px !important;
                width: 100% !important;
                -webkit-overflow-scrolling: touch;
            }

            .topic-btn {
                flex: 0 0 auto !important;
                min-width: 140px !important;
                padding: 8px 12px !important;
                margin-bottom: 0 !important;
                font-size: 12px !important;
                border-radius: 8px !important;
            }

            /* Problems Bar on Mobile */
            .problems-container {
                flex-direction: column !important;
                height: auto !important;
                overflow: visible !important;
            }

            .problems-list {
                width: 100% !important;
                height: auto !important;
                max-height: 140px !important;
                border-right: none !important;
                border-bottom: 1px solid var(--border-color) !important;
                display: flex !important;
                flex-direction: row !important;
                overflow-x: auto !important;
                gap: 8px !important;
                padding: 8px 12px !important;
                -webkit-overflow-scrolling: touch;
            }

            .problems-cards-wrapper {
                padding: 8px 10px !important;
            }

            .problems-cards-container {
                gap: 8px !important;
                -webkit-overflow-scrolling: touch;
            }

            .problem-card {
                flex: 0 0 auto !important;
                min-width: 155px !important;
            }

            .problem-btn,
            .problem-item {
                flex: 0 0 auto !important;
                min-width: 140px !important;
                padding: 8px 10px !important;
                margin-bottom: 0 !important;
                white-space: normal !important;
                text-align: left !important;
                border-radius: 8px !important;
            }

            /* Main Content & Headers */
            .main-content {
                width: 100% !important;
                height: auto !important;
            }

            .header {
                padding: 12px 15px !important;
                flex-wrap: wrap !important;
                gap: 10px !important;
            }

            .header h3 {
                font-size: 16px !important;
            }

            .problem-description {
                padding: 12px 15px !important;
                font-size: 12px !important;
            }

            /* Editor Panel Stack on Mobile */
            .editor-panel {
                height: auto !important;
                overflow: visible !important;
            }

            .editor-wrapper {
                flex-direction: column !important;
                height: auto !important;
                gap: 12px !important;
                padding: 10px !important;
            }

            .gui-preview {
                width: 100% !important;
                height: auto !important;
                min-height: 250px !important;
                border-right: none !important;
                border: 1px solid var(--border-color) !important;
                border-radius: 8px !important;
            }

            .code-editor {
                width: 100% !important;
                height: 320px !important;
                border-radius: 8px !important;
            }

            .CodeMirror {
                height: 320px !important;
                font-size: 13px !important;
            }

            .output-panel {
                width: 100% !important;
                height: 250px !important;
                border-radius: 8px !important;
            }

            .button-group {
                flex-wrap: wrap !important;
                gap: 6px !important;
                padding: 8px !important;
            }

            .btn-sm {
                padding: 8px 12px !important;
                font-size: 12px !important;
                border-radius: 6px !important;
                min-height: 38px !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 4px !important;
            }

            /* Brief Card & Overlays */
            .problem-brief-container {
                padding: 15px 10px !important;
            }

            .problem-brief-card {
                padding: 18px 12px !important;
            }

            .problem-brief-title {
                font-size: 1.2rem !important;
            }

            .problem-brief-desc {
                font-size: 0.88rem !important;
            }

            .hint-comic-overlay {
                padding: 15px !important;
                align-items: center !important;
                justify-content: center !important;
            }

            .hint-comic-scene {
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                transform: none !important;
                margin-top: 0 !important;
                max-height: 90vh !important;
                overflow-y: auto !important;
                width: 100% !important;
            }

            .hint-bubble-wrap {
                margin-bottom: 12px !important;
                width: 95% !important;
                max-width: 360px !important;
                padding: 16px !important;
            }

            .hint-bubble-wrap::after {
                display: none !important;
            }

            .hint-character {
                width: 240px !important;
                max-width: 85vw !important;
                height: auto !important;
            }
        }

        /* ── Theme Toggle Button & Light/Dark Mode Styles ── */
        .theme-toggle-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-light);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        .theme-toggle-btn:hover {
            background: rgba(106, 90, 224, 0.25);
            border-color: #6A5AE0;
            color: #ffffff;
        }

        .theme-toggle-btn i {
            color: #fbbf24;
            font-size: 13px;
        }

        /* Default Dark Mode CodeMirror Styling */
        .CodeMirror {
            background: #1e1e1e !important;
            color: #d4d4d4 !important;
        }

        .CodeMirror-gutters {
            background: #252526 !important;
            border-right: 1px solid #454545 !important;
        }

        .CodeMirror-linenumber {
            color: #858585 !important;
        }

        .CodeMirror-cursor {
            border-left: 1.5px solid #ffffff !important;
        }

        .CodeMirror-selected {
            background: rgba(106, 90, 224, 0.3) !important;
        }

        .cm-s-visual-studio .cm-keyword { color: #569cd6 !important; }
        .cm-s-visual-studio .cm-string { color: #ce9178 !important; }
        .cm-s-visual-studio .cm-comment { color: #6a9955 !important; }
        .cm-s-visual-studio .cm-number { color: #b5cea8 !important; }
        .cm-s-visual-studio .cm-variable { color: #9cdcfe !important; }

        /* Light Mode Variables & Overrides */
        body.sim-light-mode {
            --dark-bg: #f4f6fb;
            --sidebar-bg: #ffffff;
            --text-light: #1e293b;
            --border-color: #dbe2ef;
            --success: #059669;
            --error: #dc2626;
            --warning: #d97706;
        }

        body.sim-light-mode .theme-toggle-btn {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: #1e293b;
        }

        body.sim-light-mode .theme-toggle-btn:hover {
            background: #eef2ff;
            border-color: #6A5AE0;
            color: #4f46e5;
        }

        body.sim-light-mode .theme-toggle-btn i {
            color: #6A5AE0;
        }

        body.sim-light-mode .timer-badge {
            background: linear-gradient(135deg, #4f46e5, #2563eb);
            color: #ffffff;
            border: 1px solid #3730a3;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.28);
        }

        body.sim-light-mode .timer-badge i,
        body.sim-light-mode .timer-badge span {
            color: #ffffff;
        }

        body.sim-light-mode .topics-sidebar h6 {
            color: #475569;
        }

        body.sim-light-mode #topbarLinks a {
            background: #f1f5f9 !important;
            color: #1e293b !important;
            border-color: #cbd5e1 !important;
        }

        body.sim-light-mode #topbarLinks a:hover {
            background: #e2e8f0 !important;
        }

        body.sim-light-mode .topic-btn {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #1e293b;
        }

        body.sim-light-mode .topic-btn small {
            color: #64748b !important;
        }

        body.sim-light-mode .topic-btn:hover {
            background: #eef2ff;
            border-color: #a5b4fc;
        }

        body.sim-light-mode .topic-btn.active {
            background: rgba(106, 90, 224, 0.12);
            border-color: #6A5AE0;
            color: #4f46e5;
        }

        body.sim-light-mode .header h3 {
            color: #1e293b;
        }

        body.sim-light-mode #topicDesc {
            color: #64748b !important;
        }

        body.sim-light-mode .problems-cards-wrapper {
            background: #eef2ff;
            border-bottom-color: #dbe2ef;
        }

        body.sim-light-mode .problems-cards-container::-webkit-scrollbar-track {
            background: #e2e8f0;
        }

        body.sim-light-mode .problems-cards-container::-webkit-scrollbar-thumb {
            background: #c7d2fe;
        }

        body.sim-light-mode .problem-card {
            background: #ffffff;
            border-color: #cbd5e1;
            box-shadow: 0 2px 8px rgba(106, 90, 224, 0.08);
        }

        body.sim-light-mode .problem-card:hover {
            background: #f8fafc;
            border-color: #6A5AE0;
            box-shadow: 0 4px 14px rgba(106, 90, 224, 0.15);
        }

        body.sim-light-mode .problem-card.active {
            background: linear-gradient(135deg, rgba(106, 90, 224, 0.12), rgba(79, 140, 255, 0.08));
            border-color: #6A5AE0;
            box-shadow: 0 0 0 1px #6A5AE0, 0 6px 16px rgba(106, 90, 224, 0.18);
        }

        body.sim-light-mode .problem-card.completed {
            background: rgba(34, 197, 94, 0.06);
            border-color: rgba(34, 197, 94, 0.45);
        }

        body.sim-light-mode .problem-card.completed.active {
            border-color: #16a34a;
            background: rgba(34, 197, 94, 0.14);
        }

        body.sim-light-mode .problem-card.locked-card {
            background: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
        }

        body.sim-light-mode .problem-card-num {
            color: #4338ca !important;
        }

        body.sim-light-mode .problem-card.completed .problem-card-num {
            color: #047857 !important;
        }

        body.sim-light-mode .problem-card.locked-card .problem-card-num {
            color: #64748b !important;
        }

        body.sim-light-mode .problem-card-title,
        body.sim-light-mode .problem-card .problem-card-title,
        body.sim-light-mode .problem-card.completed .problem-card-title,
        body.sim-light-mode .problem-card.active .problem-card-title,
        body.sim-light-mode .problem-card.completed.active .problem-card-title {
            color: #0f172a !important;
            font-weight: 700;
        }

        body.sim-light-mode .problem-card.locked-card .problem-card-title {
            color: #64748b !important;
            font-weight: 600;
        }

        body.sim-light-mode .problem-card-badge.badge-done {
            background: rgba(16, 185, 129, 0.15);
            color: #047857;
            border-color: rgba(16, 185, 129, 0.4);
            font-weight: 700;
        }

        body.sim-light-mode .problem-card-badge.badge-active {
            background: rgba(99, 102, 241, 0.15);
            color: #4338ca;
            border-color: rgba(99, 102, 241, 0.4);
            font-weight: 700;
        }

        body.sim-light-mode .problem-card-badge.badge-ready {
            background: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
            font-weight: 600;
        }

        body.sim-light-mode .problem-card-badge.badge-locked {
            background: #f1f5f9;
            color: #64748b;
            border-color: #cbd5e1;
            font-weight: 600;
        }

        body.sim-light-mode .problem-brief-card {
            background: #ffffff;
            border-color: #dbe2ef;
            box-shadow: 0 8px 24px rgba(106, 90, 224, 0.08);
        }

        body.sim-light-mode .problem-brief-title {
            color: #1e293b;
        }

        body.sim-light-mode .problem-brief-desc {
            color: #475569;
        }

        body.sim-light-mode .problem-brief-expected {
            background: #f8fafc;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #6A5AE0;
        }

        body.sim-light-mode .problem-brief-expected strong {
            color: #1e293b !important;
        }

        body.sim-light-mode .problem-description {
            background: #ffffff;
            color: #1e293b;
            border-bottom-color: #dbe2ef;
        }

        body.sim-light-mode .gui-preview {
            background: #f8fafc;
            border-color: #dbe2ef;
        }

        body.sim-light-mode .output-panel {
            background: #ffffff;
            border-color: #dbe2ef;
        }

        body.sim-light-mode .output-content {
            color: #1e293b;
        }

        body.sim-light-mode .btn-hint {
            background: #f1f5f9;
            color: #334155;
            border-color: #cbd5e1;
        }

        body.sim-light-mode .btn-hint:hover {
            background: #e2e8f0;
        }

        body.sim-light-mode .btn-run {
            background: #10b981;
            color: #ffffff;
        }

        body.sim-light-mode .success-modal {
            background: #ffffff;
            color: #1e293b;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.18);
        }

        body.sim-light-mode .success-modal h3 {
            color: #1e293b;
        }

        body.sim-light-mode .success-modal p {
            color: #475569;
        }

        body.sim-light-mode .CodeMirror {
            background: #ffffff !important;
            color: #1e293b !important;
        }

        body.sim-light-mode .CodeMirror-gutters {
            background: #f8fafc !important;
            border-right: 1px solid #e2e8f0 !important;
        }

        body.sim-light-mode .CodeMirror-linenumber {
            color: #64748b !important;
        }

        body.sim-light-mode .CodeMirror-cursor {
            border-left: 1.5px solid #1e293b !important;
        }

        body.sim-light-mode .CodeMirror-selected {
            background: rgba(106, 90, 224, 0.16) !important;
        }

        body.sim-light-mode .cm-s-visual-studio .cm-keyword { color: #0000ff !important; }
        body.sim-light-mode .cm-s-visual-studio .cm-string { color: #a31515 !important; }
        body.sim-light-mode .cm-s-visual-studio .cm-comment { color: #008000 !important; }
        body.sim-light-mode .cm-s-visual-studio .cm-number { color: #098658 !important; }
        body.sim-light-mode .cm-s-visual-studio .cm-variable { color: #1e293b !important; }
    </style>
</head>

<body>
    <div class="main">


        <div class="content">
            <div class="simulator-container">
                <!-- Sidebar with Topics -->
                <div class="topics-sidebar">
                    <div id="topbarLinks"
                        style="display:flex; flex-direction:column; gap:6px; margin-bottom:14px; padding-bottom:10px; border-bottom:1px solid var(--border-color);">
                        <?php if ($is_teacher): ?>
                            <a href="<?= BASE_URL ?>pages/teacher/simulation_answers.php"
                                style="display:inline-flex;align-items:center;justify-content:center;gap:0.4rem;background:rgba(255,255,255,0.06);border:1px solid var(--border-color);color:#fff;text-decoration:none;font-size:0.78rem;font-weight:600;padding:0.45rem 0.75rem;border-radius:8px;transition:all 0.2s;">
                                <i class="fas fa-arrow-left"></i> Back to Teacher Answer Keys
                            </a>
                            <button onclick="toggleTeacherSubmissions()"
                                style="display:inline-flex;align-items:center;justify-content:center;gap:0.4rem;background:#6A5AE0;border:1px solid #4F8CFF;color:#fff;font-size:0.78rem;font-weight:600;padding:0.45rem 0.75rem;border-radius:8px;cursor:pointer;transition:all 0.2s;margin-top:6px;width:100%;">
                                <i class="fas fa-user-shield"></i> Student Submissions
                            </button>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $course_id ?>"
                                style="display:inline-flex;align-items:center;justify-content:center;gap:0.4rem;background:rgba(255,255,255,0.06);border:1px solid var(--border-color);color:#fff;text-decoration:none;font-size:0.78rem;font-weight:600;padding:0.45rem 0.75rem;border-radius:8px;transition:all 0.2s;">
                                <i class="fas fa-arrow-left"></i> Back to Course
                            </a>
                        <?php endif; ?>
                    </div>
                    <h6>Topics</h6>
                    <div id="topicsContainer"></div>
                </div>

                <!-- Main Content -->
                <div class="main-content">
                    <!-- Header -->
                    <div class="header">
                        <div>
                            <h3 id="topicTitle">Select a Topic</h3>
                            <small id="topicDesc" style="color: #999;"></small>
                        </div>
                        <div style="display:flex; gap:10px; align-items:center;">
                            <button type="button" id="simThemeToggleBtn" class="theme-toggle-btn" onclick="toggleSimTheme()" title="Switch between Light and Dark Mode">
                                <i class="fas fa-sun" id="simThemeIcon"></i>
                                <span id="simThemeLabel">Light Mode</span>
                            </button>
                            <span id="difficultyBadge" class="difficulty-badge" style="display:none;"></span>
                            <div id="codingTimer" class="timer-badge" style="display:none;"
                                title="Tab Switches (Anti-Cheat)">
                                <i class="fas fa-eye-slash"></i> <span id="timerText">0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Problems and Editor -->
                    <div class="problems-container">
                        <!-- Problems Rectangle Cards Bar -->
                        <div class="problems-cards-wrapper" id="problemsCardsWrapper" style="display:none;">
                            <div class="problems-cards-container" id="problemsCardsContainer"></div>
                        </div>

                        <!-- Editor Panel -->
                        <div class="editor-panel">
                            <div class="problem-description" id="problemDesc" style="display:none;"></div>

                            <!-- Machine Problem Brief View -->
                            <div class="problem-brief-container" id="problemBrief"
                                style="display:none; flex-direction:column; gap:15px; width:100%;">
                                <?php if ($is_teacher): ?>
                                    <!-- Teacher Solution Box -->
                                    <div class="teacher-answer-box"
                                        style="background:#0f172a; border:2px solid #22c55e; border-radius:14px; padding:1.25rem; width:100%; box-shadow: 0 8px 24px rgba(34,197,94,0.15);">
                                        <div
                                            style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.75rem;">
                                            <div
                                                style="font-weight:700; color:#4ade80; font-size:0.95rem; display:flex; align-items:center; gap:0.5rem;">
                                                <i class="fas fa-key"></i> RIGHT ANSWER SOLUTION (TEACHER KEY)
                                            </div>
                                            <button class="btn-sm" onclick="loadSolutionIntoEditor()"
                                                style="background:#22c55e; color:white; border:none; padding:0.4rem 0.9rem; border-radius:8px; font-weight:700; cursor:pointer;">
                                                <i class="fas fa-code"></i> Load Solution into Editor
                                            </button>
                                        </div>
                                        <pre id="teacherBriefSolutionText"
                                            style="background:#1e293b; color:#a5d6ff; padding:1rem; border-radius:8px; font-family:Consolas, monospace; font-size:0.9rem; margin:0; overflow-x:auto; white-space:pre-wrap; border:1px solid rgba(255,255,255,0.1);"></pre>
                                    </div>
                                <?php endif; ?>

                                <div class="problem-brief-card" style="width:100%;">
                                    <i class="fas fa-laptop-code"
                                        style="font-size: 3rem; color: #6A5AE0; margin-bottom: 15px;"></i>
                                    <h2 class="problem-brief-title" id="briefTitle">Problem Title</h2>
                                    <p class="problem-brief-desc" id="briefDesc">Problem Description</p>
                                    <div class="problem-brief-expected">
                                        <strong
                                            style="color: white; display: block; margin-bottom: 5px; font-family: sans-serif;">Expected
                                            Output:</strong>
                                        <span id="briefExpected"></span>
                                    </div>
                                    <button class="btn-start-coding" onclick="startCoding()">
                                        <i class="fas fa-play"></i>
                                        <?= $is_teacher ? 'Open Editor & Test Code' : 'Start Solving' ?>
                                    </button>
                                </div>
                            </div>

                            <div class="editor-wrapper" id="editorWrapper" style="display:none;">
                                <!-- GUI Preview Panel -->
                                <div class="gui-preview" id="guiPreview">
                                    <div class="gui-preview-header">
                                        <span>📱 Form Preview</span>
                                        <button class="demo-btn" id="demoBtn" onclick="runGUIDemo()"
                                            title="Run your code first to enable demo" disabled>▶ Demo</button>
                                    </div>
                                    <div id="guiToolbox"
                                        style="display:none; background:#e0e0e0; padding:5px; border-bottom:1px solid #ccc; flex-wrap:wrap; gap:5px; align-items:center;">
                                        <span
                                            style="font-size:10px; font-weight:bold; color:#333; margin-right:5px;">Toolbox:</span>
                                        <button class="btn-sm"
                                            style="flex:none; padding:3px 6px; font-size:10px; background:#fff; border:1px solid #aaa;"
                                            onclick="addGuiComponent('Button')">+ Button</button>
                                        <button class="btn-sm"
                                            style="flex:none; padding:3px 6px; font-size:10px; background:#fff; border:1px solid #aaa;"
                                            onclick="addGuiComponent('TextBox')">+ TextBox</button>
                                        <button class="btn-sm"
                                            style="flex:none; padding:3px 6px; font-size:10px; background:#fff; border:1px solid #aaa;"
                                            onclick="addGuiComponent('Label')">+ Label</button>
                                        <button class="btn-sm"
                                            style="flex:none; padding:3px 6px; font-size:10px; background:#fff; border:1px solid #aaa;"
                                            onclick="addGuiComponent('CheckBox')">+ CheckBox</button>
                                    </div>
                                    <div class="gui-preview-content" id="guiPreviewContent">
                                        <!-- Dynamic GUI preview will be inserted here -->
                                    </div>
                                </div>

                                <div class="code-editor">
                                    <textarea id="codeEditor" placeholder="Write your VB.NET code here..."></textarea>
                                </div>

                                <div class="output-panel">
                                    <div class="output-header">
                                        <span>Output & Validation</span>
                                        <button class="btn-hint" onclick="clearOutput()"
                                            style="flex:0; padding: 4px 8px; font-size: 11px;">Clear</button>
                                    </div>
                                    <div class="output-content" id="outputContent">
                                        Ready to execute...
                                    </div>
                                    <div class="button-group">
                                        <?php if ($is_teacher): ?>
                                            <button class="btn-sm" onclick="loadSolutionIntoEditor()"
                                                style="background:#22c55e; color:white; border:none; padding:8px 12px; border-radius:4px; font-weight:bold; cursor:pointer;"
                                                title="Load the official correct answer"><i class="fas fa-key"></i> Right
                                                Answer</button>
                                        <?php endif; ?>
                                        <button class="btn-sm btn-run" onclick="runCode()">▶ Run</button>
                                        <button class="btn-sm btn-validate" onclick="validateCode()">✓ Validate</button>
                                        <button class="btn-sm btn-hint" onclick="toggleHint()">💡 Hint</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Comic Hint Popup -->
    <div class="hint-comic-overlay" id="hintComicOverlay" onclick="closeHintComic(event)">
        <div class="hint-comic-scene">
            <!-- Speech Bubble -->
            <div class="hint-bubble-wrap">
                <div class="hint-bubble">
                    <button class="hint-bubble-close" onclick="hideHintComic()" title="Close">✕</button>
                    <div class="hint-bubble-label">
                        <span>💡</span> Hint from Prof. Vicente
                    </div>
                    <div class="hint-bubble-text" id="hintComicText">
                        <!-- hint text injected here -->
                    </div>
                </div>
            </div>
            <!-- Character Image -->
            <div style="display:flex;flex-direction:column;align-items:center;">
                <img src="<?= BASE_URL ?>assets/characters/char_thinking.png" class="hint-character" id="hintCharImg"
                    alt="Prof. Vicente thinking">
                <div class="hint-name-tag">Prof. Vicente</div>
            </div>
        </div>
    </div>

    <!-- Prof. Vicente Checking Overlay -->
    <div class="hint-comic-overlay" id="vicenteCheckingOverlay" style="z-index: 2500;"
        onclick="closeVicenteChecking(event)">
        <div class="hint-comic-scene" style="max-width: 480px;">
            <div class="hint-bubble-wrap">
                <div class="hint-bubble">
                    <div class="hint-bubble-label" id="vicenteCheckingTitle">
                        <span>🔍</span> Prof. Vicente is checking...
                    </div>
                    <div class="hint-bubble-text" id="vicenteCheckingText">
                        Please wait while I analyze your code and output...
                    </div>
                </div>
            </div>
            <!-- Character Image -->
            <div style="display:flex;flex-direction:column;align-items:center;">
                <img src="<?= BASE_URL ?>assets/characters/char_thinking.png" class="hint-character"
                    id="vicenteCheckingImg" alt="Prof. Vicente checking">
                <div class="hint-name-tag">Prof. Vicente</div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal">
        <div class="success-modal">
            <img src="<?= BASE_URL ?>assets/characters/char_waving.png" alt="Prof. Vicente Happy"
                style="width: 110px; height: auto; margin-bottom: 10px;">
            <h3>Code Completed!</h3>
            <p>Great job! You successfully solved the problem.</p>
            <p>Tab Switches: <span class="time-taken" id="modalTimeText"
                    style="color: #e11d48; font-weight: bold;">0</span></p>
            <div style="display:flex; gap:10px; justify-content:center; margin-top:15px;">
                <button onclick="closeSuccessModal()" style="background:#5A5980; padding:10px 20px;">Review
                    Code</button>
                <button onclick="goToNextProblem()"
                    style="background: linear-gradient(135deg,#6A5AE0,#4F8CFF); padding:10px 20px;">Next Problem
                    ➔</button>
            </div>
        </div>
    </div>

    <!-- Teacher Submissions Modal -->
    <div class="modal-overlay" id="teacherSubmissionsModal" style="z-index: 2900;">
        <div class="success-modal"
            style="max-width: 900px; width: 95%; max-height: 85vh; padding: 25px; display: flex; flex-direction: column; text-align: left; background: #1a1a2e; border: 1px solid #3f3f5a;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #3f3f5a; padding-bottom: 15px; margin-bottom: 15px;">
                <h3 style="margin: 0; color: white; display: flex; align-items: center; gap: 10px; font-size: 1.2rem;">
                    <i class="fas fa-user-shield" style="color: #6A5AE0;"></i> Student Simulation Submissions
                </h3>
                <button onclick="closeTeacherSubmissions()"
                    style="background: none; border: none; color: #aaa; font-size: 24px; cursor: pointer; padding: 0 5px; line-height: 1;">✕</button>
            </div>

            <div style="display: flex; flex: 1; min-height: 0; gap: 20px; flex-wrap: wrap;">
                <!-- Left Sidebar: Problem List -->
                <div
                    style="flex: 1; min-width: 250px; max-height: 55vh; border-right: 1px solid #3f3f5a; padding-right: 15px; overflow-y: auto;">
                    <h5
                        style="color: #aaa; margin: 0 0 10px 0; font-size: 11px; text-transform: uppercase; letter-spacing: 1px;">
                        Problems List</h5>
                    <div id="teacherProblemsList"></div>
                </div>

                <!-- Right Side: Submissions list -->
                <div
                    style="flex: 2; min-width: 350px; display: flex; flex-direction: column; min-height: 0; max-height: 55vh;">
                    <div id="teacherSelectedProblemTitle"
                        style="font-weight: 600; color: white; font-size: 15px; margin-bottom: 15px; border-bottom: 1px dashed #3f3f5a; padding-bottom: 8px;">
                        Select a problem to view student attempts
                    </div>
                    <div
                        style="flex: 1; overflow-y: auto; background: #0f0f1e; border-radius: 8px; padding: 15px; border: 1px solid #3f3f5a;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 13px; color: #ddd;">
                            <thead>
                                <tr style="border-bottom: 1px solid #3f3f5a; text-align: left;">
                                    <th style="padding: 10px 8px; color: #aaa; font-weight: 500;">Student Name</th>
                                    <th style="padding: 10px 8px; color: #aaa; font-weight: 500;">Section</th>
                                    <th style="padding: 10px 8px; color: #aaa; font-weight: 500;">Submitted At</th>
                                    <th style="padding: 10px 8px; color: #aaa; font-weight: 500; text-align: center;">
                                        Tab Switches</th>
                                    <th style="padding: 10px 8px; color: #aaa; font-weight: 500; text-align: right;">
                                        Action</th>
                                </tr>
                            </thead>
                            <tbody id="teacherSubmissionsTableBody">
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 30px; color: #888;">Select a
                                        problem from the left pane.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Code Viewer Modal -->
    <div class="modal-overlay" id="studentCodeModal" style="z-index: 3000;">
        <div class="success-modal"
            style="max-width: 600px; width: 90%; max-height: 70vh; padding: 25px; display: flex; flex-direction: column; text-align: left; background: #1a1a2e; border: 1px solid #3f3f5a;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #3f3f5a; padding-bottom: 10px; margin-bottom: 15px;">
                <h4 style="margin: 0; color: white;" id="studentCodeTitle">Student Code</h4>
                <button onclick="closeStudentCode()"
                    style="background: none; border: none; color: #aaa; font-size: 24px; cursor: pointer; padding: 0 5px; line-height: 1;">✕</button>
            </div>
            <pre id="studentCodeContent"
                style="flex: 1; overflow-y: auto; background: #0f0f1e; color: #00ff66; padding: 15px; border-radius: 6px; border: 1px solid #3f3f5a; font-family: 'Consolas', monospace; font-size: 13px; margin: 0; white-space: pre-wrap; word-break: break-all;"></pre>
        </div>
    </div>
    <!-- Custom Alert Modal -->
    <div class="modal-overlay" id="customAlertOverlay" style="z-index: 3000;">
        <div class="success-modal" style="max-width: 400px;">
            <i class="fas fa-exclamation-circle"
                style="color: #fbbf24; font-size: 40px; display: block; text-align: center; margin-bottom: 10px;"></i>
            <h3 style="margin-top: 10px; text-align: center;">Notice</h3>
            <p id="customAlertText"
                style="margin-top: 10px; margin-bottom: 20px; color: #5A5980; font-size: 14px; line-height: 1.5; text-align: center;">
            </p>
            <button onclick="closeCustomAlert()"
                style="background: linear-gradient(135deg, #6A5AE0, #4F8CFF); color: white; border: none; padding: 10px 30px; border-radius: 6px; cursor: pointer; font-weight: 600; display: block; margin: 0 auto;">Got
                it</button>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/vb/vb.min.js"></script>
    <script src="<?= BASE_URL ?>assets/js/app-alert.js"></script>
    <script>
        const topics = <?php echo json_encode($topics); ?>;
        const completedProblems = <?php echo json_encode($completedProblems ?? []); ?>;
        const simulationAttempts = <?php echo json_encode($simulationAttempts ?? []); ?>;
        const isTeacher = <?php echo $is_teacher ? 'true' : 'false'; ?>;
        let editor;
        let currentTopic = null;
        let currentProblem = null;

        // Tab Switch State
        let tabSwitchCount = 0;
        let isCodingLocked = false;
        window.devMode = false;

        window.sessionCompleted = {};

        function isProblemSolved() {
            if (!currentProblem) return false;
            if (isTeacher) return true;
            if (completedProblems[currentProblem.id]) return true;
            if (window.sessionCompleted[currentProblem.id]) return true;
            return false;
        }

        function updateGUIFormInteractivityState() {
            const container = document.getElementById('guiPreviewContent');
            if (!container) return;

            const guiForm = container.querySelector('.gui-form');
            if (!guiForm) return;

            const solved = isProblemSolved();

            if (solved) {
                guiForm.classList.remove('disabled-preview');
                // Enable standard controls
                guiForm.querySelectorAll('input, button, select, textarea').forEach(el => {
                    el.disabled = false;
                    el.style.pointerEvents = 'auto';
                    el.style.cursor = 'default';
                });
                guiForm.querySelectorAll('.gui-button').forEach(el => {
                    el.style.pointerEvents = 'auto';
                    el.style.cursor = 'pointer';
                    el.style.opacity = '1';
                });
                guiForm.querySelectorAll('.gui-listbox-item').forEach(el => {
                    el.style.pointerEvents = 'auto';
                    el.style.cursor = 'pointer';
                });
            } else {
                guiForm.classList.add('disabled-preview');
                // Disable standard controls
                guiForm.querySelectorAll('input, button, select, textarea').forEach(el => {
                    el.disabled = true;
                    el.style.pointerEvents = 'none';
                    el.style.cursor = 'not-allowed';
                });
                guiForm.querySelectorAll('.gui-button').forEach(el => {
                    el.style.pointerEvents = 'none';
                    el.style.cursor = 'not-allowed';
                    el.style.opacity = '0.6';
                });
                guiForm.querySelectorAll('.gui-listbox-item').forEach(el => {
                    el.style.pointerEvents = 'none';
                    el.style.cursor = 'not-allowed';
                });
            }
        }

        // ── Tab Switch / Focus Loss Anti-Cheat ──
        let lastFocusLossTime = 0;
        let isUnloading = false;

        window.addEventListener('beforeunload', function () {
            isUnloading = true;
        });

        function recordFocusLoss() {
            if (!currentProblem || !isCodingLocked || isTeacher || isUnloading) return;

            const now = Date.now();
            // Prevent double-trigger within 1.5 seconds (cooldown)
            if (now - lastFocusLossTime < 1500) return;
            lastFocusLossTime = now;

            tabSwitchCount++;
            sessionStorage.setItem('sim_tabSwitches', tabSwitchCount);

            // Sync attempt tab switches with database in real-time
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update_attempt&problem_id=${encodeURIComponent(currentProblem.id)}&tab_switches=${tabSwitchCount}`
            });

            // Keep local simulationAttempts in sync
            simulationAttempts[currentProblem.id] = tabSwitchCount;

            const timerTxtEl = document.getElementById('timerText');
            if (timerTxtEl) timerTxtEl.textContent = tabSwitchCount;

            const timerBadge = document.getElementById('codingTimer');
            if (timerBadge) {
                timerBadge.style.background = '#e11d48'; // Flash red
                setTimeout(() => {
                    if (isCodingLocked) timerBadge.style.background = 'rgba(255,255,255,0.2)';
                }, 1000);
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                recordFocusLoss();
            }
        });

        window.addEventListener('blur', function () {
            recordFocusLoss();
        });

        // Load solution into editor for teachers
        function loadSolutionIntoEditor() {
            if (!currentProblem || !currentProblem.solution_code) {
                showCustomAlert('No solution code available for this problem.');
                return;
            }
            // Switch to editor view if in brief view
            document.getElementById('problemBrief').style.display = 'none';
            document.getElementById('editorWrapper').style.display = 'flex';
            document.getElementById('problemDesc').style.display = 'block';

            editor.setValue(currentProblem.solution_code);
            setTimeout(() => { editor.refresh(); }, 100);
            showCustomAlert('Loaded official Right Answer Solution into the editor!');
        }

        // Custom Alert Functions
        function showCustomAlert(msg) {
            document.getElementById('customAlertText').textContent = msg;
            document.getElementById('customAlertOverlay').classList.add('active');
        }
        function closeCustomAlert() {
            document.getElementById('customAlertOverlay').classList.remove('active');
            if (typeof editor !== 'undefined' && editor) {
                editor.focus();
            }
        }

        // Teacher Submissions Modal Control and Fetching
        function toggleTeacherSubmissions() {
            document.getElementById('teacherSubmissionsModal').classList.add('active');
            renderTeacherProblemsList();
        }

        function closeTeacherSubmissions() {
            document.getElementById('teacherSubmissionsModal').classList.remove('active');
        }

        function renderTeacherProblemsList() {
            const container = document.getElementById('teacherProblemsList');
            if (!container) return;

            let html = '';
            for (const [topicKey, topic] of Object.entries(topics)) {
                html += `<div style="margin-bottom: 15px;">
                    <div style="color: #6A5AE0; font-weight: 600; font-size: 12px; margin-bottom: 5px;">${topic.title}</div>`;

                topic.problems.forEach(p => {
                    html += `<div class="teacher-problem-item" onclick="loadProblemSubmissions('${p.id}', '${p.title.replace(/'/g, "\\'")}')" style="padding: 8px 10px; border-radius: 6px; font-size: 12px; color: #ddd; cursor: pointer; transition: all 0.2s; margin-bottom: 3px; background: rgba(255,255,255,0.03);">
                        <i class="fas fa-file-code" style="margin-right: 5px; color: #888;"></i> ${p.title}
                    </div>`;
                });

                html += `</div>`;
            }
            container.innerHTML = html;

            // Add click styling
            const items = container.querySelectorAll('.teacher-problem-item');
            items.forEach(item => {
                item.addEventListener('click', function () {
                    items.forEach(i => {
                        i.style.background = 'rgba(255,255,255,0.03)';
                        i.style.borderColor = 'transparent';
                    });
                    this.style.background = 'rgba(106, 90, 224, 0.15)';
                    this.style.border = '1px solid #6A5AE0';
                });
            });
        }

        function loadProblemSubmissions(problemId, problemTitle) {
            document.getElementById('teacherSelectedProblemTitle').textContent = problemTitle;
            const tbody = document.getElementById('teacherSubmissionsTableBody');
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 30px; color: #888;"><i class="fas fa-spinner fa-spin"></i> Loading attempts...</td></tr>';

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=get_teacher_submissions&problem_id=${encodeURIComponent(problemId)}`
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        if (data.submissions.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 30px; color: #888;">No student submissions yet for this problem.</td></tr>';
                            return;
                        }

                        let html = '';
                        data.submissions.forEach(sub => {
                            let badgeColor = '#22c55e'; // Green (0)
                            if (sub.tab_switches > 2) {
                                badgeColor = '#ef4444'; // Red (3+)
                            } else if (sub.tab_switches > 0) {
                                badgeColor = '#f59e0b'; // Yellow (1-2)
                            }

                            html += `<tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                            <td style="padding: 10px 8px; font-weight: 500; color: white;">${escapeHtml(sub.fullname)}</td>
                            <td style="padding: 10px 8px;">${escapeHtml(sub.grade_section || 'N/A')}</td>
                            <td style="padding: 10px 8px;">${escapeHtml(sub.submitted_at)}</td>
                            <td style="padding: 10px 8px; text-align: center;">
                                <span style="background: ${badgeColor}; color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600;">
                                    ${sub.tab_switches}
                                </span>
                            </td>
                            <td style="padding: 10px 8px; text-align: right;">
                                <button onclick="viewStudentCode('${escapeHtml(sub.fullname.replace(/'/g, "\\'"))}', \`${escapeHtml(sub.code).replace(/`/g, '\\`')}\`)" style="background: #6A5AE0; color: white; border: none; padding: 4px 10px; border-radius: 4px; font-size: 11px; cursor: pointer; transition: background 0.2s;">
                                    View Code
                                </button>
                            </td>
                        </tr>`;
                        });
                        tbody.innerHTML = html;
                    } else {
                        tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 30px; color: #ef4444;">Error: ${escapeHtml(data.message)}</td></tr>`;
                    }
                })
                .catch(err => {
                    tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 30px; color: #ef4444;">Failed to fetch: ${escapeHtml(err.message)}</td></tr>`;
                });
        }

        function viewStudentCode(studentName, code) {
            document.getElementById('studentCodeTitle').textContent = `Submitted Code by ${studentName}`;
            document.getElementById('studentCodeContent').textContent = code;
            document.getElementById('studentCodeModal').classList.add('active');
        }

        function closeStudentCode() {
            document.getElementById('studentCodeModal').classList.remove('active');
        }

        // Initialize CodeMirror
        editor = CodeMirror.fromTextArea(document.getElementById('codeEditor'), {
            lineNumbers: true,
            mode: 'text/x-vb',
            theme: 'visual-studio',
            indentUnit: 4,
            indentWithTabs: false,
            lineWrapping: true,
            matchBrackets: true,
            autoCloseBrackets: true
        });

        // Prevent copying and pasting for students (allow for teachers)
        editor.on('beforeChange', function (cm, change) {
            if (false) {
                change.cancel();
                showAppAlert('Pasting is disabled. Please type the code manually to practice!');
            }
        });

        // Prevent copy/cut from the editor DOM element
        editor.getWrapperElement().addEventListener('copy', function (e) {
            if (false) {
                e.preventDefault();
                showAppAlert('Copying is disabled.');
            }
        });
        editor.getWrapperElement().addEventListener('cut', function (e) {
            if (false) {
                e.preventDefault();
                showAppAlert('Cutting is disabled.');
            }
        });

        // Progression Lock Helpers
        function isTopicUnlocked(topicKey) {
            if (isTeacher) return true; // Teachers can access all topics
            const keys = Object.keys(topics);
            const idx = keys.indexOf(topicKey);
            if (idx === 0) return true;

            // Check if all problems in the previous topic are completed
            const prevTopicKey = keys[idx - 1];
            const prevTopic = topics[prevTopicKey];
            return prevTopic.problems.every(p => completedProblems[p.id]);
        }

        function isProblemUnlocked(topicKey, problemId) {
            if (isTeacher) return true; // Teachers can access all problems
            if (!isTopicUnlocked(topicKey)) return false;

            const topic = topics[topicKey];
            const idx = topic.problems.findIndex(p => p.id === problemId);
            if (idx === 0) return true; // First problem in unlocked topic is unlocked

            // Check if the previous problem is completed
            const prevProblem = topic.problems[idx - 1];
            return !!completedProblems[prevProblem.id];
        }

        // Initialize UI
        function initializeUI() {
            const container = document.getElementById('topicsContainer');
            for (const [key, topic] of Object.entries(topics)) {
                const btn = document.createElement('button');
                btn.className = 'topic-btn';

                if (isTopicUnlocked(key)) {
                    btn.innerHTML = `<strong>${topic.title}</strong><br><small style="color:#999;">${topic.difficulty}</small>`;
                    btn.onclick = () => selectTopic(key);
                } else {
                    btn.className += ' locked-item';
                    btn.innerHTML = `<i class="fas fa-lock" style="margin-right:5px;"></i> <strong>${topic.title}</strong><br><small style="color:#999;">Locked</small>`;
                    btn.onclick = () => showAppAlert('Please complete all problems in the previous topic first!');
                }

                container.appendChild(btn);
            }
        }

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Render Problem Rectangle Cards
        function renderProblemCards(topicKey) {
            const topic = topics[topicKey];
            if (!topic) return;

            const cardsWrapper = document.getElementById('problemsCardsWrapper') || document.getElementById('problemsDropdownWrapper');
            const cardsContainer = document.getElementById('problemsCardsContainer') || document.getElementById('problemsDropdownMenu');
            if (!cardsContainer) return;

            if (cardsWrapper) cardsWrapper.style.display = 'block';
            cardsContainer.innerHTML = '';

            topic.problems.forEach((problem, idx) => {
                const card = document.createElement('div');
                const isCurrent = currentProblem && currentProblem.id === problem.id;
                const isCompleted = !!completedProblems[problem.id];
                const isUnlocked = isProblemUnlocked(topicKey, problem.id);

                let cardClass = 'problem-card';
                if (isCurrent) cardClass += ' active';
                if (isCompleted) cardClass += ' completed';
                if (!isCompleted && !isUnlocked) cardClass += ' locked-card';

                card.className = cardClass;
                card.setAttribute('data-id', problem.id);

                let iconHtml = '';
                let badgeHtml = '';

                if (isCompleted) {
                    iconHtml = '<i class="fas fa-check-circle" style="color:#22c55e;"></i>';
                    badgeHtml = '<span class="problem-card-badge badge-done"><i class="fas fa-check"></i> Done</span>';
                    card.onclick = () => selectProblem(topicKey, problem.id);
                } else if (isUnlocked) {
                    iconHtml = '<i class="fas fa-code" style="color:#818cf8;"></i>';
                    badgeHtml = isCurrent
                        ? '<span class="problem-card-badge badge-active"><i class="fas fa-play"></i> Active</span>'
                        : '<span class="problem-card-badge badge-ready">Ready</span>';
                    card.onclick = () => selectProblem(topicKey, problem.id);
                } else {
                    iconHtml = '<i class="fas fa-lock" style="color:#64748b;"></i>';
                    badgeHtml = '<span class="problem-card-badge badge-locked"><i class="fas fa-lock"></i> Locked</span>';
                    card.onclick = () => showCustomAlert('Please complete the previous problem first!');
                }

                card.innerHTML = `
                    <div class="problem-card-top">
                        <span class="problem-card-num">${iconHtml} Problem ${idx + 1}</span>
                        ${badgeHtml}
                    </div>
                    <div class="problem-card-title" title="${escapeHtml(problem.title)}">${escapeHtml(problem.title)}</div>
                `;

                cardsContainer.appendChild(card);
            });
        }

        function toggleProblemDropdown() {}

        // Select topic
        function selectTopic(topicKey) {
            if (isCodingLocked) return;

            currentTopic = topicKey;
            const topic = topics[topicKey];

            // Update header
            document.getElementById('topicTitle').textContent = topic.title;
            document.getElementById('topicDesc').textContent = topic.description;

            const difficultyBadge = document.getElementById('difficultyBadge');
            difficultyBadge.textContent = topic.difficulty;
            difficultyBadge.className = `difficulty-badge difficulty-${topic.difficulty.toLowerCase()}`;
            difficultyBadge.style.display = 'inline-block';

            // Update topic buttons
            document.querySelectorAll('.topic-btn').forEach((btn, idx) => {
                btn.classList.toggle('active', Object.keys(topics)[idx] === topicKey);
            });

            // Populate problem cards
            renderProblemCards(topicKey);

            // Select first available problem to work on
            const firstUnsolved = topic.problems.find(p => isProblemUnlocked(topicKey, p.id) && !completedProblems[p.id]);
            if (firstUnsolved) {
                selectProblem(topicKey, firstUnsolved.id);
            } else if (topic.problems.length > 0) {
                selectProblem(topicKey, topic.problems[0].id); // fallback
            }
        }

        // Select problem
        function selectProblem(topicKey, problemId, isRestoring = false) {
            if (isCodingLocked) return;

            // Reset tab switches count for the new problem (only if not restoring session)
            if (!isRestoring) {
                tabSwitchCount = simulationAttempts[problemId] || 0;
                sessionStorage.setItem('sim_tabSwitches', tabSwitchCount);
                const timerText = document.getElementById('timerText');
                if (timerText) timerText.textContent = tabSwitchCount;
            }

            const topic = topics[topicKey];
            const problem = topic.problems.find(p => p.id === problemId);
            if (!problem) return;

            currentProblem = problem;

            // Populate teacher solution text if in teacher mode
            if (isTeacher) {
                const teacherSolText = document.getElementById('teacherBriefSolutionText');
                if (teacherSolText) {
                    teacherSolText.textContent = problem.solution_code || '\' No solution code specified';
                }
            }

            // Set up Problem Brief view
            document.getElementById('briefTitle').textContent = problem.title;
            document.getElementById('briefDesc').textContent = problem.description;
            document.getElementById('briefExpected').textContent = problem.expected_output || 'Interactive GUI output';

            // Reset editor state
            editor.setOption("readOnly", false);
            const validateBtn = document.querySelector('.btn-validate');
            if (validateBtn) validateBtn.style.display = 'inline-block';

            // Setup start button based on completion
            const btnStart = document.querySelector('.btn-start-coding');
            if (completedProblems[problem.id]) {
                editor.setValue(completedProblems[problem.id]);
                // Automatically go to review mode
                setTimeout(() => startCoding(), 50);
            } else if (isTeacher) {
                // Preload solution and bypass brief screen for teachers/admins
                editor.setValue(problem.solution_code || problem.starter_code);
                document.getElementById('problemBrief').style.display = 'none';
                document.getElementById('problemDesc').innerHTML = `<strong>${problem.title} <span style="color:#22c55e;">(Teacher Test Mode)</span></strong><br><br>${problem.description}`;
                document.getElementById('problemDesc').style.display = 'block';
                document.getElementById('editorWrapper').style.display = 'flex';
                setTimeout(() => { editor.refresh(); }, 50);
            } else {
                // Hide editor, show brief
                document.getElementById('editorWrapper').style.display = 'none';
                document.getElementById('problemDesc').style.display = 'none';
                document.getElementById('problemBrief').style.display = 'flex';

                btnStart.innerHTML = '<i class="fas fa-play"></i> Start Solving';
                btnStart.style.background = 'linear-gradient(135deg,#6A5AE0,#4F8CFF)';
                btnStart.style.color = 'white';
                editor.setValue(problem.starter_code);
            }

            // Highlight active problem card
            document.querySelectorAll('.problem-card').forEach(card => {
                const isActive = card.getAttribute('data-id') === problem.id;
                card.classList.toggle('active', isActive);
                if (!card.classList.contains('completed') && !card.classList.contains('locked-card')) {
                    const badge = card.querySelector('.problem-card-badge');
                    if (badge) {
                        if (isActive) {
                            badge.className = 'problem-card-badge badge-active';
                            badge.innerHTML = '<i class="fas fa-play"></i> Active';
                        } else {
                            badge.className = 'problem-card-badge badge-ready';
                            badge.innerHTML = 'Ready';
                        }
                    }
                }
                if (isActive) {
                    card.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
                }
            });

            // Show/hide GUI preview
            const guiPreview = document.getElementById('guiPreview');
            const guiPreviewContent = document.getElementById('guiPreviewContent');

            if (problem.gui_preview) {
                guiPreviewContent.innerHTML = problem.gui_preview;
                guiPreview.classList.add('active');

                // Reset and disable demo button when selecting new problem
                const demoBtn = document.getElementById('demoBtn');
                if (demoBtn) {
                    demoBtn.disabled = true;
                    demoBtn.title = 'Run your code first to enable demo';
                }

                // Add interactive functionality to GUI preview
                setTimeout(() => {
                    setupGUIInteractivity(problem.id);
                    updateGUIFormInteractivityState();
                }, 100);
            } else {
                guiPreview.classList.remove('active');
                guiPreviewContent.innerHTML = '';
            }

            clearOutput();
        }

        // Start Coding transition
        function startCoding(isRestoring = false) {
            document.getElementById('problemBrief').style.display = 'none';

            if (completedProblems[currentProblem.id] && !isTeacher) {
                // --- REVIEW MODE ---
                isCodingLocked = false;

                const problem = currentProblem;
                document.getElementById('problemDesc').innerHTML = `<strong>${problem.title} <span style="color:var(--success);">(Completed)</span></strong><br><br>${problem.description}`;
                document.getElementById('problemDesc').style.display = 'block';
                document.getElementById('editorWrapper').style.display = 'flex';

                // Make editor read-only
                editor.setOption("readOnly", "nocursor");

                // Disable validation button so they can't retake it
                const validateBtn = document.querySelector('.btn-validate');
                if (validateBtn) validateBtn.style.display = 'none';

                setTimeout(() => {
                    editor.refresh();
                }, 50);

                clearOutput();
                document.getElementById('outputContent').innerHTML = '<span style="color:var(--success);">This problem is already completed. You are in Review Mode.</span>';

                return; // Exit here, don't lock or start timer
            }

            // --- TEACHER MODE: No timer, no locking ---
            if (isTeacher) {
                isCodingLocked = false;
                document.getElementById('problemBrief').style.display = 'none';
                const tProblem = currentProblem;
                document.getElementById('problemDesc').innerHTML = `<strong>${tProblem.title}</strong><br><br>${tProblem.description}`;
                document.getElementById('problemDesc').style.display = 'block';
                document.getElementById('editorWrapper').style.display = 'flex';
                const tValidateBtn = document.querySelector('.btn-validate');
                if (tValidateBtn) tValidateBtn.style.display = '';
                setTimeout(() => { editor.refresh(); editor.focus(); }, 50);
                return;
            }

            // --- NORMAL CODING MODE (student) ---
            isCodingLocked = true;

            // Lock UI elements completely
            document.querySelector('.topics-sidebar').classList.add('sidebar-locked');
            const pListEl = document.getElementById('problemsList');
            if (pListEl) pListEl.classList.add('sidebar-locked');
            const pDropEl = document.getElementById('problemsCardsWrapper') || document.getElementById('problemsDropdownWrapper');
            if (pDropEl) pDropEl.classList.add('sidebar-locked');
            document.getElementById('topbarLinks').style.display = 'none'; // Hide back/logout buttons

            // Show Tab Switch Counter
            document.getElementById('codingTimer').style.display = 'inline-flex';

            // Save state to sessionStorage to prevent reload escapes
            sessionStorage.setItem('sim_activeProblem', currentProblem.id);
            sessionStorage.setItem('sim_activeTopic', currentTopic);

            // Restore Tab Switches
            if (!isRestoring) {
                tabSwitchCount = 0;
                sessionStorage.setItem('sim_tabSwitches', 0);
            } else {
                const saved = sessionStorage.getItem('sim_tabSwitches');
                if (saved) tabSwitchCount = parseInt(saved, 10);
            }
            document.getElementById('timerText').textContent = tabSwitchCount;

            document.getElementById('problemBrief').style.display = 'none';

            // Show the standard problem description header
            const problem = currentProblem;
            document.getElementById('problemDesc').innerHTML = `<strong>${problem.title}</strong><br><br>${problem.description}`;
            document.getElementById('problemDesc').style.display = 'block';

            // Show the editor wrapper
            document.getElementById('editorWrapper').style.display = 'flex';
            if (window.innerWidth <= 992 && typeof switchMobileTab === 'function') {
                switchMobileTab('editor');
            }

            // Refresh CodeMirror to fix rendering issues when initialized while hidden
            setTimeout(() => {
                editor.refresh();
                editor.focus();
            }, 50);
        }

        // Unlock Coding UI
        function unlockCoding() {
            isCodingLocked = false;
            document.querySelector('.topics-sidebar').classList.remove('sidebar-locked');
            const pListEl = document.getElementById('problemsList');
            if (pListEl) pListEl.classList.remove('sidebar-locked');
            const pDropEl = document.getElementById('problemsCardsWrapper') || document.getElementById('problemsDropdownWrapper');
            if (pDropEl) pDropEl.classList.remove('sidebar-locked');
            document.getElementById('topbarLinks').style.display = 'flex'; // Restore topbar links

            // Keep counter visible, but change color
            document.getElementById('codingTimer').style.background = 'var(--success)';
            document.getElementById('codingTimer').style.color = '#fff';

            // Clear session storage lock
            sessionStorage.removeItem('sim_activeProblem');
            sessionStorage.removeItem('sim_activeTopic');
            sessionStorage.removeItem('sim_tabSwitches');
        }

        // Warn before leaving page if locked
        window.addEventListener('beforeunload', function (e) {
            if (isCodingLocked) {
                // Cancel the event and show generic browser warning
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Prevent keyboard shortcuts for reload during active simulation
        window.addEventListener('keydown', function (e) {
            if (isCodingLocked) {
                // Prevent F5
                if (e.key === 'F5') {
                    // e.preventDefault();
                    // showCustomAlert('Reloading is disabled...');
                }
                // Prevent Ctrl+R or Cmd+R
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'r') {
                    // e.preventDefault();
                    // showCustomAlert('Reloading is disabled...');
                }
            }
        });

        // Setup GUI preview interactivity
        function setupGUIInteractivity(problemId) {
            const container = document.getElementById('guiPreviewContent');
            if (!container) return;

            // Buttons inside preview
            const buttons = container.querySelectorAll('button, .gui-button');
            buttons.forEach(btn => {
                const origOnClick = btn.onclick;
                btn.onclick = (e) => {
                    if (isProblemSolved()) {
                        // Solved: Let standard click behavior work (e.g. predefined client-side JS)
                        if (origOnClick) {
                            try { origOnClick.call(btn, e); } catch (err) { }
                        }
                        // If it's a dynamic designer button, execute the event
                        if (btn.id && btn.id.startsWith('dyn-')) {
                            let name = btn.id.substring(4);
                            triggerGuiEvent(name + '_Click');
                        }
                    } else {
                        // Not solved: Don't run the button event, just run validator code check
                        runCode();
                    }
                };
            });

            // Checkboxes inside preview
            const checkboxes = container.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(chk => {
                const origOnChange = chk.onchange;
                chk.onchange = (e) => {
                    if (isProblemSolved()) {
                        if (origOnChange) {
                            try { origOnChange.call(chk, e); } catch (err) { }
                        }
                        if (chk.id && chk.id.startsWith('dyn-')) {
                            let name = chk.id.substring(4);
                            triggerGuiEvent(name + '_CheckedChanged');
                        }
                    } else {
                        runCode();
                    }
                };
            });

            // ListBox item selection
            const listItems = container.querySelectorAll('.gui-listbox-item');
            listItems.forEach(item => {
                const origOnClick = item.onclick;
                item.onclick = (e) => {
                    if (isProblemSolved()) {
                        listItems.forEach(i => i.classList.remove('selected'));
                        item.classList.add('selected');
                        if (origOnClick) {
                            try { origOnClick.call(item, e); } catch (err) { }
                        }
                    }
                };
            });

            // Text and Numeric inputs
            const textInputs = container.querySelectorAll('input[type="text"], input[type="number"], input[type="password"], textarea, select');
            textInputs.forEach(input => {
                const origOnInput = input.oninput;
                const origOnChange = input.onchange;

                input.oninput = (e) => {
                    if (isProblemSolved()) {
                        input.setAttribute('value', input.value);
                        if (origOnInput) {
                            try { origOnInput.call(input, e); } catch (err) { }
                        }
                    }
                };

                input.onchange = (e) => {
                    if (isProblemSolved()) {
                        if (origOnChange) {
                            try { origOnChange.call(input, e); } catch (err) { }
                        }
                    }
                };
            });
        }

        // Run code
        function runCode(retryCount = 0) {
            const code = editor.getValue();
            const outputContent = document.getElementById('outputContent');

            // Client-side validation
            if (!currentTopic || !currentProblem) {
                outputContent.innerHTML = `<div class="output-error">No topic or problem selected.</div>`;
                return;
            }

            if (code.trim() === '') {
                outputContent.innerHTML = `<div class="output-error">Please enter some code before running.</div>`;
                return;
            }

            showVicenteChecking(retryCount > 0 ? `AI is busy. Retrying automatically (${retryCount}/2)...` : 'Prof. Vicente is evaluating your code & output logic...');

            if (retryCount > 0) {
                outputContent.innerHTML = `<span style="color:#ffb703;">AI checker is busy. Retrying automatically (${retryCount}/2)...</span>`;
            } else {
                outputContent.innerHTML = '<span style="color:#999;">Executing...</span>';
            }

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=execute_problem&topic=${encodeURIComponent(currentTopic)}&problem_id=${encodeURIComponent(currentProblem.id)}&code=${encodeURIComponent(code)}`
            })
                .then(r => {
                    if (!r.ok) throw new Error('Network response error: ' + r.status);
                    return r.json();
                })
                .then(data => {
                    let html = '';

                    const demoBtn = document.getElementById('demoBtn');

                    // Update GUI preview if present
                    if (data.output && data.output.includes('GUI_STATE:')) {
                        updateGUIPreview(data.output);
                    }

                    if (data.success) {
                        showVicenteSuccess('✓ Great job! Prof. Vicente approved your solution!');
                        window.sessionCompleted[currentProblem.id] = true;
                        updateGUIFormInteractivityState();
                        const isAlreadyCompleted = !!(completedProblems[currentProblem.id]);
                        const timeTaken = document.getElementById('timerText').textContent;

                        html += `<div class="validation-result validation-success">${data.message} ${!isAlreadyCompleted ? `<br><strong>Tab Switches: ${timeTaken}</strong>` : ''}</div>`;
                        html += `<div style="margin-top: 10px; color: var(--text-light);">Output:</div>`;
                        html += `<pre class="output-success">${escapeHtml(cleanOutput(data.output))}</pre>`;

                        if (!isAlreadyCompleted) {
                            unlockCoding(); // Stop counter and unlock UI on initial success

                            // Show Success Modal on first completion
                            document.getElementById('modalTimeText').textContent = timeTaken;
                            document.getElementById('successModal').classList.add('active');
                        }

                        // Enable demo button on success
                        if (demoBtn) {
                            demoBtn.disabled = false;
                            demoBtn.title = 'Click to see the result';
                        }
                    } else {
                        if (data.message && data.message.includes('temporarily unavailable') && retryCount < 2) {
                            setTimeout(() => runCode(retryCount + 1), 1000);
                            return;
                        }
                        hideVicenteChecking();
                        html += `<div class="validation-result validation-error">${data.message}</div>`;
                        if (data.output) {
                            html += `<div style="margin-top: 10px; color: var(--text-light);">Your Output:</div>`;
                            html += `<pre class="output-warning">${escapeHtml(cleanOutput(data.output))}</pre>`;
                        }
                        if (data.expected) {
                            html += `<div style="margin-top: 10px; color: var(--text-light);">Expected Output:</div>`;
                            html += `<pre class="output-success">${escapeHtml(data.expected)}</pre>`;
                        }

                        // Disable demo button on error
                        if (demoBtn) {
                            demoBtn.disabled = true;
                            demoBtn.title = 'Fix your code errors first';
                        }
                    }
                    outputContent.innerHTML = html;
                    if (data.success && !completedProblems[currentProblem.id]) {
                        saveCode();
                    }
                })
                .catch(err => {
                    hideVicenteChecking();
                    outputContent.innerHTML = `<div class="validation-result validation-error">Error: ${escapeHtml(err.message || String(err))}</div>`;

                    // Disable demo button on error
                    const demoBtn = document.getElementById('demoBtn');
                    if (demoBtn) {
                        demoBtn.disabled = true;
                        demoBtn.title = 'Fix your code errors first';
                    }
                });
        }

        // Clean output by removing GUI_STATE line
        function cleanOutput(output) {
            if (!output) return '';
            return output.split('\n').filter(line => !line.startsWith('GUI_STATE:')).join('\n');
        }

        // Update GUI preview with execution results
        function updateGUIPreview(output) {
            if (!output || !output.includes('GUI_STATE:')) return;

            const guiStateLine = output.split('\n').find(line => line.startsWith('GUI_STATE:'));
            if (!guiStateLine) return;

            try {
                const guiStateJson = guiStateLine.substring('GUI_STATE:'.length);
                const guiState = JSON.parse(guiStateJson);
                const container = document.getElementById('guiPreviewContent');

                // Update all GUI components based on their state
                for (const [name, state] of Object.entries(guiState)) {
                    const dynEl = document.getElementById('dyn-' + name);

                    if (state.type === 'Label' && state.Text !== undefined) {
                        const previewLabel = dynEl
                            || (container ? container.querySelector('[id^="preview-lbl"]') : null)
                            || document.getElementById('preview-lbl');
                        if (previewLabel) {
                            previewLabel.textContent = state.Text;
                            previewLabel.style.background = state.Text ? '#fff' : '#f0f0f0';
                        }
                    }

                    if (state.type === 'TextBox' && state.Text !== undefined) {
                        const previewTxt = dynEl
                            || (container ? container.querySelector('[id^="preview-txt"]') : null)
                            || document.getElementById('preview-txt');
                        if (previewTxt) {
                            previewTxt.value = state.Text;
                        }
                    }

                    if (state.type === 'CheckBox' && state.Checked !== undefined) {
                        const previewChk = dynEl
                            || (container ? container.querySelector('[id^="preview-chk"]') : null)
                            || document.getElementById('preview-chk');
                        if (previewChk) {
                            previewChk.checked = state.Checked;
                        }
                    }

                    if (state.type === 'Button' && state.Text !== undefined) {
                        const previewBtn = dynEl
                            || (container ? container.querySelector('[id^="preview-btn"]') : null)
                            || document.getElementById('preview-btn');
                        if (previewBtn) {
                            previewBtn.textContent = state.Text;
                        }
                    }

                    if (state.type === 'ListBox' && Array.isArray(state.Items)) {
                        const previewLst = dynEl
                            || (container ? container.querySelector('[id^="preview-lst"], select') : null);
                        if (previewLst) {
                            previewLst.innerHTML = '';
                            state.Items.forEach(item => {
                                const opt = document.createElement('option');
                                opt.value = item;
                                opt.textContent = item;
                                previewLst.appendChild(opt);
                            });
                        }
                    }
                }
            } catch (e) {
                console.error('Failed to parse GUI state:', e);
            }
        }

        // LIVE BUILDER FUNCTIONS
        let componentCounters = { Button: 0, TextBox: 0, Label: 0, CheckBox: 0 };
        function addGuiComponent(type) {
            if (!editor) return;
            componentCounters[type] = (componentCounters[type] || 0) + 1;
            let varName = (type === 'Button' ? 'btn' : (type === 'TextBox' ? 'txt' : (type === 'CheckBox' ? 'chk' : 'lbl'))) + componentCounters[type];
            let currentCode = editor.getValue();
            let codeToInsert = `Dim ${varName} As ${type}\n`;
            if (type === 'Button') codeToInsert += `${varName}.Text = "Button"\n`;
            if (type === 'Label') codeToInsert += `${varName}.Text = "Label"\n`;
            editor.setValue(codeToInsert + currentCode);
        }

        function renderLivePreview() {
            if (!currentTopic || !currentProblem) return;
            // Only do live preview for GUI topics
            const topicObj = topics[currentTopic]; if (!topicObj || !topicObj.title || !topicObj.title.toLowerCase().includes('gui')) return;

            let code = editor.getValue();
            let regex = /Dim\s+(\w+)\s+As\s+(Button|Label|TextBox|CheckBox|RadioButton|ComboBox|ListBox)/gi;
            let match;
            let html = '<div class="gui-form" style="position:relative; min-height:300px;">';
            html += '<div class="gui-form-title">Live Designer</div>';

            let foundAny = false;
            while ((match = regex.exec(code)) !== null) {
                foundAny = true;
                let name = match[1];
                let type = match[2].toLowerCase();
                if (type === 'button') {
                    html += `<button class="gui-button" id="dyn-${name}" onclick="triggerGuiEvent('${name}_Click')" style="display:block; margin:5px; padding:5px 15px; cursor:pointer;">${name}</button>`;
                } else if (type === 'textbox') {
                    html += `<input type="text" class="gui-textbox" id="dyn-${name}" placeholder="${name}" style="display:block; margin:5px;">`;
                } else if (type === 'label') {
                    html += `<label class="gui-label" id="dyn-${name}" style="display:block; margin:5px; background:#fff; padding:2px 5px; border:1px dashed #ccc; min-height: 20px;">${name}</label>`;
                } else if (type === 'checkbox') {
                    html += `<div class="gui-checkbox"><input type="checkbox" id="dyn-${name}"><label>${name}</label></div>`;
                } else if (type === 'combobox' || type === 'listbox') {
                    html += `<select class="gui-textbox" id="dyn-${name}" style="display:block; margin:5px;"><option>${name}</option></select>`;
                } else if (type === 'radiobutton') {
                    html += `<div class="gui-radio"><input type="radio" id="dyn-${name}"><label>${name}</label></div>`;
                }
            }
            html += '</div>';

            if (foundAny) {
                // If it already exists, only update elements that aren't inputs to preserve typed data
                const container = document.getElementById('guiPreviewContent');
                if (container.innerHTML.includes('dyn-')) {
                    // Update only non-input things or append missing...
                    // For simplicity, we just rerender if they change the code, but we shouldn't wipe out inputs on every keystroke!
                    // Wait, CodeMirror change event fires on every keystroke, wiping out inputs!
                    // Let's only render if component structure changed!
                    let prevKeys = container.dataset.keys || '';
                    let newKeys = [...code.matchAll(/Dim\s+(\w+)\s+As/gi)].map(m => m[1]).join(',');
                    if (prevKeys !== newKeys) {
                        container.innerHTML = html;
                        container.dataset.keys = newKeys;
                    }
                } else {
                    container.innerHTML = html;
                    container.dataset.keys = [...code.matchAll(/Dim\s+(\w+)\s+As/gi)].map(m => m[1]).join(',');
                }
            } else if (currentProblem.gui_preview) {
                document.getElementById('guiPreviewContent').innerHTML = currentProblem.gui_preview;
            }
        }

        // TRIGGER BACKEND VB.NET SUBROUTINE ON CLICK!
        function triggerGuiEvent(eventName) {
            let code = editor.getValue();
            let state = {};

            // Gather state of all dynamic inputs
            document.querySelectorAll('[id^="dyn-"]').forEach(el => {
                let name = el.id.substring(4);
                if (el.tagName === 'INPUT' && el.type === 'text') {
                    state[name] = { Text: el.value };
                } else if (el.tagName === 'INPUT' && el.type === 'checkbox') {
                    state[name] = { Checked: el.checked };
                } else if (el.tagName === 'INPUT' && el.type === 'radio') {
                    state[name] = { Checked: el.checked };
                } else if (el.tagName === 'SELECT') {
                    state[name] = { SelectedItem: el.value };
                }
            });

            // Show loading
            document.getElementById('outputContent').innerHTML = '<span style="color:#999;">Executing ' + eventName + '...</span>';

            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'execute_gui_event',
                    code: code,
                    event: eventName,
                    state: JSON.stringify(state)
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        let output = escapeHtml(cleanOutput(data.output));
                        document.getElementById('outputContent').innerHTML = `<div class="output-success">✓ ${eventName} Executed</div><pre>${output}</pre>`;
                        updateGUIPreview(data.output);
                    } else {
                        document.getElementById('outputContent').innerHTML = `<div class="output-error">Error: ${escapeHtml(data.message)}</div>`;
                    }
                });
        }

        function escapeHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return text.replace(/[&<>"']/g, m => map[m]);
        }

        // Run GUI demo to show expected behavior
        function runGUIDemo() {
            if (!currentProblem || !currentProblem.id) return;

            const demoBtn = document.getElementById('demoBtn');
            if (demoBtn && demoBtn.disabled) {
                return; // Don't run if button is disabled
            }

            const previewLbl = document.getElementById('preview-lbl');
            const previewTxt = document.getElementById('preview-txt');
            const previewChk = document.getElementById('preview-chk');
            const previewBtn = document.getElementById('preview-btn');

            // Don't reset - show current state from code execution
            // This way demo just highlights what already happened

            // Show notification that demo is showing the result
            const outputContent = document.getElementById('outputContent');
            const currentHtml = outputContent.innerHTML;

            // Add demo notification at the top
            if (currentHtml && !currentHtml.includes('Demo is now showing')) {
                outputContent.innerHTML = '<div class="validation-result validation-success" style="background: rgba(206, 145, 120, 0.1); border-color: var(--warning); color: var(--warning);">💡 Demo is now showing the result of your successful code execution!</div><hr style="border-color: #454545; margin: 10px 0;">' + currentHtml;
            }
        }

        // Modal helpers
        function closeSuccessModal() {
            document.getElementById('successModal').classList.remove('active');
        }

        function goToNextProblem() {
            closeSuccessModal();
            if (!currentTopic || !currentProblem) return;
            const topic = topics[currentTopic];
            if (!topic || !topic.problems) return;

            const currentIndex = topic.problems.findIndex(p => p.id === currentProblem.id);
            if (currentIndex !== -1 && currentIndex + 1 < topic.problems.length) {
                const nextProb = topic.problems[currentIndex + 1];
                selectProblem(currentTopic, nextProb.id);
            } else {
                // Find next topic if available
                const topicKeys = Object.keys(topics);
                const currentTopicIdx = topicKeys.indexOf(currentTopic);
                if (currentTopicIdx !== -1 && currentTopicIdx + 1 < topicKeys.length) {
                    const nextTopicKey = topicKeys[currentTopicIdx + 1];
                    selectTopic(nextTopicKey);
                } else {
                    showCustomAlert('🎉 Congratulations! You have completed all problems in this curriculum!');
                }
            }
        }

        // ── Clear Output ──
        function clearOutput() {
            document.getElementById('outputContent').innerHTML = 'Ready to execute...';
        }

        // ── Validate Code (AJAX to backend) ──
        function validateCode(retryCount = 0) {
            if (!currentTopic || !currentProblem) {
                document.getElementById('outputContent').innerHTML = `<div class="output-error">No topic or problem selected.</div>`;
                return;
            }
            const code = editor.getValue();
            if (code.trim() === '') {
                document.getElementById('outputContent').innerHTML = `<div class="output-error">Please enter some code before validating.</div>`;
                return;
            }

            showVicenteChecking(retryCount > 0 ? `AI is busy. Retrying automatically (${retryCount}/2)...` : 'Prof. Vicente is validating your VB.NET code & rules...');

            if (retryCount > 0) {
                document.getElementById('outputContent').innerHTML = `<span style="color:#ffb703;">AI checker is busy. Retrying automatically (${retryCount}/2)...</span>`;
            } else {
                document.getElementById('outputContent').innerHTML = '<span style="color:#999;">Validating...</span>';
            }

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=validate_code&topic=${encodeURIComponent(currentTopic)}&problem_id=${encodeURIComponent(currentProblem.id)}&code=${encodeURIComponent(code)}`
            })
                .then(r => {
                    if (!r.ok) throw new Error('Network response error: ' + r.status);
                    return r.json();
                })
                .then(data => {
                    if (data.success) {
                        showVicenteSuccess('✓ Great job! Your code syntax and rules passed Prof. Vicente\'s check!');
                        document.getElementById('outputContent').innerHTML = `<div class="validation-result validation-success">${data.message}</div>`;
                    } else {
                        if (data.message && data.message.includes('temporarily unavailable') && retryCount < 2) {
                            setTimeout(() => validateCode(retryCount + 1), 1000);
                            return;
                        }
                        hideVicenteChecking();
                        document.getElementById('outputContent').innerHTML = `<div class="validation-result validation-error">${data.message}</div>`;
                    }
                })
                .catch(err => {
                    hideVicenteChecking();
                    document.getElementById('outputContent').innerHTML = `<div class="validation-result validation-error">Error: ${escapeHtml(err.message || String(err))}</div>`;
                });
        }

        // ── Save Code + Unlock Next Problem ──
        function saveCode() {
            if (!currentProblem) return;
            const code = editor.getValue();
            const problemId = currentProblem.id;

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=save_code&problem_id=${encodeURIComponent(problemId)}&code=${encodeURIComponent(code)}&tab_switches=${tabSwitchCount}`
            })
                .then(r => r.json())
                .then(data => {
                    if (data.ok) {
                        // Update in-memory completion state immediately
                        completedProblems[problemId] = code;

                        // Re-render the topic sidebar to reflect new unlocks
                        refreshTopicsSidebar();

                        // Re-render the problems list for the current topic
                        if (currentTopic) {
                            refreshProblemsList(currentTopic);
                        }

                        console.log('✓ Code saved and next problem unlocked!');
                    } else {
                        console.error('Save failed:', data.message);
                    }
                })
                .catch(err => {
                    console.error('Save error:', err);
                });
        }

        // Re-render the topics sidebar to update lock/unlock states
        function refreshTopicsSidebar() {
            const container = document.getElementById('topicsContainer');
            container.innerHTML = '';
            for (const [key, topic] of Object.entries(topics)) {
                const btn = document.createElement('button');
                btn.className = 'topic-btn';

                if (isTopicUnlocked(key)) {
                    btn.innerHTML = `<strong>${topic.title}</strong><br><small style="color:#999;">${topic.difficulty}</small>`;
                    btn.onclick = () => selectTopic(key);
                    if (key === currentTopic) btn.classList.add('active');

                    // Show checkmark if all problems completed
                    const allDone = topic.problems.every(p => completedProblems[p.id]);
                    if (allDone) {
                        btn.innerHTML = `<i class="fas fa-check-circle" style="color:var(--success);margin-right:5px;"></i><strong>${topic.title}</strong><br><small style="color:var(--success);">Completed</small>`;
                    }
                } else {
                    btn.className += ' locked-item';
                    btn.innerHTML = `<i class="fas fa-lock" style="margin-right:5px;"></i> <strong>${topic.title}</strong><br><small style="color:#999;">Locked</small>`;
                    btn.onclick = () => showCustomAlert('Please complete all problems in the previous topic first!');
                }

                container.appendChild(btn);
            }
        }

        // Re-render problems list / cards for a given topic
        function refreshProblemsList(topicKey) {
            renderProblemCards(topicKey);
        }

        // ── Prof. Vicente Checking Overlay Functions ──
        function showVicenteChecking(msg = 'Please wait while I analyze your code and output...') {
            const overlay = document.getElementById('vicenteCheckingOverlay');
            const img = document.getElementById('vicenteCheckingImg');
            const title = document.getElementById('vicenteCheckingTitle');
            const text = document.getElementById('vicenteCheckingText');
            if (overlay && img && title && text) {
                img.src = '<?= BASE_URL ?>assets/characters/char_thinking.png';
                title.innerHTML = '<span>🔍</span> Prof. Vicente is checking...';
                text.innerHTML = msg;
                overlay.classList.add('active');
            }
        }

        function showVicenteSuccess(msg = 'Great job! Prof. Vicente approved your code!') {
            const overlay = document.getElementById('vicenteCheckingOverlay');
            const img = document.getElementById('vicenteCheckingImg');
            const title = document.getElementById('vicenteCheckingTitle');
            const text = document.getElementById('vicenteCheckingText');
            if (overlay && img && title && text) {
                img.src = '<?= BASE_URL ?>assets/characters/char_waving.png';
                title.innerHTML = '<span>🎉</span> Prof. Vicente is happy!';
                text.innerHTML = msg;
                overlay.classList.add('active');
                setTimeout(() => {
                    overlay.classList.remove('active');
                }, 5000);
            }
        }

        function hideVicenteChecking() {
            const overlay = document.getElementById('vicenteCheckingOverlay');
            if (overlay) {
                overlay.classList.remove('active');
            }
        }

        function closeVicenteChecking(e) {
            if (e.target === document.getElementById('vicenteCheckingOverlay')) {
                hideVicenteChecking();
            }
        }

        // ── Hint System (Prof. Vicente Comic Popup) ──
        function toggleHint() {
            if (!currentProblem || !currentProblem.hints) {
                showCustomAlert('No hint available for this problem.');
                return;
            }
            showHintComic(currentProblem.hints);
        }

        function showHintComic(hintText) {
            document.getElementById('hintComicText').innerHTML = hintText;
            document.getElementById('hintComicOverlay').classList.add('active');
        }

        function hideHintComic() {
            const overlay = document.getElementById('hintComicOverlay');
            if (overlay) overlay.classList.remove('active');
        }

        function closeHintComic(event) {
            // Close only if clicking the overlay background, not the content
            if (event.target === document.getElementById('hintComicOverlay')) {
                hideHintComic();
            }
        }

        // ── Simulation Area Light / Dark Theme Toggle ──
        function applySimTheme(theme) {
            const isLight = (theme === 'light');
            document.body.classList.toggle('sim-light-mode', isLight);
            const iconEl = document.getElementById('simThemeIcon');
            const labelEl = document.getElementById('simThemeLabel');
            if (iconEl && labelEl) {
                if (isLight) {
                    iconEl.className = 'fas fa-moon';
                    labelEl.textContent = 'Dark Mode';
                } else {
                    iconEl.className = 'fas fa-sun';
                    labelEl.textContent = 'Light Mode';
                }
            }
            if (typeof editor !== 'undefined' && editor) {
                setTimeout(() => editor.refresh(), 20);
            }
        }

        function toggleSimTheme() {
            const isCurrentlyLight = document.body.classList.contains('sim-light-mode');
            const nextTheme = isCurrentlyLight ? 'dark' : 'light';
            localStorage.setItem('vb_sim_theme', nextTheme);
            applySimTheme(nextTheme);
        }

        // Restore saved theme preference on load
        applySimTheme(localStorage.getItem('vb_sim_theme') || 'dark');

        // Initialize on load
        initializeUI();

        // Check for active session upon reload (Anti-escape feature)
        setTimeout(() => {
            const activeProblemId = sessionStorage.getItem('sim_activeProblem');
            const activeTopicKey = sessionStorage.getItem('sim_activeTopic');

            if (activeProblemId && activeTopicKey) {
                // If the problem was already completed in another tab or earlier, unlock it
                if (completedProblems[activeProblemId]) {
                    sessionStorage.removeItem('sim_activeProblem');
                    sessionStorage.removeItem('sim_activeTopic');
                    sessionStorage.removeItem('sim_activeTimer');
                } else {
                    // Restore timer
                    codingSeconds = parseInt(sessionStorage.getItem('sim_activeTimer')) || 0;

                    // Select topic and problem to recreate the state
                    selectTopic(activeTopicKey);
                    selectProblem(activeTopicKey, activeProblemId, true);

                    // Alert the user that they can't escape
                    showCustomAlert('You reloaded the page during an active simulation. You have been placed back into the problem where you left off.');

                    // Auto start coding in restore mode
                    startCoding(true);
                    return;
                }
            }

            // Check URL parameters if no active session is loaded
            const urlParams = new URLSearchParams(window.location.search);
            const urlTopic = urlParams.get('topic');
            const urlProblem = urlParams.get('problem');

            if (urlTopic && urlProblem && topics[urlTopic]) {
                const problemExists = topics[urlTopic].problems.some(p => p.id === urlProblem);
                if (problemExists) {
                    selectTopic(urlTopic);
                    selectProblem(urlTopic, urlProblem);
                    return;
                }
            }

            // Default fallback: select the first topic on load if nothing is selected
            const firstTopicKey = Object.keys(topics)[0];
            if (firstTopicKey) {
                selectTopic(firstTopicKey);
            }
        }, 300); // Slight delay to ensure UI is ready
    </script>
</body>

</html>
