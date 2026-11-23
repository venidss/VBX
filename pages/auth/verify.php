<?php
include __DIR__ . '/../../config/db.php';
session_start();

// Redirect to register if no pending registration session exists
if (!isset($_SESSION['pending_register']) || !isset($_SESSION['verification_code'])) {
    header("Location: register.php");
    exit();
}

$message = "";
$messageType = "success";

// Handle Resend Code action (30 seconds for testing)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'resend') {
    $code = strval(rand(100000, 999999));
    $_SESSION['verification_code'] = $code;
    $_SESSION['verification_expires'] = time() + 300; // 5 minutes

    require_once __DIR__ . '/../../lib/email_helper.php';
    $emailResult = send_verification_email($_SESSION['pending_register']['email'], $code);

    if ($emailResult === true) {
        $message = "A new verification code has been sent to your email!";
        $messageType = "success";
    } else {
        $message = "Failed to resend email: " . htmlspecialchars($emailResult);
        $messageType = "error";
    }
}

// Handle OTP Verification submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && (!isset($_POST['action']) || $_POST['action'] !== 'resend')) {
    $input_code = trim($_POST['code'] ?? '');

    // Check if code is expired (30s)
    if (isset($_SESSION['verification_expires']) && time() > $_SESSION['verification_expires']) {
        $message = "The verification code has expired. Please click 'Resend Code' to receive a new code.";
        $messageType = "error";
    } elseif (empty($input_code)) {
        $message = "Please enter the verification code.";
        $messageType = "error";
    } elseif ($input_code !== $_SESSION['verification_code']) {
        $message = "Invalid verification code. Please check your email and try again.";
        $messageType = "error";
    } else {
        // Correct code! Complete registration
        $pending = $_SESSION['pending_register'];
        $hashed_password = password_hash($pending['password'], PASSWORD_DEFAULT);
        $verifiedEmail = trim($pending['email'] ?? '');
        $selectedGrade = $pending['grade_level'] ?? '';
        $selectedSection = trim($pending['section_name'] ?? '');
        $gradeSection = in_array($selectedGrade, ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'], true) && $selectedSection !== ''
            ? $selectedGrade . ' - ' . $selectedSection
            : ($pending['grade_section'] ?? '');

        if (!filter_var($verifiedEmail, FILTER_VALIDATE_EMAIL)) {
            $message = "Your email address was not saved. Please register again.";
            $messageType = "error";
        } elseif (!preg_match('/^Grade\s+(7|8|9|10)\s*-\s*.+$/', $gradeSection)) {
            $message = "Your grade and section were not saved. Please register again.";
            $messageType = "error";
        } else {

        // Ensure student_number column exists for storing LRN
        $colCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'student_number'");
        if ($colCheck && $colCheck->num_rows === 0) {
            $conn->query("ALTER TABLE users ADD COLUMN student_number VARCHAR(50) DEFAULT NULL AFTER grade_section");
        }

        // Use LRN entered during registration (fallback to auto-generated if empty)
        $newStudentNumber = trim($pending['lrn'] ?? ($pending['student_number'] ?? ''));
        if (empty($newStudentNumber)) {
            $yearPrefix = date('y');
            $maxNum = 0;
            $numStmt = $conn->prepare("SELECT student_number FROM users WHERE student_number LIKE CONCAT(?, '%') AND student_number REGEXP '^[0-9]+$' ORDER BY student_number DESC LIMIT 1");
            if ($numStmt) {
                $numStmt->bind_param("s", $yearPrefix);
                $numStmt->execute();
                $numRes = $numStmt->get_result();
                if ($row = $numRes->fetch_assoc()) {
                    $lastSeq = intval(substr($row['student_number'], 2));
                    if ($lastSeq > 0) {
                        $maxNum = $lastSeq;
                    }
                }
                $numStmt->close();
            }
            $newStudentNumber = $yearPrefix . str_pad($maxNum + 1, 4, '0', STR_PAD_LEFT);
        }

        $stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname, email, grade_section, student_number) VALUES (?, ?, 'student', ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $pending['username'], $hashed_password, $pending['fullname'], $verifiedEmail, $gradeSection, $newStudentNumber);

        if ($stmt->execute()) {
            // Clear verification session
            unset($_SESSION['pending_register']);
            unset($_SESSION['verification_code']);
            unset($_SESSION['verification_expires']);

            $_SESSION['register_success'] = "Email verified successfully! You can now log in below.";
            header("Location: login.php");
            exit();
        } else {
            $message = "Database Error: " . $stmt->error;
            $messageType = "error";
        }
        $stmt->close();
        $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - VB Explorer</title>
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

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #EEEAFF 0%, #F3F0FF 40%, #FAFAFF 100%);
            padding: 2rem 1rem;
        }

        .vb-badge {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -1px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 16px rgba(106, 90, 224, 0.35);
        }

        .auth-card {
            background: #fff;
            border-radius: 20px;
            padding: 2.5rem 2.25rem;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.08);
            text-align: center;
        }

        .auth-card h1 {
            font-size: 1.65rem;
            font-weight: 700;
            color: #111;
            margin-bottom: 0.4rem;
        }

        .auth-card .subtitle {
            font-size: 0.9rem;
            color: #6b7280;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .alert-msg {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-align: left;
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

        .field-group {
            margin-bottom: 1.5rem;
        }

        .field-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.75rem;
        }

        .code-input-wrap {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
        }

        .code-input-wrap input {
            width: 100%;
            max-width: 280px;
            padding: 0.8rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 8px;
            text-align: center;
            font-family: monospace;
            color: #111;
            background: #fafafa;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }

        .code-input-wrap input:focus {
            border-color: #6A5AE0;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
        }

        .btn-verify {
            width: 100%;
            padding: 0.8rem;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: opacity 0.2s, transform 0.15s;
        }

        .btn-verify:hover {
            opacity: 0.88;
        }

        .btn-verify:active {
            transform: scale(0.98);
        }

        .resend-box {
            margin-top: 1.5rem;
            font-size: 0.88rem;
            color: #6b7280;
        }

        .btn-resend {
            background: none;
            border: none;
            color: #6A5AE0;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            text-decoration: underline;
            padding: 0;
            font-size: 0.88rem;
        }

        .btn-resend:hover {
            color: #4F8CFF;
        }

        .back-row {
            text-align: center;
            margin-top: 1.75rem;
            font-size: 0.9rem;
            color: #6b7280;
        }

        .back-row a {
            color: #6A5AE0;
            font-weight: 700;
            text-decoration: none;
        }

        .back-row a:hover {
            text-decoration: underline;
        }

        footer {
            margin-top: 2rem;
            font-size: 0.78rem;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>

<body>

    <img src="../../assets/images/logo.png" alt="VB Explorer Logo" class="vb-badge"
        style="object-fit: contain; background: transparent; box-shadow: none; border-radius: 16px;">

    <div class="auth-card">
        <h1>Email Verification</h1>
        <p class="subtitle">Please enter the 6-digit verification code sent to
            <strong><?= htmlspecialchars($_SESSION['pending_register']['email']) ?></strong>
        </p>

        <?php if (!empty($message)): ?>
            <div class="alert-msg <?= $messageType ?>">
                <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                <span><?= $message ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="verifyForm">
            <div class="field-group">
                <label for="code">Verification Code</label>
                <div class="code-input-wrap">
                    <input type="text" id="code" name="code" maxlength="6" pattern="\d{6}" required placeholder="000000"
                        autocomplete="off" autofocus>
                </div>
            </div>

            <button type="submit" class="btn-verify" id="btnVerify">
                <i class="fas fa-shield-alt"></i> Verify &amp; Create Account
            </button>
        </form>

        <!-- Resend Option -->
        <div class="resend-box">
            Didn't get a code or expired?
            <form method="POST" action="" style="display:inline;">
                <input type="hidden" name="action" value="resend">
                <button type="submit" class="btn-resend">Resend Code</button>
            </form>
        </div>

        <div class="back-row">
            Want to change details? <a href="register.php">Back to Register</a>
        </div>
    </div>

    <footer>© <?= date('Y') ?> VB Explorer Academic &bull; Verification System</footer>

</body>

</html>
