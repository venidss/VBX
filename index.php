<?php
session_start();
// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VB Explorer | Visual Basic Learning Management System</title>
    <meta name="description"
        content="An interactive learning management system for Visual Basic programming. Features hands-on code exercises, GUI form simulations, and automated activity evaluation.">
    <link rel="icon" type="image/svg+xml" href="assets/logo.svg">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --brand-primary: #4F46E5;
            --brand-hover: #4338CA;
            --brand-light: #EEF2FF;
            --brand-accent: #0EA5E9;
            --slate-900: #0F172A;
            --slate-800: #1E293B;
            --slate-700: #334155;
            --slate-600: #475569;
            --slate-500: #64748B;
            --slate-200: #E2E8F0;
            --slate-100: #F1F5F9;
            --slate-50: #F8FAFC;
            --font-sans: 'Inter', system-ui, -apple-system, sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-sans);
            background-color: #FFFFFF;
            color: var(--slate-800);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* ── Header / Navigation ── */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--slate-200);
            padding: 0.9rem 2rem;
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
            color: var(--slate-900);
            font-weight: 800;
            font-size: 1.25rem;
        }

        .brand-icon {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-accent));
            color: #fff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            font-weight: 800;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
            list-style: none;
        }

        .nav-menu a {
            text-decoration: none;
            color: var(--slate-600);
            font-weight: 500;
            font-size: 0.92rem;
            transition: color 0.2s;
        }

        .nav-menu a:hover {
            color: var(--brand-primary);
        }

        .nav-cta {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .nav-cta .btn-ghost {
            white-space: nowrap;
        }

        #navRegisterLink {
            padding: 0.4rem 0.85rem;
            font-size: 0.82rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.6rem 1.25rem;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .btn-ghost {
            color: var(--slate-700);
            background: transparent;
        }

        .btn-ghost:hover {
            background: var(--slate-100);
            color: var(--slate-900);
        }

        .btn-outline-primary {
            border-color: var(--slate-200);
            color: var(--slate-700);
            background: #fff;
        }

        .btn-outline-primary:hover {
            border-color: var(--brand-primary);
            color: var(--brand-primary);
            background: var(--brand-light);
        }

        .btn-solid-primary {
            background: var(--brand-primary);
            color: #fff;
            box-shadow: 0 2px 4px rgba(79, 70, 229, 0.2);
        }

        .btn-solid-primary:hover {
            background: var(--brand-hover);
            transform: translateY(-1px);
        }

        /* ── Hero Section ── */
        .hero-section {
            padding: 2.5rem 2rem 3rem;
            background: linear-gradient(180deg, var(--slate-50) 0%, #FFFFFF 100%);
            border-bottom: 1px solid var(--slate-200);
        }

        .hero-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 2.5rem;
            align-items: center;
        }

        .hero-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--brand-light);
            color: var(--brand-primary);
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.35rem 0.85rem;
            border-radius: 20px;
            margin-bottom: 1.25rem;
            border: 1px solid #C7D2FE;
        }

        .hero-heading {
            font-size: 2.1rem;
            font-weight: 800;
            color: var(--slate-900);
            line-height: 1.15;
            letter-spacing: -0.02em;
            margin-bottom: 0.9rem;
        }

        .hero-heading span {
            color: var(--brand-primary);
        }

        .hero-subtext {
            font-size: 0.95rem;
            color: var(--slate-600);
            margin-bottom: 1.25rem;
            max-width: 540px;
        }

        .hero-buttons {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }

        .hero-stats-row {
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--slate-200);
            display: flex;
            gap: 1.75rem;
        }

        .h-stat {
            display: flex;
            flex-direction: column;
        }

        .h-stat-num {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--slate-900);
        }

        .h-stat-lbl {
            font-size: 0.8rem;
            color: var(--slate-500);
            font-weight: 500;
        }

        /* ── Realistic HTML/CSS IDE Workspace Mockup ── */
        .workspace-mockup {
            background: var(--slate-900);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.15), 0 1px 3px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--slate-700);
        }

        .mock-window-bar {
            background: #1E293B;
            padding: 0.65rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #334155;
        }

        .window-dots {
            display: flex;
            gap: 6px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .dot-red {
            background: #EF4444;
        }

        .dot-yellow {
            background: #F59E0B;
        }

        .dot-green {
            background: #10B981;
        }

        .window-title {
            font-family: var(--font-mono);
            font-size: 0.78rem;
            color: #94A3B8;
        }

        .mock-body {
            display: grid;
            grid-template-columns: 140px 1fr;
            min-height: 320px;
        }

        .mock-sidebar {
            background: #0F172A;
            border-right: 1px solid #1E293B;
            padding: 0.75rem 0.5rem;
            font-size: 0.78rem;
        }

        .sidebar-title {
            color: #64748B;
            font-weight: 700;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0.35rem 0.5rem;
        }

        .sidebar-item {
            padding: 0.4rem 0.5rem;
            color: #94A3B8;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 2px;
        }

        .sidebar-item.active {
            background: rgba(79, 70, 229, 0.25);
            color: #818CF8;
            font-weight: 600;
        }

        .mock-code-area {
            padding: 1rem;
            font-family: var(--font-mono);
            font-size: 0.82rem;
            line-height: 1.6;
            color: #E2E8F0;
            background: #0B0F19;
            overflow-x: auto;
        }

        .kw {
            color: #F472B6;
            font-weight: 600;
        }

        /* Keyword: Dim, If, Then */
        .var {
            color: #38BDF8;
        }

        /* Variable name */
        .type {
            color: #A78BFA;
        }

        /* Data type: Integer, String */
        .str {
            color: #34D399;
        }

        /* String literal */
        .cmt {
            color: #64748B;
            font-style: italic;
        }

        /* Comment */

        .mock-output-banner {
            background: #162032;
            border-top: 1px solid #1E293B;
            padding: 0.6rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.78rem;
        }

        .out-badge {
            color: #10B981;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        /* ── Core Features Section ── */
        .section-padding {
            padding: 3rem 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 2rem;
        }

        .section-subtitle {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--brand-primary);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
            display: block;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--slate-900);
            margin-bottom: 0.5rem;
        }

        .section-desc {
            font-size: 1rem;
            color: var(--slate-600);
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.75rem;
        }

        .card {
            background: #FFFFFF;
            border: 1px solid var(--slate-200);
            border-radius: 12px;
            padding: 1.25rem;
            transition: all 0.25s ease;
        }

        .card:hover {
            border-color: #C7D2FE;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
            transform: translateY(-2px);
        }

        .card-icon {
            width: 46px;
            height: 46px;
            background: var(--brand-light);
            color: var(--brand-primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-bottom: 1.25rem;
        }

        .card-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--slate-900);
            margin-bottom: 0.35rem;
        }

        .card-text {
            font-size: 0.92rem;
            color: var(--slate-600);
        }

        /* ── Live Interactive Sandbox Component ── */
        .sandbox-container {
            background: var(--slate-900);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--slate-700);
            margin-top: 2rem;
        }

        .sandbox-header {
            background: var(--slate-800);
            padding: 0.85rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--slate-700);
        }

        .sandbox-tabs {
            display: flex;
            gap: 0.5rem;
        }

        .sb-tab {
            background: transparent;
            border: 1px solid transparent;
            color: #94A3B8;
            padding: 0.4rem 0.85rem;
            font-size: 0.82rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
        }

        .sb-tab.active {
            background: var(--brand-primary);
            color: #fff;
        }

        .sb-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 260px;
        }

        .sb-code-input {
            width: 100%;
            height: 100%;
            background: #0B0F19;
            color: #E2E8F0;
            border: none;
            padding: 1.25rem;
            font-family: var(--font-mono);
            font-size: 0.88rem;
            outline: none;
            resize: none;
            line-height: 1.6;
        }

        .sb-console {
            background: #050811;
            border-left: 1px solid var(--slate-700);
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .console-output {
            font-family: var(--font-mono);
            font-size: 0.85rem;
            color: #10B981;
            white-space: pre-wrap;
        }

        .btn-execute {
            background: #10B981;
            color: #fff;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .btn-execute:hover {
            background: #059669;
        }

        /* ── Module List ── */
        .module-card-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            max-width: 900px;
            margin: 0 auto;
        }

        .module-item {
            background: #fff;
            border: 1px solid var(--slate-200);
            border-radius: 10px;
            overflow: hidden;
        }

        .module-head {
            padding: 0.75rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            user-select: none;
        }

        .module-title-group {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .mod-badge {
            background: var(--brand-light);
            color: var(--brand-primary);
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.25rem 0.65rem;
            border-radius: 6px;
        }

        .mod-name {
            font-weight: 700;
            font-size: 1rem;
            color: var(--slate-900);
        }

        .module-content {
            display: none;
            padding: 1rem 1.5rem 1.5rem;
            border-top: 1px solid var(--slate-100);
            background: var(--slate-50);
            font-size: 0.9rem;
            color: var(--slate-600);
        }

        .module-item.active .module-content {
            display: block;
        }

        .module-item.active .chevron-icon {
            transform: rotate(180deg);
        }

        /* ── Footer ── */
        .site-footer {
            background: var(--slate-900);
            color: #94A3B8;
            padding: 2rem 2rem 1.25rem;
            border-top: 1px solid var(--slate-800);
            font-size: 0.85rem;
        }

        .footer-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--slate-800);
        }

        .footer-nav {
            display: flex;
            gap: 1.5rem;
        }

        .footer-nav a {
            color: #94A3B8;
            text-decoration: none;
        }

        .footer-nav a:hover {
            color: #fff;
        }

        .copyright {
            max-width: 1200px;
            margin: 1.5rem auto 0;
            text-align: center;
            font-size: 0.8rem;
            color: var(--slate-500);
        }

        @media (max-width: 900px) {
            .hero-section {
                padding: 1.5rem 1rem 2rem;
            }

            .hero-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .hero-tag {
                font-size: 0.75rem;
                padding: 0.25rem 0.65rem;
                margin-bottom: 0.75rem;
            }

            .hero-heading {
                font-size: 1.6rem;
                margin-bottom: 0.6rem;
            }

            .hero-subtext {
                font-size: 0.88rem;
                line-height: 1.5;
                margin-bottom: 1rem;
            }

            .hero-buttons {
                gap: 0.6rem;
                margin-top: 1rem;
            }

            .hero-buttons .btn {
                padding: 0.5rem 1rem !important;
                font-size: 0.85rem !important;
            }

            .nav-menu {
                display: none;
            }

            .brand-logo span {
                display: none;
            }

            /* Hero stats row */
            .hero-stats-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 0.75rem 1rem;
                margin-top: 1rem;
                padding-top: 0.85rem;
            }

            .h-stat-num {
                font-size: 0.95rem;
            }

            .h-stat-lbl {
                font-size: 0.72rem;
            }

            /* Code mockup */
            .mock-body {
                grid-template-columns: 1fr;
                min-height: 180px;
            }

            .mock-sidebar {
                display: none;
            }

            .mock-code-area {
                min-height: 180px;
                font-size: 0.75rem;
                padding: 0.75rem;
            }

            .window-title {
                font-size: 0.68rem;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                max-width: 180px;
            }

            /* Sections & Cards responsive scaling */
            .section-padding {
                padding: 2rem 1rem;
            }

            .section-header {
                margin-bottom: 1.5rem;
            }

            .section-subtitle {
                font-size: 0.75rem;
            }

            .section-title {
                font-size: 1.35rem;
                margin-bottom: 0.35rem;
            }

            .section-desc {
                font-size: 0.85rem;
            }

            .grid-3 {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .card {
                padding: 1rem;
            }

            .card-icon {
                width: 38px;
                height: 38px;
                font-size: 1rem;
                margin-bottom: 0.75rem;
            }

            .card-title {
                font-size: 0.95rem;
                margin-bottom: 0.25rem;
            }

            .card-text {
                font-size: 0.85rem;
            }

            /* Sandbox responsive */
            .sandbox-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
                padding: 0.65rem 0.85rem;
            }

            .sandbox-tabs {
                flex-wrap: wrap;
                gap: 0.35rem;
                width: 100%;
            }

            .sb-tab {
                padding: 0.3rem 0.5rem;
                font-size: 0.72rem;
                flex: 1 1 auto;
                text-align: center;
            }

            .btn-execute {
                width: 100%;
                justify-content: center;
                padding: 0.4rem 0.75rem;
                font-size: 0.8rem;
            }

            .sb-body {
                grid-template-columns: 1fr;
            }

            .sb-code-input {
                min-height: 150px;
                height: 150px;
                padding: 0.85rem;
                font-size: 0.8rem;
                border-bottom: 1px solid var(--slate-700);
            }

            .sb-console {
                border-left: none;
                border-top: 1px solid var(--slate-700);
                min-height: 120px;
                padding: 0.85rem;
            }

            .console-output {
                font-size: 0.78rem;
            }

            /* Module List */
            .module-card-list {
                gap: 0.75rem;
            }

            .module-head {
                padding: 0.6rem 0.85rem;
            }

            .mod-badge {
                font-size: 0.72rem;
                padding: 0.2rem 0.5rem;
            }

            .mod-name {
                font-size: 0.88rem;
            }

            .module-content {
                padding: 0.75rem 0.85rem;
                font-size: 0.82rem;
            }

            /* Footer responsive */
            .site-footer {
                padding: 1.5rem 1rem 1rem;
                font-size: 0.8rem;
            }

            .footer-grid {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
                padding-bottom: 1rem;
            }

            .footer-nav {
                flex-wrap: wrap;
                gap: 0.75rem;
                font-size: 0.8rem;
            }

            .copyright {
                margin-top: 1rem;
                font-size: 0.72rem;
            }
        }
    </style>
</head>

<body>

    <!-- ── Header ── -->
    <header class="site-header">
        <div class="header-container">
            <a href="index.php" class="brand-logo">
                <img src="assets/logo.svg" alt="VB Explorer Logo"
                    style="width: 38px; height: 38px; border-radius: 8px;">
                <span>VB Explorer</span>
            </a>

            <ul class="nav-menu">
                <li><a href="#features">Features</a></li>
                <li><a href="#sandbox">Interactive Editor</a></li>
                <li><a href="#curriculum">Course Modules</a></li>
            </ul>

            <div class="nav-cta">
                <a href="pages/auth/login.php" class="btn btn-ghost" id="navLoginLink">Sign In</a>
                <a href="pages/auth/register.php" class="btn btn-solid-primary" id="navRegisterLink">Register</a>
            </div>
        </div>
    </header>

    <!-- ── Hero Section ── -->
    <section class="hero-section">
        <div class="hero-grid">
            <div class="hero-text-col">
                <div class="hero-tag">
                    <i class="fas fa-graduation-cap"></i> E-Learning Management System
                </div>
                <h1 class="hero-heading">
                    Interactive <span>Visual Basic</span> Learning Portal
                </h1>
                <p class="hero-subtitle">
                    Designed for IT students and educators to practice Visual Basic programming syntax, build form event
                    handlers, and complete course activities with automated feedback.
                </p>
                <div class="hero-buttons">
                    <a href="pages/auth/register.php" class="btn btn-solid-primary"
                        style="padding: 0.75rem 1.5rem; font-size: 0.95rem;">
                        <i class="fas fa-user-plus"></i> Student Enrollment
                    </a>
                    <a href="pages/auth/login.php" class="btn btn-outline-primary"
                        style="padding: 0.75rem 1.5rem; font-size: 0.95rem;">
                        <i class="fas fa-sign-in-alt"></i> Account Login
                    </a>
                </div>

                <div class="hero-stats-row">
                    <div class="h-stat">
                        <span class="h-stat-num">4</span>
                        <span class="h-stat-lbl">Core Modules</span>
                    </div>
                    <div class="h-stat">
                        <span class="h-stat-num">100%</span>
                        <span class="h-stat-lbl">Web-Based IDE</span>
                    </div>
                    <div class="h-stat">
                        <span class="h-stat-num">Student & Teacher</span>
                        <span class="h-stat-lbl">Portal Access</span>
                    </div>
                </div>
            </div>

            <!-- Realistic UI Code Mockup -->
            <div class="hero-visual-col">
                <div class="workspace-mockup">
                    <div class="mock-window-bar">
                        <div class="window-dots">
                            <span class="dot dot-red"></span>
                            <span class="dot dot-yellow"></span>
                            <span class="dot dot-green"></span>
                        </div>
                        <span class="window-title">VB_Explorer_Lab01.vb - Visual Studio Web Workspace</span>
                    </div>
                    <div class="mock-body">
                        <div class="mock-sidebar">
                            <div class="sidebar-title">Solution Explorer</div>
                            <div class="sidebar-item active">
                                <i class="fas fa-file-code" style="color:#818CF8"></i> Form1.vb
                            </div>
                            <div class="sidebar-item">
                                <i class="fas fa-cog"></i> Module1.vb
                            </div>
                            <div class="sidebar-item">
                                <i class="fas fa-table"></i> Database.mdf
                            </div>
                        </div>
                        <div class="mock-code-area">
                            <span class="kw">Public Class</span> <span class="type">MainForm</span><br>
                            &nbsp;&nbsp;<span class="kw">Private Sub</span> <span
                                class="var">btnSubmit_Click</span>(...)<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;<span class="kw">Dim</span> <span class="var">studentScore</span>
                            <span class="kw">As</span> <span class="type">Integer</span> = 85<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;<span class="kw">If</span> <span class="var">studentScore</span> >=
                            75 <span class="kw">Then</span><br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="var">lblResult</span>.Text = <span
                                class="str">"Passed!"</span><br>
                            &nbsp;&nbsp;&nbsp;&nbsp;<span class="kw">End If</span><br>
                            &nbsp;&nbsp;<span class="kw">End Sub</span><br>
                            <span class="kw">End Class</span>
                        </div>
                    </div>
                    <div class="mock-output-banner">
                        <span class="out-badge"><i class="fas fa-check-circle"></i> Output: Syntax Valid</span>
                        <span style="color:#64748B">Build Succeeded</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Core Features Section ── -->
    <section class="section-padding" id="features">
        <div class="container">
            <div class="section-header">
                <span class="section-subtitle">System Overview</span>
                <h2 class="section-title">Key Capabilities & Features</h2>
                <p class="section-desc">Everything needed for effective Visual Basic instruction and coursework
                    submission.</p>
            </div>

            <div class="grid-3">
                <div class="card">
                    <div class="card-icon"><i class="fas fa-code"></i></div>
                    <h3 class="card-title">Interactive Syntax Playground</h3>
                    <p class="card-text">Practice Visual Basic statement blocks directly in the browser with instant
                        console output validation.</p>
                </div>

                <div class="card">
                    <div class="card-icon" style="background:#ECFDF5; color:#10B981;"><i
                            class="fas fa-check-double"></i></div>
                    <h3 class="card-title">Automated Activity Evaluation</h3>
                    <p class="card-text">Submissions are evaluated against activity criteria to provide rapid code
                        assessment and scoring.</p>
                </div>

                <div class="card">
                    <div class="card-icon" style="background:#F0F9FF; color:#0EA5E9;"><i class="fas fa-users-cog"></i>
                    </div>
                    <h3 class="card-title">Teacher Management Portal</h3>
                    <p class="card-text">Instructors can manage class sections, upload course lectures, design quizzes,
                        and monitor student performance.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Interactive Sandbox Section ── -->
    <section class="section-padding" id="sandbox"
        style="background: var(--slate-50); border-y: 1px solid var(--slate-200);">
        <div class="container">
            <div class="section-header">
                <span class="section-subtitle">Live Demo</span>
                <h2 class="section-title">Visual Basic Code Sandbox</h2>
                <p class="section-desc">Select a snippet below to test Visual Basic code execution live.</p>
            </div>

            <div class="sandbox-container">
                <div class="sandbox-header">
                    <div class="sandbox-tabs">
                        <button class="sb-tab active" onclick="setSnippet('hello')">Hello World</button>
                        <button class="sb-tab" onclick="setSnippet('calc')">Basic Calculator</button>
                        <button class="sb-tab" onclick="setSnippet('loop')">For Loop</button>
                    </div>
                    <button class="btn-execute" onclick="executeSnippet()">
                        <i class="fas fa-play"></i> Run Output
                    </button>
                </div>
                <div class="sb-body">
                    <textarea id="sbInput" class="sb-code-input" spellcheck="false"></textarea>
                    <div class="sb-console">
                        <div>
                            <div
                                style="font-size:0.75rem; color:#64748B; margin-bottom:0.5rem; text-transform:uppercase; font-weight:700;">
                                Execution Output</div>
                            <div id="sbOutput" class="console-output">Click "Run Output" to execute...</div>
                        </div>
                        <div
                            style="font-size:0.78rem; color:#94A3B8; border-top: 1px solid var(--slate-800); padding-top: 0.5rem;">
                            Status: <span style="color:#10B981;">Ready</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Course Modules Section ── -->
    <section class="section-padding" id="curriculum">
        <div class="container">
            <div class="section-header">
                <span class="section-subtitle">Curriculum Outline</span>
                <h2 class="section-title">Course Modules & Topics</h2>
            </div>

            <div class="module-card-list">
                <div class="module-item active" onclick="toggleMod(this)">
                    <div class="module-head">
                        <div class="module-title-group">
                            <span class="mod-badge">Module 1</span>
                            <span class="mod-name">Introduction to Visual Basic Programming</span>
                        </div>
                        <i class="fas fa-chevron-down chevron-icon" style="color:var(--slate-400)"></i>
                    </div>
                    <div class="module-content">
                        Covers Visual Basic environment navigation, program structure, variable declarations (`Dim`),
                        data types (Integer, String, Boolean), and basic input/output statements.
                    </div>
                </div>

                <div class="module-item" onclick="toggleMod(this)">
                    <div class="module-head">
                        <div class="module-title-group">
                            <span class="mod-badge">Module 2</span>
                            <span class="mod-name">Control Structures & Decision Statements</span>
                        </div>
                        <i class="fas fa-chevron-down chevron-icon" style="color:var(--slate-400)"></i>
                    </div>
                    <div class="module-content">
                        Learn how to control program execution using `If...Then...Else` conditional branches, relational
                        operators, and `Select Case` evaluation structures.
                    </div>
                </div>

                <div class="module-item" onclick="toggleMod(this)">
                    <div class="module-head">
                        <div class="module-title-group">
                            <span class="mod-badge">Module 3</span>
                            <span class="mod-name">Iteration & Array Data Structures</span>
                        </div>
                        <i class="fas fa-chevron-down chevron-icon" style="color:var(--slate-400)"></i>
                    </div>
                    <div class="module-content">
                        Master loop control using `For...Next`, `Do While`, and `Do Until` statements. Includes
                        single-dimensional and multi-dimensional array manipulation.
                    </div>
                </div>

                <div class="module-item" onclick="toggleMod(this)">
                    <div class="module-head">
                        <div class="module-title-group">
                            <span class="mod-badge">Module 4</span>
                            <span class="mod-name">Windows Forms & Event-Driven Procedures</span>
                        </div>
                        <i class="fas fa-chevron-down chevron-icon" style="color:var(--slate-400)"></i>
                    </div>
                    <div class="module-content">
                        Understand Windows Forms control properties, Button `Click` events, TextBox inputs, Label
                        displays, and dialog `MsgBox` user notifications.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Footer ── -->
    <footer class="site-footer">
        <div class="footer-grid">
            <div
                style="display: flex; align-items: center; gap: 0.65rem; font-weight: 700; color: #fff; font-size: 1.1rem;">
                <img src="assets/logo.svg" alt="VB Explorer Logo"
                    style="width: 32px; height: 32px; border-radius: 6px;">
                VB Explorer Learning System
            </div>
            <div class="footer-nav">
                <a href="pages/auth/login.php">Portal Login</a>
                <a href="pages/auth/register.php">Register</a>
                <a href="#features">Features</a>
                <a href="#sandbox">Sandbox</a>
            </div>
        </div>
        <div class="copyright">
            © 2024 VB Explorer | Department of Information Technology Capstone Project.
        </div>
    </footer>

    <!-- ── JavaScript Logic ── -->
    <script>
        const codeSnippets = {
            hello: `Module Program\n    Sub Main()\n        Console.WriteLine("Hello, Visual Basic Student!")\n    End Sub\nEnd Module`,
            calc: `Module Program\n    Sub Main()\n        Dim num1 As Integer = 25\n        Dim num2 As Integer = 75\n        Dim sum As Integer = num1 + num2\n        Console.WriteLine("Result: " & sum)\n    End Sub\nEnd Module`,
            loop: `Module Program\n    Sub Main()\n        For i As Integer = 1 To 4\n            Console.WriteLine("Step " & i & ": VB Explorer Active")\n        Next\n    End Sub\nEnd Module`
        };

        function setSnippet(key) {
            const input = document.getElementById('sbInput');
            const tabs = document.querySelectorAll('.sb-tab');
            tabs.forEach(t => t.classList.remove('active'));

            if (key === 'hello') {
                tabs[0].classList.add('active');
                input.value = codeSnippets.hello;
            } else if (key === 'calc') {
                tabs[1].classList.add('active');
                input.value = codeSnippets.calc;
            } else if (key === 'loop') {
                tabs[2].classList.add('active');
                input.value = codeSnippets.loop;
            }
        }

        function executeSnippet() {
            const code = document.getElementById('sbInput').value;
            const output = document.getElementById('sbOutput');

            output.style.color = '#94A3B8';
            output.textContent = 'Running Visual Basic parser...';

            setTimeout(() => {
                output.style.color = '#10B981';
                if (code.includes('Hello,')) {
                    output.textContent = 'Hello, Visual Basic Student!';
                } else if (code.includes('num1 + num2') || code.includes('sum')) {
                    output.textContent = 'Result: 100';
                } else if (code.includes('For i As Integer')) {
                    output.textContent = 'Step 1: VB Explorer Active\nStep 2: VB Explorer Active\nStep 3: VB Explorer Active\nStep 4: VB Explorer Active';
                } else {
                    output.textContent = 'Program executed successfully.\nOutput: [Done]';
                }
            }, 400);
        }

        function toggleMod(element) {
            element.classList.toggle('active');
        }

        window.addEventListener('DOMContentLoaded', () => {
            setSnippet('hello');
        });
    </script>
</body>

</html>