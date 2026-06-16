<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit;
}
$isAdmin = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);
$studentId = $_SESSION['student_id'] ?? '';
$studentCourse = $_SESSION['student_course'] ?? '';
include '../db.php';

$condExams = " WHERE 1=1 ";
$condSubs = " WHERE 1=1 ";
$condMarks = " JOIN exams ON marks.exam_id = exams.id WHERE 1=1 ";

if ($isStudent) {
    $sc_safe = mysqli_real_escape_string($conn, $studentCourse);
    $condExams .= " AND exams.course = '$sc_safe'";
    $condSubs .= " AND subjects.course = '$sc_safe'";
    $condMarks .= " AND exams.course = '$sc_safe' AND marks.student_id = '$studentId'";
} elseif (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $condExams .= " AND exams.course = '$sc_safe'";
    $condSubs .= " AND subjects.course = '$sc_safe'";
    $condMarks .= " AND exams.course = '$sc_safe'";
}

if (!$isAdmin && isset($_SESSION['faculty'])) {
    $f_id = (int)$_SESSION['faculty'];
    $f_exam_ids = "SELECT exam_id FROM exam_invigilators WHERE faculty_id = $f_id";
    $condExams .= " AND exams.id IN ($f_exam_ids)";
    $condMarks .= " AND exams.id IN ($f_exam_ids)";
    $condSubs .= " AND subjects.subject_name IN (SELECT subject FROM exams WHERE id IN ($f_exam_ids))";
}

$examCountRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM exams $condExams");
$totalExams = mysqli_fetch_assoc($examCountRes)['c'] ?? 0;

$subCountRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM subjects $condSubs");
$totalSubjects = mysqli_fetch_assoc($subCountRes)['c'] ?? 0;

$markCountRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM marks $condMarks");
$totalMarksEntry = mysqli_fetch_assoc($markCountRes)['c'] ?? 0;

$studentsGradedRes = mysqli_query($conn, "SELECT COUNT(DISTINCT marks.student_id) as c FROM marks $condMarks");
$studentsGraded = mysqli_fetch_assoc($studentsGradedRes)['c'] ?? 0;

$avgScoreQuery = "SELECT AVG((marks.marks_obtained / subjects.max_marks) * 100) as avg_score 
                  FROM marks 
                  JOIN subjects ON marks.subject_id = subjects.id 
                  JOIN exams ON marks.exam_id = exams.id 
                  $condExams";
$avgScoreRes = mysqli_query($conn, $avgScoreQuery);
$avgScore = round(mysqli_fetch_assoc($avgScoreRes)['avg_score'] ?? 0, 1);

$recentExamsQuery = "
    SELECT exams.*, subjects.course, 
    (SELECT COUNT(*) FROM marks WHERE marks.exam_id = exams.id) as graded_count,
    (SELECT COUNT(*) FROM students WHERE students.course = exams.course) as total_students
    FROM exams 
    JOIN subjects ON exams.subject = subjects.subject_name
    $condExams
    GROUP BY exams.id 
    ORDER BY exam_date DESC LIMIT 5
";
$recentExamsRes = mysqli_query($conn, $recentExamsQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academics – Nova Crest University</title>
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

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 20px; padding: 24px; transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card .label { font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
        .stat-card .value { font-size: 32px; font-weight: 800; color: #fff; line-height: 1; }

        /* Hub Layout */
        .hub-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; }

        /* Panels */
        .panel { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .panel-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 16px; }
        .panel-header h3 { font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .panel-header a { font-size: 13px; color: rgba(255,255,255,0.5); text-decoration: none; font-weight: 600; transition: 0.2s; }
        .panel-header a:hover { color: #fff; }

        /* Tables */
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 12px; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase; color: var(--text-muted); padding: 12px 16px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.08); }
        tbody td { padding: 16px; font-size: 14px; color: #fff; border-bottom: 1px solid rgba(255,255,255,0.04); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        .exam-title { font-weight: 700; color: #fff; }

        /* Progress Bar */
        .progress-container { width: 100%; max-width: 150px; }
        .progress-info { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 6px; font-weight: 600; }
        .progress-bar { height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 10px; transition: width 0.4s ease; }

        /* Action Links */
        .action-list { display: flex; flex-direction: column; gap: 12px; }
        .action-link { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-radius: 14px; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); color: #fff; text-decoration: none; font-size: 14px; font-weight: 600; transition: 0.2s; }
        .action-link i { color: rgba(255,255,255,0.4); width: 20px; text-align: center; font-size: 16px; }
        .action-link:hover { background: rgba(255,255,255,0.08); transform: translateX(4px); }

        @media (max-width: 1024px) { .hub-layout { grid-template-columns: 1fr; } }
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
                    <a href="<?= $isAdmin ? '../dashboard.php' : '../faculty/dashboard.php' ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1 style="display:flex;align-items:center;">
                            Academics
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
                        <p>Global student records and examination results</p>
                    </div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="label">Total Subjects</div>
                    <div class="value"><?= $totalSubjects ?></div>
                </div>
                <div class="stat-card">
                    <div class="label">Exams Logged</div>
                    <div class="value" style="color: #60a5fa"><?= $totalExams ?></div>
                </div>
                <div class="stat-card">
                    <div class="label">Students Graded</div>
                    <div class="value" style="color: #a78bfa"><?= $studentsGraded ?></div>
                </div>
                <div class="stat-card">
                    <div class="label">Avg. Score</div>
                    <div class="value" style="color: #fbbf24"><?= $avgScore ?>%</div>
                </div>
            </div>

            <div class="hub-layout">
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-list-check"></i> <?= $isStudent ? 'My Performance Records' : 'Recent Exam Records' ?></h3>
                        <?php if(!$isStudent): ?>
                        <a href="enter_marks.php">Grade More <i class="fas fa-arrow-right"></i></a>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Exam Title</th>
                                    <th>Course</th>
                                    <th>Date</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($recentExamsRes) > 0): ?>
                                    <?php while($ex = mysqli_fetch_assoc($recentExamsRes)): 
                                        $examName = $ex['subject'] ?? 'Untitled Exam'; 
                                        $graded = $ex['graded_count'];
                                        $total = $ex['total_students'];
                                        $pct = $total > 0 ? min(100, round(($graded / $total) * 100)) : 0;
                                        
                                        $color = "#ef4444";
                                        if($pct >= 100) $color = "#10b981";
                                        else if($pct > 0) $color = "#fbbf24";
                                    ?>
                                        <tr>
                                            <td class="exam-title"><?= htmlspecialchars($examName) ?></td>
                                            <td style="color: var(--text-muted)"><?= htmlspecialchars($ex['course'] ?? 'N/A') ?></td>
                                            <td style="color: var(--text-muted)"><?= date('d M Y', strtotime($ex['exam_date'])) ?></td>
                                            <td>
                                                <div class="progress-container">
                                                    <div class="progress-info">
                                                        <span><?= $graded ?> / <?= $total ?></span>
                                                        <span style="color: <?= $color ?>"><?= $pct ?>%</span>
                                                    </div>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill" style="width: <?= $pct ?>%; background: <?= $color ?>;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" style="text-align:center; padding:48px; color:var(--text-muted);">No exams added yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="right-col">
                    <div class="panel">
                        <div class="panel-header">
                            <h3><i class="fas fa-rocket"></i> <?= $isStudent ? 'Academic Tools' : 'Fast Actions' ?></h3>
                        </div>
                        <div class="action-list">
                            <?php if(!$isStudent): ?>
                            <a href="enter_marks.php" class="action-link">
                                <i class="fas fa-plus"></i> Mass Grading
                            </a>
                            <a href="report_card.php" class="action-link">
                                <i class="fas fa-id-card"></i> Student Report Cards
                            </a>
                            <?php else: ?>
                            <a href="report_card.php?id=<?= $studentId ?>" class="action-link">
                                <i class="fas fa-file-pdf"></i> Download Report Card
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>


