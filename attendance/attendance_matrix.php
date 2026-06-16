<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
include '../db.php';

// Month and Year selection
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

$stuCond = '';
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $stuCond = "WHERE course = '$sc_safe'";
}

// Fetch Students
$studentsQuery = mysqli_query($conn, "SELECT student_id, name, course, profile_image FROM students $stuCond ORDER BY name ASC");
$students = [];
while ($row = mysqli_fetch_assoc($studentsQuery)) {
    $students[] = $row;
}

// Fetch Attendance for the month
$attData = [];
$startDate = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
$endDate   = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($daysInMonth, 2, '0', STR_PAD_LEFT);

$attQuery = mysqli_query($conn, "SELECT student_id, status, DAY(date) as day FROM attendance WHERE date BETWEEN '$startDate' AND '$endDate'");
while ($row = mysqli_fetch_assoc($attQuery)) {
    $attData[$row['student_id']][$row['day']] = $row['status'];
}

$monthName = date('F', mktime(0, 0, 0, $month, 10));

// ── Export Matrix to Excel ──
if (isset($_GET['export_matrix'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Attendance_Matrix_' . $monthName . '_' . $year . '.xls"');
    
    echo "<table border='1'>";
    // Header Row
    echo "<tr>";
    echo "<th style='background:#f2f2f2'>Student Name</th>";
    echo "<th style='background:#f2f2f2'>Student ID</th>";
    for($d=1; $d<=$daysInMonth; $d++) echo "<th style='background:#f2f2f2'>$d</th>";
    echo "<th style='background:#f2f2f2'>Total %</th>";
    echo "</tr>";
    
    // Data Rows
    foreach ($students as $s) {
        $sid = $s['student_id'];
        echo "<tr>";
        echo "<td>" . $s['name'] . "</td>";
        echo "<td>" . $sid . "</td>";
        
        $presentCount = 0;
        $totalMarked = 0;
        for($d=1; $d<=$daysInMonth; $d++) {
            $status = $attData[$sid][$d] ?? '-';
            echo "<td>" . ($status ?: '-') . "</td>";
            if($status) $totalMarked++;
            if($status === 'Present') $presentCount++;
        }
        $percent = $totalMarked > 0 ? round(($presentCount / $totalMarked) * 100, 1) : 0;
        echo "<td>" . $percent . "%</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Attendance Matrix – Nova Crest University</title>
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
        .main-content { flex: 1; height: 100%; overflow: hidden; display: flex; flex-direction: column; position: relative; }
        
        .content-header { padding: 48px 56px 0 56px; z-index: 20; }
        
        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        .topbar-right { display:flex; align-items:center; gap:10px; }

        .btn-view { padding:10px 18px; border-radius:14px; background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.15); font-size:14px; font-weight:600; text-decoration:none; transition:all 0.3s; cursor:pointer; font-family:'Inter'; display:inline-flex; align-items:center; height:42px;}
        .btn-view:hover { background:rgba(255,255,255,0.15); transform:translateY(-1px); }

        /* Custom Select */
        .select-wrapper { position: relative; }
        .select-wrapper select { height:42px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; padding: 0 35px 0 15px; border-radius: 14px; appearance: none; -webkit-appearance: none; cursor: pointer; font-family: 'Inter'; font-size: 14px; font-weight:500; transition: 0.3s; outline: none; }
        .select-wrapper select:hover { background:rgba(255,255,255,0.1); }
        .select-wrapper select option { background: #1e222b; color: #fff; padding: 10px; }
        .select-wrapper::after { content: '\f107'; font-family: 'Font Awesome 6 Free'; font-weight: 900; position: absolute; right: 15px; top: 50%; transform: translateY(-50%); pointer-events: none; color: rgba(255,255,255,0.5); font-size: 12px; }
        .select-wrapper-icon select { padding-left:35px; }

        /* Tabs Nav */
        .tab-group { display:flex; gap:12px; margin-bottom:32px; background:rgba(255,255,255,0.02); padding:6px; border-radius:20px; border:1px solid rgba(255,255,255,0.1); backdrop-filter:blur(20px); width: max-content; }
        .tab-btn { flex: 1; text-align: center; color:rgba(255,255,255,0.5); text-decoration:none; font-size:14px; font-weight:600; padding:12px 24px; border-radius:14px; transition:0.3s; border:1px solid transparent; }
        .tab-btn:hover { color:#fff; }
        .tab-btn.active { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.1); box-shadow:inset 0 0 10px rgba(255,255,255,0.02); }

        /* Matrix Container */
        .matrix-container { flex: 1; overflow: auto; padding: 0 56px 48px 56px; scroll-behavior: smooth; }
        .matrix-container::-webkit-scrollbar { height: 10px; width: 10px; }
        .matrix-container::-webkit-scrollbar-track { background: transparent; }
        .matrix-container::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 10px; border: 2px solid transparent; background-clip: content-box; }
        .matrix-container::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.4); }

        .matrix-table { border-collapse: separate; border-spacing: 0; width: max-content; min-width: 100%; position: relative; border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; overflow: hidden; background: rgba(255,255,255,0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); }
        
        .matrix-table thead th { position: sticky; top: 0; background: rgba(21, 23, 28, 0.95); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); z-index: 15; color: rgba(255,255,255,0.5); font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: 1px; height: 80px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sticky-col { position: sticky !important; left: 0; background: rgba(21, 23, 28, 0.95) !important; backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); z-index: 16 !important; border-right: 1px solid rgba(255,255,255,0.08) !important; padding-left: 20px !important; min-width: 250px !important; }
        thead th.sticky-col { z-index: 21 !important; background: rgba(21, 23, 28, 0.98) !important; border-bottom: 1px solid rgba(255,255,255,0.08) !important; display: flex; align-items: center; justify-content: center; }
        
        .col-sun { background: rgba(239, 68, 68, 0.05) !important; border-right: 1px solid rgba(239, 68, 68, 0.1) !important; }
        .matrix-table thead th.col-sun { background: rgba(45, 25, 30, 0.95) !important; }
        
        .matrix-table td { padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.03); background: transparent; }
        .matrix-table tr:hover td { background: rgba(255,255,255,0.03); }
        
        .status-cell { text-align: center !important; min-width: 44px; border-right: 1px solid rgba(255,255,255,0.02); color: rgba(255,255,255,0.4); font-size: 12px; }
        .summary-col { position: sticky; right: 0; background: rgba(21, 23, 28, 0.95); z-index: 10; font-weight: 700; text-align: center !important; border-left: 1px solid rgba(255,255,255,0.08); }
        .perc-col { right: 90px; width: 80px; }
        .stat-col { width: 90px; right: 0; }
        
        .attendance-indicator { width: 10px; height: 10px; border-radius: 50%; display: inline-block; background: rgba(255,255,255,0.05); }
        .present { background: #10b981; box-shadow: 0 0 10px rgba(16,185,129,0.5); }
        .absent { background: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.5); }
        
        .student-info { display: flex; align-items: center; gap: 14px; }
        .student-info img { width: 36px; height: 36px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); }
        .eligibility { font-size: 11px; padding: 4px 10px; border-radius: 8px; font-weight: 700; text-transform: uppercase; }
        .eligible { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
        .not-eligible { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }
        .holiday-label { font-size: 10px; font-weight: 800; color: #ef4444; opacity: 0.4; transform: rotate(-90deg); display: inline-block; letter-spacing: 2px; }

        .search-box { position:relative; width: 100%; }
        .search-box i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:rgba(255,255,255,0.4); font-size:13px; pointer-events:none; }
        .search-box input { width:100%; height:38px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:10px; color:#fff; padding-left:36px; font-family:'Inter'; font-size:13px; outline:none; transition:0.3s; }
        .search-box input:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.08); }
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
        <div class="content-header">
            <div class="header-section">
                <div class="header-info">
                    <h1 style="display:flex; align-items:center;">
                        <a href="<?= $isAdmin ? '../dashboard.php' : '../faculty/dashboard.php' ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                        Attendance Matrix
                        <?php if($isAdmin): ?>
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
                        <?php endif; ?>
                    </h1>
                    <p style="margin-left:52px;">Monthly visual record for <strong><?= $monthName ?> <?= $year ?></strong></p>
                </div>
                <div class="topbar-right">
                    <form method="GET" style="display:flex; gap:12px; align-items:center;">
                        <div class="select-wrapper select-wrapper-icon">
                            <i class="fas fa-calendar-alt" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:rgba(255,255,255,0.5); font-size:13px; pointer-events:none;"></i>
                            <select name="month" onchange="this.form.submit()">
                                <?php for($m=1; $m<=12; $m++): ?>
                                    <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,10)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="select-wrapper">
                            <select name="year" onchange="this.form.submit()">
                                <?php for($y=date('Y')-2; $y<=date('Y'); $y++): ?>
                                    <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <a href="?month=<?= $month ?>&year=<?= $year ?>&export_matrix=1" class="btn-view"><i class="fas fa-file-excel" style="margin-right:8px; color:rgba(255,255,255,0.5);"></i> Export Excel</a>
                    </form>
                </div>
            </div>

            <div class="tab-group">
                <a href="attendance.php" class="tab-btn">Daily Roll Call</a>
                <a href="attendance_matrix.php" class="tab-btn active">Monthly Matrix View</a>
            </div>
        </div>

        <div class="matrix-container">
            <table class="matrix-table">
                <thead>
                    <tr>
                        <th class="sticky-col" style="height:80px; padding:12px 20px !important;">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="matrixSearch" placeholder="Filter students...">
                            </div>
                        </th>
                        <?php for($d=1; $d<=$daysInMonth; $d++): 
                            $dayName = date('D', mktime(0, 0, 0, $month, $d, $year));
                            $isSun = $dayName === 'Sun';
                        ?>
                            <th class="status-cell <?= $isSun ? 'col-sun' : '' ?>" style="vertical-align:bottom; padding-bottom:14px;">
                                <div style="font-size:10px; opacity:0.5; margin-bottom:6px; font-weight:700;"><?= $dayName ?></div>
                                <div style="font-size:14px; color:<?= $isSun ? '#ef4444' : '#fff' ?>; font-weight:700;"><?= $d ?></div>
                                <?php if($isSun): ?><div style="position:absolute; top:0; left:0; width:100%; height:3px; background:#ef4444; opacity:0.8;"></div><?php endif; ?>
                            </th>
                        <?php endfor; ?>
                        <th class="summary-col perc-col">Total %</th>
                        <th class="summary-col stat-col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): 
                        $sid = $s['student_id'];
                        $presentCount = 0;
                        $totalMarked = 0;
                        $s_img = !empty($s['profile_image']) ? '../uploads/students/' . htmlspecialchars($s['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($s['name']).'&background=random&color=fff&size=64';
                    ?>
                    <tr>
                        <td class="sticky-col">
                            <div class="student-info">
                                <img src="<?= $s_img ?>" alt="">
                                <div>
                                    <div class="student-name" style="font-weight:600; color:#fff; font-size:14px;"><?= htmlspecialchars($s['name']) ?></div>
                                    <div class="student-id" style="font-size:12px; color:rgba(255,255,255,0.5);"><?= htmlspecialchars($sid) ?></div>
                                </div>
                            </div>
                        </td>
                        <?php for($d=1; $d<=$daysInMonth; $d++): 
                            $isSun = date('D', mktime(0, 0, 0, $month, $d, $year)) === 'Sun';
                            $status = $attData[$sid][$d] ?? '';
                            if($status) $totalMarked++;
                            if($status === 'Present') $presentCount++;
                        ?>
                            <td class="status-cell <?= $isSun ? 'col-sun' : '' ?>">
                                <?php if(!$isSun): ?>
                                    <span class="attendance-indicator <?= strtolower($status) ?: 'empty' ?>" 
                                          title="<?= $status ? "$status on Day $d" : "No record" ?>"></span>
                                <?php else: ?>
                                    <span class="holiday-label">SUN</span>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                        
                        <?php 
                            $percent = $totalMarked > 0 ? round(($presentCount / $totalMarked) * 100, 1) : 0;
                            $isEligible = $percent >= 75;
                        ?>
                        <td class="summary-col perc-col percentage" style="color: <?= $isEligible ? '#10b981' : '#ef4444' ?>"><?= $percent ?>%</td>
                        <td class="summary-col stat-col">
                            <span class="eligibility <?= $isEligible ? 'eligible' : 'not-eligible' ?>">
                                <?= $isEligible ? 'Eligible' : 'Low' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script>
    // Live Search for Student Matrix
    document.getElementById('matrixSearch')?.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        const rows = document.querySelectorAll('.matrix-table tbody tr');
        
        rows.forEach(row => {
            const name = row.querySelector('.student-name')?.textContent.toLowerCase() || "";
            const sid = row.querySelector('.student-id')?.textContent.toLowerCase() || "";
            
            if (name.includes(query) || sid.includes(query)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
</script>

</body>
</html>




