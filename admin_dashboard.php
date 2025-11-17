<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 60px;
        }
        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border-bottom: 3px solid #1a73e8;
        }
        .navbar .navbar-brand {
            color: #1a73e8 !important;
            font-weight: 600;
        }
        .section-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            padding: 20px;
            margin-bottom: 30px;
        }
        .card {
            transition: transform 0.2s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .table {
            background: white;
        }
        .btn-edit {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .sections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            padding: 20px 0;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="#">Admin Dashboard</a>
        <form action="logout.php" method="POST" class="ms-auto">
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </form>
    </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-md-6">
            <div class="section-container">
                <h2 class="mb-4"><i class="fas fa-user-plus"></i> Create Teacher Account</h2>
                <form method="POST" action="add_teacher.php" class="needs-validation">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="fullname" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Teacher
                    </button>
                </form>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="section-container">
                <h2 class="mb-4"><i class="fas fa-chalkboard-teacher"></i> Registered Teachers</h2>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $teachers = $conn->query("SELECT * FROM users WHERE role = 'teacher'");
                            while ($row = $teachers->fetch_assoc()) {
                                echo "<tr>
                                        <td>{$row['id']}</td>
                                        <td>{$row['username']}</td>
                                        <td>{$row['fullname']}</td>
                                        <td>
                                            <a class='btn btn-sm btn-primary btn-edit' href='edit_user.php?id={$row['id']}'>
                                                <i class='fas fa-edit'></i> Edit
                                            </a>
                                        </td>
                                    </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="section-container">
        <h2 class="mb-4"><i class="fas fa-user-graduate"></i> All Registered Students</h2>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Student #</th>
                        <th>Grade & Section</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $students = $conn->query("SELECT * FROM users WHERE role = 'student'");
                    while ($row = $students->fetch_assoc()) {
                        echo "<tr>
                                <td>{$row['id']}</td>
                                <td>{$row['fullname']}</td>
                                <td>{$row['student_number']}</td>
                                <td>{$row['grade_section']}</td>
                                <td>
                                    <a class='btn btn-sm btn-primary btn-edit' href='edit_user.php?id={$row['id']}'>
                                        <i class='fas fa-edit'></i> Edit
                                    </a>
                                </td>
                            </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section-container">
        <h2 class="mb-4"><i class="fas fa-users"></i> Students Grouped by Section</h2>
        <div class="sections-grid">
            <?php
            $sections = $conn->query("SELECT DISTINCT grade_section FROM users WHERE role = 'student' ORDER BY grade_section");
            while ($section = $sections->fetch_assoc()) {
                $sec = $section['grade_section'];
                echo "<div class='card'>
                        <div class='card-header bg-primary text-white'>
                            <h5 class='mb-0'><i class='fas fa-users'></i> Section: {$sec}</h5>
                        </div>
                        <div class='card-body'>";
                
                $stmt = $conn->prepare("SELECT fullname, student_number FROM users WHERE role = 'student' AND grade_section = ? ORDER BY fullname");
                $stmt->bind_param("s", $sec);
                $stmt->execute();
                $result = $stmt->get_result();

                echo "<ul class='list-group list-group-flush'>";
                while ($student = $result->fetch_assoc()) {
                    echo "<li class='list-group-item'>
                            <i class='fas fa-user-circle me-2'></i>
                            {$student['fullname']} 
                            <small class='text-muted'>({$student['student_number']})</small>
                          </li>";
                }
                echo "</ul></div></div>";
            }
            ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
