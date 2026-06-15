<?php
// Shared sidebar + style for student pages
$current_page = basename($_SERVER['PHP_SELF']);
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#FAFAFF;display:flex;min-height:100vh;color:#14172B}
.sidebar{width:210px;min-height:100vh;background:linear-gradient(180deg,#6A5AE0 0%,#7B61FF 60%,#4F8CFF 100%);display:flex;flex-direction:column;position:fixed;left:0;top:0;z-index:100}
.sb-brand{padding:1.25rem 1rem 1rem;border-bottom:1px solid rgba(255,255,255,.12)}
.sb-vb{width:38px;height:38px;background:#fff;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:.95rem;color:#6A5AE0;margin-bottom:.4rem}
.sb-brand h2{color:#fff;font-size:.9rem;font-weight:700}
.sb-brand p{color:rgba(255,255,255,.5);font-size:.65rem;text-transform:uppercase;letter-spacing:.08em}
.sb-profile{padding:.85rem 1rem;border-bottom:1px solid rgba(255,255,255,.1);display:flex;align-items:center;gap:.65rem}
.sb-avatar{width:36px;height:36px;border-radius:50%;background:#F3F0FF;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;color:#6A5AE0;flex-shrink:0}
.sb-pname{display:block;font-size:.8rem;color:#fff;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px}
.sb-psec{font-size:.68rem;color:rgba(255,255,255,.5)}
.sb-nav{padding:.75rem 0;flex:1;display:flex;flex-direction:column;gap:.1rem}
.nav-item{display:flex;align-items:center;gap:.65rem;padding:.68rem 1.1rem;color:rgba(255,255,255,.72);font-size:.82rem;font-weight:500;text-decoration:none;transition:all .2s;border-left:3px solid transparent}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,.1);color:#fff;border-left-color:#fff}
.nav-item i{width:16px;font-size:.82rem}
.sb-footer{padding:1rem;border-top:1px solid rgba(255,255,255,.12)}
.sb-footer a{display:flex;align-items:center;gap:.5rem;color:rgba(255,255,255,.6);font-size:.8rem;text-decoration:none}
.sb-footer a:hover{color:#fff}
.main{margin-left:210px;flex:1;display:flex;flex-direction:column;min-height:100vh}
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
</style>

<aside class="sidebar">
    <div class="sb-brand">
        <div class="sb-vb">VB</div>
        <h2>VB Explorer</h2>
        <p>Student Portal</p>
    </div>
    <div class="sb-profile">
        <div class="sb-avatar"><?= $initials ?? '?' ?></div>
        <div>
            <span class="sb-pname"><?= htmlspecialchars($student_name ?? 'Student') ?></span>
            <span class="sb-psec"><?= htmlspecialchars($student_sec ?? '') ?></span>
        </div>
    </div>
    <nav class="sb-nav">
        <a href="/capstone/pages/student/dashboard.php"     class="nav-item <?= $current_page==='dashboard.php'?'active':'' ?>"><i class="fas fa-th-large"></i> Dashboard</a>
        <a href="/capstone/pages/student/my_courses.php"    class="nav-item <?= $current_page==='my_courses.php'?'active':'' ?>"><i class="fas fa-book-open"></i> My Section</a>

    </nav>
    <div class="sb-footer">
        <a href="/capstone/pages/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Log Out</a>
    </div>
</aside>
