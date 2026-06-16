<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) {
    header("Location: ../index.php");
    exit;
}
$isAdmin = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);
$relPath = '../'; 
include '../db.php';

// Handle AJAX Update
if (isset($_POST['update_facet'])) {
    if (!$isAdmin) die("Unauthorized");
    $day = mysqli_real_escape_string($conn, $_POST['day']);
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    $pidx = (int)$_POST['period_idx'];
    $fname = mysqli_real_escape_string($conn, $_POST['faculty_name']);
    
    $check = mysqli_query($conn, "SELECT id FROM timetable_data WHERE day='$day' AND course='$course' AND period_idx=$pidx");
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE timetable_data SET faculty_name='$fname' WHERE day='$day' AND course='$course' AND period_idx=$pidx");
    } else {
        mysqli_query($conn, "INSERT INTO timetable_data (course, day, period_idx, faculty_name) VALUES ('$course', '$day', $pidx, '$fname')");
    }
    echo "success"; exit;
}

$allFacRes = mysqli_query($conn, "SELECT * FROM faculty");
$facultyMap = [];
if($allFacRes) {
    while($f = mysqli_fetch_assoc($allFacRes)) {
        $facultyMap[$f['name']] = $f;
    }
}

$coursesToShow = [];
$activeLabel = '';
if ($isStudent) {
    $coursesToShow[] = mysqli_real_escape_string($conn, $_SESSION['student_course']);
    $activeLabel = $_SESSION['student_course'];
} else {
    $activeLabel = $_SESSION['active_course'] ?? 'All';
    if (!empty($activeLabel) && $activeLabel !== 'Both' && $activeLabel !== 'All') {
        $coursesToShow[] = mysqli_real_escape_string($conn, $activeLabel);
    } else {
        $res = mysqli_query($conn, "SELECT course_name FROM courses");
        if ($res) { while($r = mysqli_fetch_assoc($res)) { $coursesToShow[] = $r['course_name']; } }
        else { $coursesToShow = ['BCA', 'BBA']; }
    }
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$language_subjects = ['English', 'Hindi', 'Kannada', 'Sanskrit', 'Urdu', 'Tamil', 'Telugu', 'French', 'German'];

$periods = [
    ['name' => 'PERIOD 1', 'time' => '09:00 AM - 10:00 AM', 'type' => 'class'],
    ['name' => 'PERIOD 2', 'time' => '10:00 AM - 11:00 AM', 'type' => 'class'],
    ['name' => 'SMALL BREAK', 'time' => '11:00 AM TO 11:15 AM', 'type' => 'break'],
    ['name' => 'PERIOD 3', 'time' => '11:15 AM - 12:15 PM', 'type' => 'class'],
    ['name' => 'PERIOD 4', 'time' => '12:15 PM - 01:15 PM', 'type' => 'class'],
    ['name' => 'LUNCH BREAK', 'time' => '01:15 PM TO 02:15 PM', 'type' => 'lunch'],
    ['name' => 'PERIOD 5', 'time' => '02:15 PM - 03:15 PM', 'type' => 'class'],
    ['name' => 'PERIOD 6', 'time' => '03:15 PM - 04:15 PM', 'type' => 'class']
];

// Excel Export
if (isset($_GET['export'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="timetable_' . date('Y-m-d') . '.xls"');
    foreach ($coursesToShow as $courseName) {
        echo "<h2>Timetable: " . htmlspecialchars($courseName) . "</h2><table border='1'><tr><th>Day \ Periods</th>";
        foreach($periods as $p) echo "<th>{$p['name']} <br> {$p['time']}</th>";
        echo "</tr>";
        foreach ($days as $di => $day) {
            echo "<tr><td><strong>$day</strong></td>";
            foreach ($periods as $pi => $p) {
                if ($p['type'] !== 'class') {
                    if ($di === 0) echo "<td rowspan='" . count($days) . "' style='text-align:center; background:#f0f0f0;'><strong>{$p['name']}</strong></td>";
                } else {
                    echo "<td>Class Session</td>";
                }
            }
            echo "</tr>";
        }
        echo "</table><br>";
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timetable – Nova Crest University</title>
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
            height: 100vh; width: 100vw;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            overflow: hidden; 
            background: #0d0f12;
        }

        /* --- LIQUID BACKGROUND --- */
        .liquid-bg { position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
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

        /* SIDEBAR STYLING - Standardized */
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
        .sidebar .sidebar-footer { margin-top: auto !important; padding-top: 16px !important; border-top: 1px solid rgba(255,255,255,0.05) !important; }

        /* Main Content */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; }
        .main-content::-webkit-scrollbar { display: none; }
        .top-container { width: 100%; max-width: 1400px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; gap: 16px; flex-wrap: wrap; }
        .header-left { display: flex; gap: 16px; align-items: center; }
        .header-info h1 { font-size: 32px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
        .course-tag { font-size: 12px; padding: 4px 12px; border-radius: 12px; background: rgba(255,255,255,0.1); color: var(--text-muted); border: 1px solid rgba(255,255,255,0.15); text-transform: uppercase; letter-spacing: 1px; font-weight: 700; }
        .header-info p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        .btn-excel { background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 12px 24px; border-radius: 12px; font-size: 14px; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 8px; transition: 0.2s; }
        .btn-excel:hover { background: rgba(16, 185, 129, 0.2); transform: translateY(-1px); }

        /* Timetable Table Styles */
        .timetable-panel { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 24px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); margin-bottom: 40px; }
        .timetable-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .timetable-table th, .timetable-table td { border: 1px solid rgba(255, 255, 255, 0.04); text-align: center; vertical-align: middle; padding: 12px 6px; }
        
        .timetable-table thead th { background: rgba(255, 255, 255, 0.03); padding: 20px 10px; }
        .period-name { font-size: 12px; font-weight: 800; color: #fff; margin-bottom: 4px; }
        .period-time { font-size: 10px; color: var(--text-muted); font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 4px; }

        .day-cell { background: rgba(255, 255, 255, 0.02); width: 140px; font-weight: 800; font-size: 14px; color: #fff; border-right: 1px solid rgba(255, 255, 255, 0.08) !important; }
        
        .class-cell { position: relative; cursor: pointer; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); background: rgba(255, 255, 255, 0.01); height: 100px; }
        .class-cell:hover { background: rgba(255, 255, 255, 0.06); transform: scale(1.02); z-index: 10; border-radius: 8px; border: 1px solid rgba(255, 255, 255, 0.2); box-shadow: 0 10px 30px rgba(0,0,0,0.3); }

        .subj-name { font-weight: 700; font-size: 13px; color: #fff; line-height: 1.4; margin-bottom: 8px; }
        .room-tag { font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; justify-content: center; gap: 4px; }

        /* Break / Lunch cells */
        .break-cell { width: 50px !important; background: rgba(255, 255, 255, 0.03); position: relative; border-left: 1px solid rgba(255, 255, 255, 0.08) !important; border-right: 1px solid rgba(255, 255, 255, 0.08) !important; }
        .vertical-label { writing-mode: vertical-rl; transform: rotate(180deg); font-size: 11px; font-weight: 800; color: var(--text-muted); letter-spacing: 2px; text-transform: uppercase; white-space: nowrap; margin: 0 auto; display: flex; align-items: center; justify-content: center; gap: 12px; }

        .sunday-row td { background: rgba(239, 68, 68, 0.03); height: 50px; border-color: rgba(239, 68, 68, 0.1); }
        .holiday-text { font-size: 12px; font-weight: 800; color: #ef4444; letter-spacing: 6px; text-transform: uppercase; display: flex; align-items: center; justify-content: center; gap: 12px; opacity: 0.8; }

        /* Tooltip Card */
        .tooltip-card { position: absolute; bottom: 100%; left: 50%; transform: translate(-50%, 0) scale(0.9); opacity: 0; visibility: hidden; pointer-events: none; background: #1a1c21; border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 16px; padding: 16px; width: 240px; box-shadow: 0 15px 40px rgba(0,0,0,0.5); transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); z-index: 100; }
        .class-cell:hover .tooltip-card { opacity: 1; visibility: visible; transform: translate(-50%, -12px) scale(1); }
        .tooltip-content { display: flex; align-items: center; gap: 12px; }
        .fac-avatar { width: 44px; height: 44px; border-radius: 12px; object-fit: cover; border: 1px solid rgba(255,255,255,0.1); }
        .fac-initials { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-weight: 700; color: #fff; font-size: 14px; }
        .fac-info { text-align: left; }
        .fac-info h5 { font-size: 13px; font-weight: 700; color: #fff; margin-bottom: 2px; }
        .fac-info p { font-size: 11px; color: var(--text-muted); }

        /* Edit Trigger */
        .edit-trigger { position: absolute; top: 8px; right: 8px; width: 28px; height: 28px; background: rgba(255,255,255,0.1); border-radius: 8px; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px; opacity: 0; transition: 0.2s; }
        .class-cell:hover .edit-trigger { opacity: 1; }
        .edit-trigger:hover { background: rgba(255,255,255,0.2); transform: scale(1.1); }

        /* Modal Styles */
        .modal-overlay { display: none; position: fixed; inset: 0; z-index: 1000; background: rgba(0, 0, 0, 0.8); backdrop-filter: blur(15px); align-items: center; justify-content: center; padding: 20px; }
        .modal-card { background: #15181c; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 24px; width: 100%; max-width: 400px; padding: 32px; box-shadow: 0 25px 50px rgba(0,0,0,0.5); }
        .modal-header { margin-bottom: 24px; text-align: center; }
        .modal-header h3 { font-size: 20px; font-weight: 700; color: #fff; display: flex; align-items: center; justify-content: center; gap: 10px; }
        
        .form-field { margin-bottom: 20px; }
        .form-label { display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
        .modal-select { width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; padding: 14px 18px; border-radius: 12px; font-family: 'Inter'; font-size: 14px; outline: none; transition: 0.2s; }
        .modal-select:focus { border-color: rgba(255,255,255,0.3); background: rgba(255,255,255,0.08); }
        
        .modal-footer { display: flex; gap: 12px; margin-top: 24px; }
        .m-btn { flex: 1; padding: 12px; border-radius: 12px; font-family: 'Inter'; font-size: 14px; font-weight: 700; cursor: pointer; transition: 0.2s; border: none; }
        .btn-m-save { background: #fff; color: #000; }
        .btn-m-save:hover { background: rgba(255,255,255,0.9); transform: translateY(-1px); }
        .btn-m-cancel { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.1); }
        .btn-m-cancel:hover { background: rgba(255,255,255,0.15); }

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
                <div class="header-left">
                    <a href="<?= $isAdmin ? '../dashboard.php' : ($isFaculty ? '../faculty/dashboard.php' : '../portal/index.php') ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1 style="display:flex;align-items:center;">
                            Timetable
                            <?php if($isAdmin): ?>
                            <form action="../set_course.php" method="POST" style="display:inline-flex; align-items:center; margin-left:12px; margin-bottom:0;">
                                <input type="hidden" name="return_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                                <select name="course" onchange="this.form.submit()" style="appearance:none; -webkit-appearance:none; font-size:12px; padding:4px 28px 4px 12px; border-radius:12px; background: rgba(255,255,255,0.1) url('data:image/svg+xml;utf8,<svg fill=%22%23ffffff%22 height=%2220%22 viewBox=%220 0 24 24%22 width=%2220%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/></svg>') no-repeat right 4px center; border:1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.8); font-family:'Inter', sans-serif; font-weight:700; outline:none; cursor:pointer; text-transform:uppercase; letter-spacing:1px; transition:0.2s;">
                                    <?php $currCourse = $_SESSION['active_course'] ?? 'Both'; ?>
                                    <option value="Both" <?= $currCourse === 'All' || $currCourse === 'Both' ? 'selected' : '' ?>>ALL</option>
                                    <option value="BCA" <?= $currCourse === 'BCA' ? 'selected' : '' ?>>BCA</option>
                                    <option value="BBA" <?= $currCourse === 'BBA' ? 'selected' : '' ?>>BBA</option>
                                    <option value="BCom" <?= $currCourse === 'BCom' ? 'selected' : '' ?>>BCOM</option>
                                </select>
                            </form>
                            <?php endif; ?>
                        </h1>
                        <p>Academic schedule and session overview</p>
                    </div>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="?export=1" class="btn-excel"><i class="fas fa-file-excel"></i> Export Excel</a>
                </div>
            </div>

            <?php foreach($coursesToShow as $courseName): 
                $subs = [];
                $res = mysqli_query($conn, "SELECT subject_name FROM subjects WHERE course='$courseName'");
                if($res) { while($r = mysqli_fetch_assoc($res)) { $subs[] = $r['subject_name']; } }
                if(empty($subs)) $subs = ["Core Module 1", "Core Module 2", "Lab Series", "Theory Module", "Elective"];

                $coreFacs = []; $langFacs = [];
                $lang_safe = array_map(fn($s) => "'" . mysqli_real_escape_string($conn, $s) . "'", $language_subjects);
                $lang_in = implode(',', $lang_safe);
                
                $cfRes = mysqli_query($conn, "SELECT name FROM faculty WHERE department='" . mysqli_real_escape_string($conn, $courseName) . "'");
                if($cfRes) { while($r = mysqli_fetch_assoc($cfRes)) { $coreFacs[] = $r['name']; } }
                $lfRes = mysqli_query($conn, "SELECT name FROM faculty WHERE department IN ($lang_in)");
                if($lfRes) { while($r = mysqli_fetch_assoc($lfRes)) { $langFacs[] = $r['name']; } }
                
                if(empty($coreFacs)) $coreFacs = ["Core Teacher"];
                if(empty($langFacs)) $langFacs = ["Language Teacher"];
            ?>
            <div class="timetable-panel">
                <table class="timetable-table">
                    <thead>
                        <tr>
                            <th style="width:140px;">Day \ Periods</th>
                            <?php foreach($periods as $p): ?>
                                <?php if ($p['type'] === 'class'): ?>
                                    <th>
                                        <div class="period-name"><?= $p['name'] ?></div>
                                        <div class="period-time"><i class="far fa-clock"></i> <?= $p['time'] ?></div>
                                    </th>
                                <?php else: ?>
                                    <th style="width:50px; padding:0;"></th>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($days as $di => $day): ?>
                            <tr>
                                <td class="day-cell"><?= $day ?></td>
                                <?php foreach ($periods as $pi => $p): ?>
                                    <?php if ($p['type'] !== 'class'): ?>
                                        <?php if ($di === 0): ?>
                                            <td rowspan="<?= count($days) ?>" class="break-cell">
                                                <div class="vertical-label">
                                                    <span><?= $p['name'] ?></span>
                                                    <span style="opacity: 0.5;"><?= $p['time'] ?></span>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php 
                                            $pIdx = $pi;
                                            $dbRes = mysqli_query($conn, "SELECT faculty_name FROM timetable_data WHERE day='$day' AND course='" . mysqli_real_escape_string($conn, $courseName) . "' AND period_idx=$pIdx");
                                            $dbData = ($dbRes) ? mysqli_fetch_assoc($dbRes) : null;

                                            $si = ($di + $pi) % count($subs);
                                            $subName = $subs[$si];
                                            
                                            if ($dbData && !empty($dbData['faculty_name'])) {
                                                $teacher = $dbData['faculty_name'];
                                            } else {
                                                $isLangSub = in_array($subName, $language_subjects);
                                                $teacher = $isLangSub ? $langFacs[($di + $pi) % count($langFacs)] : $coreFacs[($di + $pi) % count($coreFacs)];
                                            }
                                            $room = 'RM ' . (101 + ($pi % 5));
                                        ?>
                                        <td class="class-cell">
                                            <?php if($isAdmin): ?>
                                                <div class="edit-trigger" onclick="openEditModal('<?= $day ?>', '<?= $courseName ?>', <?= $pIdx ?>, '<?= addslashes($teacher) ?>', '<?= addslashes($subName) ?>')">
                                                    <i class="fas fa-pencil"></i>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="subj-name"><?= htmlspecialchars($subName) ?></div>
                                            <div class="room-tag"><i class="fas fa-door-open"></i> <?= $room ?></div>

                                            <div class="tooltip-card">
                                                <div class="tooltip-content">
                                                    <?php 
                                                    $fData = $facultyMap[$teacher] ?? null;
                                                    if ($fData && !empty($fData['profile_image'])): ?>
                                                        <img src="../uploads/faculty/<?= htmlspecialchars($fData['profile_image']) ?>" class="fac-avatar">
                                                    <?php else: 
                                                        $parts = explode(' ', $teacher); $init = ''; foreach($parts as $prt) if(!empty($prt)) $init .= strtoupper($prt[0]);
                                                    ?>
                                                        <div class="fac-initials"><?= substr($init,0,2) ?></div>
                                                    <?php endif; ?>
                                                    <div class="fac-info">
                                                        <h5><?= htmlspecialchars($teacher) ?></h5>
                                                        <p><?= $room ?> • Session Info</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="sunday-row">
                            <td class="day-cell" style="color: #ef4444;">Sunday</td>
                            <td colspan="<?= count($periods) ?>" class="holiday-text">
                                <i class="fas fa-umbrella-beach"></i> Weekly Holiday
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i> Session Assignment</h3>
        </div>
        <div id="modalSlotInfo" style="font-size: 13px; color: var(--text-muted); text-align: center; margin-bottom: 24px; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 12px;"></div>
        
        <div class="form-field">
            <label class="form-label">Assign Faculty</label>
            <select id="teacherSelect" class="modal-select">
                <option value="">-- Choose Faculty --</option>
                <?php 
                if ($allFacRes) {
                    mysqli_data_seek($allFacRes, 0);
                    while($f = mysqli_fetch_assoc($allFacRes)) {
                        echo '<option value="' . htmlspecialchars($f['name']) . '">' . htmlspecialchars($f['name']) . ' (' . htmlspecialchars($f['department']) . ')</option>';
                    }
                }
                ?>
            </select>
        </div>

        <div class="modal-footer">
            <button class="m-btn btn-m-cancel" onclick="closeEditModal()">Cancel</button>
            <button class="m-btn btn-m-save" onclick="saveTeacherAssignment()">Save Assignment</button>
        </div>
    </div>
</div>

<script>
let currentEditData = {};

function openEditModal(day, course, pidx, currentTeacher, subName) {
    currentEditData = { day, course, period_idx: pidx };
    document.getElementById('modalSlotInfo').innerHTML = `<strong>${day}</strong> • ${subName}<br>${course} Period ${pidx + 1}`;
    document.getElementById('teacherSelect').value = currentTeacher;
    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

function saveTeacherAssignment() {
    const faculty = document.getElementById('teacherSelect').value;
    const formData = new FormData();
    formData.append('update_facet', 1);
    formData.append('day', currentEditData.day);
    formData.append('course', currentEditData.course);
    formData.append('period_idx', currentEditData.period_idx);
    formData.append('faculty_name', faculty);

    fetch('timetable.php', { method: 'POST', body: formData })
    .then(r => r.text())
    .then(data => {
        if(data.trim() === 'success') location.reload();
        else alert('Error updating teacher');
    });
}
</script>

</body>
</html>




