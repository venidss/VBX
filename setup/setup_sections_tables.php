<?php
session_start();
require_once __DIR__ . '/../config/db.php';

echo "<h1>Setting Up Sectioned Lesson System</h1>";
echo "<style>body{font-family:Arial,sans-serif;padding:20px} h2{color:#1a73e8} .ok{color:green} .err{color:red}</style>";

function runSQL($conn, $sql, $label) {
    if ($conn->query($sql)) {
        echo "<span class='ok'>✓ $label</span><br>";
        return true;
    } else {
        echo "<span class='err'>✗ $label: " . $conn->error . "</span><br>";
        return false;
    }
}

// ── Table: lesson_sections ──────────────────────────────────────────────────
echo "<h2>1. Creating lesson_sections</h2>";
runSQL($conn, "CREATE TABLE IF NOT EXISTS lesson_sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lesson_number INT NOT NULL,
    section_number INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content_text TEXT,
    pdf_path VARCHAR(500),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_lesson (lesson_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "lesson_sections table");

// ── Table: section_quizzes ──────────────────────────────────────────────────
echo "<h2>2. Creating section_quizzes</h2>";
runSQL($conn, "CREATE TABLE IF NOT EXISTS section_quizzes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    pass_score INT DEFAULT 60,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES lesson_sections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "section_quizzes table");

// ── Table: section_quiz_questions ───────────────────────────────────────────
echo "<h2>3. Creating section_quiz_questions</h2>";
runSQL($conn, "CREATE TABLE IF NOT EXISTS section_quiz_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_quiz_id INT NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple','identification') DEFAULT 'multiple',
    FOREIGN KEY (section_quiz_id) REFERENCES section_quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "section_quiz_questions table");

// ── Table: section_quiz_choices ─────────────────────────────────────────────
echo "<h2>4. Creating section_quiz_choices</h2>";
runSQL($conn, "CREATE TABLE IF NOT EXISTS section_quiz_choices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    choice_text VARCHAR(500) NOT NULL,
    is_correct TINYINT(1) DEFAULT 0,
    FOREIGN KEY (question_id) REFERENCES section_quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "section_quiz_choices table");

// ── Table: section_quiz_attempts ────────────────────────────────────────────
echo "<h2>5. Creating section_quiz_attempts</h2>";
runSQL($conn, "CREATE TABLE IF NOT EXISTS section_quiz_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    section_quiz_id INT NOT NULL,
    score INT NOT NULL DEFAULT 0,
    total_questions INT NOT NULL DEFAULT 0,
    passed TINYINT(1) DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_attempt (student_id, section_quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "section_quiz_attempts table");

// ── Table: student_section_progress ─────────────────────────────────────────
echo "<h2>6. Creating student_section_progress</h2>";
runSQL($conn, "CREATE TABLE IF NOT EXISTS student_section_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    section_id INT NOT NULL,
    unlocked TINYINT(1) DEFAULT 0,
    unlocked_at TIMESTAMP NULL,
    UNIQUE KEY one_entry (student_id, section_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "student_section_progress table");

// ── Seed Demo Data ──────────────────────────────────────────────────────────
echo "<h2>7. Seeding Demo Data</h2>";

// Check if already seeded
$check = $conn->query("SELECT COUNT(*) as cnt FROM lesson_sections");
$cnt = $check->fetch_assoc()['cnt'];

if ($cnt > 0) {
    echo "<span style='color:#888'>Demo data already exists ($cnt sections found). Skipping seed.</span><br>";
} else {
    // Lesson 1 — Section 1
    $conn->query("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES
    (1, 1, 'Section 1: Installing Visual Studio 2022',
    '<h3>Installing Visual Studio 2022 for VB.NET Development</h3>
<p>Visual Studio 2022 is the recommended IDE for VB.NET programming. It provides a powerful integrated development environment that makes building Windows applications easy.</p>
<h4>System Requirements</h4>
<ul>
<li>Windows 10 version 1903 or higher, or Windows 11</li>
<li>At least 4 GB RAM (8 GB recommended)</li>
<li>800 MB to 210 GB of disk space depending on features</li>
</ul>
<h4>Installation Steps</h4>
<ol>
<li>Go to <strong>visualstudio.microsoft.com</strong> and download the <em>Community Edition</em> (free).</li>
<li>Run the installer and select the <strong>\".NET desktop development\"</strong> workload.</li>
<li>Click Install. The process will take 15–30 minutes depending on your connection.</li>
<li>Once installed, launch Visual Studio 2022 and sign in with a Microsoft account (optional).</li>
</ol>
<p>After installation you should see the Visual Studio start page where you can create or open projects.</p>',
    'Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf', 1)");

    $ls1_id = $conn->insert_id;
    echo "<span class='ok'>✓ Lesson 1 – Section 1 created (id=$ls1_id)</span><br>";

    // Lesson 1 — Section 2
    $conn->query("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES
    (1, 2, 'Section 2: Getting Started with VB.NET Basics',
    '<h3>VB.NET Basics — Your First Program</h3>
<p>Visual Basic .NET (VB.NET) is a modern, object-oriented programming language developed by Microsoft. It runs on the .NET framework and is especially popular for building Windows GUI applications.</p>
<h4>Creating Your First Project</h4>
<ol>
<li>Open Visual Studio 2022.</li>
<li>Click <strong>\"Create a new project\"</strong>.</li>
<li>Search for <em>\"Windows Forms App\"</em> and select the <strong>VB</strong> version.</li>
<li>Name your project (e.g., <em>HelloWorld</em>) and click <strong>Create</strong>.</li>
</ol>
<h4>The VB.NET IDE Layout</h4>
<ul>
<li><strong>Toolbox</strong> – drag controls (buttons, textboxes) onto your form.</li>
<li><strong>Properties Window</strong> – set properties like Text, Size, BackColor.</li>
<li><strong>Solution Explorer</strong> – view project files.</li>
<li><strong>Code Editor</strong> – write your VB.NET code (double-click a control to open).</li>
</ul>
<h4>Basic Button Code Example</h4>
<pre style=\"background:#f4f4f4;padding:12px;border-radius:4px\">
Private Sub Button1_Click(sender As Object, e As EventArgs) Handles Button1.Click
    MessageBox.Show(\"Hello, World!\")
End Sub
</pre>
<p>Run the project with <strong>F5</strong> and click the button to see your first message box!</p>',
    'Lectures/Chapter_1_Installing_Visual_Studio_2022_VB.NET.pdf', 2)");

    $ls2_id = $conn->insert_id;
    echo "<span class='ok'>✓ Lesson 1 – Section 2 created (id=$ls2_id)</span><br>";

    // Quiz for Section 1
    $conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ($ls1_id, 'Section 1 Quiz: Installing Visual Studio', 60)");
    $q1_id = $conn->insert_id;
    echo "<span class='ok'>✓ Section 1 quiz created (id=$q1_id)</span><br>";

    // Questions for Section 1 Quiz
    $questions_s1 = [
        ['Which workload should be selected when installing VS 2022 for VB.NET?', 'multiple', ['.NET desktop development', 'ASP.NET and web development', 'Mobile development', 'Game development with Unity'], 0],
        ['What is the minimum Windows version required to run Visual Studio 2022?', 'multiple', ['Windows 7', 'Windows 8.1', 'Windows 10 version 1903', 'Windows XP'], 2],
        ['Visual Studio 2022 Community Edition is free to download.', 'multiple', ['True', 'False', 'Only for students', 'Only in trial mode'], 0],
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
    $conn->query("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES ($ls2_id, 'Section 2 Quiz: VB.NET Basics', 60)");
    $q2_id = $conn->insert_id;
    echo "<span class='ok'>✓ Section 2 quiz created (id=$q2_id)</span><br>";

    $questions_s2 = [
        ['What does IDE stand for?', 'multiple', ['Internal Development Engine', 'Integrated Development Environment', 'Internet Design Extension', 'Interface Design Editor'], 1],
        ['Which panel in VS 2022 allows you to drag controls onto a form?', 'multiple', ['Solution Explorer', 'Properties Window', 'Toolbox', 'Output Window'], 2],
        ['What keyboard shortcut runs (starts) a VB.NET project in Visual Studio?', 'identification', ['F5'], null],
    ];

    foreach ($questions_s2 as $q) {
        $type = $q[2] === null ? 'identification' : (count($q[2]) > 1 ? 'multiple' : 'identification');
        if ($type === 'identification') {
            $conn->query("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES ($q2_id, '" . $conn->real_escape_string($q[0]) . "', 'identification')");
            $qid = $conn->insert_id;
            $conn->query("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES ($qid, '" . $conn->real_escape_string($q[2][0]) . "', 1)");
        } else {
            $conn->query("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES ($q2_id, '" . $conn->real_escape_string($q[0]) . "', 'multiple')");
            $qid = $conn->insert_id;
            foreach ($q[2] as $i => $choice) {
                $correct = ($i === $q[3]) ? 1 : 0;
                $conn->query("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES ($qid, '" . $conn->real_escape_string($choice) . "', $correct)");
            }
        }
    }
    echo "<span class='ok'>✓ Section 2 quiz questions seeded</span><br>";
}

echo "<hr><br>";
echo "<b>Setup Complete!</b><br><br>";
echo "<a href='/capstone/pages/student/dashboard.php' style='margin-right:15px'>→ Student Dashboard</a>";
echo "<a href='/capstone/pages/teacher/dashboard.php' style='margin-right:15px'>→ Teacher Dashboard</a>";
echo "<a href='/capstone/pages/teacher/lesson_sections.php'>→ Manage Lesson Sections</a>";
?>
