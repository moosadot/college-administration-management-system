<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
include '../db.php';

$id = (int)$_GET['id'];
// Security: Faculty can only view their own profile unless they are admin
if (!$isAdmin && $id !== (int)$_SESSION['faculty']) {
    $id = (int)$_SESSION['faculty'];
}
$fRes = mysqli_query($conn, "SELECT * FROM faculty WHERE id=$id");
$faculty = mysqli_fetch_assoc($fRes);

if (!$faculty) { header("Location: view_faculty.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($faculty['name']) ?> – Profile</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        <?php if(isset($_GET['iframe'])): ?>
        .sidebar, .topbar { display:none !important; }
        .main-content { padding: 0 !important; display: flex !important; align-items: center !important; justify-content: center !important; height: 100vh !important; overflow: hidden !important;}
        .profile-card { border-radius: 0 !important; border: none !important; background: transparent !important; backdrop-filter: none !important; box-shadow: none !important; width: 100% !important; max-width: 100% !important; padding: 20px !important; margin: 0 auto !important; }
        body { background: transparent !important; }
        .liquid-bg { display: none !important; }
        .glass-app-container { background: transparent !important; border: none !important;}
        <?php endif; ?>
        
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --sidebar-w:    260px;
            --text-main:    #ffffff;
            --text-muted:   rgba(255, 255, 255, 0.65);
        }

        html, body {
            height: 100vh; 
            width: 100vw;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            overflow: hidden; 
            margin: 0; 
            padding: 0;
            background: #0d0f12;
        }

        /* --- LIQUID BACKGROUND (Monochrome Grey Theme) --- */
        .liquid-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0d0f12; z-index: 0; overflow: hidden; }
        .liquid-blob { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.7; animation: liquidFlow 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1); }
        .blob-1 { width: 55vw; height: 55vw; background: #2f3542; top: -10vw; left: -10vw; }
        .blob-2 { width: 45vw; height: 45vw; background: #57606f; bottom: -10vw; right: -5vw; animation-delay: -5s; }
        .blob-3 { width: 45vw; height: 45vw; background: #1e222b; top: 40vh; left: 30vw; animation-delay: -10s; }
        .blob-4 { width: 35vw; height: 35vw; background: #4b5261; bottom: 20vh; left: -5vw; animation-delay: -15s; }

        @keyframes liquidFlow {
            0%   { transform: translate(0, 0) scale(1) rotate(0deg); }
            50%  { transform: translate(5vw, 10vh) scale(1.1) rotate(45deg); }
            100% { transform: translate(-5vw, -5vh) scale(0.9) rotate(90deg); }
        }

        /* Full-screen application container */
        .glass-app-container { position: relative; z-index: 2; width: 100vw; height: 100vh; display: flex; background: transparent; overflow: hidden; }

        /* SIDEBAR STYLING */
        .sidebar { width: var(--sidebar-w) !important; background: rgba(10, 10, 15, 0.2) !important; border-right: 1px solid rgba(255, 255, 255, 0.05) !important; backdrop-filter: blur(40px) saturate(120%) !important; -webkit-backdrop-filter: blur(40px) saturate(120%) !important; padding: 32px 24px !important; flex-shrink: 0; overflow-y: auto; display: flex !important; flex-direction: column !important; box-shadow: 5px 0 20px rgba(0,0,0,0.1) !important; }
        .sidebar::-webkit-scrollbar { display: none; }
        .sidebar-brand { border-bottom: none !important; margin-bottom: 8px !important; padding: 0 !important; display: flex !important; align-items: center !important; gap: 12px !important; }
        .sidebar .brand-text strong { font-size: 14px !important; letter-spacing: 0 !important; text-transform: none !important; color: #fff !important; font-family: 'Inter', sans-serif !important; }
        .sidebar .brand-text span { display: none !important; }
        .sidebar .brand-icon { width: 36px !important; height: 36px !important; flex-shrink:0 !important; display:flex !important; }
        .sidebar .brand-icon img { width: 100% !important; height: 100% !important; border-radius: 50% !important; border: none !important; box-shadow: none !important; filter: none !important; object-fit: contain !important; }
        .sidebar .nav-label { font-size: 11px !important; text-transform: uppercase !important; letter-spacing: 1.5px !important; color: rgba(255,255,255,0.4) !important; font-weight: 700 !important; padding: 16px 12px 8px !important; display: block !important; }
        .sidebar .nav-link { display: flex !important; align-items: center !important; padding: 12px 14px !important; font-size: 13px !important; color: rgba(255,255,255,0.7) !important; border-radius: 12px !important; gap: 12px !important; font-weight: 500 !important; margin-bottom: 4px !important; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important; text-decoration: none !important; }
        .sidebar .nav-link i { width: 18px !important; font-size: 14px !important; text-align: center !important; }
        .sidebar .nav-link.active { background: rgba(255,255,255,0.1) !important; color: #ffffff !important; border: 1px solid rgba(255,255,255,0.1) !important; box-shadow: inset 0 0 10px rgba(255,255,255,0.02) !important; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.08) !important; color: #ffffff !important; }

        /* Main Content */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; overflow-x: hidden; }
        .main-content::-webkit-scrollbar { display: none; }
        
        .topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:32px; width: 100%; max-width: 500px;}
        .topbar-left { display:flex; align-items:center; }
        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 16px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }
        .page-title h2 { font-size:24px; font-weight:700; color:#fff; display:flex; align-items:center;}

        /* Profile Card */
        .profile-card { width: 100%; max-width: 500px; background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 24px; padding: 40px; text-align: center; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); margin: 0 auto;}
        
        .profile-img { width: 120px; height: 120px; border-radius: 20px; object-fit: cover; margin-bottom: 24px; border: 1px solid rgba(255,255,255,0.2); }
        .name { font-size: 24px; font-weight: 700; margin-bottom: 8px; color: #fff;}
        .dept-badge { font-size: 11px; color: rgba(255,255,255,0.7); font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 24px; display: inline-block; padding: 6px 16px; border-radius: 20px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); }
        
        .info-grid { display: grid; grid-template-columns: 1fr; gap: 16px; text-align: left; background: rgba(255,255,255,0.02); padding: 24px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); }
        .info-item { display: flex; align-items: center; gap: 16px; }
        .info-item i { color: rgba(255,255,255,0.4); width: 20px; font-size: 16px; text-align: center;}
        .info-item span { font-size: 14px; color: rgba(255,255,255,0.9); font-weight: 500; }
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
    <div class="liquid-blob blob-4"></div>
</div>

<div class="glass-app-container">
    <?php 
    if(!isset($_GET['iframe'])) {
        ob_start();
        $relPath = "../"; 
        include '../includes/sidebar.php'; 
        $sidebarHtml = ob_get_clean();
        echo $sidebarHtml;
    }
    ?>

    <main class="main-content">
        <?php if(!isset($_GET['iframe'])): ?>
        <div class="topbar">
            <div class="topbar-left">
                <a href="<?= $isAdmin ? 'view_faculty.php' : 'dashboard.php' ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                <div class="page-title">
                    <h2>Faculty Profile 
                        <form action="/college_admin_system/set_course.php" method="POST" style="display:inline-flex; align-items:center; margin-left:12px; vertical-align:middle; margin-bottom:0;">
    <input type="hidden" name="return_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
    <select name="course" onchange="this.form.submit()" style="appearance:none; -webkit-appearance:none; font-size:14px; padding:6px 32px 6px 16px; border-radius:12px; background: rgba(255,255,255,0.05) url('data:image/svg+xml;utf8,<svg fill=%22%23ffffff%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/></svg>') no-repeat right 8px center; border:1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.8); font-family:'Inter', sans-serif; font-weight:600; outline:none; cursor:pointer; backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); transition: 0.2s;">
        <?php $currCourse = $_SESSION['active_course'] ?? 'All'; ?>
        <option value="All" style="color:#000;" <?= $currCourse === 'All' || $currCourse === 'Both' ? 'selected' : '' ?>>All Courses</option>
        <option value="BCA" style="color:#000;" <?= $currCourse === 'BCA' ? 'selected' : '' ?>>BCA</option>
        <option value="BBA" style="color:#000;" <?= $currCourse === 'BBA' ? 'selected' : '' ?>>BBA</option>
        <option value="BCom" style="color:#000;" <?= $currCourse === 'BCom' ? 'selected' : '' ?>>BCom</option>
    </select>
</form>
                    </h2>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="profile-card">
            <img src="<?= !empty($faculty['profile_image']) ? '../uploads/faculty/'.$faculty['profile_image'] : 'https://ui-avatars.com/api/?name='.urlencode($faculty['name']).'&background=random&color=fff&size=256' ?>" class="profile-img">
            <h2 class="name"><?= htmlspecialchars($faculty['name']) ?></h2>
            <span class="dept-badge"><?= htmlspecialchars($faculty['department']) ?></span>
            
            <div class="info-grid">
                <div class="info-item"><i class="fas fa-briefcase"></i> <span><?= htmlspecialchars($faculty['designation']) ?></span></div>
                <div class="info-item"><i class="fas fa-envelope"></i> <span><?= htmlspecialchars($faculty['email']) ?></span></div>
                <div class="info-item"><i class="fas fa-phone"></i> <span><?= htmlspecialchars($faculty['contact']) ?></span></div>
                <div class="info-item"><i class="fas fa-calendar-alt"></i> <span style="font-size:12.5px; color:rgba(255,255,255,0.5)">Member since <?= date('M Y', strtotime($faculty['created_at'])) ?></span></div>
            </div>
        </div>
    </main>
</div>

</body>
</html>




