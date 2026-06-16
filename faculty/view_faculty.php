<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

// Delete faculty
if (isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    mysqli_query($conn, "DELETE FROM faculty WHERE id=$id");
    header("Location: view_faculty.php?toast=deleted");
    exit;
}

// Bulk Delete
if (isset($_POST['bulk_delete']) && !empty($_POST['faculty_ids'])) {
    $ids = array_map('intval', $_POST['faculty_ids']);
    $id_list = implode(',', $ids);
    mysqli_query($conn, "DELETE FROM faculty WHERE id IN ($id_list)");
    header("Location: view_faculty.php?toast=bulk_deleted");
    exit;
}

// Language subjects that are cross-course (appear on every course page)
$language_subjects = ['English', 'Hindi', 'Kannada', 'Sanskrit', 'Tamil', 'Telugu', 'Marathi', 'Urdu', 'French', 'German'];
$lang_safe = array_map(fn($s) => "'" . mysqli_real_escape_string($conn, $s) . "'", $language_subjects);
$lang_in = implode(',', $lang_safe);

$cond = "";
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both' && $_SESSION['active_course'] !== 'All') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    // Include course-specific faculty AND all language-subject faculty
    $cond = "WHERE department = '$sc_safe' OR department IN ($lang_in)";
}

// Clear All Faculty for active course
if (isset($_POST['clear_all'])) {
    mysqli_query($conn, "DELETE FROM faculty $cond");
    header("Location: view_faculty.php?toast=cleared");
    exit;
}

// Export Excel (CSV)
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="faculty_list.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Name', 'Department', 'Designation', 'Contact', 'Email']);
    $ex_res = mysqli_query($conn, "SELECT name, department, designation, contact, email FROM faculty $cond");
    while ($r = mysqli_fetch_assoc($ex_res)) fputcsv($output, $r);
    fclose($output);
    exit;
}

$res = mysqli_query($conn, "SELECT * FROM faculty $cond ORDER BY name ASC");
$total = mysqli_num_rows($res);

// Department counts for summary
$bca_c = mysqli_query($conn, "SELECT COUNT(*) as c FROM faculty WHERE department='BCA'");
$bca = mysqli_fetch_assoc($bca_c)['c'];
$bba_c = mysqli_query($conn, "SELECT COUNT(*) as c FROM faculty WHERE department='BBA'");
$bba = mysqli_fetch_assoc($bba_c)['c'];
$btech_c = mysqli_query($conn, "SELECT COUNT(*) as c FROM faculty WHERE department='B.Tech'");
$btech = mysqli_fetch_assoc($btech_c)['c'];

$toast = $_GET['toast'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty – Nova Crest University</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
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

        /* SIDEBAR STYLING - Minimal and elegant */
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
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; scrollbar-gutter: stable; overflow-x: hidden; min-height: 0; }
        .main-content::-webkit-scrollbar { display: none; }

        /* Table */
        .table-panel { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 20px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); overflow-y: auto; overflow-x: auto; flex: 1; min-height: 0; }
        .table-panel::-webkit-scrollbar { display: none; }
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }
        .header-actions { display: flex; align-items: center; gap: 12px; }

        .btn { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; border-radius:20px; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.02); color:rgba(255,255,255,0.8); font-family: 'Inter', sans-serif;}
        .btn:hover { background:rgba(255,255,255,0.08); color:#fff; }
        .btn-purple { background:rgba(129, 140, 248, 0.2); border-color:rgba(129, 140, 248, 0.4); color:#fff; }
        .btn-purple:hover { background:rgba(129, 140, 248, 0.3); transform:translateY(-2px); box-shadow:0 4px 15px rgba(129, 140, 248, 0.2); }
        .btn-green { background:rgba(16, 185, 129, 0.2); border-color:rgba(16, 185, 129, 0.4); color:#fff; }
        .btn-green:hover { background:rgba(16, 185, 129, 0.3); transform:translateY(-2px); box-shadow:0 4px 15px rgba(16, 185, 129, 0.2); }
        .btn-red { background:rgba(239, 68, 68, 0.2); border-color:rgba(239, 68, 68, 0.4); color:#fff; }
        .btn-red:hover { background:rgba(239, 68, 68, 0.3); transform:translateY(-2px); box-shadow:0 4px 15px rgba(239, 68, 68, 0.2); }
        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Mini Stats */
        .metrics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 24px; }
        .metric-card { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 20px; padding: 20px 24px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2), inset 0 0 20px rgba(255,255,255,0.02); display: flex; flex-direction: column; transition: transform 0.3s; }
        .metric-card:hover { transform: translateY(-5px); }
        .metric-card p { font-size: 12px; color: rgba(255,255,255,0.6); margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .metric-card h2 { font-size: 28px; font-weight: 700; color: #fff; line-height: 1; }

        /* Search & Actions */
        .search-wrap { display: flex; align-items: center; gap: 10px; margin-bottom: 24px; }
        .search-box { flex: 1; position: relative; }
        .search-box i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.4); font-size: 14px; pointer-events: none; }
        .search-box input { width: 100%; padding: 12px 16px 12px 42px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.03); backdrop-filter: blur(20px); color: var(--text-main); font-family: 'Inter', sans-serif; font-size: 14px; outline: none; transition: border-color 0.2s, background 0.2s; }
        .search-box input::placeholder { color: rgba(255,255,255,0.4); }
        .search-box input:focus { border-color: rgba(129, 140, 248, 0.5); background: rgba(255,255,255,0.06); }

        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: rgba(255,255,255,0.5); padding: 16px 20px; text-align: left; background: rgba(255,255,255,0.02); border-bottom: 1px solid rgba(255,255,255,0.05); }
        tbody tr { transition: background 0.2s; border-bottom: 1px solid rgba(255,255,255,0.05); }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: rgba(255,255,255,0.04); }
        tbody td { padding: 16px 20px; font-size: 14px; color: rgba(255,255,255,0.9); vertical-align: middle; }
        
        .faculty-cell { display: flex; align-items: center; gap: 14px; }
        .avatar-wrap { position: relative; display: inline-block; flex-shrink: 0; }
        .avatar-img { width: 40px; height: 40px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.1); object-fit: cover; }
        .faculty-name { font-weight: 600; color: #fff; }
        
        .pwd-cell { display:flex; align-items:center; gap:8px; background:rgba(255,255,255,0.03); padding:8px 14px; border-radius:12px; border:1px solid rgba(255,255,255,0.08); width:fit-content; }
        .pwd-text { font-family:'monospace'; font-size:13px; color:rgba(255,255,255,0.6); letter-spacing:1.5px; }
        .pwd-hidden { -webkit-text-security: disc; }
        .pwd-toggle { background:none; border:none; color:rgba(255,255,255,0.5); cursor:pointer; font-size:13px; transition:color 0.2s; }
        .pwd-toggle:hover { color:#fff; }

        .btn-del { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:10px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:rgba(255,255,255,0.7); cursor:pointer; font-size:14px; transition:all 0.2s; text-decoration:none; }
        .btn-del:hover { background:rgba(255,255,255,0.15); color:#fff; transform:translateY(-2px); }
        .btn-del-red:hover { background:rgba(239, 68, 68, 0.2); color:#ef4444; border-color:rgba(239, 68, 68, 0.3); }

        .cyber-check { appearance: none; width: 18px; height: 18px; border: 2px solid rgba(255,255,255,0.3); border-radius: 4px; background: rgba(255,255,255,0.05); cursor: pointer; position: relative; transition: all 0.2s; margin:0; }
        .cyber-check:checked { background: #818cf8; border-color: #818cf8; }
        .cyber-check:checked::after { content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900; color: #fff; font-size: 11px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); }
        .faculty-cb { opacity: 0; pointer-events: none; }
        .selection-mode .faculty-cb, .faculty-cb:checked, tr:hover .faculty-cb { opacity: 1; pointer-events: auto; }
        .selection-mode tbody tr:not(.selected) { opacity: 0.5; }
        .selection-mode tbody tr.selected { background: rgba(129, 140, 248, 0.1) !important; }

        .bulk-info { display: flex; align-items: center; gap: 15px; background: rgba(129, 140, 248, 0.15); padding: 10px 20px; border-radius: 20px; border: 1px solid rgba(129, 140, 248, 0.3); font-size: 13px; font-weight: 600; color: #fff; animation: slideInRight 0.3s ease-out; }
        @keyframes slideInRight { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }

        /* Modals */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(15px); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal { background: rgba(20, 20, 25, 0.85); padding: 40px; border-radius: 24px; width: 400px; text-align: center; border: 1px solid rgba(255,255,255,0.15); border-top: 1px solid rgba(255,255,255,0.3); box-shadow: 0 20px 50px rgba(0,0,0,0.5); backdrop-filter: blur(20px); }
        .modal-profile { width: 600px !important; height: 700px !important; padding: 0 !important; display: flex; flex-direction: column; overflow: hidden; }
        .modal h3 { color: #fff; margin-bottom: 12px; font-size: 22px; font-weight: 700; }
        .modal p { font-size: 14px; color: rgba(255,255,255,0.6); margin-bottom: 28px; line-height: 1.6; }
        .modal-btns { display: flex; gap: 12px; justify-content: center; }
        .modal-btns button { padding: 12px 24px; border-radius: 12px; border: none; cursor: pointer; font-family: 'Inter'; font-weight: 600; font-size: 14px; width: 48%; transition: all 0.3s; }
        .btn-cancel { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); }
        .btn-cancel:hover { background: rgba(255,255,255,0.15); }
        .btn-confirm-del { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); }
        .btn-confirm-del:hover { background: rgba(239, 68, 68, 0.3); transform: translateY(-2px); box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2); }

        /* Toasts */
        .toast { position: fixed; top: 24px; left: 50%; transform: translateX(-50%); z-index: 99999; display: flex; align-items: center; gap: 10px; padding: 14px 20px; border-radius: 16px; font-size: 14px; font-weight: 600; box-shadow: 0 10px 30px rgba(0,0,0,0.3); animation: toastIn 0.4s ease forwards, toastOut 0.4s 2.8s ease forwards; pointer-events: none; background: rgba(20, 20, 25, 0.9); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); }
        .toast-red { color: #ef4444; border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.1); }
        @keyframes toastIn { from { opacity: 0; transform: translate(-50%, -20px); } to { opacity: 1; transform: translate(-50%, 0); } }
        @keyframes toastOut { from { opacity: 1; transform: translate(-50%, 0); } to { opacity: 0; transform: translate(-50%, -10px); visibility: hidden; } }
        
        .badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; }
        .badge-dept { background:rgba(129, 140, 248, 0.15); color:#818cf8; border:1px solid rgba(129, 140, 248, 0.3); }

        tbody tr{cursor:pointer; transition:background 0.18s;border-bottom:1px solid rgba(255,255,255,0.05);}
        .no-trigger{position:relative; z-index:10; cursor:default !important;}

        @media(max-width:700px){.main-content{padding:20px 14px;}.metrics-grid{grid-template-columns:1fr 1fr;}thead th:nth-child(4),tbody td:nth-child(4){display:none;}}
    </style>
</head>
<body>

    <div class="liquid-bg">
        <div class="liquid-blob blob-1"></div>
        <div class="liquid-blob blob-2"></div>
        <div class="liquid-blob blob-3"></div>
        <div class="liquid-blob blob-4"></div>
    </div>

    <?php if ($toast === 'deleted'): ?>
        <div class="toast toast-red"><i class="fas fa-trash-can"></i> Faculty deleted successfully.</div>
    <?php elseif ($toast === 'cleared'): ?>
        <div class="toast toast-red"><i class="fas fa-trash-can"></i> All faculty cleared.</div>
    <?php elseif ($toast === 'bulk_deleted'): ?>
        <div class="toast toast-red"><i class="fas fa-trash-can"></i> Selected faculty deleted.</div>
    <?php endif; ?>

    <!-- Clear All Modal -->
    <div class="modal-overlay" id="modalClear">
        <div class="modal">
            <div style="font-size:40px; margin-bottom:15px;">⚠️</div>
            <h3>Clear All Faculty?</h3>
            <p>This will permanently remove all faculty members in the current view. Are you absolutely sure?</p>
            <form method="POST">
                <input type="hidden" name="clear_all" value="1">
                <div class="modal-btns">
                    <button type="button" class="btn-cancel" onclick="closeModal('modalClear')">Cancel</button>
                    <button type="submit" class="btn-confirm-del">Yes, Clear All</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal-overlay" id="modalDelete">
        <div class="modal">
            <div style="font-size:40px; margin-bottom:15px;">🗑️</div>
            <h3>Delete Faculty?</h3>
            <p>This will permanently remove the faculty member and all their records.</p>
            <form method="POST">
                <input type="hidden" name="delete_id" id="deleteIdInput">
                <div class="modal-btns">
                    <button type="button" class="btn-cancel" onclick="closeModal('modalDelete')">Cancel</button>
                    <button type="submit" class="btn-confirm-del">Yes, Delete</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Profile Preview Modal -->
    <div class="modal-overlay" id="modalProfile">
        <div class="modal modal-profile">
            <div style="flex: 1; position: relative; background: #0d0f12;">
                <iframe id="profileFrame" style="width: 100%; height: 100%; border: none; background: transparent;"></iframe>
            </div>
            <div style="background: rgba(255,255,255,0.02); padding: 16px; border-top: 1px solid rgba(255,255,255,0.1); text-align: center;">
                <button type="button" class="btn btn-purple" style="display:inline-flex; width: auto;" onclick="closeModal('modalProfile')">Close Profile</button>
            </div>
        </div>
    </div>

    <div class="glass-app-container">
        <?php 
        ob_start();
        $relPath = "../"; 
        include '../includes/sidebar.php'; 
        $sidebarHtml = ob_get_clean();
        echo $sidebarHtml;
        ?>

        <main class="main-content">
            <div class="header-section">
                <div class="header-info">
                    <h1 style="display:flex; align-items:center;">
                        <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                        Faculty 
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
                    </h1>
                    <p style="margin-left:52px;">All registered staff — <?= $total ?> total</p>
                </div>
                <div class="header-actions" id="defaultActions">
                    <a href="?export=1" class="btn btn-green"><i class="fas fa-file-excel"></i> Export</a>
                    <button class="btn btn-red" onclick="openModal('modalClear')"><i class="fas fa-trash"></i> Clear All</button>
                    <a href="add_faculty.php" class="btn btn-purple"><i class="fas fa-plus"></i> Add Faculty</a>
                </div>
                <div class="header-actions" id="bulkActions" style="display: none; align-items: center; gap: 15px;">
                    <div class="bulk-info"><span id="bulkCount">0</span> selected</div>
                    <button type="submit" form="bulkForm" name="bulk_delete" class="btn btn-red"><i class="fas fa-trash"></i> Delete Selected</button>
                    <button type="button" class="btn" onclick="clearSelection()">Cancel</button>
                </div>
            </div>

            <div class="metrics-grid">
                <div class="metric-card"><p>Total Faculty</p><h2><?= $total ?></h2></div>
                <div class="metric-card"><p>BCA</p><h2 style="color:#818cf8;"><?= $bca ?></h2></div>
                <div class="metric-card"><p>BBA</p><h2 style="color:#60a5fa;"><?= $bba ?></h2></div>
                <div class="metric-card"><p>B.Tech</p><h2 style="color:#10b981;"><?= $btech ?></h2></div>
            </div>

            <div class="search-wrap">
                <div class="search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="searchInput" placeholder="Search by name, department or designation...">
                </div>
            </div>

            <div class="table-panel">
                <table id="facultyTable">
                    <thead>
                        <tr>
                            <th style="width: 40px; padding-left: 24px;"></th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Contact</th>
                            <th>Password</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <form method="POST" id="bulkForm">
                        <?php while ($row = mysqli_fetch_assoc($res)): ?>
                        <tr onclick="if(!event.target.closest('.no-trigger')) openProfileModal(<?= $row['id'] ?>)">
                            <td class="no-trigger" style="padding-left: 24px;"><input type="checkbox" name="faculty_ids[]" value="<?= $row['id'] ?>" class="cyber-check faculty-cb" form="bulkForm"></td>
                            <td>
                                <div class="faculty-cell">
                                    <img src="<?= !empty($row['profile_image']) ? '../uploads/faculty/'.$row['profile_image'] : 'https://ui-avatars.com/api/?name='.urlencode($row['name']).'&background=random&color=fff' ?>" class="avatar-img">
                                    <span class="faculty-name"><?= htmlspecialchars($row['name']) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-dept"><?= htmlspecialchars($row['department']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($row['designation']) ?></td>
                            <td style="color:rgba(255,255,255,0.7);"><?= htmlspecialchars($row['contact']) ?></td>
                            <td>
                                <div class="pwd-cell no-trigger">
                                    <span class="pwd-text pwd-hidden"><?= htmlspecialchars($row['plain_password'] ?? '********') ?></span>
                                    <button type="button" class="pwd-toggle" onclick="togglePassword(this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex; gap:8px; justify-content:flex-end; align-items:center;">
                                    <a href="edit_faculty.php?id=<?= $row['id'] ?>" class="btn-del no-trigger" title="Edit Staff"><i class="fas fa-pen-to-square"></i></a>
                                    <button type="button" class="btn-del btn-del-red no-trigger" onclick="confirmDelete(<?= $row['id'] ?>)" title="Delete Staff"><i class="fas fa-trash-can"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </form>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

<script>
function openModal(id){document.getElementById(id).classList.add('show');}
function closeModal(id){
    document.getElementById(id).classList.remove('show');
    if(id === 'modalProfile') document.getElementById('profileFrame').src = '';
}
function openProfileModal(id) {
    document.getElementById('profileFrame').src = 'profile.php?id=' + id + '&iframe=1';
    openModal('modalProfile');
}
function confirmDelete(id){document.getElementById('deleteIdInput').value=id; openModal('modalDelete');}

document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#facultyTable tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

// Bulk Selection
const facultyTable = document.getElementById('facultyTable');
const defaultActions = document.getElementById('defaultActions');
const bulkActions = document.getElementById('bulkActions');
const bulkCount = document.getElementById('bulkCount');
const cbs = document.querySelectorAll('.faculty-cb');

function updateBulkBar() {
    let checked = 0;
    cbs.forEach(cb => {
        const tr = cb.closest('tr');
        if (cb.checked) {
            checked++;
            tr.classList.add('selected');
        } else {
            tr.classList.remove('selected');
        }
    });
    bulkCount.textContent = checked;
    if (checked > 0) {
        defaultActions.style.display = 'none';
        bulkActions.style.display = 'flex';
        facultyTable.classList.add('selection-mode');
    } else {
        defaultActions.style.display = 'flex';
        bulkActions.style.display = 'none';
        facultyTable.classList.remove('selection-mode');
    }
}

function clearSelection() {
    cbs.forEach(cb => cb.checked = false);
    updateBulkBar();
}

cbs.forEach(cb => cb.addEventListener('change', updateBulkBar));

function togglePassword(btn) {
    const pwdText = btn.parentElement.querySelector('.pwd-text');
    const icon = btn.querySelector('i');
    if (pwdText.classList.contains('pwd-hidden')) {
        pwdText.classList.remove('pwd-hidden');
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        pwdText.classList.add('pwd-hidden');
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>
</body>
</html>




