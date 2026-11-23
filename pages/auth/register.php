<?php
include __DIR__ . '/../../config/db.php';
// Keep registration compatible with databases that predate section grade levels.
$gradeColumn = $conn->query("SHOW COLUMNS FROM sections LIKE 'grade_level'");
if ($gradeColumn && $gradeColumn->num_rows === 0) {
    $conn->query("ALTER TABLE sections ADD COLUMN grade_level VARCHAR(20) NOT NULL DEFAULT 'Grade 7' AFTER name");
}
session_start();

$message = "";
$messageType = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name_raw = trim($_POST['first_name'] ?? '');
    $last_name_raw = trim($_POST['last_name'] ?? '');
    $mi_raw = trim($_POST['middle_initial'] ?? '');
    $lrn = trim($_POST['lrn'] ?? ($_POST['student_number'] ?? ''));
    $username_raw = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    $grade_level = trim($_POST['grade_level'] ?? '');
    $section_name = trim($_POST['section_name'] ?? '');

    // Format username (lowercase, alphanumeric & underscore)
    $username = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $username_raw));

    // Auto-capitalize First Name & Last Name (First letter of each word capitalized)
    $first_name = ucwords(strtolower($first_name_raw));
    $last_name = ucwords(strtolower($last_name_raw));

    // Format Middle Initial (uppercase single letter)
    $clean_mi = strtoupper(str_replace('.', '', $mi_raw));
    $middle_initial = !empty($clean_mi) ? substr($clean_mi, 0, 1) : '';

    // Construct full name (e.g. "Juan D. Cruz" or "Juan Cruz")
    if (!empty($middle_initial)) {
        $fullname = $first_name . ' ' . $middle_initial . '. ' . $last_name;
    } else {
        $fullname = $first_name . ' ' . $last_name;
    }

    if (empty($first_name) || empty($last_name) || empty($lrn) || empty($username) || empty($email) || empty($password) || empty($confirm_pass) || empty($grade_level) || empty($section_name)) {
        $message = "Please fill in all required fields.";
        $messageType = "error";
    } elseif (!in_array($grade_level, ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'], true)) {
        $message = "Please select a valid grade level.";
        $messageType = "error";
    } elseif (!($sectionCheck = $conn->prepare("SELECT id FROM sections WHERE name = ? AND grade_level = ?")) || (function () use ($conn, $section_name, $grade_level, &$sectionCheck) { $sectionCheck->bind_param("ss", $section_name, $grade_level); $sectionCheck->execute(); $sectionCheck->store_result(); $valid = $sectionCheck->num_rows > 0; $sectionCheck->close(); return !$valid; })()) {
        $message = "Please select a section assigned to your grade level.";
        $messageType = "error";
    } elseif (!preg_match('/^\d{12}$/', $lrn)) {
        $message = "LRN must contain exactly 12 numbers.";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email address format.";
        $messageType = "error";
    } elseif (strlen($username) < 3) {
        $message = "Username must be at least 3 characters long and contain letters, numbers, or underscores.";
        $messageType = "error";
    } elseif ($password !== $confirm_pass) {
        $message = "Passwords do not match.";
        $messageType = "error";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long.";
        $messageType = "error";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $message = "Password must contain at least one uppercase letter.";
        $messageType = "error";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $message = "Password must contain at least one lowercase letter.";
        $messageType = "error";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $message = "Password must contain at least one number.";
        $messageType = "error";
    } else {
        // Check if username, email, or LRN is already registered
        $stmt = $conn->prepare("SELECT username, email, student_number FROM users WHERE username = ? OR email = ? OR student_number = ?");
        $hasLrnCol = true;
        if (!$stmt) {
            $hasLrnCol = false;
            $stmt = $conn->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
        }

        if (!$stmt) {
            $message = "Database error: " . $conn->error;
            $messageType = "error";
        } else {
            if ($hasLrnCol) {
                $stmt->bind_param("sss", $username, $email, $lrn);
            } else {
                $stmt->bind_param("ss", $username, $email);
            }
            $stmt->execute();
            $res = $stmt->get_result();

            $emailTaken = false;
            $usernameTaken = false;
            $lrnTaken = false;

            while ($r = $res->fetch_assoc()) {
                if (!empty($r['email']) && strtolower($r['email']) === strtolower($email)) {
                    $emailTaken = true;
                }
                if (!empty($r['username']) && strtolower($r['username']) === strtolower($username)) {
                    $usernameTaken = true;
                }
                if (!empty($r['student_number']) && trim($r['student_number']) === $lrn) {
                    $lrnTaken = true;
                }
            }
            $stmt->close();

            if ($lrnTaken) {
                $message = "LRN is already registered. Please check your LRN or login to your existing account.";
                $messageType = "error";
            } elseif ($usernameTaken) {
                $message = "Username is already taken. Please choose another username.";
                $messageType = "error";
            } elseif ($emailTaken) {
                $message = "Email address is already registered. Please login or use another email.";
                $messageType = "error";
            } else {
                // Generate 6-digit verification code
                $code = strval(rand(100000, 999999));

                $_SESSION['pending_register'] = [
                    'fullname' => $fullname,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'middle_initial' => $middle_initial,
                    'lrn' => $lrn,
                    'student_number' => $lrn,
                    'email' => $email,
                    'username' => $username,
                    'password' => $password,
                    'grade_level' => $grade_level,
                    'section_name' => $section_name
                ];
                $_SESSION['verification_code'] = $code;
                $_SESSION['verification_expires'] = time() + 300; // 5 minutes

                require_once __DIR__ . '/../../lib/email_helper.php';
                $emailResult = send_verification_email($email, $code);
                if ($emailResult === true) {
                    header("Location: verify.php");
                    exit();
                } else {
                    $message = "Failed to send verification email: " . htmlspecialchars($emailResult);
                    $messageType = "error";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - VB Explorer</title>
    <link rel="stylesheet" href="../../assets/css/app-alert.css">
    <link rel="icon" type="image/png" href="../../assets/images/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            height: auto;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #EEEAFF 0%, #F3F0FF 40%, #FAFAFF 100%);
            background-attachment: fixed;
            padding: 2rem 1rem;
        }

        /* ── Split Card Container ── */
        .register-container {
            background: #ffffff;
            border-radius: 24px;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 34% 1fr;
            box-shadow: 0 20px 60px rgba(106, 90, 224, 0.12);
        }

        /* ── Left Hero Panel ── */
        .hero-panel {
            background: linear-gradient(135deg, #6A5AE0 0%, #4F8CFF 100%);
            position: relative;
            padding: 1.5rem 1.25rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #ffffff;
            overflow: hidden;
            border-radius: 24px 0 0 24px;
        }

        .hero-panel::before {
            content: '';
            position: absolute;
            bottom: -90px;
            left: -90px;
            width: 280px;
            height: 280px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            pointer-events: none;
        }

        .hero-panel::after {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 180px;
            height: 180px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50%;
            pointer-events: none;
        }

        .brand-top {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 0;
            position: relative;
            z-index: 2;
        }

        .brand-logo {
            width: 112px;
            height: 112px;
            object-fit: contain;
            background: #fff;
            border-radius: 20px;
        }

        .brand-name {
            display: none;
        }

        .hero-content {
            margin: .8rem 0;
            position: relative;
            z-index: 2;
            padding: .2rem 0 .8rem;
        }

        .hero-content h1 {
            font-size: 1.35rem;
            font-weight: 700;
            margin-bottom: 0.35rem;
            line-height: 1.2;
            color: #ffffff;
        }

        .hero-content p {
            font-size: 0.72rem;
            opacity: 0.9;
            line-height: 1.45;
            max-width: 240px;
            margin: 0 auto .85rem;
            font-weight: 400;
        }

        .btn-hero-outline {
            display: inline-block;
            padding: 0.5rem 1.8rem;
            border: 2px solid #ffffff;
            border-radius: 30px;
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            text-decoration: none;
            transition: all 0.25s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .btn-hero-outline:hover {
            background: #ffffff;
            color: #6A5AE0;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .hero-footer {
            font-size: 0.58rem;
            position: absolute;
            bottom: 1rem;
            left: 0;
            right: 0;
            z-index: 2;
            opacity: 0.75;
            position: relative;
            z-index: 2;
        }

        /* ── Right Form Panel ── */
        .form-panel {
            padding: 1.5rem 2rem 1.25rem;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            background: #ffffff;
            border-radius: 0 24px 24px 0;
        }

        .form-header {
            margin-bottom: 1.5rem;
        }

        .form-title {
            font-size: 1.85rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 0.35rem;
            letter-spacing: -0.5px;
        }

        .form-subtitle {
            font-size: 0.88rem;
            color: #6b7280;
        }

        .alert-msg {
            border-radius: 12px;
            padding: 0.85rem 1.1rem;
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .alert-msg.error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        .alert-msg.success {
            background: #F3F0FF;
            border: 1px solid #E6E9FF;
            color: #6A5AE0;
        }



        /* ── Form Fields Grid ── */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.1rem 1.15rem;
            margin-bottom: 1.5rem;
        }

        .name-row {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: 1fr 90px 1fr;
            gap: 0.85rem;
        }

        .field-group {
            display: flex;
            flex-direction: column;
        }

        .field-group.full-width {
            grid-column: 1 / -1;
        }

        .field-label {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.45rem;
        }

        .field-label i {
            color: #6A5AE0;
            font-size: 0.85rem;
        }

        .field-label .opt-tag {
            font-size: 0.72rem;
            color: #9ca3af;
            font-weight: 400;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap input,
        .input-wrap select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.88rem;
            font-family: 'Inter', sans-serif;
            color: #111;
            background: #f9fafb;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
            outline: none;
            appearance: none;
            -webkit-appearance: none;
        }

        .input-wrap input::placeholder {
            color: #9ca3af;
        }

        .input-wrap input:focus,
        .input-wrap select:focus {
            border-color: #6A5AE0;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(106, 90, 224, 0.1);
        }

        .select-wrap {
            position: relative;
        }

        .select-wrap select {
            padding-right: 2.5rem;
            cursor: pointer;
        }

        .select-wrap .select-arrow {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            pointer-events: none;
            font-size: 0.85rem;
        }

        .input-wrap .toggle-pw {
            position: absolute;
            right: 0.875rem;
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            font-size: 0.9rem;
            padding: 0.25rem;
            transition: color 0.2s;
        }

        .input-wrap .toggle-pw:hover {
            color: #374151;
        }

        .field-hint {
            font-size: 0.76rem;
            color: #6b7280;
            margin-top: 0.35rem;
        }

        /* ── Submit Button ── */
        .btn-submit-wrap {
            display: flex;
            justify-content: center;
        }

        .btn-register {
            width: 100%;
            max-width: 280px;
            padding: 0.88rem;
            background: linear-gradient(135deg, #6A5AE0 0%, #4F8CFF 100%);
            color: #ffffff;
            border: none;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            box-shadow: 0 6px 20px rgba(106, 90, 224, 0.28);
            transition: all 0.25s ease;
        }

        .btn-register:hover {
            opacity: 0.92;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(106, 90, 224, 0.38);
        }

        .btn-register:active {
            transform: scale(0.98);
        }

        .mobile-login-link {
            display: none;
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.88rem;
            color: #6b7280;
        }

        .mobile-login-link a {
            color: #6A5AE0;
            font-weight: 700;
            text-decoration: none;
        }

        /* ── Responsive Breakdown ── */
        @media (max-width: 860px) {
            .register-container {
                grid-template-columns: 1fr;
                max-width: 520px;
            }

            .hero-panel {
                padding: 1.25rem 1rem;
            }

            .brand-logo { width: 82px; height: 82px; }

            .hero-content { margin:.5rem 0; }

            .hero-content {
                padding: 1rem 0;
            }

            .hero-content h1 {
                font-size: 1.8rem;
            }

            .hero-content p {
                margin-bottom: 1.5rem;
            }

            .form-panel {
                padding: 2.25rem 1.5rem;
            }

            .name-row {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .mobile-login-link {
                display: block;
            }
        }
    </style>
</head>

<body>

    <div class="register-container">

        <!-- Left Hero Panel -->
        <div class="hero-panel">
            <div class="brand-top">
                <img src="../../assets/images/logo.png" alt="VB Explorer Logo" class="brand-logo">
            </div>

            <div class="hero-content">
                <h1>Welcome Back!</h1>
                <p>To keep connected with us please login with your personal info</p>
                <a href="login.php" class="btn-hero-outline">SIGN IN</a>
            </div>

            <div class="hero-footer">
                © <?= date('Y') ?> VB Explorer E-Learning
            </div>
        </div>

        <!-- Right Form Panel -->
        <div class="form-panel">
            <div class="form-header">
                <h1 class="form-title">Create Account</h1>
                <p class="form-subtitle">Fill in the details below to register your student account</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert-msg <?= $messageType === 'error' ? 'error' : 'success' ?>">
                    <i class="fas fa-<?= $messageType === 'error' ? 'exclamation-circle' : 'check-circle' ?>"></i>
                    <span><?= htmlspecialchars($message) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm" novalidate>

                <div class="form-grid">

                    <!-- Name Row (First Name, Middle Initial Optional, Last Name) -->
                    <div class="name-row">
                        <!-- First Name -->
                        <div class="field-group">
                            <div class="field-label"><i class="fas fa-user"></i> First Name</div>
                            <div class="input-wrap">
                                <input type="text" name="first_name" id="first_name" placeholder="First name" required
                                    pattern="[A-Za-z\s]+" title="Letters and spaces only"
                                    value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                                    oninput="capitalizeWords(this)">
                            </div>
                        </div>

                        <!-- Middle Initial (Optional) -->
                        <div class="field-group">
                            <div class="field-label"><i class="fas fa-font"></i> M.I. <span class="opt-tag">(Opt)</span>
                            </div>
                            <div class="input-wrap">
                                <input type="text" name="middle_initial" id="middle_initial" placeholder="M.I."
                                    maxlength="2" value="<?= htmlspecialchars($_POST['middle_initial'] ?? '') ?>"
                                    oninput="formatMiddleInitial(this)">
                            </div>
                        </div>

                        <!-- Last Name -->
                        <div class="field-group">
                            <div class="field-label"><i class="fas fa-user-tag"></i> Last Name</div>
                            <div class="input-wrap">
                                <input type="text" name="last_name" id="last_name" placeholder="Last name" required
                                    pattern="[A-Za-z\s]+" title="Letters and spaces only"
                                    value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                                    oninput="capitalizeWords(this)">
                            </div>
                        </div>
                    </div>

                    <!-- LRN (Learner Reference Number) -->
                    <div class="field-group full-width">
                        <div class="field-label"><i class="fas fa-id-card"></i> LRN (Learner Reference Number)</div>
                        <div class="input-wrap">
                            <input type="text" name="lrn" id="lrn" placeholder="Enter your 12-digit LRN" required
                                minlength="12" maxlength="12" inputmode="numeric" pattern="[0-9]{12}"
                                title="LRN must contain exactly 12 numbers"
                                value="<?= htmlspecialchars($_POST['lrn'] ?? ($_POST['student_number'] ?? '')) ?>"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        </div>
                        <div class="field-hint">Enter exactly 12 numbers. Your official Learner Reference Number will appear on your student profile.</div>
                    </div>

                    <!-- Username & Email Row -->
                    <div class="field-group">
                        <div class="field-label"><i class="fas fa-at"></i> Username</div>
                        <div class="input-wrap">
                            <input type="text" name="username" id="username" placeholder="Choose a username" required
                                pattern="[A-Za-z0-9_]+" title="Letters, numbers, and underscores only"
                                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>
                        <div class="field-hint">Unique username for login</div>
                    </div>

                    <!-- Email Address -->
                    <div class="field-group">
                        <div class="field-label"><i class="fas fa-envelope"></i> Email Address</div>
                        <div class="input-wrap">
                            <input type="email" name="email" id="email" placeholder="Enter your email address" required
                                autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- 2-Level Academic Info: Grade Level & Section -->
                    <div class="field-group">
                        <div class="field-label"><i class="fas fa-layer-group"></i> Grade Level</div>
                        <div class="input-wrap select-wrap">
                            <select name="grade_level" id="grade_level" required>
                                <option value="">-- Select Grade Level --</option>
                                <option value="Grade 7" <?= (($_POST['grade_level'] ?? '') === 'Grade 7') ? 'selected' : '' ?>>Grade 7</option>
                                <option value="Grade 8" <?= (($_POST['grade_level'] ?? '') === 'Grade 8') ? 'selected' : '' ?>>Grade 8</option>
                                <option value="Grade 9" <?= (($_POST['grade_level'] ?? '') === 'Grade 9') ? 'selected' : '' ?>>Grade 9</option>
                                <option value="Grade 10" <?= (($_POST['grade_level'] ?? '') === 'Grade 10') ? 'selected' : '' ?>>Grade 10</option>
                            </select>
                            <i class="fas fa-chevron-down select-arrow"></i>
                        </div>
                    </div>

                    <div class="field-group">
                        <div class="field-label"><i class="fas fa-users"></i> Section</div>
                        <div class="input-wrap select-wrap">
                            <select name="section_name" id="section_name" required>
                                <option value="">-- Select Section --</option>
                                <?php
                                if (isset($conn) && $conn && !$conn->connect_error) {
                                    try {
                                        $resSec = $conn->query("SELECT name, grade_level FROM sections ORDER BY name");
                                        if ($resSec) {
                                            while ($sRow = $resSec->fetch_assoc()) {
                                                $selected = (($_POST['section_name'] ?? '') === $sRow['name'] && ($_POST['grade_level'] ?? '') === $sRow['grade_level']) ? 'selected' : '';
                                                echo '<option value="' . htmlspecialchars($sRow['name']) . '" data-grade="' . htmlspecialchars($sRow['grade_level']) . '" ' . $selected . '>' . htmlspecialchars($sRow['name']) . '</option>';
                                            }
                                        }
                                    } catch (Throwable $e) {
                                        error_log("Sections load error: " . $e->getMessage());
                                    }
                                }
                                ?>
                            </select>
                            <i class="fas fa-chevron-down select-arrow"></i>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="field-group">
                        <div class="field-label"><i class="fas fa-lock"></i> Password</div>
                        <div class="input-wrap">
                            <input type="password" name="password" id="password" placeholder="Enter password" required
                                minlength="8" autocomplete="new-password">
                            <button type="button" class="toggle-pw" id="togglePassword" aria-label="Toggle password">
                                <i class="fas fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                        <div class="field-hint">Min 8 characters, with uppercase, lowercase & number</div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="field-group">
                        <div class="field-label"><i class="fas fa-shield-alt"></i> Confirm Password</div>
                        <div class="input-wrap">
                            <input type="password" name="confirm_password" id="confirm_password"
                                placeholder="Confirm password" required minlength="8" autocomplete="new-password">
                            <button type="button" class="toggle-pw" id="toggleConfirmPassword"
                                aria-label="Toggle confirm password">
                                <i class="fas fa-eye" id="toggleConfirmIcon"></i>
                            </button>
                        </div>
                    </div>

                </div>

                <div class="btn-submit-wrap">
                    <button type="submit" class="btn-register">
                        <i class="fas fa-user-plus"></i> Sign Up
                    </button>
                </div>

                <div class="mobile-login-link">
                    Already have an account? <a href="login.php">Sign In</a>
                </div>
            </form>
        </div>

    </div>

    <script src="../../assets/js/app-alert.js"></script>
    <script>
        const gradeSelect = document.getElementById('grade_level');
        const sectionSelect = document.getElementById('section_name');
        function filterSectionsByGrade() {
            const grade = gradeSelect.value;
            Array.from(sectionSelect.options).forEach((option, index) => {
                if (index === 0) return;
                option.hidden = option.dataset.grade !== grade;
                option.disabled = option.hidden;
                if (option.hidden && option.selected) sectionSelect.value = '';
            });
        }
        gradeSelect.addEventListener('change', filterSectionsByGrade);
        filterSectionsByGrade();

        // Real-time Capitalization functions
        function capitalizeWords(el) {
            const start = el.selectionStart;
            const end = el.selectionEnd;
            el.value = el.value.replace(/\b[a-z]/g, function (letter) {
                return letter.toUpperCase();
            });
            el.setSelectionRange(start, end);
        }

        function formatMiddleInitial(el) {
            let val = el.value.replace(/[^a-zA-Z]/g, '').toUpperCase();
            if (val.length > 1) val = val.charAt(0);
            el.value = val;
        }

        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });

        // Toggle confirm password visibility
        document.getElementById('toggleConfirmPassword').addEventListener('click', function () {
            const input = document.getElementById('confirm_password');
            const icon = document.getElementById('toggleConfirmIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });

        // Client-side validation
        document.getElementById('registerForm').addEventListener('submit', function (e) {
            const requiredFields = this.querySelectorAll('[required]');
            let valid = true;
            requiredFields.forEach(f => {
                if (!f.value.trim()) {
                    f.style.borderColor = '#ef4444';
                    valid = false;
                } else {
                    f.style.borderColor = '';
                }
            });

            // Match passwords check
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');

            // Password strength check
            const pw = password.value;
            if (pw.length < 8) {
                password.style.borderColor = '#ef4444';
                showAppAlert('Password must be at least 8 characters long.');
                valid = false;
            } else if (!/[A-Z]/.test(pw)) {
                password.style.borderColor = '#ef4444';
                showAppAlert('Password must contain at least one uppercase letter.');
                valid = false;
            } else if (!/[a-z]/.test(pw)) {
                password.style.borderColor = '#ef4444';
                showAppAlert('Password must contain at least one lowercase letter.');
                valid = false;
            } else if (!/[0-9]/.test(pw)) {
                password.style.borderColor = '#ef4444';
                showAppAlert('Password must contain at least one number.');
                valid = false;
            } else if (pw !== confirmPassword.value) {
                password.style.borderColor = '#ef4444';
                confirmPassword.style.borderColor = '#ef4444';
                showAppAlert('Passwords do not match.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    </script>
</body>

</html>
