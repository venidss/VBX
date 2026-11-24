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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6A5AE0;
            --background-color: #FAFAFF;
            --text-color: #14172B;
            --secondary-text: #6B7280;
        }

        body {
            background-color: var(--background-color);
            padding-top: 2rem;
            padding-bottom: 2rem;
            font-family: 'Inter', sans-serif;
            color: var(--text-color);
        }

        .edit-card {
            background: white;
            border-radius: 14px;
            padding: 32px;
            box-shadow: 0 4px 20px rgba(106, 90, 224, 0.08);
            border: 1px solid #E6E9FF;
        }

        .card-title {
            color: var(--text-color);
            margin-bottom: 24px;
            font-size: 22px;
            font-weight: 700;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-color);
            font-size: 13px;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            padding: 9px 13px;
            border: 1.5px solid #E5E7EB;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
            outline: none;
        }

        .btn-toolbar {
            margin-top: 24px;
            gap: 12px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border: none;
            border-radius: 8px;
            padding: 9px 20px;
            font-weight: 600;
            font-size: 14px;
            box-shadow: 0 2px 8px rgba(106, 90, 224, 0.25);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5b4bd1, #3b7be8);
            box-shadow: 0 4px 14px rgba(106, 90, 224, 0.35);
        }

        .btn-secondary {
            background-color: transparent;
            border: 1.5px solid #E5E7EB;
            border-radius: 8px;
            color: var(--text-color);
            padding: 9px 20px;
            font-weight: 600;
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
                            <?= htmlspecialchars($message) ?>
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
                            <label class="form-label" for="email">Email Address</label>
                            <input type="email" name="email" id="email" class="form-control"
                                value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                            <div class="invalid-feedback">Please enter a valid email address</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control"
                                value="<?= htmlspecialchars($user['username']) ?>" required>
                            <div class="invalid-feedback">Please enter username</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">New Password <small class="text-muted">(leave blank to keep current)</small></label>
                            <input type="password" name="password" class="form-control" minlength="8"
                                pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                                title="At least 8 characters with uppercase, lowercase, and a number"
                                placeholder="Min 8 chars, uppercase, lowercase, number">
                            <small class="text-muted">Must be at least 8 characters with uppercase, lowercase, and a number</small>
                        </div>

                        <?php if ($user['role'] === 'student'): ?>
                            <div class="mb-3">
                                <label class="form-label">LRN (12 digits)</label>
                                <input type="text" name="student_number" class="form-control"
                                    value="<?= htmlspecialchars($user['student_number']) ?>" minlength="12" maxlength="12"
                                    inputmode="numeric" pattern="[0-9]{12}" required>
                                <div class="invalid-feedback">LRN must contain exactly 12 numbers</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="grade_level">Grade Level</label>
                                <?php preg_match('/^Grade\s+(7|8|9|10)(?:\s*-|$)/i', $user['grade_section'] ?? '', $gradeMatch); ?>
                                <select name="grade_level" id="grade_level" class="form-select" required>
                                    <option value="">-- Select Grade Level --</option>
                                    <option value="7" <?= ($gradeMatch[1] ?? '') === '7' ? 'selected' : '' ?>>Grade 7</option>
                                    <option value="8" <?= ($gradeMatch[1] ?? '') === '8' ? 'selected' : '' ?>>Grade 8</option>
                                    <option value="9" <?= ($gradeMatch[1] ?? '') === '9' ? 'selected' : '' ?>>Grade 9</option>
                                    <option value="10" <?= ($gradeMatch[1] ?? '') === '10' ? 'selected' : '' ?>>Grade 10</option>
                                </select>
                                <div class="invalid-feedback">Please select a grade level</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Section</label>
                                <select name="grade_section" class="form-select" required>
                                    <?php
                                    $sections = ['Luna', 'Rizal', 'Mabini', 'Palma', 'Bonifacio'];
                                    foreach ($sections as $sec) {
                                        $selected = (preg_replace('/^Grade\s+(?:7|8|9|10)\s*-\s*/i', '', $user['grade_section'] ?? '') === $sec) ? 'selected' : '';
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
