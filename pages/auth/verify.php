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

// Check if expired
$expired = false;
if (isset($_SESSION['verification_expires']) && $_SESSION['verification_expires'] < time()) {
    $expired = true;
    $message = "The verification code has expired. Please go back to register again.";
    $messageType = "error";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$expired) {
    $input_code = trim($_POST['code']);

    if (empty($input_code)) {
        $message = "Please enter the verification code.";
        $messageType = "error";
    } elseif ($input_code !== $_SESSION['verification_code']) {
        $message = "Invalid verification code. Please try again.";
        $messageType = "error";
    } else {
        // Correct code! Complete registration
        $pending = $_SESSION['pending_register'];
        $hashed_password = password_hash($pending['password'], PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname, email, student_number, grade_section) VALUES (?, ?, 'student', ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $pending['username'], $hashed_password, $pending['fullname'], $pending['email'], $pending['student_number'], $pending['grade_section']);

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - VB Explorer</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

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
            box-shadow: 0 4px 16px rgba(106,90,224,0.35);
        }

        .auth-card {
            background: #fff;
            border-radius: 20px;
            padding: 2.5rem 2.25rem;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.08);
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
            margin-bottom: 2rem;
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
            box-shadow: 0 0 0 3px rgba(106,90,224,0.12);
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

        .btn-verify:hover { opacity: 0.88; }
        .btn-verify:active { transform: scale(0.98); }
        .btn-verify:disabled { opacity: 0.6; cursor: not-allowed; }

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

        .back-row a:hover { text-decoration: underline; }

        footer {
            margin-top: 2rem;
            font-size: 0.78rem;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>

    <img src="../../assets/logo.svg" alt="VB Explorer Logo" class="vb-badge" style="object-fit: contain; background: transparent; box-shadow: none; border-radius: 16px;">

    <div class="auth-card">
        <h1>Email Verification</h1>
        <p class="subtitle">Please enter the 6-digit verification code sent to <strong><?= htmlspecialchars($_SESSION['pending_register']['email']) ?></strong></p>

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
                    <input type="text" id="code" name="code" maxlength="6" pattern="\d{6}" required
                           placeholder="000000" autocomplete="off" <?= $expired ? 'disabled' : '' ?>>
                </div>
            </div>

            <button type="submit" class="btn-verify" <?= $expired ? 'disabled' : '' ?>>
                <i class="fas fa-shield-alt"></i> Verify &amp; Create Account
            </button>
        </form>

        <div class="back-row">
            Want to change details? <a href="register.php">Back to Register</a>
        </div>
    </div>

    <footer>© 2024 VB Explorer Academic &bull; Verification System</footer>

</body>
</html>
