<?php
include __DIR__ . '/../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php'); exit();
}

$student_id  = $_SESSION['user_id'];
$activity_id = intval($_GET['activity_id'] ?? 0);

if (!$activity_id) { header('Location: ' . BASE_URL . 'pages/student/dashboard.php'); exit(); }

// Fetch activity + course info
$stmt = $conn->prepare("SELECT a.*, c.course_name, c.id AS course_id FROM activities a JOIN courses c ON a.course_id=c.id WHERE a.id=?");
$stmt->bind_param("i",$activity_id); $stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();

if (!$activity) { header('Location: ' . BASE_URL . 'pages/student/dashboard.php'); exit(); }

$course_id   = $activity['course_id'];
$course_name = $activity['course_name'];

// Check enrollment
$e = $conn->prepare("SELECT id FROM enrollments WHERE student_id=? AND course_id=?");
$e->bind_param("ii",$student_id,$course_id); $e->execute();
if ($e->get_result()->num_rows === 0) { header('Location: ' . BASE_URL . 'pages/student/dashboard.php'); exit(); }

// Existing submission
$ss = $conn->prepare("SELECT * FROM activity_submissions WHERE activity_id=? AND student_id=?");
$ss->bind_param("ii",$activity_id,$student_id); $ss->execute();
$submission = $ss->get_result()->fetch_assoc();

// Flash message from redirect
$flash = '';
if (isset($_GET['success'])) $flash = 'success';
if (isset($_GET['error']))   $flash = 'error';
if (isset($_GET['locked']))  $flash = 'locked';

// Is this submission graded?
$isGraded = $submission && ($submission['status'] ?? '') === 'graded';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($activity['title']) ?> – Submit Activity</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f0f2f5;min-height:100vh;color:#1a1a2e}

/* Topbar */
.topbar{background:#1a5c2a;padding:.75rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 2px 12px rgba(0,0,0,.2)}
.tb-left{display:flex;align-items:center;gap:.75rem}
.tb-logo{background:#fff;border-radius:8px;width:34px;height:34px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;color:#1a5c2a;flex-shrink:0}
.tb-title{font-size:.92rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:420px}
.tb-course{font-size:.78rem;color:rgba(255,255,255,.7);margin-top:.05rem}
.tb-btn{display:inline-flex;align-items:center;gap:.4rem;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff;text-decoration:none;font-size:.8rem;font-weight:600;padding:.4rem .85rem;border-radius:8px;transition:background .2s}
.tb-btn:hover{background:rgba(255,255,255,.28);color:#fff}

/* Wrapper */
.wrapper{max-width:760px;margin:0 auto;padding:1.75rem 1.25rem 3rem}

/* Card */
.card{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:1.25rem}

/* Card header */
.card-header{padding:1.25rem 1.5rem;border-bottom:1.5px solid #f3f4f6;display:flex;align-items:flex-start;gap:1rem}
.ch-icon{width:46px;height:46px;border-radius:12px;background:#fef9c3;color:#b45309;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.ch-title{font-size:1rem;font-weight:700;color:#1a1a2e;line-height:1.3;margin-bottom:.25rem}
.ch-course{font-size:.78rem;color:#9ca3af;display:flex;align-items:center;gap:.35rem}

/* Instructions box */
.instructions-box{padding:1rem 1.5rem;background:#f8fafc;border-bottom:1.5px solid #f3f4f6}
.ins-label{font-size:.73rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem}
.ins-text{font-size:.85rem;color:#374151;line-height:1.65;white-space:pre-wrap}

/* Previous submission info */
.submission-info{padding:1rem 1.5rem;background:#f0fdf4;border-bottom:1.5px solid #bbf7d0;display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-start}
.si-item{display:flex;flex-direction:column;gap:.1rem}
.si-label{font-size:.7rem;font-weight:700;color:#166534;text-transform:uppercase;letter-spacing:.04em}
.si-value{font-size:.83rem;color:#1a1a2e;font-weight:600}
.grade-badge{display:inline-flex;align-items:center;gap:.4rem;background:#1a5c2a;color:#fff;font-size:.85rem;font-weight:700;padding:.3rem .85rem;border-radius:20px}
.pending-badge{display:inline-flex;align-items:center;gap:.4rem;background:#dbeafe;color:#2563eb;font-size:.8rem;font-weight:700;padding:.3rem .85rem;border-radius:20px}
.fb-box{padding:.6rem 1rem;background:#fff;border:1.5px solid #bbf7d0;border-radius:9px;flex:1;min-width:200px}
.fb-box .fb-label{font-size:.7rem;font-weight:700;color:#166534;margin-bottom:.2rem}
.fb-box .fb-text{font-size:.82rem;color:#374151;font-style:italic}

/* Flash messages */
.flash{padding:.75rem 1rem;border-radius:9px;font-size:.83rem;font-weight:600;margin-bottom:1rem;display:flex;align-items:center;gap:.5rem}
.flash.success{background:#dcfce7;color:#166534;border:1.5px solid #bbf7d0}
.flash.error{background:#fee2e2;color:#b91c1c;border:1.5px solid #fecaca}

/* Form */
.form-section{padding:1.25rem 1.5rem}
.form-group{margin-bottom:1rem}
.form-label{font-size:.8rem;font-weight:700;color:#374151;margin-bottom:.4rem;display:block}
.form-control{width:100%;padding:.6rem .85rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.85rem;font-family:'Inter',sans-serif;outline:none;transition:border-color .2s;background:#fff;color:#1a1a2e}
.form-control:focus{border-color:#1a5c2a;box-shadow:0 0 0 3px rgba(26,92,42,.08)}
.file-note{font-size:.74rem;color:#9ca3af;margin-top:.3rem;display:flex;align-items:center;gap:.3rem}
.current-file{font-size:.78rem;color:#6b7280;margin-top:.4rem;padding:.4rem .75rem;background:#f9fafb;border-radius:7px;display:inline-flex;align-items:center;gap:.4rem}

/* Form actions */
.form-actions{display:flex;gap:.75rem;flex-wrap:wrap;padding-top:.5rem}
.btn-primary-g{display:inline-flex;align-items:center;gap:.4rem;background:#1a5c2a;color:#fff;border:none;border-radius:9px;padding:.65rem 1.35rem;font-size:.85rem;font-weight:700;font-family:'Inter',sans-serif;cursor:pointer;transition:background .2s}
.btn-primary-g:hover{background:#14471f}
.btn-secondary-g{display:inline-flex;align-items:center;gap:.4rem;background:#f0fdf4;color:#1a5c2a;text-decoration:none;border:1.5px solid #bbf7d0;border-radius:9px;padding:.65rem 1.35rem;font-size:.85rem;font-weight:700;transition:all .2s}
.btn-secondary-g:hover{background:#dcfce7;color:#1a5c2a}

@media(max-width:600px){
  .wrapper{padding:1rem .75rem 2rem}
  .tb-title{max-width:200px;font-size:.82rem}
  .form-actions{flex-direction:column}
}
</style>
</head><body>

<!-- Topbar -->
<div class="topbar">
  <div class="tb-left">
    <img src="<?= BASE_URL ?>assets/logo.svg" alt="VB Explorer Logo" class="tb-logo" style="width:34px;height:34px;object-fit:contain;background:transparent;border-radius:8px;flex-shrink:0;">
    <div>
      <div class="tb-title"><?= htmlspecialchars($activity['title']) ?></div>
      <div class="tb-course"><i class="fas fa-graduation-cap" style="font-size:.65rem"></i> <?= htmlspecialchars($course_name) ?></div>
    </div>
  </div>
  <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>" class="tb-btn">
    <i class="fas fa-arrow-left"></i> Back to Activities
  </a>
</div>

<div class="wrapper">

  <?php if ($flash === 'success'): ?>
  <div class="flash success"><i class="fas fa-check-circle"></i> Submission saved successfully!</div>
  <?php elseif ($flash === 'locked'): ?>
  <div class="flash error"><i class="fas fa-lock"></i> Your submission is already graded and cannot be updated.</div>
  <?php elseif ($flash === 'error'): ?>
  <div class="flash error"><i class="fas fa-exclamation-circle"></i> Something went wrong. Please try again.</div>
  <?php endif; ?>

  <!-- Activity card -->
  <div class="card">

    <!-- Header -->
    <div class="card-header">
      <div class="ch-icon"><i class="fas fa-clipboard-list"></i></div>
      <div>
        <div class="ch-title"><?= htmlspecialchars($activity['title']) ?></div>
        <div class="ch-course"><i class="fas fa-book-open"></i> <?= htmlspecialchars($course_name) ?></div>
      </div>
    </div>

    <!-- Instructions -->
    <?php if (!empty($activity['instructions'])): ?>
    <div class="instructions-box">
      <div class="ins-label"><i class="fas fa-info-circle"></i> Instructions</div>
      <div class="ins-text"><?= htmlspecialchars($activity['instructions']) ?></div>
    </div>
    <?php endif; ?>

    <!-- Previous submission status -->
    <?php if ($submission): ?>
    <div class="submission-info">
      <div class="si-item">
        <div class="si-label">Submitted</div>
        <div class="si-value"><?= date('M j, Y g:i A', strtotime($submission['submission_date'])) ?></div>
      </div>
      <div class="si-item">
        <div class="si-label">Status</div>
        <?php if (!empty($submission['grade'])): ?>
          <span class="grade-badge"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($submission['grade']) ?>%</span>
        <?php else: ?>
          <span class="pending-badge"><i class="fas fa-clock"></i> Pending Grade</span>
        <?php endif; ?>
      </div>
      <?php if (!empty($submission['feedback'])): ?>
      <div class="fb-box">
        <div class="fb-label"><i class="fas fa-comment"></i> Teacher Feedback</div>
        <div class="fb-text"><?= htmlspecialchars($submission['feedback']) ?></div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Submission Form / Locked view -->
    <?php if ($isGraded): ?>
    <!-- LOCKED: already graded, read-only view -->
    <div class="form-section">
      <div style="background:#fef9c3;border:1.5px solid #fcd34d;border-radius:11px;padding:1rem 1.25rem;display:flex;align-items:flex-start;gap:.75rem;margin-bottom:1.25rem">
        <i class="fas fa-lock" style="color:#b45309;font-size:1.1rem;margin-top:.1rem"></i>
        <div>
          <div style="font-size:.85rem;font-weight:700;color:#b45309">Submission Locked</div>
          <div style="font-size:.78rem;color:#92400e;margin-top:.15rem">Your submission has been graded and can no longer be edited.</div>
        </div>
      </div>
      <div class="form-group">
        <div class="form-label"><i class="fas fa-pen" style="color:#1a5c2a"></i> Your Answer</div>
        <div style="background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:9px;padding:.75rem 1rem;font-size:.85rem;color:#374151;line-height:1.65;white-space:pre-wrap"><?= htmlspecialchars($submission['submission_text'] ?? '') ?></div>
      </div>
      <?php if (!empty($submission['submission_file'])): ?>
      <div class="form-group">
        <div class="form-label"><i class="fas fa-paperclip" style="color:#1a5c2a"></i> Attached File</div>
        <div class="current-file">
          <i class="fas fa-file" style="color:#6b7280"></i>
          <?= htmlspecialchars(basename($submission['submission_file'])) ?>
        </div>
      </div>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>" class="btn-secondary-g">
        <i class="fas fa-arrow-left"></i> Back to Activities
      </a>
    </div>

    <?php else: ?>
    <!-- ACTIVE: editable form -->
    <form action="<?= BASE_URL ?>handlers/handle_activity_submission.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="activity_id" value="<?= htmlspecialchars($activity_id) ?>">

      <div class="form-section">
        <div class="form-group">
          <label class="form-label" for="submission_text">
            <i class="fas fa-pen" style="color:#1a5c2a"></i> Your Answer <?= $submission ? '(Update)' : '' ?>
          </label>
          <textarea id="submission_text" name="submission_text" class="form-control" rows="6" required
            placeholder="Write your answer here..."><?= htmlspecialchars($submission['submission_text'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
          <label class="form-label" for="submission_file">
            <i class="fas fa-paperclip" style="color:#1a5c2a"></i> Attach File <span style="font-weight:400;color:#9ca3af">(optional)</span>
          </label>
          <input type="file" id="submission_file" name="submission_file" class="form-control">
          <?php if (!empty($submission['submission_file'])): ?>
          <div class="current-file">
            <i class="fas fa-file" style="color:#6b7280"></i>
            Current: <?= htmlspecialchars(basename($submission['submission_file'])) ?>
          </div>
          <?php endif; ?>
          <div class="file-note"><i class="fas fa-info-circle"></i> Uploading a new file will replace the existing one.</div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn-primary-g">
            <i class="fas fa-<?= $submission ? 'sync' : 'paper-plane' ?>"></i>
            <?= $submission ? 'Update Submission' : 'Submit Activity' ?>
          </button>
          <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>" class="btn-secondary-g">
            <i class="fas fa-times"></i> Cancel
          </a>
        </div>
      </div>
    </form>
    <?php endif; ?>

  </div>
</div>

</body></html>
