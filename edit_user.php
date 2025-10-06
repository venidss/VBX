<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    echo "No user selected.";
    exit();
}

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo "User not found.";
    exit();
}
?>

<h2>Edit User Info</h2>
<form action="update_user.php" method="POST">
    <input type="hidden" name="id" value="<?= $user['id'] ?>">

    <label>Full Name:</label><br>
    <input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>"><br>

    <label>Username:</label><br>
    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>"><br>

    <label>New Password (leave blank to keep current):</label><br>
    <input type="password" name="password"><br>

    <?php if ($user['role'] === 'student'): ?>
        <label>Student Number:</label><br>
        <input type="text" name="student_number" value="<?= htmlspecialchars($user['student_number']) ?>"><br>

        <label>Grade & Section:</label><br>
        <select name="grade_section">
            <?php
            $sections = ['Luna', 'Rizal', 'Mabini', 'Palma', 'Bonifacio'];
            foreach ($sections as $sec) {
                $selected = ($user['grade_section'] === $sec) ? 'selected' : '';
                echo "<option value='$sec' $selected>$sec</option>";
            }
            ?>
        </select><br>
    <?php endif; ?>

    <br><button type="submit">Save Changes</button>
</form>

<a href="admin_dashboard.php">Back to Dashboard</a>
