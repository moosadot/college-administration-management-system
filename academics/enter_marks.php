<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) {
    header('Location: ../index.php');
    exit;
}
$isAdmin = isset($_SESSION['admin']);
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $exam_id = (int)$_POST['exam_id'];
    $subject_id = (int)$_POST['subject_id'];
    $marks_data = $_POST['marks'] ?? [];

    if (!$isAdmin && isset($_SESSION['faculty'])) {
        $f_id = (int)$_SESSION['faculty'];
        $chk = mysqli_query($conn, "SELECT id FROM exam_invigilators WHERE exam_id = $exam_id AND faculty_id = $f_id");
        if (mysqli_num_rows($chk) == 0) {
            die("Unauthorized access to this exam record.");
        }
    }
    
    foreach ($marks_data as $student_id => $mark) {
        if ($mark !== '') {
            $student_id = (int)$student_id;
            $mark = (float)$mark;
            $sql = "INSERT INTO marks (student_id, subject_id, exam_id, marks_obtained) 
                    VALUES ($student_id, $subject_id, $exam_id, $mark) 
                    ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained)";
            mysqli_query($conn, $sql);
        }
    }
    $_SESSION['success_msg'] = "Marks saved successfully!";
    header("Location: enter_marks.php?exam_id=$exam_id&subject_id=$subject_id");
    exit;
}

$eCond = $sCond = "";
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $eCond = "WHERE course = '$sc'";
    $sCond = "WHERE course = '$sc'";
}

if (!$isAdmin && isset($_SESSION['faculty'])) {
    $f_id = (int)$_SESSION['faculty'];
    $f_exam_ids = "SELECT exam_id FROM exam_invigilators WHERE faculty_id = $f_id";
    $eCond .= ($eCond ? " AND " : "WHERE ") . "id IN ($f_exam_ids)";
    $sCond .= ($sCond ? " AND " : "WHERE ") . "subject_name IN (SELECT subject FROM exams WHERE id IN ($f_exam_ids))";
}
$examsRes = mysqli_query($conn, "SELECT * FROM exams $eCond ORDER BY exam_date DESC");

$selected_exam = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
$selected_subject = 0;

if ($selected_exam) {
    $e_info_res = mysqli_query($conn, "SELECT subject, course, subject_id, exam_date FROM exams WHERE id = $selected_exam");
    if ($e_info = mysqli_fetch_assoc($e_info_res)) {
        $s_name = $e_info['subject'];
        $s_course = $e_info['course'];
        $e_date = $e_info['exam_date'];
        $today = date('Y-m-d');
        
        // BLOCK if future exam
        if ($e_date > $today) {
            $selected_exam = 0;
            $lock_msg = "This exam is scheduled for " . date('d M Y', strtotime($e_date)) . ". Grading is locked until the exam date.";
        } else {
            // 1. Check if already linked
            if ($e_info['subject_id'] > 0) {
            $selected_subject = (int)$e_info['subject_id'];
        } else {
            // 2. Try to find existing subject by name
            $sn_esc = mysqli_real_escape_string($conn, $s_name);
            $sc_esc = mysqli_real_escape_string($conn, $s_course);
            $s_check = mysqli_query($conn, "SELECT id FROM subjects WHERE (subject_name = '$sn_esc' OR subject_name LIKE '%$sn_esc%') AND course = '$sc_esc' LIMIT 1");
            
            if ($s_row = mysqli_fetch_assoc($s_check)) {
                $selected_subject = $s_row['id'];
            } else {
                // 3. AUTO-CREATE missing subject to unblock grading
                mysqli_query($conn, "INSERT INTO subjects (course, semester, subject_name, max_marks) VALUES ('$sc_esc', 1, '$sn_esc', 100)");
                $selected_subject = mysqli_insert_id($conn);
            }
            
            // 4. Update exam record for future
            if ($selected_subject > 0) {
                mysqli_query($conn, "UPDATE exams SET subject_id = $selected_subject WHERE id = $selected_exam");
            }
            }
        }
    }
}

$studentsRes = null;
$subjectDetails = null;

if ($selected_exam && $selected_subject) {
    $sRes = mysqli_query($conn, "SELECT * FROM subjects WHERE id = $selected_subject");
    if ($sRes && mysqli_num_rows($sRes) > 0) {
        $subjectDetails = mysqli_fetch_assoc($sRes);
        $course = $subjectDetails['course'];
        $c_esc = mysqli_real_escape_string($conn, $course);
        
        // Try to find students for this specific course first
        $where_clause = ($course === 'Both' || empty($course)) ? "1=1" : "s.course = '$c_esc'";
        $sql = "SELECT s.*, m.marks_obtained 
                FROM students s 
                LEFT JOIN marks m ON s.id = m.student_id AND m.subject_id = $selected_subject AND m.exam_id = $selected_exam 
                WHERE $where_clause 
                ORDER BY s.name ASC";
        $studentsRes = mysqli_query($conn, $sql);
        
        // IF NO STUDENTS FOUND for specific course, fallback to ALL students to ensure table opens
        if (mysqli_num_rows($studentsRes) == 0 && $course !== 'Both') {
            $sql = "SELECT s.*, m.marks_obtained 
                    FROM students s 
                    LEFT JOIN marks m ON s.id = m.student_id AND m.subject_id = $selected_subject AND m.exam_id = $selected_exam 
                    ORDER BY s.name ASC";
            $studentsRes = mysqli_query($conn, $sql);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mass Grading – Nova Crest University</title>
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

        /* Main Content Standard */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; }
        .main-content::-webkit-scrollbar { display: none; }
        .top-container { width: 100%; max-width: 1400px; }

        /* Header Section */
        .header-section { display: flex; align-items: center; margin-bottom: 32px; gap: 24px; }
        .header-left { display: flex; gap: 16px; align-items: center; }
        .header-info h1 { font-size: 32px; font-weight: 700; display: flex; align-items: center; gap: 16px; }
        .course-tag { font-size: 11px; padding: 4px 12px; border-radius: 12px; background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.5); border: 1px solid rgba(255,255,255,0.1); text-transform: uppercase; letter-spacing: 1px; font-weight: 800; }
        .header-info p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Alert Styles */
        .alert { width: 100%; padding: 14px 20px; border-radius: 16px; margin-bottom: 24px; font-weight: 600; font-size: 14px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; display: flex; align-items: center; gap: 10px; }

        /* Filter Panel */
        .filter-panel { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 24px; display: grid; grid-template-columns: 1fr; gap: 24px; margin-bottom: 32px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .field-group { display: flex; flex-direction: column; gap: 10px; }
        .field-group label { font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1.5px; }
        .form-select { width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; padding: 14px 18px; border-radius: 14px; font-family: 'Inter'; font-size: 14px; outline: none; transition: 0.2s; cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 18px center; background-size: 14px; }
        .form-select:focus { border-color: rgba(255,255,255,0.3); background-color: rgba(255,255,255,0.08); }
        .form-select option { background: #0d0f12; color: #fff; }

        /* Grading Table Panel */
        .grading-panel { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 24px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .panel-header { display: flex; justify-content: space-between; align-items: center; padding: 24px 32px; background: rgba(255,255,255,0.03); border-bottom: 1px solid rgba(255,255,255,0.08); }
        .panel-header h3 { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
        .max-badge { font-size: 12px; font-weight: 700; color: #fbbf24; background: rgba(251,191,36,0.1); padding: 4px 12px; border-radius: 12px; border: 1px solid rgba(251,191,36,0.2); }

        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--text-muted); padding: 14px 32px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.08); }
        tbody td { padding: 16px 32px; border-bottom: 1px solid rgba(255,255,255,0.04); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }

        .student-cell { display: flex; align-items: center; gap: 16px; }
        .student-avatar { width: 44px; height: 44px; border-radius: 12px; object-fit: cover; border: 1px solid rgba(255,255,255,0.1); }
        .student-info h4 { font-size: 14px; font-weight: 700; color: #fff; margin-bottom: 2px; }
        .student-info p { font-size: 12px; color: var(--text-muted); font-family: monospace; font-weight: 500; }

        /* Input Styles */
        .marks-input { width: 100px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); border-radius: 10px; color: #fff; padding: 12px; font-family: 'Inter'; font-size: 15px; font-weight: 700; text-align: center; outline: none; transition: 0.2s; }
        .marks-input:focus { border-color: #10b981; background: rgba(16,185,129,0.05); box-shadow: 0 0 15px rgba(16,185,129,0.2); }

        /* Status Badges */
        .status-pill { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 8px; text-transform: uppercase; }
        .status-pill.excellent { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.2); }
        .status-pill.good { background: rgba(96,165,250,0.1); color: #60a5fa; border: 1px solid rgba(96,165,250,0.2); }
        .status-pill.pass { background: rgba(251,191,36,0.1); color: #fbbf24; border: 1px solid rgba(251,191,36,0.2); }
        .status-pill.fail { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }

        /* Sticky Footer */
        .sticky-footer { position: sticky; bottom: 0; background: rgba(13, 15, 18, 0.9); backdrop-filter: blur(20px); padding: 20px 32px; border-top: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center; z-index: 10; }
        .progress-stat { font-size: 14px; font-weight: 600; color: var(--text-muted); }
        .progress-stat strong { color: #fff; }
        .save-btn { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 12px 28px; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; transition: 0.2s; display: flex; align-items: center; gap: 8px; }
        .save-btn:hover { background: rgba(255,255,255,0.2); transform: translateY(-1px); }

        @media (max-width: 768px) { .filter-panel { grid-template-columns: 1fr; } }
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
                    <a href="marks.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1>Mass Grading <span class="course-tag"><?= htmlspecialchars(($_SESSION['active_course'] ?? 'All') === 'Both' ? 'All' : ($_SESSION['active_course'] ?? 'All')) ?></span></h1>
                        <p>Input examination results for all students in bulk</p>
                    </div>
                </div>
            </div>

            <?php if(isset($_SESSION['success_msg'])): ?>
                <div class="alert"><i class="fas fa-check-circle"></i> <?= $_SESSION['success_msg'] ?></div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <?php if(isset($lock_msg)): ?>
                <div class="alert" style="background:rgba(239,68,68,0.1); border-color:rgba(239,68,68,0.2); color:#ef4444;"><i class="fas fa-lock"></i> <?= $lock_msg ?></div>
            <?php endif; ?>

            <form method="GET" class="filter-panel">
                <div class="field-group">
                    <label>Examination Record</label>
                    <select name="exam_id" class="form-select" required onchange="this.form.submit()">
                        <option value="">-- Choose Exam --</option>
                        <?php 
                        $today = date('Y-m-d');
                        mysqli_data_seek($examsRes, 0);
                        while($ex = mysqli_fetch_assoc($examsRes)): 
                            $isDone = ($ex['exam_date'] < $today);
                            $isToday = ($ex['exam_date'] == $today);
                            $isFuture = ($ex['exam_date'] > $today);
                        ?>
                            <option value="<?= $ex['id'] ?>" <?= $selected_exam == $ex['id'] ? 'selected' : '' ?> <?= $isFuture ? 'disabled style="color:rgba(255,255,255,0.2);"' : '' ?>>
                                <?php 
                                if($isFuture) echo '[LOCKED] ';
                                elseif($isToday) echo '[TODAY] ';
                                else echo '[DONE] ';
                                ?>
                                <?= htmlspecialchars($ex['subject'] ?? 'Untitled') ?> (<?= date('d M Y', strtotime($ex['exam_date'])) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>

            <?php if($selected_exam && $selected_subject && $studentsRes): ?>
                <form method="POST" class="grading-panel">
                    <input type="hidden" name="exam_id" value="<?= $selected_exam ?>">
                    <input type="hidden" name="subject_id" value="<?= $selected_subject ?>">
                    
                    <div class="panel-header">
                        <h3><i class="fas fa-pen-nib"></i> Grading: <?= htmlspecialchars($subjectDetails['subject_name']) ?></h3>
                        <div class="max-badge" id="maxMarksBadge" data-max="<?= htmlspecialchars($subjectDetails['max_marks']) ?>">
                            Max Marks: <?= htmlspecialchars($subjectDetails['max_marks']) ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student Enrolled</th>
                                    <th style="text-align:center;">Marks Scored</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($studentsRes) > 0): ?>
                                    <?php while($st = mysqli_fetch_assoc($studentsRes)): 
                                        $avatarUrl = !empty($st['profile_image']) ? '../uploads/students/' . htmlspecialchars($st['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($st['name']).'&background=random&color=fff';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="student-cell">
                                                <img src="<?= $avatarUrl ?>" alt="Avatar" class="student-avatar">
                                                <div class="student-info">
                                                    <h4><?= htmlspecialchars($st['name']) ?></h4>
                                                    <p><?= htmlspecialchars($st['student_id']) ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="text-align:center;">
                                            <input type="number" step="0.01" name="marks[<?= $st['id'] ?>]" class="marks-input mark-calc" max="<?= $subjectDetails['max_marks'] ?>" value="<?= htmlspecialchars($st['marks_obtained'] ?? '') ?>" placeholder="--" tabindex="1">
                                        </td>
                                        <td>
                                            <div class="status-placeholder"><span class="status-pill" style="opacity: 0.3;">--</span></div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" style="text-align:center; padding:64px; color:var(--text-muted);">No students found matching this subject's course.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if(mysqli_num_rows($studentsRes) > 0): ?>
                        <div class="sticky-footer">
                            <div class="progress-stat">
                                <strong id="gradedCount">0</strong> of <strong id="totalCount"><?= mysqli_num_rows($studentsRes) ?></strong> students graded
                            </div>
                            <button type="submit" name="save_marks" class="save-btn">
                                <i class="fas fa-save"></i> Save All Marks
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const inputs = document.querySelectorAll('.mark-calc');
        const gradedCountDisplay = document.getElementById('gradedCount');
        const totalCountText = document.getElementById('totalCount');
        let totalStudents = totalCountText ? parseInt(totalCountText.innerText) : 0;
        let maxMarks = document.getElementById('maxMarksBadge') ? parseFloat(document.getElementById('maxMarksBadge').dataset.max) : 100;

        const updateStatus = (input) => {
            const tr = input.closest('tr');
            const placeholder = tr.querySelector('.status-placeholder');
            
            if(input.value !== '') {
                let val = parseFloat(input.value);
                if(val > maxMarks) { input.value = maxMarks; val = maxMarks; }
                else if (val < 0) { input.value = 0; val = 0; }
                
                const percent = (val / maxMarks) * 100;
                
                if (percent >= 75) placeholder.innerHTML = '<span class="status-pill excellent">Excellent</span>';
                else if (percent >= 60) placeholder.innerHTML = '<span class="status-pill good">Good</span>';
                else if (percent >= 40) placeholder.innerHTML = '<span class="status-pill pass">Pass</span>';
                else placeholder.innerHTML = '<span class="status-pill fail">Fail</span>';
            } else {
                placeholder.innerHTML = '<span class="status-pill" style="opacity: 0.3;">--</span>';
            }
            
            updateGlobalProgress();
        };

        const updateGlobalProgress = () => {
            let graded = 0;
            inputs.forEach(inp => { if(inp.value.trim() !== '') graded++; });
            if(gradedCountDisplay) gradedCountDisplay.innerText = graded;
        };

        inputs.forEach((input, index) => {
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (index + 1 < inputs.length) inputs[index + 1].focus();
                }
            });
            input.addEventListener('input', () => updateStatus(input));
            if(input.value) updateStatus(input);
        });
        
        updateGlobalProgress();
    });
</script>
</body>
</html>


