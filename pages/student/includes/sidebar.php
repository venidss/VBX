<?php
// Shared sidebar + style for student pages
$current_page = basename($_SERVER['PHP_SELF']);
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#FAFAFF;display:flex;min-height:100vh;color:#14172B}
.sidebar{width:76px;min-height:100vh;background:linear-gradient(180deg,#6A5AE0 0%,#7B61FF 60%,#4F8CFF 100%);display:flex;flex-direction:column;position:fixed;left:0;top:0;z-index:1000;transition:width 0.3s cubic-bezier(0.4, 0, 0.2, 1);overflow:hidden;white-space:nowrap;}
.sidebar:hover{width:220px;box-shadow:4px 0 24px rgba(0,0,0,0.15);}
.sb-brand{padding:1.25rem 1rem 1rem;border-bottom:1px solid rgba(255,255,255,.12);display:flex;align-items:center;gap:12px;}
.sb-vb{width:38px;height:38px;background:#fff;border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.95rem;color:#6A5AE0;flex-shrink:0;margin-left:2px;}
.sb-brand-text{display:flex;flex-direction:column;opacity:0;transition:opacity 0.2s;}
.sidebar:hover .sb-brand-text{opacity:1;transition-delay:0.1s;}
.sb-brand h2{color:#fff;font-size:.9rem;font-weight:700}
.sb-brand p{color:rgba(255,255,255,.5);font-size:.65rem;text-transform:uppercase;letter-spacing:.08em}
.sb-profile{padding:.85rem 1rem;border-bottom:1px solid rgba(255,255,255,.1);display:flex;align-items:center;gap:12px;}
.sb-avatar{width:36px;height:36px;border-radius:50%;background:#F3F0FF;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;color:#6A5AE0;flex-shrink:0;margin-left:3px;}
.sb-pinfo{display:flex;flex-direction:column;opacity:0;transition:opacity 0.2s;}
.sidebar:hover .sb-pinfo{opacity:1;transition-delay:0.1s;}
.sb-pname{display:block;font-size:.8rem;color:#fff;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px}
.sb-psec{font-size:.68rem;color:rgba(255,255,255,.5)}
.sb-nav{padding:.75rem 0;flex:1;display:flex;flex-direction:column;gap:.2rem}
.nav-item{display:flex;align-items:center;gap:12px;padding:.8rem 1rem;color:rgba(255,255,255,.72);font-size:.85rem;font-weight:500;text-decoration:none;transition:all .2s;border-left:3px solid transparent}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,.1);color:#fff;border-left-color:#fff}
.nav-item i{width:24px;font-size:1rem;text-align:center;flex-shrink:0;margin-left:5px;}
.nav-item span{opacity:0;transition:opacity 0.2s;}
.sidebar:hover .nav-item span{opacity:1;transition-delay:0.1s;}
.sb-footer{padding:1rem 0;border-top:1px solid rgba(255,255,255,.12)}
.sb-footer a{display:flex;align-items:center;gap:12px;color:rgba(255,255,255,.6);font-size:.85rem;text-decoration:none;padding:0 1rem;}
.sb-footer a i{width:24px;text-align:center;flex-shrink:0;margin-left:5px;}
.sb-footer a span{opacity:0;transition:opacity 0.2s;}
.sidebar:hover .sb-footer a span{opacity:1;transition-delay:0.1s;}
.sb-footer a:hover{color:#fff}
.main{margin-left:76px;flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);}
.topbar{background:#fff;padding:.85rem 1.75rem;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #E6E9FF;position:sticky;top:0;z-index:50;box-shadow:0 1px 4px rgba(106,90,224,.06)}
.topbar-left h1{font-size:1rem;font-weight:700;color:#14172B}
.topbar-left p{font-size:.78rem;color:#5A5980;margin-top:.1rem}
.btn-logout{background:linear-gradient(135deg,#6A5AE0,#4F8CFF);color:#fff;border:none;border-radius:8px;padding:.4rem .95rem;font-size:.8rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;display:flex;align-items:center;gap:.4rem;text-decoration:none}
.btn-logout:hover{opacity:.88;color:#fff}
.content{padding:1.5rem 1.75rem;flex:1}
.panel{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(106,90,224,.08);overflow:hidden;margin-bottom:1.25rem;border:1.5px solid #E6E9FF}
.panel-header{padding:.9rem 1.25rem;border-bottom:1px solid #E6E9FF;display:flex;align-items:center;justify-content:space-between}
.panel-header h3{font-size:.92rem;font-weight:700;color:#14172B;display:flex;align-items:center;gap:.5rem}
.panel-header h3 i{color:#6A5AE0}
.panel-body{padding:1.25rem}
.page-head{margin-bottom:1.25rem}
.page-head h1{font-size:1.15rem;font-weight:700;color:#14172B}
.page-head p{font-size:.82rem;color:#5A5980;margin-top:.2rem}
.btn-green{background:linear-gradient(135deg,#6A5AE0,#4F8CFF);color:#fff;border:none;border-radius:9px;padding:.6rem 1.2rem;font-size:.85rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;display:inline-flex;align-items:center;gap:.45rem;transition:opacity .2s;text-decoration:none}
.btn-green:hover{opacity:.88;color:#fff}
.empty-state{text-align:center;padding:2.5rem;color:#5A5980}
.empty-state i{font-size:2.5rem;margin-bottom:.75rem;display:block;opacity:.35}
.empty-state p{font-size:.85rem}
.flash{padding:.6rem .9rem;border-radius:8px;font-size:.82rem;margin-top:.75rem;display:flex;align-items:center;gap:.5rem}
.flash.success{background:#F3F0FF;border:1px solid #E6E9FF;color:#6A5AE0}
.flash.error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
    /* GLOBAL RESPONSIVE RULES */
    @media (max-width: 768px) {
        /* CRITICAL: Force scrolling on mobile (many pages use overflow:hidden) */
        html, body { overflow: auto !important; height: auto !important; }
        .main { height: auto !important; overflow: auto !important; margin-left: 0 !important; margin-bottom: 65px !important; }
        .content { overflow: auto !important; padding: 1rem !important; }
        .left-col { overflow: visible !important; padding-right: 0 !important; }
        
        /* Mobile Bottom Navigation */
        .sidebar { width: 100%; height: 65px; min-height: auto; top: auto; bottom: 0; flex-direction: row; border-top: 1px solid rgba(255,255,255,0.12); z-index: 9999; overflow: visible; }
        .sidebar:hover { width: 100%; box-shadow: 0 -4px 12px rgba(0,0,0,0.15); }
        .sb-brand, .sb-profile, .sb-footer { display: none; }
        .sb-nav { padding: 0; flex-direction: row; justify-content: space-around; align-items: center; width: 100%; overflow-x: auto; }
        .nav-item { flex-direction: column; gap: 4px; padding: 8px 4px; font-size: 0.65rem; border-left: none; border-top: 3px solid transparent; flex: 1; text-align: center; justify-content: center; min-width: 70px; }
        .nav-item i { margin-left: 0; font-size: 1.2rem; }
        .nav-item span { opacity: 1 !important; display: block; white-space: normal; line-height: 1.1; }
        .sidebar:hover .nav-item span { opacity: 1; }
        .nav-item:hover, .nav-item.active { border-left: none; border-top-color: #fff; background: rgba(255,255,255,0.1); }
        
        /* Topbar */
        .topbar { flex-direction: column; align-items: flex-start; gap: 10px; padding: 1rem; position: relative; }
        #topbarLinks { width: 100%; display: flex; flex-wrap: wrap; gap: 5px; justify-content: flex-start; }
        
        /* Convert ALL Grids to single column on mobile */
        .dash-body, .dash-stats, .dashboard-stats, .grid-container, .courses-grid, .nav-cards, .badges-grid { grid-template-columns: 1fr !important; }
        .stats-mini { grid-template-columns: repeat(2, 1fr) !important; }
        .flex-row { flex-direction: column !important; }
        
        /* Tables */
        table, .table-wrap { display: block; overflow-x: auto; white-space: nowrap; width: 100%; }
        .panel { overflow-x: hidden; }
        .panel-body { overflow-x: auto; }
        
        /* Card & Panel tweaks */
        .panel-header { flex-direction: column; gap: 8px; align-items: flex-start; }
        .page-head h1 { font-size: 1rem; }
        
        /* Form adjustments */
        .enroll-input-row { flex-direction: column; }
        .enroll-input-row input { width: 100%; }
    }
</style>

<aside class="sidebar">
    <div class="sb-brand">
        <div class="sb-vb">VB</div>
        <div class="sb-brand-text">
            <h2>VB Explorer</h2>
            <p>Student Portal</p>
        </div>
    </div>
    <div class="sb-profile">
        <div class="sb-avatar"><?= $initials ?? '?' ?></div>
        <div class="sb-pinfo">
            <span class="sb-pname"><?= htmlspecialchars($student_name ?? 'Student') ?></span>
            <span class="sb-psec"><?= htmlspecialchars($student_sec ?? '') ?></span>
        </div>
    </div>
    <nav class="sb-nav">
        <a href="/capstone/pages/student/dashboard.php"     class="nav-item <?= $current_page==='dashboard.php'?'active':'' ?>"><i class="fas fa-th-large"></i> <span>Dashboard</span></a>
        <a href="/capstone/pages/student/my_courses.php"    class="nav-item <?= $current_page==='my_courses.php'?'active':'' ?>"><i class="fas fa-book-open"></i> <span>My Section</span></a>

    </nav>
    <div class="sb-footer">
        <a href="/capstone/pages/auth/logout.php"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a>
    </div>
</aside>
