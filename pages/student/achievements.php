<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}

$student_id = $_SESSION['user_id'];
$u = $conn->prepare("SELECT fullname,grade_section FROM users WHERE id=?");
$u->bind_param("i", $student_id);
$u->execute();
$uRow = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname'] ?? 'Student';
$student_sec = $uRow['grade_section'] ?? '';
$nameParts = explode(' ', trim($student_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

require_once __DIR__ . '/../../lib/achievements_lib.php';
$enrollmentCount = getStudentEnrollmentCount($conn, $student_id);
$newBadges = checkAndAwardAchievement($conn, $student_id, 'enrollments_count', $enrollmentCount);
$myAchievements = getUserAchievements($conn, $student_id);
$totalXP = array_reduce($myAchievements, function ($sum, $item) {
  return $sum + (int) ($item['points'] ?? 0); }, 0);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Achievements – VB Explorer</title>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <style>
    .ach-stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1rem;
      margin-bottom: 1.5rem
    }

    .stat-card {
      background: #fff;
      border: 1.5px solid #E6E9FF;
      border-radius: 14px;
      padding: 1.1rem 1.3rem;
      display: flex;
      align-items: center;
      gap: 1rem;
      box-shadow: 0 2px 8px rgba(106, 90, 224, .04)
    }

    .stat-icon {
      width: 46px;
      height: 46px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
      flex-shrink: 0
    }

    .stat-val {
      font-size: 1.45rem;
      font-weight: 800;
      color: #14172B;
      line-height: 1.1
    }

    .stat-lbl {
      font-size: .76rem;
      color: #6b7280;
      font-weight: 600;
      margin-top: .15rem
    }

    .badges-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 1rem;
      padding: 1.25rem
    }

    .badge-card {
      border: 1.5px solid #E6E9FF;
      border-radius: 13px;
      padding: 1.2rem 1rem;
      text-align: center;
      transition: all .25s;
      background: #fff
    }

    .badge-card:hover {
      border-color: #7B61FF;
      box-shadow: 0 6px 18px rgba(106, 90, 224, .15);
      transform: translateY(-3px)
    }

    .badge-icon {
      width: 56px;
      height: 56px;
      border-radius: 50%;
      background: linear-gradient(135deg, #F3F0FF, #E6E9FF);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto .75rem;
      font-size: 1.2rem;
      color: #6A5AE0
    }

    .badge-title {
      font-size: .85rem;
      font-weight: 700;
      color: #14172B;
      margin-bottom: .3rem
    }

    .badge-desc {
      font-size: .72rem;
      color: #9ca3af;
      margin-bottom: .6rem;
      line-height: 1.4
    }

    .badge-xp {
      display: inline-block;
      background: #F3F0FF;
      color: #6A5AE0;
      font-size: .72rem;
      font-weight: 700;
      border-radius: 20px;
      padding: .15rem .65rem
    }

    .new-alert {
      background: linear-gradient(135deg, #fef9c3, #fef3c7);
      border: 1px solid #fde68a;
      border-radius: 12px;
      padding: 1rem 1.25rem;
      margin-bottom: 1.25rem;
      display: flex;
      align-items: center;
      gap: .75rem;
      font-size: .85rem;
      color: #92400e;
      font-weight: 500
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>Achievements</h1>
        <p>Your earned badges and XP points.</p>
      </div>
      <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <div class="content">

      <?php if (!empty($newBadges)): ?>
        <div class="new-alert"><span style="font-size:1.5rem">🎉</span>
          <div><strong>New Achievement Unlocked!</strong><br>You've earned <?= count($newBadges) ?> new badge(s). Keep it
            up!</div>
        </div>
      <?php endif; ?>

      <!-- Summary Stats Header -->
      <div class="ach-stats">
        <div class="stat-card">
          <div class="stat-icon" style="background:#F3F0FF;color:#6A5AE0"><i class="fas fa-trophy"></i></div>
          <div>
            <div class="stat-val"><?= count($myAchievements) ?></div>
            <div class="stat-lbl">Badges Earned</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef9c3;color:#d97706"><i class="fas fa-bolt"></i></div>
          <div>
            <div class="stat-val"><?= number_format($totalXP) ?> XP</div>
            <div class="stat-lbl">Total Experience Points</div>
          </div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-header">
          <h3><i class="fas fa-medal"></i> Unlocked Badges</h3>
          <span
            style="background:#fef9c3;color:#92400e;font-size:.72rem;font-weight:700;padding:.2rem .7rem;border-radius:20px"><?= number_format($totalXP) ?>
            XP Total</span>
        </div>
        <?php if (!empty($myAchievements)): ?>
          <div class="badges-grid">
            <?php foreach ($myAchievements as $b): ?>
              <div class="badge-card">
                <div class="badge-icon"><i class="fas <?= htmlspecialchars($b['icon']) ?>"></i></div>
                <div class="badge-title"><?= htmlspecialchars($b['title']) ?></div>
                <div class="badge-desc"><?= htmlspecialchars($b['description']) ?></div>
                <span class="badge-xp">+<?= $b['points'] ?> XP</span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state"><i class="fas fa-medal"></i><strong
              style="display:block;color:#374151;margin-bottom:.3rem">No badges yet</strong>
            <p>Complete courses and quizzes to earn achievements!</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>

</html>