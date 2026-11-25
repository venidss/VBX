<?php
$current_page = basename($_SERVER['PHP_SELF']);
$teacher_id = $_SESSION['user_id'] ?? 0;
$teacher_name = $_SESSION['fullname'] ?? ($teacher_name ?? 'Teacher');
$initials = strtoupper(substr($teacher_name, 0, 1));
?>
<!-- Favicon -->
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/logo.png">
<!-- FontAwesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- Google Fonts: Inter -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

<style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: 'Inter', sans-serif;
        background: #FAFAFF;
        color: #14172B;
        display: flex;
        min-height: 100vh;
    }

    /* ── Desktop Collapsible Sidebar (Default Collapsed 76px) ── */
    .sidebar {
        width: 76px;
        background: linear-gradient(180deg, #6A5AE0 0%, #7B61FF 60%, #4F8CFF 100%);
        display: flex;
        flex-direction: column;
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        z-index: 100;
        transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 4px 0 20px rgba(106, 90, 224, 0.15);
        overflow: hidden;
        white-space: nowrap;
    }

    /* Hover expand on desktop */
    .sidebar:hover {
        width: 230px;
    }

    /* Brand Logo Area */
    .sb-brand {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        padding: 1.25rem 1.15rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    }

    .sb-brand-text h2 {
        font-size: 1.05rem;
        font-weight: 700;
        color: #FFFFFF;
        line-height: 1.2;
    }

    .sb-brand-text p {
        font-size: 0.7rem;
        color: rgba(255, 255, 255, 0.75);
    }

    .sb-brand-text,
    .sb-pinfo,
    .nav-item span,
    .sb-footer a span {
        opacity: 0;
        transition: opacity 0.2s ease 0.05s;
    }

    .sidebar:hover .sb-brand-text,
    .sidebar:hover .sb-pinfo,
    .sidebar:hover .nav-item span,
    .sidebar:hover .sb-footer a span {
        opacity: 1;
    }

    /* Profile Badge inside Sidebar */
    .sb-profile {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 1.1rem 1.15rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sb-avatar {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF;
        font-weight: 700;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .sb-pname {
        font-size: 0.85rem;
        font-weight: 600;
        color: #FFFFFF;
        display: block;
    }

    .sb-psec {
        font-size: 0.7rem;
        color: rgba(255, 255, 255, 0.8);
        display: block;
    }

    /* Navigation Links */
    .sb-nav {
        flex: 1;
        padding: 0.85rem 0.6rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem 0.85rem;
        border-radius: 12px;
        color: rgba(255, 255, 255, 0.85);
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .nav-item i {
        font-size: 1.15rem;
        width: 24px;
        text-align: center;
        flex-shrink: 0;
    }

    .nav-item:hover,
    .nav-item.active {
        background: rgba(255, 255, 255, 0.2);
        color: #FFFFFF;
        font-weight: 600;
        transform: translateX(2px);
    }

    .nav-item.active {
        background: rgba(255, 255, 255, 0.25);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    /* Footer / Logout */
    .sb-footer {
        padding: 0.85rem 0.6rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sb-footer a {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem 0.85rem;
        border-radius: 12px;
        color: rgba(255, 255, 255, 0.85);
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .sb-footer a i {
        font-size: 1.15rem;
        width: 24px;
        text-align: center;
        flex-shrink: 0;
    }

    .sb-footer a:hover {
        background: rgba(239, 68, 68, 0.3);
        color: #FFFFFF;
    }

    /* Main Content Wrapper */
    .main {
        flex: 1;
        margin-left: 76px;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sidebar:hover~.main,
    body:has(.sidebar:hover) .main {
        margin-left: 230px;
    }

    .topbar {
        background: #fff;
        padding: .85rem 1.75rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #E6E9FF;
        position: sticky;
        top: 0;
        z-index: 50;
        box-shadow: 0 1px 4px rgba(106, 90, 224, .06);
    }

    .topbar .btn-logout {
        display: none !important;
    }

    .content {
        padding: 1.5rem 1.75rem;
        flex: 1;
    }

    /* ── Common UI Components (Panels, Forms, Buttons, Alerts) ── */
    .panel {
        background: #ffffff;
        border-radius: 16px;
        border: 1.5px solid #E6E9FF;
        box-shadow: 0 4px 20px rgba(106, 90, 224, 0.05);
        overflow: hidden;
        margin-bottom: 1.5rem;
    }

    .panel-header {
        padding: 1.1rem 1.5rem;
        border-bottom: 1.5px solid #E6E9FF;
        background: #FAFAFF;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .panel-header h3 {
        font-size: 1rem;
        font-weight: 700;
        color: #14172B;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .panel-header h3 i {
        color: #6A5AE0;
    }

    .panel-body {
        padding: 1.5rem;
    }

    /* Forms */
    .form-group {
        margin-bottom: 1.2rem;
    }

    .form-label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.45rem;
    }

    .form-control {
        width: 100%;
        padding: 0.65rem 0.9rem;
        font-family: 'Inter', sans-serif;
        font-size: 0.88rem;
        color: #14172B;
        background: #FAFAFF;
        border: 1.5px solid #E6E9FF;
        border-radius: 10px;
        outline: none;
        transition: all 0.2s ease;
    }

    .form-control:focus {
        background: #ffffff;
        border-color: #6A5AE0;
        box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
    }

    textarea.form-control {
        resize: vertical;
        min-height: 80px;
    }

    /* Buttons */
    .btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.65rem 1.25rem;
        background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
        color: #ffffff !important;
        border: none;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(106, 90, 224, 0.2);
    }

    .btn-primary:hover {
        opacity: 0.92;
        transform: translateY(-1px);
    }

    .btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.55rem 1rem;
        background: #F3F0FF;
        color: #6A5AE0 !important;
        border: 1.5px solid #E6E9FF;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .btn-secondary:hover {
        background: #6A5AE0;
        color: #ffffff !important;
        border-color: #6A5AE0;
    }

    .btn-danger {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.55rem 1rem;
        background: #FEE2E2;
        color: #DC2626 !important;
        border: 1.5px solid #FECACA;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .btn-danger:hover {
        background: #DC2626;
        color: #ffffff !important;
        border-color: #DC2626;
    }

    .btn-sm {
        padding: 0.4rem 0.75rem !important;
        font-size: 0.78rem !important;
        border-radius: 8px !important;
    }

    /* Flash Alerts */
    .flash {
        padding: 0.85rem 1.25rem;
        border-radius: 12px;
        font-size: 0.88rem;
        font-weight: 600;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .flash.success {
        background: #F0FDF4;
        border: 1.5px solid #BBF7D0;
        color: #16A34A;
    }

    .flash.error {
        background: #FEF2F2;
        border: 1.5px solid #FECACA;
        color: #DC2626;
    }

    /* Empty States */
    .empty-state {
        padding: 2.5rem 1rem;
        text-align: center;
        color: #9CA3AF;
    }

    .empty-state i {
        font-size: 2.2rem;
        color: #CBD5E1;
        margin-bottom: 0.6rem;
        display: block;
    }

    .empty-state p {
        font-size: 0.9rem;
        color: #6B7280;
        margin: 0;
    }

    /* Mobile Header Button & Header */
    .mobile-topbar-header {
        display: none;
    }

    /* ── Modern Mobile Dropdown Accordion Menu (<= 768px) ── */
    @media (max-width: 768px) {
        body {
            flex-direction: column !important;
        }

        .main {
            margin-left: 0 !important;
            width: 100% !important;
        }

        .mobile-topbar-header {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            background: #FFFFFF;
            padding: 0.5rem 0.9rem;
            border-bottom: 1px solid #E6E9FF;
            position: sticky;
            top: 0;
            z-index: 9999;
            box-shadow: 0 2px 8px rgba(106, 90, 224, 0.08);
        }

        .mobile-brand-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 0.9rem;
            color: #14172B;
        }

        .mobile-brand-group img {
            width: 28px !important;
            height: 28px !important;
        }

        .mobile-menu-btn {
            background: #F3F0FF;
            color: #6A5AE0;
            border: 1.5px solid #E6E9FF;
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            cursor: pointer;
        }

        .sidebar {
            width: 100% !important;
            height: auto !important;
            position: fixed !important;
            top: 45px !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 9998 !important;
            background: linear-gradient(180deg, #6A5AE0 0%, #7B61FF 100%) !important;
            max-height: 0 !important;
            opacity: 0 !important;
            overflow: hidden !important;
            pointer-events: none !important;
            transition: max-height 0.35s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.25s ease !important;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.18);
            white-space: normal !important;
            border-bottom-left-radius: 14px;
            border-bottom-right-radius: 14px;
            padding: 0 !important;
        }

        body.sidebar-open .sidebar {
            max-height: 420px !important;
            opacity: 1 !important;
            pointer-events: auto !important;
            padding: 0.25rem 0 0.5rem !important;
            overflow-y: auto !important;
        }

        .sb-brand,
        .sb-drawer-close,
        .sidebar-overlay {
            display: none !important;
        }

        .sb-brand-text,
        .sb-pinfo,
        .nav-item span,
        .sb-footer a span {
            opacity: 1 !important;
        }

        .sb-profile {
            padding: 0.5rem 0.85rem !important;
            gap: 0.5rem !important;
        }

        .sb-avatar {
            width: 32px !important;
            height: 32px !important;
            font-size: 0.8rem !important;
            border-radius: 8px !important;
        }

        .sb-pname {
            font-size: 0.78rem !important;
        }

        .sb-psec {
            font-size: 0.65rem !important;
        }

        .sb-nav {
            padding: 0.35rem 0.5rem !important;
            gap: 0.2rem !important;
        }

        .nav-item {
            padding: 0.45rem 0.65rem !important;
            border-radius: 8px !important;
            font-size: 0.8rem !important;
            gap: 0.6rem !important;
        }

        .nav-item i {
            font-size: 0.95rem !important;
            width: 18px !important;
        }

        /* Mobile Logout in Navigation Drawer */
        .sb-footer {
            display: block !important;
            padding: 0.35rem 0.5rem !important;
        }

        .sb-footer a {
            padding: 0.45rem 0.65rem !important;
            border-radius: 8px !important;
            font-size: 0.8rem !important;
            gap: 0.6rem !important;
        }

        .sb-footer a i {
            font-size: 0.95rem !important;
            width: 18px !important;
        }

        .topbar {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
            padding: 0.85rem 1rem !important;
        }

        .topbar h1 {
            font-size: 1.15rem !important;
        }

        .topbar p {
            font-size: 0.75rem !important;
        }

        .content {
            padding: 0.85rem !important;
        }

        /* Mobile Grid & Container Collapse */
        .dash-body,
        .dash-stats,
        .dashboard-stats,
        .grid-container,
        .courses-grid,
        .nav-cards,
        .badges-grid,
        .top-panels-grid,
        .stats-row,
        .profile-container,
        .stats-grid,
        .form-row,
        .grid-2,
        .grid-3,
        .card-grid,
        .summary-grid,
        .chapter-grid {
            grid-template-columns: 1fr !important;
        }

        .sec-select-row,
        .enroll-input-row,
        .create-input-group,
        .filter-row,
        .search-row,
        .action-bar {
            flex-direction: column !important;
            align-items: stretch !important;
            width: 100% !important;
            gap: 0.65rem !important;
        }

        .sec-select-row .f-group,
        .enroll-input-row input,
        .btn-green,
        .btn-primary,
        .btn-create,
        .btn-save,
        .btn-add {
            width: 100% !important;
        }

        .btn-green,
        .btn-primary,
        .btn-create,
        .btn-save,
        .btn-add,
        .btn-primary-custom {
            display: flex !important;
            justify-content: center !important;
            text-align: center !important;
        }

        .qa-item {
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 0.75rem !important;
        }

        .qa-item .btn-primary-custom {
            width: 100% !important;
        }

        .pf-row {
            word-break: break-word;
        }

        /* Mobile Table Responsiveness */
        table,
        .table-wrap,
        .table-responsive {
            display: block !important;
            overflow-x: auto !important;
            white-space: nowrap !important;
            width: 100% !important;
            -webkit-overflow-scrolling: touch;
        }

        /* Modal Dialog Responsiveness */
        .modal-content,
        .modal-body,
        .dialog-box {
            width: 94% !important;
            max-width: 520px !important;
            margin: 15px auto !important;
            padding: 1rem !important;
            box-sizing: border-box !important;
        }
    }
</style>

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
            <p>Teacher Portal</p>
        </div>
    </div>
    <div class="sb-profile">
        <div class="sb-avatar"><?= $initials ?? 'T' ?></div>
        <div class="sb-pinfo">
            <span class="sb-pname"><?= htmlspecialchars($teacher_name ?? 'Teacher') ?></span>
            <span class="sb-psec">Teacher</span>
        </div>
    </div>
    <nav class="sb-nav">
        <a href="<?= BASE_URL ?>pages/teacher/dashboard.php"
            class="nav-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>"><i class="fas fa-th-large"></i>
            <span>Dashboard</span></a>
        <a href="<?= BASE_URL ?>pages/teacher/chapters.php"
            class="nav-item <?= ($current_page === 'chapters.php' || $current_page === 'lesson.php') ? 'active' : '' ?>"><i
                class="fas fa-book-open"></i> <span>Chapters & Lessons</span></a>
        <!-- <a href="<?= BASE_URL ?>pages/teacher/lesson_sections.php"
            class="nav-item <?= $current_page === 'lesson_sections.php' ? 'active' : '' ?>"><i
                class="fas fa-layer-group"></i> <span>Lesson Sections</span></a> -->
        <a href="<?= BASE_URL ?>pages/teacher/simulation_answers.php"
            class="nav-item <?= in_array($current_page, ['simulation_answers.php', 'vbnet_simulation.php'], true) ? 'active' : '' ?>"><i
                class="fas fa-key"></i> <span>Simulation Answers</span></a>
        <a href="<?= BASE_URL ?>pages/teacher/all_scores.php"
            class="nav-item <?= $current_page === 'all_scores.php' ? 'active' : '' ?>"><i
                class="fas fa-chart-bar"></i> <span>All Scores</span></a>
        <a href="<?= BASE_URL ?>pages/teacher/profile.php"
            class="nav-item <?= $current_page === 'profile.php' ? 'active' : '' ?>"><i class="fas fa-user-gear"></i>
            <span>Profile</span></a>
    </nav>
    <div class="sb-footer">
        <a href="<?= BASE_URL ?>pages/auth/logout.php" class="sidebar-logout-link"><i class="fas fa-sign-out-alt"></i>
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
