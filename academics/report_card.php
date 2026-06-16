<?php
ob_start();
session_start();
$isAdmin   = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);

if (!$isAdmin && !$isFaculty && !$isStudent) {
    header('Location: ../index.php');
    exit;
}

// If student, force the id to their own
if ($isStudent && !$isAdmin && !$isFaculty) {
    $_GET['id'] = $_SESSION['student_id'];
}

include '../db.php';

$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$student = null;
$marks = [];
$labels = [];
$data_scores = [];

if ($student_id) {
    $sRes = mysqli_query($conn, "SELECT * FROM students WHERE id = $student_id");
    if ($sRes && mysqli_num_rows($sRes) > 0) {
        $student = mysqli_fetch_assoc($sRes);
        
        $mRes = mysqli_query($conn, "SELECT s.subject_name, s.max_marks, m.marks_obtained, e.subject as exam_name 
                                    FROM marks m 
                                    JOIN subjects s ON m.subject_id = s.id 
                                    JOIN exams e ON m.exam_id = e.id 
                                    WHERE m.student_id = $student_id
                                    ORDER BY e.exam_date DESC, s.subject_name ASC");
        while($r = mysqli_fetch_assoc($mRes)) {
            $marks[] = $r;
            // For the radar chart
            $subj = $r['subject_name'];
            if (!in_array($subj, $labels)) {
                $labels[] = $subj;
                $data_scores[] = ($r['marks_obtained'] / $r['max_marks']) * 100;
            }
        }
    }
} else {
    if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
        $sc = mysqli_real_escape_string($conn, $_SESSION['active_course']);
        $cond = "WHERE s.course = '$sc'";
    } else {
        $cond = "";
    }
    
    // Fetch all students with their total marks for badge calculation
    $query = "SELECT s.id, s.name, s.student_id, s.course, s.profile_image, 
              SUM(m.marks_obtained) as tot_obt, SUM(sub.max_marks) as tot_max 
              FROM students s 
              LEFT JOIN marks m ON s.id = m.student_id 
              LEFT JOIN subjects sub ON m.subject_id = sub.id 
              $cond 
              GROUP BY s.id 
              ORDER BY s.name ASC";
    $allStudents = mysqli_query($conn, $query);
}

// Fetch Attendance % for active student
$att_percent = 0;
if ($student_id) {
    $attRes = mysqli_query($conn, "SELECT status, COUNT(*) as c FROM attendance WHERE student_id = $student_id GROUP BY status");
    $attData = ['Present' => 0, 'Absent' => 0];
    while($row = mysqli_fetch_assoc($attRes)) {
        if($row['status'] == 'Present') $attData['Present'] = $row['c'];
        if($row['status'] == 'Absent') $attData['Absent'] = $row['c'];
    }
    $totalAtt = $attData['Present'] + $attData['Absent'];
    $att_percent = $totalAtt > 0 ? round(($attData['Present'] / $totalAtt) * 100) : 0;
}

$total_obtained = 0;
$total_max = 0;
foreach($marks as $m) {
    $total_obtained += $m['marks_obtained'];
    $total_max += $m['max_marks'];
}
$percentage = $total_max > 0 ? round(($total_obtained / $total_max) * 100, 1) : 0;

$grade = 'N/A';
$gradeColor = '#fff';
if ($total_max > 0) {
    if ($percentage >= 90) { $grade = 'A+'; $gradeColor = '#10b981'; }
    elseif ($percentage >= 80) { $grade = 'A'; $gradeColor = '#60a5fa'; }
    elseif ($percentage >= 70) { $grade = 'B'; $gradeColor = '#a78bfa'; }
    elseif ($percentage >= 50) { $grade = 'C'; $gradeColor = '#fbbf24'; }
    else { $grade = 'F'; $gradeColor = '#ef4444'; }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Report Card – Nova Crest University</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Main Content Standard */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; }
        .main-content::-webkit-scrollbar { display: none; }
        .top-container { width: 100%; max-width: 1400px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; gap: 16px; flex-wrap: wrap; }
        .header-left { display: flex; gap: 16px; align-items: center; }
        .header-info h1 { font-size: 32px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
        .header-info p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        .download-btn { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 12px 24px; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; transition: 0.2s; display: flex; align-items: center; gap: 8px; }
        .download-btn:hover { background: rgba(255,255,255,0.2); transform: translateY(-1px); }

        /* Student Search & Grid */
        .search-wrap { margin-bottom: 32px; }
        .search-input { width: 100%; max-width: 400px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; padding: 14px 20px 14px 48px; border-radius: 16px; font-family: 'Inter'; font-size: 14px; outline: none; transition: 0.2s; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.4)' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cline x1='21' y1='21' x2='16.65' y2='16.65'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: 18px center; background-size: 18px; }
        .search-input:focus { border-color: rgba(255,255,255,0.3); background-color: rgba(255,255,255,0.08); }

        .student-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; width: 100%; }
        .student-card { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 20px; padding: 20px; display: flex; align-items: center; gap: 16px; cursor: pointer; text-decoration: none; transition: 0.2s; }
        .student-card:hover { transform: translateY(-4px); background: rgba(255,255,255,0.06); }
        .sc-avatar { width: 60px; height: 60px; border-radius: 14px; object-fit: cover; border: 1px solid rgba(255,255,255,0.1); }
        .sc-info { flex: 1; }
        .sc-info h4 { font-size: 15px; font-weight: 700; color: #fff; margin-bottom: 4px; }
        .sc-info p { font-size: 12px; color: var(--text-muted); font-weight: 500; }
        .grade-badge { font-size: 14px; font-weight: 800; padding: 6px 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.15); }

        /* Report Card Detail Layout */
        .rc-layout { display: grid; grid-template-columns: 360px 1fr; gap: 24px; width: 100%; }
        .panel { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 32px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }

        /* Left Profile Panel */
        .profile-panel { display: flex; flex-direction: column; align-items: center; text-align: center; }
        .pp-avatar { width: 140px; height: 140px; border-radius: 40px; object-fit: cover; border: 2px solid rgba(255,255,255,0.1); margin-bottom: 24px; box-shadow: 0 15px 35px rgba(0,0,0,0.3); }
        .pp-name { font-size: 24px; font-weight: 800; color: #fff; margin-bottom: 6px; }
        .pp-id { font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 32px; }

        .stats-row { width: 100%; display: flex; gap: 12px; margin-bottom: 32px; }
        .stat-box { flex: 1; background: rgba(255,255,255,0.05); padding: 16px 10px; border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); }
        .stat-val { font-size: 22px; font-weight: 800; margin-bottom: 4px; }
        .stat-lbl { font-size: 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }

        .radar-box { width: 100%; aspect-ratio: 1; margin-top: 16px; }

        /* Right Content Panel */
        .panel-header { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 20px; }
        .panel-header h3 { font-size: 18px; font-weight: 700; }

        .marks-list { display: flex; flex-direction: column; gap: 12px; }
        .mark-item { display: flex; justify-content: space-between; align-items: center; padding: 20px 24px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); border-radius: 18px; transition: 0.2s; }
        .mark-item:hover { background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.15); transform: translateX(4px); }
        .mark-info h4 { font-size: 15px; font-weight: 700; margin-bottom: 4px; }
        .mark-info p { font-size: 12px; color: var(--text-muted); font-weight: 500; display: flex; align-items: center; gap: 6px; }
        .score-pill { font-size: 20px; font-weight: 800; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.1); }
        .score-pill span { font-size: 12px; color: var(--text-muted); font-weight: 600; margin-left: 4px; }

        @media (max-width: 1024px) { .rc-layout { grid-template-columns: 1fr; } }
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
                    <a href="<?= $isStudent ? '../portal/academics.php' : 'marks.php' ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1><?= $student ? 'Report Card' : 'Student Reports' ?></h1>
                        <p><?= $student ? 'Detailed academic performance overview' : 'Browse and view student performance reports' ?></p>
                    </div>
                </div>
                <?php if($student): ?>
                    <button onclick="downloadPDF()" class="download-btn">
                        <i class="fas fa-file-pdf"></i> Download PDF
                    </button>
                <?php endif; ?>
            </div>

            <?php if(!$student): ?>
                <div class="search-wrap">
                    <input type="text" id="searchInput" class="search-input" placeholder="Search by name or student ID...">
                </div>

                <div class="student-grid" id="studentGrid">
                    <?php 
                    while($st = mysqli_fetch_assoc($allStudents)): 
                        $avatarUrl = !empty($st['profile_image']) ? '../uploads/students/' . htmlspecialchars($st['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($st['name']).'&background=random&color=fff';
                        
                        $st_max = $st['tot_max'] ?? 0;
                        $st_obt = $st['tot_obt'] ?? 0;
                        $st_grade = 'N/A';
                        $st_color = 'rgba(255,255,255,0.4)';
                        if ($st_max > 0) {
                            $pct = ($st_obt / $st_max) * 100;
                            if ($pct >= 90) { $st_grade = 'A+'; $st_color = '#10b981'; }
                            elseif ($pct >= 80) { $st_grade = 'A'; $st_color = '#60a5fa'; }
                            elseif ($pct >= 70) { $st_grade = 'B'; $st_color = '#a78bfa'; }
                            elseif ($pct >= 50) { $st_grade = 'C'; $st_color = '#fbbf24'; }
                            else { $st_grade = 'F'; $st_color = '#ef4444'; }
                        }
                    ?>
                    <a href="report_card.php?id=<?= $st['id'] ?>" class="student-card" data-name="<?= strtolower(htmlspecialchars($st['name'])) ?>" data-roll="<?= strtolower(htmlspecialchars($st['student_id'])) ?>">
                        <img src="<?= $avatarUrl ?>" class="sc-avatar" alt="Avatar">
                        <div class="sc-info">
                            <h4><?= htmlspecialchars($st['name']) ?></h4>
                            <p><?= htmlspecialchars($st['course']) ?> • <?= htmlspecialchars($st['student_id']) ?></p>
                        </div>
                        <div class="grade-badge" style="color: <?= $st_color ?>; background: <?= $st_color ?>10; border-color: <?= $st_color ?>30;">
                            <?= $st_grade ?>
                        </div>
                    </a>
                    <?php endwhile; ?>
                </div>

                <script>
                    document.getElementById('searchInput').addEventListener('input', function(e) {
                        const term = e.target.value.toLowerCase();
                        document.querySelectorAll('.student-card').forEach(card => {
                            const name = card.dataset.name;
                            const roll = card.dataset.roll;
                            card.style.display = (name.includes(term) || roll.includes(term)) ? 'flex' : 'none';
                        });
                    });
                </script>
            <?php else: 
                $avatarUrl = !empty($student['profile_image']) ? '../uploads/students/' . htmlspecialchars($student['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($student['name']).'&background=random&color=fff';    
            ?>
                
                <div class="rc-layout">
                    <div class="panel profile-panel">
                        <img src="<?= $avatarUrl ?>" class="pp-avatar" alt="Avatar">
                        <h2 class="pp-name"><?= htmlspecialchars($student['name']) ?></h2>
                        <div class="pp-id"><?= htmlspecialchars($student['course']) ?> • <?= htmlspecialchars($student['student_id']) ?></div>
                        
                        <div class="stats-row">
                            <div class="stat-box">
                                <div class="stat-val" style="color: <?= $gradeColor ?>"><?= $percentage ?>%</div>
                                <div class="stat-lbl">Percent</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-val" style="color: <?= $gradeColor ?>"><?= $grade ?></div>
                                <div class="stat-lbl">Grade</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-val" style="color: #60a5fa"><?= $att_percent ?>%</div>
                                <div class="stat-lbl">Attendance</div>
                            </div>
                        </div>

                        <?php if (count($data_scores) > 2): ?>
                        <div class="radar-box">
                            <canvas id="radarChart"></canvas>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="panel">
                        <div class="panel-header">
                            <i class="fas fa-layer-group" style="color: #a78bfa"></i>
                            <h3>Subject Performance Breakdown</h3>
                        </div>
                        
                        <div class="marks-list">
                            <?php if(count($marks) > 0): ?>
                                <?php foreach($marks as $m): ?>
                                    <div class="mark-item">
                                        <div class="mark-info">
                                            <h4><?= htmlspecialchars($m['subject_name']) ?></h4>
                                            <p><i class="fas fa-file-invoice"></i> <?= htmlspecialchars($m['exam_name']) ?></p>
                                        </div>
                                        <div class="score-pill">
                                            <?= $m['marks_obtained'] ?><span>/ <?= $m['max_marks'] ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align:center; padding:64px; color:var(--text-muted);">No exam data available for this student.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (count($data_scores) > 2): ?>
                <script>
                    new Chart(document.getElementById('radarChart').getContext('2d'), {
                        type: 'radar',
                        data: {
                            labels: <?= json_encode($labels) ?>,
                            datasets: [{
                                data: <?= json_encode($data_scores) ?>,
                                backgroundColor: 'rgba(167, 139, 250, 0.2)',
                                borderColor: 'rgba(167, 139, 250, 1)',
                                pointBackgroundColor: '#fff',
                                pointBorderColor: '#a78bfa',
                                borderWidth: 2,
                                fill: true,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                r: {
                                    angleLines: { color: 'rgba(255, 255, 255, 0.1)' },
                                    grid: { color: 'rgba(255, 255, 255, 0.1)' },
                                    pointLabels: { color: 'rgba(255,255,255,0.6)', font: { family: "'Inter'", size: 10, weight: 600 } },
                                    ticks: { display: false }
                                }
                            },
                            plugins: { legend: { display: false } }
                        }
                    });
                </script>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Hidden PDF Template -->
<?php if($student): ?>
<div id="printable-rc" style="display:none; font-family:'Inter', sans-serif; background:#fff; color:#000; width:790px; padding:60px; box-sizing:border-box;">
    <div style="text-align:center; border-bottom:2px solid #000; padding-bottom:30px; margin-bottom:30px;">
        <h1 style="margin:0; font-size:28px; text-transform:uppercase; letter-spacing:2px;">Nova Crest University</h1>
        <p style="margin:5px 0 0; color:#666; font-size:12px;">Official Academic Transcript & Report Card</p>
    </div>

    <table style="width:100%; margin-bottom:40px; font-size:14px; border-collapse:collapse;">
        <tr>
            <td style="padding:10px; border:1px solid #ddd; background:#f9f9f9; width:20%;"><strong>Student</strong></td>
            <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($student['name']) ?></td>
            <td style="padding:10px; border:1px solid #ddd; background:#f9f9f9; width:20%;"><strong>Roll No</strong></td>
            <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($student['student_id']) ?></td>
        </tr>
        <tr>
            <td style="padding:10px; border:1px solid #ddd; background:#f9f9f9;"><strong>Program</strong></td>
            <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($student['course']) ?></td>
            <td style="padding:10px; border:1px solid #ddd; background:#f9f9f9;"><strong>Attendance</strong></td>
            <td style="padding:10px; border:1px solid #ddd;"><?= $att_percent ?>%</td>
        </tr>
    </table>

    <table style="width:100%; border-collapse:collapse; margin-bottom:40px; font-size:13px;">
        <thead>
            <tr style="background:#000; color:#fff;">
                <th style="padding:12px; border:1px solid #000; text-align:left;">Subject</th>
                <th style="padding:12px; border:1px solid #000; text-align:left;">Exam</th>
                <th style="padding:12px; border:1px solid #000; text-align:center;">Obtained</th>
                <th style="padding:12px; border:1px solid #000; text-align:center;">Max</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($marks as $m): ?>
            <tr>
                <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($m['subject_name']) ?></td>
                <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($m['exam_name']) ?></td>
                <td style="padding:10px; border:1px solid #ddd; text-align:center;"><strong><?= $m['marks_obtained'] ?></strong></td>
                <td style="padding:10px; border:1px solid #ddd; text-align:center;"><?= $m['max_marks'] ?></td>
            </tr>
            <?php endforeach; ?>
            <tr style="background:#f5f5f5; font-weight:bold;">
                <td colspan="2" style="padding:12px; border:1px solid #ddd; text-align:right;">OVERALL AGGREGATE</td>
                <td style="padding:12px; border:1px solid #ddd; text-align:center; font-size:16px;"><?= $percentage ?>%</td>
                <td style="padding:12px; border:1px solid #ddd; text-align:center; font-size:16px;"><?= $grade ?></td>
            </tr>
        </tbody>
    </table>

    <div style="display:flex; justify-content:space-between; margin-top:80px; text-align:center; font-size:12px;">
        <div style="width:180px; border-top:1px solid #000; padding-top:10px;">Registrar Signature</div>
        <div style="width:180px; border-top:1px solid #000; padding-top:10px;">Dean Academics</div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function downloadPDF() {
    const el = document.getElementById('printable-rc');
    el.style.display = 'block';
    const opt = {
        margin: 0,
        filename: 'Report-<?= htmlspecialchars($student['student_id']) ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    html2pdf().set(opt).from(el).save().then(() => { el.style.display = 'none'; });
}
</script>
<?php endif; ?>

</body>
</html>


