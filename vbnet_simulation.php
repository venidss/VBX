<?php
// vbnet_simulation.php
// A simple student-only VB.NET simulation page.
// This page provides a textarea for typing VB.NET-like code and a simulated "Run Simulation"
// action which detects common VB.NET keywords and prints example outputs.
// Optional: saves/loads last code for the logged-in student using the project's database.

session_start();

// Restrict access: only logged-in students can view this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

// Include DB connection if available for optional save/load of last code.
$saved_code = '';
$student_id = $_SESSION['user_id'];
if (file_exists(__DIR__ . '/db.php')) {
    include __DIR__ . '/db.php';

    // Ensure a simple table exists to store student code. We'll create it if it doesn't exist.
    $createSql = "CREATE TABLE IF NOT EXISTS vbnet_simulations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(191) NOT NULL,
        code TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createSql);

    // Load last saved code for this student, if any.
    $stmt = $conn->prepare('SELECT code FROM vbnet_simulations WHERE student_id = ? ORDER BY updated_at DESC LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $student_id);
        $stmt->execute();
        $stmt->bind_result($saved_code);
        $stmt->fetch();
        $stmt->close();
    }
}

// If saving code via POST (AJAX will POST to same file), handle it here and return JSON.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_code') {
    // Basic validation and safety.
    $codeToSave = isset($_POST['code']) ? $_POST['code'] : '';
    $student_id = $_SESSION['user_id'];

    // Upsert: insert a new row for simplicity (we use student_id + timestamp ordering when loading)
    if (isset($conn)) {
        $ins = $conn->prepare('INSERT INTO vbnet_simulations (student_id, code) VALUES (?, ?)');
        if ($ins) {
            $ins->bind_param('ss', $student_id, $codeToSave);
            $ok = $ins->execute();
            $ins->close();
            header('Content-Type: application/json');
            echo json_encode(['ok' => $ok]);
            exit;
        }
    }

    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => 'DB not available']);
    exit;
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VB.NET Simulation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/theme/monokai.min.css" rel="stylesheet">
    <style>
        :root{
            --primary: #37005d;
            --accent: #fdc500;
            --secondary: #7d2dba;
            --bg: #ffffff;
            --muted: #f4f4f7;
            --mono: "Courier New", monospace;
        }
        body{font-family: Arial, Helvetica, sans-serif; margin:0; padding:0; background:var(--muted); color:#111}
        .container{max-width:1140px; margin:18px auto; padding:16px}
        header{background:linear-gradient(90deg,var(--primary),var(--secondary)); color:white; padding:14px 18px; border-radius:8px}
        header h1{margin:0; font-size:20px}
        
        .editor-panel{background:white; border-radius:8px; padding:16px; margin-top:12px; box-shadow:0 2px 6px rgba(0,0,0,0.04)}
        .help-panel{background:white; border-radius:8px; padding:16px; margin-top:12px}
        label{display:block; font-weight:600; margin-bottom:8px}
        
        .CodeMirror {
            height: 300px;
            border-radius: 6px;
            border: 1px solid #ddd;
            font-family: var(--mono);
            font-size: 14px;
        }
        
        .controls{display:flex; gap:8px; margin-top:12px; flex-wrap:wrap}
        button.run{background:var(--accent); border:none; color:#111; padding:10px 18px; border-radius:6px; cursor:pointer; font-weight:700; display:flex; align-items:center; gap:6px}
        button.save{background:var(--secondary); border:none; color:#fff; padding:10px 18px; border-radius:6px; cursor:pointer; display:flex; align-items:center; gap:6px}
        button:disabled{opacity:0.7; cursor:not-allowed}
        
        .output-panel{background:white; border-radius:8px; padding:16px; margin-top:12px}
        .output{
            background:#1e1e1e;
            color:#d4d4d4;
            padding:12px;
            border-radius:6px;
            min-height:100px;
            font-family:var(--mono);
            white-space:pre-wrap;
            position:relative;
        }
        .output.running:before{
            content:"";
            position:absolute;
            top:0;
            left:0;
            right:0;
            height:3px;
            background:var(--accent);
            animation:loading 1s infinite linear;
            border-radius:6px 6px 0 0;
        }
        @keyframes loading{
            0%{background-position-x:0%}
            100%{background-position-x:200%}
        }
        
        .examples-grid{
            display:grid;
            grid-template-columns:repeat(auto-fill, minmax(280px,1fr));
            gap:12px;
            margin-top:12px;
        }
        .example-card{
            background:#fff;
            padding:12px;
            border-radius:6px;
            border:1px solid #ddd;
        }
        .example-card pre{
            background:#f8f9fa;
            padding:8px;
            border-radius:4px;
            margin:8px 0;
            font-size:13px;
        }
        .example-card button{
            background:none;
            border:1px solid var(--secondary);
            color:var(--secondary);
            padding:4px 8px;
            border-radius:4px;
            font-size:13px;
            cursor:pointer;
        }
        
        /* Responsive tweaks */
        @media (max-width:768px){
            .container{padding:12px}
            header h1{font-size:18px}
            .controls{flex-direction:column}
            button.run, button.save{width:100%}
            .CodeMirror{height:240px}
        }
    </style>
</head>
<body>
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="student_dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">VB.NET Simulation</li>
            </ol>
        </nav>

        <header>
            <h1>VB.NET Simulation</h1>
        </header>

        <div class="row mt-3">
            <div class="col-lg-8">
                <!-- Main Editor Panel -->
                <div class="editor-panel">
                    <label for="code">Code Editor</label>
                    <textarea id="code" placeholder="' Type your VB.NET code here..."><?php echo htmlspecialchars($saved_code); ?></textarea>

                    <div class="controls">
                        <button class="run" id="runBtn">
                            <i class="fas fa-play"></i>
                            Run Simulation
                        </button>
                        <button class="save" id="saveBtn">
                            <i class="fas fa-save"></i>
                            Save Code
                        </button>
                    </div>
                </div>

                <!-- Output Panel -->
                <div class="output-panel">
                    <label>
                        <i class="fas fa-terminal"></i>
                        Output Console
                    </label>
                    <div id="output" class="output">Ready. Type code and press "Run Simulation".</div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Help Panel -->
                <div class="help-panel">
                    <h5>
                        <i class="fas fa-book"></i>
                        Quick Examples
                    </h5>
                    <div class="examples-grid">
                        <div class="example-card">
                            <h6>Hello World</h6>
                            <pre>Console.WriteLine("Hello, World!")</pre>
                            <button onclick="loadExample(this)">Try It</button>
                        </div>
                        <div class="example-card">
                            <h6>Variables</h6>
                            <pre>Dim name As String = "John"
Console.WriteLine("Hello, " & name)</pre>
                            <button onclick="loadExample(this)">Try It</button>
                        </div>
                        <div class="example-card">
                            <h6>If Statement</h6>
                            <pre>Dim score As Integer = 85
If score >= 80 Then
    Console.WriteLine("You passed!")
End If</pre>
                            <button onclick="loadExample(this)">Try It</button>
                        </div>
                        <div class="example-card">
                            <h6>For Loop</h6>
                            <pre>For i As Integer = 1 To 3
    Console.WriteLine("Count: " & i)
Next</pre>
                            <button onclick="loadExample(this)">Try It</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Include required scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/vb/vb.min.js"></script>

    <!-- JavaScript: lightweight parser that detects VB.NET keywords and simulates outputs. -->
    <script>
    // Initialize CodeMirror editor with VB.NET syntax highlighting
    var editor = CodeMirror.fromTextArea(document.getElementById('code'), {
        mode: 'vb',
        theme: 'monokai',
        lineNumbers: true,
        indentUnit: 4,
        smartIndent: true,
        indentWithTabs: false,
        lineWrapping: true,
        extraKeys: {
            "Tab": function(cm) {
                if (cm.somethingSelected()) {
                    cm.indentSelection("add");
                } else {
                    cm.replaceSelection("    ", "end");
                }
            }
        }
    });

    // Load an example into the editor
    function loadExample(btn) {
        var code = btn.previousElementSibling.textContent;
        editor.setValue(code);
        editor.focus();
    }

    // Main simulation logic
    (function(){
        var runBtn = document.getElementById('runBtn');
        var saveBtn = document.getElementById('saveBtn');
        var outputEl = document.getElementById('output');
        var simulationState = { running: false };

        // Enhanced sleep utility that can be cancelled
        function sleep(ms, state) {
            return new Promise(function(resolve) {
                if (!state.running) {
                    resolve();
                    return;
                }
                setTimeout(resolve, ms);
            });
        }

        // Process Console.WriteLine with string concatenation
        function processWriteLine(code) {
            const writeLineRegex = /Console\.WriteLine\s*\((.*?)\)/gi;
            const stringLiteralRegex = /"([^"]*?)"/g;
            const variableRegex = /(\w+)/g;
            let variables = new Map();
            
            // Extract variable declarations
            const dimRegex = /Dim\s+(\w+)\s+As\s+\w+\s*=\s*([^'\n]+)/gi;
            let dim;
            while ((dim = dimRegex.exec(code)) !== null) {
                variables.set(dim[1].toLowerCase(), dim[2].trim());
            }

            let matches = code.matchAll(writeLineRegex);
            let output = [];

            for (let match of matches) {
                let expr = match[1];
                // Handle string concatenation with &
                let parts = expr.split('&').map(p => p.trim());
                let result = parts.map(part => {
                    if (part.startsWith('"') && part.endsWith('"')) {
                        return part.slice(1, -1);
                    }
                    let varName = part.toLowerCase();
                    return variables.has(varName) ? variables.get(varName) : part;
                }).join('');
                output.push(result);
            }

            return output.join('\n');
        }

        // Enhanced simulation with more VB.NET features
        async function runSimulation(){
            if (simulationState.running) return;
            simulationState.running = true;
            runBtn.disabled = true;
            outputEl.textContent = 'Simulation running...\n';
            outputEl.classList.add('running');

            try {
                let code = editor.getValue();
                await sleep(300, simulationState);

                // Check syntax first
                let syntaxErrors = checkSyntax(code);
                if (syntaxErrors.length > 0) {
                    outputEl.textContent = 'Compilation Errors:\n' + syntaxErrors.join('\n');
                    return;
                }

                await sleep(400, simulationState);

                // Process different VB.NET constructs
                let output = [];

                // Handle Console.WriteLine statements (with string concatenation)
                let writeLineOutput = processWriteLine(code);
                if (writeLineOutput) {
                    output.push(writeLineOutput);
                }

                // Handle For loops
                const forLoopRegex = /For\s+(\w+)\s+As\s+Integer\s*=\s*(\d+)\s+To\s+(\d+)([\s\S]*?)Next/gi;
                let forLoop;
                while ((forLoop = forLoopRegex.exec(code)) !== null) {
                    let [_, varName, start, end, body] = forLoop;
                    for (let i = parseInt(start); i <= parseInt(end); i++) {
                        let iterationCode = body.replace(new RegExp(varName, 'g'), i.toString());
                        let iterOutput = processWriteLine(iterationCode);
                        if (iterOutput) output.push(iterOutput);
                    }
                }

                // Enhanced If statement handling with better pattern matching
                const ifRegex = /\bIf\s+(.*?)\s+Then\s*([\s\S]*?)(?:\s*Else\s*([\s\S]*?))?\s*End\s+If\b/gi;
                let ifStatement;
                let ifBlocks = [];
                let lastIndex = 0;
                
                while ((ifStatement = ifRegex.exec(code)) !== null) {
                    let [_, condition, thenBlock, elseBlock] = ifStatement;
                    ifBlocks.push({
                        index: ifStatement.index,
                        length: ifStatement[0].length
                    });

                    // Clean up blocks, maintaining line breaks
                    thenBlock = thenBlock ? thenBlock.replace(/^\s*[\r\n]+|\s+$/g, '') : '';
                    elseBlock = elseBlock ? elseBlock.replace(/^\s*[\r\n]+|\s+$/g, '') : '';

                    let conditionMet = evaluateCondition(condition);
                    let blockToExecute = conditionMet ? thenBlock : (elseBlock || '');

                    let blockOutput = processWriteLine(blockToExecute);
                    if (blockOutput) output.push(blockOutput);
                }

                // Show final output with debug info
                let result = [];
                if (output.length > 0) {
                    result.push(output.join('\n'));
                } else {
                    result.push('Program completed without output.');
                    result.push('Tip: Use Console.WriteLine() to display results.');
                }
                outputEl.textContent = result.join('\n');

            } catch (e) {
                outputEl.textContent = 'Runtime Error:\n' + e.message;
            } finally {
                simulationState.running = false;
                runBtn.disabled = false;
                outputEl.classList.remove('running');
            }
        }

        // Advanced syntax checking with precise If/End If block detection
        function checkSyntax(code) {
            let errors = [];
            
            // Stack-based approach for matching If/End If blocks with improved Then detection
            let lines = code.split('\n');
            let ifStack = [];
            let ifCount = 0;
            let endIfCount = 0;
            
            // First pass: find multi-line If blocks
            let multiLineIf = false;
            let currentIfLine = null;
            
            lines.forEach((line, index) => {
                let trimmedLine = line.trim().toLowerCase();
                
                // Check for If statements
                if (/^if\b/.test(trimmedLine)) {
                    ifCount++;
                    currentIfLine = index + 1;
                    
                    // Check for Then on same line
                    if (!/\bthen\b/.test(trimmedLine)) {
                        // Look ahead for Then on next line
                        if (index + 1 < lines.length && /^\s*then\b/i.test(lines[index + 1].trim())) {
                            multiLineIf = true;
                        } else {
                            errors.push(`Error: Line ${index + 1}: If statement missing Then keyword`);
                        }
                    }
                    ifStack.push(index + 1);
                } else if (multiLineIf && /^\s*then\b/i.test(trimmedLine)) {
                    multiLineIf = false;
                }
                
                // Check for End If
                if (/^end\s+if\b/.test(trimmedLine)) {
                    endIfCount++;
                    if (ifStack.length > 0) {
                        ifStack.pop();
                    }
                }
            });
            
            // Report unmatched blocks
            if (ifCount !== endIfCount) {
                errors.push(`Error: Mismatched If/End If blocks (${ifCount} If, ${endIfCount} End If)`);
                if (ifStack.length > 0) {
                    errors.push(`Hint: If statements at lines [${ifStack.join(', ')}] are missing End If`);
                }
            }

            // Check for mismatched For/Next
            let forCount = (code.match(/\bFor\b/g) || []).length;
            let nextCount = (code.match(/\bNext\b/g) || []).length;
            if (forCount !== nextCount) {
                errors.push(`Error: Mismatched For/Next blocks (${forCount} For, ${nextCount} Next)`);
            }

            // Check for missing Then in If statements
            let ifThenRegex = /\bIf\b(?![^\n]*\bThen\b)/g;
            if (code.match(ifThenRegex)) {
                errors.push('Error: If statement missing Then keyword');
            }

            return errors;
        }

        // Improved condition evaluation with variable & string support
        function evaluateCondition(condition) {
            try {
                // Basic sanitization
                condition = condition.trim();

                // Replace VB equality operator (=) with JS (==)
                condition = condition.replace(/(\w+)\s*=\s*(\w+)/g, '$1 == $2');

                // Replace VB logicals with JS equivalents
                condition = condition
                    .replace(/\bAndAlso\b/gi, '&&')
                    .replace(/\bOrElse\b/gi, '||')
                    .replace(/\bAnd\b/gi, '&&')
                    .replace(/\bOr\b/gi, '||')
                    .replace(/\bNot\b/gi, '!');

                // Remove Then keyword if present
                condition = condition.replace(/Then/g, '');

                // Replace VB true/false with JS casing
                condition = condition
                    .replace(/\bTrue\b/gi, 'true')
                    .replace(/\bFalse\b/gi, 'false');

                // Handle string comparisons (replace = with ==)
                condition = condition.replace(/"([^"]+)"\s*=\s*"([^"]+)"/g, '"$1" == "$2"');

                // Evaluate safely using Function constructor
                return Function(`"use strict"; return (${condition});`)();
            } catch (err) {
                console.warn('Condition evaluation error:', err);
                return false;
            }
        }

        // Enhanced save function with better feedback
        function saveCode(){
            if (saveBtn.disabled) return;
            
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

            var xhr = new XMLHttpRequest();
            xhr.open('POST', window.location.href, true);
            xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
            xhr.onreadystatechange = function(){
                if (xhr.readyState === 4){
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res.ok) {
                            saveBtn.innerHTML = '<i class="fas fa-check"></i> Saved';
                            setTimeout(() => {
                                saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Code';
                                saveBtn.disabled = false;
                            }, 1200);
                        } else {
                            throw new Error(res.error || 'Save failed');
                        }
                    } catch(e) {
                        saveBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error';
                        setTimeout(() => {
                            saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Code';
                            saveBtn.disabled = false;
                        }, 2000);
                    }
                }
            };
            var params = 'action=save_code&code=' + encodeURIComponent(editor.getValue() || '');
            xhr.send(params);
        }

        // Event listeners
        runBtn.addEventListener('click', runSimulation);
        saveBtn.addEventListener('click', saveCode);

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+Enter or F5 to run
            if ((e.ctrlKey && e.key === 'Enter') || e.key === 'F5') {
                e.preventDefault();
                runSimulation();
            }
            // Ctrl+S to save
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                saveCode();
            }
        });
    })();
    </script>
</body>
</html>
