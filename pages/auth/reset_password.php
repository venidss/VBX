<?php
include __DIR__ . '/../../config/db.php';
session_start();

// Redirect if no active reset session
if (!isset($_SESSION['pw_reset_email']) || !isset($_SESSION['pw_reset_code'])) {
    header('Location: forgot_password.php');
    exit();
}

$message = '';
$messageType = 'success';
$step = 'verify'; // 'verify' or 'reset'
$expired = false;

// Check expiry (5 minutes limit)
$time_left = 0;
if (isset($_SESSION['pw_reset_expires'])) {
    $time_left = max(0, $_SESSION['pw_reset_expires'] - time());
}

if (isset($_SESSION['pw_reset_expires']) && $_SESSION['pw_reset_expires'] < time()) {
    $expired = true;
    $message = 'The reset code has expired (5 minutes limit). Please request a new one.';
    $messageType = 'error';
}

// Already verified — show password reset form
if (!$expired && isset($_SESSION['pw_reset_verified']) && $_SESSION['pw_reset_verified'] === true) {
    $step = 'reset';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$expired) {

    // ── Step 1: Verify OTP ──────────────────────────────────────────────
    if (isset($_POST['code'])) {
        $inputCode = trim($_POST['code']);

        if (isset($_SESSION['pw_reset_expires']) && time() > $_SESSION['pw_reset_expires']) {
            $expired = true;
            $message = 'The reset code has expired. Please click "Request New Code" below to get a fresh code.';
            $messageType = 'error';
        } elseif (empty($inputCode)) {
            $message = 'Please enter the verification code.';
            $messageType = 'error';
        } elseif ($inputCode !== $_SESSION['pw_reset_code']) {
            $message = 'Invalid code. Please check your email and try again.';
            $messageType = 'error';
        } else {
            $_SESSION['pw_reset_verified'] = true;
            $step = 'reset';
        }
    }

    // ── Step 2: Set new password ────────────────────────────────────────
    elseif (isset($_POST['new_password'])) {
        if (!isset($_SESSION['pw_reset_verified']) || $_SESSION['pw_reset_verified'] !== true) {
            header('Location: forgot_password.php');
            exit();
        }

        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($newPassword) < 8) {
            $message = 'Password must be at least 8 characters long.';
            $messageType = 'error';
            $step = 'reset';
        } elseif (!preg_match('/[A-Z]/', $newPassword)) {
            $message = 'Password must contain at least one uppercase letter.';
            $messageType = 'error';
            $step = 'reset';
        } elseif (!preg_match('/[a-z]/', $newPassword)) {
            $message = 'Password must contain at least one lowercase letter.';
            $messageType = 'error';
            $step = 'reset';
        } elseif (!preg_match('/[0-9]/', $newPassword)) {
            $message = 'Password must contain at least one number.';
            $messageType = 'error';
            $step = 'reset';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'Passwords do not match.';
            $messageType = 'error';
            $step = 'reset';
        } else {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $userId = $_SESSION['pw_reset_user_id'];

            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            if (!$stmt) {
                $message = 'Database error: ' . $conn->error;
                $messageType = 'error';
                $step = 'reset';
            } else {
                $stmt->bind_param('si', $hashed, $userId);
                if ($stmt->execute()) {
                    // Clear all reset session data
                    unset(
                        $_SESSION['pw_reset_email'],
                        $_SESSION['pw_reset_code'],
                        $_SESSION['pw_reset_expires'],
                        $_SESSION['pw_reset_user_id'],
                        $_SESSION['pw_reset_verified']
                    );

                    $_SESSION['register_success'] = 'Password reset successfully! You can now log in with your new password.';
                    header('Location: login.php');
                    exit();
                } else {
                    $message = 'Failed to update password. Please try again.';
                    $messageType = 'error';
                    $step = 'reset';
                }
                $stmt->close();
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
    <title>Reset Password – VB Explorer</title>
    <link rel="stylesheet" href="../../assets/css/app-alert.css">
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
            border-radius: 16px;
            margin-bottom: 1.75rem;
            box-shadow: 0 4px 16px rgba(106, 90, 224, 0.35);
            object-fit: contain;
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

        .card-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #F3F0FF, #E6E9FF);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            color: #6A5AE0;
            margin: 0 auto 1.25rem;
        }

        .auth-card h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #111;
            margin-bottom: 0.4rem;
        }

        .auth-card .subtitle {
            font-size: 0.88rem;
            color: #6b7280;
            margin-bottom: 2rem;
            line-height: 1.5;
        }

        .alert-msg {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: flex-start;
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

        .alert-msg i {
            margin-top: 2px;
            flex-shrink: 0;
        }

        /* OTP input */
        .code-input-wrap {
            display: flex;
            justify-content: center;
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

        /* Password fields */
        .field-group {
            margin-bottom: 1.25rem;
            text-align: left;
        }

        .field-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap .icon-left {
            position: absolute;
            left: 0.875rem;
            color: #9ca3af;
            font-size: 0.95rem;
            pointer-events: none;
        }

        .input-wrap input {
            width: 100%;
            padding: 0.7rem 2.75rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            color: #111;
            background: #fafafa;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }

        .input-wrap input::placeholder {
            color: #9ca3af;
        }

        .input-wrap input:focus {
            border-color: #6A5AE0;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
        }

        .input-wrap .toggle-pw {
            position: absolute;
            right: 0.875rem;
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            font-size: 0.95rem;
            padding: 0;
            transition: color 0.2s;
        }

        .input-wrap .toggle-pw:hover {
            color: #374151;
        }

        .field-hint {
            font-size: 0.78rem;
            color: #6b7280;
            margin-top: 0.35rem;
        }

        .btn-primary {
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
            margin-top: 0.5rem;
        }

        .btn-primary:hover {
            opacity: 0.88;
        }

        .btn-primary:active {
            transform: scale(0.98);
        }

        /* Progress steps */
        .progress-steps {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }

        .step-dot {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .step-dot.active {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: #fff;
        }

        .step-dot.done {
            background: #d1fae5;
            color: #059669;
        }

        .step-dot.inactive {
            background: #f3f4f6;
            color: #9ca3af;
        }

        .step-line {
            flex: 1;
            max-width: 40px;
            height: 2px;
            background: #e5e7eb;
            border-radius: 2px;
        }

        .step-line.done {
            background: linear-gradient(90deg, #6A5AE0, #4F8CFF);
        }

        .back-row {
            text-align: center;
            margin-top: 1.75rem;
            font-size: 0.875rem;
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

    <img src="../../assets/images/logo.png" alt="VB Explorer Logo" class="vb-badge">

    <div class="auth-card">

        <!-- Progress indicator -->
        <div class="progress-steps">
            <div class="step-dot <?= $step === 'verify' ? 'active' : 'done' ?>">
                <?= $step === 'verify' ? '1' : '<i class="fas fa-check" style="font-size:.65rem"></i>' ?>
            </div>
            <div class="step-line <?= $step === 'reset' ? 'done' : '' ?>"></div>
            <div class="step-dot <?= $step === 'reset' ? 'active' : 'inactive' ?>">2</div>
        </div>

        <?php if ($step === 'verify'): ?>
            <div class="card-icon"><i class="fas fa-shield-alt"></i></div>
            <h1>Enter Reset Code</h1>
            <p class="subtitle">We sent a 6-digit code to <strong>
                    <?= htmlspecialchars($_SESSION['pw_reset_email'] ?? '') ?>
                </strong></p>

            <?php if (!empty($message)): ?>
                <div class="alert-msg <?= $messageType ?>">
                    <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                    <span>
                        <?= htmlspecialchars($message) ?>
                    </span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="code-input-wrap" style="margin-bottom:1.5rem;">
                    <input type="text" name="code" maxlength="6" pattern="\d{6}" placeholder="000000" autocomplete="off"
                        required autofocus>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-arrow-right"></i> Verify Code
                </button>
            </form>

            <?php if ($expired): ?>
                <a href="forgot_password.php" class="btn-outline" style="margin-top:1rem; text-decoration:none;">
                    <i class="fas fa-redo"></i> Request New Code
                </a>
            <?php endif; ?>

        <?php elseif ($step === 'reset'): ?>
            <div class="card-icon"><i class="fas fa-lock-open"></i></div>
            <h1>New Password</h1>
            <p class="subtitle">Choose a strong new password for your account.</p>

            <?php if (!empty($message)): ?>
                <div class="alert-msg <?= $messageType ?>">
                    <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                    <span>
                        <?= htmlspecialchars($message) ?>
                    </span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="resetForm">
                <div class="field-group">
                    <label for="new_password">New Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock icon-left"></i>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password"
                            required minlength="8" autocomplete="new-password">
                        <button type="button" class="toggle-pw" id="togglePw1">
                            <i class="fas fa-eye" id="icon1"></i>
                        </button>
                    </div>
                    <div class="field-hint">At least 8 characters, with uppercase, lowercase & number</div>
                </div>

                <div class="field-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-shield-alt icon-left"></i>
                        <input type="password" id="confirm_password" name="confirm_password"
                            placeholder="Confirm new password" required minlength="8" autocomplete="new-password">
                        <button type="button" class="toggle-pw" id="togglePw2">
                            <i class="fas fa-eye" id="icon2"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary">
                    <i class="fas fa-check-circle"></i> Reset Password
                </button>
            </form>
        <?php endif; ?>

        <div class="back-row">
            <a href="forgot_password.php"><i class="fas fa-arrow-left"></i> Back</a>
            &nbsp;·&nbsp;
            <a href="login.php">Login</a>
        </div>
    </div>

    <footer>© <?= date('Y') ?> VB Explorer Academic · Password Recovery</footer>

    <script src="../../assets/js/app-alert.js"></script>
    <script>
        // Toggle password visibility helpers
        function togglePw(btnId, inputId, iconId) {
            document.getElementById(btnId).addEventListener('click', function () {
                const input = document.getElementById(inputId);
                const icon = document.getElementById(iconId);
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.replace('fa-eye-slash', 'fa-eye');
                }
            });
        }
        if (document.getElementById('togglePw1')) togglePw('togglePw1', 'new_password', 'icon1');
        if (document.getElementById('togglePw2')) togglePw('togglePw2', 'confirm_password', 'icon2');

        // Client-side password match check
        const form = document.getElementById('resetForm');
        if (form) {
            form.addEventListener('submit', function (e) {
                const pw = document.getElementById('new_password').value;
                const cpw = document.getElementById('confirm_password').value;
                if (pw.length < 8) {
                    e.preventDefault();
                    document.getElementById('new_password').style.borderColor = '#ef4444';
                    showAppAlert('Password must be at least 8 characters long.');
                } else if (!/[A-Z]/.test(pw)) {
                    e.preventDefault();
                    document.getElementById('new_password').style.borderColor = '#ef4444';
                    showAppAlert('Password must contain at least one uppercase letter.');
                } else if (!/[a-z]/.test(pw)) {
                    e.preventDefault();
                    document.getElementById('new_password').style.borderColor = '#ef4444';
                    showAppAlert('Password must contain at least one lowercase letter.');
                } else if (!/[0-9]/.test(pw)) {
                    e.preventDefault();
                    document.getElementById('new_password').style.borderColor = '#ef4444';
                    showAppAlert('Password must contain at least one number.');
                } else if (pw !== cpw) {
                    e.preventDefault();
                    document.getElementById('confirm_password').style.borderColor = '#ef4444';
                    showAppAlert('Passwords do not match.');
                }
            });
        }
    </script>
</body>

</html>
