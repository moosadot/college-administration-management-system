<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
include '../db.php';

// ── Mark bulk attendance ──
if (isset($_POST['submit_bulk'])) {
    $date      = mysqli_real_escape_string($conn, $_POST['date']);
    $statuses  = $_POST['status'] ?? []; // student_id => status

    foreach ($statuses as $sid => $st) {
        $sid_safe = mysqli_real_escape_string($conn, $sid);
        $st_safe  = mysqli_real_escape_string($conn, $st);
        mysqli_query($conn, "INSERT INTO attendance (student_id, status, date) 
                             VALUES ('$sid_safe', '$st_safe', '$date')
                             ON DUPLICATE KEY UPDATE status = '$st_safe'");
    }
    header("Location: attendance.php?date=$date&toast=marked");
    exit;
}

// ── Delete single record ──
if (isset($_POST['delete_id'])) {
    $del = (int)$_POST['delete_id'];
    mysqli_query($conn, "DELETE FROM attendance WHERE id=$del");
    header("Location: attendance.php?toast=deleted");
    exit;
}

// ── Clear all attendance ──
if (isset($_POST['clear_all'])) {
    mysqli_query($conn, "DELETE FROM attendance");
    header("Location: attendance.php?toast=cleared");
    exit;
}

$attCond = ''; 
$stuCond = '';
$joinCond = '';
$whereAnd = 'WHERE';
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $attCond = "WHERE s.course = '$sc_safe'";
    $stuCond = "WHERE course = '$sc_safe'";
    $joinCond = "JOIN students s ON attendance.student_id = s.student_id WHERE s.course = '$sc_safe'";
    $whereAnd = 'AND';
}

// ── Export to Excel ──
if (isset($_GET['export'])) {
    $exp = mysqli_query($conn, "
        SELECT a.id, s.student_id, s.name, s.course, a.status, a.date
        FROM attendance a
        JOIN students s ON a.student_id = s.student_id
        $attCond
        ORDER BY a.id DESC
    ");
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="attendance_' . date('Y-m-d') . '.xls"');
    echo "<table border='1'>";
    echo "<tr><th>#</th><th>Student ID</th><th>Name</th><th>Course</th><th>Status</th><th>Date</th></tr>";
    while ($r = mysqli_fetch_assoc($exp)) {
        echo "<tr>
            <td>{$r['id']}</td>
            <td>{$r['student_id']}</td>
            <td>{$r['name']}</td>
            <td>{$r['course']}</td>
            <td>{$r['status']}</td>
            <td>{$r['date']}</td>
        </tr>";
    }
    echo "</table>";
    exit;
}

// Selected Date for bulk marking
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$isSunday     = date('N', strtotime($selectedDate)) == 7;

// Stats for SELECTED DATE
$total_on_date   = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM students $stuCond"));
$present_on_date = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM attendance a JOIN students s ON a.student_id = s.student_id $attCond " . ($attCond ? "AND" : "WHERE") . " a.date='$selectedDate' AND a.status='Present'"))['t'];
$absent_on_date  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM attendance a JOIN students s ON a.student_id = s.student_id $attCond " . ($attCond ? "AND" : "WHERE") . " a.date='$selectedDate' AND a.status='Absent'"))['t'];

// Overall Records for recent view
$records  = mysqli_query($conn, "SELECT a.*, s.name, s.course, s.profile_image FROM attendance a JOIN students s ON a.student_id = s.student_id $attCond ORDER BY a.date DESC, a.id DESC LIMIT 50");

// Current attendance for bulk marking on selected date
$existingAtt = [];
$eRes = mysqli_query($conn, "SELECT student_id, status FROM attendance WHERE date='$selectedDate'");
while($e = mysqli_fetch_assoc($eRes)) { $existingAtt[$e['student_id']] = $e['status']; }

// Fetch the students list for bulk marking
$students = mysqli_query($conn, "SELECT * FROM students $stuCond ORDER BY name ASC");
mysqli_data_seek($students, 0);

$toast = $_GET['toast'] ?? '';
$toastMap = [
    'marked'  => ['✅ Attendance marked successfully!', 'green'],
    'deleted' => ['🗑️ Record deleted.',                 'red'],
    'cleared' => ['🗑️ All attendance records cleared.', 'red'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance – Nova Crest University</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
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

        .topbar-right { display:flex; align-items:center; gap:10px; }

        .btn-view { padding:10px 18px; border-radius:14px; background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.15); font-size:14px; font-weight:600; text-decoration:none; transition:all 0.3s; cursor:pointer; }
        .btn-view:hover { background:rgba(255,255,255,0.15); transform:translateY(-1px); }
        .btn-danger { background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.2); padding:10px 18px; border-radius:14px; font-size:14px; font-weight:600; text-decoration:none; transition:all 0.3s; cursor:pointer;}
        .btn-danger:hover { background:rgba(239,68,68,0.2); }

        /* Tabs Nav */
        .tab-group { display:flex; gap:12px; margin-bottom:32px; background:rgba(255,255,255,0.02); padding:6px; border-radius:20px; border:1px solid rgba(255,255,255,0.1); backdrop-filter:blur(20px); width: max-content; }
        .tab-btn { flex: 1; text-align: center; color:rgba(255,255,255,0.5); text-decoration:none; font-size:14px; font-weight:600; padding:12px 24px; border-radius:14px; transition:0.3s; border:1px solid transparent; }
        .tab-btn:hover { color:#fff; }
        .tab-btn.active { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.1); box-shadow:inset 0 0 10px rgba(255,255,255,0.02); }

        /* Calendar Styling */
        .calendar-wrap { position:relative; width: 220px; }
        .calendar-input { width:100%; padding:10px 16px 10px 40px; border-radius:14px; border:1px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.05); color:#fff; font-family:'Inter',sans-serif; font-size:14px; outline:none; transition: all 0.2s; cursor:pointer;}
        .calendar-input:hover { border-color: rgba(255,255,255,0.3); background:rgba(255,255,255,0.1); }
        .calendar-wrap i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:rgba(255,255,255,0.5); font-size:14px; pointer-events:none; }

        /* Flatpickr Monochrome Glassmorphism Theme */
        .flatpickr-calendar { background: rgba(13,15,18,0.95) !important; backdrop-filter: blur(20px) !important; -webkit-backdrop-filter: blur(20px) !important; border: 1px solid rgba(255,255,255,0.1) !important; box-shadow: 0 15px 50px rgba(0,0,0,0.5) !important; border-radius: 16px !important; color: #fff !important; font-family: 'Inter', sans-serif !important; }
        .flatpickr-day.selected, .flatpickr-day.selected:hover { background: rgba(255,255,255,0.2) !important; border-color: transparent !important; color: #fff !important; font-weight: 600 !important; }
        .flatpickr-day:hover { background: rgba(255,255,255,0.1) !important; color: #fff !important; }
        .flatpickr-month { color: #fff !important; fill: #fff !important; height: 40px !important; }
        .flatpickr-prev-month, .flatpickr-next-month { color: rgba(255,255,255,0.5) !important; fill: rgba(255,255,255,0.5) !important; }
        .flatpickr-prev-month:hover, .flatpickr-next-month:hover { color: #fff !important; }
        .flatpickr-weekday { color: rgba(255,255,255,0.5) !important; font-weight: 600 !important; }
        .flatpickr-day { color: rgba(255,255,255,0.8) !important; border-radius: 8px !important; }
        .flatpickr-day.today { border-color: rgba(255,255,255,0.2) !important; }
        .flatpickr-current-month .flatpickr-monthDropdown-months { background: rgba(255,255,255,0.05) !important; color: #fff !important; border-radius: 6px !important; padding: 4px !important; font-size: 14px !important; border: none !important; }
        .flatpickr-current-month input.cur-year { color: #fff !important; font-size: 14px !important; }
        .flatpickr-monthDropdown-months option { background: #1e222b !important; color: #fff !important; padding: 10px !important; }
        .flatpickr-calendar.arrowTop:before, .flatpickr-calendar.arrowTop:after { border-bottom-color: rgba(13,15,18,0.95) !important; }

        /* Panel */
        .table-panel { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 24px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); overflow: hidden; position: relative;}
        .table-header { padding: 24px 32px; display:flex; align-items:center; justify-content:space-between; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .table-header span { font-size:18px; font-weight:700; color:#fff; display:flex; align-items:center; gap:10px; }

        .search-box { display:flex; align-items:center; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.1); padding:10px 16px; border-radius:14px; transition:all 0.2s;}
        .search-box:focus-within { background:rgba(255,255,255,0.06); border-color:rgba(255,255,255,0.2); }
        .search-box i { color:rgba(255,255,255,0.4); margin-right:12px; font-size:14px;}
        .search-box input { background:transparent; border:none; color:#fff; font-family:'Inter'; font-size:14px; outline:none; width:220px; }
        .search-box input::placeholder { color:rgba(255,255,255,0.3); }

        table { width:100%; border-collapse:collapse; }
        th, td { padding:16px 32px; text-align:left; border-bottom:1px solid rgba(255,255,255,0.05); }
        th { font-size:11px; font-weight:600; text-transform:uppercase; color:rgba(255,255,255,0.5); letter-spacing:1px; background:rgba(255,255,255,0.01);}
        td { font-size:14px; color:rgba(255,255,255,0.9); }
        tbody tr { transition:all 0.2s; }
        tbody tr:hover { background:rgba(255,255,255,0.02); }

        .student-cell { display:flex; align-items:center; gap:16px; }
        .avatar-wrap { position:relative; width:40px; height:40px; flex-shrink:0; }
        .avatar-img { width:100%; height:100%; border-radius:12px; object-fit:cover; border:1px solid rgba(255,255,255,0.1); }
        .student-name { font-weight:600; color:#fff; font-size:14px; margin-bottom:2px;}
        .student-id { font-size:12px; color:rgba(255,255,255,0.5); font-weight:500;}

        /* Radio Styling (Monochrome with subtle tints) */
        .att-radio { display: flex; gap: 10px; }
        .att-radio label { position: relative; cursor: pointer; padding: 8px 16px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.03); font-size: 13px; font-weight: 600; color: rgba(255,255,255,0.6); transition: all 0.2s; display: flex; align-items: center; gap: 8px; }
        .att-radio input { display: none; }
        .att-radio label:hover { background: rgba(255,255,255,0.08); color:#fff; }
        /* Checked state subtle tints */
        .att-radio input[value="Present"]:checked + label { background: rgba(16,185,129,0.1); color: #10b981; border-color: rgba(16,185,129,0.3); }
        .att-radio input[value="Absent"]:checked + label { background: rgba(239,68,68,0.1); color: #ef4444; border-color: rgba(239,68,68,0.3); }

        .status-badge { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; }
        .status-present { background:rgba(16,185,129,0.1); color:#10b981; border:1px solid rgba(16,185,129,0.2); }
        .status-absent { background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.2); }

        .save-bar { position: sticky; bottom: 0; background: rgba(13,15,18,0.85); backdrop-filter: blur(20px); padding: 20px 32px; border-top: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: flex-end; align-items: center; gap: 15px; z-index: 100;}
        .mark-present-all { background: transparent; border: 1px solid rgba(255,255,255,0.15); color: #fff; padding: 12px 20px; border-radius: 14px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s; font-family:'Inter'; }
        .mark-present-all:hover { background: rgba(255,255,255,0.05); }
        .btn-save-bulk { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.2); padding: 12px 24px; border-radius: 14px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s; font-family:'Inter'; }
        .btn-save-bulk:hover { background: rgba(255,255,255,0.15); transform: translateY(-1px); }

        /* Holiday Card */
        .holiday-card { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 40px; background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.2); border-radius: 24px; margin: 20px 0; text-align: center; }
        .holiday-card i { font-size: 48px; color: rgba(255,255,255,0.4); margin-bottom: 20px; }
        .holiday-card h3 { font-size: 24px; font-weight: 700; color: #fff; margin-bottom: 8px; }
        .holiday-card p { color: rgba(255,255,255,0.5); font-size: 14px; }

        /* Modals */
        .modal-overlay { display:none; position:fixed; inset:0; z-index:1000; background:rgba(13,15,18,0.8); backdrop-filter:blur(15px); align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.show { display:flex; }
        .modal-content { background:rgba(255,255,255,0.02); backdrop-filter:blur(40px) saturate(120%); border:1px solid rgba(255,255,255,0.1); width: 100%; max-width: 400px; padding: 32px; border-radius:24px; position:relative; text-align:center; box-shadow:0 25px 50px rgba(0,0,0,0.5); animation: modalIn 0.3s cubic-bezier(0.2,1,0.3,1); border-top:1px solid rgba(255,255,255,0.25); border-left:1px solid rgba(255,255,255,0.15);}
        @keyframes modalIn { from { opacity:0; transform:scale(0.96) translateY(20px); } to { opacity:1; transform:scale(1) translateY(0); } }
        .modal-icon { font-size: 48px; margin-bottom: 16px; color:rgba(255,255,255,0.8); }
        .modal-content h3 { font-size: 20px; font-weight: 700; color: #fff; margin-bottom: 10px; }
        .modal-content p { font-size: 14px; color: rgba(255,255,255,0.6); margin-bottom: 24px; line-height: 1.5; }
        .modal-btns { display: flex; gap: 12px; justify-content: center; }
        .m-btn { padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 600; cursor: pointer; font-family: 'Inter'; border: none; transition: 0.2s; }
        .m-btn-cancel { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); }
        .m-btn-cancel:hover { background: rgba(255,255,255,0.1); }
        .m-btn-danger { background: rgba(239,68,68,0.15); color: #ef4444; border: 1px solid rgba(239,68,68,0.3); }
        .m-btn-danger:hover { background: rgba(239,68,68,0.25); }

        /* Toast */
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

<!-- Confirm Delete Single -->
<div class="modal-overlay" id="modalDelete">
    <div class="modal-content">
        <div class="modal-icon"><i class="fas fa-trash-alt"></i></div>
        <h3>Delete Record?</h3>
        <p>This attendance record will be permanently deleted.</p>
        <form method="POST" id="deleteForm">
            <input type="hidden" name="delete_id" id="deleteIdInput">
            <div class="modal-btns">
                <button type="button" class="m-btn m-btn-cancel" onclick="closeModal('modalDelete')">Cancel</button>
                <button type="submit" class="m-btn m-btn-danger">Yes, Delete</button>
            </div>
        </form>
    </div>
</div>

<!-- Confirm Clear All -->
<div class="modal-overlay" id="modalClear">
    <div class="modal-content">
        <div class="modal-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <h3>Clear All Records?</h3>
        <p>This will permanently delete all attendance records. This cannot be undone.</p>
        <form method="POST">
            <input type="hidden" name="clear_all" value="1">
            <div class="modal-btns">
                <button type="button" class="m-btn m-btn-cancel" onclick="closeModal('modalClear')">Cancel</button>
                <button type="submit" class="m-btn m-btn-danger">Yes, Clear All</button>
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
                <div class="header-info">
                    <h1 style="display:flex; align-items:center;">
                        <a href="<?= $isAdmin ? '../dashboard.php' : '../faculty/dashboard.php' ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                        Attendance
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
                    <p style="margin-left:52px;">Mark or update attendance for all students</p>
                </div>
                <div class="topbar-right">
                    <div class="calendar-wrap">
                        <i class="fas fa-calendar-day"></i>
                        <input type="text" id="mainCalendar" class="calendar-input" value="<?= $selectedDate ?>" readonly>
                    </div>
                    <a href="?export=1" class="btn-view"><i class="fas fa-file-excel" style="margin-right:8px; color:rgba(255,255,255,0.5);"></i> Export</a>
                    <?php if($isAdmin): ?>
                    <button class="btn-danger" onclick="openModal('modalClear')"><i class="fas fa-trash"></i> Clear All</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-group">
                <a href="attendance.php" class="tab-btn active">Daily Roll Call</a>
                <a href="attendance_matrix.php" class="tab-btn">Monthly Matrix View</a>
            </div>

            <?php if($isSunday): ?>
                <div class="holiday-card">
                    <i class="fas fa-umbrella-beach"></i>
                    <h3>Weekly Holiday</h3>
                    <p>Attendance cannot be marked on Sundays. Enjoy your weekend!</p>
                </div>
            <?php else: ?>
            <form method="POST" id="bulkForm">
                <input type="hidden" name="date" value="<?= $selectedDate ?>">
                <div class="table-panel" id="tablePanel">
                    <div class="table-header">
                        <span><i class="fas fa-users-viewfinder" style="color:rgba(255,255,255,0.5);"></i> Student Roll Call — <?= date('d M Y', strtotime($selectedDate)) ?></span>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Search students...">
                        </div>
                    </div>
                    <table id="attendanceTable">
                        <thead>
                            <tr><th>Student</th><th>Status</th><th>Last Action</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($students, 0);
                            while ($s = mysqli_fetch_assoc($students)): 
                                $sid = $s['student_id'];
                                $currentStat = $existingAtt[$sid] ?? '';
                                $s_img = !empty($s['profile_image']) ? '../uploads/students/' . htmlspecialchars($s['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($s['name']).'&background=random&color=fff&size=64';
                            ?>
                            <tr>
                                <td>
                                    <div class="student-cell">
                                        <div class="avatar-wrap"><img src="<?= $s_img ?>" class="avatar-img"></div>
                                        <div>
                                            <div class="student-name"><?= htmlspecialchars($s['name']) ?></div>
                                            <div class="student-id"><?= htmlspecialchars($sid) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="att-radio">
                                        <input type="radio" name="status[<?= $sid ?>]" id="p_<?= $sid ?>" value="Present" <?= $currentStat === 'Present' ? 'checked' : '' ?> required>
                                        <label for="p_<?= $sid ?>"><i class="fas fa-check-circle"></i> Present</label>

                                        <input type="radio" name="status[<?= $sid ?>]" id="a_<?= $sid ?>" value="Absent" <?= $currentStat === 'Absent' ? 'checked' : '' ?> required>
                                        <label for="a_<?= $sid ?>"><i class="fas fa-times-circle"></i> Absent</label>
                                    </div>
                                </td>
                                <td>
                                    <?php if($currentStat): ?>
                                        <span class="status-badge <?= $currentStat==='Present'?'status-present':'status-absent' ?>">
                                            <i class="fas <?= $currentStat==='Present'?'fa-circle-check':'fa-circle-xmark' ?>"></i>
                                            <?= $currentStat ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="font-size:11px; color:rgba(255,255,255,0.5);">Not marked yet</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <div class="save-bar">
                        <button type="button" class="mark-present-all" onclick="markAllPresent()">
                            <i class="fas fa-check-double" style="margin-right:6px; color:rgba(255,255,255,0.5);"></i> Mark All Present
                        </button>
                        <button type="submit" name="submit_bulk" class="btn-save-bulk">
                            <i class="fas fa-cloud-arrow-up" style="margin-right:6px;"></i> Save Attendance
                        </button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
// Flatpickr Initialization
flatpickr("#mainCalendar", {
    dateFormat: "Y-m-d",
    maxDate: "today",
    monthSelectorType: "dropdown", 
    onChange: function(selectedDates, dateStr) {
        window.location.href = `attendance.php?date=${dateStr}`;
    }
});

// Search functionality
document.getElementById('searchInput')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#attendanceTable tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
});

// Mark All Present
function markAllPresent() {
    document.querySelectorAll('.att-radio input[value="Present"]').forEach(radio => {
        radio.checked = true;
    });
}

// Modal Logic
function openModal(id)  { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }

document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.classList.remove('show'); });
});
</script>
</body>
</html>



