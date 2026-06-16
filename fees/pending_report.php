<?php
ob_start();
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}

include '../db.php';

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

$cond = ($selected_course !== 'All') ? "AND s.course = '" . mysqli_real_escape_string($conn, $selected_course) . "'" : "";

// Handle Export Excel
if (isset($_POST['export'])) {
    $q = "
        SELECT s.student_id as roll_no, s.name, s.course, s.semester, s.profile_image,
               ft.fee_name, sf.amount, sf.status
        FROM student_fees sf
        JOIN students s ON sf.student_id = s.id
        JOIN fee_types ft ON sf.fee_type_id = ft.id
        WHERE sf.status = 'Pending' $cond
        ORDER BY s.course, s.student_id
    ";
    $res = mysqli_query($conn, $q);
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=Pending_Fees_Report.xls');
    
    echo '<table border="1">';
    echo '<tr><th>Roll No</th><th>Name</th><th>Course</th><th>Sem</th><th>Fee Type</th><th>Amount</th><th>Status</th></tr>';
    if ($res) {
        while($row = mysqli_fetch_assoc($res)) {
            echo "<tr><td>{$row['roll_no']}</td><td>{$row['name']}</td><td>{$row['course']}</td><td>{$row['semester']}</td><td>{$row['fee_name']}</td><td>{$row['amount']}</td><td>{$row['status']}</td></tr>";
        }
    }
    echo '</table>';
    exit;
}

$pending_fees_res = mysqli_query($conn, "
    SELECT sf.*, s.name, s.student_id as roll_no, s.course, s.semester, s.profile_image, ft.fee_name 
    FROM student_fees sf
    JOIN students s ON sf.student_id = s.id
    JOIN fee_types ft ON sf.fee_type_id = ft.id
    WHERE sf.status = 'Pending' $cond
    ORDER BY sf.created_at DESC
");
$pending_data = [];
if ($pending_fees_res) {
    while($row = mysqli_fetch_assoc($pending_fees_res)) {
        $pending_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending Fees – Nova Crest</title>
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

        @keyframes liquidFlow {
            0%   { transform: translate(0, 0) scale(1) rotate(0deg); }
            50%  { transform: translate(5vw, 10vh) scale(1.1) rotate(45deg); }
            100% { transform: translate(-5vw, -5vh) scale(0.9) rotate(90deg); }
        }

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
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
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
                        Pending Fees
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
                    <p style="margin-left:52px;">Overview of students with outstanding balances</p>
                </div>
                <div class="topbar-right">
                    <form method="POST" style="margin:0;">
                        <button type="submit" name="export" class="btn-view"><i class="fas fa-file-excel" style="margin-right:8px; color:rgba(255,255,255,0.5);"></i> Export to Excel</button>
                    </form>
                </div>
            </div>

            <nav class="fee-nav">
                <a href="structure.php" class="f-nav-link">Fee Structure</a>
                <a href="manage_fees.php" class="f-nav-link">Student Fees</a>
                <a href="pending_report.php" class="f-nav-link active">Pending Fees</a>
            </nav>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fas fa-clock" style="color:rgba(255,255,255,0.5);"></i> Pending Payments</div>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search report...">
                    </div>
                </div>
                <table>
                    <thead>
                        <tr><th>Student</th><th>Course</th><th>Fee Type</th><th>Amount</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if(empty($pending_data)): ?>
                            <tr><td colspan="5" style="text-align:center; color:rgba(255,255,255,0.5); padding: 30px;">No pending fees found.</td></tr>
                        <?php endif; ?>
                        <?php foreach($pending_data as $row): 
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
                            <td><?= htmlspecialchars($row['fee_name']) ?></td>
                            <td style="font-weight:700; color:#f59e0b;">₹<?= number_format($row['amount'], 2) ?></td>
                            <td><span class="badge pending">Pending</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<script>
    document.getElementById('searchInput').addEventListener('keyup', function() {
        let val = this.value.toLowerCase();
        let rows = document.querySelectorAll('tbody tr');
        rows.forEach(row => {
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(val) ? '' : 'none';
        });
    });
</script>
</body>
</html>




