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
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .registration-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin: 2rem auto;
        }
        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        .registration-title {
            color: #0d6efd;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .alert {
            border-radius: 8px;
            margin-bottom: 1rem;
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
                            <label class="form-label">Full Name</label>
                            <input type="text" name="fullname" class="form-control" required>
                            <div class="invalid-feedback">Please enter your full name</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Student Number</label>
                            <input type="text" name="student_number" class="form-control" required>
                            <div class="invalid-feedback">Please enter your student number</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                            <div class="invalid-feedback">Please choose a username</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                            <div class="invalid-feedback">Please enter a password</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">  Section</label>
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

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-user-plus"></i> Register
                        </button>

                        <div class="text-center mt-3">
                            <a href="login.php" class="text-decoration-none">
                                Already have an account? Login here
                            </a>
                        </div>
                    </form>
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
