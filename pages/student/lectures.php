<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
  header("Location: " . BASE_URL . "pages/student/dashboard.php");
  exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id=? AND course_id=?");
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

// Lectures
$ls = $conn->prepare("SELECT * FROM lectures WHERE course_id=? ORDER BY id ASC");
$ls->bind_param("i", $course_id);
$ls->execute();
$lectures = $ls->get_result();

// Pre-load existing lecture ratings for this student in this course
$existingRatings = [];
$rq = $conn->prepare("SELECT lecture_id, rating, comment FROM lecture_feedback WHERE student_id=? AND course_id=?");
$rq->bind_param("ii", $student_id, $course_id);
$rq->execute();
$rqRes = $rq->get_result();
while ($r = $rqRes->fetch_assoc()) {
  $existingRatings[$r['lecture_id']] = $r;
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
  <title>Lectures – <?= htmlspecialchars($course['course_name']) ?></title>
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
    .lec-banner {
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

    .lec-banner h1 {
      font-size: 1.15rem;
      font-weight: 700;
      margin: 0
    }

    .lec-banner p {
      font-size: .8rem;
      opacity: .8;
      margin: .2rem 0 0
    }

    .lec-back {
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

    .lec-back:hover {
      background: rgba(255, 255, 255, .3);
      color: #fff
    }

    /* Lecture cards */
    .lecture-card {
      background: #fff;
      border-radius: 13px;
      border: 1.5px solid #E6E9FF;
      box-shadow: 0 2px 10px rgba(106, 90, 224, .06);
      margin-bottom: 1rem;
      overflow: hidden;
      transition: all .25s
    }

    .lecture-card:hover {
      border-color: #7B61FF;
      box-shadow: 0 8px 24px rgba(106, 90, 224, .15);
      transform: translateY(-2px)
    }

    .lc-header {
      padding: 1rem 1.25rem;
      border-bottom: 1px solid #f3f4f6;
      display: flex;
      align-items: center;
      gap: .85rem
    }

    .lc-icon {
      width: 42px;
      height: 42px;
      border-radius: 11px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.05rem;
      flex-shrink: 0
    }

    .lc-title {
      font-size: .92rem;
      font-weight: 700;
      color: #14172B;
      line-height: 1.3
    }

    .lc-body {
      padding: 1rem 1.25rem
    }

    /* File type badges */
    .file-badge {
      display: inline-flex;
      align-items: center;
      gap: .45rem;
      font-size: .75rem;
      font-weight: 700;
      padding: .3rem .8rem;
      border-radius: 20px;
      margin-bottom: .6rem
    }

    .lc-filename {
      font-size: .76rem;
      color: #9ca3af;
      margin-bottom: .85rem;
      display: flex;
      align-items: center;
      gap: .35rem
    }

    /* Action buttons */
    .lc-actions {
      display: flex;
      gap: .6rem;
      flex-wrap: wrap
    }

    .btn-open {
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      color: #fff;
      text-decoration: none;
      font-size: .82rem;
      font-weight: 600;
      padding: .5rem 1rem;
      border-radius: 8px;
      transition: opacity .2s;
      border: none;
      cursor: pointer
    }

    .btn-open:hover {
      opacity: .88;
      color: #fff
    }

    .btn-dl {
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      background: #F3F0FF;
      color: #6A5AE0;
      text-decoration: none;
      font-size: .82rem;
      font-weight: 600;
      padding: .5rem 1rem;
      border-radius: 8px;
      border: 1.5px solid #E6E9FF;
      transition: all .2s
    }

    .btn-dl:hover {
      background: #E6E9FF;
      color: #6A5AE0
    }

    /* Text lecture preview */
    .lec-preview {
      background: #FAFAFF;
      border: 1px solid #E6E9FF;
      border-radius: 9px;
      padding: .9rem 1rem;
      font-size: .82rem;
      color: #5A5980;
      max-height: 100px;
      overflow: hidden;
      margin-bottom: .85rem;
      line-height: 1.5
    }

    /* Feedback */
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

    .star-btn:hover,
    .star-btn.active {
      color: #f59e0b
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

    /* ── PDF Viewer ──────────────────────────────────────────────────────── */
    .pdf-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .55);
      z-index: 2000;
      align-items: center;
      justify-content: center
    }

    .pdf-overlay.show {
      display: flex
    }

    .pdf-box {
      background: #fff;
      border-radius: 0;
      overflow: hidden;
      width: 100vw;
      height: 100vh;
      display: flex;
      flex-direction: column
    }

    .pdf-hd {
      background: var(--pri, #6A5AE0);
      color: #fff;
      padding: 12px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-shrink: 0
    }

    .pdf-close-btn {
      background: rgba(255, 255, 255, .2);
      border: none;
      color: #fff;
      width: 30px;
      height: 30px;
      border-radius: 6px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background .2s
    }

    .pdf-close-btn:hover {
      background: rgba(255, 255, 255, .35)
    }

    .pdf-bd {
      flex: 1;
      position: relative
    }

    .pdf-loading {
      position: absolute;
      inset: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: #6b7280;
      font-size: .85rem;
      font-weight: 500
    }

    .pdf-spinner {
      width: 36px;
      height: 36px;
      border: 3px solid #e5e7eb;
      border-top-color: var(--pri, #6A5AE0);
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin-bottom: 12px
    }

    /* ── MOBILE RESPONSIVE ── */
    @media (max-width: 768px) {
      .content {
        padding: 0.85rem;
      }

      .topbar {
        padding: 0.85rem 1rem;
      }

      .lec-banner {
        padding: 1rem 1.15rem;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
        border-radius: 12px;
      }

      .lec-banner h1 {
        font-size: 1.1rem;
      }

      .lec-back {
        width: 100%;
        justify-content: center;
        padding: 0.5rem;
        font-size: 0.8rem;
      }

      .lecture-card {
        border-radius: 12px;
      }

      .lc-header {
        padding: 0.85rem 1rem;
        gap: 0.65rem;
      }

      .lc-icon {
        width: 36px;
        height: 36px;
        font-size: 0.95rem;
      }

      .lc-title {
        font-size: 0.88rem;
      }

      .lc-body {
        padding: 0.85rem 1rem;
      }

      .btn-open,
      .btn-dl {
        padding: 0.45rem 0.85rem;
        font-size: 0.78rem;
      }

      .feedback-section {
        padding: 0.85rem 1rem;
      }
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>Lectures</h1>
        <p><?= htmlspecialchars($course['course_name']) ?></p>
      </div>
    </div>
    <div class="content">

      <!-- Banner -->
      <div class="lec-banner">
        <div>
          <h1><i class="fas fa-file-pdf" style="margin-right:.4rem"></i>Lectures</h1>
          <p><?= htmlspecialchars($course['course_name']) ?> &mdash; <?= $lectures->num_rows ?>
            file<?= $lectures->num_rows !== 1 ? 's' : '' ?></p>
        </div>
        <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $course_id ?>" class="lec-back"><i
            class="fas fa-arrow-left"></i> Back to Course</a>
      </div>

      <?php if ($lectures->num_rows > 0):
        $idx = 0; ?>
        <?php while ($lecture = $lectures->fetch_assoc()):
          $idx++;
          $is_file = false;
          $file_path = '';

          if (!empty($lecture['content'])) {
            if (preg_match('/^(\.\/)?((uploads|Lectures)\/)/i', $lecture['content'])) {
              $file_path = $lecture['content'];
              $abs_path = __DIR__ . '/../../' . ltrim($file_path, './');
              if (file_exists($abs_path))
                $is_file = true;
            }
          }

          // File type config
          $ext = $is_file ? strtolower(pathinfo($file_path, PATHINFO_EXTENSION)) : '';
          $file_name = $is_file ? basename($file_path) : '';
          $web_path = $is_file ? BASE_URL . ltrim(str_replace('./', '', $file_path), '/') : '';

          $typeMap = [
            'pdf' => ['fa-file-pdf', 'PDF Document', '#fee2e2', '#b91c1c', '#fee2e2', '#b91c1c'],
            'doc' => ['fa-file-word', 'Word', '#dbeafe', '#2563eb', '#dbeafe', '#2563eb'],
            'docx' => ['fa-file-word', 'Word', '#dbeafe', '#2563eb', '#dbeafe', '#2563eb'],
            'ppt' => ['fa-file-powerpoint', 'PowerPoint', '#fef9c3', '#d97706', '#fef9c3', '#d97706'],
            'pptx' => ['fa-file-powerpoint', 'PowerPoint', '#fef9c3', '#d97706', '#fef9c3', '#d97706'],
            'jpg' => ['fa-file-image', 'Image', '#ede9fe', '#7c3aed', '#ede9fe', '#7c3aed'],
            'jpeg' => ['fa-file-image', 'Image', '#ede9fe', '#7c3aed', '#ede9fe', '#7c3aed'],
            'png' => ['fa-file-image', 'Image', '#ede9fe', '#7c3aed', '#ede9fe', '#7c3aed'],
            'zip' => ['fa-file-zipper', 'Archive', '#fef9c3', '#b45309', '#fef9c3', '#b45309'],
            'rar' => ['fa-file-zipper', 'Archive', '#fef9c3', '#b45309', '#fef9c3', '#b45309'],
          ];
          [$icon, $label, $bg, $fg] = $typeMap[$ext] ?? ['fa-file', 'File', '#f3f4f6', '#6b7280', '#f3f4f6', '#6b7280'];
          ?>
          <div class="lecture-card">
            <div class="lc-header">
              <div class="lc-icon" style="background:<?= $bg ?>;color:<?= $fg ?>"><i class="fas <?= $icon ?>"></i></div>
              <div>
                <div class="lc-title"><?= htmlspecialchars($lecture['title']) ?></div>
                <?php if ($is_file): ?>
                  <div style="font-size:.72rem;color:#9ca3af;margin-top:.15rem"><i class="fas fa-paperclip"></i>
                    <?= htmlspecialchars($file_name) ?>
                  </div>
                <?php endif; ?>
              </div>
              <span class="file-badge" style="margin-left:auto;background:<?= $bg ?>;color:<?= $fg ?>"><?= $label ?></span>
            </div>
            <div class="lc-body">
              <?php if ($is_file): ?>
                <div class="lc-actions">
                  <button
                    onclick="openPdf('<?= htmlspecialchars($web_path) ?>', '<?= htmlspecialchars(addslashes($lecture['title'])) ?>')"
                    class="btn-open">
                    <i class="fas fa-expand"></i> View Fullscreen
                  </button>
                  <a href="<?= htmlspecialchars($web_path) ?>" download class="btn-dl">
                    <i class="fas fa-download"></i> Download
                  </a>
                </div>
              <?php else: ?>
                <div class="lec-preview"><?= nl2br(htmlspecialchars($lecture['content'])) ?></div>
                <a href="<?= BASE_URL ?>views/view_lecture.php?id=<?= $lecture['id'] ?>" target="_blank" class="btn-open">
                  <i class="fas fa-external-link-alt"></i> Open Full Lecture
                </a>
              <?php endif; ?>
            </div>

            <!-- Feedback -->
            <div class="feedback-section">
              <div class="fb-label"><i class="fas fa-star" style="color:#f59e0b"></i> Rate this Lecture</div>
              <?php
              $alreadyRated = isset($existingRatings[$lecture['id']]);
              $myRating = $alreadyRated ? $existingRatings[$lecture['id']]['rating'] : 0;
              $myComment = $alreadyRated ? $existingRatings[$lecture['id']]['comment'] : '';
              ?>
              <?php if ($alreadyRated): ?>
                <!-- Locked: already rated -->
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
                    already rated this lecture.</div>
                </div>
              <?php else: ?>
                <!-- Interactive rating form -->
                <div class="feedback-form" data-lecture-id="<?= $lecture['id'] ?>" data-course-id="<?= $course_id ?>">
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
          <i class="fas fa-file-pdf"></i>
          <strong style="display:block;color:#374151;margin-bottom:.3rem">No lectures yet</strong>
          <p style="font-size:.82rem">Your teacher hasn't uploaded any lecture files for this course.</p>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <!-- ── PDF Overlay ──────────────────────────────────────────────────── -->
  <div class="pdf-overlay" id="pdfOverlay">
    <div class="pdf-box">
      <div class="pdf-hd">
        <h5 id="pdfTitle">Lecture Viewer</h5>
        <button class="pdf-close-btn" onclick="closePdf()"><i class="fas fa-times"></i></button>
      </div>
      <div class="pdf-bd">
        <div class="pdf-loading" id="pdfLoading">
          <div class="pdf-spinner"></div><span>Loading PDF…</span>
        </div>
        <iframe id="pdfFrame" src="" style="display:none;width:100%;height:100%;border:none;flex:1"></iframe>
      </div>
    </div>
  </div>

  <script>
    function openPdf(path, title) {
      document.getElementById('pdfTitle').textContent = title;
      const frame = document.getElementById('pdfFrame');
      frame.style.display = 'none';
      document.getElementById('pdfLoading').style.display = 'flex';
      document.getElementById('pdfOverlay').classList.add('show');
      setTimeout(() => {
        frame.src = path;
        frame.onload = () => { document.getElementById('pdfLoading').style.display = 'none'; frame.style.display = 'block'; };
      }, 300);
    }
    function closePdf() {
      document.getElementById('pdfOverlay').classList.remove('show');
      document.getElementById('pdfFrame').src = '';
    }
    document.getElementById('pdfOverlay').addEventListener('click', e => { if (e.target.id === 'pdfOverlay') closePdf(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closePdf(); });

    document.querySelectorAll('.feedback-form').forEach(function (form) {
      var lectureId = form.getAttribute('data-lecture-id');
      var courseId = form.getAttribute('data-course-id');
      var starBtns = form.querySelectorAll('.star-btn');
      var ratingDisp = form.querySelector('.rating-display');
      var commentEl = form.querySelector('.feedback-comment');
      var submitBtn = form.querySelector('.submit-feedback');
      var msgDiv = form.querySelector('.feedback-message');
      var currentRating = 0;

      function lockForm(rating, comment) {
        // Replace form with locked display
        var stars = '';
        for (var i = 1; i <= 5; i++) {
          stars += '<i class="fas fa-star" style="font-size:1.2rem;color:' + (i <= rating ? '#f59e0b' : '#d1d5db') + '"></i>';
        }
        var html = '<div style="display:flex;flex-direction:column;gap:.35rem">';
        html += '<div class="star-row" style="pointer-events:none">' + stars + '<span style="font-size:.78rem;color:#6b7280;margin-left:.5rem">' + rating + '/5</span></div>';
        if (comment) html += '<div style="font-size:.78rem;color:#6b7280;font-style:italic">"' + comment + '"</div>';
        html += '<div style="font-size:.74rem;color:#6A5AE0;font-weight:600"><i class="fas fa-check-circle"></i> You have already rated this lecture.</div>';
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
        fd.append('lecture_id', lectureId);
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