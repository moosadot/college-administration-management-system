<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

// ── Delete single student ──
if (isset($_POST['delete_id'])) {
    $del = mysqli_real_escape_string($conn, $_POST['delete_id']);
    mysqli_query($conn, "DELETE FROM attendance WHERE student_id=(SELECT student_id FROM students WHERE id='$del')");
    mysqli_query($conn, "DELETE FROM students WHERE id='$del'");
    header("Location: view_students.php?toast=deleted");
    exit;
}

// ── Bulk delete students ──
if (isset($_POST['bulk_delete'])) {
    $ids = $_POST['student_ids'] ?? [];
    if (!empty($ids) && is_array($ids)) {
        $id_list = implode(',', array_map('intval', $ids));
        mysqli_query($conn, "DELETE FROM attendance WHERE student_id IN (SELECT student_id FROM students WHERE id IN ($id_list))");
        mysqli_query($conn, "DELETE FROM students WHERE id IN ($id_list)");
        header("Location: view_students.php?toast=bulk_deleted");
        exit;
    }
}

// ── Clear all students ──
if (isset($_POST['clear_all'])) {
    mysqli_query($conn, "DELETE FROM attendance");
    mysqli_query($conn, "DELETE FROM students");
    header("Location: view_students.php?toast=cleared");
    exit;
}

// ── Export to Excel ──
if (isset($_GET['export'])) {
    $cond = "";
    if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
        $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
        $cond = "WHERE course = '$sc_safe'";
    }
    $exp = mysqli_query($conn, "SELECT student_id, name, email, course FROM students $cond ORDER BY id DESC");
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="students_' . date('Y-m-d') . '.xls"');
    echo "<table border='1'>";
    echo "<tr><th>Student ID</th><th>Name</th><th>Email</th><th>Course</th></tr>";
    while ($r = mysqli_fetch_assoc($exp)) {
        echo "<tr>
            <td>{$r['student_id']}</td>
            <td>{$r['name']}</td>
            <td>{$r['email']}</td>
            <td>{$r['course']}</td>
        </tr>";
    }
    echo "</table>";
    exit;
}

$cond = "";
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $cond = "WHERE course = '$sc_safe'";
}
$res   = mysqli_query($conn, "SELECT * FROM students $cond ORDER BY id DESC");
$total = mysqli_num_rows($res);
$bca   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM students WHERE course='BCA'"))['t'];
$bba   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM students WHERE course='BBA'"))['t'];

$toast     = $_GET['toast'] ?? '';
$toastMsg  = '';
$toastType = '';
if ($toast === 'deleted') { $toastMsg = 'Student deleted successfully.'; $toastType = 'red'; }
if ($toast === 'cleared') { $toastMsg = 'All students cleared.';          $toastType = 'red'; }
if ($toast === 'bulk_deleted') { $toastMsg = 'Selected students deleted.'; $toastType = 'red'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students – Nova Crest University</title>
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
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; overflow-x: hidden; display: flex; flex-direction: column; scrollbar-gutter: stable; min-height: 0; }
        .main-content::-webkit-scrollbar { display: none; }

        .table-panel::-webkit-scrollbar { display: none; }

        /* Header Section */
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
        .metrics-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 24px; }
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

        /* Table */
        .table-panel { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 20px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); overflow-y: auto; overflow-x: auto; flex: 1; min-height: 0; }
        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: rgba(255,255,255,0.5); padding: 16px 20px; text-align: left; background: rgba(255,255,255,0.02); border-bottom: 1px solid rgba(255,255,255,0.05); }
        tbody tr { transition: background 0.2s; border-bottom: 1px solid rgba(255,255,255,0.05); }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: rgba(255,255,255,0.04); }
        tbody td { padding: 16px 20px; font-size: 14px; color: rgba(255,255,255,0.9); vertical-align: middle; }
        
        .student-cell { display: flex; align-items: center; gap: 14px; }
        .avatar-wrap { position: relative; display: inline-block; flex-shrink: 0; }
        .avatar-img { width: 40px; height: 40px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.1); object-fit: cover; }
        .active-dot { position: absolute; bottom: 0; right: 0; width: 12px; height: 12px; border-radius: 50%; border: 2px solid #1a1a24; }
        .dot-green { background: #10b981; }
        .dot-yellow { background: #f59e0b; }
        .student-name { font-weight: 600; color: #fff; }
        
        .pwd-cell { display:flex; align-items:center; gap:8px; background:rgba(255,255,255,0.03); padding:8px 14px; border-radius:12px; border:1px solid rgba(255,255,255,0.08); width:fit-content; }
        .pwd-text { font-family:'monospace'; font-size:13px; color:rgba(255,255,255,0.6); letter-spacing:1.5px; }
        .pwd-hidden { -webkit-text-security: disc; }
        .pwd-toggle { background:none; border:none; color:rgba(255,255,255,0.5); cursor:pointer; font-size:13px; transition:color 0.2s; }
        .pwd-toggle:hover { color:#fff; }

        .btn-del { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:10px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:rgba(255,255,255,0.7); cursor:pointer; font-size:14px; transition:all 0.2s; text-decoration:none; }
        .btn-del:hover { background:rgba(255,255,255,0.15); color:#fff; transform:translateY(-2px); }
        .btn-del-red:hover { background:rgba(239, 68, 68, 0.2); color:#ef4444; border-color:rgba(239, 68, 68, 0.3); }

        /* Sort Headers & Checkbox */
        th.sortable { cursor: pointer; user-select: none; transition: color 0.2s; }
        th.sortable:hover { color: #fff; }
        th.sortable i { margin-left: 6px; opacity: 0.4; }
        th.sortable.asc i { opacity: 1; transform: rotate(180deg); color: #818cf8; }
        th.sortable.desc i { opacity: 1; transform: rotate(0deg); color: #818cf8; }

        .cyber-check { appearance: none; width: 18px; height: 18px; border: 2px solid rgba(255,255,255,0.3); border-radius: 4px; background: rgba(255,255,255,0.05); cursor: pointer; position: relative; transition: all 0.2s; margin:0; }
        .cyber-check:checked { background: #818cf8; border-color: #818cf8; }
        .cyber-check:checked::after { content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900; color: #fff; font-size: 11px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); }
        .row-cb { opacity: 0; pointer-events: none; }
        .selection-mode .row-cb, .row-cb:checked, tr:hover .row-cb { opacity: 1; pointer-events: auto; }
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
        .modal-cancel { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); }
        .modal-cancel:hover { background: rgba(255,255,255,0.15); }
        .modal-confirm-del { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); }
        .modal-confirm-del:hover { background: rgba(239, 68, 68, 0.3); transform: translateY(-2px); box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2); }

        /* Toasts */
        .toast { position: fixed; top: 24px; left: 50%; transform: translateX(-50%); z-index: 99999; display: flex; align-items: center; gap: 10px; padding: 14px 20px; border-radius: 16px; font-size: 14px; font-weight: 600; box-shadow: 0 10px 30px rgba(0,0,0,0.3); animation: toastIn 0.4s ease forwards, toastOut 0.4s 2.8s ease forwards; pointer-events: none; background: rgba(20, 20, 25, 0.9); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); }
        .toast-red { color: #ef4444; border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.1); }
        @keyframes toastIn { from { opacity: 0; transform: translate(-50%, -20px); } to { opacity: 1; transform: translate(-50%, 0); } }
        @keyframes toastOut { from { opacity: 1; transform: translate(-50%, 0); } to { opacity: 0; transform: translate(-50%, -10px); visibility: hidden; } }

        .quick-contact { display: flex; gap: 8px; margin-top: 6px; opacity: 0.5; transition: opacity 0.2s; }
        tbody tr:hover .quick-contact { opacity: 1; }
        .quick-contact a { color: rgba(255,255,255,0.5); font-size: 14px; text-decoration: none; transition: color 0.2s; }
        .quick-contact a:hover { color: #818cf8; }
        
        .td-id{color:rgba(255,255,255,0.5);font-size:13px;font-weight:600;}
        @media(max-width:700px){.main-content{padding:20px 14px;}.metrics-grid{grid-template-columns:1fr 1fr;}thead th:nth-child(3),tbody td:nth-child(3){display:none;}}
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
    <div class="liquid-blob blob-4"></div>
</div>

<?php if ($toastMsg): ?>
<div class="toast toast-red"><i class="fas fa-trash-can"></i> <?= $toastMsg ?></div>
<?php endif; ?>

<!-- Confirm Clear All -->
<div class="modal-overlay" id="modalClear">
    <div class="modal">
        <div style="font-size:40px; margin-bottom:15px;">⚠️</div>
        <h3>Clear All Students?</h3>
        <p>This will permanently delete all <?= $total ?> students and all attendance records. This cannot be undone.</p>
        <form method="POST">
            <input type="hidden" name="clear_all" value="1">
            <div class="modal-btns">
                <button type="button" class="modal-cancel" onclick="closeModal('modalClear')">Cancel</button>
                <button type="submit" class="modal-confirm-del">Yes, Clear All</button>
            </div>
        </form>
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
        <!-- Header Section -->
        <div class="header-section">
            <div class="header-info">
                <h1 style="display:flex; align-items:center;">
                    <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    Students 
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
                <p style="margin-left:52px;">All enrolled students — <?= $total ?> total</p>
            </div>
            <div class="header-actions" id="defaultActions">
                <a href="?export=1" class="btn btn-green"><i class="fas fa-file-excel"></i> Export</a>
                <button class="btn btn-red" onclick="openModal('modalClear')"><i class="fas fa-trash"></i> Clear All</button>
                <a href="add_student.php" class="btn btn-purple"><i class="fas fa-plus"></i> Add Student</a>
            </div>
            <div class="header-actions" id="bulkActions" style="display:none;">
                <div class="bulk-info"><span id="bulkCount">0</span> selected</div>
                <button type="button" class="btn btn-red" onclick="if(confirm('Are you sure you want to delete selected students?')) document.getElementById('bulkForm').submit();"><i class="fas fa-trash"></i> Delete</button>
                <button type="button" class="btn" onclick="clearSelection()">Cancel</button>
            </div>
        </div>

        <!-- Mini stats -->
        <div class="metrics-grid">
            <div class="metric-card"><p>Total Students</p><h2><?= $total ?></h2></div>
            <div class="metric-card"><p>BCA</p><h2 style="color:#818cf8;"><?= $bca ?></h2></div>
            <div class="metric-card"><p>BBA</p><h2 style="color:#60a5fa;"><?= $bba ?></h2></div>
        </div>

        <!-- Search -->
        <div class="search-wrap">
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Search by name, email or ID…">
            </div>
        </div>

        <!-- Table -->
        <div class="table-panel">
            <table id="studentsTable">
                <thead>
                    <tr>
                        <th style="width:20px; padding-left:24px; padding-right:0;"></th>
                        <th class="sortable" onclick="sortTable(1)" style="padding-left:14px;">ID <i class="fas fa-sort"></i></th>
                        <th class="sortable" onclick="sortTable(2)">Name <i class="fas fa-sort"></i></th>
                        <th class="sortable" onclick="sortTable(3)">Email <i class="fas fa-sort"></i></th>
                        <th class="sortable" onclick="sortTable(4)">Password <i class="fas fa-sort"></i></th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php mysqli_data_seek($res, 0); while ($row = mysqli_fetch_assoc($res)): 
                        $statusClass = ($row['id'] % 2 == 0) ? 'dot-green' : 'dot-yellow';
                    ?>
                    <tr data-student-id="<?= htmlspecialchars($row['student_id']) ?>" 
                        data-name="<?= htmlspecialchars($row['name']) ?>" 
                        data-course="<?= htmlspecialchars($row['course']) ?>" 
                        data-email="<?= htmlspecialchars($row['email']) ?>" 
                        data-dbid="<?= $row['id'] ?>"
                        onclick="if(!event.target.closest('.no-trigger')) openStudentPreviewModal(<?= $row['id'] ?>)">
                        
                        <td class="no-trigger" style="width:20px; padding-left:24px; padding-right:0; vertical-align:middle; text-align:right;"><input type="checkbox" name="student_ids[]" value="<?= $row['id'] ?>" class="cyber-check row-cb" form="bulkForm"></td>
                        <td class="td-id" style="padding-left:14px; vertical-align:middle;"><?= htmlspecialchars($row['student_id']) ?></td>
                        <td style="vertical-align:middle;">
                            <div class="student-cell">
                                <div class="avatar-wrap">
                                    <?php 
                                        $avatarUrl = !empty($row['profile_image']) 
                                            ? '../uploads/students/' . htmlspecialchars($row['profile_image']) 
                                            : 'https://ui-avatars.com/api/?name=' . urlencode($row['name']) . '&background=random&color=fff&size=72';
                                    ?>
                                    <img class="avatar-img" src="<?= $avatarUrl ?>" alt="">
                                    <div class="active-dot <?= $statusClass ?>"></div>
                                </div>
                                <div style="display:flex; flex-direction:column;">
                                    <span class="student-name editable no-trigger" data-field="name" data-id="<?= $row['id'] ?>" title="Double-click to edit"><?= htmlspecialchars($row['name']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['email']) ?>
                        </td>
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
                                <a href="edit_student.php?id=<?= $row['id'] ?>" class="btn-del no-trigger" title="Manage Student Profile">
                                    <i class="fas fa-user-gear"></i>
                                </a>
                                <button class="btn-del btn-del-red no-trigger" onclick="confirmDelete(<?= $row['id'] ?>)" title="Delete Account">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Bulk Form -->
        <form method="POST" id="bulkForm">
            <input type="hidden" name="bulk_delete" value="1">
        </form>
    </main>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal-overlay" id="modalDelete">
    <div class="modal">
        <div style="font-size:40px; margin-bottom:15px;">🗑️</div>
        <h3>Delete Account?</h3>
        <p>You are about to permanently remove this student and all associated records. This action cannot be undone.</p>
        <form method="POST">
            <input type="hidden" name="delete_id" id="deleteIdInput">
            <div class="modal-btns">
                <button type="button" class="modal-cancel" onclick="closeModal('modalDelete')">Cancel</button>
                <button type="submit" name="bulk_delete" value="1" class="modal-confirm-del">Yes, Terminate</button>
            </div>
        </form>
    </div>
</div>

<!-- Student Preview Modal -->
<div class="modal-overlay" id="modalStudentPreview">
    <div class="modal modal-profile">
        <div style="flex: 1; position: relative; background: #0d0f12;">
            <iframe id="studentFrame" style="width: 100%; height: 100%; border: none; background: transparent;"></iframe>
        </div>
        <div style="background: rgba(255,255,255,0.02); padding: 16px; border-top: 1px solid rgba(255,255,255,0.1); text-align: center;">
            <button type="button" class="btn btn-purple" style="display:inline-flex; width: auto;" onclick="closeModal('modalStudentPreview')">Close Profile</button>
        </div>
    </div>
</div>

<script>
// Search + filter
const searchInput  = document.getElementById('searchInput');
function filterTable() {
    const q = searchInput.value.toLowerCase();
    let visible = 0;
    document.querySelectorAll('#studentsTable tbody tr:not(#emptyRow)').forEach(row => {
        const text  = row.textContent.toLowerCase();
        const show  = text.includes(q);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    let empty = document.getElementById('emptyRow');
    if (visible === 0) {
        if (!empty) {
            empty = document.createElement('tr'); empty.id = 'emptyRow';
            empty.innerHTML = '<td colspan="5" style="text-align:center;padding:40px;color:rgba(255,255,255,0.4);font-size:14px;">No students found 🔍</td>';
            document.querySelector('#studentsTable tbody').appendChild(empty);
        }
        empty.style.display = '';
    } else if (empty) { empty.style.display = 'none'; }
}
searchInput.addEventListener('input', filterTable);

// Modal helpers
function openModal(id)  { document.getElementById(id).classList.add('show'); }
function closeModal(id) { 
    document.getElementById(id).classList.remove('show'); 
    if(id === 'modalStudentPreview') document.getElementById('studentFrame').src = '';
}

function openStudentPreviewModal(id) {
    document.getElementById('studentFrame').src = 'student_profile.php?id=' + id;
    openModal('modalStudentPreview');
}

// Confirm delete single
function confirmDelete(id) {
    document.getElementById('deleteIdInput').value = id;
    openModal('modalDelete');
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.classList.remove('show'); });
});

/* -------------------------------------
   PREMIUM FEATURES SCRIPTS 
   ------------------------------------- */

// Bulk Select Logic
const rowCbs = document.querySelectorAll('.row-cb');
const defaultActions = document.getElementById('defaultActions');
const bulkActions = document.getElementById('bulkActions');
const bulkCount = document.getElementById('bulkCount');
const tablePanel = document.querySelector('.table-panel');

function updateBulkBar() {
    let checked = 0;
    let visible = 0;
    rowCbs.forEach(cb => {
        const tr = cb.closest('tr');
        if (tr.style.display !== 'none') {
            visible++;
            if (cb.checked) {
                checked++;
                tr.classList.add('selected');
            } else {
                tr.classList.remove('selected');
            }
        }
    });
    bulkCount.textContent = checked;
    if (checked > 0) {
        defaultActions.style.display = 'none';
        bulkActions.style.display = 'flex';
        tablePanel.classList.add('selection-mode');
    } else {
        defaultActions.style.display = 'flex';
        bulkActions.style.display = 'none';
        tablePanel.classList.remove('selection-mode');
    }
}

function clearSelection() {
    rowCbs.forEach(cb => cb.checked = false);
    updateBulkBar();
}

rowCbs.forEach(cb => cb.addEventListener('change', updateBulkBar));

document.querySelectorAll('.student-cell').forEach(cell => {
    cell.addEventListener('dblclick', function(e) {
        if(e.target.closest('.editable')) return;
        const cb = this.closest('tr').querySelector('.row-cb');
        if (cb) {
            cb.checked = !cb.checked;
            updateBulkBar();
        }
        window.getSelection().removeAllRanges(); // Prevents annoying text highlight
    });
});

// Table Sorting
let currentSortCol = -1;
let currentSortDir = 'asc';
function sortTable(colIndex) {
    const table = document.getElementById("studentsTable");
    const tbody = table.querySelector("tbody");
    const rows = Array.from(tbody.querySelectorAll("tr:not(#emptyRow)"));
    const ths = table.querySelectorAll("thead th.sortable");

    ths.forEach((th, idx) => {
        if(idx+1 !== colIndex) {
            th.classList.remove('asc', 'desc');
            const icon = th.querySelector('i');
            if(icon) icon.className = 'fas fa-sort';
        }
    });

    if (currentSortCol === colIndex) { currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc'; } 
    else { currentSortCol = colIndex; currentSortDir = 'asc'; }

    const currentTh = ths[colIndex-1]; // -1 because checkbox col is index 0 in UI but 0 in array
    currentTh.classList.remove('asc', 'desc');
    currentTh.classList.add(currentSortDir);
    currentTh.querySelector('i').className = currentSortDir === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';

    rows.sort((a, b) => {
        let aVal = a.cells[colIndex].textContent.trim();
        let bVal = b.cells[colIndex].textContent.trim();
        if(!isNaN(aVal) && !isNaN(bVal)) { aVal=parseFloat(aVal); bVal=parseFloat(bVal); }
        else { aVal=aVal.toLowerCase(); bVal=bVal.toLowerCase(); }

        if (aVal < bVal) return currentSortDir === 'asc' ? -1 : 1;
        if (aVal > bVal) return currentSortDir === 'asc' ? 1 : -1;
        return 0;
    });
    tbody.append(...rows);
}

// Inline Edit
document.querySelectorAll('.editable').forEach(el => {
    el.addEventListener('dblclick', function() {
        if(this.querySelector('input')) return;
        const currentVal = this.textContent.trim();
        const input = document.createElement('input');
        input.type = 'text';
        input.value = currentVal;
        input.className = 'edit-input';
        
        const field = this.dataset.field;
        const id = this.dataset.id;
        
        this.innerHTML = '';
        this.appendChild(input);
        input.focus();

        const save = (newVal) => {
            newVal = newVal.trim() || currentVal;
            this.innerHTML = newVal;
            
            if(newVal !== currentVal) {
                const fd = new FormData();
                fd.append('id', id);
                fd.append('field', field);
                fd.append('value', newVal);
                fetch('ajax_update_student.php', { method: 'POST', body: fd })
                .then(r=>r.json()).then(data => {
                    if(!data.success) alert('Failed to update.');
                }).catch(e => alert('Error updating.'));
                
                const tr = this.closest('tr');
                if(field==='name') tr.dataset.name = newVal;
                else if(field==='course') tr.dataset.course = newVal;
            }
        };

        input.addEventListener('blur', () => save(input.value));
        input.addEventListener('keydown', (e) => { if(e.key==='Enter') save(input.value); });
    });
});

// Toggle Password Visibility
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



