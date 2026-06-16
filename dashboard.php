<?php
ob_start();
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}

include 'db.php';

// Ensure courses table exists
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(50) NOT NULL UNIQUE,
    is_default TINYINT(1) DEFAULT 0
)");

$chk = mysqli_query($conn, "SELECT COUNT(*) as c FROM courses");
if (mysqli_fetch_assoc($chk)['c'] == 0) {
    mysqli_query($conn, "INSERT IGNORE INTO courses (course_name, is_default) VALUES ('BCA', 1), ('BBA', 1)");
}

// Handle Add / Delete Course
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_course']) && !empty(trim($_POST['new_course_name']))) {
        $nc = mysqli_real_escape_string($conn, trim(strtoupper($_POST['new_course_name'])));
        mysqli_query($conn, "INSERT IGNORE INTO courses (course_name) VALUES ('$nc')");
        header("Location: dashboard.php");
        exit;
    }
    if (isset($_POST['delete_course']) && !empty($_POST['course_id'])) {
        $cid = (int)$_POST['course_id'];
        mysqli_query($conn, "DELETE FROM courses WHERE id=$cid AND is_default=0");
        header("Location: dashboard.php");
        exit;
    }
}

// Fetch all courses for tabs
$coursesRes = mysqli_query($conn, "SELECT * FROM courses ORDER BY id ASC");
$allCourses = [];
while($c = mysqli_fetch_assoc($coursesRes)) {
    $allCourses[] = $c;
}

// Filter logic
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

$course_cond = "";
$att_join = "";
$att_cond = "";

if ($selected_course !== 'All') {
    $sc_safe = mysqli_real_escape_string($conn, $selected_course);
    $course_cond = "WHERE course = '$sc_safe'";
    $att_join = "JOIN students s ON attendance.student_id = s.student_id";
    $att_cond = "WHERE s.course = '$sc_safe'";
}

// Consolidated Stats
$stud_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM students $course_cond"))['t'];
$proj_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects $course_cond"))['t'];
$exam_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM exams $course_cond"))['t'];

// Attendance Stats
$sess_totalQuery = "SELECT COUNT(*) as t FROM attendance $att_join $att_cond";
$sess_total = mysqli_fetch_assoc(mysqli_query($conn, $sess_totalQuery))['t'];

$pres_totalQuery = "SELECT COUNT(*) as t FROM attendance $att_join " . ($att_cond ? "$att_cond AND " : "WHERE ") . "status='Present'";
$pres_total = mysqli_fetch_assoc(mysqli_query($conn, $pres_totalQuery))['t'];

$abs_totalQuery = "SELECT COUNT(*) as t FROM attendance $att_join " . ($att_cond ? "$att_cond AND " : "WHERE ") . "status='Absent'";
$abs_total = mysqli_fetch_assoc(mysqli_query($conn, $abs_totalQuery))['t'];

$percentage = $sess_total > 0 ? round(($pres_total / $sess_total) * 100, 2) : 0;

// Project Breakdown
$proj_pending   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects " . ($course_cond ? "$course_cond AND " : "WHERE ") . "status='Pending'"))['t'];
$proj_ongoing   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects " . ($course_cond ? "$course_cond AND " : "WHERE ") . "status='Ongoing'"))['t'];
$proj_completed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects " . ($course_cond ? "$course_cond AND " : "WHERE ") . "status='Completed'"))['t'];

// Upcoming Exams
$exam_upcoming = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM exams " . ($course_cond ? "$course_cond AND " : "WHERE ") . "exam_date >= CURDATE()"))['t'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Nova Crest University</title>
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
        .liquid-bg {
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            background: #0d0f12;
            z-index: 0;
            overflow: hidden;
        }
        .liquid-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.7;
            animation: liquidFlow 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1);
        }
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
        .glass-app-container {
            position: relative;
            z-index: 2;
            width: 100vw;
            height: 100vh;
            display: flex;
            background: transparent;
            overflow: hidden;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            scrollbar-gutter: stable;
        }
        .main-content::-webkit-scrollbar { display: none; }

        /* Header Section */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
        }
        .header-info h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
        }
        .header-info p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        .avatar-placeholder {
            width: 44px; height: 44px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; font-weight: 700;
            color: #fff;
            backdrop-filter: blur(10px);
        }

        /* Course Switcher */
        .course-switcher {
            display: flex;
            gap: 10px;
            margin-bottom: 40px;
            align-items: center;
            flex-wrap: wrap;
        }
        .course-switcher a, .course-switcher button {
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.6);
            padding: 10px 24px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            backdrop-filter: blur(20px);
            transition: all 0.2s;
        }
        .course-switcher a:hover {
            background: rgba(255,255,255,0.08);
            color: #fff;
        }
        .course-switcher a.active {
            background: rgba(129, 140, 248, 0.2); /* Subtle indigo highlight */
            border: 1px solid rgba(129, 140, 248, 0.4);
            color: #fff;
            box-shadow: 0 4px 15px rgba(129, 140, 248, 0.2);
        }
        .course-switcher button {
            border-style: dashed;
            margin-left: 8px;
        }
        .course-switcher button:hover {
            background: rgba(255,255,255,0.08);
            border-style: solid;
        }

        .section-title {
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.5);
            margin-bottom: 20px;
            font-weight: 700;
        }

        /* Grid Logic from Image 1 */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        /* Visual Theme from Image 2 (Liquid Glass) */
        .metric-card {
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(40px) saturate(120%);
            -webkit-backdrop-filter: blur(40px) saturate(120%);
            border-radius: 20px;
            padding: 24px;
            border: 1px solid rgba(255,255,255,0.08);
            border-top: 1px solid rgba(255,255,255,0.25);
            border-left: 1px solid rgba(255,255,255,0.15);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2), inset 0 0 20px rgba(255,255,255,0.02);
            display: flex;
            flex-direction: column;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.3), inset 0 0 20px rgba(255,255,255,0.03);
        }
        .metric-card .icon-wrap {
            width: 36px; height: 36px;
            border-radius: 10px;
            background: rgba(255,255,255,0.03);
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        /* Desaturated frosted icons */
        .metric-card .icon-wrap i {
            font-size: 16px;
            color: rgba(255,255,255,0.8);
        }
        .metric-card p {
            font-size: 12px;
            color: rgba(255,255,255,0.6);
            margin-bottom: 8px;
            font-weight: 600;
        }
        .metric-card h2 {
            font-size: 32px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 8px;
            line-height: 1;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .metric-card span {
            font-size: 11px;
            color: rgba(255,255,255,0.4);
            margin-top: auto;
        }

        /* Attendance Bar Panel */
        .attendance-panel {
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(40px) saturate(120%);
            -webkit-backdrop-filter: blur(40px) saturate(120%);
            border-radius: 20px;
            padding: 32px 40px;
            border: 1px solid rgba(255,255,255,0.08);
            border-top: 1px solid rgba(255,255,255,0.25);
            border-left: 1px solid rgba(255,255,255,0.15);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2), inset 0 0 20px rgba(255,255,255,0.02);
        }
        .att-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .att-header span {
            font-size: 14px;
            color: rgba(255,255,255,0.6);
            font-weight: 600;
        }
        .att-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: #fff;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .progress-bar-container {
            height: 8px;
            background: rgba(255,255,255,0.05);
            border-radius: 4px;
            position: relative;
            overflow: hidden;
            margin-bottom: 12px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.2);
        }
        .progress-bar-fill {
            height: 100%;
            /* Sleek white/silver gradient to match the monochrome theme */
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.4), rgba(255, 255, 255, 0.9));
            border-radius: 4px;
            box-shadow: 0 0 15px rgba(255, 255, 255, 0.3);
            width: <?= $percentage ?>%;
        }
        .att-footer {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: rgba(255,255,255,0.4);
            font-weight: 600;
        }

        /* Add Course Modal */
        .modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); backdrop-filter: blur(15px); z-index: 1000; align-items: center; justify-content: center;
        }
        .modal-content {
            background: rgba(20, 20, 25, 0.8); padding: 32px; border-radius: 24px; width: 340px; 
            border: 1px solid rgba(255,255,255,0.15); border-top: 1px solid rgba(255,255,255,0.3);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            backdrop-filter: blur(20px);
        }
        .modal-content h3 { color: #fff; margin-bottom: 24px; font-size: 20px; font-weight: 700; }
        .modal-content input {
            width: 100%; padding: 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); 
            background: rgba(0,0,0,0.4); color: #fff; margin-bottom: 24px; outline: none; font-family: 'Inter'; font-size: 14px;
            transition: border 0.3s;
        }
        .modal-content input:focus { border-color: rgba(255,255,255,0.4); }
        .modal-content button {
            padding: 14px; border-radius: 12px; border: none; cursor: pointer; font-family: 'Inter'; font-weight: 700; font-size: 13px; width: 48%; transition: all 0.3s;
        }
        .btn-cancel { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); }
        .btn-cancel:hover { background: rgba(255,255,255,0.15); }
        .btn-save { background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.3); }
        .btn-save:hover { background: rgba(255,255,255,0.25); transform: translateY(-2px); }

        @media(max-width: 1400px) {
            .metrics-grid { grid-template-columns: repeat(4, 1fr); }
        }
        @media(max-width: 1100px) {
            .metrics-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media(max-width: 900px) {
            .metrics-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

<!-- Liquid Monochrome Grey Background -->
<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
    <div class="liquid-blob blob-4"></div>
</div>

<div class="glass-app-container">

    <?php 
    ob_start();
    $relPath = ""; 
    include 'includes/sidebar.php'; 
    $sidebarHtml = ob_get_clean();

    echo $sidebarHtml;
    ?>

    <div class="main-content">
        
        <div class="header-section">
            <div class="header-info">
                <h1>Welcome back, <?= htmlspecialchars($_SESSION['admin']) ?></h1>
                <p><?= date('l, d F Y') ?></p>
            </div>
            <div class="header-actions">
            </div>
        </div>

        <div class="course-switcher">
            <a href="dashboard.php?course=All" class="<?= $selected_course === 'All' ? 'active' : '' ?>">All Courses</a>
            <?php foreach($allCourses as $cItem): ?>
                <a href="dashboard.php?course=<?= urlencode($cItem['course_name']) ?>" class="<?= $selected_course === $cItem['course_name'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($cItem['course_name']) ?>
                </a>
            <?php endforeach; ?>
            <button onclick="document.getElementById('addCourseModal').style.display='flex'"><i class="fas fa-plus"></i> Add Course</button>
        </div>

        <h3 class="section-title">OVERVIEW &mdash; <?= strtoupper($selected_course) ?></h3>

        <div class="metrics-grid">
            <div class="metric-card">
                <div class="icon-wrap"><i class="fas fa-users"></i></div>
                <p>Total Students</p>
                <h2><?= $stud_total ?></h2>
                <span><?= $selected_course === 'All' ? 'Total enrolled' : "$selected_course students" ?></span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="far fa-calendar-alt"></i></div>
                <p>Total Sessions</p>
                <h2><?= $sess_total ?></h2>
                <span>Recorded sessions</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="fas fa-check-circle"></i></div>
                <p>Present</p>
                <h2><?= $pres_total ?></h2>
                <span>Marked present</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="fas fa-times-circle"></i></div>
                <p>Absent</p>
                <h2><?= $abs_total ?></h2>
                <span>Marked absent</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="fas fa-project-diagram"></i></div>
                <p>Total Projects</p>
                <h2><?= $proj_total ?></h2>
                <span>Assigned projects</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="far fa-clock"></i></div>
                <p>Pending</p>
                <h2><?= $proj_pending ?></h2>
                <span>Awaiting start</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="fas fa-spinner"></i></div>
                <p>Ongoing</p>
                <h2><?= $proj_ongoing ?></h2>
                <span>In progress</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="fas fa-check-double"></i></div>
                <p>Completed</p>
                <h2><?= $proj_completed ?></h2>
                <span>Finished</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="fas fa-file-alt"></i></div>
                <p>Total Exams</p>
                <h2><?= $exam_total ?></h2>
                <span>Scheduled exams</span>
            </div>
            
            <div class="metric-card">
                <div class="icon-wrap"><i class="far fa-calendar-check"></i></div>
                <p>Upcoming</p>
                <h2><?= $exam_upcoming ?></h2>
                <span>Upcoming exams</span>
            </div>
        </div>

        <h3 class="section-title">ATTENDANCE RATE</h3>

        <div class="attendance-panel">
            <div class="att-header">
                <span>Overall Attendance Percentage</span>
                <h2><?= $percentage ?>%</h2>
            </div>
            <div class="progress-bar-container">
                <div class="progress-bar-fill"></div>
            </div>
            <div class="att-footer">
                <span>0%</span>
                <span>Target: 75%</span>
                <span>100%</span>
            </div>
        </div>

    </div>

</div>

<!-- Add Course Modal -->
<div id="addCourseModal" class="modal-overlay">
    <div class="modal-content">
        <h3>Add New Course</h3>
        <form method="POST">
            <input type="text" name="new_course_name" placeholder="e.g. MCA, BSc" required>
            <div style="display:flex; gap:12px; justify-content:space-between;">
                <button type="button" class="btn-cancel" onclick="document.getElementById('addCourseModal').style.display='none'">Cancel</button>
                <button type="submit" name="add_course" class="btn-save">Save</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>