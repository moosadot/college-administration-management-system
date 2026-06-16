<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);
include '../db.php';

$exam_id = (int)($_GET['id'] ?? 0);
if (!$exam_id) { header("Location: view_exams.php"); exit; }

if (isset($_POST['assign_seat'])) {
    if (!$isAdmin) { header("Location: exam_hall.php?id=$exam_id"); exit; }
    $row = (int)$_POST['seat_row'];
    $col = (int)$_POST['seat_col'];
    $sid = mysqli_real_escape_string($conn, $_POST['student_id']);
    if ($sid) {
        $exists = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM exam_seating WHERE exam_id=$exam_id AND student_id='$sid'"));
        if (!$exists) {
            mysqli_query($conn,"DELETE FROM exam_seating WHERE exam_id=$exam_id AND seat_row=$row AND seat_col=$col");
            mysqli_query($conn,"INSERT INTO exam_seating (exam_id,student_id,seat_row,seat_col) VALUES ($exam_id,'$sid',$row,$col)");
        }
    }
    header("Location: exam_hall.php?id=$exam_id&toast=assigned"); exit;
}

if (isset($_POST['remove_seat'])) {
    if (!$isAdmin) { header("Location: exam_hall.php?id=$exam_id"); exit; }
    $sid = mysqli_real_escape_string($conn, $_POST['student_id']);
    mysqli_query($conn,"DELETE FROM exam_seating WHERE exam_id=$exam_id AND student_id='$sid'");
    header("Location: exam_hall.php?id=$exam_id&toast=removed"); exit;
}
if (isset($_POST['add_invig'])) {
    if (!$isAdmin) { header("Location: exam_hall.php?id=$exam_id"); exit; }
    $ivid = (int)$_POST['invigilator_id'];
    if ($ivid) {
        $chk = mysqli_query($conn,"SELECT id FROM exam_invigilators WHERE exam_id=$exam_id AND faculty_id=$ivid");
        if(mysqli_num_rows($chk)==0){
            mysqli_query($conn, "INSERT INTO exam_invigilators (exam_id, faculty_id) VALUES ($exam_id, $ivid)");
        }
    }
    header("Location: exam_hall.php?id=$exam_id&toast=added"); exit;
}
if (isset($_POST['remove_invig'])) {
    if (!$isAdmin) { header("Location: exam_hall.php?id=$exam_id"); exit; }
    $ivid = (int)$_POST['invigilator_id'];
    mysqli_query($conn, "DELETE FROM exam_invigilators WHERE exam_id=$exam_id AND faculty_id=$ivid");
    header("Location: exam_hall.php?id=$exam_id&toast=removed"); exit;
}

$exam = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT e.*,h.hall_name,h.rows_count,h.cols_count FROM exams e
     LEFT JOIN exam_halls h ON e.hall_id=h.id WHERE e.id=$exam_id"));
if (!$exam) { header("Location: view_exams.php"); exit; }

$exam['hall_name'] = $exam['hall_name'] ?? 'Unassigned Hall';
$rows_count  = (int)$exam['rows_count'];
$cols_count  = (int)$exam['cols_count'];
$aisle_after = (int)floor($cols_count / 2);

$seating_raw = mysqli_query($conn,
    "SELECT es.seat_row,es.seat_col,s.student_id,s.name,s.email,s.course,s.profile_image
     FROM exam_seating es JOIN students s ON es.student_id=s.student_id
     WHERE es.exam_id=$exam_id");
$seats = [];
while ($row = mysqli_fetch_assoc($seating_raw))
    $seats[$row['seat_row']][$row['seat_col']] = $row;

$invig_res = mysqli_query($conn,
    "SELECT f.* FROM exam_invigilators ei JOIN faculty f ON ei.faculty_id=f.id WHERE ei.exam_id=$exam_id");

$invig_list = [];
while ($iv = mysqli_fetch_assoc($invig_res)) $invig_list[] = $iv;
$all_invig_res = mysqli_query($conn,"SELECT id, name, department, email, contact as phone FROM faculty ORDER BY name ASC");
$all_invigs = []; while($inv=mysqli_fetch_assoc($all_invig_res)) $all_invigs[]=$inv;
$assigned_invig_ids = array_column($invig_list, 'id');

$course = $exam['course'];
$cf = $course === 'Both' ? '' : "WHERE course='$course'";
$all_students_res = mysqli_query($conn,"SELECT * FROM students $cf ORDER BY name ASC");
$all_students = [];
while ($s = mysqli_fetch_assoc($all_students_res)) $all_students[] = $s;

$seated_ids = [];
foreach ($seats as $rr => $cols) foreach ($cols as $cc => $st) $seated_ids[] = $st['student_id'];

$total_seated = count($seated_ids);
$row_labels   = ['A','B','C','D','E','F','G','H','I','J','K','L'];
$toast = $_GET['toast'] ?? '';
$toastMap = [
    'added'    => ['✅ Exam scheduled!','green'],
    'assigned' => ['✅ Student assigned!','green'],
    'removed'  => ['🗑️ Student removed.','red'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Exam Hall — <?= htmlspecialchars($exam['subject']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
:root {
    --sidebar-w:    260px;
    --text-main:    #ffffff;
    --text-muted:   rgba(255, 255, 255, 0.65);
    --green:        #10b981;
    --red:          #ef4444;
    --yellow:       #fbbf24;
    --blue:         #60a5fa;
    --purple:       #a78bfa;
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

/* --- LIQUID BACKGROUND --- */
.liquid-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0d0f12; z-index: 0; overflow: hidden; pointer-events: none;}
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
.main-content { flex: 1; padding: 40px 48px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; overflow-x: hidden; }
.main-content::-webkit-scrollbar { display: none; }

.top-container { width: 100%; max-width: 1400px; }

/* Header Section */
.header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap:wrap; gap:16px;}
.header-left { display:flex; gap:16px;}
.header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
.header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 0;}

.back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; flex-shrink: 0; }
.back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

.topbar-right { display:flex; align-items:center; gap:12px; flex-wrap:wrap;}

.export-btn { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; border-radius:12px; background:rgba(16,185,129,0.1); border:1px solid rgba(16,185,129,0.2); color:#10b981; font-family:'Inter',sans-serif; font-size:14px; font-weight:600; text-decoration:none; transition:all 0.2s; cursor:pointer;}
.export-btn:hover { background:rgba(16,185,129,0.2); transform:translateY(-1px); color:#fff;}
.view3d-btn { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; border-radius:12px; background:rgba(167,139,250,0.1); border:1px solid rgba(167,139,250,0.2); color:#a78bfa; font-family:'Inter',sans-serif; font-size:14px; font-weight:600; text-decoration:none; transition:all 0.2s; cursor:pointer;}
.view3d-btn:hover { background:rgba(167,139,250,0.2); transform:translateY(-1px); color:#fff;}

/* Exam Info Bar */
.exam-bar { display:flex; align-items:center; gap:20px; flex-wrap:wrap; margin-bottom:32px; padding:16px 24px; background:rgba(255,255,255,0.02); backdrop-filter:blur(20px); -webkit-backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.08); border-radius:16px;}
.info-chip { display:flex; align-items:center; gap:8px; font-size:14px; color:rgba(255,255,255,0.6);}
.info-chip i { color:rgba(255,255,255,0.4); font-size:13px;}
.info-chip strong { color:#fff; font-weight:600;}

/* Grid Layout */
.page-grid { display:grid; grid-template-columns:1fr 340px; gap:24px; align-items:start;}

/* Hall Panel */
.hall-panel { background:rgba(255,255,255,0.02); backdrop-filter:blur(24px) saturate(1.5); -webkit-backdrop-filter:blur(24px) saturate(1.5); border:1px solid rgba(255,255,255,0.08); border-top:1px solid rgba(255,255,255,0.2); border-left:1px solid rgba(255,255,255,0.1); border-radius:24px; padding:32px 24px 24px; box-shadow:0 10px 30px rgba(0,0,0,0.15); overflow-x:auto;}

.screen-wrap { text-align:center; margin-bottom:24px; }
.screen-bar { display:inline-block; padding:10px 80px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-bottom:none; border-radius:12px 12px 0 0; font-size:11px; font-weight:800; letter-spacing:0.2em; color:rgba(255,255,255,0.8); text-transform:uppercase; }
.screen-glow { height:4px; background:linear-gradient(90deg,transparent,rgba(255,255,255,0.3),rgba(255,255,255,0.7),rgba(255,255,255,0.3),transparent); border-radius:0 0 28px 28px; margin-bottom:8px; }
.screen-label { font-size:11px; color:rgba(255,255,255,0.4); letter-spacing:0.1em; text-transform:uppercase;}

.invg-desk-row { display:flex; justify-content:center; gap:16px; margin-bottom:32px; flex-wrap:wrap;}
.invg-desk { background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.1); border-radius:16px; padding:12px 16px; min-width:140px; text-align:center; position:relative; cursor:pointer; transition:all 0.2s;}
.invg-desk::before { content:'INVIGILATOR'; position:absolute; top:-10px; left:50%; transform:translateX(-50%); font-size:9px; font-weight:800; letter-spacing:0.12em; color:rgba(255,255,255,0.6); background:#0d0f12; padding:2px 8px; border-radius:20px; border:1px solid rgba(255,255,255,0.1);}
.invg-desk:hover { background:rgba(251,191,36,0.1); border-color:rgba(251,191,36,0.3); transform:translateY(-2px);}
.invg-desk-img { width:48px; height:48px; border-radius:50%; border:2px solid rgba(255,255,255,0.1); margin-bottom:8px; object-fit:cover;}
.invg-desk-name { font-size:13px; font-weight:700; color:#fff;}
.invg-desk-dept { font-size:11px; color:rgba(255,255,255,0.5);}

.col-headers { display:flex; align-items:center; margin-bottom:8px; justify-content:center;}
.col-num { width:54px; flex-shrink:0; text-align:center; font-size:12px; font-weight:600; color:rgba(255,255,255,0.4);}
.aisle-header { width:64px; flex-shrink:0;}

.seats-area { overflow-x:auto; display:flex; flex-direction:column; align-items:center; padding-bottom:16px;}
.seat-row { display:flex; align-items:center; margin-bottom:10px; justify-content:center;}
.row-lbl { width:24px; flex-shrink:0; font-size:13px; font-weight:700; color:rgba(255,255,255,0.5); text-align:center; margin-right:8px;}
.seats-in-row { display:flex; gap:8px; align-items:center;}

.aisle { width:64px; flex-shrink:0; display:flex; align-items:center; justify-content:center;}
.aisle-text { font-size:10px; color:rgba(255,255,255,0.2); letter-spacing:0.1em; writing-mode:vertical-rl; text-transform:uppercase; font-weight:600;}

.seat { width:54px; height:50px; border-radius:10px 10px 6px 6px; display:flex; flex-direction:column; align-items:center; justify-content:center; cursor:pointer; position:relative; transition:all 0.2s; flex-shrink:0; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.02);}
.seat.occupied { background:rgba(167,139,250,0.15); border-color:rgba(167,139,250,0.3); box-shadow:0 4px 12px rgba(167,139,250,0.1);}
.seat.empty { background:rgba(255,255,255,0.02); border-color:rgba(255,255,255,0.08);}
.seat.occupied:hover { border-color:rgba(167,139,250,0.6); background:rgba(167,139,250,0.25); transform:translateY(-2px); box-shadow:0 6px 16px rgba(167,139,250,0.2);}
.seat.empty:hover { background:rgba(255,255,255,0.06); border-color:rgba(255,255,255,0.2); transform:translateY(-2px);}
body.seats-locked .seat { pointer-events:none !important;}

.seat-icon { display:flex; align-items:center; justify-content:center; margin-bottom:4px;}
.seat-lbl { font-size:10px; font-weight:600; color:rgba(255,255,255,0.8); text-overflow:ellipsis; overflow:hidden; white-space:nowrap; max-width:50px; text-align:center; padding:0 2px;}
.seat.empty .seat-lbl { color:rgba(255,255,255,0.4); font-weight:500;}

.legend { display:flex; align-items:center; gap:16px; margin-top:24px; justify-content:center; flex-wrap:wrap;}
.legend-item { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:500; color:rgba(255,255,255,0.6);}
.ld { width:16px; height:16px; border-radius:4px;}
.ld-occ { background:rgba(167,139,250,0.2); border:1px solid rgba(167,139,250,0.4);}
.ld-emp { background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.1);}

/* Right Column */
.right-col { display:flex; flex-direction:column; gap:24px;}

.stats-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px;}
.sc { background:rgba(255,255,255,0.02); backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.08); border-radius:16px; padding:16px;}
.sc-lbl { font-size:12px; font-weight:600; color:rgba(255,255,255,0.5); margin-bottom:6px; text-transform:uppercase; letter-spacing:0.5px;}
.sc-val { font-size:24px; font-weight:800; color:#fff;}

.panel { background:rgba(255,255,255,0.02); backdrop-filter:blur(24px) saturate(1.5); -webkit-backdrop-filter:blur(24px) saturate(1.5); border:1px solid rgba(255,255,255,0.08); border-top:1px solid rgba(255,255,255,0.2); border-left:1px solid rgba(255,255,255,0.1); border-radius:20px; overflow:visible; box-shadow:0 10px 30px rgba(0,0,0,0.15);}
.panel-hdr { padding:16px 20px; border-bottom:1px solid rgba(255,255,255,0.08); font-size:15px; font-weight:600; color:#fff; display:flex; align-items:center; gap:10px; justify-content:space-between;}
.panel-body { border-radius:0 0 20px 20px; overflow:hidden;}

/* Invigilators List */
.ir { display:flex; align-items:center; gap:12px; padding:12px 20px; cursor:pointer; transition:background 0.2s; position:relative;}
.ir:hover { background:rgba(255,255,255,0.04);}
.ir-av { width:40px; height:40px; border-radius:50%; border:2px solid rgba(255,255,255,0.1); flex-shrink:0; object-fit:cover;}
.ir-name { font-size:14px; font-weight:600; color:#fff;}
.ir-dept { font-size:12px; color:rgba(255,255,255,0.5);}
.ir-ph { font-size:11px; color:rgba(255,255,255,0.4); display:flex; align-items:center; gap:4px; margin-top:2px;}

.add-invig-btn { background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:#fff; border-radius:8px; width:30px; height:30px; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:all 0.2s;}
.add-invig-btn:hover { background:rgba(255,255,255,0.15); transform:translateY(-1px);}

.rm-invig-btn { background:transparent; border:none; color:rgba(255,255,255,0.3); cursor:pointer; padding:6px; font-size:14px; opacity:0; transition:all 0.2s;}
.ir:hover .rm-invig-btn { opacity:1;}
.rm-invig-btn:hover { color:#ef4444;}

/* Students List */
.stu-list { max-height:320px; overflow-y:auto; padding:8px;}
.stu-list::-webkit-scrollbar { width:6px; }
.stu-list::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:10px; }
.si { display:flex; align-items:center; gap:12px; padding:10px; border-radius:12px; position:relative; transition:background 0.2s;}
.si:hover { background:rgba(255,255,255,0.04);}
.si-av { width:32px; height:32px; border-radius:50%; border:1px solid rgba(255,255,255,0.1); flex-shrink:0;}
.si-info { flex:1; min-width:0;}
.si-name { font-size:13px; font-weight:600; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;}
.si-sub { font-size:11px; color:rgba(255,255,255,0.5);}
.si-seat { font-size:11px; font-weight:700; color:rgba(167,139,250,0.9); padding:2px 8px; background:rgba(167,139,250,0.1); border:1px solid rgba(167,139,250,0.2); border-radius:20px; flex-shrink:0;}

/* Tooltips */
#hoverTip { display:none; position:fixed; z-index:99999; width:260px; background:rgba(13,15,18,0.95); backdrop-filter:blur(30px); border:1px solid rgba(255,255,255,0.1); border-radius:16px; overflow:hidden; box-shadow:0 20px 40px rgba(0,0,0,0.5); pointer-events:none; animation:tipIn 0.2s cubic-bezier(0.2,1,0.3,1);}
#hoverTip.show { display:block;}
@keyframes tipIn { from { opacity:0; transform:scale(0.95) translateY(10px); } to { opacity:1; transform:scale(1) translateY(0); } }

.tip-head { padding:16px; border-bottom:1px solid rgba(255,255,255,0.08);}
.tip-top { display:flex; align-items:center; gap:12px;}
.tip-av { width:48px; height:48px; border-radius:50%; flex-shrink:0;}
.tip-name { font-size:15px; font-weight:700; color:#fff; line-height:1.2;}
.tip-badge { font-size:11px; font-weight:600; padding:2px 8px; border-radius:20px; display:inline-block; margin-top:4px;}
.tip-body { padding:16px;}
.tip-row { display:flex; align-items:center; gap:10px; font-size:13px; color:rgba(255,255,255,0.6); margin-bottom:8px;}
.tip-row:last-child { margin-bottom:0;}
.tip-row i { font-size:12px; width:16px; text-align:center; flex-shrink:0; color:rgba(255,255,255,0.4);}

/* Seat Assignment Panels */
.seat-panel { display:none; position:fixed; z-index:9999; width:300px; background:rgba(13,15,18,0.95); backdrop-filter:blur(30px); border:1px solid rgba(255,255,255,0.1); border-radius:20px; overflow:hidden; box-shadow:0 25px 50px rgba(0,0,0,0.5); animation:tipIn 0.2s cubic-bezier(0.2,1,0.3,1);}
.seat-panel.visible { display:block;}

.op-head, .ep-head { padding:16px; border-bottom:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.02);}
.op-top { display:flex; align-items:center; gap:12px;}
.op-avatar { width:48px; height:48px; border-radius:50%; flex-shrink:0; border:2px solid rgba(255,255,255,0.1);}
.op-name { font-size:15px; font-weight:700; color:#fff; line-height:1.2;}
.op-seat-badge { font-size:11px; font-weight:600; padding:2px 8px; background:rgba(167,139,250,0.1); border:1px solid rgba(167,139,250,0.2); border-radius:20px; color:#a78bfa; display:inline-block; margin-top:4px;}

.op-body, .ep-body { padding:16px;}
.op-row { display:flex; align-items:center; gap:10px; font-size:13px; color:rgba(255,255,255,0.6); margin-bottom:8px;}
.op-row i { color:rgba(255,255,255,0.4); font-size:12px; width:16px; text-align:center;}

.op-foot { padding:16px; border-top:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.02);}
.op-close-row { display:flex; gap:10px;}
.op-btn { flex:1; padding:10px; border-radius:12px; font-family:'Inter'; font-size:13px; font-weight:600; cursor:pointer; border:none; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:6px;}
.op-remove { background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.2);}
.op-remove:hover { background:rgba(239,68,68,0.2);}
.op-close { background:rgba(255,255,255,0.05); color:rgba(255,255,255,0.7); border:1px solid rgba(255,255,255,0.1); flex:0 0 44px;}
.op-close:hover { background:rgba(255,255,255,0.1); color:#fff;}

.ep-title { font-size:15px; font-weight:700; color:#fff; display:flex; align-items:center; gap:8px; margin-bottom:6px;}
.ep-title i { color:rgba(255,255,255,0.5);}
.ep-seat-badge { font-size:11px; font-weight:600; color:#a78bfa; padding:2px 8px; background:rgba(167,139,250,0.1); border-radius:20px; border:1px solid rgba(167,139,250,0.2); display:inline-block;}

.ep-search { width:100%; padding:10px 14px; border-radius:12px; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.05); color:#fff; font-family:'Inter'; font-size:13px; outline:none; margin-bottom:12px; transition:all 0.2s;}
.ep-search::placeholder { color:rgba(255,255,255,0.3);}
.ep-search:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.08);}

.ep-list { max-height:180px; overflow-y:auto; margin-bottom:16px; border:1px solid rgba(255,255,255,0.05); border-radius:12px; background:rgba(255,255,255,0.02);}
.ep-list::-webkit-scrollbar { width:6px; }
.ep-list::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:10px; }
.ep-item { display:flex; align-items:center; gap:10px; padding:8px 12px; cursor:pointer; transition:background 0.2s; border-bottom:1px solid rgba(255,255,255,0.03);}
.ep-item:last-child { border-bottom:none;}
.ep-item:hover { background:rgba(255,255,255,0.05);}
.ep-item.sel { background:rgba(255,255,255,0.08); border-left:3px solid #a78bfa;}
.ep-av { width:32px; height:32px; border-radius:50%; border:1px solid rgba(255,255,255,0.1); flex-shrink:0;}
.ep-sname { font-size:13px; font-weight:600; color:#fff;}
.ep-sid { font-size:11px; color:rgba(255,255,255,0.5);}
.ep-none { padding:20px; text-align:center; color:rgba(255,255,255,0.4); font-size:13px;}

.ep-actions { display:flex; gap:10px;}
.ep-assign { flex:1; padding:10px; border-radius:12px; background:rgba(167,139,250,0.15); border:1px solid rgba(167,139,250,0.3); color:#a78bfa; font-family:'Inter'; font-size:13px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:6px;}
.ep-assign:hover:not(:disabled) { background:rgba(167,139,250,0.25); color:#fff;}
.ep-assign:disabled { opacity:0.4; cursor:not-allowed;}
.ep-cancel { padding:10px 16px; border-radius:12px; background:rgba(255,255,255,0.05); color:rgba(255,255,255,0.6); border:1px solid rgba(255,255,255,0.1); cursor:pointer; font-family:'Inter'; font-size:13px; font-weight:600; transition:all 0.2s;}
.ep-cancel:hover { background:rgba(255,255,255,0.1); color:#fff;}

.toast{position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:99999;display:flex;align-items:center;gap:10px;padding:14px 20px;border-radius:16px;font-size:14px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,0.3);animation:toastIn 0.4s cubic-bezier(0.22,1,0.36,1) both,toastOut 0.4s 2.8s ease forwards;pointer-events:none;}
.toast-green{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#10b981;}
.toast-red{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;}
@keyframes toastIn{from{opacity:0;transform:translate(-50%,-12px);}to{opacity:1;transform:translate(-50%,0);}}
@keyframes toastOut{from{opacity:1;transform:translate(-50%,0);}to{opacity:0;transform:translate(-50%,-8px);visibility:hidden;}}

@media(max-width:1100px){.page-grid{grid-template-columns:1fr;}}
@media(max-width:600px){
    .main-content { padding:24px 20px; }
    .seat { width:44px; height:42px; }
}
</style>
</head>
<body class="<?= !$isAdmin ? 'seats-locked' : '' ?>">

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<?php if ($toast && isset($toastMap[$toast])): ?>
<div class="toast toast-<?= $toastMap[$toast][1] ?>"><?= $toastMap[$toast][0] ?></div>
<?php endif; ?>

<div id="hoverTip">
    <div class="tip-head" id="tipHead"></div>
    <div class="tip-body" id="tipBody"></div>
</div>

<div id="occPanel" class="seat-panel">
    <div class="op-head">
        <div class="op-top">
            <img class="op-avatar" id="opAvatar" src="" alt="">
            <div><div class="op-name" id="opName"></div><div class="op-seat-badge" id="opSeat"></div></div>
        </div>
    </div>
    <div class="op-body">
        <div class="op-row"><i class="fas fa-id-badge"></i><span id="opId"></span></div>
        <div class="op-row"><i class="fas fa-envelope"></i><span id="opEmail"></span></div>
        <div class="op-row"><i class="fas fa-graduation-cap"></i><span id="opCourse"></span></div>
    </div>
    <div class="op-foot">
        <div class="op-close-row">
            <form method="POST" style="flex:1">
                <input type="hidden" name="student_id" id="opSid">
                <button type="submit" name="remove_seat" class="op-btn op-remove"><i class="fas fa-user-minus"></i> Remove</button>
            </form>
            <button class="op-btn op-close" onclick="forceCloseOcc()"><i class="fas fa-xmark"></i></button>
        </div>
    </div>
</div>

<div id="empPanel" class="seat-panel">
    <div class="ep-head">
        <div class="ep-title"><i class="fas fa-user-plus"></i> Assign Student</div>
        <div class="ep-seat-badge" id="epSeatCode">Seat —</div>
    </div>
    <div class="ep-body">
        <form method="POST" id="assignForm">
            <input type="hidden" name="seat_row" id="epRow">
            <input type="hidden" name="seat_col" id="epCol">
            <input type="hidden" name="student_id" id="epSid">
            <input type="text" class="ep-search" id="epSearch" placeholder="Search by name or ID…" autocomplete="off">
            <div class="ep-list" id="epList"></div>
            <div class="ep-actions">
                <button type="submit" name="assign_seat" class="ep-assign" id="epBtn" disabled><i class="fas fa-check"></i> Assign</button>
                <button type="button" class="ep-cancel" onclick="forceCloseEmp()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div id="invigPanel" class="seat-panel">
    <div class="ep-head">
        <div class="ep-title"><i class="fas fa-user-plus"></i> Assign Invigilator</div>
    </div>
    <div class="ep-body">
        <form method="POST">
            <input type="hidden" name="invigilator_id" id="ipId">
            <input type="text" class="ep-search" id="ipSearch" placeholder="Search by name or dept…" autocomplete="off">
            <div class="ep-list" id="ipList"></div>
            <div class="ep-actions">
                <button type="submit" name="add_invig" class="ep-assign" id="ipBtn" disabled><i class="fas fa-check"></i> Assign</button>
                <button type="button" class="ep-cancel" onclick="closeInvigPanel()">Cancel</button>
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

        <div class="top-container">
            <div class="header-section">
                <div class="header-left">
                    <a href="view_exams.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1><?= htmlspecialchars($exam['hall_name']) ?></h1>
                        <p><?= $rows_count ?>×<?= $cols_count ?> seat hall • <?= $total_seated ?> / <?= $rows_count*$cols_count ?> seats filled</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <a href="exam_hall_3d.php?id=<?= $exam_id ?>" class="view3d-btn">
                        <i class="fas fa-cube"></i> 3D View
                    </a>
                    <a href="export_hall.php?id=<?= $exam_id ?>" class="export-btn">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                </div>
            </div>

            <div class="exam-bar">
                <div class="info-chip"><i class="fas fa-book"></i><strong><?= htmlspecialchars($exam['subject']) ?></strong></div>
                <div class="info-chip"><i class="fas fa-calendar"></i><strong><?= $exam['exam_date'] ? date('d M Y',strtotime($exam['exam_date'])) : '—' ?></strong></div>
                <div class="info-chip"><i class="fas fa-clock"></i><strong><?= ($exam['start_time']&&$exam['end_time']) ? substr($exam['start_time'],0,5).' – '.substr($exam['end_time'],0,5) : '—' ?></strong></div>
                <div class="info-chip"><i class="fas fa-graduation-cap"></i><strong><?= htmlspecialchars($exam['course']) ?></strong></div>
            </div>

            <div class="page-grid">
                <div class="hall-wrap">
                    <div class="hall-panel">
                        <div class="screen-wrap">
                            <div class="screen-bar">Exam Hall Screen</div>
                            <div class="screen-glow"></div>
                            <div class="screen-label">← Front of Hall →</div>
                        </div>
                        
                        <?php if (!empty($invig_list)): ?>
                        <div class="invg-desk-row">
                            <?php foreach($invig_list as $iv): 
                                $isSelf = (isset($_SESSION['faculty']) && $iv['id'] == $_SESSION['faculty']);
                            ?>
                            <div class="invg-desk" 
                                 onmouseenter="tipShow(event,'invig',<?= htmlspecialchars(json_encode(['name'=>$iv['name'],'dept'=>$iv['department'],'phone'=>$iv['contact']??'','email'=>$iv['email'],'pimg'=>$iv['profile_image'],'init'=>mb_strtoupper(mb_substr($iv['name'],0,1)).(strpos($iv['name'],' ')!==false?mb_strtoupper(mb_substr(strstr($iv['name'],' '),1,1)):'')] )) ?>)"
                                 onmousemove="tipMove(event)"
                                 onmouseleave="tipHide()">
                                <?php if($isSelf): ?>
                                    <span style="background:rgba(251,191,36,0.2); color:#fbbf24; border:1px solid rgba(251,191,36,0.3); font-size:9px; font-weight:800; padding:2px 8px; border-radius:12px; margin-bottom:8px; display:inline-block; letter-spacing:0.5px;">IT'S YOU</span><br>
                                <?php endif; ?>
                                <?php $fimg = !empty($iv['profile_image']) ? '../uploads/faculty/' . htmlspecialchars($iv['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($iv['name']).'&background=fbbf24&color=0d0620&size=64'; ?>
                                <img class="invg-desk-img" src="<?= $fimg ?>" alt="">
                                <div class="invg-desk-name"><?= htmlspecialchars($iv['name']) ?></div>
                                <div class="invg-desk-dept"><?= htmlspecialchars($iv['department']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="col-headers">
                            <div style="width:32px;flex-shrink:0;"></div>
                            <?php for($c=1;$c<=$cols_count;$c++): ?>
                            <div class="col-num"><?= $c ?></div>
                            <?php if($c===$aisle_after): ?><div class="aisle-header"></div><?php endif; ?>
                            <?php endfor; ?>
                        </div>

                        <div class="seats-area">
                            <?php for($r=1;$r<=$rows_count;$r++): ?>
                            <div class="seat-row">
                                <div class="row-lbl"><?= $row_labels[$r-1]??$r ?></div>
                                <div class="seats-in-row">
                                    <?php for($c=1;$c<=$cols_count;$c++):
                                        $student=$seats[$r][$c]??null;
                                        $seatCode=($row_labels[$r-1]??$r).$c;
                                        $occIcon='<svg width="24" height="24" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="7" r="4.5" fill="rgba(167,139,250,0.8)"/><path d="M4 21c0-4.418 3.582-8 8-8s8 3.582 8 8" stroke="rgba(167,139,250,0.6)" stroke-width="1.5" stroke-linecap="round" fill="none"/></svg>';
                                        $empIcon='<svg width="24" height="24" viewBox="0 0 24 24" fill="none"><rect x="4" y="11" width="16" height="9" rx="2.5" fill="rgba(255,255,255,0.1)" stroke="rgba(255,255,255,0.15)" stroke-width="1"/><rect x="3" y="8" width="18" height="5" rx="2.5" fill="rgba(255,255,255,0.05)" stroke="rgba(255,255,255,0.1)" stroke-width="1"/><rect x="6" y="19" width="3" height="3" rx="1.5" fill="rgba(255,255,255,0.1)"/><rect x="15" y="19" width="3" height="3" rx="1.5" fill="rgba(255,255,255,0.1)"/></svg>';
                                    ?>
                                    <?php if($student): ?>
                                    <div class="seat occupied"
                                        data-name="<?= htmlspecialchars($student['name']) ?>"
                                        data-sid="<?= htmlspecialchars($student['student_id']) ?>"
                                        data-email="<?= htmlspecialchars($student['email']) ?>"
                                        data-course="<?= htmlspecialchars($student['course']) ?>"
                                        data-pimg="<?= htmlspecialchars($student['profile_image']??'') ?>"
                                        data-seat="<?= $seatCode ?>"
                                        data-row="<?= $r ?>" data-col="<?= $c ?>">
                                        <div class="seat-icon"><?= $occIcon ?></div>
                                        <div class="seat-lbl"><?= htmlspecialchars(explode(' ',$student['name'])[0]) ?></div>
                                    </div>
                                    <?php else: ?>
                                    <div class="seat empty" data-row="<?= $r ?>" data-col="<?= $c ?>" data-seat="<?= $seatCode ?>">
                                        <div class="seat-icon"><?= $empIcon ?></div>
                                        <div class="seat-lbl"><?= $seatCode ?></div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if($c===$aisle_after): ?><div class="aisle"><div class="aisle-text">aisle</div></div><?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php endfor; ?>
                        </div>

                        <div class="legend">
                            <div class="legend-item"><div class="ld ld-occ"></div> Occupied (<?= $total_seated ?>)</div>
                            <div class="legend-item"><div class="ld ld-emp"></div> Empty (<?= ($rows_count*$cols_count)-$total_seated ?>)</div>
                        </div>
                    </div>
                </div>

                <div class="right-col">
                    <div class="stats-grid">
                        <div class="sc"><div class="sc-lbl">Total Seats</div><div class="sc-val"><?= $rows_count*$cols_count ?></div></div>
                        <div class="sc"><div class="sc-lbl">Occupied</div><div class="sc-val" style="color:#a78bfa"><?= $total_seated ?></div></div>
                        <div class="sc"><div class="sc-lbl">Empty</div><div class="sc-val" style="color:rgba(255,255,255,0.4)"><?= ($rows_count*$cols_count)-$total_seated ?></div></div>
                        <div class="sc"><div class="sc-lbl">Layout</div><div class="sc-val" style="color:#60a5fa"><?= $rows_count ?>×<?= $cols_count ?></div></div>
                    </div>

                    <div class="panel">
                        <div class="panel-hdr">
                            <div><i class="fas fa-user-tie" style="color:rgba(255,255,255,0.4); margin-right:8px;"></i> Invigilators</div>
                            <?php if($isAdmin): ?>
                            <button class="add-invig-btn" onclick="openInvigPanel(this)"><i class="fas fa-plus"></i></button>
                            <?php endif; ?>
                        </div>
                        <div class="panel-body">
                            <?php foreach($invig_list as $iv):
                                $init=implode('',array_map(fn($w)=>strtoupper($w[0]),array_slice(explode(' ',$iv['name']),0,2)));
                            ?>
                            <div class="ir"
                                onmouseenter="tipShow(event,'invig',<?= htmlspecialchars(json_encode(['name'=>$iv['name'],'dept'=>$iv['department'],'phone'=>$iv['contact']??'','email'=>$iv['email'],'pimg'=>$iv['profile_image'],'init'=>$init])) ?>)"
                                onmousemove="tipMove(event)"
                                onmouseleave="tipHide()">
                                <?php $fimg2 = !empty($iv['profile_image']) ? '../uploads/faculty/' . htmlspecialchars($iv['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($iv['name']).'&background=fbbf24&color=0d0620&size=48'; ?>
                                <img class="ir-av" src="<?= $fimg2 ?>" alt="">
                                <div style="flex:1;">
                                    <div class="ir-name"><?= htmlspecialchars($iv['name']) ?></div>
                                    <div class="ir-dept"><?= htmlspecialchars($iv['department']) ?></div>
                                    <div class="ir-ph"><i class="fas fa-phone"></i><?= htmlspecialchars($iv['contact']??'') ?></div>
                                </div>
                                <?php if($isAdmin): ?>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Remove invigilator?');">
                                    <input type="hidden" name="invigilator_id" value="<?= $iv['id'] ?>">
                                    <button type="submit" name="remove_invig" class="rm-invig-btn" title="Remove"><i class="fas fa-xmark"></i></button>
                                </form>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                            <?php if(empty($invig_list)): ?>
                            <div style="padding:24px;text-align:center;color:rgba(255,255,255,0.4);font-size:13px;">No invigilators assigned.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-hdr"><i class="fas fa-list-ul" style="color:rgba(255,255,255,0.4); margin-right:8px;"></i> Students (<?= $total_seated ?>)</div>
                        <div class="stu-list">
                            <?php $has=false;
                            for($r=1;$r<=$rows_count;$r++) for($c=1;$c<=$cols_count;$c++){
                                $s=$seats[$r][$c]??null; if(!$s) continue; $has=true;
                                $sc=($row_labels[$r-1]??$r).$c;
                                $st_img = !empty($s['profile_image']) ? '../uploads/students/' . htmlspecialchars($s['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($s['name']).'&background=6d28d9&color=fff&size=52';
                            ?>
                            <div class="si">
                                <img class="si-av" src="<?= $st_img ?>" alt="">
                                <div class="si-info">
                                    <div class="si-name"><?= htmlspecialchars($s['name']) ?></div>
                                    <div class="si-sub"><?= htmlspecialchars($s['student_id']) ?> · <?= $s['course'] ?></div>
                                </div>
                                <div class="si-seat">Seat <?= $sc ?></div>
                            </div>
                            <?php } ?>
                            <?php if(!$has): ?>
                            <div style="padding:24px;text-align:center;color:rgba(255,255,255,0.4);font-size:13px;">Click an empty seat to assign students.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
const ALL_STU    = <?= json_encode($all_students) ?>;
const SEATED_IDS = new Set(<?= json_encode($seated_ids) ?>);
const ALL_INVIG  = <?= json_encode($all_invigs) ?>;
const ASSIGNED_INVIG = new Set(<?= json_encode($assigned_invig_ids) ?>);
const invigPanel = document.getElementById('invigPanel');
let chosenInvig  = '';
const occPanel = document.getElementById('occPanel');
const empPanel = document.getElementById('empPanel');
const tip      = document.getElementById('hoverTip');
const tipHead  = document.getElementById('tipHead');
const tipBody  = document.getElementById('tipBody');
let activeSeat = null;
let chosenSid  = '';
let occLocked  = false;
let empLocked  = false;

function tipShow(e, type, data) {
    if (type === 'student') {
        const tImg = data.pimg ? '../uploads/students/' + data.pimg : `https://ui-avatars.com/api/?name=${encodeURIComponent(data.name)}&background=6d28d9&color=fff&size=80`;
        tipHead.innerHTML = `<div class="tip-top"><img class="tip-av" src="${tImg}" alt=""><div><div class="tip-name">${data.name}</div><span class="tip-badge" style="background:rgba(167,139,250,0.1);color:#a78bfa;border:1px solid rgba(167,139,250,0.2);">Seat ${data.seat}</span></div></div>`;
        tipBody.innerHTML = `<div class="tip-row"><i class="fas fa-id-badge"></i>${data.sid}</div><div class="tip-row"><i class="fas fa-envelope"></i>${data.email}</div><div class="tip-row"><i class="fas fa-graduation-cap"></i>${data.course}</div>`;
    } else {
        const iImg = data.pimg ? '../uploads/faculty/' + data.pimg : `https://ui-avatars.com/api/?name=${encodeURIComponent(data.name)}&background=fbbf24&color=0d0620&size=80`;
        tipHead.innerHTML = `<div class="tip-top"><img class="tip-av" src="${iImg}" alt="" style="border:2px solid rgba(255,255,255,0.1);"><div><div class="tip-name">${data.name}</div><span class="tip-badge" style="background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.8);border:1px solid rgba(255,255,255,0.2);">Invigilator</span></div></div>`;
        tipBody.innerHTML = `<div class="tip-row"><i class="fas fa-building"></i>${data.dept}</div><div class="tip-row"><i class="fas fa-phone"></i>${data.phone}</div><div class="tip-row"><i class="fas fa-envelope"></i>${data.email}</div>`;
    }
    tip.classList.add('show');
    tipMove(e);
}
function tipMove(e) {
    const tw=tip.offsetWidth||260,th=tip.offsetHeight||150;
    let x=e.clientX-tw-16,y=e.clientY-th/2;
    if(x<10) x=e.clientX+16;
    y=Math.max(10,Math.min(y,window.innerHeight-th-10));
    tip.style.left=x+'px'; tip.style.top=y+'px';
}
function tipHide(){tip.classList.remove('show');}

function posPanel(panel,el){
    panel.style.visibility='hidden'; panel.style.display='block';
    const pw=panel.offsetWidth,ph=panel.offsetHeight,sr=el.getBoundingClientRect();
    let top=sr.top+sr.height/2-ph/2,left=sr.right+16;
    if(left+pw>window.innerWidth-16) left=sr.left-pw-16;
    top=Math.max(16,Math.min(top,window.innerHeight-ph-16)); left=Math.max(16,left);
    panel.style.top=top+'px'; panel.style.left=left+'px'; panel.style.visibility='visible';
}
function closeOcc(){occPanel.classList.remove('visible');occPanel.style.display='';occPanel.style.visibility='';}
function closeEmp(){empPanel.classList.remove('visible');empPanel.style.display='';empPanel.style.visibility='';chosenSid='';}
function closeInvigPanel(){invigPanel.classList.remove('visible');invigPanel.style.display='';chosenInvig='';}
function closeAll(){closeOcc();closeEmp();closeInvigPanel();activeSeat=null;chosenSid='';}

function openInvigPanel(btn) {
    if(document.body.classList.contains('seats-locked')) return;
    closeAll();
    chosenInvig = '';
    document.getElementById('ipId').value = '';
    document.getElementById('ipSearch').value = '';
    document.getElementById('ipBtn').disabled = true;
    renderInvigList('');
    
    invigPanel.style.display = 'block';
    const rect = btn.getBoundingClientRect();
    invigPanel.style.top = Math.min(window.innerHeight - 340, rect.bottom + 10) + 'px';
    invigPanel.style.left = Math.max(16, rect.right - 300) + 'px';
    invigPanel.classList.add('visible');
}

function renderInvigList(q) {
    const list = document.getElementById('ipList');
    const available = ALL_INVIG.filter(i => !ASSIGNED_INVIG.has(i.id));
    const filtered = q ? available.filter(i => i.name.toLowerCase().includes(q.toLowerCase()) || i.department.toLowerCase().includes(q.toLowerCase())) : available;
    if(!filtered.length) { list.innerHTML = `<div class="ep-none">No available invigilators.</div>`; return; }
    list.innerHTML = filtered.map(i => {
        const iImg = i.profile_image ? '../uploads/faculty/' + i.profile_image : `https://ui-avatars.com/api/?name=${encodeURIComponent(i.name)}&background=fbbf24&color=0d0620&size=48`;
        return `<div class="ep-item" onclick="pickInvig(${i.id}, this)">
            <img class="ep-av" src="${iImg}" alt="">
            <div><div class="ep-sname">${i.name}</div><div class="ep-sid">${i.department}</div></div>
        </div>`;
    }).join('');
}

function pickInvig(iid, el) {
    chosenInvig = iid; document.getElementById('ipId').value = iid; document.getElementById('ipBtn').disabled = false;
    document.querySelectorAll('#ipList .ep-item').forEach(x => x.classList.remove('sel')); el.classList.add('sel');
}

document.getElementById('ipSearch').addEventListener('input', function() {
    renderInvigList(this.value); document.getElementById('ipId').value=''; document.getElementById('ipBtn').disabled=true;
});

document.querySelectorAll('.seat.occupied').forEach(seat=>{
    seat.addEventListener('mouseenter',()=>{
        if(document.body.classList.contains('seats-locked')) return;
        if(empPanel.classList.contains('visible')) return;
        closeOcc(); activeSeat=seat;
        document.getElementById('opAvatar').src = seat.dataset.pimg ? '../uploads/students/' + seat.dataset.pimg : `https://ui-avatars.com/api/?name=${encodeURIComponent(seat.dataset.name)}&background=6d28d9&color=fff&size=80`;
        document.getElementById('opName').textContent=seat.dataset.name;
        document.getElementById('opSeat').textContent='Seat '+seat.dataset.seat;
        document.getElementById('opId').textContent=seat.dataset.sid;
        document.getElementById('opEmail').textContent=seat.dataset.email;
        document.getElementById('opCourse').textContent=seat.dataset.course;
        document.getElementById('opSid').value=seat.dataset.sid;
        occPanel.classList.add('visible'); posPanel(occPanel,seat);
    });
    seat.addEventListener('mouseleave',()=>{setTimeout(()=>{if(!occPanel.matches(':hover')) closeOcc();},80);});
});
occPanel.addEventListener('mouseleave',()=>{closeOcc();});

document.querySelectorAll('.seat.empty').forEach(seat=>{
    seat.addEventListener('mouseenter',()=>{
        if(document.body.classList.contains('seats-locked')) return;
        if(occPanel.classList.contains('visible')) return;
        closeEmp(); activeSeat=seat; chosenSid='';
        document.getElementById('epRow').value=seat.dataset.row;
        document.getElementById('epCol').value=seat.dataset.col;
        document.getElementById('epSeatCode').textContent='Seat '+seat.dataset.seat;
        document.getElementById('epSid').value='';
        document.getElementById('epSearch').value='';
        document.getElementById('epBtn').disabled=true;
        renderList(''); empPanel.classList.add('visible'); posPanel(empPanel,seat);
    });
    seat.addEventListener('mouseleave',()=>{setTimeout(()=>{if(!empPanel.matches(':hover')){closeEmp();activeSeat=null;}},80);});
});
empPanel.addEventListener('mouseleave',()=>{closeEmp();activeSeat=null;chosenSid='';});

function renderList(q){
    const list=document.getElementById('epList');
    const available=ALL_STU.filter(s=>!SEATED_IDS.has(s.student_id));
    const filtered=q?available.filter(s=>s.name.toLowerCase().includes(q.toLowerCase())||s.student_id.toLowerCase().includes(q.toLowerCase())):available;
    if(!filtered.length){list.innerHTML=`<div class="ep-none">${available.length?'No results.':'All students seated.'}</div>`;return;}
    list.innerHTML=filtered.map(s => {
        const uImg = s.profile_image ? '../uploads/students/' + s.profile_image : `https://ui-avatars.com/api/?name=${encodeURIComponent(s.name)}&background=6d28d9&color=fff&size=48`;
        return `<div class="ep-item" onclick="pick('${s.student_id}',this)"><img class="ep-av" src="${uImg}" alt=""><div><div class="ep-sname">${s.name}</div><div class="ep-sid">${s.student_id} · ${s.course}</div></div></div>`;
    }).join('');
}
function pick(sid,el){
    chosenSid=sid; document.getElementById('epSid').value=sid; document.getElementById('epBtn').disabled=false;
    document.querySelectorAll('.ep-item').forEach(i=>i.classList.remove('sel')); el.classList.add('sel');
}
document.getElementById('epSearch').addEventListener('input',function(){
    renderList(this.value); document.getElementById('epSid').value=''; document.getElementById('epBtn').disabled=true;
});
function forceCloseEmp(){
    closeEmp(); activeSeat=null; chosenSid='';
    document.body.classList.add('seats-locked');
    setTimeout(()=>document.body.classList.remove('seats-locked'),800);
}
function forceCloseOcc(){
    closeOcc(); activeSeat=null;
    document.body.classList.add('seats-locked');
    setTimeout(()=>document.body.classList.remove('seats-locked'),800);
}
document.addEventListener('click',e=>{if(!occPanel.contains(e.target)&&!empPanel.contains(e.target)&&!invigPanel.contains(e.target)&&!e.target.closest('.seat')&&!e.target.closest('.add-invig-btn')) closeAll();});
occPanel.addEventListener('click',e=>e.stopPropagation());
empPanel.addEventListener('click',e=>e.stopPropagation());
invigPanel.addEventListener('click',e=>e.stopPropagation());
</script>
</body>
</html>

