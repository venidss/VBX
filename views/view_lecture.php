<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['student','teacher'])) {
    header("Location: " . BASE_URL . "pages/auth/login.php"); exit();
}

$lecture_id = $_GET['id'] ?? null;
$role       = $_SESSION['role'];
$user_id    = $_SESSION['user_id'];

if (!$lecture_id) {
    header("Location: " . ($role==='teacher' ? BASE_URL . 'pages/teacher/dashboard.php' : BASE_URL . 'pages/student/dashboard.php'));
    exit();
}

// Fetch lecture + course
$stmt = $conn->prepare("SELECT l.*, c.course_name, c.id as cid, c.teacher_id FROM lectures l JOIN courses c ON l.course_id=c.id WHERE l.id=?");
$stmt->bind_param("i",$lecture_id); $stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) { header("Location: " . BASE_URL . "pages/student/dashboard.php"); exit(); }
$lecture   = $result->fetch_assoc();
$course_id = $lecture['cid'];

// Access check
if ($role === 'student') {
    $e = $conn->prepare("SELECT id FROM enrollments WHERE student_id=? AND course_id=?");
    $e->bind_param("ii",$user_id,$course_id); $e->execute();
    if ($e->get_result()->num_rows === 0) { header("Location: " . BASE_URL . "pages/student/dashboard.php"); exit(); }
} elseif ($role === 'teacher' && $lecture['teacher_id'] != $user_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php"); exit();
}

// File detection
$is_file = false; $file_ext = ''; $web_path = ''; $file_missing = false;
if (!empty($lecture['content'])) {
    if (preg_match('/^(\.\/)?((uploads|Lectures)\/)/i', $lecture['content'])) {
        $file_ext = strtolower(pathinfo($lecture['content'], PATHINFO_EXTENSION));
        $web_path = BASE_URL . ltrim(str_replace('./','', $lecture['content']), '/');
        $abs = __DIR__ . '/../' . ltrim($lecture['content'],'./');
        $is_file = true;
        if (!file_exists($abs)) {
            $file_missing = true;
        }
    }
}

// File type meta
$typeMap = [
    'pdf'  => ['fa-file-pdf',       'PDF Document',  '#fee2e2','#b91c1c'],
    'doc'  => ['fa-file-word',      'Word Document', '#dbeafe','#2563eb'],
    'docx' => ['fa-file-word',      'Word Document', '#dbeafe','#2563eb'],
    'ppt'  => ['fa-file-powerpoint','PowerPoint',    '#fef9c3','#d97706'],
    'pptx' => ['fa-file-powerpoint','PowerPoint',    '#fef9c3','#d97706'],
    'jpg'  => ['fa-file-image',     'Image',         '#ede9fe','#7c3aed'],
    'jpeg' => ['fa-file-image',     'Image',         '#ede9fe','#7c3aed'],
    'png'  => ['fa-file-image',     'Image',         '#ede9fe','#7c3aed'],
    'gif'  => ['fa-file-image',     'Image',         '#ede9fe','#7c3aed'],
    'mp4'  => ['fa-file-video',     'Video',         '#F3F0FF','#6A5AE0'],
    'avi'  => ['fa-file-video',     'Video',         '#F3F0FF','#6A5AE0'],
    'mov'  => ['fa-file-video',     'Video',         '#F3F0FF','#6A5AE0'],
];
[$fIcon,$fLabel,$fBg,$fFg] = $typeMap[$file_ext] ?? ['fa-file','File','#f3f4f6','#6b7280'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($lecture['title']) ?> – VB Explorer</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f0f2f5;min-height:100vh;color:#1a1a2e}

/* Topbar */
.topbar{background:linear-gradient(135deg,#6A5AE0,#4F8CFF);padding:.75rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 2px 12px rgba(106,90,224,.3)}
.tb-left{display:flex;align-items:center;gap:.75rem}
.tb-logo{background:#fff;border-radius:8px;width:34px;height:34px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;color:#6A5AE0;flex-shrink:0}
.tb-course{font-size:.8rem;color:rgba(255,255,255,.7);margin-top:.05rem}
.tb-title{font-size:.92rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:420px}
.tb-right{display:flex;align-items:center;gap:.6rem}
.tb-btn{display:inline-flex;align-items:center;gap:.4rem;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff;text-decoration:none;font-size:.8rem;font-weight:600;padding:.4rem .85rem;border-radius:8px;cursor:pointer;transition:background .2s;font-family:'Inter',sans-serif}
.tb-btn:hover{background:rgba(255,255,255,.28);color:#fff}
.tb-btn.green{background:#fff;color:#6A5AE0}
.tb-btn.green:hover{background:#f5f3ff}

/* Main wrapper */
.wrapper{max-width:960px;margin:0 auto;padding:1.5rem 1.25rem 3rem}

/* Lecture header card */
.lec-card{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:1.25rem}
.lec-card-header{padding:1.25rem 1.5rem;border-bottom:1.5px solid #f3f4f6;display:flex;align-items:flex-start;gap:1rem}
.lec-type-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.15rem;flex-shrink:0}
.lec-meta{flex:1;min-width:0}
.lec-meta h1{font-size:1.15rem;font-weight:700;color:#1a1a2e;line-height:1.3;margin-bottom:.25rem}
.lec-meta p{font-size:.78rem;color:#9ca3af;display:flex;align-items:center;gap:.35rem}
.type-pill{display:inline-flex;align-items:center;gap:.35rem;font-size:.72rem;font-weight:700;padding:.25rem .7rem;border-radius:20px}

/* Action strip */
.action-strip{padding:.9rem 1.5rem;background:#f9fafb;border-bottom:1.5px solid #f3f4f6;display:flex;gap:.6rem;flex-wrap:wrap}
.btn-action{display:inline-flex;align-items:center;gap:.4rem;font-size:.82rem;font-weight:600;padding:.5rem 1rem;border-radius:8px;text-decoration:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;transition:all .2s}
.btn-primary-g{background:#6A5AE0;color:#fff}.btn-primary-g:hover{background:#5a4bd1;color:#fff}
.btn-outline-g{background:#f5f3ff;color:#6A5AE0;border:1.5px solid #c4b5fd}.btn-outline-g:hover{background:#ede9fe}

/* Content area */
.content-area{padding:1.5rem}

/* PDF iframe */
.pdf-frame{width:100%;height:78vh;border:none;border-radius:8px;display:block;background:#525659}

/* Image */
.img-wrap{text-align:center;padding:.5rem}
.img-wrap img{max-width:100%;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.12)}

/* Video */
.vid-wrap video{width:100%;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.15)}

/* Text content */
.text-content{font-size:.95rem;line-height:1.85;color:#374151;white-space:pre-wrap}

/* Other file */
.file-info-box{background:#f8fafc;border:1.5px solid #e5e7eb;border-radius:12px;padding:1.5rem;display:flex;align-items:center;gap:1rem}
.fi-icon{width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
.fi-name{font-size:.85rem;color:#6b7280;margin-top:.2rem}

@media(max-width:640px){
  .wrapper{padding:1rem .75rem 2rem}
  .topbar{padding:.65rem 1rem}
  .tb-title{max-width:200px;font-size:.82rem}
  .lec-card-header{flex-direction:column}
  .pdf-frame{height:55vh}
}
@media print{.topbar,.action-strip{display:none}body{background:#fff}}
</style>
</head><body>

<!-- Topbar -->
<div class="topbar">
  <div class="tb-left">
    <img src="<?= BASE_URL ?>assets/images/logo.png" alt="VB Explorer Logo" class="tb-logo" style="width:34px;height:34px;object-fit:contain;background:transparent;border-radius:8px;flex-shrink:0;">
    <div>
      <div class="tb-title"><?= htmlspecialchars($lecture['title']) ?></div>
      <div class="tb-course"><i class="fas fa-graduation-cap" style="font-size:.65rem"></i> <?= htmlspecialchars($lecture['course_name']) ?></div>
    </div>
  </div>
  <div class="tb-right">
    <?php if ($role === 'student'): ?>
    <a href="<?= BASE_URL ?>pages/student/lectures.php?course_id=<?= $course_id ?>" class="tb-btn">
      <i class="fas fa-arrow-left"></i> Back
    </a>
    <?php else: ?>
    <a href="<?= BASE_URL ?>pages/teacher/lectures.php?course_id=<?= $course_id ?>" class="tb-btn">
      <i class="fas fa-arrow-left"></i> Back
    </a>
    <?php endif; ?>
    <button onclick="window.close()" class="tb-btn"><i class="fas fa-times"></i> Close</button>
  </div>
</div>

<!-- Content -->
<div class="wrapper">
  <div class="lec-card">

    <!-- Card header -->
    <div class="lec-card-header">
      <div class="lec-type-icon" style="background:<?= $fBg ?>;color:<?= $fFg ?>">
        <i class="fas <?= $fIcon ?>"></i>
      </div>
      <div class="lec-meta">
        <h1><?= htmlspecialchars($lecture['title']) ?></h1>
        <p>
          <i class="fas fa-book-open"></i> <?= htmlspecialchars($lecture['course_name']) ?>
          &nbsp;·&nbsp;
          <span class="type-pill" style="background:<?= $fBg ?>;color:<?= $fFg ?>"><?= $fLabel ?></span>
        </p>
      </div>
    </div>

    <!-- Action buttons -->
    <?php if ($is_file && !$file_missing): ?>
    <div class="action-strip">
      <a href="<?= htmlspecialchars($web_path) ?>" target="_blank" class="btn-action btn-primary-g">
        <i class="fas fa-external-link-alt"></i> Open in New Tab
      </a>
      <a href="<?= htmlspecialchars($web_path) ?>" download class="btn-action btn-outline-g">
        <i class="fas fa-download"></i> Download
      </a>
      <?php if ($file_ext === 'pdf'): ?>
      <button onclick="window.print()" class="btn-action btn-outline-g">
        <i class="fas fa-print"></i> Print
      </button>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Content -->
    <div class="content-area">
      <?php if ($is_file): ?>

        <?php if ($file_missing): ?>
          <div class="file-info-box" style="border-color:#fca5a5;background:#fff5f5">
            <div class="fi-icon" style="background:#fee2e2;color:#b91c1c"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
              <div style="font-size:.88rem;font-weight:700;color:#b91c1c">File Not Found</div>
              <div class="fi-name" style="color:#b91c1c">The file <strong><?= htmlspecialchars(basename($lecture['content'])) ?></strong> was not found on the server. The teacher may need to re-upload it.</div>
            </div>
          </div>

        <?php elseif ($file_ext === 'pdf'): ?>
          <iframe src="<?= htmlspecialchars($web_path) ?>" class="pdf-frame" allowfullscreen></iframe>

        <?php elseif (in_array($file_ext,['jpg','jpeg','png','gif'])): ?>
          <div class="img-wrap">
            <img src="<?= htmlspecialchars($web_path) ?>" alt="<?= htmlspecialchars($lecture['title']) ?>">
          </div>

        <?php elseif (in_array($file_ext,['mp4','avi','mov'])): ?>
          <div class="vid-wrap">
            <video controls>
              <source src="<?= htmlspecialchars($web_path) ?>" type="video/<?= $file_ext ?>">
              Your browser does not support HTML5 video.
            </video>
          </div>

        <?php else: ?>
          <div class="file-info-box">
            <div class="fi-icon" style="background:<?= $fBg ?>;color:<?= $fFg ?>"><i class="fas <?= $fIcon ?>"></i></div>
            <div>
              <div style="font-size:.88rem;font-weight:700;color:#1a1a2e"><?= htmlspecialchars(basename($lecture['content'])) ?></div>
              <div class="fi-name"><?= $fLabel ?> — click Download to open this file</div>
            </div>
          </div>
        <?php endif; ?>

      <?php else: ?>
        <div class="text-content"><?= nl2br(htmlspecialchars($lecture['content'])) ?></div>
      <?php endif; ?>
    </div>

  </div>
</div>

</body></html>
