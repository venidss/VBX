<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: " . BASE_URL . "pages/admin/dashboard.php");
    exit();
}

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: " . BASE_URL . "pages/admin/dashboard.php");
    exit();
}

$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
unset($_SESSION['message']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - <?= htmlspecialchars($user['fullname']) ?></title>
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
            background-color: var(--background-color);
            padding-top: 2rem;
            padding-bottom: 2rem;
            font-family: 'Google Sans', Roboto, Arial, sans-serif;
        }

        .edit-card {
            background: white;
            border-radius: 8px;
            padding: 32px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .card-title {
            color: var(--text-color);
            margin-bottom: 24px;
            font-size: 24px;
            font-weight: 500;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-color);
            font-size: 14px;
        }

        .form-control,
        .form-select {
            border-radius: 4px;
            padding: 8px 12px;
            border: 1px solid #dadce0;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 1px var(--primary-color);
            outline: none;
        }

        .btn-toolbar {
            margin-top: 24px;
            gap: 12px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 8px 16px;
            font-weight: 500;
            font-size: 14px;
        }

        .btn-primary:hover {
            background-color: #1557b0;
        }

        .btn-secondary {
            background-color: transparent;
            border: 1px solid #dadce0;
            color: var(--text-color);
            padding: 8px 16px;
            font-weight: 500;
            font-size: 14px;
        }

        .btn-secondary:hover {
            background-color: rgba(0, 0, 0, 0.05);
            border-color: #dadce0;
            color: var(--text-color);
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="edit-card">
                    <h2 class="card-title">
                        <i class="fas fa-user-edit"></i> Edit User Information
                    </h2>

                    <?php if (!empty($message)): ?>
                        <div
                            class="alert <?= strpos($message, 'Error') !== false ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show">
                            <?= $message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>pages/admin/update_user.php" method="POST" class="needs-validation"
                        novalidate>
                        <input type="hidden" name="id" value="<?= $user['id'] ?>">
                        <input type="hidden" name="role" value="<?= $user['role'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="fullname" class="form-control"
                                value="<?= htmlspecialchars($user['fullname']) ?>" required>
                            <div class="invalid-feedback">Please enter full name</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control"
                                value="<?= htmlspecialchars($user['username']) ?>" required>
                            <div class="invalid-feedback">Please enter username</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">New Password <small class="text-muted">(leave blank to keep
                                    current)</small></label>
                            <input type="password" name="password" class="form-control">
                        </div>

                        <?php if ($user['role'] === 'student'): ?>
                            <div class="mb-3">
                                <label class="form-label">Student Number</label>
                                <input type="text" name="student_number" class="form-control"
                                    value="<?= htmlspecialchars($user['student_number']) ?>" required>
                                <div class="invalid-feedback">Please enter student number</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Section</label>
                                <select name="grade_section" class="form-select" required>
                                    <?php
                                    $sections = ['Luna', 'Rizal', 'Mabini', 'Palma', 'Bonifacio'];
                                    foreach ($sections as $sec) {
                                        $selected = ($user['grade_section'] === $sec) ? 'selected' : '';
                                        echo "<option value='$sec' $selected>$sec</option>";
                                    }
                                    ?>
                                </select>
                                <div class="invalid-feedback">Please select a section</div>
                            </div>
                        <?php endif; ?>

                        <div class="btn-toolbar">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="<?= BASE_URL ?>pages/admin/dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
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
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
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