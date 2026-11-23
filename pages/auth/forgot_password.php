<?php
include __DIR__ . '/../../config/db.php';
session_start();

$message = '';
$messageType = 'success';
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } else {
        // Check if email exists in users table
        $stmt = $conn->prepare("SELECT id, fullname FROM users WHERE email = ?");
        if (!$stmt) {
            $message = 'Database error: ' . $conn->error;
            $messageType = 'error';
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 0) {
                // Generic message to prevent email enumeration
                $message = 'If that email is registered, a reset code has been sent.';
                $messageType = 'success';
                $submitted = true;
            } else {
                $stmt->bind_result($userId, $fullname);
                $stmt->fetch();
                $stmt->close();

                // Generate 6-digit reset code
                $code = strval(rand(100000, 999999));

                $_SESSION['pw_reset_email'] = $email;
                $_SESSION['pw_reset_code'] = $code;
                $_SESSION['pw_reset_expires'] = time() + 300; // 5 minutes
                $_SESSION['pw_reset_user_id'] = $userId;

                require_once __DIR__ . '/../../lib/email_helper.php';
                $result = send_password_reset_email($email, $fullname, $code);

                if ($result === true) {
                    $message = 'A password reset code has been sent to <strong>' . htmlspecialchars($email) . '</strong>. It expires in 5 minutes.';
                    $messageType = 'success';
                    $submitted = true;
                } else {
                    $message = 'Failed to send reset email: ' . htmlspecialchars($result);
                    $messageType = 'error';
                    // Clear session on failure
                    unset(
                        $_SESSION['pw_reset_email'],
                        $_SESSION['pw_reset_code'],
                        $_SESSION['pw_reset_expires'],
                        $_SESSION['pw_reset_user_id']
                    );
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
    <title>Forgot Password – VB Explorer</title>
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
            text-align: center;
            margin-bottom: 0.4rem;
        }

        .auth-card .subtitle {
            font-size: 0.88rem;
            color: #6b7280;
            text-align: center;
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

        .field-group {
            margin-bottom: 1.25rem;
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
        }

        .btn-primary:hover {
            opacity: 0.88;
        }

        .btn-primary:active {
            transform: scale(0.98);
        }

        .btn-outline {
            width: 100%;
            padding: 0.8rem;
            background: transparent;
            color: #6A5AE0;
            border: 1.5px solid #E6E9FF;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: background 0.2s, border-color 0.2s;
            text-decoration: none;
            margin-top: 0.75rem;
        }

        .btn-outline:hover {
            background: #F3F0FF;
            border-color: #6A5AE0;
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

        .steps-hint {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            background: #fafafa;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.8rem;
            color: #6b7280;
            margin-bottom: 1.5rem;
        }

        .steps-hint i {
            color: #6A5AE0;
            flex-shrink: 0;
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
        <div class="card-icon"><i class="fas fa-key"></i></div>
        <h1>Forgot Password</h1>
        <p class="subtitle">Enter your registered email address and we'll send you a 6-digit reset code.</p>

        <?php if (!empty($message)): ?>
            <div class="alert-msg <?= $messageType ?>">
                <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                <span>
                    <?= $message ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if ($submitted): ?>
            <a href="reset_password.php" class="btn-primary" style="text-decoration:none;">
                <i class="fas fa-shield-alt"></i> Enter Reset Code
            </a>
            <a href="forgot_password.php" class="btn-outline">
                <i class="fas fa-redo"></i> Resend Code
            </a>
        <?php else: ?>
            <div class="steps-hint">
                <i class="fas fa-info-circle"></i>
                <span>You'll receive a 6-digit code. It expires in 5 minutes.</span>
            </div>

            <form method="POST" action="">
                <div class="field-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrap">
                        <i class="fas fa-envelope icon-left"></i>
                        <input type="email" id="email" name="email" placeholder="Enter your registered email" required
                            autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-paper-plane"></i> Send Reset Code
                </button>
            </form>
        <?php endif; ?>

        <div class="back-row">
            <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
        </div>
    </div>

    <footer>© <?= date('Y') ?> VB Explorer Academic · Password Recovery</footer>

</body>

</html>
