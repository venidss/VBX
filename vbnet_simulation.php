<?php
// vbnet_simulation.php
// Interactive topic-based VB.NET simulation with problem scenarios.

session_start();

// Restrict access: only logged-in students can view this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

$student_id = $_SESSION['user_id'];

// Include DB connection if available
if (file_exists(__DIR__ . '/db.php')) {
    include __DIR__ . '/db.php';
    $createSql = "CREATE TABLE IF NOT EXISTS vbnet_simulations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(191) NOT NULL,
        code TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createSql);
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
                'starter_code' => 'Dim name As String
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
                'starter_code' => 'Dim age As Integer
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
If age > 18 Then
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
ElseIf score >= 80 Then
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
                'starter_code' => 'For i As Integer = 1 To 5
    Console.WriteLine(i)
Next',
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
    sum = sum + i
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
Console.WriteLine(firstName & " " & lastName)',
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
Console.WriteLine("Name: " & name & ", Age: " & age)',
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
        $code = isset($_POST['code']) ? (string) $_POST['code'] : '';
        header('Content-Type: application/json');
        try {
            if (isset($conn)) {
                $ins = $conn->prepare('INSERT INTO vbnet_simulations (student_id, code) VALUES (?, ?)');
                if ($ins) {
                    $ins->bind_param('ss', $student_id, $code);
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
        
        // Check if output matches expected
        $normalizedOutput = normalizeOutput($output);
        $normalizedExpected = normalizeOutput($problem['expected_output']);
        
        $isCorrect = $normalizedOutput === $normalizedExpected;
        
        return [
            'success' => $isCorrect,
            'output' => $output,
            'expected' => $problem['expected_output'],
            'message' => $isCorrect ? '✓ Correct! Your solution works perfectly!' : '✗ Output does not match expected result.'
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
    $lineNumber = 0;
    
    $lines = explode("\n", $code);
    
    for ($i = 0; $i < count($lines); $i++) {
        $lineNumber = $i + 1;
        $line = trim($lines[$i]);
        $trimmed = $line;
        
        if (empty($line) || substr(trim($line), 0, 1) === "'") {
            continue; // Skip empty lines and comments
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
                }
            }
            continue;
        }
        
        // Skip Else, ElseIf, End If - these are handled within If blocks above
        if (preg_match('/^(else|elseif|end\s+if)\b/i', $trimmed)) {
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
    
    return implode("\n", $output);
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
    // Replace variables with values
    $condition = preg_replace_callback('/\b(\w+)\b/', function($m) use ($variables, $variableTypes, $lineNumber) {
        if (isset($variables[$m[1]])) {
            $val = $variables[$m[1]];
            $type = $variableTypes[$m[1]] ?? 'string';
            
            if ($type === 'string') {
                return "'" . addslashes($val) . "'";
            } elseif ($type === 'boolean') {
                return $val ? 'true' : 'false';
            }
            return $val;
        }
        throw new Exception("Line $lineNumber: Variable '{$m[1]}' is not defined in condition");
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
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VB.NET Interactive Simulator - VISBAEXP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/theme/visual-studio.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --dark-bg: #1e1e1e;
            --sidebar-bg: #252526;
            --text-light: #d4d4d4;
            --border-color: #454545;
            --success: #4ec9b0;
            --error: #f48771;
            --warning: #ce9178;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--dark-bg);
            color: var(--text-light);
            overflow: hidden;
            height: 100vh;
        }
        
        .simulator-container {
            display: flex;
            height: 100vh;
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
            border-color: var(--primary);
        }
        
        .topic-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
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
            background: var(--primary);
            color: white;
        }
        
        .btn-validate:hover {
            background: #2a85f0;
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
                <span id="difficultyBadge" class="difficulty-badge" style="display:none;"></span>
            </div>
            
            <!-- Problems and Editor -->
            <div class="problems-container">
                <!-- Problems List -->
                <div class="problems-list" id="problemsList" style="display:none;"></div>
                
                <!-- Editor Panel -->
                <div class="editor-panel">
                    <div class="problem-description" id="problemDesc" style="display:none;"></div>
                    
                    <div class="editor-wrapper">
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
                                <button class="btn-sm btn-hint" onclick="showSolution()">👁️ Solution</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Hint and Solution Display -->
    <div id="hintBox" class="hint-box" style="position:fixed; bottom:20px; right:20px; max-width:300px; display:none;"></div>
    <div id="solutionBox" class="solution-box" style="position:fixed; bottom:20px; right:20px; max-width:300px; display:none;"></div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/vb/vb.min.js"></script>
    <script>
        const topics = <?php echo json_encode($topics); ?>;
        let editor;
        let currentTopic = null;
        let currentProblem = null;
        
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
        
        // Initialize UI
        function initializeUI() {
            const container = document.getElementById('topicsContainer');
            for (const [key, topic] of Object.entries(topics)) {
                const btn = document.createElement('button');
                btn.className = 'topic-btn';
                btn.innerHTML = `<strong>${topic.title}</strong><br><small style="color:#999;">${topic.difficulty}</small>`;
                btn.onclick = () => selectTopic(key);
                container.appendChild(btn);
            }
        }
        
        // Select topic
        function selectTopic(topicKey) {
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
                item.textContent = problem.title;
                item.onclick = () => selectProblem(topicKey, problem.id);
                problemsList.appendChild(item);
            });
            
            // Select first problem
            if (topic.problems.length > 0) {
                selectProblem(topicKey, topic.problems[0].id);
            }
        }
        
        // Select problem
        function selectProblem(topicKey, problemId) {
            const topic = topics[topicKey];
            const problem = topic.problems.find(p => p.id === problemId);
            if (!problem) return;
            
            currentProblem = problem;
            
            // Update description
            document.getElementById('problemDesc').innerHTML = `<strong>${problem.title}</strong><br><br>${problem.description}`;
            document.getElementById('problemDesc').style.display = 'block';
            
            // Load starter code
            editor.setValue(problem.starter_code);
            
            // Update active problem
            document.querySelectorAll('.problem-item').forEach(item => {
                item.classList.toggle('active', item.textContent === problem.title);
            });
            
            clearOutput();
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
                if (data.success) {
                    html += `<div class="validation-result validation-success">${data.message}</div>`;
                    html += `<div style="margin-top: 10px; color: #fff;">Output:</div>`;
                    html += `<pre class="output-success">${escapeHtml(data.output)}</pre>`;
                } else {
                    html += `<div class="validation-result validation-error">${data.message}</div>`;
                    if (data.output) {
                        html += `<div style="margin-top: 10px; color: #fff;">Your Output:</div>`;
                        html += `<pre class="output-warning">${escapeHtml(data.output)}</pre>`;
                    }
                    if (data.expected) {
                        html += `<div style="margin-top: 10px; color: #fff;">Expected Output:</div>`;
                        html += `<pre class="output-success">${escapeHtml(data.expected)}</pre>`;
                    }
                }
                outputContent.innerHTML = html;
                saveCode();
            })
            .catch(err => {
                outputContent.innerHTML = `<div class="validation-result validation-error">Error: ${escapeHtml(err.message || String(err))}</div>`;
            });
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
                    outputContent.innerHTML = `<div class="validation-result validation-success">${data.message}</div>`;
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
            const code = editor.getValue();
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=save_code&code=${encodeURIComponent(code)}`
            });
        }
        
        // Clear output
        function clearOutput() {
            document.getElementById('outputContent').innerHTML = 'Ready to execute...';
        }
        
        // Toggle hint
        function toggleHint() {
            const hint = document.getElementById('hintBox');
            if (currentProblem) {
                if (hint.style.display === 'none') {
                    hint.innerHTML = `<strong>💡 Hint</strong><br>${currentProblem.hints}`;
                    hint.style.display = 'block';
                } else {
                    hint.style.display = 'none';
                }
            }
        }
        
        // Show solution
        function showSolution() {
            const solution = document.getElementById('solutionBox');
            if (currentProblem) {
                if (solution.style.display === 'none') {
                    solution.innerHTML = `<strong>Solution:</strong><pre>${escapeHtml(currentProblem.solution_code)}</pre>`;
                    solution.style.display = 'block';
                } else {
                    solution.style.display = 'none';
                }
            }
        }
        
        function escapeHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
        
        // Initialize on load
        initializeUI();
    </script>
</body>
</html>