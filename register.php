<?php
include 'db.php'; // Make sure this connects to your database
session_start();

$message = ""; // Initialize message variable

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = $_POST['fullname'];
    $student_number = $_POST['student_number'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $grade_section = $_POST['grade_section'];

    // Check for empty values (optional)
    if (empty($fullname) || empty($student_number) || empty($username) || empty($password) || empty($grade_section)) {
        $message = "All fields are required.";
    } else {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $message = "Username already taken.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert into users table
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname, student_number, grade_section)
                                    VALUES (?, ?, 'student', ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $hashed_password, $fullname, $student_number, $grade_section);

            if ($stmt->execute()) {
                $message = "Student account created successfully. <a href='login.php'>Login here</a>";
            } else {
                $message = "Error: " . $stmt->error;
            }
        }
    }

    $stmt->close();
    $conn->close();
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a73e8;
            --background-color: #f5f5f5;
            --text-color: #202124;
            --secondary-text: #5f6368;
        }
        body {
            background: var(--background-color);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 2rem 0;
            font-family: 'Google Sans', Roboto, Arial, sans-serif;
        }
        .registration-card {
            background: white;
            border-radius: 8px;
            padding: 32px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            margin: 1rem auto;
            max-width: 500px;
        }
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--text-color);
            font-size: 14px;
        }
        .registration-title {
            color: var(--text-color);
            margin-bottom: 24px;
            text-align: center;
            font-size: 24px;
            font-weight: 500;
        }
        .alert {
            border-radius: 10px;
            margin-bottom: 1.5rem;
            padding: 1rem;
        }
        .form-control, .form-select {
            border-radius: 4px;
            padding: 8px 12px;
            border: 1px solid #dadce0;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 1px var(--primary-color);
            outline: none;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 12px;
            font-weight: 500;
            border-radius: 4px;
            transition: background 0.2s;
            font-size: 14px;
        }
        .btn-primary:hover {
            background-color: #1557b0;
        }
        .login-link {
            color: var(--primary-color);
            transition: all 0.2s ease;
            font-size: 14px;
            text-decoration: none;
        }
        .login-link:hover {
            color: #1557b0;
            text-decoration: none;
        }
        @media (max-width: 576px) {
            body {
                padding: 1rem;
            }
            .registration-card {
                padding: 1.5rem;
                margin: 0;
            }
            .registration-title {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="registration-card">
                    <h2 class="registration-title">
                        <i class="fas fa-user-plus"></i> Student Registration
                    </h2>
                    
                    <?php if (!empty($message)): ?>
                        <div class="alert <?= strpos($message, 'Error') !== false ? 'alert-danger' : 'alert-success' ?>">
                            <?= $message ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user"></i> Full Name
                            </label>
                            <input type="text" name="fullname" class="form-control" 
                                   placeholder="Enter your full name" required
                                   pattern="[A-Za-z\s]+" 
                                   title="Please enter a valid name (letters and spaces only)">
                            <div class="invalid-feedback">Please enter your full name (letters and spaces only)</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-id-card"></i> Student Number
                            </label>
                            <input type="text" name="student_number" class="form-control" 
                                   placeholder="Enter your student number" required
                                   pattern="[0-9]+" 
                                   title="Please enter a valid student number (numbers only)">
                            <div class="invalid-feedback">Please enter a valid student number</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user-circle"></i> Username
                            </label>
                            <input type="text" name="username" class="form-control" 
                                   placeholder="Choose a username" required
                                   pattern="[A-Za-z0-9_]+" 
                                   title="Username can only contain letters, numbers, and underscores">
                            <div class="invalid-feedback">Please choose a valid username (letters, numbers, underscores only)</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-lock"></i> Password
                            </label>
                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control" 
                                       placeholder="Enter your password" required
                                       minlength="8">
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Password must be at least 8 characters long</div>
                            <div class="invalid-feedback">Please enter a valid password</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-users"></i> Section
                            </label>
                            <select name="grade_section" class="form-select" required>
                                <option value="">-- Select Section --</option>
                                <option value="Luna">Luna</option>
                                <option value="Rizal">Rizal</option>
                                <option value="Mabini">Mabini</option>
                                <option value="Palma">Palma</option>
                                <option value="Bonifacio">Bonifacio</option>
                            </select>
                            <div class="invalid-feedback">Please select your section</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>

                        <div class="text-center">
                            <a href="login.php" class="login-link">
                                <i class="fas fa-sign-in-alt"></i> Already have an account? Login here
                            </a>
                        </div>
                    </form>
                    
                    <script>
                        // Password visibility toggle
                        document.getElementById('togglePassword').addEventListener('click', function() {
                            const passwordInput = document.getElementById('password');
                            const icon = this.querySelector('i');
                            
                            if (passwordInput.type === 'password') {
                                passwordInput.type = 'text';
                                icon.classList.remove('fa-eye');
                                icon.classList.add('fa-eye-slash');
                            } else {
                                passwordInput.type = 'password';
                                icon.classList.remove('fa-eye-slash');
                                icon.classList.add('fa-eye');
                            }
                        });
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function() {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
</body>
</html>
