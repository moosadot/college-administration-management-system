<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);
include '../db.php';

if (isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    mysqli_query($conn, "DELETE FROM marks WHERE exam_id=$id");
    mysqli_query($conn, "DELETE FROM hall_tickets WHERE exam_id=$id");
    mysqli_query($conn, "DELETE FROM exam_seating WHERE exam_id=$id");
    mysqli_query($conn, "DELETE FROM exam_invigilators WHERE exam_id=$id");
    mysqli_query($conn, "DELETE FROM exams WHERE id=$id");
    header("Location: view_exams.php?toast=deleted"); exit;
}

if (isset($_POST['clear_all'])) {
    if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
        $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
        $q_ids = mysqli_query($conn, "SELECT id FROM exams WHERE course='$sc_safe'");
        $ids = [];
        while($r = mysqli_fetch_assoc($q_ids)) $ids[] = $r['id'];
        if (!empty($ids)) {
            $ids_str = implode(',', $ids);
            mysqli_query($conn, "DELETE FROM marks WHERE exam_id IN ($ids_str)");
            mysqli_query($conn, "DELETE FROM hall_tickets WHERE exam_id IN ($ids_str)");
            mysqli_query($conn, "DELETE FROM exam_seating WHERE exam_id IN ($ids_str)");
            mysqli_query($conn, "DELETE FROM exam_invigilators WHERE exam_id IN ($ids_str)");
            mysqli_query($conn, "DELETE FROM exams WHERE id IN ($ids_str)");
        }
    } else {
        mysqli_query($conn, "DELETE FROM marks");
        mysqli_query($conn, "DELETE FROM hall_tickets");
        mysqli_query($conn, "DELETE FROM exam_seating");
        mysqli_query($conn, "DELETE FROM exam_invigilators");
        mysqli_query($conn, "DELETE FROM exams");
    }
    header("Location: view_exams.php?toast=deleted"); exit;
}

$where = [];
if ($isStudent) {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['student_course']);
    $where[] = "(e.course='$sc_safe' OR e.course='Both')";
} elseif (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    if ($isFaculty) {
        $f_id = (int)($_SESSION['faculty'] ?? 0);
        $where[] = "((e.course='$sc_safe' OR e.course='Both') OR e.id IN (SELECT exam_id FROM exam_invigilators WHERE faculty_id=$f_id))";
    } else {
        $where[] = "(e.course='$sc_safe' OR e.course='Both')";
    }
}
$whereClause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

$exams = mysqli_query($conn, "
    SELECT e.*, h.hall_name, h.rows_count, h.cols_count,
           GROUP_CONCAT(DISTINCT f.name SEPARATOR '|') as invigilators,
           GROUP_CONCAT(DISTINCT f.id SEPARATOR ',') as invigilator_ids,
           COUNT(DISTINCT es.id) as seated
    FROM exams e
    LEFT JOIN exam_halls h ON e.hall_id=h.id
    LEFT JOIN exam_invigilators ei ON e.id=ei.exam_id
    LEFT JOIN faculty f ON ei.faculty_id=f.id
    LEFT JOIN exam_seating es ON e.id=es.exam_id
    $whereClause
    GROUP BY e.id ORDER BY e.exam_date ASC, e.start_time ASC
");

$upcomingCond = $whereClause ? $whereClause . " AND exam_date >= CURDATE()" : "WHERE exam_date >= CURDATE()";
$total       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT e.id) as t FROM exams e $whereClause"))['t'];
$upcoming    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT e.id) as t FROM exams e $upcomingCond"))['t'];
$halls_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM exam_halls"))['t'];

if ($isAdmin) {
    $invig = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT ei.faculty_id) as t FROM exam_invigilators ei JOIN exams e ON ei.exam_id=e.id $whereClause"))['t'];
} elseif ($isFaculty) {
    $f_id  = (int)$_SESSION['faculty'];
    $invig = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM exam_invigilators WHERE faculty_id=$f_id"))['t'];
} else {
    $invig = 0; // Students don't have "My Duties"
}

$toast = $_GET['toast'] ?? '';
$toastMap = [
    'deleted' => ['🗑️ Exam deleted.', 'red'],
    'added'   => ['✅ Exam scheduled!', 'green'],
    'error'   => ['❌ ' . htmlspecialchars($_GET['reason'] ?? 'Something went wrong'), 'red'],
];

// Seat presets: total => [rows, cols]
$seatPresets = [
    24 => [4, 6],
    30 => [5, 6],
    40 => [5, 8],
    48 => [6, 8],
    60 => [6, 10],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exams – Nova Crest University</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        :root{--sidebar-w:260px;}
        html,body{height:100vh;width:100vw;font-family:'Inter',sans-serif;color:#fff;overflow:hidden;margin:0;padding:0;background:#0d0f12;}

        .liquid-bg{position:fixed;top:0;left:0;width:100vw;height:100vh;background:#0d0f12;z-index:0;overflow:hidden;pointer-events:none;}
        .liquid-blob{position:absolute;border-radius:50%;filter:blur(100px);opacity:0.7;animation:liquidFlow 25s infinite alternate cubic-bezier(0.4,0,0.2,1);}
        .blob-1{width:55vw;height:55vw;background:#2f3542;top:-10vw;left:-10vw;}
        .blob-2{width:45vw;height:45vw;background:#57606f;bottom:-10vw;right:-5vw;animation-delay:-5s;}
        .blob-3{width:45vw;height:45vw;background:#1e222b;top:40vh;left:30vw;animation-delay:-10s;}
        @keyframes liquidFlow{0%{transform:translate(0,0) scale(1) rotate(0deg);}50%{transform:translate(5vw,10vh) scale(1.1) rotate(45deg);}100%{transform:translate(-5vw,-5vh) scale(0.9) rotate(90deg);}}

        .glass-app-container{position:relative;z-index:2;width:100vw;height:100vh;display:flex;background:transparent;overflow:hidden;}

        .sidebar{width:var(--sidebar-w)!important;background:rgba(10,10,15,0.2)!important;border-right:1px solid rgba(255,255,255,0.05)!important;backdrop-filter:blur(40px) saturate(120%)!important;-webkit-backdrop-filter:blur(40px) saturate(120%)!important;padding:32px 24px!important;flex-shrink:0;overflow-y:auto;display:flex!important;flex-direction:column!important;box-shadow:5px 0 20px rgba(0,0,0,0.1)!important;}
        .sidebar::-webkit-scrollbar{display:none;}
        .sidebar-brand{border-bottom:none!important;margin-bottom:8px!important;padding:0!important;display:flex!important;align-items:center!important;gap:12px!important;}
        .sidebar .brand-text strong{font-size:14px!important;letter-spacing:0!important;text-transform:none!important;color:#fff!important;font-family:'Inter',sans-serif!important;}
        .sidebar .brand-text span{display:none!important;}
        .sidebar .brand-icon{width:36px!important;height:36px!important;flex-shrink:0!important;display:flex!important;}
        .sidebar .brand-icon img{width:100%!important;height:100%!important;border-radius:50%!important;border:none!important;box-shadow:none!important;filter:none!important;object-fit:contain!important;}
        .sidebar .nav-label{font-size:11px!important;text-transform:uppercase!important;letter-spacing:1.5px!important;color:rgba(255,255,255,0.4)!important;font-weight:700!important;padding:16px 12px 8px!important;display:block!important;}
        .sidebar .nav-link{display:flex!important;align-items:center!important;padding:12px 14px!important;font-size:13px!important;color:rgba(255,255,255,0.7)!important;border-radius:12px!important;gap:12px!important;font-weight:500!important;margin-bottom:4px!important;transition:all 0.3s cubic-bezier(0.4,0,0.2,1)!important;text-decoration:none!important;}
        .sidebar .nav-link i{width:18px!important;font-size:14px!important;text-align:center!important;}
        .sidebar .nav-link.active{background:rgba(255,255,255,0.1)!important;color:#fff!important;border:1px solid rgba(255,255,255,0.1)!important;}
        .sidebar .nav-link:hover{background:rgba(255,255,255,0.08)!important;color:#fff!important;}

        .main-content{flex:1;padding:48px 56px;overflow-y:auto;display:flex;flex-direction:column;align-items:center;scrollbar-gutter:stable;overflow-x:hidden;}
        .main-content::-webkit-scrollbar{display:none;}
        .top-container{width:100%;max-width:1400px;}

        .header-section{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:32px;flex-wrap:wrap;gap:16px;}
        .header-left{display:flex;gap:16px;}
        .header-info h1{font-size:32px;font-weight:700;margin-bottom:6px;letter-spacing:-0.5px;display:flex;align-items:center;}
        .header-info p{color:rgba(255,255,255,0.6);font-size:14px;}
        .back-btn{ width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; flex-shrink:0; }
        .back-btn:hover{ background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }
        .topbar-right{display:flex;align-items:center;gap:12px;flex-wrap:wrap;}

        .btn{padding:10px 20px;border-radius:12px;font-size:14px;font-weight:600;text-decoration:none;transition:all 0.3s;cursor:pointer;font-family:'Inter';display:inline-flex;align-items:center;height:42px;gap:8px;}
        .btn:hover{transform:translateY(-1px);}
        .btn-blue{background:rgba(96,165,250,0.1);color:#60a5fa;border:1px solid rgba(96,165,250,0.2);}
        .btn-blue:hover{background:rgba(96,165,250,0.2);}
        .btn-danger{background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2);}
        .btn-danger:hover{background:rgba(239,68,68,0.2);}
        .btn-primary{background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.25);}
        .btn-primary:hover{background:rgba(255,255,255,0.25);}

        .mini-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:32px;}
        .mini-card{background:rgba(255,255,255,0.02);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,0.08);border-top:1px solid rgba(255,255,255,0.2);border-left:1px solid rgba(255,255,255,0.1);border-radius:20px;padding:24px;transition:transform 0.2s;}
        .mini-card:hover{transform:translateY(-3px);}
        .mini-card-label{font-size:12px;color:rgba(255,255,255,0.5);font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;}
        .mini-card-val{font-size:32px;font-weight:800;line-height:1;color:#fff;}

        .table-panel{background:rgba(255,255,255,0.02);backdrop-filter:blur(24px);border:1px solid rgba(255,255,255,0.08);border-top:1px solid rgba(255,255,255,0.2);border-left:1px solid rgba(255,255,255,0.1);border-radius:24px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.15);}
        .table-header{padding:20px 24px;border-bottom:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:space-between;}
        .table-header span{font-size:15px;font-weight:600;color:#fff;display:flex;align-items:center;gap:10px;}
        .table-responsive{width:100%;overflow-x:auto;}
        table{width:100%;border-collapse:collapse;min-width:800px;}
        thead th{font-size:12px;font-weight:600;letter-spacing:0.5px;text-transform:uppercase;color:rgba(255,255,255,0.5);padding:16px 24px;text-align:left;border-bottom:1px solid rgba(255,255,255,0.08);background:rgba(255,255,255,0.02);}
        tbody tr{border-bottom:1px solid rgba(255,255,255,0.04);transition:background 0.2s;}
        tbody tr:last-child{border-bottom:none;}
        tbody tr:hover{background:rgba(255,255,255,0.04);}
        tbody td{padding:16px 24px;font-size:14px;color:#fff;vertical-align:middle;}
        .subject-cell{font-weight:600;}
        .course-badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.8);border:1px solid rgba(255,255,255,0.1);}
        .hall-badge{background:rgba(251,191,36,0.1);color:#fbbf24;border:1px solid rgba(251,191,36,0.2);padding:4px 10px;border-radius:8px;font-size:11px;font-weight:600;}
        .date-cell{color:rgba(255,255,255,0.6);}
        .time-cell{color:rgba(255,255,255,0.8);font-weight:500;}
        .invg-cell{color:rgba(255,255,255,0.6);font-size:13px;max-width:200px;line-height:1.4;}
        .my-duty-badge{font-size:10px;color:#10b981;font-weight:800;display:inline-flex;align-items:center;gap:4px;margin-top:6px;background:rgba(16,185,129,0.1);padding:2px 6px;border-radius:4px;border:1px solid rgba(16,185,129,0.2);}
        .seated-cell{color:rgba(255,255,255,0.8);font-weight:500;}
        .action-cell{display:flex;gap:8px;align-items:center;}
        .btn-sm{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:10px;font-family:'Inter';font-size:13px;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all 0.2s;white-space:nowrap;}
        .btn-view-sm{background:rgba(255,255,255,0.05);color:rgba(255,255,255,0.9);border:1px solid rgba(255,255,255,0.15);}
        .btn-del-sm:hover{background:rgba(239,68,68,0.15);}

        .status-badge { padding: 4px 10px; border-radius: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 6px; }
        .status-upcoming { background: rgba(96,165,250,0.1); color: #60a5fa; border: 1px solid rgba(96,165,250,0.2); }
        .status-completed { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.2); }
        .status-today { background: rgba(251,191,36,0.1); color: #fbbf24; border: 1px solid rgba(251,191,36,0.2); }

        /* Modal */
        .modal-overlay{display:none;position:fixed;inset:0;z-index:1000;background:rgba(13,15,18,0.85);backdrop-filter:blur(15px);align-items:center;justify-content:center;padding:20px;}
        .modal-overlay.show{display:flex;}
        .modal{background:rgba(20,22,28,0.98);backdrop-filter:blur(40px);border:1px solid rgba(255,255,255,0.1);width:100%;max-width:560px;max-height:90vh;overflow-y:auto;border-radius:24px;padding:36px;position:relative;box-shadow:0 25px 50px rgba(0,0,0,0.6);animation:modalIn 0.3s cubic-bezier(0.2,1,0.3,1);border-top:1px solid rgba(255,255,255,0.2);border-left:1px solid rgba(255,255,255,0.12);}
        .modal::-webkit-scrollbar{width:6px;}
        .modal::-webkit-scrollbar-thumb{background:rgba(255,255,255,0.2);border-radius:10px;}
        @keyframes modalIn{from{opacity:0;transform:scale(0.96) translateY(20px);}to{opacity:1;transform:scale(1) translateY(0);}}
        .modal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;}
        .modal-header h3{font-size:22px;font-weight:700;color:#fff;}
        .modal-close{width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);color:rgba(255,255,255,0.6);cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:14px;transition:all 0.2s;}
        .modal-close:hover{color:#fff;background:rgba(255,255,255,0.1);}

        .mfield{margin-bottom:20px;}
        .mfield label{display:block;font-size:13px;font-weight:600;color:rgba(255,255,255,0.7);margin-bottom:8px;}
        .mfield input:not([type="checkbox"]),.mfield select{width:100%;padding:12px 16px;border-radius:12px;border:1px solid rgba(255,255,255,0.12);background:rgba(255,255,255,0.05);color:#fff;font-family:'Inter';font-size:14px;outline:none;transition:0.2s;}
        .mfield select{appearance:none;cursor:pointer;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.5)' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:36px;}
        .mfield select option{background:#1a1d24;color:#fff;}
        .mfield input::placeholder{color:rgba(255,255,255,0.3);}
        .mfield input:focus,.mfield select:focus{border-color:rgba(255,255,255,0.3);background:rgba(255,255,255,0.08);}
        .mfield input[type="date"],.mfield input[type="time"]{color-scheme:dark;}
        .two-col{display:grid;grid-template-columns:1fr 1fr;gap:16px;}

        /* ── Seat preset cards ── */
        .seat-presets{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;}
        .preset-card{border:1px solid rgba(255,255,255,0.1);border-radius:14px;padding:14px 8px;text-align:center;cursor:pointer;transition:all 0.2s;background:rgba(255,255,255,0.03);user-select:none;}
        .preset-card:hover{background:rgba(167,139,250,0.1);border-color:rgba(167,139,250,0.35);transform:translateY(-2px);}
        .preset-card.selected{background:rgba(167,139,250,0.15);border-color:rgba(167,139,250,0.7);box-shadow:0 0 0 2px rgba(167,139,250,0.25);}
        .preset-num{font-size:22px;font-weight:800;color:#fff;line-height:1;margin-bottom:5px;}
        .preset-card.selected .preset-num{color:#a78bfa;}
        .preset-sub{font-size:11px;color:rgba(255,255,255,0.4);font-weight:500;}
        .preset-card.selected .preset-sub{color:rgba(167,139,250,0.7);}

        /* layout preview strip */
        .layout-preview{margin-top:10px;padding:10px 14px;border-radius:10px;background:rgba(167,139,250,0.06);border:1px solid rgba(167,139,250,0.15);font-size:12px;color:rgba(167,139,250,0.85);font-weight:600;display:none;align-items:center;gap:8px;}
        .layout-preview.visible{display:flex;}

        /* seat validation shake */
        @keyframes shake{0%,100%{transform:translateX(0);}25%{transform:translateX(-6px);}75%{transform:translateX(6px);}}
        .seat-presets.shake{animation:shake 0.3s ease;}

        .invg-checkboxes{display:flex;flex-direction:column;gap:8px;max-height:180px;overflow-y:auto;padding:12px;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.1);border-radius:12px;}
        .invg-checkboxes::-webkit-scrollbar{width:6px;}
        .invg-checkboxes::-webkit-scrollbar-thumb{background:rgba(255,255,255,0.2);border-radius:10px;}
        .invg-check{display:flex;align-items:center;gap:12px;padding:8px 12px;border-radius:10px;cursor:pointer;transition:all 0.2s;border:1px solid transparent;}
        .invg-check:hover{background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);}
        .invg-check input[type="checkbox"]{appearance:none;-webkit-appearance:none;width:18px!important;height:18px!important;padding:0!important;border:2px solid rgba(255,255,255,0.3);border-radius:6px;background:transparent;cursor:pointer;display:grid;place-content:center;transition:0.2s;margin:0;flex-shrink:0;}
        .invg-check input[type="checkbox"]::before{content:"";width:10px;height:10px;transform:scale(0);transition:0.15s;background:#fff;clip-path:polygon(14% 44%,0 65%,50% 100%,100% 16%,80% 0%,43% 62%);}
        .invg-check input[type="checkbox"]:checked{background:rgba(255,255,255,0.2);border-color:#fff;}
        .invg-check input[type="checkbox"]:checked::before{transform:scale(1);}
        .invg-check span{font-size:14px;color:#fff;font-weight:500;}

        .modal-submit{width:100%;padding:14px;border:none;border-radius:12px;cursor:pointer;font-family:'Inter';font-size:15px;font-weight:700;color:#fff;background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.2);transition:all 0.2s;margin-top:4px;}
        .modal-submit:hover{background:rgba(255,255,255,0.15);transform:translateY(-2px);}

        .confirm-modal{max-width:400px;text-align:center;}
        .confirm-modal .ci{font-size:48px;margin-bottom:16px;}
        .confirm-modal h3{font-size:20px;font-weight:700;color:#fff;margin-bottom:10px;}
        .confirm-modal p{font-size:14px;color:rgba(255,255,255,0.6);margin-bottom:28px;line-height:1.5;}
        .confirm-btns{display:flex;gap:12px;justify-content:center;}
        .confirm-btns button{padding:12px 24px;border-radius:12px;font-family:'Inter';font-size:14px;font-weight:600;cursor:pointer;transition:all 0.2s;}
        .btn-cancel-m{background:rgba(255,255,255,0.05);color:#fff;border:1px solid rgba(255,255,255,0.1)!important;}
        .btn-cancel-m:hover{background:rgba(255,255,255,0.1);}
        .btn-del-confirm{background:rgba(239,68,68,0.15);color:#ef4444;border:1px solid rgba(239,68,68,0.3)!important;}
        .btn-del-confirm:hover{background:rgba(239,68,68,0.25);}

        .toast{position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:99999;display:flex;align-items:center;gap:10px;padding:14px 20px;border-radius:16px;font-size:14px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,0.3);animation:toastIn 0.4s cubic-bezier(0.22,1,0.36,1) both,toastOut 0.4s 2.8s ease forwards;pointer-events:none;}
        .toast-green{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#10b981;}
        .toast-red{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;}
        @keyframes toastIn{from{opacity:0;transform:translate(-50%,-12px);}to{opacity:1;transform:translate(-50%,0);}}
        @keyframes toastOut{from{opacity:1;transform:translate(-50%,0);}to{opacity:0;transform:translate(-50%,-8px);visibility:hidden;}}
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<?php if ($toast && isset($toastMap[$toast])): ?>
<div class="toast toast-<?= $toastMap[$toast][1] ?>"><?= $toastMap[$toast][0] ?></div>
<?php endif; ?>

<!-- Schedule Exam Modal -->
<div class="modal-overlay" id="modalAdd">
<div class="modal">
    <div class="modal-header">
        <h3>📅 Schedule Exam</h3>
        <button class="modal-close" onclick="closeModal('modalAdd')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST" action="save_exam.php" id="scheduleForm">
        <!-- filled by JS when user picks a preset -->
        <input type="hidden" name="hall_rows"  id="fRows">
        <input type="hidden" name="hall_cols"  id="fCols">
        <input type="hidden" name="seat_count" id="fSeats">

        <!-- hidden fields for manual subject mode -->
        <input type="hidden" name="use_manual" id="fUseManual" value="0">
        <input type="hidden" name="subject_name_manual" id="fManualName" value="">

        <div class="mfield" id="subjectDropdownField">
            <label>Subject *</label>
            <select name="subject_id" id="subjectDropdown">
                <option value="">-- Select Official Subject --</option>
                <?php
                $sess = $_SESSION['active_course'] ?? 'All';
                $sub_q = "SELECT id, subject_name FROM subjects ";
                if ($sess !== 'All' && !empty($sess) && $sess !== 'Both') {
                    $sc_safe = mysqli_real_escape_string($conn, $sess);
                    $sub_q .= "WHERE course = '$sc_safe' ";
                }
                $sub_q .= "ORDER BY subject_name ASC";
                $sub_res = mysqli_query($conn, $sub_q);
                while($s = mysqli_fetch_assoc($sub_res)):
                ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['subject_name']) ?></option>
                <?php endwhile; ?>
            </select>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px;">
                <p style="font-size:11px; color:rgba(255,255,255,0.4); margin:0;">Pick a registered subject from the list.</p>
                <button type="button" id="btnEnterManual" onclick="toggleManualSubject(true)" style="font-size:11px;color:#a78bfa;background:none;border:none;cursor:pointer;font-family:'Inter';font-weight:600;padding:0;display:flex;align-items:center;gap:4px;"><i class="fas fa-pen" style="font-size:10px;"></i> Enter manually</button>
            </div>
        </div>

        <div class="mfield" id="subjectManualField" style="display:none;">
            <label>Subject Name <span style="color:#a78bfa;">(Manual Entry)</span></label>
            <input type="text" id="subjectManualInput" placeholder="e.g. Advanced Mathematics" style="width:100%;" autocomplete="off">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px;">
                <p style="font-size:11px; color:rgba(255,255,255,0.4); margin:0;">This subject won't be linked to any registered record.</p>
                <button type="button" onclick="toggleManualSubject(false)" style="font-size:11px;color:rgba(255,255,255,0.4);background:none;border:none;cursor:pointer;font-family:'Inter';font-weight:600;padding:0;display:flex;align-items:center;gap:4px;"><i class="fas fa-arrow-left" style="font-size:10px;"></i> Use dropdown</button>
            </div>
        </div>

        <div class="two-col">
            <div class="mfield">
                <label>Course</label>
                <?php $sess = $_SESSION['active_course'] ?? 'All'; ?>
                <?php if ($sess !== 'All' && !empty($sess)): ?>
                    <select disabled style="opacity:0.8;cursor:not-allowed;appearance:none;-webkit-appearance:none;background-image:none!important;">
                        <option selected><?= htmlspecialchars($sess) ?></option>
                    </select>
                    <input type="hidden" name="course" value="<?= htmlspecialchars($sess) ?>">
                <?php else: ?>
                    <select name="course" required>
                        <option value="">-- Choose Course --</option>
                        <?php
                        $cRes = mysqli_query($conn, "SELECT course_name FROM courses ORDER BY id ASC");
                        while ($cRow = mysqli_fetch_assoc($cRes)):
                            $cName = htmlspecialchars($cRow['course_name']);
                        ?>
                        <option value="<?= $cName ?>"><?= $cName ?></option>
                        <?php endwhile; ?>
                        <option value="Both">Both (General)</option>
                    </select>
                <?php endif; ?>
            </div>
            <div class="mfield">
                <label>Exam Date *</label>
                <input type="date" name="exam_date" required>
            </div>
        </div>

        <div class="two-col">
            <div class="mfield"><label>Start Time</label><input type="time" name="start_time"></div>
            <div class="mfield"><label>End Time</label><input type="time" name="end_time"></div>
        </div>

        <div class="mfield">
            <label>Number of Seats *</label>
            <div class="seat-presets" id="seatPresets">
                <?php foreach ($seatPresets as $total => [$r, $c]): ?>
                <div class="preset-card"
                     data-seats="<?= $total ?>"
                     data-rows="<?= $r ?>"
                     data-cols="<?= $c ?>"
                     onclick="pickPreset(this)">
                    <div class="preset-num"><?= $total ?></div>
                    <div class="preset-sub"><?= $r ?>×<?= $c ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="layout-preview" id="layoutPreview">
                <i class="fas fa-table-cells"></i>
                <span id="layoutText"></span>
            </div>
        </div>

        <div class="mfield">
            <label>Assign Invigilators</label>
            <div class="invg-checkboxes">
                <?php $inv_list = mysqli_query($conn, "SELECT * FROM faculty ORDER BY name"); while($iv=mysqli_fetch_assoc($inv_list)): ?>
                <label class="invg-check">
                    <input type="checkbox" name="invigilators[]" value="<?= $iv['id'] ?>">
                    <span><?= htmlspecialchars($iv['name']) ?> — <?= htmlspecialchars($iv['department']) ?></span>
                </label>
                <?php endwhile; ?>
            </div>
        </div>

        <button type="submit" class="modal-submit">
            <i class="fas fa-calendar-plus" style="margin-right:7px;"></i> Schedule Exam
        </button>
    </form>
</div>
</div>

<!-- Confirm Delete -->
<div class="modal-overlay" id="modalDelete">
<div class="modal confirm-modal">
    <div class="ci">🗑️</div>
    <h3>Delete Exam?</h3>
    <p>This exam, all seating arrangements and invigilator assignments will be permanently deleted.</p>
    <form method="POST">
        <input type="hidden" name="delete_id" id="deleteId">
        <div class="confirm-btns">
            <button type="button" class="btn-cancel-m" onclick="closeModal('modalDelete')">Cancel</button>
            <button type="submit" class="btn-del-confirm">Yes, Delete</button>
        </div>
    </form>
</div>
</div>

<!-- Confirm Clear All -->
<div class="modal-overlay" id="modalClearAll">
<div class="modal confirm-modal">
    <div class="ci">⚠️</div>
    <h3>Clear All Exams?</h3>
    <p>This will permanently delete ALL exams for <strong><?= htmlspecialchars(($_SESSION['active_course'] ?? 'Both') === 'Both' ? 'All Courses' : $_SESSION['active_course']) ?></strong>, including seating and marks.</p>
    <form method="POST">
        <input type="hidden" name="clear_all" value="1">
        <div class="confirm-btns">
            <button type="button" class="btn-cancel-m" onclick="closeModal('modalClearAll')">Cancel</button>
            <button type="submit" class="btn-del-confirm">Yes, Clear All</button>
        </div>
    </form>
</div>
</div>

<div class="glass-app-container">
    <?php
    ob_start();
    $relPath = "../";
    include '../includes/sidebar.php';
    echo ob_get_clean();
    ?>

    <main class="main-content">
        <div class="top-container">
            <div class="header-section">
                <div class="header-left">
                    <a href="<?= $isAdmin ? '../dashboard.php' : '../faculty/dashboard.php' ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1 style="display:flex; align-items:center;">
                            Exams
                            <?php if($isAdmin): ?>
                            <form action="/college_admin_system/set_course.php" method="POST" style="display:inline-flex; align-items:center; margin-left:12px; vertical-align:middle; margin-bottom:0;">
                                <input type="hidden" name="return_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                                <select name="course" onchange="this.form.submit()" style="appearance:none; -webkit-appearance:none; font-size:14px; padding:6px 32px 6px 16px; border-radius:12px; background: rgba(255,255,255,0.05) url('data:image/svg+xml;utf8,<svg fill=%22%23ffffff%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/></svg>') no-repeat right 8px center; border:1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.8); font-family:'Inter', sans-serif; font-weight:600; outline:none; cursor:pointer; backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); transition: 0.2s;">
                                    <?php $currCourse = $_SESSION['active_course'] ?? 'All'; ?>
                                    <option value="All" <?= $currCourse === 'All' || $currCourse === 'Both' ? 'selected' : '' ?>>All Courses</option>
                                    <option value="BCA" <?= $currCourse === 'BCA' ? 'selected' : '' ?>>BCA</option>
                                    <option value="BBA" <?= $currCourse === 'BBA' ? 'selected' : '' ?>>BBA</option>
                                    <option value="BCom" <?= $currCourse === 'BCom' ? 'selected' : '' ?>>BCom</option>
                                </select>
                            </form>
                            <?php elseif($isStudent): ?>
                                <span style="font-size:14px; color:rgba(255,255,255,0.4); margin-left:12px; background:rgba(255,255,255,0.05); padding:4px 12px; border-radius:20px; border:1px solid rgba(255,255,255,0.1);"><?= htmlspecialchars($_SESSION['student_course']) ?></span>
                            <?php endif; ?>
                        </h1>
                        <p><?= $upcoming ?> upcoming | <?= $total ?> total exams</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <?php if($isAdmin): ?>
                    <button class="btn btn-danger" onclick="openModal('modalClearAll')"><i class="fas fa-trash"></i> Clear All</button>
                    <button class="btn btn-primary" onclick="openModal('modalAdd')"><i class="fas fa-plus"></i> Schedule Exam</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mini-stats">
                <div class="mini-card"><div class="mini-card-label">Total Exams</div><div class="mini-card-val"><?= $total ?></div></div>
                <div class="mini-card"><div class="mini-card-label">Upcoming</div><div class="mini-card-val" style="color:#60a5fa"><?= $upcoming ?></div></div>
                <div class="mini-card"><div class="mini-card-label">Exam Halls</div><div class="mini-card-val"><?= $halls_count ?></div></div>
                <?php if(!$isStudent): ?>
                <div class="mini-card"><div class="mini-card-label"><?= $isAdmin ? 'Invigilators' : 'My Duties' ?></div><div class="mini-card-val" style="color:#10b981"><?= $invig ?></div></div>
                <?php endif; ?>
            </div>

            <div class="table-panel">
                <div class="table-header">
                    <span><i class="fas fa-calendar-alt"></i> Exam Schedule</span>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Hall</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php 
                        $today = date('Y-m-d');
                        while ($e = mysqli_fetch_assoc($exams)): 
                            $isDone = ($e['exam_date'] < $today);
                            $isToday = ($e['exam_date'] == $today);
                        ?>
                        <tr>
                            <td class="subject-cell">
                                <?= htmlspecialchars($e['subject']) ?><br>
                                <span class="course-badge" style="margin-top:6px;"><?= htmlspecialchars($e['course']) ?></span>
                            </td>
                            <td class="date-cell"><?= $e['exam_date'] ? date('d M Y', strtotime($e['exam_date'])) : '—' ?></td>
                            <td class="time-cell"><?= $e['start_time'] ? substr($e['start_time'],0,5).' – '.substr($e['end_time'],0,5) : '—' ?></td>
                            <td><span class="hall-badge"><?= htmlspecialchars($e['hall_name'] ?? '—') ?></span></td>
                            <td>
                                <?php if ($isDone): ?>
                                    <span class="status-badge status-completed"><i class="fas fa-check-circle"></i> Completed</span>
                                <?php elseif ($isToday): ?>
                                    <span class="status-badge status-today"><i class="fas fa-clock"></i> Today</span>
                                <?php else: ?>
                                    <span class="status-badge status-upcoming"><i class="fas fa-calendar"></i> Upcoming</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-cell">
                                    <a href="exam_hall.php?id=<?= $e['id'] ?>" class="btn-sm btn-view-sm"><i class="fas fa-eye"></i> View Hall</a>
                                    <?php if($isAdmin): ?>
                                    <button class="btn-sm btn-del-sm" onclick="confirmDel(<?= $e['id'] ?>)"><i class="fas fa-trash-can"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if (mysqli_num_rows($exams) == 0): ?>
                        <tr><td colspan="8" style="text-align:center;padding:60px 40px;color:rgba(255,255,255,0.5);">
                            <i class="fas fa-calendar-xmark" style="font-size:30px;display:block;margin-bottom:15px;opacity:0.3;"></i>
                            No exams found.
                        </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
document.querySelectorAll('.modal-overlay').forEach(el =>
    el.addEventListener('click', e => { if (e.target === el) el.classList.remove('show'); })
);
function confirmDel(id) { document.getElementById('deleteId').value = id; openModal('modalDelete'); }

function pickPreset(card) {
    document.querySelectorAll('.preset-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');

    document.getElementById('fSeats').value = card.dataset.seats;
    document.getElementById('fRows').value  = card.dataset.rows;
    document.getElementById('fCols').value  = card.dataset.cols;

    document.getElementById('layoutText').textContent =
        card.dataset.rows + ' rows × ' + card.dataset.cols + ' cols = ' + card.dataset.seats + ' total seats';
    document.getElementById('layoutPreview').classList.add('visible');
}

function toggleManualSubject(manual) {
    const dropdownField = document.getElementById('subjectDropdownField');
    const manualField   = document.getElementById('subjectManualField');
    const dropdown      = document.getElementById('subjectDropdown');
    const manualInput   = document.getElementById('subjectManualInput');
    const fUseManual    = document.getElementById('fUseManual');

    if (manual) {
        dropdownField.style.display = 'none';
        manualField.style.display   = 'block';
        dropdown.removeAttribute('required');
        fUseManual.value = '1';
        manualInput.focus();
    } else {
        dropdownField.style.display = 'block';
        manualField.style.display   = 'none';
        fUseManual.value = '0';
        manualInput.value = '';
        document.getElementById('fManualName').value = '';
    }
}

document.getElementById('scheduleForm').addEventListener('submit', function(e) {
    const useManual  = document.getElementById('fUseManual').value === '1';
    const manualVal  = document.getElementById('subjectManualInput').value.trim();
    const dropdown   = document.getElementById('subjectDropdown');

    // Validate manual subject
    if (useManual) {
        if (!manualVal) {
            e.preventDefault();
            const inp = document.getElementById('subjectManualInput');
            inp.style.borderColor = '#ef4444';
            inp.focus();
            setTimeout(() => { inp.style.borderColor = ''; }, 1500);
            return;
        }
        document.getElementById('fManualName').value = manualVal;
        // clear dropdown so no subject_id is sent
        dropdown.value = '';
    } else {
        // dropdown mode – validate a subject is chosen
        if (!dropdown.value) {
            e.preventDefault();
            dropdown.style.borderColor = '#ef4444';
            setTimeout(() => { dropdown.style.borderColor = ''; }, 1500);
            return;
        }
    }

    // Validate seat preset
    if (!document.getElementById('fSeats').value) {
        e.preventDefault();
        const grid = document.getElementById('seatPresets');
        grid.classList.add('shake');
        grid.style.outline = '2px solid #ef4444';
        grid.style.borderRadius = '12px';
        setTimeout(() => { grid.classList.remove('shake'); grid.style.outline = ''; }, 600);
    }
});
</script>
</body>
</html>




