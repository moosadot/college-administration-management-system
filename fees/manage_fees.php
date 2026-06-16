<?php
ob_start();
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}

include '../db.php';

$msg = '';

// Handle Auto-Assign Fees
if (isset($_POST['auto_assign'])) {
    $students_q = mysqli_query($conn, "SELECT id, course, semester FROM students");
    $count = 0;
    if ($students_q) {
        while($st = mysqli_fetch_assoc($students_q)) {
            $sid = $st['id'];
            $course = $st['course'];
            $sem = $st['semester'];
            
            $fee_res = mysqli_query($conn, "SELECT * FROM fee_types WHERE course='$course' AND semester=$sem");
            if ($fee_res) {
                while($ft = mysqli_fetch_assoc($fee_res)) {
                    $ftid = $ft['id'];
                    $amt = $ft['amount'];
                    $chk = mysqli_query($conn, "SELECT id FROM student_fees WHERE student_id=$sid AND fee_type_id=$ftid");
                    if (mysqli_num_rows($chk) == 0) {
                        mysqli_query($conn, "INSERT INTO student_fees (student_id, fee_type_id, amount, status) VALUES ($sid, $ftid, $amt, 'Pending')");
                        $count++;
                    }
                }
            }
        }
        $msg = "Auto-assigned $count fee records.";
    }
}

// Handle Status Update
if (isset($_POST['update_status'])) {
    $fid = (int)$_POST['fee_id'];
    $sid = (int)$_POST['student_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $receipt = ($status == 'Paid') ? 'REC-' . rand(1000, 9999) : NULL;
    $date = ($status == 'Paid') ? 'NOW()' : 'NULL';
    mysqli_query($conn, "UPDATE student_fees SET status='$status', payment_date=$date, receipt_no='$receipt' WHERE id=$fid AND student_id=$sid");
    $msg = "Fee status updated.";
}

// ── Global Course Filter Logic ──
$selected_course = 'All';
if (isset($_GET['course'])) {
    $selected_course = $_GET['course'];
    if ($selected_course === 'All') {
        unset($_SESSION['active_course']);
    } else {
        $_SESSION['active_course'] = $selected_course;
    }
} elseif (isset($_SESSION['active_course'])) {
    $selected_course = $_SESSION['active_course'];
}

$course_cond = ($selected_course !== 'All') ? "s.course = '" . mysqli_real_escape_string($conn, $selected_course) . "'" : "1=1";

$query = "
    SELECT s.id, s.student_id as roll_no, s.name, s.course, s.semester, s.profile_image,
           (SELECT SUM(amount) FROM student_fees WHERE student_id = s.id AND status = 'Pending') as total_pending,
           (SELECT COUNT(*) FROM student_fees WHERE student_id = s.id AND status = 'Pending') as pending_count
    FROM students s
    WHERE $course_cond
    ORDER BY s.student_id ASC
";
$students_res = mysqli_query($conn, $query);
$students_data = [];
if ($students_res) {
    while($row = mysqli_fetch_assoc($students_res)) {
        $students_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Fees – Nova Crest</title>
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
        
        .top-container { width: 100%; max-width: 1400px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        .btn-view { padding:10px 18px; border-radius:14px; background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.15); font-size:14px; font-weight:600; text-decoration:none; transition:all 0.3s; cursor:pointer; }
        .btn-view:hover { background:rgba(255,255,255,0.15); transform:translateY(-1px); }

        .msg-success { background:rgba(16,185,129,0.1); color:#10b981; padding:14px 20px; border-radius:16px; margin-bottom:24px; border:1px solid rgba(16,185,129,0.2); font-weight:600; font-size:14px; display:flex; align-items:center; gap:10px;}

        /* Fee Nav */
        .fee-nav { display:flex; gap:12px; margin-bottom:32px; background:rgba(255,255,255,0.02); padding:6px; border-radius:20px; border:1px solid rgba(255,255,255,0.1); backdrop-filter:blur(20px); }
        .f-nav-link { flex: 1; text-align: center; color:rgba(255,255,255,0.5); text-decoration:none; font-size:14px; font-weight:600; padding:12px; border-radius:14px; transition:0.3s; border:1px solid transparent; }
        .f-nav-link:hover { color:#fff; }
        .f-nav-link.active { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.1); box-shadow:inset 0 0 10px rgba(255,255,255,0.02); }

        /* Panel */
        .panel { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 24px; padding: 32px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .panel-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; }
        .panel-title { font-size:18px; font-weight:700; color:#fff; display:flex; align-items:center; gap:10px; }

        .search-box { display:flex; align-items:center; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.1); padding:10px 16px; border-radius:14px; transition:all 0.2s;}
        .search-box:focus-within { background:rgba(255,255,255,0.06); border-color:rgba(255,255,255,0.2); }
        .search-box i { color:rgba(255,255,255,0.4); margin-right:12px; font-size:14px;}
        .search-box input { background:transparent; border:none; color:#fff; font-family:'Inter'; font-size:14px; outline:none; width:220px; }
        .search-box input::placeholder { color:rgba(255,255,255,0.3); }

        table { width:100%; border-collapse:collapse; }
        th, td { padding:16px 20px; text-align:left; border-bottom:1px solid rgba(255,255,255,0.05); }
        th { font-size:11px; font-weight:600; text-transform:uppercase; color:rgba(255,255,255,0.5); letter-spacing:1px; }
        td { font-size:14px; color:rgba(255,255,255,0.9); }
        tbody tr { transition:all 0.2s; }
        tbody tr:hover { background:rgba(255,255,255,0.02); }

        .student-cell { display:flex; align-items:center; gap:16px; }
        .avatar-wrap { position:relative; width:40px; height:40px; flex-shrink:0; }
        .avatar-img { width:100%; height:100%; border-radius:12px; object-fit:cover; border:1px solid rgba(255,255,255,0.1); }
        .student-name { font-weight:600; color:#fff; font-size:14px; margin-bottom:2px;}
        .student-id { font-size:12px; color:rgba(255,255,255,0.5); font-weight:500;}

        .badge { padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; }
        .badge.pending { background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3); }
        .badge.paid { background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3); }
        
        .action-btns { display:flex; gap:8px; }
        .btn-sm-view { padding:8px 16px; border-radius:12px; background:rgba(255,255,255,0.05); color:#fff; border:1px solid rgba(255,255,255,0.15); font-size:12px; font-weight:600; text-decoration:none; transition:all 0.3s; cursor:pointer; font-family:'Inter';}
        .btn-sm-view:hover { background:rgba(255,255,255,0.1); border-color:rgba(255,255,255,0.25); }
        
        .fee-details { background:rgba(255,255,255,0.02); border-radius:16px; padding:20px; margin-top:12px; border:1px solid rgba(255,255,255,0.05); display:none; }
        .fee-item { display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid rgba(255,255,255,0.04); }
        .fee-item:last-child { border-bottom:none; }
        
        .btn-set { background:rgba(129, 140, 248, 0.15); color:#818cf8; padding:6px 16px; border-radius:10px; font-size:12px; font-weight:600; cursor:pointer; border:1px solid rgba(129, 140, 248, 0.3); transition:0.2s; font-family:'Inter';}
        .btn-set:hover { background:rgba(129, 140, 248, 0.25); }
        .btn-print { background:rgba(16,185,129,0.1); color:#10b981; width:34px; height:34px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; text-decoration:none; border:1px solid rgba(16,185,129,0.2); font-size:14px; transition:all 0.2s; }
        .btn-print:hover { background:rgba(16,185,129,0.2); transform:scale(1.05); }

        /* Modal Styles */
        .modal-overlay { display:none; position:fixed; inset:0; z-index:1000; background:rgba(13,15,18,0.8); backdrop-filter:blur(15px); align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.show { display:flex; }
        .modal-content { background:rgba(255,255,255,0.02); backdrop-filter:blur(40px) saturate(120%); border:1px solid rgba(255,255,255,0.1); width: 100%; max-width: 850px; height: 85vh; border-radius:24px; position:relative; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 25px 50px rgba(0,0,0,0.5); animation: modalIn 0.3s cubic-bezier(0.2,1,0.3,1); border-top:1px solid rgba(255,255,255,0.25); border-left:1px solid rgba(255,255,255,0.15);}
        @keyframes modalIn { from { opacity:0; transform:scale(0.96) translateY(20px); } to { opacity:1; transform:scale(1) translateY(0); } }
        .modal-header { padding:20px 24px; background:rgba(255,255,255,0.03); border-bottom:1px solid rgba(255,255,255,0.08); display:flex; justify-content:space-between; align-items:center; }
        .modal-actions { display:flex; gap:12px; }
        .m-btn { padding:10px 20px; border-radius:12px; font-size:13px; font-weight:600; cursor:pointer; color:#fff; border:1px solid rgba(255,255,255,0.1); display:flex; align-items:center; gap:8px; transition:0.2s; text-decoration:none; background:rgba(255,255,255,0.05); font-family:'Inter';}
        .m-btn:hover { background:rgba(255,255,255,0.1); transform:translateY(-1px); }
        .m-btn.primary { background:rgba(129, 140, 248, 0.2); color:#818cf8; border-color:rgba(129, 140, 248, 0.4); }
        .m-btn.primary:hover { background:rgba(129, 140, 248, 0.3); }
        .m-btn.danger { background:rgba(239,68,68,0.1); color:#ef4444; border-color:rgba(239,68,68,0.2); }
        .m-btn.danger:hover { background:rgba(239,68,68,0.2); }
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
    ob_start();
    $relPath = "../"; 
    include '../includes/sidebar.php'; 
    $sidebarHtml = ob_get_clean();
    echo $sidebarHtml;
    ?>

    <main class="main-content">
        <div class="top-container">
            <div class="header-section">
                <div class="header-info">
                    <h1 style="display:flex; align-items:center;">
                        <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                        Student Fees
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
                    <p style="margin-left:52px;">Assign and track student payment statuses</p>
                </div>
                <div class="topbar-right">
                </div>
            </div>

            <?php if($msg): ?>
                <div class="msg-success"><i class="fas fa-check-circle"></i> <?= $msg ?></div>
            <?php endif; ?>

            <!-- Nav -->
            <nav class="fee-nav">
                <a href="structure.php" class="f-nav-link">Fee Structure</a>
                <a href="manage_fees.php" class="f-nav-link active">Student Fees</a>
                <a href="pending_report.php" class="f-nav-link">Pending Fees</a>
            </nav>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fas fa-users" style="color:rgba(255,255,255,0.5);"></i> Students List</div>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search students...">
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Pending</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($students_data)): ?>
                            <tr><td colspan="5" style="text-align:center; color:rgba(255,255,255,0.5); padding: 30px;">No students found. Please seed the database.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($students_data as $row): 
                            $status_class = ($row['pending_count'] > 0) ? 'pending' : 'paid';
                            $avatarUrl = !empty($row['profile_image']) 
                                ? '../uploads/students/' . htmlspecialchars($row['profile_image']) 
                                : 'https://ui-avatars.com/api/?name=' . urlencode($row['name']) . '&background=random&color=fff&size=72';
                        ?>
                        <tr>
                            <td>
                                <div class="student-cell">
                                    <div class="avatar-wrap"><img src="<?= $avatarUrl ?>" class="avatar-img"></div>
                                    <div>
                                        <div class="student-name"><?= htmlspecialchars($row['name']) ?></div>
                                        <div class="student-id"><?= htmlspecialchars($row['roll_no']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($row['course']) ?> <span style="color:rgba(255,255,255,0.4);">(Sem <?= $row['semester'] ?>)</span></td>
                            <td style="font-weight:600; color:<?= $row['total_pending'] > 0 ? '#f59e0b' : '#10b981' ?>;">₹<?= number_format($row['total_pending'] ?: 0, 2) ?></td>
                            <td>
                                <span class="badge <?= $status_class ?>">
                                    <?= ($row['pending_count'] > 0) ? $row['pending_count'] . ' Pending' : 'Paid' ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div class="action-btns" style="justify-content:flex-end;">
                                    <button onclick="toggleDetails(<?= $row['id'] ?>)" class="btn-sm-view">Manage Fees</button>
                                </div>
                                
                                <div id="details-<?= $row['id'] ?>" class="fee-details" style="display:none; text-align:left;">
                                    <?php 
                                        $sid = $row['id'];
                                        $f_res = mysqli_query($conn, "SELECT sf.*, COALESCE(ft.fee_name, 'General Fee') as display_name 
                                                                    FROM student_fees sf 
                                                                    LEFT JOIN fee_types ft ON sf.fee_type_id = ft.id 
                                                                    WHERE sf.student_id = $sid");
                                        if($f_res && mysqli_num_rows($f_res) > 0):
                                        while($f = mysqli_fetch_assoc($f_res)):
                                    ?>
                                        <div class="fee-item">
                                            <span style="font-weight:500; font-size:14px;"><?= htmlspecialchars($f['display_name']) ?> <span style="color:rgba(255,255,255,0.5);">(₹<?= number_format($f['amount'], 2) ?>)</span></span>
                                            <form method="POST" style="display:flex; gap:12px; align-items:center;">
                                                <input type="hidden" name="fee_id" value="<?= $f['id'] ?>">
                                                <input type="hidden" name="student_id" value="<?= $sid ?>">
                                                <select name="status" style="background:rgba(255,255,255,0.05); color:#fff; border:1px solid rgba(255,255,255,0.1); padding:8px 12px; font-size:12px; border-radius:10px; outline:none; font-family:'Inter'; font-weight:500;">
                                                    <option value="Pending" <?= $f['status']=='Pending'?'selected':'' ?>>Pending</option>
                                                    <option value="Paid" <?= $f['status']=='Paid'?'selected':'' ?>>Paid</option>
                                                </select>
                                                <button type="submit" name="update_status" class="btn-set">Update</button>
                                                <?php if($f['status']=='Paid'): ?>
                                                    <a href="javascript:void(0)" onclick="openReceipt(<?= $f['id'] ?>)" class="btn-print" title="View Receipt"><i class="fas fa-file-invoice"></i></a>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    <?php endwhile; else: ?>
                                        <div style="font-size:13px; color:rgba(255,255,255,0.4); text-align:center; padding:16px;">No fee records assigned.</div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Receipt Preview Modal -->
<div class="modal-overlay" id="receiptModal">
    <div class="modal-content">
        <div class="modal-header">
            <span style="font-weight:700; font-size:16px; color:#fff; display:flex; align-items:center; gap:10px;"><i class="fas fa-receipt" style="color:rgba(255,255,255,0.5);"></i> Receipt Preview</span>
            <div class="modal-actions">
                <button onclick="downloadReceipt()" class="m-btn"><i class="fas fa-download"></i> Download</button>
                <button onclick="printReceipt()" class="m-btn primary"><i class="fas fa-print"></i> Print</button>
                <button onclick="closeReceipt()" class="m-btn danger"><i class="fas fa-times"></i> Close</button>
            </div>
        </div>
        <div style="flex:1; background:#fff; border-bottom-left-radius:24px; border-bottom-right-radius:24px; overflow:hidden;">
            <iframe id="receiptFrame" src="" style="width:100%; height:100%; border:none;"></iframe>
        </div>
    </div>
</div>

<script>
function toggleDetails(id) {
    let el = document.getElementById('details-' + id);
    if (el.style.display === 'none') {
        el.style.display = 'block';
        el.style.animation = 'fadeUp 0.3s ease-out';
    } else {
        el.style.display = 'none';
    }
}

document.getElementById('searchInput').addEventListener('keyup', function() {
    let val = this.value.toLowerCase();
    let rows = document.querySelectorAll('tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(val) ? '' : 'none';
    });
});

function openReceipt(id) {
    document.getElementById('receiptFrame').src = 'receipt.php?id=' + id;
    document.getElementById('receiptModal').classList.add('show');
}

function closeReceipt() {
    document.getElementById('receiptModal').classList.remove('show');
    setTimeout(() => { document.getElementById('receiptFrame').src = ''; }, 300);
}

function printReceipt() {
    const frame = document.getElementById('receiptFrame');
    if (frame.contentWindow) {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }
}

function downloadReceipt() {
    printReceipt();
}

// Close on click outside
document.getElementById('receiptModal').addEventListener('click', function(e) {
    if (e.target === this) closeReceipt();
});
</script>
</body>
</html>




