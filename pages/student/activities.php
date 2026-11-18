<?php
session_start();
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/activity_deadline.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}
ensureActivityDeadlineColumn($conn);
ensureActivityAttachmentColumn($conn);

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;
if (!$course_id) {
  header("Location: " . BASE_URL . "pages/student/dashboard.php");
  exit();
}

// Enrollment check
$stmt = $conn->prepare("SELECT id FROM enrollments WHERE student_id=? AND course_id=?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
  header("Location: " . BASE_URL . "pages/student/dashboard.php");
  exit();
}

// Course info
$cs = $conn->prepare("SELECT course_name FROM courses WHERE id=?");
$cs->bind_param("i", $course_id);
$cs->execute();
$course = $cs->get_result()->fetch_assoc();

// Activities with submission status
$as = $conn->prepare("
    SELECT a.*, COALESCE(s.status,'not_submitted') AS submission_status, s.grade, s.submission_date, s.feedback
    FROM activities a
    LEFT JOIN activity_submissions s ON a.id=s.activity_id AND s.student_id=?
    WHERE a.course_id=?
    ORDER BY a.id DESC
");
$as->bind_param("ii", $student_id, $course_id);
$as->execute();
$activities = $as->get_result();

// Pre-load existing activity ratings
$existingRatings = [];
$rq = $conn->prepare("SELECT activity_id, rating, comment FROM activity_feedback WHERE student_id=? AND course_id=?");
$rq->bind_param("ii", $student_id, $course_id);
$rq->execute();
$rqRes = $rq->get_result();
while ($r = $rqRes->fetch_assoc()) {
  $existingRatings[$r['activity_id']] = $r;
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Activities – <?= htmlspecialchars($course['course_name']) ?></title>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <style>
    html,
    body {
      height: 100%
    }

    .main {
      height: 100vh;
      display: flex;
      flex-direction: column
    }

    .topbar {
      flex-shrink: 0
    }

    .content {
      flex: 1;
      padding: 1.25rem 1.75rem;
      overflow-y: auto
    }

    /* Banner */
    .act-banner {
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      border-radius: 13px;
      padding: 1.25rem 1.5rem;
      margin-bottom: 1.25rem;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: .75rem
    }

    .act-banner h1 {
      font-size: 1.15rem;
      font-weight: 700;
      margin: 0
    }

    .act-banner p {
      font-size: .8rem;
      opacity: .8;
      margin: .2rem 0 0
    }

    .act-back {
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      background: rgba(255, 255, 255, .18);
      border: 1px solid rgba(255, 255, 255, .25);
      color: #fff;
      text-decoration: none;
      font-size: .8rem;
      font-weight: 600;
      padding: .4rem .9rem;
      border-radius: 8px;
      transition: background .2s
    }

    .act-back:hover {
      background: rgba(255, 255, 255, .3);
      color: #fff
    }

    /* Activity card */
    .activity-card {
      background: #fff;
      border-radius: 13px;
      border: 1.5px solid #E6E9FF;
      box-shadow: 0 2px 10px rgba(106, 90, 224, .06);
      margin-bottom: 1rem;
      overflow: hidden;
      transition: all .25s
    }

    .activity-card:hover {
      border-color: #7B61FF;
      box-shadow: 0 8px 24px rgba(106, 90, 224, .15);
      transform: translateY(-2px)
    }

    .ac-header {
      padding: 1rem 1.25rem;
      border-bottom: 1px solid #f3f4f6;
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 1rem;
      flex-wrap: wrap
    }

    .ac-left {
      display: flex;
      align-items: flex-start;
      gap: .85rem;
      flex: 1;
      min-width: 0
    }

    .ac-icon {
      width: 42px;
      height: 42px;
      border-radius: 11px;
      background: #fef9c3;
      color: #b45309;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.05rem;
      flex-shrink: 0
    }

    .ac-title {
      font-size: .92rem;
      font-weight: 700;
      color: #14172B;
      line-height: 1.3;
      margin-bottom: .3rem
    }

    .ac-instructions {
      font-size: .8rem;
      color: #6b7280;
      line-height: 1.5
    }

    /* Status pills */
    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: .35rem;
      font-size: .72rem;
      font-weight: 700;
      padding: .28rem .75rem;
      border-radius: 20px;
      white-space: nowrap
    }

    .sp-pending {
      background: #fef9c3;
      color: #b45309
    }

    .sp-submitted {
      background: #dbeafe;
      color: #2563eb
    }

    .sp-graded {
      background: #F3F0FF;
      color: #6A5AE0
    }

    /* Submit button */
    .btn-submit-act {
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      color: #fff;
      text-decoration: none;
      font-size: .8rem;
      font-weight: 600;
      padding: .5rem 1rem;
      border-radius: 8px;
      transition: opacity .2s;
      white-space: nowrap;
      flex-shrink: 0
    }

    .btn-submit-act:hover {
      opacity: .88;
      color: #fff
    }

    .btn-view-act {
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      background: #F3F0FF;
      color: #6A5AE0;
      text-decoration: none;
      font-size: .8rem;
      font-weight: 600;
      padding: .5rem 1rem;
      border-radius: 8px;
      border: 1.5px solid #E6E9FF;
      transition: all .2s;
      white-space: nowrap;
      flex-shrink: 0
    }

    .btn-view-act:hover {
      background: #E6E9FF;
      color: #6A5AE0
    }

    /* Grade display */
    .grade-box {
      display: flex;
      align-items: center;
      gap: .5rem;
      padding: .6rem 1rem;
      background: #F3F0FF;
      border-radius: 8px;
      margin: .75rem 1.25rem 0
    }

    .grade-score {
      font-size: 1.35rem;
      font-weight: 800;
      color: #6A5AE0
    }

    .grade-label {
      font-size: .72rem;
      color: #6b7280;
      margin-top: .05rem
    }

    .grade-feedback {
      font-size: .78rem;
      color: #374151;
      font-style: italic;
      margin-top: .25rem
    }

    /* Feedback section */
    .feedback-section {
      padding: .9rem 1.25rem;
      border-top: 1px solid #E6E9FF;
      background: #FAFAFF
    }

    .fb-label {
      font-size: .78rem;
      font-weight: 700;
      color: #14172B;
      margin-bottom: .5rem;
      display: flex;
      align-items: center;
      gap: .35rem
    }

    .star-row {
      display: flex;
      align-items: center;
      gap: .25rem;
      margin-bottom: .55rem
    }

    .star-btn {
      background: none;
      border: none;
      cursor: pointer;
      font-size: 1.25rem;
      color: #d1d5db;
      transition: color .15s;
      padding: 0
    }

    .rating-display {
      font-size: .78rem;
      color: #6b7280;
      margin-left: .5rem
    }

    .fb-textarea {
      width: 100%;
      padding: .5rem .75rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 8px;
      font-size: .82rem;
      font-family: 'Inter', sans-serif;
      resize: vertical;
      outline: none;
      transition: border-color .2s;
      background: #fff
    }

    .fb-textarea:focus {
      border-color: #6A5AE0
    }

    .btn-fb {
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: .45rem .9rem;
      font-size: .8rem;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      margin-top: .5rem;
      transition: opacity .2s
    }

    .btn-fb:hover {
      opacity: .88
    }

    .fb-msg {
      font-size: .78rem;
      margin-top: .35rem
    }

    .fb-msg.ok {
      color: #6A5AE0
    }

    .fb-msg.err {
      color: #b91c1c
    }

    /* Empty state */
    .empty-state {
      text-align: center;
      padding: 3rem;
      color: #9ca3af
    }

    .empty-state i {
      font-size: 2.5rem;
      margin-bottom: .75rem;
      display: block;
      opacity: .3
    }

    /* Mobile responsive */
    @media (max-width:768px) {
      .content {
        padding: .85rem
      }

      .topbar {
        padding: .85rem 1rem
      }

      .act-banner {
        padding: 1rem 1.15rem;
        flex-direction: column;
        align-items: flex-start;
        gap: .75rem;
        border-radius: 12px
      }

      .act-banner h1 {
        font-size: 1.1rem
      }

      .act-back {
        width: 100%;
        justify-content: center;
        padding: .5rem;
        font-size: .8rem
      }

      .activity-card {
        border-radius: 12px
      }

      .ac-header {
        padding: .85rem 1rem;
        flex-direction: column;
        align-items: flex-start;
        gap: .75rem
      }

      .ac-icon {
        width: 36px;
        height: 36px;
        font-size: .95rem
      }

      .ac-title {
        font-size: .88rem
      }

      .btn-submit-act,
      .btn-view-act {
        width: 100%;
        justify-content: center;
        padding: .45rem .85rem;
        font-size: .78rem
      }

      .grade-box {
        margin: .65rem .85rem 0;
        padding: .5rem .85rem
      }

      .feedback-section {
        padding: .85rem 1rem
      }
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>Activities</h1>
        <p><?= htmlspecialchars($course['course_name']) ?></p>
      </div>
    </div>
    <div class="content">

      <!-- Banner -->
      <div class="act-banner">
        <div>
          <h1><i class="fas fa-tasks" style="margin-right:.4rem"></i>Activities</h1>
          <p><?= htmlspecialchars($course['course_name']) ?> &mdash; <?= $activities->num_rows ?>
            activity<?= $activities->num_rows !== 1 ? 'ies' : '' ?></p>
        </div>
        <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $course_id ?>" class="act-back"><i
            class="fas fa-arrow-left"></i> Back to Course</a>
      </div>

      <?php if ($activities->num_rows > 0): ?>
        <?php while ($activity = $activities->fetch_assoc()):
          $status = $activity['submission_status'];

          // Status config
          $pillClass = 'sp-pending';
          $pillIcon = 'fa-exclamation-circle';
          $pillText = 'Not Submitted';
          if ($status === 'submitted') {
            $pillClass = 'sp-submitted';
            $pillIcon = 'fa-clock';
            $pillText = 'Pending Grade';
          }
          if ($status === 'graded') {
            $pillClass = 'sp-graded';
            $pillIcon = 'fa-check-circle';
            $pillText = 'Graded';
          }

          // Rating state
          $alreadyRated = isset($existingRatings[$activity['id']]);
          $myRating = $alreadyRated ? $existingRatings[$activity['id']]['rating'] : 0;
          $myComment = $alreadyRated ? $existingRatings[$activity['id']]['comment'] : '';
          ?>
          <div class="activity-card">
            <!-- Header -->
            <div class="ac-header">
              <div class="ac-left">
                <div class="ac-icon"><i class="fas fa-clipboard-list"></i></div>
                <div>
                  <div class="ac-title"><?= htmlspecialchars($activity['title']) ?></div>
                  <div class="ac-instructions">
                    <?= nl2br(htmlspecialchars($activity['instructions'] ?? 'No instructions provided.')) ?>
                  </div>
                  <?php if (!empty($activity['attachment_path'])): ?>
                    <div style="margin-top:.45rem;font-size:.8rem">
                      <a href="<?= BASE_URL . htmlspecialchars($activity['attachment_path']) ?>" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i> View activity attachment</a>
                    </div>
                  <?php endif; ?>
                  <div style="font-size:.76rem;color:#5A5980;margin-top:.45rem">
                    <i class="fas fa-calendar-alt"></i> Deadline:
                    <?= $activity['due_date'] ? date('M j, Y', strtotime($activity['due_date'])) : 'None set' ?>
                    <?php if ($activity['submission_date']): ?>
                      &nbsp;·&nbsp; <?= htmlspecialchars(activityTimingLabel($activity['due_date'], $activity['submission_date'])) ?>
                    <?php endif; ?>
                  </div>
                  <div style="margin-top:.45rem">
                    <span class="status-pill <?= $pillClass ?>">
                      <i class="fas <?= $pillIcon ?>"></i> <?= $pillText ?>
                    </span>
                  </div>
                </div>
              </div>
              <!-- Action button -->
              <?php if ($status === 'not_submitted'): ?>
                <a href="<?= BASE_URL ?>handlers/submit_activity.php?activity_id=<?= $activity['id'] ?>"
                  class="btn-submit-act">
                  <i class="fas fa-upload"></i> Submit
                </a>
              <?php elseif ($status === 'graded'): ?>
                <a href="<?= BASE_URL ?>handlers/submit_activity.php?activity_id=<?= $activity['id'] ?>" class="btn-view-act"
                  style="border-color:#fcd34d;color:#b45309;background:#fef9c3">
                  <i class="fas fa-lock"></i> View Only
                </a>
              <?php else: ?>
                <a href="<?= BASE_URL ?>handlers/submit_activity.php?activity_id=<?= $activity['id'] ?>" class="btn-view-act">
                  <i class="fas fa-eye"></i> View/Update
                </a>
              <?php endif; ?>
            </div>

            <!-- Grade box (if graded) -->
            <?php if ($status === 'graded'): ?>
              <div class="grade-box">
                <div>
                  <div class="grade-score"><?= htmlspecialchars($activity['grade']) ?>%</div>
                  <div class="grade-label">Your Grade</div>
                </div>
                <?php if (!empty($activity['feedback'])): ?>
                  <div style="border-left:2px solid #E6E9FF;padding-left:.75rem;flex:1">
                    <div style="font-size:.72rem;font-weight:700;color:#6A5AE0;margin-bottom:.15rem">Teacher Feedback</div>
                    <div class="grade-feedback"><?= htmlspecialchars($activity['feedback']) ?></div>
                  </div>
                <?php endif; ?>
              </div>
            <?php elseif ($status === 'submitted'): ?>
              <div style="padding:.5rem 1.25rem;font-size:.76rem;color:#6b7280">
                <i class="fas fa-calendar-check" style="color:#2563eb"></i>
                Submitted on <?= date('M j, Y g:i A', strtotime($activity['submission_date'])) ?>
              </div>
            <?php endif; ?>

            <!-- Feedback / Rating -->
            <div class="feedback-section">
              <div class="fb-label"><i class="fas fa-star" style="color:#f59e0b"></i> Rate this Activity</div>
              <?php if ($alreadyRated): ?>
                <div style="display:flex;flex-direction:column;gap:.35rem">
                  <div class="star-row" style="pointer-events:none">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                      <i class="fas fa-star" style="font-size:1.2rem;color:<?= $i <= $myRating ? '#f59e0b' : '#d1d5db' ?>"></i>
                    <?php endfor; ?>
                    <span style="font-size:.78rem;color:#6b7280;margin-left:.5rem"><?= $myRating ?>/5</span>
                  </div>
                  <?php if (!empty($myComment)): ?>
                    <div style="font-size:.78rem;color:#6b7280;font-style:italic">"<?= htmlspecialchars($myComment) ?>"</div>
                  <?php endif; ?>
                  <div style="font-size:.74rem;color:#6A5AE0;font-weight:600"><i class="fas fa-check-circle"></i> You have
                    already rated this activity.</div>
                </div>
              <?php else: ?>
                <div class="feedback-form" data-activity-id="<?= $activity['id'] ?>" data-course-id="<?= $course_id ?>">
                  <div class="star-row">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                      <button type="button" class="star-btn" data-rating="<?= $i ?>"><i class="fas fa-star"></i></button>
                    <?php endfor; ?>
                    <span class="rating-display"></span>
                  </div>
                  <textarea class="fb-textarea feedback-comment" placeholder="Share your thoughts (optional)"
                    rows="2"></textarea>
                  <button type="button" class="btn-fb submit-feedback"><i class="fas fa-paper-plane"></i> Submit
                    Feedback</button>
                  <div class="fb-msg feedback-message"></div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endwhile; ?>

      <?php else: ?>
        <div class="empty-state">
          <i class="fas fa-tasks"></i>
          <strong style="display:block;color:#374151;margin-bottom:.3rem">No activities yet</strong>
          <p style="font-size:.82rem">Your teacher hasn't added any activities for this course.</p>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <script>
    document.querySelectorAll('.feedback-form').forEach(function (form) {
      var activityId = form.getAttribute('data-activity-id');
      var courseId = form.getAttribute('data-course-id');
      var starBtns = form.querySelectorAll('.star-btn');
      var ratingDisp = form.querySelector('.rating-display');
      var commentEl = form.querySelector('.feedback-comment');
      var submitBtn = form.querySelector('.submit-feedback');
      var msgDiv = form.querySelector('.feedback-message');
      var currentRating = 0;

      function lockForm(rating, comment) {
        var stars = '';
        for (var i = 1; i <= 5; i++) {
          stars += '<i class="fas fa-star" style="font-size:1.2rem;color:' + (i <= rating ? '#f59e0b' : '#d1d5db') + '"></i>';
        }
        var html = '<div style="display:flex;flex-direction:column;gap:.35rem">';
        html += '<div class="star-row" style="pointer-events:none">' + stars + '<span style="font-size:.78rem;color:#6b7280;margin-left:.5rem">' + rating + '/5</span></div>';
        if (comment) html += '<div style="font-size:.78rem;color:#6b7280;font-style:italic">"' + comment + '"</div>';
        html += '<div style="font-size:.74rem;color:#6A5AE0;font-weight:600"><i class="fas fa-check-circle"></i> You have already rated this activity.</div>';
        html += '</div>';
        form.outerHTML = html;
      }

      function updateStars(r) {
        starBtns.forEach(function (b, i) { b.style.color = i < r ? '#f59e0b' : '#d1d5db'; });
        ratingDisp.textContent = r > 0 ? r + '/5' : '';
      }

      starBtns.forEach(function (btn, idx) {
        btn.addEventListener('click', function () { currentRating = idx + 1; updateStars(currentRating); });
        btn.addEventListener('mouseover', function () { updateStars(idx + 1); });
        btn.addEventListener('mouseout', function () { updateStars(currentRating); });
      });

      submitBtn.addEventListener('click', async function () {
        if (currentRating === 0) { showMsg('Please select a rating', 'err'); return; }
        submitBtn.disabled = true;
        var fd = new FormData();
        fd.append('activity_id', activityId);
        fd.append('course_id', courseId);
        fd.append('rating', currentRating);
        if (commentEl.value.trim()) fd.append('comment', commentEl.value.trim());
        try {
          var res = await fetch('<?= BASE_URL ?>handlers/submit_feedback.php', { method: 'POST', body: fd });
          var data = await res.json();
          if (data.success) {
            lockForm(currentRating, commentEl.value.trim());
          } else if (data.already_rated) {
            lockForm(currentRating, '');
          } else {
            showMsg('✗ ' + data.message, 'err');
            submitBtn.disabled = false;
          }
        } catch (e) { showMsg('✗ Network error', 'err'); submitBtn.disabled = false; }
      });

      function showMsg(txt, cls) {
        msgDiv.textContent = txt; msgDiv.className = 'fb-msg ' + cls;
        if (cls === 'ok') setTimeout(function () { msgDiv.textContent = ''; }, 3000);
      }
    });
  </script>
</body>

</html>
