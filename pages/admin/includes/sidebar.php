<?php
$current = basename($_SERVER['PHP_SELF']);
$admin_name = $_SESSION['fullname'] ?? 'Admin';
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../../../config/db.php';
}
?>
<!-- Modern Mobile Top Header -->
<div class="mobile-topbar-header">
    <div class="mobile-brand-group">
        <img src="<?= BASE_URL ?>assets/images/logo.png" alt="VB Explorer Logo"
            style="width:34px;height:34px;border-radius:8px;">
        <span>VB Explorer</span>
    </div>
    <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle Mobile Navigation">
        <i class="fas fa-bars"></i>
    </button>
</div>

<aside class="sidebar">
    <div class="sb-brand">
        <img src="<?= BASE_URL ?>assets/images/logo.png" alt="VB Explorer Logo" class="sb-vb"
            style="width:38px;height:38px;object-fit:contain;background:transparent;border-radius:8px;">
        <div class="sb-brand-text">
            <h2>VB Explorer</h2>
            <p>Admin Portal</p>
        </div>
    </div>
    <div class="sb-profile">
        <div class="sb-avatar">
            <?= strtoupper(substr($admin_name, 0, 1)) ?>
        </div>
        <div class="sb-pinfo">
            <span class="sb-pname"><?= htmlspecialchars($admin_name) ?></span>
            <span class="sb-psec">Administrator</span>
        </div>
    </div>
    <nav class="sb-nav">
        <a href="<?= BASE_URL ?>pages/admin/dashboard.php"
            class="nav-item <?= $current === 'dashboard.php' ? 'active' : '' ?>"><i class="fas fa-th-large"></i>
            <span>Dashboard</span></a>
        <a href="<?= BASE_URL ?>pages/admin/create_teacher.php"
            class="nav-item <?= $current === 'create_teacher.php' ? 'active' : '' ?>"><i class="fas fa-user-plus"></i>
            <span>Create Teacher</span></a>
        <a href="<?= BASE_URL ?>pages/admin/teachers.php"
            class="nav-item <?= $current === 'teachers.php' ? 'active' : '' ?>"><i
                class="fas fa-chalkboard-teacher"></i>
            <span>Registered Teachers</span></a>
        <a href="<?= BASE_URL ?>pages/admin/students.php"
            class="nav-item <?= $current === 'students.php' ? 'active' : '' ?>"><i class="fas fa-user-graduate"></i>
            <span>All
                Students</span></a>
        <a href="<?= BASE_URL ?>pages/admin/sections.php"
            class="nav-item <?= $current === 'sections.php' ? 'active' : '' ?>"><i class="fas fa-users"></i>
            <span>Students by
                Section</span></a>
        <a href="<?= BASE_URL ?>pages/admin/profile.php"
            class="nav-item <?= $current === 'profile.php' ? 'active' : '' ?>"><i class="fas fa-user-shield"></i>
            <span>Admin Profile</span></a>
    </nav>
    <div class="sb-footer">
        <a href="<?= BASE_URL ?>pages/auth/logout.php"><i class="fas fa-sign-out-alt"></i>
            <span>Log Out</span></a>
    </div>
</aside>

<script>
    function toggleMobileMenu() {
        document.body.classList.toggle('sidebar-open');
    }

    document.addEventListener('click', function (e) {
        const sidebar = document.querySelector('.sidebar');
        const menuBtn = document.querySelector('.mobile-menu-btn');
        if (document.body.classList.contains('sidebar-open')) {
            if (sidebar && !sidebar.contains(e.target) && menuBtn && !menuBtn.contains(e.target)) {
                document.body.classList.remove('sidebar-open');
            }
        }
    });

    document.querySelectorAll('.sb-nav .nav-item').forEach(function (link) {
        link.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    });
</script>