<?php
// vbnet_simulation.php
// Interactive topic-based VB.NET simulation with problem scenarios.

session_start();

// Restrict access: only logged-in students can view this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: /capstone/pages/auth/login.php');
    exit;
}

$student_id = $_SESSION['user_id'];
$course_id  = $_GET['course_id'] ?? null;

// Include DB connection if available
if (file_exists(__DIR__ . '/../config/db.php')) {
    include __DIR__ . '/../config/db.php';
    
    // Ensure table exists
    $createSql = "CREATE TABLE IF NOT EXISTS vbnet_simulations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        problem_id VARCHAR(50) NOT NULL,
        code TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY idx_student_problem (student_id, problem_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createSql);
    
    // Quick migration: only add column if it doesn't already exist
    $colCheck = $conn->query("SHOW COLUMNS FROM vbnet_simulations LIKE 'problem_id'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE vbnet_simulations ADD COLUMN problem_id VARCHAR(50) NOT NULL AFTER student_id, ADD UNIQUE KEY idx_student_problem (student_id, problem_id)");
    }

    // Sidebar vars
    $u = $conn->prepare("SELECT fullname, grade_section FROM users WHERE id=?");
    $u->bind_param("i", $student_id); $u->execute();
    $uRow = $u->get_result()->fetch_assoc();
    $student_name = $uRow['fullname'] ?? 'Student';
    $student_sec  = $uRow['grade_section'] ?? '';
    $nameParts    = explode(' ',trim($student_name));
    $initials     = strtoupper(substr($nameParts[0],0,1).(isset($nameParts[1])?substr($nameParts[1],0,1):''));
    
    // Course name
    if ($course_id) {
        $c = $conn->prepare("SELECT course_name FROM courses WHERE id=?");
        $c->bind_param("i", $course_id); $c->execute();
        $course = $c->get_result()->fetch_assoc();
    }
    
    // Fetch completed problems
    $completedProblems = [];
    $compQ = $conn->prepare("SELECT problem_id, code FROM vbnet_simulations WHERE student_id = ?");
    if ($compQ) {
        $compQ->bind_param("i", $student_id);
        $compQ->execute();
        $res = $compQ->get_result();
        while($row = $res->fetch_assoc()) {
            $completedProblems[$row['problem_id']] = $row['code'];
        }
    }
}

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
                'hints' => 'Use Dim keyword to declare, As String to set type',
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
                'hints' => 'Use As Integer for whole numbers',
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
                'expected_output' => 'Type Mismatch Error',
                'solution_code' => 'Dim number As Integer
number = 123',
                'hints' => 'Integer variables can only store numbers, not text',
                'validation_rules' => [
                    'required_variables' => ['number'],
                    'required_types' => ['number' => 'integer'],
                    'required_output' => '123'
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
                'hints' => 'Use If ... Then ... Else ... End If structure',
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
                'hints' => 'Use ElseIf for multiple conditions',
                'validation_rules' => [
                    'required_keywords' => ['If', 'ElseIf', 'Else', 'End If'],
                    'required_conditions' => ['score >= 90', 'score >= 80', 'score >= 70'],
                    'required_output' => 'B'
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
                'hints' => 'For i As Integer = 1 To 5 ... Next',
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
                'hints' => 'Accumulate the sum in each iteration',
                'validation_rules' => [
                    'required_keywords' => ['For', 'To', 'Next'],
                    'required_variables' => ['sum'],
                    'required_output' => '55'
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
                'hints' => 'Use & operator to concatenate strings in VB.NET',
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
                'hints' => 'Use & to concatenate strings with numbers - VB.NET will convert numbers to strings automatically',
                'validation_rules' => [
                    'required_variables' => ['name', 'age'],
                    'required_types' => ['name' => 'string', 'age' => 'integer'],
                    'required_output' => 'Name: John, Age: 25'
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
End Sub

\' Simulate button click
btnSubmit_Click()',
                'expected_output' => 'Label: Button Clicked!',
                'solution_code' => 'Dim btnSubmit As Button
Dim lblMessage As Label

btnSubmit.Text = "Click Me"
lblMessage.Text = ""

\' Button Click Event
Sub btnSubmit_Click()
    lblMessage.Text = "Button Clicked!"
End Sub

\' Simulate button click
btnSubmit_Click()',
                'hints' => 'Use Sub to create an event handler, then assign text to the label inside the event',
                'validation_rules' => [
                    'required_keywords' => ['Sub', 'lblMessage.Text'],
                    'required_output' => 'Label: Button Clicked!'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Form1</div>
                    <button class="gui-button" id="preview-btn">Click Me</button>
                    <div class="gui-label" id="preview-lbl" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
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
End Sub

\' Simulate button click
btnCopy_Click()',
                'expected_output' => 'Label: John Doe',
                'solution_code' => 'Dim txtName As TextBox
Dim lblDisplay As Label
Dim btnCopy As Button

txtName.Text = "John Doe"
lblDisplay.Text = ""

\' Button Click Event
Sub btnCopy_Click()
    lblDisplay.Text = txtName.Text
End Sub

\' Simulate button click
btnCopy_Click()',
                'hints' => 'Access TextBox text using txtName.Text and assign it to lblDisplay.Text',
                'validation_rules' => [
                    'required_keywords' => ['Sub', 'txtName.Text', 'lblDisplay.Text'],
                    'required_output' => 'Label: John Doe'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Form1</div>
                    <label style="color: #000; font-size: 11px;">txtName (TextBox):</label>
                    <input type="text" class="gui-textbox" id="preview-txt" value="John Doe" readonly>
                    <button class="gui-button" id="preview-btn" style="margin-top: 10px;">Copy Text</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">lblDisplay (Label):</label>
                    <div class="gui-label" id="preview-lbl" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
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
End Sub

\' Simulate button click
btnAdd_Click()',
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
End Sub

\' Simulate button click
btnAdd_Click()',
                'hints' => 'Use CInt() to convert text to integer, perform addition, then use CStr() to convert back to string',
                'validation_rules' => [
                    'required_keywords' => ['CInt', 'CStr', 'Sub'],
                    'required_output' => 'Label: 30'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Simple Calculator</div>
                    <label style="color: #000; font-size: 11px;">Number 1:</label>
                    <input type="text" class="gui-textbox" value="10" readonly style="width: 100px;">
                    <label style="color: #000; font-size: 11px; margin-top: 5px;">Number 2:</label>
                    <input type="text" class="gui-textbox" value="20" readonly style="width: 100px;">
                    <button class="gui-button" style="margin-top: 10px;">Add</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Result:</label>
                    <div class="gui-label" id="preview-lbl" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px; width: 100px;"></div>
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
End Sub

\' Simulate checking the checkbox
chkAgree.Checked = True
chkAgree_CheckedChanged()',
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
End Sub

\' Simulate checking the checkbox
chkAgree.Checked = True
chkAgree_CheckedChanged()',
                'hints' => 'Use chkAgree.Checked property to check if checkbox is checked (True) or not (False)',
                'validation_rules' => [
                    'required_keywords' => ['If', 'chkAgree.Checked', 'Then'],
                    'required_output' => 'Label: Checked'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Form1</div>
                    <div class="gui-checkbox">
                        <input type="checkbox" id="preview-chk" checked>
                        <label>I Agree</label>
                    </div>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Status:</label>
                    <div class="gui-label" id="preview-lbl" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;">Checked</div>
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
End Sub

\' Simulate button click
btnSubmit_Click()',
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
End Sub

\' Simulate button click
btnSubmit_Click()',
                'hints' => 'Check which RadioButton is checked using .Checked property and display corresponding text',
                'validation_rules' => [
                    'required_keywords' => ['If', 'rdoMale.Checked', 'rdoFemale.Checked'],
                    'required_output' => 'Label: Male'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Gender Selection</div>
                    <div class="gui-radio">
                        <input type="radio" name="gender" checked>
                        <label>Male</label>
                    </div>
                    <div class="gui-radio">
                        <input type="radio" name="gender">
                        <label>Female</label>
                    </div>
                    <button class="gui-button" style="margin-top: 10px;">Submit</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Selected:</label>
                    <div class="gui-label" id="preview-lbl" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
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
End Sub

\' Simulate button click
btnShow_Click()',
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
End Sub

\' Simulate button click
btnShow_Click()',
                'hints' => 'Use lstFruits.SelectedItem to get the currently selected item from the ListBox',
                'validation_rules' => [
                    'required_keywords' => ['Sub', 'lstFruits.SelectedItem'],
                    'required_output' => 'Label: Banana'
                ],
                'gui_preview' => '<div class="gui-form">
                    <div class="gui-form-title">Fruit Selector</div>
                    <label style="color: #000; font-size: 11px;">lstFruits (ListBox):</label>
                    <div class="gui-listbox">
                        <div class="gui-listbox-item">Apple</div>
                        <div class="gui-listbox-item selected">Banana</div>
                        <div class="gui-listbox-item">Orange</div>
                    </div>
                    <button class="gui-button" style="margin-top: 10px;">Show Selected</button>
                    <label style="color: #000; font-size: 11px; margin-top: 10px;">Selected Fruit:</label>
                    <div class="gui-label" id="preview-lbl" style="min-height: 20px; background: #fff; border: 1px solid #ccc; padding: 5px;"></div>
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
        header('Content-Type: application/json');
        
        if ($problem_id === '') {
            echo json_encode(['ok' => false, 'message' => 'Missing problem_id']);
            exit;
        }
        
        try {
            if (isset($conn)) {
                $ins = $conn->prepare('INSERT INTO vbnet_simulations (student_id, problem_id, code) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE code = VALUES(code)');
                if ($ins) {
                    $ins->bind_param('iss', $student_id, $problem_id, $code);
                    $ok = $ins->execute();
                    $ins->close();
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
    }
}

/**
 * Execute VB.NET code and compare output with expected result
 */
function executeProblemCode($code, $topics, $topicKey, $problemId) {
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
    
    try {
        $output = executeSimulation($code);
        $validation = validateCodeAgainstRules($code, $problem);
        
        if (!$validation['success']) {
            return [
                'success' => false,
                'output' => $output,
                'expected' => $problem['expected_output'],
                'message' => $validation['message']
            ];
        }
        
        // If code structure is valid and executes without error, it's correct
        // Don't strictly compare output values since students can use different strings/numbers
        $cleanOutput = cleanOutputForComparison($output);
        
        // Check if there's actual output (not empty)
        $hasOutput = !empty(trim($cleanOutput));
        
        return [
            'success' => true,
            'output' => $output,
            'expected' => $problem['expected_output'],
            'message' => '✓ Correct! Your code structure and logic are valid!'
        ];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'output' => '',
            'expected' => $problem['expected_output'],
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

/**
 * Clean output for comparison by removing GUI_STATE line
 */
function cleanOutputForComparison($output) {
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
function validateCodeStructure($code, $topics, $topicKey, $problemId) {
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
function validateCodeAgainstRules($code, $problem) {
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
            if (!preg_match('/\bDim\s+' . $variable . '\s+As/i', $code)) {
                return [
                    'success' => false,
                    'message' => "Missing required variable declaration: '$variable'. Use 'Dim $variable As [Type]' to declare it."
                ];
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
    if (isset($problem['validation_rules']['required_operation']) && 
        $problem['validation_rules']['required_operation'] === 'concatenation') {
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
function normalizeOutput($output) {
    return trim(preg_replace('/\s+/', ' ', $output));
}

/**
 * Simple VB.NET simulation engine with strict type checking
 */
function executeSimulation($code) {
    $output = [];
    $variables = [];
    $variableTypes = [];
    $guiComponents = []; // Store GUI components
    $lineNumber = 0;
    
    $lines = explode("\n", $code);
    
    for ($i = 0; $i < count($lines); $i++) {
        $lineNumber = $i + 1;
        $line = trim($lines[$i]);
        $trimmed = $line;
        
        if (empty($line) || substr(trim($line), 0, 1) === "'") {
            continue; // Skip empty lines and comments
        }
        
        // GUI Component declarations
        if (preg_match('/^\s*Dim\s+(\w+)\s+As\s+(Button|Label|TextBox|CheckBox|RadioButton|ListBox)/i', $line, $matches)) {
            $varName = $matches[1];
            $varType = $matches[2];
            $variables[$varName] = createGUIComponent($varType);
            $variableTypes[$varName] = strtolower($varType);
            $guiComponents[$varName] = $varType;
            continue;
        }
        
        // GUI property assignments (e.g., btnSubmit.Text = "Click")
        if (preg_match('/^\s*(\w+)\.(Text|Checked|Items|SelectedItem)\s*=\s*(.+)/i', $line, $matches)) {
            $componentName = $matches[1];
            $property = $matches[2];
            $value = evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber);
            
            if (isset($guiComponents[$componentName])) {
                $variables[$componentName][$property] = $value;
            }
            continue;
        }
        
        // Sub procedure declarations (for event handlers)
        if (preg_match('/^\s*Sub\s+(\w+)\s*\(\s*\)/i', $line, $matches)) {
            $subName = $matches[1];
            $i++;
            $subBody = [];
            
            while ($i < count($lines)) {
                $subLine = trim($lines[$i]);
                if (preg_match('/^\s*End\s+Sub/i', $subLine)) {
                    break;
                }
                $subBody[] = $subLine;
                $i++;
            }
            
            // Store the subroutine
            $variables[$subName] = [
                'type' => 'subroutine',
                'body' => $subBody
            ];
            continue;
        }
        
        // Subroutine calls (e.g., btnSubmit_Click())
        if (preg_match('/^\s*(\w+)\s*\(\s*\)/i', $line, $matches)) {
            $subName = $matches[1];
            if (isset($variables[$subName]) && is_array($variables[$subName]) && 
                isset($variables[$subName]['type']) && $variables[$subName]['type'] === 'subroutine') {
                
                executeSubroutine($variables[$subName]['body'], $variables, $variableTypes, $guiComponents, $output, $lineNumber);
            }
            continue;
        }
        
        // Variable declaration: Dim name As Type [= value]
        if (preg_match('/^\s*Dim\s+(\w+)\s+As\s+(\w+)(?:\s*=\s*(.+))?/i', $line, $matches)) {
            $varName = $matches[1];
            $varType = strtolower(trim($matches[2]));
            $varValue = isset($matches[3]) ? evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber) : getDefaultValue($varType);
            
            // Validate type assignment
            if (isset($matches[3])) {
                $assignedValue = evaluateSimulation($matches[3], $variables, $variableTypes, $lineNumber);
                $assignedType = getValueType($assignedValue);
                
                if (!isTypeCompatible($varType, $assignedType, $assignedValue)) {
                    throw new Exception("Line $lineNumber: Type mismatch! Cannot assign " . getTypeDescription($assignedType) . " to variable '$varName' of type '$varType'");
                }
            }
            
            $variables[$varName] = $varValue;
            $variableTypes[$varName] = $varType;
            continue;
        }
        
        // Variable assignment: name = value
        if (preg_match('/^\s*(\w+)\s*=\s*(.+)/i', $line, $matches)) {
            $varName = $matches[1];
            $varValue = evaluateSimulation($matches[2], $variables, $variableTypes, $lineNumber);
            
            // Check if variable exists and validate type
            if (!isset($variableTypes[$varName])) {
                throw new Exception("Line $lineNumber: Variable '$varName' is not declared. Use 'Dim $varName As [Type]' first.");
            }
            
            $expectedType = $variableTypes[$varName];
            $assignedType = getValueType($varValue);
            
            if (!isTypeCompatible($expectedType, $assignedType, $varValue)) {
                throw new Exception("Line $lineNumber: Type mismatch! Cannot assign " . getTypeDescription($assignedType) . " to variable '$varName' of type '$expectedType'");
            }
            
            $variables[$varName] = $varValue;
            continue;
        }
        
        // Console.WriteLine
        if (preg_match('/Console\.WriteLine\s*\((.*)\)/i', $line, $matches)) {
            $expr = trim($matches[1]);
            $result = evaluateSimulation($expr, $variables, $variableTypes, $lineNumber);
            $output[] = $result;
            continue;
        }
        
        // For loops
        if (preg_match('/For\s+(\w+)\s+As\s+Integer\s*=\s*(\d+)\s+To\s+(\d+)/i', $line, $matches)) {
            $loopVar = $matches[1];
            $start = intval($matches[2]);
            $end = intval($matches[3]);
            
            // Store original variable if it exists
            $originalValue = isset($variables[$loopVar]) ? $variables[$loopVar] : null;
            $originalType = isset($variableTypes[$loopVar]) ? $variableTypes[$loopVar] : null;
            
            $variables[$loopVar] = $start;
            $variableTypes[$loopVar] = 'integer';
            
            $i++;
            $loopBody = [];
            while ($i < count($lines)) {
                $loopLine = trim($lines[$i]);
                if (preg_match('/^Next/i', $loopLine)) {
                    break;
                }
                $loopBody[] = $loopLine;
                $i++;
            }
            
            for ($j = $start; $j <= $end; $j++) {
                $variables[$loopVar] = $j;
                foreach ($loopBody as $bodyLine) {
                    if (preg_match('/Console\.WriteLine\s*\((.*)\)/i', $bodyLine, $m)) {
                        $expr = trim($m[1]);
                        $result = evaluateSimulation($expr, $variables, $variableTypes, $lineNumber);
                        $output[] = $result;
                    } elseif (preg_match('/^\s*(\w+)\s*=\s*(.+)/i', $bodyLine, $m)) {
                        $var = $m[1];
                        $val = evaluateSimulation($m[2], $variables, $variableTypes, $lineNumber);
                        
                        if (!isset($variableTypes[$var])) {
                            throw new Exception("Line $lineNumber: Variable '$var' is not declared.");
                        }
                        
                        $expectedType = $variableTypes[$var];
                        $assignedType = getValueType($val);
                        
                        if (!isTypeCompatible($expectedType, $assignedType, $val)) {
                            throw new Exception("Line $lineNumber: Type mismatch! Cannot assign " . getTypeDescription($assignedType) . " to variable '$var' of type '$expectedType'");
                        }
                        
                        $variables[$var] = $val;
                    }
                }
            }
            
            // Restore original variable if it existed
            if ($originalValue !== null) {
                $variables[$loopVar] = $originalValue;
                $variableTypes[$loopVar] = $originalType;
            } else {
                unset($variables[$loopVar]);
                unset($variableTypes[$loopVar]);
            }
            continue;
        }
        
        // If statements
        if (preg_match('/If\s+(.+?)\s+Then/i', $line, $matches)) {
            $condition = trim($matches[1]);
            $condResult = evaluateConditionSimulation($condition, $variables, $variableTypes, $lineNumber);
            
            $i++;
            $ifBody = [];
            $elseBody = [];
            $inElse = false;
            $inElseIf = false;
            
            while ($i < count($lines)) {
                $ifLine = trim($lines[$i]);
                if (preg_match('/^End\s+If/i', $ifLine)) {
                    break;
                }
                if (preg_match('/^ElseIf\s+(.+?)\s+Then/i', $ifLine, $elseIfMatches)) {
                    if (!$condResult && !$inElse) {
                        $elseIfCondition = trim($elseIfMatches[1]);
                        $condResult = evaluateConditionSimulation($elseIfCondition, $variables, $variableTypes, $lineNumber);
                        $inElseIf = true;
                    }
                    $i++;
                    continue;
                }
                if (preg_match('/^Else/i', $ifLine)) {
                    $inElse = true;
                    $i++;
                    continue;
                }
                if ($condResult && !$inElse && !$inElseIf) {
                    $ifBody[] = $ifLine;
                } elseif ($inElse && !$condResult) {
                    $elseBody[] = $ifLine;
                } elseif ($inElseIf && $condResult) {
                    $ifBody[] = $ifLine;
                }
                $i++;
            }
            
            $bodyToExecute = $condResult ? $ifBody : $elseBody;
            foreach ($bodyToExecute as $bodyLine) {
                if (preg_match('/Console\.WriteLine\s*\((.*)\)/i', $bodyLine, $m)) {
                    $expr = trim($m[1]);
                    $result = evaluateSimulation($expr, $variables, $variableTypes, $lineNumber);
                    $output[] = $result;
                } elseif (preg_match('/^\s*(\w+)\s*=\s*(.+)/i', $bodyLine, $m)) {
                    $var = $m[1];
                    $val = evaluateSimulation($m[2], $variables, $variableTypes, $lineNumber);
                    
                    if (!isset($variableTypes[$var])) {
                        throw new Exception("Line $lineNumber: Variable '$var' is not declared.");
                    }
                    
                    $expectedType = $variableTypes[$var];
                    $assignedType = getValueType($val);
                    
                    if (!isTypeCompatible($expectedType, $assignedType, $val)) {
                        throw new Exception("Line $lineNumber: Type mismatch! Cannot assign " . getTypeDescription($assignedType) . " to variable '$var' of type '$expectedType'");
                    }
                    
                    $variables[$var] = $val;
                } elseif (preg_match('/^\s*(\w+)\.(Text|Checked|SelectedItem)\s*=\s*(.+)/i', $bodyLine, $m)) {
                    $componentName = $m[1];
                    $property = $m[2];
                    $val = evaluateSimulation($m[3], $variables, $variableTypes, $lineNumber);
                    
                    if (isset($guiComponents[$componentName])) {
                        $variables[$componentName][$property] = $val;
                    }
                }
            }
            continue;
        }
        
        // Skip Else, ElseIf, End If, End Sub - these are handled within blocks above
        if (preg_match('/^(else|elseif|end\s+if|end\s+sub)\b/i', $trimmed)) {
            continue;
        }
        
        // Skip For loop closing (Next) - handled within For blocks above
        if (preg_match('/^next\b/i', $trimmed)) {
            continue;
        }
        
        // If we reach here, the line is not recognized as valid VB.NET syntax
        // Throw error only for unrecognized lines that aren't empty or comments
        if (!empty($line) && substr($trimmed, 0, 1) !== "'") {
            throw new Exception("Line $lineNumber: Unrecognized statement - '$line'");
        }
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
    
    // Add GUI state to output if there are GUI components
    if (!empty($guiOutput)) {
        $output[] = "GUI_STATE:" . json_encode($guiOutput);
    }
    
    // For backward compatibility, also output label text
    foreach ($guiComponents as $name => $type) {
        if (isset($variables[$name]['Text']) && in_array($type, ['Label', 'label'])) {
            $output[] = "Label: " . $variables[$name]['Text'];
        }
    }
    
    return implode("\n", $output);
}

/**
 * Create a GUI component with default properties
 */
function createGUIComponent($type) {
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
        case 'ListBox':
            return ['Items' => '', 'SelectedItem' => ''];
        default:
            return [];
    }
}

/**
 * Execute a subroutine (event handler)
 */
function executeSubroutine($body, &$variables, &$variableTypes, &$guiComponents, &$output, $lineNumber) {
    foreach ($body as $bodyLine) {
        if (empty($bodyLine) || substr(trim($bodyLine), 0, 1) === "'") {
            continue;
        }
        
        // Handle GUI property assignments
        if (preg_match('/^\s*(\w+)\.(Text|Checked|SelectedItem)\s*=\s*(.+)/i', $bodyLine, $m)) {
            $componentName = $m[1];
            $property = $m[2];
            $val = evaluateSimulation($m[3], $variables, $variableTypes, $lineNumber);
            
            if (isset($guiComponents[$componentName])) {
                $variables[$componentName][$property] = $val;
            }
            continue;
        }
        
        // Handle variable declarations
        if (preg_match('/^\s*Dim\s+(\w+)\s+As\s+(\w+)(?:\s*=\s*(.+))?/i', $bodyLine, $m)) {
            $varName = $m[1];
            $varType = strtolower(trim($m[2]));
            $varValue = isset($m[3]) ? evaluateSimulation($m[3], $variables, $variableTypes, $lineNumber) : getDefaultValue($varType);
            
            $variables[$varName] = $varValue;
            $variableTypes[$varName] = $varType;
            continue;
        }
        
        // Handle variable assignments
        if (preg_match('/^\s*(\w+)\s*=\s*(.+)/i', $bodyLine, $m)) {
            $varName = $m[1];
            $varValue = evaluateSimulation($m[2], $variables, $variableTypes, $lineNumber);
            
            if (!isset($variableTypes[$varName])) {
                throw new Exception("Line $lineNumber: Variable '$varName' is not declared in subroutine.");
            }
            
            $expectedType = $variableTypes[$varName];
            $assignedType = getValueType($varValue);
            
            if (!isTypeCompatible($expectedType, $assignedType, $varValue)) {
                throw new Exception("Line $lineNumber: Type mismatch in subroutine!");
            }
            
            $variables[$varName] = $varValue;
            continue;
        }
        
        // Handle if statements in subroutine
        if (preg_match('/If\s+(.+?)\s+Then/i', $bodyLine, $m)) {
            $condition = trim($m[1]);
            $condResult = evaluateConditionSimulation($condition, $variables, $variableTypes, $lineNumber);
            
            // Simple inline if-then (single line)
            if (preg_match('/If\s+.+?\s+Then\s+(.+)/i', $bodyLine, $thenMatch)) {
                if ($condResult) {
                    $thenStatement = trim($thenMatch[1]);
                    if (preg_match('/^\s*(\w+)\.(Text|Checked|SelectedItem)\s*=\s*(.+)/i', $thenStatement, $propMatch)) {
                        $componentName = $propMatch[1];
                        $property = $propMatch[2];
                        $val = evaluateSimulation($propMatch[3], $variables, $variableTypes, $lineNumber);
                        
                        if (isset($guiComponents[$componentName])) {
                            $variables[$componentName][$property] = $val;
                        }
                    }
                }
            }
            continue;
        }
        
        // Handle ElseIf
        if (preg_match('/ElseIf\s+(.+?)\s+Then\s+(.+)/i', $bodyLine, $m)) {
            $condition = trim($m[1]);
            $condResult = evaluateConditionSimulation($condition, $variables, $variableTypes, $lineNumber);
            
            if ($condResult) {
                $thenStatement = trim($m[2]);
                if (preg_match('/^\s*(\w+)\.(Text|Checked|SelectedItem)\s*=\s*(.+)/i', $thenStatement, $propMatch)) {
                    $componentName = $propMatch[1];
                    $property = $propMatch[2];
                    $val = evaluateSimulation($propMatch[3], $variables, $variableTypes, $lineNumber);
                    
                    if (isset($guiComponents[$componentName])) {
                        $variables[$componentName][$property] = $val;
                    }
                }
            }
            continue;
        }
    }
}

/**
 * Get default value for data type
 */
function getDefaultValue($type) {
    switch (strtolower($type)) {
        case 'integer': return 0;
        case 'string': return '';
        case 'boolean': return false;
        case 'double': return 0.0;
        default: return '';
    }
}

/**
 * Get the type of a value
 */
function getValueType($value) {
    if (is_numeric($value)) {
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
function isTypeCompatible($expectedType, $assignedType, $value) {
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
function getTypeDescription($type) {
    switch ($type) {
        case 'integer': return 'an integer value';
        case 'string': return 'a string value';
        case 'boolean': return 'a boolean value';
        case 'double': return 'a decimal value';
        default: return 'an unknown type';
    }
}

/**
 * Evaluate expressions (arithmetic, concatenation, variables) with type checking
 */
function evaluateSimulation($expr, $variables, $variableTypes, $lineNumber) {
    $expr = trim($expr);
    
    // Handle string literals
    if ((substr($expr, 0, 1) === '"' && substr($expr, -1) === '"') ||
        (substr($expr, 0, 1) === "'" && substr($expr, -1) === "'")) {
        return substr($expr, 1, -1);
    }
    
    // Handle numbers
    if (is_numeric($expr)) {
        return intval($expr);
    }
    
    // Handle boolean values
    if (strtolower($expr) === 'true') return true;
    if (strtolower($expr) === 'false') return false;
    
    // Handle GUI component property access (e.g., txtName.Text)
    if (preg_match('/^(\w+)\.(Text|Checked|SelectedItem)$/i', $expr, $matches)) {
        $componentName = $matches[1];
        $property = $matches[2];
        
        if (isset($variables[$componentName]) && is_array($variables[$componentName])) {
            return $variables[$componentName][$property] ?? '';
        }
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
        $expr = preg_replace_callback('/\b(\w+)\b/', function($m) use ($variables, $variableTypes, $lineNumber) {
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
function evaluateConditionSimulation($condition, $variables, $variableTypes, $lineNumber) {
    // Replace GUI component property access (e.g., chkAgree.Checked)
    $condition = preg_replace_callback('/(\w+)\.(Text|Checked|SelectedItem)/i', function($m) use ($variables, $lineNumber) {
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
    
    // Replace variables with values
    $condition = preg_replace_callback('/\b(\w+)\b/', function($m) use ($variables, $variableTypes, $lineNumber) {
        if (isset($variables[$m[1]])) {
            $val = $variables[$m[1]];
            
            // Skip if it's a GUI component (already handled)
            if (is_array($val)) {
                return $m[1];
            }
            
            $type = $variableTypes[$m[1]] ?? 'string';
            
            if ($type === 'string') {
                return "'" . addslashes($val) . "'";
            } elseif ($type === 'boolean') {
                return $val ? 'true' : 'false';
            }
            return $val;
        }
        // Don't throw error for keywords like 'true', 'false'
        if (in_array(strtolower($m[1]), ['true', 'false'])) {
            return $m[1];
        }
        return $m[1]; // Return as-is for further processing
    }, $condition);
    
    // Map VB operators to PHP
    $condition = str_ireplace('And', '&&', $condition);
    $condition = str_ireplace('Or', '||', $condition);
    $condition = str_ireplace('Not', '!', $condition);
    $condition = str_ireplace('=', '==', $condition);
    $condition = str_ireplace('<>', '!=', $condition);
    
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
function safe_eval($code) {
    $prev = set_error_handler(function($severity, $message, $file, $line) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
    try {
        $result = eval($code);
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
    <?php include __DIR__.'/../pages/student/includes/sidebar.php'; ?>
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
        
        html, body { height: 100%; margin: 0; }
        .main { height: 100vh; display: flex; flex-direction: column; }
        .topbar { flex-shrink: 0; background: linear-gradient(135deg,#6A5AE0,#4F8CFF); }
        .content { flex: 1; display: flex; flex-direction: column; overflow: hidden; padding: 0; }
        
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
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-color);
            color: var(--text-light);
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }
        
        .topic-btn:hover {
            background: rgba(255,255,255,0.1);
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
            background: linear-gradient(135deg,#6A5AE0,#4F8CFF);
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
            top: 0; left: 0; right: 0; bottom: 0;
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
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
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
            background: linear-gradient(135deg,#6A5AE0,#4F8CFF);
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
            overflow: hidden;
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
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s;
        }
        
        .problem-item:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .problem-item.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        
        /* Editor and Output */
        .editor-panel {
            flex: 1;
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
        }
        
        .editor-wrapper {
            flex: 1;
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
        }
        
        .problem-brief-card {
            background: var(--sidebar-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 30px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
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
            background: rgba(0,0,0,0.2);
            padding: 15px;
            border-radius: 6px;
            border-left: 3px solid #6A5AE0;
            margin-bottom: 25px;
            text-align: left;
            font-family: monospace;
            color: #ddd;
        }
        
        .btn-start-coding {
            background: linear-gradient(135deg,#6A5AE0,#4F8CFF);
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
            gap: 8px;
            padding: 10px;
            background: var(--sidebar-bg);
            border-top: 1px solid var(--border-color);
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
            background: linear-gradient(135deg,#6A5AE0,#4F8CFF);
            color: white;
        }
        
        .btn-validate:hover {
            opacity: 0.88;
        }
        
        .btn-hint {
            background: rgba(255,255,255,0.1);
            color: var(--text-light);
        }
        
        .btn-hint:hover {
            background: rgba(255,255,255,0.2);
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
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 2000;
            display: flex;
            align-items: flex-end; /* Ground the character */
            justify-content: center;
            padding: 0 40px 40px 40px; /* Added bottom padding to prevent cutting off the name tag */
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
            align-items: flex-end; /* Ground both items so they align properly */
            flex-direction: row-reverse; /* Character left, Bubble right */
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
            width: 450px; /* Made even taller as requested */
            flex-shrink: 0;
            filter: drop-shadow(0 15px 35px rgba(0,0,0,0.5));
            animation: charBounce 0.6s ease forwards;
        }
        @keyframes charBounce {
            0% { transform: translateY(20px) scale(0.9); opacity:0; }
            60% { transform: translateY(-8px) scale(1.04); opacity:1; }
            100% { transform: translateY(0) scale(1); opacity:1; }
        }
        .hint-bubble-wrap {
            position: relative;
            margin-bottom: 240px; /* Adjusted to match taller character head height */
            z-index: 10;
            flex: 1; /* Allow bubble to take up remaining space */
            max-width: 550px;
        }
        /* Comic tail pointing left toward character */
        .hint-bubble-wrap::after {
            content: '';
            position: absolute;
            bottom: 40px; /* Tail at the bottom section of the bubble */
            left: -18px;
            width: 0;
            height: 0;
            border-top: 12px solid transparent;
            border-bottom: 12px solid transparent;
            border-right: 18px solid rgba(255,255,255,0.25);
            filter: drop-shadow(-2px 2px 3px rgba(0,0,0,0.15));
        }
        .hint-bubble {
            background: rgba(255,255,255,0.13);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1.5px solid rgba(255,255,255,0.25);
            border-radius: 22px;
            padding: 30px 35px;
            max-width: 100%;
            min-width: 300px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3), inset 0 1px 0 rgba(255,255,255,0.2);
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
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        .hint-bubble-close {
            position: absolute;
            top: 10px;
            right: 12px;
            background: rgba(255,255,255,0.15);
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
        .hint-bubble-close:hover { background: rgba(255,255,255,0.3); }
        .hint-name-tag {
            font-size: 18px;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg,#6A5AE0,#4F8CFF);
            padding: 6px 24px;
            border-radius: 12px;
            text-align: center;
            margin-top: -30px;
            letter-spacing: 0.05em;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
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
        
        @media (max-width: 1200px) {
            .topics-sidebar { width: 200px; }
            .problems-list { width: 150px; }
            .output-panel { width: 200px; }
        }
    </style>
</head>
<body>
<div class="main">
  <!-- Sticky Green Topbar -->
  <div class="topbar" style="padding:0.75rem 1.5rem;display:flex;align-items:center;justify-content:space-between;box-shadow:0 2px 12px rgba(0,0,0,0.2);z-index:100;">
    <div style="display:flex;align-items:center;gap:0.75rem;">
      <div style="background:#fff;border-radius:8px;width:34px;height:34px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:#6A5AE0;flex-shrink:0;">VB</div>
      <div>
        <div style="font-size:0.92rem;font-weight:700;color:#fff;">VB.NET Simulator</div>
        <div style="font-size:0.78rem;color:rgba(255,255,255,0.7);margin-top:0.05rem;"><i class="fas fa-graduation-cap" style="font-size:0.65rem"></i> <?= htmlspecialchars($course['course_name'] ?? 'Simulation') ?></div>
      </div>
    </div>
    <div id="topbarLinks" style="display:flex;gap:0.5rem">
      <a href="/capstone/pages/student/course_view.php?id=<?= $course_id ?>" style="display:inline-flex;align-items:center;gap:0.4rem;background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);color:#fff;text-decoration:none;font-size:0.8rem;font-weight:600;padding:0.4rem 0.85rem;border-radius:8px;transition:background 0.2s;"><i class="fas fa-arrow-left"></i> Back to Course</a>
      <a href="/capstone/pages/auth/logout.php" style="display:inline-flex;align-items:center;gap:0.4rem;background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);color:#fff;text-decoration:none;font-size:0.8rem;font-weight:600;padding:0.4rem 0.85rem;border-radius:8px;transition:background 0.2s;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>

  <div class="content">
    <div class="simulator-container">
        <!-- Sidebar with Topics -->
        <div class="topics-sidebar">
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
                    <span id="difficultyBadge" class="difficulty-badge" style="display:none;"></span>
                    <div id="codingTimer" class="timer-badge" style="display:none;">
                        <i class="fas fa-clock"></i> <span id="timerText">00:00</span>
                    </div>
                </div>
            </div>
            
            <!-- Problems and Editor -->
            <div class="problems-container">
                <!-- Problems List -->
                <div class="problems-list" id="problemsList" style="display:none;"></div>
                
                <!-- Editor Panel -->
                <div class="editor-panel">
                    <div class="problem-description" id="problemDesc" style="display:none;"></div>
                    
                    <!-- Machine Problem Brief View -->
                    <div class="problem-brief-container" id="problemBrief" style="display:none;">
                        <div class="problem-brief-card">
                            <i class="fas fa-laptop-code" style="font-size: 3rem; color: #1a5c2a; margin-bottom: 15px;"></i>
                            <h2 class="problem-brief-title" id="briefTitle">Problem Title</h2>
                            <p class="problem-brief-desc" id="briefDesc">Problem Description</p>
                            <div class="problem-brief-expected">
                                <strong style="color: white; display: block; margin-bottom: 5px; font-family: sans-serif;">Expected Output:</strong>
                                <span id="briefExpected"></span>
                            </div>
                            <button class="btn-start-coding" onclick="startCoding()">
                                <i class="fas fa-play"></i> Start Solving
                            </button>
                        </div>
                    </div>

                    <!-- Actual Code Editor View -->
                    <div class="editor-wrapper" id="editorWrapper" style="display:none;">
                        <!-- GUI Preview Panel -->
                        <div class="gui-preview" id="guiPreview">
                            <div class="gui-preview-header">
                                <span>📱 Form Preview</span>
                                <button class="demo-btn" id="demoBtn" onclick="runGUIDemo()" title="Run your code first to enable demo" disabled>▶ Demo</button>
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
                                <button class="btn-hint" onclick="clearOutput()" style="flex:0; padding: 4px 8px; font-size: 11px;">Clear</button>
                            </div>
                            <div class="output-content" id="outputContent">
                                Ready to execute...
                            </div>
                            <div class="button-group">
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
                <img src="/capstone/assets/characters/char_thinking.png"
                     class="hint-character"
                     id="hintCharImg"
                     alt="Prof. Vicente thinking">
                <div class="hint-name-tag">Prof. Vicente</div>
            </div>
        </div>
    </div>
    
    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal">
        <div class="success-modal">
            <i class="fas fa-check-circle"></i>
            <h3>Code Completed!</h3>
            <p>Great job! You successfully solved the problem.</p>
            <p>Time Taken: <span class="time-taken" id="modalTimeText">00:00</span></p>
            <button onclick="closeSuccessModal()">Awesome!</button>
        </div>
    </div>
    
    <!-- Custom Alert Modal -->
    <div class="modal-overlay" id="customAlertOverlay" style="z-index: 3000;">
        <div class="success-modal" style="max-width: 400px;">
            <i class="fas fa-exclamation-circle" style="color: #fbbf24;"></i>
            <h3 style="margin-top: 10px;">Notice</h3>
            <p id="customAlertText" style="margin-top: 10px; margin-bottom: 20px; color: #5A5980; font-size: 14px; line-height: 1.5;"></p>
            <button onclick="closeCustomAlert()" style="background: linear-gradient(135deg, #6A5AE0, #4F8CFF); color: white; border: none; padding: 10px 30px; border-radius: 6px; cursor: pointer; font-weight: 600;">Got it</button>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/vb/vb.min.js"></script>
    <script>
        const topics = <?php echo json_encode($topics); ?>;
        const completedProblems = <?php echo json_encode($completedProblems ?? []); ?>;
        let editor;
        let currentTopic = null;
        let currentProblem = null;
        
        // Timer and Lock State
        let codingTimerInterval = null;
        let codingSeconds = 0;
        let isCodingLocked = false;
        
        // Custom Alert Functions
        function showCustomAlert(msg) {
            document.getElementById('customAlertText').textContent = msg;
            document.getElementById('customAlertOverlay').classList.add('active');
        }
        function closeCustomAlert() {
            document.getElementById('customAlertOverlay').classList.remove('active');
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
        
        // Prevent copying and pasting
        editor.on('beforeChange', function(cm, change) {
            if (change.origin === 'paste') {
                change.cancel();
                alert('Pasting is disabled. Please type the code manually to practice!');
            }
        });
        
        // Prevent copy/cut from the editor DOM element
        editor.getWrapperElement().addEventListener('copy', function(e) {
            e.preventDefault();
            alert('Copying is disabled.');
        });
        editor.getWrapperElement().addEventListener('cut', function(e) {
            e.preventDefault();
            alert('Cutting is disabled.');
        });
        
        // Progression Lock Helpers
        function isTopicUnlocked(topicKey) {
            const keys = Object.keys(topics);
            const idx = keys.indexOf(topicKey);
            if (idx === 0) return true;
            
            // Check if all problems in the previous topic are completed
            const prevTopicKey = keys[idx - 1];
            const prevTopic = topics[prevTopicKey];
            return prevTopic.problems.every(p => completedProblems[p.id]);
        }
        
        function isProblemUnlocked(topicKey, problemId) {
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
                    btn.onclick = () => alert('Please complete all problems in the previous topic first!');
                }
                
                container.appendChild(btn);
            }
        }
        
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
            
            // Populate problems list
            const problemsList = document.getElementById('problemsList');
            problemsList.innerHTML = '';
            problemsList.style.display = 'block';
            
            topic.problems.forEach((problem, idx) => {
                const item = document.createElement('div');
                item.className = 'problem-item' + (idx === 0 ? ' active' : '');
                
                // Mark as completed, unlocked, or locked
                if (completedProblems[problem.id]) {
                    item.className += ' completed-problem';
                    item.innerHTML = `<i class="fas fa-check-circle" style="margin-right:5px;"></i> ${problem.title}`;
                    item.onclick = () => selectProblem(topicKey, problem.id);
                } else if (isProblemUnlocked(topicKey, problem.id)) {
                    item.textContent = problem.title;
                    item.onclick = () => selectProblem(topicKey, problem.id);
                } else {
                    item.className += ' locked-item';
                    item.innerHTML = `<i class="fas fa-lock" style="margin-right:5px; font-size:10px;"></i> ${problem.title}`;
                    item.onclick = () => showCustomAlert('Please complete the previous problem first!');
                }
                
                problemsList.appendChild(item);
            });
            
            // Select first available problem to work on
            const firstUnsolved = topic.problems.find(p => isProblemUnlocked(topicKey, p.id) && !completedProblems[p.id]);
            if (firstUnsolved) {
                selectProblem(topicKey, firstUnsolved.id);
            } else if (topic.problems.length > 0) {
                selectProblem(topicKey, topic.problems[0].id); // fallback
            }
        }
        
        // Select problem
        function selectProblem(topicKey, problemId) {
            if (isCodingLocked) return;
            
            const topic = topics[topicKey];
            const problem = topic.problems.find(p => p.id === problemId);
            if (!problem) return;
            
            currentProblem = problem;
            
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
            
            // Update active problem
            document.querySelectorAll('.problem-item').forEach(item => {
                item.classList.toggle('active', item.textContent === problem.title);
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
            
            if (completedProblems[currentProblem.id]) {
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
            
            // --- NORMAL CODING MODE ---
            isCodingLocked = true;
            
            // Lock UI elements completely
            document.querySelector('.topics-sidebar').classList.add('sidebar-locked');
            document.getElementById('problemsList').classList.add('sidebar-locked');
            document.getElementById('topbarLinks').style.display = 'none'; // Hide back/logout buttons
            
            // Show Timer
            document.getElementById('codingTimer').style.display = 'inline-flex';
            
            // Save state to sessionStorage to prevent reload escapes
            sessionStorage.setItem('sim_activeProblem', currentProblem.id);
            sessionStorage.setItem('sim_activeTopic', currentTopic);
            
            // Reset and start timer
            if (!isRestoring) {
                codingSeconds = 0;
                sessionStorage.setItem('sim_activeTimer', 0);
            }
            
            const initMins = Math.floor(codingSeconds / 60).toString().padStart(2, '0');
            const initSecs = (codingSeconds % 60).toString().padStart(2, '0');
            document.getElementById('timerText').textContent = `${initMins}:${initSecs}`;
            
            clearInterval(codingTimerInterval);
            codingTimerInterval = setInterval(() => {
                codingSeconds++;
                sessionStorage.setItem('sim_activeTimer', codingSeconds);
                const mins = Math.floor(codingSeconds / 60).toString().padStart(2, '0');
                const secs = (codingSeconds % 60).toString().padStart(2, '0');
                document.getElementById('timerText').textContent = `${mins}:${secs}`;
            }, 1000);
        
            document.getElementById('problemBrief').style.display = 'none';
            
            // Show the standard problem description header
            const problem = currentProblem;
            document.getElementById('problemDesc').innerHTML = `<strong>${problem.title}</strong><br><br>${problem.description}`;
            document.getElementById('problemDesc').style.display = 'block';
            
            // Show the editor wrapper
            document.getElementById('editorWrapper').style.display = 'flex';
            
            // Refresh CodeMirror to fix rendering issues when initialized while hidden
            setTimeout(() => {
                editor.refresh();
                editor.focus();
            }, 50);
        }
        
        // Unlock Coding UI
        function unlockCoding() {
            isCodingLocked = false;
            clearInterval(codingTimerInterval);
            document.querySelector('.topics-sidebar').classList.remove('sidebar-locked');
            document.getElementById('problemsList').classList.remove('sidebar-locked');
            document.getElementById('topbarLinks').style.display = 'flex'; // Restore topbar links
            
            // Keep timer visible so they can see their time, but change color
            document.getElementById('codingTimer').style.background = 'var(--success)';
            document.getElementById('codingTimer').style.color = '#000';
            
            // Clear session storage lock
            sessionStorage.removeItem('sim_activeProblem');
            sessionStorage.removeItem('sim_activeTopic');
            sessionStorage.removeItem('sim_activeTimer');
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
                    e.preventDefault();
                    showCustomAlert('Reloading is disabled while you are solving a problem! Please finish or validate your code.');
                }
                // Prevent Ctrl+R or Cmd+R
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'r') {
                    e.preventDefault();
                    showCustomAlert('Reloading is disabled while you are solving a problem! Please finish or validate your code.');
                }
            }
        });
        
        // Setup GUI preview interactivity
        function setupGUIInteractivity(problemId) {
            const previewBtn = document.getElementById('preview-btn');
            const previewLbl = document.getElementById('preview-lbl');
            const previewTxt = document.getElementById('preview-txt');
            const previewChk = document.getElementById('preview-chk');
            
            // Store last execution state
            window.lastGUIState = window.lastGUIState || {};
            
            // Button click handler - trigger code execution
            if (previewBtn) {
                previewBtn.onclick = () => {
                    // Run the code when button is clicked
                    runCode();
                };
            }
            
            // Checkbox handler
            if (previewChk && previewLbl && problemId === 'gui4') {
                previewChk.onchange = () => {
                    // Run the code when checkbox changes
                    runCode();
                };
            }
            
            // ListBox item selection
            const listItems = document.querySelectorAll('.gui-listbox-item');
            listItems.forEach(item => {
                item.onclick = () => {
                    listItems.forEach(i => i.classList.remove('selected'));
                    item.classList.add('selected');
                };
            });
            
            // Radio button interaction
            const radios = document.querySelectorAll('input[type="radio"]');
            radios.forEach(radio => {
                radio.onclick = () => {
                    // Just ensure only one is selected (browser handles this)
                };
            });
        }
        
        // Run code
        function runCode() {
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

            outputContent.innerHTML = '<span style="color:#999;">Executing...</span>';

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
                    const timeTaken = document.getElementById('timerText').textContent;
                    html += `<div class="validation-result validation-success">${data.message} <br><strong>Time taken: ${timeTaken}</strong></div>`;
                    html += `<div style="margin-top: 10px; color: #fff;">Output:</div>`;
                    html += `<pre class="output-success">${escapeHtml(cleanOutput(data.output))}</pre>`;
                    
                    unlockCoding(); // Stop timer and unlock UI on success
                    
                    // Show Success Modal
                    document.getElementById('modalTimeText').textContent = timeTaken;
                    document.getElementById('successModal').classList.add('active');
                    
                    // Enable demo button on success
                    if (demoBtn) {
                        demoBtn.disabled = false;
                        demoBtn.title = 'Click to see the result';
                    }
                } else {
                    html += `<div class="validation-result validation-error">${data.message}</div>`;
                    if (data.output) {
                        html += `<div style="margin-top: 10px; color: #fff;">Your Output:</div>`;
                        html += `<pre class="output-warning">${escapeHtml(cleanOutput(data.output))}</pre>`;
                    }
                    if (data.expected) {
                        html += `<div style="margin-top: 10px; color: #fff;">Expected Output:</div>`;
                        html += `<pre class="output-success">${escapeHtml(data.expected)}</pre>`;
                    }
                    
                    // Disable demo button on error
                    if (demoBtn) {
                        demoBtn.disabled = true;
                        demoBtn.title = 'Fix your code errors first';
                    }
                }
                outputContent.innerHTML = html;
                saveCode();
            })
            .catch(err => {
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
                
                // Update all GUI components based on their state
                for (const [name, state] of Object.entries(guiState)) {
                    // Update labels
                    if (state.type === 'Label' && state.Text !== undefined) {
                        const previewLabel = document.getElementById('preview-lbl');
                        if (previewLabel) {
                            previewLabel.textContent = state.Text;
                            previewLabel.style.background = state.Text ? '#fff' : '#f0f0f0';
                        }
                    }
                    
                    // Update textboxes
                    if (state.type === 'TextBox' && state.Text !== undefined) {
                        const previewTxt = document.getElementById('preview-txt');
                        if (previewTxt) {
                            previewTxt.value = state.Text;
                        }
                    }
                    
                    // Update checkboxes
                    if (state.type === 'CheckBox' && state.Checked !== undefined) {
                        const previewChk = document.getElementById('preview-chk');
                        if (previewChk) {
                            previewChk.checked = state.Checked;
                        }
                    }
                    
                    // Update buttons
                    if (state.type === 'Button' && state.Text !== undefined) {
                        const previewBtn = document.getElementById('preview-btn');
                        if (previewBtn) {
                            previewBtn.textContent = state.Text;
                        }
                    }
                }
                
            } catch (e) {
                console.error('Failed to parse GUI state:', e);
            }
        }
        
        // Validate code structure
        function validateCode() {
            const code = editor.getValue();
            const outputContent = document.getElementById('outputContent');

            if (!currentTopic || !currentProblem) {
                outputContent.innerHTML = `<div class="output-error">No topic or problem selected.</div>`;
                return;
            }

            if (code.trim() === '') {
                outputContent.innerHTML = `<div class="output-error">Please enter some code before validating.</div>`;
                return;
            }

            outputContent.innerHTML = '<span style="color:#999;">Validating code structure...</span>';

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
                    outputContent.innerHTML = `<div class="validation-result validation-success">${data.message} <br><strong>Time taken: ${document.getElementById('timerText').textContent}</strong></div>`;
                    unlockCoding(); // Stop timer and unlock UI on success
                } else {
                    outputContent.innerHTML = `<div class="validation-result validation-error">${data.message}</div>`;
                }
            })
            .catch(err => {
                outputContent.innerHTML = `<div class="validation-result validation-error">Error: ${escapeHtml(err.message || String(err))}</div>`;
            });
        }
        
        // Save code
        function saveCode() {
            if (!currentProblem) return;
            const code = editor.getValue();
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=save_code&problem_id=${encodeURIComponent(currentProblem.id)}&code=${encodeURIComponent(code)}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.ok) {
                    completedProblems[currentProblem.id] = code;
                    
                    // Refresh entire UI to unlock next topics and problems
                    if (currentTopic) {
                        const currentProblemId = currentProblem.id;
                        
                        // Rebuild topics sidebar
                        document.getElementById('topicsContainer').innerHTML = '';
                        initializeUI();
                        
                        // Reselect current topic to rebuild problems list
                        selectTopic(currentTopic);
                        
                        // If there is a next problem that is newly unlocked, maybe select it?
                        // For now, keep the current problem selected (which will go to Review Mode)
                        selectProblem(currentTopic, currentProblemId);
                    }
                }
            });
        }
        
        // Clear output
        function clearOutput() {
            document.getElementById('outputContent').innerHTML = 'Ready to execute...';
        }
        
        // Toggle comic hint popup
        function toggleHint() {
            if (!currentProblem) return;
            const overlay = document.getElementById('hintComicOverlay');
            if (overlay.classList.contains('active')) {
                hideHintComic();
            } else {
                showHintComic();
            }
        }

        function showHintComic() {
            if (!currentProblem) return;
            const overlay  = document.getElementById('hintComicOverlay');
            const textEl   = document.getElementById('hintComicText');
            const charImg  = document.getElementById('hintCharImg');

            // Build a scenario-style hint message (not raw code)
            const hintScenario = buildHintScenario(currentProblem);
            textEl.innerHTML = hintScenario;

            // Reset character animation
            charImg.style.animation = 'none';
            charImg.offsetHeight; // reflow
            charImg.style.animation = '';

            overlay.classList.add('active');
        }

        function hideHintComic() {
            document.getElementById('hintComicOverlay').classList.remove('active');
        }

        function closeHintComic(e) {
            // Close only when clicking the backdrop, not the scene
            if (e.target === document.getElementById('hintComicOverlay')) {
                hideHintComic();
            }
        }

        // Converts the raw hint text into a friendly scenario-style paragraph
        function buildHintScenario(problem) {
            const rawHint = problem.hints || '';
            // Map each hint to a friendly scenario explanation
            const hintMap = {
                'var1':  'Imagine you have a box and you want to label it. In VB.NET, you first need to <em>declare</em> the box using <strong>Dim</strong>, then tell the computer what kind of thing goes inside it using <strong>As String</strong>. Without declaring first, VB.NET doesn\'t know the box exists!',
                'var2':  'Think of a variable as a container. If you want to store someone\'s age (a whole number), you need to say it\'s an <strong>Integer</strong> container — just like labeling a jar before putting something inside.',
                'var3':  'Imagine trying to put a word into a box labeled \'Numbers Only\'. VB.NET won\'t allow it! You need to store numbers in Integer variables and text in String variables — they must match!',
                'if1':   'Think of an If statement like a gate with a guard. The guard checks a condition — <em>\'Is the person older than 18?\'</em>. If yes, they go one way. If no, they go another. Don\'t forget the magic word <strong>Then</strong> — it tells the guard to open the gate!',
                'if2':   'Imagine a report card checker: first check for an A, then a B, then a C, and finally anything lower is an F. Each step uses <strong>ElseIf</strong> to check the next condition only if the previous one was false.',
                'loop1': 'Picture a machine that repeats a task. A <strong>For</strong> loop says: \'Start at 1, keep going until you reach 5, then stop.\' The word <strong>Next</strong> at the end tells the machine to go back and try again.',
                'loop2': 'Imagine a cashier adding up items one by one. Each time around the loop, you <em>add the current number</em> to a running total. The variable <strong>sum</strong> grows bigger with each step!',
                'str1':  'In VB.NET, strings are joined using the <strong>&</strong> symbol — think of it like glue between two pieces of paper. While + works for numbers, <strong>&</strong> is the proper way to stick strings together.',
                'str2':  'When you mix text and numbers, think of <strong>&</strong> as a universal connector. VB.NET is smart enough to convert numbers into text automatically when you join them with &.',
                'gui1':  'Think of a Sub as a recipe that runs when a button is clicked. Inside the recipe, you write what should happen — like telling a label to show a new message. The label needs its <strong>.Text</strong> property set!',
                'gui2':  'Imagine copying a name from a sticky note (TextBox) and writing it on a whiteboard (Label). You access what\'s written using <strong>.Text</strong> — both reading from the TextBox and writing to the Label.',
                'gui3':  'TextBoxes store text (strings), but to do math you need numbers! Use <strong>CInt()</strong> to convert text into a number, do your calculation, then use <strong>CStr()</strong> to convert the result back to text for the Label.',
                'gui4':  'A CheckBox is like a light switch — it\'s either ON (Checked = True) or OFF (Checked = False). Check its <strong>.Checked</strong> property inside your If statement to know which state it\'s in!',
                'gui5':  'Radio buttons are like multiple choice — only one can be selected at a time. Check each button\'s <strong>.Checked</strong> property to find out which option the user picked.',
                'gui6':  'A ListBox holds multiple items like a shopping list. When a user picks one, access it using <strong>.SelectedItem</strong> — it gives you exactly what the user highlighted.'
            };

            // Try to find a scenario match by problem ID
            if (problem.id && hintMap[problem.id]) {
                return hintMap[problem.id];
            }

            // Fallback: wrap raw hint in a friendly sentence
            return `Here\'s a clue: <em>${rawHint}</em>. Think about what the problem is asking you to fix — look at the blanks or errors and match them with the rule!`;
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
                    return;
                }
                
                // Restore timer
                codingSeconds = parseInt(sessionStorage.getItem('sim_activeTimer')) || 0;
                
                // Select topic and problem to recreate the state
                selectTopic(activeTopicKey);
                selectProblem(activeTopicKey, activeProblemId);
                
                // Alert the user that they can't escape
                showCustomAlert('You reloaded the page during an active simulation. You have been placed back into the problem where you left off.');
                
                // Auto start coding in restore mode
                startCoding(true);
            }
        }, 300); // Slight delay to ensure UI is ready
    </script>
</body>
</html>