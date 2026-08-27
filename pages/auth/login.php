<?php
include __DIR__ . '/../../config/db.php';
session_start();

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['fullname'] = $user['fullname'];
            header("Location: ../../dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password";
        }
    } else {
        $error = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - VB Explorer</title>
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

        /* ── VB Badge ── */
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

        /* ── Card ── */
        .auth-card {
            background: #fff;
            border-radius: 20px;
            padding: 2.5rem 2.25rem;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.08);
        }

        .auth-card h1 {
            font-size: 1.65rem;
            font-weight: 700;
            color: #111;
            text-align: center;
            margin-bottom: 0.4rem;
        }

        .auth-card .subtitle {
            font-size: 0.9rem;
            color: #6b7280;
            text-align: center;
            margin-bottom: 2rem;
        }

        /* ── Error alert ── */
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* ── Form fields ── */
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

        .input-wrap input::placeholder { color: #9ca3af; }

        .input-wrap input:focus {
            border-color: #6A5AE0;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(106,90,224,0.12);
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

        .input-wrap .toggle-pw:hover { color: #374151; }

        /* ── Remember / Forgot row ── */
        .row-remember {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
        }

        .row-remember label {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            color: #374151;
            cursor: pointer;
        }

        .row-remember input[type="checkbox"] {
            accent-color: #6A5AE0;
            width: 14px;
            height: 14px;
        }

        .row-remember a {
            color: #6A5AE0;
            text-decoration: none;
            font-weight: 500;
        }

        .row-remember a:hover { text-decoration: underline; }

        /* ── Button ── */
        .btn-login {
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

        .btn-login:hover { opacity: 0.88; }
        .btn-login:active { transform: scale(0.98); }

        /* ── Register link ── */
        .register-row {
            text-align: center;
            margin-top: 1.75rem;
            font-size: 0.9rem;
            color: #6b7280;
        }

        .register-row a {
            color: #6A5AE0;
            font-weight: 700;
            text-decoration: none;
        }

        .register-row a:hover { text-decoration: underline; }

        /* ── Divider ── */
        .card-divider {
            border: none;
            border-top: 1px solid #f3f4f6;
            margin: 1.5rem 0;
        }

        /* ── Footer ── */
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
        <h1>Welcome Back</h1>
        <p class="subtitle">Login to continue to VB Explorer</p>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php 
        if (isset($_SESSION['register_success'])) {
            echo '<div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; border-radius:10px; padding:0.75rem 1rem; font-size:0.875rem; margin-bottom:1.25rem; display:flex; align-items:center; gap:0.5rem;"><i class="fas fa-check-circle"></i><span>' . htmlspecialchars($_SESSION['register_success']) . '</span></div>';
            unset($_SESSION['register_success']);
        }
        ?>

        <form method="POST" action="" id="loginForm">
            <!-- Username -->
            <div class="field-group">
                <label for="username">Username</label>
                <div class="input-wrap">
                    <i class="fas fa-user icon-left"></i>
                    <input type="text" id="username" name="username"
                           placeholder="Enter your username" required autocomplete="username">
                </div>
            </div>

            <!-- Password -->
            <div class="field-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock icon-left"></i>
                    <input type="password" id="password" name="password"
                           placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="toggle-pw" id="togglePassword" aria-label="Toggle password visibility">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Remember me + Forgot -->
            <div class="row-remember">
                <label>
                    <input type="checkbox" name="remember"> Remember me
                </label>
                <a href="#">Forgot Password?</a>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>

        <hr class="card-divider">

        <div class="register-row">
            Don't have an account? <a href="register.php">Register now</a>
        </div>
    </div>

    <footer>© 2024 VB Explorer Academic &bull; Built for Developers</footer>

    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon  = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>
</body>
</html>
