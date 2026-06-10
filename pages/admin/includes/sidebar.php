<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="vb-badge">VB</div>
        <h2>VB Explorer</h2>
        <p>Admin Dashboard</p>
    </div>
    <nav>
        <a href="/capstone/pages/admin/dashboard.php"      class="nav-item <?= $current==='dashboard.php'?'active':'' ?>"><i class="fas fa-th-large"></i> Dashboard</a>
        <a href="/capstone/pages/admin/create_teacher.php" class="nav-item <?= $current==='create_teacher.php'?'active':'' ?>"><i class="fas fa-user-plus"></i> Create Teacher</a>
        <a href="/capstone/pages/admin/teachers.php"       class="nav-item <?= $current==='teachers.php'?'active':'' ?>"><i class="fas fa-chalkboard-teacher"></i> Registered Teachers</a>
        <a href="/capstone/pages/admin/students.php"       class="nav-item <?= $current==='students.php'?'active':'' ?>"><i class="fas fa-user-graduate"></i> All Students</a>
        <a href="/capstone/pages/admin/sections.php"       class="nav-item <?= $current==='sections.php'?'active':'' ?>"><i class="fas fa-users"></i> Students by Section</a>

    </nav>
    <div class="sidebar-footer">
        <a href="#"><i class="fas fa-life-ring"></i> Support</a>
        <a href="/capstone/pages/auth/logout.php" style="margin-top:.5rem"><i class="fas fa-sign-out-alt"></i> Log Out</a>
    </div>
</aside>
