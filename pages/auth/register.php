<?php
include __DIR__ . '/../../config/db.php';
session_start();

$message = "";
$messageType = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname']);
    $student_number = trim($_POST['student_number']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'] ?? '';
    $grade_section = $_POST['grade_section'];

    if (empty($fullname) || empty($student_number) || empty($email) || empty($username) || empty($password) || empty($confirm_password) || empty($grade_section)) {
        $message = "All fields are required.";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
        $messageType = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "error";
    } else {
        // Check if username is taken
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $message = "Username already taken. Please choose another.";
            $messageType = "error";
            $stmt->close();
        } else {
            $stmt->close();
            // Check if email is registered
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $message = "Email already registered. Please login or use another email.";
                $messageType = "error";
                $stmt->close();
            } else {
                $stmt->close();
                
                // Generate 6-digit verification code
                $code = strval(rand(100000, 999999));
                
                $_SESSION['pending_register'] = [
                    'fullname' => $fullname,
                    'student_number' => $student_number,
                    'email' => $email,
                    'username' => $username,
                    'password' => $password,
                    'grade_section' => $grade_section
                ];
                $_SESSION['verification_code'] = $code;
                $_SESSION['verification_expires'] = time() + 600; // 10 minutes
                
                require_once __DIR__ . '/../../lib/email_helper.php';
                if (send_verification_email($email, $code)) {
                    header("Location: verify.php");
                    exit();
                } else {
                    $message = "Failed to send verification email. Please check your configuration.";
                    $messageType = "error";
                }
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - VB Explorer</title>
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
            padding: 2.5rem 1rem;
        }

        /* ── Branding above card ── */
        .brand-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .vb-badge {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -1px;
            margin-bottom: 0.75rem;
            box-shadow: 0 4px 16px rgba(106, 90, 224, 0.35);
        }

        .brand-header h2 {
            font-size: 1.9rem;
            font-weight: 700;
            color: #6A5AE0;
            line-height: 1;
            margin-bottom: 0.3rem;
        }

        .brand-header span {
            font-size: 0.75rem;
            letter-spacing: 0.15em;
            color: #6b7280;
            font-weight: 500;
            text-transform: uppercase;
        }

        /* ── Card ── */
        .auth-card {
            background: #fff;
            border-radius: 20px;
            padding: 2.25rem 2.25rem;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.08);
        }

        .auth-card .card-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #111;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1.6rem;
        }

        .auth-card .card-title i {
            color: #6A5AE0;
            font-size: 1.2rem;
        }

        /* ── Alerts ── */
        .alert-msg {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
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

        .alert-msg a {
            color: inherit;
            font-weight: 600;
        }

        /* ── Field ── */
        .field-group {
            margin-bottom: 1.1rem;
        }

        .field-label {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.45rem;
        }

        .field-label i {
            color: #4b5563;
            font-size: 0.85rem;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap input,
        .input-wrap select {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            color: #111;
            background: #fafafa;
            transition: border-color 0.2s, box-shadow 0.2s;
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
            background: #fff;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
        }

        /* select arrow */
        .select-wrap {
            position: relative;
        }

        .select-wrap select {
            padding-right: 2.5rem;
        }

        .select-wrap .select-arrow {
            position: absolute;
            right: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            pointer-events: none;
            font-size: 0.85rem;
        }

        /* toggle password */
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

        /* ── Button ── */
        .btn-register {
            width: 100%;
            padding: 0.85rem;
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
            margin-top: 0.5rem;
            transition: opacity 0.2s, transform 0.15s;
        }

        .btn-register:hover {
            opacity: 0.88;
        }

        .btn-register:active {
            transform: scale(0.98);
        }

        /* ── Login link ── */
        .login-row {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.88rem;
            color: #6b7280;
        }

        .login-row a {
            color: #6A5AE0;
            font-weight: 600;
            text-decoration: none;
        }

        .login-row a:hover {
            text-decoration: underline;
        }

        /* ── Footer ── */
        footer {
            margin-top: 2rem;
            font-size: 0.78rem;
            color: #9ca3af;
            text-align: center;
            max-width: 360px;
            line-height: 1.6;
        }
    </style>
</head>

<body>

    <!-- Brand header -->
    <div class="brand-header">
        <img src="../../assets/logo.svg" alt="VB Explorer Logo" class="vb-badge" style="object-fit: contain; background: transparent; box-shadow: none; border-radius: 16px;">
        <h2>VB Explorer</h2>
        <span>E-Learning Platform</span>
    </div>

    <div class="auth-card">
        <div class="card-title">
            <i class="fas fa-user-plus"></i> Student Registration
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-msg <?= $messageType ?>">
                <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                <span><?= $message ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="registerForm" novalidate>

            <!-- Full Name -->
            <div class="field-group">
                <div class="field-label"><i class="fas fa-user"></i> Full Name</div>
                <div class="input-wrap">
                    <input type="text" name="fullname" id="fullname" placeholder="Enter your full name" required
                        pattern="[A-Za-z\s]+" title="Letters and spaces only">
                </div>
            </div>

            <!-- Student Number -->
            <div class="field-group">
                <div class="field-label"><i class="fas fa-id-badge"></i> Student Number</div>
                <div class="input-wrap">
                    <input type="text" name="student_number" id="student_number" placeholder="Enter your student number"
                        required>
                </div>
            </div>

            <!-- Email Address -->
            <div class="field-group">
                <div class="field-label"><i class="fas fa-envelope"></i> Email Address</div>
                <div class="input-wrap">
                    <input type="email" name="email" id="email" placeholder="Enter your email address" required
                        autocomplete="email">
                </div>
            </div>

            <!-- Username -->
            <div class="field-group">
                <div class="field-label"><i class="fas fa-at"></i> Username</div>
                <div class="input-wrap">
                    <input type="text" name="username" id="username" placeholder="Choose a username" required
                        pattern="[A-Za-z0-9_]+" title="Letters, numbers, and underscores only" autocomplete="username">
                </div>
            </div>

            <!-- Password -->
            <div class="field-group">
                <div class="field-label"><i class="fas fa-lock"></i> Password</div>
                <div class="input-wrap">
                    <input type="password" name="password" id="password" placeholder="Enter your password" required
                        minlength="8" autocomplete="new-password">
                    <button type="button" class="toggle-pw" id="togglePassword" aria-label="Toggle password">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
                <div class="field-hint">Password must be at least 8 characters long</div>
            </div>

            <!-- Confirm Password -->
            <div class="field-group">
                <div class="field-label"><i class="fas fa-shield-alt"></i> Confirm Password</div>
                <div class="input-wrap">
                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password" required
                        minlength="8" autocomplete="new-password">
                    <button type="button" class="toggle-pw" id="toggleConfirmPassword" aria-label="Toggle confirm password">
                        <i class="fas fa-eye" id="toggleConfirmIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Section -->
            <div class="field-group">
                <div class="field-label"><i class="fas fa-users"></i> Section</div>
                <div class="input-wrap select-wrap">
                    <select name="grade_section" id="grade_section" required>
                        <option value="">-- Select Section --</option>
                        <?php
                        $resSec = $conn->query("SELECT name FROM sections ORDER BY name");
                        if ($resSec) {
                            while ($sRow = $resSec->fetch_assoc()) {
                                echo '<option value="' . htmlspecialchars($sRow['name']) . '">' . htmlspecialchars($sRow['name']) . '</option>';
                            }
                        }
                        ?>
                    </select>
                    <i class="fas fa-chevron-down select-arrow"></i>
                </div>
            </div>

            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="login-row">
            <a href="login.php">
                <i class="fas fa-sign-in-alt"></i> Already have an account? Login here
            </a>
        </div>
    </div>

    <footer>© 2024 VB Explorer Academic Ecosystem. Powered by modern development practices.</footer>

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
            const fields = this.querySelectorAll('[required]');
            let valid = true;
            fields.forEach(f => {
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
            if (password.value !== confirmPassword.value) {
                password.style.borderColor = '#ef4444';
                confirmPassword.style.borderColor = '#ef4444';
                alert('Passwords do not match.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    </script>
</body>

</html>