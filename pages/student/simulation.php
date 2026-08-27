<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Require student to be logged in and enrolled to access simulation actions.
if (!isset($_SESSION['user_id'])) {
    // Not signed in: we still show the page for preview but limit actions.
}

$student_id = $_SESSION['user_id'] ?? null;
$course_id = $_GET['id'] ?? null;

// Basic enrollment check (non-fatal for preview)
$hasAccess = false;
if ($student_id && $course_id) {
    $stmt = $conn->prepare("SELECT 1 FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('ii', $student_id, $course_id);
        $stmt->execute();
        $r = $stmt->get_result();
        $hasAccess = ($r && $r->num_rows > 0);
    }
}

// Video fallback support
$videoUrl = null;
$videoParam = $_GET['video'] ?? null;
$course_param = $_GET['course_id'] ?? $course_id;
if ($videoParam) {
    $name = basename($videoParam);
    $candidate = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'simulations' . DIRECTORY_SEPARATOR . $name;
    if (file_exists($candidate)) {
        $videoUrl = 'uploads/simulations/' . $name;
    }
}
if (!$videoUrl && $course_param) {
    $candidate2 = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'simulations' . DIRECTORY_SEPARATOR . $course_param . '.mp4';
    if (file_exists($candidate2)) {
        $videoUrl = 'uploads/simulations/' . $course_param . '.mp4';
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Simulation - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --warning: #fbbc04;
            --light-bg: #f8f9fa;
        }
        body {
            padding-top: 60px;
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            background: white;
            border-bottom: 3px solid var(--primary);
        }
        .navbar-brand {
            color: var(--primary) !important;
            font-weight: 700;
            font-size: 1.3rem;
        }
        .btn-light {
            background: transparent;
            color: #6b7280;
            border: none;
            padding: 0.65rem 1rem;
            border-radius: 6px;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        .btn-light:hover {
            color: var(--primary);
        }
        .page-header {
            background: white;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            border-left: 5px solid var(--primary);
        }
        .page-header h1 {
            color: #1f2937;
            font-weight: 700;
            margin-bottom: 0.25rem;
            font-size: 1.8rem;
        }
        .sim-wrap {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            gap: 18px;
            align-items: flex-start;
        }
        #simCanvas {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            flex: 1;
            min-width: 320px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            width: 100%;
        }
        .panel {
            width: 360px;
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            border: 1px solid #e5e7eb;
        }
        @media (max-width: 768px) {
            .sim-wrap {
                flex-direction: column !important;
            }
            #simCanvas {
                min-width: 0 !important;
                width: 100% !important;
            }
            .panel {
                width: 100% !important;
            }
            .page-header {
                padding: 1rem !important;
            }
        }
        .controls {
            display: flex;
            gap: 8px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }
        .btn-success, .btn-danger, .btn-primary, .btn-outline-secondary {
            border-radius: 8px;
            padding: 0.7rem 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-success {
            background: var(--success);
            color: white;
        }
        .btn-success:hover {
            background: #2d8659;
        }
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        .btn-danger:hover {
            background: #d23727;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            background: #1557b0;
        }
        .btn-outline-secondary {
            background: transparent;
            color: #6b7280;
            border: 2px solid #e5e7eb;
        }
        .btn-outline-secondary:hover {
            background: white;
            border-color: var(--primary);
            color: var(--primary);
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
            border-radius: 8px;
            padding: 0.7rem 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-secondary:hover {
            background: #4b5563;
        }
        .muted {
            color: #6b7280;
            font-size: 0.9rem;
        }
        .form-label {
            color: #1f2937;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }
        textarea {
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            color: #374151;
        }
        textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }
        .disabled {
            opacity: 0.5;
            pointer-events: none;
        }
        .alert-warning {
            background: rgba(251, 188, 4, 0.1);
            border: 1px solid #fbbc04;
            color: #664d03;
            border-radius: 8px;
        }
        hr {
            border-color: #e5e7eb;
            margin: 1rem 0;
        }
    </style>
    <script>
    // Small helper to escape HTML in JS when needed
    function esc(s){return String(s).replace(/[&<>\"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
    </script>
</head>
<body>
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>pages/student/dashboard.php">
                <i class="fas fa-graduation-cap"></i> VB EXPLORER Student Portal
            </a>
            <div class="ms-auto d-flex gap-2">
                <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $course_id ?>" class="btn btn-light">
                    <i class="fas fa-arrow-left"></i> Back to Course
                </a>
                <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn btn-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="page-header">
            <h1><i class="fas fa-microscope"></i> Simulation</h1>
            <p><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></p>
        </div>

        <?php if ($videoUrl): ?>
            <div class="mb-3">
                <video controls style="width:100%;height:auto;border-radius:12px;border:1px solid #e5e7eb;background:#000;box-shadow:0 2px 8px rgba(0,0,0,.08)" src="<?= htmlspecialchars($videoUrl) ?>"></video>
            </div>
        <?php else: ?>

        <div class="sim-wrap">
            <canvas id="simCanvas" width="800" height="480"></canvas>
            <div class="panel">
                <div class="controls">
                    <button id="addBall" class="btn btn-success btn-sm">Add Ball</button>
                    <button id="clearBalls" class="btn btn-danger btn-sm">Clear</button>
                    <button id="playPause" class="btn btn-primary btn-sm">Pause</button>
                </div>

                <div class="mb-2">
                    <label class="form-label">Presets</label>
                    <div class="d-flex gap-2">
                        <button id="presetCalm" class="btn btn-outline-secondary btn-sm">Calm</button>
                        <button id="presetBusy" class="btn btn-outline-secondary btn-sm">Busy</button>
                        <button id="presetChaos" class="btn btn-outline-secondary btn-sm">Chaos</button>
                    </div>
                </div>

                <hr>
                <label for="blankInput" class="form-label">Fill-in-the-blank (JS)</label>
                <textarea id="blankInput" class="form-control mb-2" rows="4">// e.g. ball.vx += 0.02;</textarea>
                <div class="mb-2 muted">Preview template (read-only):</div>
                <textarea id="codeEditor" class="form-control" rows="6" readonly>function studentUpdate(ball) {
    // YOUR CODE GOES IN THE BLANK BELOW (replace __BLANK__)
    __BLANK__
}
</textarea>

                <div class="mt-2">
                    <button id="applyCode" class="btn btn-primary btn-sm">Apply Code</button>
                    <button id="resetCode" class="btn btn-secondary btn-sm">Reset</button>
                </div>
                <div id="codeMessage" class="mt-2 muted"></div>

                <?php if (!$hasAccess): ?>
                    <div class="alert alert-warning mt-3">You are not enrolled or signed in as a student. Code execution is disabled.</div>
                <?php endif; ?>
            </div>
        </div>

        <?php endif; ?>

    </div>

    <script>
    (function(){
        const canvas = document.getElementById('simCanvas');
        const ctx = canvas.getContext('2d');
        let balls = [];
        let running = true;

        function rand(min,max){return Math.random()*(max-min)+min}
        function addBall(){
            balls.push({
                x: rand(20, canvas.width-20),
                y: rand(20, canvas.height-20),
                vx: rand(-2,2), vy: rand(-1,1), r: rand(8,20), color: `hsl(${Math.floor(Math.random()*360)},70%,50%)`
            });
        }
        function clearBalls(){ balls=[] }

        // Default studentUpdate is no-op
        let studentUpdate = function(b) {};

        // Play/Pause
        function toggleRunning(){ running = !running; document.getElementById('playPause').textContent = running ? 'Pause' : 'Play'; }

        // Animation
        function animate(){
            ctx.clearRect(0,0,canvas.width,canvas.height);
            for(let i=0;i<balls.length;i++){
                const b = balls[i];
                try{ studentUpdate(b); }catch(e){}
                b.vy += 0.06;
                b.x += b.vx; b.y += b.vy;
                if(b.y + b.r > canvas.height){ b.y = canvas.height - b.r; b.vy *= -0.7 }
                if(b.y - b.r < 0){ b.y = b.r; b.vy *= -0.9 }
                if(b.x + b.r > canvas.width){ b.x = canvas.width - b.r; b.vx *= -0.9 }
                if(b.x - b.r < 0){ b.x = b.r; b.vx *= -0.9 }
                ctx.beginPath(); ctx.arc(b.x,b.y,b.r,0,Math.PI*2); ctx.fillStyle=b.color; ctx.fill(); ctx.closePath();
            }
            if(running) requestAnimationFrame(animate); else setTimeout(animate,100);
        }

        // Bind controls
        document.getElementById('addBall').addEventListener('click', addBall);
        document.getElementById('clearBalls').addEventListener('click', clearBalls);
        document.getElementById('playPause').addEventListener('click', toggleRunning);

        document.getElementById('presetCalm').addEventListener('click', function(){ clearBalls(); for(let i=0;i<3;i++) addBall(); });
        document.getElementById('presetBusy').addEventListener('click', function(){ clearBalls(); for(let i=0;i<10;i++) addBall(); });
        document.getElementById('presetChaos').addEventListener('click', function(){ clearBalls(); for(let i=0;i<30;i++) addBall(); });

        // Code apply: only enable if server marked access true
        const hasAccess = <?php echo $hasAccess ? 'true' : 'false'; ?>;
        const applyBtn = document.getElementById('applyCode');
        if(!hasAccess){ applyBtn.classList.add('disabled'); applyBtn.title = 'Sign in as a student to enable code execution'; }

        document.getElementById('applyCode').addEventListener('click', function(){
            if(!hasAccess) { document.getElementById('codeMessage').textContent = 'Code execution disabled for preview.'; return; }
            const blank = document.getElementById('blankInput').value || '';
            // basic sanitization: disallow access to window, document, fetch, XMLHttpRequest, WebSocket
            const forbidden = /(window|document|fetch|XMLHttpRequest|WebSocket|eval|Function)/i;
            if(forbidden.test(blank)){
                document.getElementById('codeMessage').textContent = 'Unsafe code detected. Please do not access network or DOM.';
                return;
            }
            const template = document.getElementById('codeEditor').value;
            const finalCode = template.replace('__BLANK__', '\n' + blank + '\n');
            try{
                const wrapped = new Function(finalCode + '\nreturn typeof studentUpdate === "function" ? studentUpdate : null;');
                const fn = wrapped();
                if(typeof fn !== 'function'){
                    document.getElementById('codeMessage').textContent = 'Please provide a valid function body.';
                } else {
                    studentUpdate = fn; document.getElementById('codeMessage').textContent = 'Code applied.';
                }
            }catch(e){ document.getElementById('codeMessage').textContent = 'Error: ' + e.toString(); }
        });

        document.getElementById('resetCode').addEventListener('click', function(){ document.getElementById('blankInput').value = '// e.g. ball.vx += 0.02;'; document.getElementById('codeMessage').textContent = 'Reset.'; });

        // Responsive canvas: scale to container width
        function resizeCanvas(){
            const rect = canvas.getBoundingClientRect();
            canvas.width = Math.max(300, Math.min(1000, rect.width));
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        // seed some balls
        for(let i=0;i<6;i++) addBall();
        animate();
    })();
    </script>
</body>
</html>
