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
    <title>VB.NET IDE - VISBAEXP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/theme/visual-studio.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --vscode-bg: #1e1e1e;
            --vscode-sidebar: #252526;
            --vscode-toolbar: #3c3c3c;
            --vscode-text: #d4d4d4;
            --vscode-blue: #007acc;
            --vscode-green: #4ec9b0;
            --vscode-orange: #ce9178;
            --vscode-border: #454545;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--vscode-bg);
            color: var(--vscode-text);
            overflow: hidden;
            height: 100vh;
        }
        
        /* IDE Layout */
        .ide-container {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
        
        /* Top Menu Bar */
        .menu-bar {
            background: var(--vscode-toolbar);
            height: 35px;
            display: flex;
            align-items: center;
            padding: 0 10px;
            border-bottom: 1px solid var(--vscode-border);
            gap: 20px;
            flex-shrink: 0;
        }
        
        .menu-item {
            color: var(--vscode-text);
            text-decoration: none;
            padding: 5px 12px;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.2s;
            border-radius: 3px;
        }
        
        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        /* Toolbar */
        .toolbar {
            background: var(--vscode-sidebar);
            height: 50px;
            display: flex;
            align-items: center;
            padding: 0 15px;
            border-bottom: 1px solid var(--vscode-border);
            gap: 10px;
            flex-shrink: 0;
        }
        
        .toolbar-btn {
            background: var(--vscode-blue);
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            font-weight: 500;
        }
        
        .toolbar-btn:hover:not(:disabled) {
            background: #005a9e;
            transform: translateY(-1px);
        }
        
        .toolbar-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .toolbar-btn.success {
            background: #16825d;
        }
        
        .toolbar-btn.success:hover:not(:disabled) {
            background: #14704f;
        }
        
        .toolbar-btn.secondary {
            background: #5a5a5a;
        }
        
        .toolbar-btn.secondary:hover:not(:disabled) {
            background: #4a4a4a;
        }
        
        .toolbar-divider {
            width: 1px;
            height: 30px;
            background: var(--vscode-border);
            margin: 0 5px;
        }
        
        /* Main Content Area */
        .ide-body {
            display: flex;
            flex: 1;
            overflow: hidden;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: var(--vscode-sidebar);
            border-right: 1px solid var(--vscode-border);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        
        .sidebar-header {
            padding: 12px 15px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 600;
            color: #999;
            border-bottom: 1px solid var(--vscode-border);
        }
        
        .file-tree {
            flex: 1;
            overflow-y: auto;
            padding: 8px;
        }
        
        .file-item {
            padding: 6px 10px;
            cursor: pointer;
            border-radius: 3px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 2px;
        }
        
        .file-item:hover {
            background: rgba(255,255,255,0.08);
        }
        
        .file-item.active {
            background: rgba(0,122,204,0.3);
        }
        
        .file-item i {
            color: var(--vscode-blue);
        }
        
        /* Editor Area */
        .editor-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .tabs {
            background: var(--vscode-toolbar);
            display: flex;
            align-items: flex-end;
            padding: 0 10px;
            border-bottom: 1px solid var(--vscode-border);
            min-height: 35px;
        }
        
        .tab {
            background: transparent;
            border: none;
            color: #888;
            padding: 8px 16px;
            cursor: pointer;
            font-size: 13px;
            border-top: 2px solid transparent;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .tab.active {
            background: var(--vscode-bg);
            color: white;
            border-top-color: var(--vscode-blue);
        }
        
        .tab:hover:not(.active) {
            color: white;
        }
        
        .editor-wrapper {
            flex: 1;
            position: relative;
            overflow: hidden;
        }
        
        .CodeMirror {
            height: 100% !important;
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Bottom Panel */
        .bottom-panel {
            background: var(--vscode-sidebar);
            border-top: 1px solid var(--vscode-border);
            display: flex;
            flex-direction: column;
            height: 280px;
            flex-shrink: 0;
            resize: vertical;
            overflow: hidden;
        }
        
        .panel-tabs {
            display: flex;
            background: var(--vscode-toolbar);
            border-bottom: 1px solid var(--vscode-border);
            padding: 0 10px;
        }
        
        .panel-tab {
            background: none;
            border: none;
            color: #888;
            padding: 10px 16px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
        }
        
        .panel-tab.active {
            color: white;
            border-bottom-color: var(--vscode-blue);
        }
        
        .panel-tab:hover:not(.active) {
            color: white;
        }
        
        .panel-content {
            flex: 1;
            overflow-y: auto;
            padding: 12px 15px;
            font-family: 'Consolas', monospace;
            font-size: 13px;
            line-height: 1.6;
        }
        
        .output-line {
            margin-bottom: 4px;
        }
        
        .output-error {
            color: #f48771;
        }
        
        .output-success {
            color: var(--vscode-green);
        }
        
        .output-info {
            color: #75beff;
        }
        
        /* Status Bar */
        .status-bar {
            background: var(--vscode-blue);
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 15px;
            font-size: 12px;
            color: white;
            flex-shrink: 0;
        }
        
        .status-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* Examples Panel */
        .examples-panel {
            padding: 15px;
            overflow-y: auto;
        }
        
        .example-card {
            background: var(--vscode-toolbar);
            border: 1px solid var(--vscode-border);
            border-radius: 4px;
            padding: 12px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .example-card:hover {
            background: #2d2d2d;
            border-color: var(--vscode-blue);
        }
        
        .example-card h6 {
            color: var(--vscode-blue);
            font-size: 13px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .example-card pre {
            background: var(--vscode-bg);
            padding: 10px;
            border-radius: 3px;
            font-size: 12px;
            margin: 8px 0 0 0;
            color: var(--vscode-text);
            border-left: 3px solid var(--vscode-blue);
        }
        
        /* Loading Indicator */
        .loading-indicator {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--vscode-sidebar);
            padding: 20px 30px;
            border-radius: 8px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
            display: none;
            z-index: 1000;
        }
        
        .loading-indicator.show {
            display: block;
        }
        
        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--vscode-sidebar);
        }
        
        ::-webkit-scrollbar-thumb {
            background: #555;
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #666;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .menu-bar {
                font-size: 12px;
            }
            
            .toolbar-btn {
                padding: 6px 12px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="ide-container">
        <!-- Menu Bar -->
        <div class="menu-bar">
            <a href="student_dashboard.php" class="menu-item">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <div class="menu-item">
                <i class="fas fa-folder"></i> File
            </div>
            <div class="menu-item">
                <i class="fas fa-edit"></i> Edit
            </div>
            <div class="menu-item">
                <i class="fas fa-code"></i> View
            </div>
            <div class="menu-item">
                <i class="fas fa-question-circle"></i> Help
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <button class="toolbar-btn success" id="runBtn">
                <i class="fas fa-play"></i>
                Run (F5)
            </button>
            <button class="toolbar-btn" id="debugBtn">
                <i class="fas fa-bug"></i>
                Debug
            </button>
            <div class="toolbar-divider"></div>
            <button class="toolbar-btn secondary" id="saveBtn">
                <i class="fas fa-save"></i>
                Save (Ctrl+S)
            </button>
            <button class="toolbar-btn secondary" id="newBtn">
                <i class="fas fa-file"></i>
                New
            </button>
            <button class="toolbar-btn secondary" id="clearBtn">
                <i class="fas fa-eraser"></i>
                Clear Output
            </button>
        </div>

        <!-- Main IDE Body -->
        <div class="ide-body">
            <!-- Sidebar -->
            <div class="sidebar">
                <div class="sidebar-header">
                    <i class="fas fa-folder-open"></i> EXPLORER
                </div>
                <div class="file-tree">
                    <div class="file-item active" data-file="main">
                        <i class="fas fa-file-code"></i>
                        <span>Module1.vb</span>
                    </div>
                </div>
                <div class="sidebar-header" style="margin-top: auto;">
                    <i class="fas fa-lightbulb"></i> EXAMPLES
                </div>
                <div class="examples-panel">
                    <div class="example-card" onclick="loadExample(this, 'hello')">
                        <h6><i class="fas fa-code"></i> Hello World</h6>
                        <pre>Module Module1
    Sub Main()
        Console.WriteLine("Hello, World!")
        Console.ReadLine()
    End Sub
End Module</pre>
                    </div>
                    <div class="example-card" onclick="loadExample(this, 'variables')">
                        <h6><i class="fas fa-database"></i> Variables & Types</h6>
                        <pre>Dim name As String = "John"
Dim age As Integer = 25
Dim grade As Double = 95.5
Console.WriteLine("Name: " & name)
Console.WriteLine("Age: " & age)</pre>
                    </div>
                    <div class="example-card" onclick="loadExample(this, 'if')">
                        <h6><i class="fas fa-code-branch"></i> If Statement</h6>
                        <pre>Dim score As Integer = 85
If score >= 80 Then
    Console.WriteLine("Passed!")
Else
    Console.WriteLine("Failed!")
End If</pre>
                    </div>
                    <div class="example-card" onclick="loadExample(this, 'loop')">
                        <h6><i class="fas fa-sync"></i> For Loop</h6>
                        <pre>For i As Integer = 1 To 5
    Console.WriteLine("Count: " & i)
Next</pre>
                    </div>
                    <div class="example-card" onclick="loadExample(this, 'calc')">
                        <h6><i class="fas fa-calculator"></i> Calculator</h6>
                        <pre>Dim num1 As Integer = 10
Dim num2 As Integer = 5
Console.WriteLine("Sum: " & (num1 + num2))
Console.WriteLine("Difference: " & (num1 - num2))
Console.WriteLine("Product: " & (num1 * num2))</pre>
                    </div>
                </div>
            </div>

            <!-- Editor Area -->
            <div class="editor-area">
                <div class="tabs">
                    <div class="tab active">
                        <i class="fas fa-file-code"></i>
                        <span>Module1.vb</span>
                    </div>
                </div>
                <div class="editor-wrapper">
                    <textarea id="code"><?php echo htmlspecialchars($saved_code); ?></textarea>
                </div>
            </div>
        </div>

        <!-- Bottom Panel -->
        <div class="bottom-panel">
            <div class="panel-tabs">
                <button class="panel-tab active" data-panel="output">
                    <i class="fas fa-terminal"></i> OUTPUT
                </button>
                <button class="panel-tab" data-panel="problems">
                    <i class="fas fa-exclamation-circle"></i> PROBLEMS
                </button>
                <button class="panel-tab" data-panel="debug">
                    <i class="fas fa-bug"></i> DEBUG CONSOLE
                </button>
            </div>
            <div class="panel-content" id="outputPanel">
                <div class="output-line output-info">
                    <i class="fas fa-info-circle"></i> VB.NET IDE Ready. Press F5 to run your code.
                </div>
            </div>
        </div>

        <!-- Status Bar -->
        <div class="status-bar">
            <div class="status-item">
                <i class="fas fa-code"></i>
                <span>VB.NET</span>
            </div>
            <div class="status-item">
                <i class="fas fa-check-circle"></i>
                <span id="statusText">Ready</span>
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div class="loading-indicator" id="loadingIndicator">
        <i class="fas fa-spinner fa-spin"></i> Building...
    </div>

    <!-- Include required scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/vb/vb.min.js"></script>

    <!-- Enhanced VB.NET IDE JavaScript -->
    <script>
    // Initialize CodeMirror with Visual Studio theme
    var editor = CodeMirror.fromTextArea(document.getElementById('code'), {
        mode: 'vb',
        theme: 'visual-studio',
        lineNumbers: true,
        indentUnit: 4,
        smartIndent: true,
        indentWithTabs: false,
        lineWrapping: false,
        autofocus: true,
        matchBrackets: true,
        autoCloseBrackets: true,
        foldGutter: true,
        gutters: ["CodeMirror-linenumbers", "CodeMirror-foldgutter"],
        extraKeys: {
            "Tab": function(cm) {
                if (cm.somethingSelected()) {
                    cm.indentSelection("add");
                } else {
                    cm.replaceSelection("    ", "end");
                }
            },
            "Ctrl-/": function(cm) {
                cm.toggleComment();
            },
            "F5": function(cm) {
                runCode();
            },
            "Ctrl-S": function(cm) {
                saveCode();
            }
        }
    });

    // Load example code
    function loadExample(element, type) {
        var code = element.querySelector('pre').textContent;
        editor.setValue(code.trim());
        editor.focus();
        updateStatus('Example loaded: ' + element.querySelector('h6').textContent);
    }

    // Update status bar
    function updateStatus(message) {
        document.getElementById('statusText').textContent = message;
    }

    // Main IDE functionality
    (function() {
        var outputPanel = document.getElementById('outputPanel');
        var runBtn = document.getElementById('runBtn');
        var saveBtn = document.getElementById('saveBtn');
        var newBtn = document.getElementById('newBtn');
        var clearBtn = document.getElementById('clearBtn');
        var debugBtn = document.getElementById('debugBtn');
        var simulationState = { running: false };

        // Clear output
        clearBtn.addEventListener('click', function() {
            clearOutput();
            updateStatus('Output cleared');
        });

        // New file
        newBtn.addEventListener('click', function() {
            if (confirm('Create new file? Unsaved changes will be lost.')) {
                editor.setValue('');
                clearOutput();
                updateStatus('New file created');
            }
        });

        // Debug mode (shows more verbose output)
        var debugMode = false;
        debugBtn.addEventListener('click', function() {
            debugMode = !debugMode;
            debugBtn.classList.toggle('active');
            updateStatus('Debug mode: ' + (debugMode ? 'ON' : 'OFF'));
        });

        function clearOutput() {
            outputPanel.innerHTML = '<div class="output-line output-info"><i class="fas fa-info-circle"></i> Output cleared</div>';
        }

        function addOutput(message, type = 'info') {
            var line = document.createElement('div');
            line.className = 'output-line output-' + type;
            
            var icon = 'info-circle';
            if (type === 'error') icon = 'times-circle';
            if (type === 'success') icon = 'check-circle';
            
            line.innerHTML = '<i class="fas fa-' + icon + '"></i> ' + escapeHtml(message);
            outputPanel.appendChild(line);
            outputPanel.scrollTop = outputPanel.scrollHeight;
        }

        function escapeHtml(text) {
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        async function runCode() {
            if (simulationState.running) return;
            
            simulationState.running = true;
            runBtn.disabled = true;
            updateStatus('Building...');
            
            clearOutput();
            addOutput('========== Build started ==========', 'info');
            
            try {
                var code = editor.getValue();
                
                if (!code.trim()) {
                    addOutput('No code to execute', 'error');
                    updateStatus('Ready');
                    return;
                }
                
                await sleep(500);
                
                // Syntax check
                var syntaxErrors = checkSyntax(code);
                if (syntaxErrors.length > 0) {
                    addOutput('Build failed with ' + syntaxErrors.length + ' error(s):', 'error');
                    syntaxErrors.forEach(err => addOutput('  ' + err, 'error'));
                    updateStatus('Build failed');
                    return;
                }
                
                addOutput('Build succeeded', 'success');
                addOutput('========== Run started ==========', 'info');
                await sleep(300);
                
                // Execute code
                var output = executeCode(code);
                
                if (output.length > 0) {
                    output.forEach(line => addOutput(line, 'success'));
                } else {
                    addOutput('Program completed without output', 'info');
                }
                
                addOutput('========== Program terminated ==========', 'info');
                updateStatus('Ready');
                
            } catch (e) {
                addOutput('Runtime Error: ' + e.message, 'error');
                updateStatus('Error');
            } finally {
                simulationState.running = false;
                runBtn.disabled = false;
            }
        }

        function sleep(ms) {
            return new Promise(resolve => setTimeout(resolve, ms));
        }

        function executeCode(code) {
            var output = [];
            var variables = new Map();
            
            // Extract variable declarations
            var dimRegex = /Dim\s+(\w+)\s+As\s+(\w+)\s*=\s*([^'\n]+)/gi;
            var match;
            while ((match = dimRegex.exec(code)) !== null) {
                var varName = match[1].toLowerCase();
                var varValue = match[3].trim();
                
                // Remove quotes for strings
                if (varValue.startsWith('"') && varValue.endsWith('"')) {
                    varValue = varValue.slice(1, -1);
                }
                
                variables.set(varName, varValue);
                
                if (debugMode) {
                    addOutput('[DEBUG] Variable: ' + match[1] + ' = ' + varValue, 'info');
                }
            }
            
            // Process Console.WriteLine statements
            var writeLineRegex = /Console\.WriteLine\s*\((.*?)\)/gi;
            while ((match = writeLineRegex.exec(code)) !== null) {
                var expr = match[1].trim();
                var result = evaluateExpression(expr, variables);
                output.push(result);
            }
            
            // Process For loops
            var forLoopRegex = /For\s+(\w+)\s+As\s+Integer\s*=\s*(\d+)\s+To\s+(\d+)([\s\S]*?)Next/gi;
            while ((match = forLoopRegex.exec(code)) !== null) {
                var varName = match[1];
                var start = parseInt(match[2]);
                var end = parseInt(match[3]);
                var body = match[4];
                
                for (var i = start; i <= end; i++) {
                    var loopVars = new Map(variables);
                    loopVars.set(varName.toLowerCase(), i.toString());
                    
                    var bodyLines = body.match(/Console\.WriteLine\s*\((.*?)\)/gi);
                    if (bodyLines) {
                        bodyLines.forEach(line => {
                            var expr = line.match(/Console\.WriteLine\s*\((.*?)\)/i)[1];
                            var result = evaluateExpression(expr, loopVars);
                            output.push(result);
                        });
                    }
                }
            }
            
            // Process If statements
            var ifRegex = /If\s+(.*?)\s+Then\s*([\s\S]*?)(?:\s*Else\s*([\s\S]*?))?\s*End\s+If/gi;
            while ((match = ifRegex.exec(code)) !== null) {
                var condition = match[1];
                var thenBlock = match[2];
                var elseBlock = match[3] || '';
                
                var conditionMet = evaluateCondition(condition, variables);
                var blockToExecute = conditionMet ? thenBlock : elseBlock;
                
                var blockLines = blockToExecute.match(/Console\.WriteLine\s*\((.*?)\)/gi);
                if (blockLines) {
                    blockLines.forEach(line => {
                        var expr = line.match(/Console\.WriteLine\s*\((.*?)\)/i)[1];
                        var result = evaluateExpression(expr, variables);
                        output.push(result);
                    });
                }
            }
            
            return output;
        }

        function evaluateExpression(expr, variables) {
            expr = expr.trim();
            
            // Handle string concatenation with &
            var parts = expr.split('&').map(p => p.trim());
            var result = parts.map(part => {
                // String literal
                if (part.startsWith('"') && part.endsWith('"')) {
                    return part.slice(1, -1);
                }
                
                // Variable
                var varName = part.toLowerCase().replace(/[()]/g, '');
                if (variables.has(varName)) {
                    return variables.get(varName);
                }
                
                // Mathematical expression
                if (/^[\d\s+\-*/()]+$/.test(part)) {
                    try {
                        return eval(part).toString();
                    } catch (e) {
                        return part;
                    }
                }
                
                return part;
            }).join('');
            
            return result;
        }

        function evaluateCondition(condition, variables) {
            try {
                condition = condition.trim();
                
                // Replace variables with their values
                variables.forEach((value, key) => {
                    var regex = new RegExp('\\b' + key + '\\b', 'gi');
                    condition = condition.replace(regex, value);
                });
                
                // Replace VB operators with JS equivalents
                condition = condition
                    .replace(/\s*=\s*/g, ' == ')
                    .replace(/\bAnd\b/gi, '&&')
                    .replace(/\bOr\b/gi, '||')
                    .replace(/\bNot\b/gi, '!')
                    .replace(/\bTrue\b/gi, 'true')
                    .replace(/\bFalse\b/gi, 'false');
                
                return eval(condition);
            } catch (e) {
                return false;
            }
        }

        function checkSyntax(code) {
            var errors = [];
            var lines = code.split('\n');
            
            // Check If/End If matching
            var ifStack = [];
            var ifCount = 0;
            var endIfCount = 0;
            
            lines.forEach((line, index) => {
                var trimmed = line.trim().toLowerCase();
                
                if (/^if\b/.test(trimmed)) {
                    ifCount++;
                    ifStack.push(index + 1);
                    
                    if (!/\bthen\b/.test(trimmed)) {
                        errors.push('Line ' + (index + 1) + ': If statement missing Then keyword');
                    }
                }
                
                if (/^end\s+if\b/.test(trimmed)) {
                    endIfCount++;
                    if (ifStack.length > 0) {
                        ifStack.pop();
                    }
                }
            });
            
            if (ifCount !== endIfCount) {
                errors.push('Mismatched If/End If blocks (' + ifCount + ' If, ' + endIfCount + ' End If)');
            }
            
            // Check For/Next matching
            var forCount = (code.match(/\bFor\b/gi) || []).length;
            var nextCount = (code.match(/\bNext\b/gi) || []).length;
            if (forCount !== nextCount) {
                errors.push('Mismatched For/Next blocks (' + forCount + ' For, ' + nextCount + ' Next)');
            }
            
            return errors;
        }

        function saveCode() {
            if (saveBtn.disabled) return;
            
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            updateStatus('Saving...');
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', window.location.href, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res.ok) {
                            saveBtn.innerHTML = '<i class="fas fa-check"></i> Saved';
                            updateStatus('File saved successfully');
                            setTimeout(() => {
                                saveBtn.innerHTML = '<i class="fas fa-save"></i> Save (Ctrl+S)';
                                saveBtn.disabled = false;
                            }, 1500);
                        } else {
                            throw new Error(res.error || 'Save failed');
                        }
                    } catch(e) {
                        saveBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error';
                        updateStatus('Save failed');
                        setTimeout(() => {
                            saveBtn.innerHTML = '<i class="fas fa-save"></i> Save (Ctrl+S)';
                            saveBtn.disabled = false;
                        }, 2000);
                    }
                }
            };
            xhr.send('action=save_code&code=' + encodeURIComponent(editor.getValue() || ''));
        }

        // Event listeners
        runBtn.addEventListener('click', runCode);
        saveBtn.addEventListener('click', saveCode);

        // Global keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F5') {
                e.preventDefault();
                runCode();
            }
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                saveCode();
            }
        });
    })();
    </script>
</body>
</html>
