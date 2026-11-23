<?php
include __DIR__ . '/../../config/db.php';
session_start();

$error = '';
$max_attempts = 3;
$lockout_duration = 300; // 5 minutes = 300 seconds

if (!isset($_SESSION['failed_login_attempts'])) {
    $_SESSION['failed_login_attempts'] = 0;
}
if (!isset($_SESSION['login_lockout_until'])) {
    $_SESSION['login_lockout_until'] = 0;
}

$is_locked = false;
$time_remaining = 0;

if ($_SESSION['login_lockout_until'] > time()) {
    $is_locked = true;
    $time_remaining = $_SESSION['login_lockout_until'] - time();
    $error = "Too many failed login attempts. Please wait for the 5-minute cooldown timer to expire.";
} else {
    // Reset attempts if lockout duration has passed
    if ($_SESSION['login_lockout_until'] > 0 && $_SESSION['login_lockout_until'] <= time()) {
        $_SESSION['failed_login_attempts'] = 0;
        $_SESSION['login_lockout_until'] = 0;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($is_locked) {
        $error = "Too many failed login attempts. Please wait for the 5-minute cooldown timer to expire.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Successful login: reset failed attempts counter & lockout
                $_SESSION['failed_login_attempts'] = 0;
                $_SESSION['login_lockout_until'] = 0;

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['fullname'] = $user['fullname'];
                header("Location: ../../dashboard.php");
                exit();
            } else {
                $_SESSION['failed_login_attempts']++;
            }
        } else {
            $_SESSION['failed_login_attempts']++;
        }

        if ($_SESSION['failed_login_attempts'] >= $max_attempts) {
            $_SESSION['login_lockout_until'] = time() + $lockout_duration;
            $is_locked = true;
            $time_remaining = $lockout_duration;
            $error = "Too many wrong password attempts (3/3). Your login is temporarily locked for 5 minutes.";
        } else {
            $remaining = $max_attempts - $_SESSION['failed_login_attempts'];
            $error = "Invalid username/email or password. ($remaining " . ($remaining === 1 ? "attempt" : "attempts") . " remaining before 5-min lockout)";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - VB Explorer</title>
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
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #EEEAFF 0%, #F3F0FF 40%, #FAFAFF 100%);
            padding: 2rem 1rem;
        }

        /* ── Split Card Container ── */
        .login-container {
            background: #ffffff;
            border-radius: 24px;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 34% 1fr;
            box-shadow: 0 20px 60px rgba(106, 90, 224, 0.12);
            overflow: hidden;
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
        }

        /* ── Right Form Panel ── */
        .form-panel {
            padding: 1.5rem 2rem 1.25rem;
            display: flex;
            flex-direction: column;
            background: #ffffff;
            border-radius: 0 24px 24px 0;
        }

        #loginForm {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }

        .form-header {
            margin-bottom: 1.75rem;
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

        /* ── Alerts ── */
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

        /* ── Form Fields ── */
        .field-group {
            margin-bottom: 1.75rem;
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

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.6rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.88rem;
            font-family: 'Inter', sans-serif;
            color: #111;
            background: #f9fafb;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
            outline: none;
        }

        .input-wrap .icon-left {
            position: absolute;
            left: 0.9rem;
            color: #9ca3af;
            font-size: 0.9rem;
            pointer-events: none;
        }

        .input-wrap input::placeholder {
            color: #9ca3af;
        }

        .input-wrap input:focus {
            border-color: #6A5AE0;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(106, 90, 224, 0.1);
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

        /* ── Remember & Forgot row ── */
        .row-remember {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2.5rem;
            font-size: 0.85rem;
        }

        .row-remember label {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            color: #4b5563;
            cursor: pointer;
            font-weight: 500;
        }

        .row-remember input[type="checkbox"] {
            accent-color: #6A5AE0;
            width: 15px;
            height: 15px;
            border-radius: 4px;
        }

        .row-remember a {
            color: #6A5AE0;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .row-remember a:hover {
            text-decoration: underline;
        }

        /* ── Submit Button ── */
        .btn-submit-wrap {
            display: flex;
            justify-content: center;
            margin-top: 1.5rem;
        }

        .btn-login {
            width: 100%;
            max-width: 220px;
            padding: 0.65rem;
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

        .btn-login:hover {
            opacity: 0.92;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(106, 90, 224, 0.38);
        }

        .btn-login:active {
            transform: scale(0.98);
        }

        .mobile-register-link {
            display: none;
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.88rem;
            color: #6b7280;
        }

        .mobile-register-link a {
            color: #6A5AE0;
            font-weight: 700;
            text-decoration: none;
        }

        /* ── Responsive Breakdown ── */
        @media (max-width: 860px) {
            .login-container {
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
                padding: 2.25rem 1.75rem;
            }

            .mobile-register-link {
                display: block;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <!-- Left Hero Panel -->
        <div class="hero-panel">
            <div class="brand-top">
                <img src="../../assets/images/logo.png" alt="VB Explorer Logo" class="brand-logo">
            </div>

            <div class="hero-content">
                <h1>Welcome Back!</h1>
                <p>To keep connected with us please login with your personal info</p>
                <a href="register.php" class="btn-hero-outline">SIGN UP</a>
            </div>

            <div class="hero-footer">
                © <?= date('Y') ?> VB Explorer E-Learning
            </div>
        </div>

        <!-- Right Form Panel -->
        <div class="form-panel">
            <div class="form-header">
                <h1 class="form-title">Sign In</h1>
                <p class="form-subtitle">Enter your credentials to access your portal</p>
            </div>

            <?php if ($is_locked): ?>
                <div class="alert-msg error" id="lockoutBadge">
                    <i class="fas fa-user-lock"></i>
                    <span id="lockoutTimerText">Locked out: Try again in <?= sprintf('%02d:%02d', floor($time_remaining / 60), $time_remaining % 60) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error && !$is_locked): ?>
                <div class="alert-msg error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['register_success'])): ?>
                <div class="alert-msg success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($_SESSION['register_success']) ?></span>
                </div>
                <?php unset($_SESSION['register_success']); ?>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">

                <!-- Username or Email -->
                <div class="field-group">
                    <div class="field-label"><i class="fas fa-user"></i> Username or Email</div>
                    <div class="input-wrap">
                        <i class="fas fa-envelope icon-left"></i>
                        <input type="text" id="username" name="username" placeholder="Enter username or email" required
                            autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" <?= $is_locked ? 'disabled' : '' ?>>
                    </div>
                </div>

                <!-- Password -->
                <div class="field-group">
                    <div class="field-label"><i class="fas fa-lock"></i> Password</div>
                    <div class="input-wrap">
                        <i class="fas fa-lock icon-left"></i>
                        <input type="password" id="password" name="password" placeholder="Enter password" required
                            autocomplete="current-password" <?= $is_locked ? 'disabled' : '' ?>>
                        <button type="button" class="toggle-pw" id="togglePassword"
                            aria-label="Toggle password visibility" <?= $is_locked ? 'disabled' : '' ?>>
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember me + Forgot Password -->
                <div class="row-remember">
                    <label>
                        <input type="checkbox" name="remember" <?= $is_locked ? 'disabled' : '' ?>> Remember me
                    </label>
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>

                <div class="btn-submit-wrap">
                    <button type="submit" class="btn-login" id="btnLoginSubmit" <?= $is_locked ? 'disabled' : '' ?>>
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </button>
                </div>

                <div class="mobile-register-link">
                    Don't have an account? <a href="register.php">Sign Up</a>
                </div>
            </form>
        </div>

    </div>

    <script>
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

        // 5-Minute Lockout Countdown Timer
        let lockoutSeconds = <?= (int)$time_remaining ?>;
        if (lockoutSeconds > 0) {
            const timerText = document.getElementById('lockoutTimerText');
            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');
            const btnLogin = document.getElementById('btnLoginSubmit');
            const lockoutBadge = document.getElementById('lockoutBadge');

            const timerInterval = setInterval(() => {
                lockoutSeconds--;
                if (lockoutSeconds <= 0) {
                    clearInterval(timerInterval);
                    if (timerText) timerText.textContent = "Cooldown expired. You can now try signing in again.";
                    if (lockoutBadge) {
                        lockoutBadge.style.background = '#F3F0FF';
                        lockoutBadge.style.color = '#6A5AE0';
                        lockoutBadge.style.border = '1px solid #E6E9FF';
                    }
                    if (usernameInput) usernameInput.disabled = false;
                    if (passwordInput) passwordInput.disabled = false;
                    if (btnLogin) btnLogin.disabled = false;
                } else {
                    const mins = Math.floor(lockoutSeconds / 60);
                    const secs = lockoutSeconds % 60;
                    if (timerText) {
                        timerText.textContent = `Locked out: Try again in ${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                    }
                }
            }, 1000);
        }
    </script>
</body>

</html>
