<?php
$current_page = basename($_SERVER['PHP_SELF']);
$teacher_id   = $_SESSION['user_id'] ?? 0;
$teacher_name = $_SESSION['fullname'] ?? 'Teacher';
$initials     = strtoupper(substr($teacher_name, 0, 1));
?>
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

    .sidebar:hover ~ .main,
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
            padding: 0.75rem 1.25rem;
            border-bottom: 1px solid #E6E9FF;
            position: sticky;
            top: 0;
            z-index: 9999;
            box-shadow: 0 2px 8px rgba(106, 90, 224, 0.08);
        }

        .mobile-brand-group {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-weight: 700;
            font-size: 1rem;
            color: #14172B;
        }

        .mobile-menu-btn {
            background: #F3F0FF;
            color: #6A5AE0;
            border: 1.5px solid #E6E9FF;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            cursor: pointer;
        }

        .sidebar {
            width: 100% !important;
            height: auto !important;
            position: fixed !important;
            top: 57px !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 9998 !important;
            background: linear-gradient(180deg, #6A5AE0 0%, #7B61FF 100%) !important;
            max-height: 0 !important;
            opacity: 0 !important;
            overflow: hidden !important;
            pointer-events: none !important;
            transition: max-height 0.35s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.25s ease !important;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.18);
            white-space: normal !important;
            border-bottom-left-radius: 16px;
            border-bottom-right-radius: 16px;
            padding: 0 !important;
        }

        body.sidebar-open .sidebar {
            max-height: 550px !important;
            opacity: 1 !important;
            pointer-events: auto !important;
            padding: 0.5rem 0 1rem !important;
        }

        .sb-brand, .sb-drawer-close, .sidebar-overlay {
            display: none !important;
        }

        .sb-brand-text, .sb-pinfo, .nav-item span, .sb-footer a span {
            opacity: 1 !important;
        }

        .topbar {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 1rem;
        }

        .content {
            padding: 0.85rem !important;
        }

        .dash-body, .dash-stats, .dashboard-stats, .grid-container, .courses-grid, .nav-cards, .badges-grid, .top-panels-grid, .stats-row {
            grid-template-columns: 1fr !important;
        }

        .sec-select-row, .enroll-input-row, .create-input-group {
            flex-direction: column !important;
            align-items: stretch !important;
            width: 100% !important;
            gap: 0.65rem !important;
        }

        .sec-select-row .f-group, .enroll-input-row input, .btn-green, .btn-primary, .btn-create {
            width: 100% !important;
        }

        .btn-green, .btn-primary, .btn-create {
            display: flex !important;
            justify-content: center !important;
            text-align: center !important;
        }

        .pf-row {
            word-break: break-word;
        }

        table, .table-wrap {
            display: block;
            overflow-x: auto;
            white-space: nowrap;
            width: 100%;
        }
    }
</style>

<!-- Modern Mobile Top Header -->
<div class="mobile-topbar-header">
    <div class="mobile-brand-group">
        <img src="/capstone/assets/logo.svg" alt="VB Explorer Logo" style="width:34px;height:34px;border-radius:8px;">
        <span>VB Explorer</span>
    </div>
    <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle Mobile Navigation">
        <i class="fas fa-bars"></i>
    </button>
</div>

<aside class="sidebar">
    <div class="sb-brand">
        <img src="/capstone/assets/logo.svg" alt="VB Explorer Logo" class="sb-vb" style="width:38px;height:38px;object-fit:contain;background:transparent;border-radius:8px;">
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
        <a href="/capstone/pages/teacher/dashboard.php"
            class="nav-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>"><i class="fas fa-th-large"></i>
            <span>Dashboard</span></a>
        <a href="/capstone/pages/teacher/chapters.php"
            class="nav-item <?= ($current_page === 'chapters.php' || $current_page === 'lesson.php') ? 'active' : '' ?>"><i
                class="fas fa-book-open"></i> <span>Chapters & Lessons</span></a>
        <a href="/capstone/pages/teacher/lesson_sections.php"
            class="nav-item <?= $current_page === 'lesson_sections.php' ? 'active' : '' ?>"><i
                class="fas fa-layer-group"></i> <span>Lesson Sections</span></a>
        <a href="/capstone/pages/teacher/simulation_answers.php"
            class="nav-item <?= $current_page === 'simulation_answers.php' ? 'active' : '' ?>"><i
                class="fas fa-key"></i> <span>Simulation Answers</span></a>
        <a href="/capstone/views/section_quiz_scores.php"
            class="nav-item <?= $current_page === 'section_quiz_scores.php' ? 'active' : '' ?>"><i
                class="fas fa-chart-bar"></i> <span>All Scores</span></a>
    </nav>
    <div class="sb-footer">
        <a href="/capstone/pages/auth/logout.php"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a>
    </div>
</aside>

<script>
    function toggleMobileMenu() {
        document.body.classList.toggle('sidebar-open');
    }
</script>