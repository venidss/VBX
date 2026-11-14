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

// Quizzes
$qs = $conn->prepare("SELECT * FROM quizzes WHERE course_id=? ORDER BY id DESC");
$qs->bind_param("i", $course_id);
$qs->execute();
$quizzes = $qs->get_result();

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
  <title>Quizzes – <?= htmlspecialchars($course['course_name']) ?></title>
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
    .qz-banner {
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

    .qz-banner h1 {
      font-size: 1.15rem;
      font-weight: 700;
      margin: 0
    }

    .qz-banner p {
      font-size: .8rem;
      opacity: .8;
      margin: .2rem 0 0
    }

    .qz-back {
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

    .qz-back:hover {
      background: rgba(255, 255, 255, .3);
      color: #fff
    }

    /* Success flash */
    .flash-success {
      background: #F3F0FF;
      border: 1.5px solid #E6E9FF;
      color: #6A5AE0;
      border-radius: 11px;
      padding: .85rem 1.1rem;
      margin-bottom: 1.1rem;
      display: flex;
      align-items: center;
      gap: .6rem;
      font-size: .85rem;
      font-weight: 600
    }

    /* Quiz card */
    .quiz-card {
      background: #fff;
      border-radius: 10px;
      border: 1.5px solid #E6E9FF;
      box-shadow: 0 1.5px 6px rgba(106, 90, 224, .04);
      margin-bottom: 0.75rem;
      overflow: hidden;
      transition: all .2s
    }

    .quiz-card:hover {
      border-color: #7B61FF;
      box-shadow: 0 4px 14px rgba(106, 90, 224, .1);
      transform: translateY(-1px)
    }

    /* Quiz card header */
    .qc-header {
      padding: 0.75rem 1rem;
      border-bottom: 1.5px solid #E6E9FF;
      display: flex;
      align-items: center;
      gap: 0.65rem
    }

    .qc-icon {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.9rem;
      flex-shrink: 0
    }

    .qc-icon.done {
      background: #F3F0FF;
      color: #6A5AE0
    }

    .qc-icon.todo {
      background: #ede9fe;
      color: #7c3aed
    }

    .qc-title {
      font-size: 0.85rem;
      font-weight: 700;
      color: #14172B;
      flex: 1
    }

    /* Score display */
    .score-display {
      padding: 0.75rem 1rem;
      display: flex;
      align-items: center;
      gap: 1rem;
      flex-wrap: wrap
    }

    .score-ring {
      width: 54px;
      height: 54px;
      border-radius: 50%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      font-weight: 800;
      position: relative
    }

    .score-ring.excellent {
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      color: #fff
    }

    .score-ring.good {
      background: linear-gradient(135deg, #2563eb, #60a5fa);
      color: #fff
    }

    .score-ring.poor {
      background: linear-gradient(135deg, #b91c1c, #f87171);
      color: #fff
    }

    .score-ring .score-num {
      font-size: 1.15rem;
      line-height: 1
    }

    .score-ring .score-den {
      font-size: 0.55rem;
      opacity: .85
    }

    .score-info {
      flex: 1;
      display: flex;
      align-items: center;
      gap: 0.75rem
    }

    .score-pct {
      font-size: 1.2rem;
      font-weight: 800;
      color: #14172B;
      line-height: 1
    }

    .score-label {
      display: none
    }

    .score-remark {
      display: inline-block;
      font-size: 0.68rem;
      font-weight: 700;
      padding: 0.15rem 0.5rem;
      border-radius: 20px
    }

    .remark-excellent {
      background: #F3F0FF;
      color: #6A5AE0
    }

    .remark-good {
      background: #dbeafe;
      color: #2563eb
    }

    .remark-poor {
      background: #fee2e2;
      color: #b91c1c
    }

    .completed-note {
      font-size: 0.72rem;
      color: #9ca3af;
      padding: 0 1rem 0.75rem;
      display: flex;
      align-items: center;
      gap: .3rem
    }

    /* Quiz form */
    .qc-form {
      padding: 1.1rem 1.25rem
    }

    .question-block {
      background: #FAFAFF;
      border: 1.5px solid #E6E9FF;
      border-radius: 11px;
      padding: 1rem 1.1rem;
      margin-bottom: .85rem
    }

    .question-block:last-of-type {
      margin-bottom: 1rem
    }

    .q-label {
      font-size: .82rem;
      font-weight: 700;
      color: #374151;
      margin-bottom: .6rem;
      display: flex;
      align-items: flex-start;
      gap: .5rem
    }

    .q-num {
      background: #6A5AE0;
      color: #fff;
      font-size: .68rem;
      font-weight: 700;
      padding: .15rem .5rem;
      border-radius: 6px;
      flex-shrink: 0;
      margin-top: .05rem
    }

    .q-text {
      flex: 1
    }

    .choice-list {
      list-style: none;
      padding: 0;
      margin: 0;
      display: flex;
      flex-direction: column;
      gap: .4rem
    }

    .choice-item {
      display: flex;
      align-items: center;
      gap: .6rem
    }

    .choice-item input[type=radio] {
      accent-color: #6A5AE0;
      width: 15px;
      height: 15px;
      flex-shrink: 0;
      cursor: pointer
    }

    .choice-item label {
      font-size: .82rem;
      color: #374151;
      cursor: pointer;
      line-height: 1.4
    }

    .choice-letter {
      font-weight: 700;
      color: #6A5AE0;
      min-width: 18px
    }

    .id-input {
      width: 100%;
      padding: .5rem .75rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 8px;
      font-size: .83rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      transition: border-color .2s;
      margin-top: .4rem
    }

    .id-input:focus {
      border-color: #6A5AE0
    }

    .no-questions {
      text-align: center;
      padding: 1.5rem;
      font-size: .83rem;
      color: #5A5980
    }

    .no-questions i {
      font-size: 1.5rem;
      display: block;
      margin-bottom: .5rem;
      opacity: .3
    }

    .btn-submit-quiz {
      display: inline-flex;
      align-items: center;
      gap: .5rem;
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      color: #fff;
      border: none;
      border-radius: 9px;
      padding: .65rem 1.5rem;
      font-size: .88rem;
      font-weight: 700;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      transition: opacity .2s;
      margin-top: .5rem
    }

    .btn-submit-quiz:hover {
      opacity: .88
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

      .qz-banner {
        padding: 1rem 1.15rem;
        flex-direction: column;
        align-items: flex-start;
        gap: .75rem;
        border-radius: 12px
      }

      .qz-banner h1 {
        font-size: 1.1rem
      }

      .qz-back {
        width: 100%;
        justify-content: center;
        padding: .5rem;
        font-size: .8rem
      }

      .quiz-card {
        border-radius: 10px
      }

      .qc-header {
        padding: .65rem .85rem
      }

      .qc-title {
        font-size: .82rem
      }

      .qc-form {
        padding: .85rem 1rem
      }

      .question-block {
        padding: .85rem
      }

      .btn-submit-quiz {
        width: 100%;
        justify-content: center;
        padding: .55rem 1rem;
        font-size: .82rem
      }
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>Quizzes</h1>
        <p><?= htmlspecialchars($course['course_name']) ?></p>
      </div>
    </div>
    <div class="content">

      <!-- Banner -->
      <div class="qz-banner">
        <div>
          <h1><i class="fas fa-question-circle" style="margin-right:.4rem"></i>Quizzes</h1>
          <p><?= htmlspecialchars($course['course_name']) ?> &mdash; <?= $quizzes->num_rows ?>
            quiz<?= $quizzes->num_rows !== 1 ? 'zes' : '' ?></p>
        </div>
        <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $course_id ?>" class="qz-back"><i
            class="fas fa-arrow-left"></i> Back to Course</a>
      </div>

      <!-- Quiz completed flash -->
      <?php if (isset($_GET['quiz_done'])): ?>
        <div class="flash-success"><i class="fas fa-check-circle"></i> Great job! You have successfully completed the
          quiz.</div>
      <?php endif; ?>

      <?php if ($quizzes->num_rows > 0): ?>
        <?php while ($quiz = $quizzes->fetch_assoc()):

          // Check attempt
          $a = $conn->prepare("SELECT score, total_questions FROM quiz_attempts WHERE student_id=? AND quiz_id=?");
          $a->bind_param("ii", $student_id, $quiz['id']);
          $a->execute();
          $attempt = $a->get_result()->fetch_assoc();

          // Score meta
          $pct = 0;
          $remarkClass = 'remark-poor';
          $ringClass = 'poor';
          $remarkText = 'Keep Trying';
          if ($attempt && $attempt['total_questions'] > 0) {
            $pct = round(($attempt['score'] / $attempt['total_questions']) * 100, 1);
            if ($pct >= 80) {
              $remarkClass = 'remark-excellent';
              $ringClass = 'excellent';
              $remarkText = 'Excellent!';
            } elseif ($pct >= 60) {
              $remarkClass = 'remark-good';
              $ringClass = 'good';
              $remarkText = 'Good Job';
            }
          }
          ?>
          <div class="quiz-card">

            <!-- Header -->
            <div class="qc-header">
              <div class="qc-icon <?= $attempt ? 'done' : 'todo' ?>">
                <i class="fas <?= $attempt ? 'fa-check-circle' : 'fa-clipboard-question' ?>"></i>
              </div>
              <div class="qc-title"><?= htmlspecialchars($quiz['title']) ?></div>
              <?php if ($attempt): ?>
                <span
                  style="font-size:.72rem;font-weight:700;background:#F3F0FF;color:#6A5AE0;padding:.2rem .65rem;border-radius:20px">Completed</span>
              <?php else: ?>
                <span
                  style="font-size:.72rem;font-weight:700;background:#ede9fe;color:#7c3aed;padding:.2rem .65rem;border-radius:20px">Not
                  Taken</span>
              <?php endif; ?>
            </div>

            <?php if (!empty($quiz['instructions'])): ?>
              <div
                style="padding: 0.6rem 1rem; font-size: 0.76rem; color: #5a5980; border-bottom: 1.5px solid #E6E9FF; background: #fafaff; line-height: 1.35;">
                <strong>Instructions:</strong> <?= nl2br(htmlspecialchars($quiz['instructions'])) ?>
              </div>
            <?php endif; ?>

            <?php if ($attempt): ?>
              <!-- Score display -->
              <div class="score-display">
                <div class="score-ring <?= $ringClass ?>">
                  <div class="score-num"><?= $attempt['score'] ?></div>
                  <div class="score-den">/<?= $attempt['total_questions'] ?></div>
                </div>
                <div class="score-info">
                  <div class="score-pct"><?= $pct ?>%</div>
                  <div class="score-label">Final Score</div>
                  <span class="score-remark <?= $remarkClass ?>"><?= $remarkText ?></span>
                </div>
              </div>
              <div class="completed-note"><i class="fas fa-lock"></i> This quiz is locked. You can only take it once.</div>

            <?php else: ?>
              <!-- Quiz form -->
              <form method="POST" action="<?= BASE_URL ?>handlers/submit_quiz.php" class="qc-form">
                <input type="hidden" name="quiz_id" value="<?= $quiz['id'] ?>">
                <?php
                $qsmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id=?");
                $qsmt->bind_param("i", $quiz['id']);
                $qsmt->execute();
                $questions = $qsmt->get_result();

                if ($questions->num_rows > 0):
                  $qNum = 1;
                  while ($question = $questions->fetch_assoc()):
                    $qtype = $question['question_type'] ?? 'multiple';
                    ?>
                    <div class="question-block">
                      <div class="q-label">
                        <span class="q-num">Q<?= $qNum ?></span>
                        <span class="q-text"><?= htmlspecialchars($question['question_text']) ?></span>
                      </div>

                      <?php if ($qtype === 'identification'): ?>
                        <input type="text" class="id-input" name="q<?= $question['id'] ?>" placeholder="Type your answer here…"
                          required>

                      <?php elseif ($qtype === 'true_false'): ?>
                        <ul class="choice-list">
                          <li class="choice-item">
                            <input type="radio" name="q<?= $question['id'] ?>" id="q<?= $question['id'] ?>_true" value="True" required>
                            <label for="q<?= $question['id'] ?>_true">True</label>
                          </li>
                          <li class="choice-item">
                            <input type="radio" name="q<?= $question['id'] ?>" id="q<?= $question['id'] ?>_false" value="False" required>
                            <label for="q<?= $question['id'] ?>_false">False</label>
                          </li>
                        </ul>

                      <?php else: ?>
                        <?php
                        $csmt = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id=? ORDER BY id");
                        $csmt->bind_param("i", $question['id']);
                        $csmt->execute();
                        $choices = $csmt->get_result();
                        ?>
                        <?php if ($choices->num_rows > 0): ?>
                          <ul class="choice-list">
                            <?php $letter = 'A';
                            while ($ch = $choices->fetch_assoc()): ?>
                              <li class="choice-item">
                                <input type="radio" name="q<?= $question['id'] ?>" id="q<?= $question['id'] ?>_<?= $letter ?>"
                                  value="<?= $letter ?>" required>
                                <label for="q<?= $question['id'] ?>_<?= $letter ?>">
                                  <span class="choice-letter"><?= $letter ?>.</span> <?= htmlspecialchars($ch['choice_text']) ?>
                                </label>
                              </li>
                              <?php $letter++; endwhile; ?>
                          </ul>
                        <?php endif;
                        $csmt->close(); ?>
                      <?php endif; ?>
                    </div>
                    <?php $qNum++; endwhile; ?>

                  <button type="submit" class="btn-submit-quiz">
                    <i class="fas fa-paper-plane"></i> Submit Quiz
                  </button>

                <?php else: ?>
                  <div class="no-questions"><i class="fas fa-exclamation-circle"></i> No questions available for this quiz yet.
                  </div>
                <?php endif;
                $qsmt->close(); ?>
              </form>
            <?php endif; ?>

          </div>
        <?php endwhile; ?>

      <?php else: ?>
        <div class="empty-state">
          <i class="fas fa-question-circle"></i>
          <strong style="display:block;color:#374151;margin-bottom:.3rem">No quizzes yet</strong>
          <p style="font-size:.82rem">Your teacher hasn't added any quizzes for this course.</p>
        </div>
      <?php endif; ?>

    </div>
  </div>
</body>

</html>