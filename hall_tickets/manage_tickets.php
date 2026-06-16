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
$studentId = $_SESSION['student_id'] ?? '';
$studentCourse = $_SESSION['student_course'] ?? '';

include '../db.php';

// Handle Generate Ticket
if (isset($_POST['generate_ticket'])) {
    $student_id = (int)$_POST['student_id'];
    $ticket_number = 'HT-' . date('Y') . '-' . sprintf('%04d', $student_id) . '-' . rand(100, 999);
    
    // Check if already generating
    $chk = mysqli_query($conn, "SELECT id FROM hall_tickets WHERE student_id = $student_id");
    if (mysqli_num_rows($chk) == 0) {
        // Calculate status dynamically
        $fees_res = mysqli_query($conn, "SELECT SUM(amount) as pending_amt FROM student_fees WHERE student_id = $student_id AND status = 'Pending'");
        $pending_fees = mysqli_fetch_assoc($fees_res)['pending_amt'] ?? 0;
        
        $disc_res = mysqli_query($conn, "SELECT id FROM disciplinary_actions WHERE student_id = $student_id AND status = 'Active'");
        $has_disc = mysqli_num_rows($disc_res) > 0;
        
        $status = 'Eligible';
        if ($pending_fees > 0 || $has_disc) {
            $status = 'Hold';
        } else {
            // Check attendance
            $att_q = mysqli_query($conn, "SELECT COUNT(*) as total, SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) as present FROM attendance WHERE student_id = $student_id");
            $att_data = mysqli_fetch_assoc($att_q);
            $total_days = $att_data['total'] ?? 0;
            $present_days = $att_data['present'] ?? 0;
            $percent = ($total_days > 0) ? ($present_days / $total_days) * 100 : 0;
            if ($percent < 75 && $total_days > 0) $status = 'Hold';
        }
        
        mysqli_query($conn, "INSERT INTO hall_tickets (student_id, status, ticket_number, generated_at) VALUES ($student_id, '$status', '$ticket_number', NOW())");
    }
    header("Location: manage_tickets.php");
    exit;
}

// Handle Auto Generate All
if (isset($_POST['generate_all'])) {
    $cond = "";
    if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
        $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
        $cond = "WHERE course = '$sc_safe'";
    }
    $students = mysqli_query($conn, "SELECT id FROM students $cond");
    while($st = mysqli_fetch_assoc($students)) {
        $sid = $st['id'];
        $chk = mysqli_query($conn, "SELECT id FROM hall_tickets WHERE student_id = $sid");
        if (mysqli_num_rows($chk) == 0) {
            $fees_res = mysqli_query($conn, "SELECT SUM(amount) as pending_amt FROM student_fees WHERE student_id = $sid AND status = 'Pending'");
            $pending_fees = mysqli_fetch_assoc($fees_res)['pending_amt'] ?? 0;
            
            $disc_res = mysqli_query($conn, "SELECT id FROM disciplinary_actions WHERE student_id = $sid AND status = 'Active'");
            $has_disc = mysqli_num_rows($disc_res) > 0;
            
            $status = 'Eligible';
            if ($pending_fees > 0 || $has_disc) {
                $status = 'Hold';
            } else {
                // Check attendance
                $att_q = mysqli_query($conn, "SELECT COUNT(*) as total, SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) as present FROM attendance WHERE student_id = $sid");
                $att_data = mysqli_fetch_assoc($att_q);
                $total_days = $att_data['total'] ?? 0;
                $present_days = $att_data['present'] ?? 0;
                $percent = ($total_days > 0) ? ($present_days / $total_days) * 100 : 0;
                if ($percent < 75 && $total_days > 0) $status = 'Hold';
            }
            
            $ticket_number = 'HT-' . date('Y') . '-' . sprintf('%04d', $sid) . '-' . rand(100, 999);
            
            mysqli_query($conn, "INSERT INTO hall_tickets (student_id, status, ticket_number, generated_at) VALUES ($sid, '$status', '$ticket_number', NOW())");
        }
    }
    header("Location: manage_tickets.php");
    exit;
}

// Handle Status Change (Hold <-> Eligible)
if (isset($_POST['change_status'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);
    mysqli_query($conn, "UPDATE hall_tickets SET status = '$new_status' WHERE id = $ticket_id");
    header("Location: manage_tickets.php");
    exit;
}

// Handle Export Excel/CSV
if (isset($_POST['export_excel'])) {
    $cond = "";
    if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
        $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
        $cond = "WHERE s.course = '$sc_safe'";
    }
    
    $query = "
        SELECT s.student_id as roll_no, s.name, s.email, 
               ht.status as ticket_status
        FROM students s
        LEFT JOIN hall_tickets ht ON s.id = ht.student_id
        $cond
        ORDER BY s.student_id ASC
    ";
    $res = mysqli_query($conn, $query);
    
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename=Hall_Tickets_Eligibility.xls');
    
    echo '<table border="1" cellpadding="8" style="border-collapse:collapse; font-family: sans-serif; font-size: 14px;">';
    echo '<tr style="background-color:#1f1f23; color:#ffffff; text-align:left;">';
    echo '<th style="width:120px;">Roll No</th>';
    echo '<th style="width:250px;">Name</th>';
    echo '<th style="width:300px;">Email Address</th>';
    echo '<th style="width:160px;">Eligibility Status</th>';
    echo '</tr>';
    
    while($row = mysqli_fetch_assoc($res)) {
        $status = $row['ticket_status'] ? $row['ticket_status'] : 'Not Generated';
        $bg = ($status == 'Sent' || $status == 'Eligible') ? '#e6ffe6' : ($status == 'Hold' ? '#fff0e6' : '#f0f0f0');
        
        echo "<tr style='background-color:$bg;'>";
        echo "<td>" . htmlspecialchars($row['roll_no']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($status) . "</strong></td>";
        echo "</tr>";
    }
    echo '</table>';
    exit;
}

// Handle Send Email
if (isset($_POST['send_email'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $q = mysqli_query($conn, "SELECT ht.*, s.email, s.name FROM hall_tickets ht JOIN students s ON ht.student_id = s.id WHERE ht.id = $ticket_id");
    if ($t = mysqli_fetch_assoc($q)) {
        if ($t['status'] == 'Eligible' || $t['status'] == 'Sent') {
            $to = $t['email'];
            $subject = "Your Hall Ticket is Ready";
            $message = "Dear " . $t['name'] . ",\n\nYour hall ticket (" . $t['ticket_number'] . ") has been generated. Please collect it from the portal.\n\nRegards,\nNova Crest";
            $headers = "From: noreply@novacrest.edu";
            
            @mail($to, $subject, $message, $headers);
            
            mysqli_query($conn, "UPDATE hall_tickets SET status = 'Sent', sent_at = NOW() WHERE id = $ticket_id");
        }
    }
    header("Location: manage_tickets.php");
    exit;
}

// Handle Send All Eligible
if (isset($_POST['send_all'])) {
    $cond = "";
    if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
        $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
        $cond = "AND s.course = '$sc_safe'";
    }

    $q = mysqli_query($conn, "SELECT ht.*, s.email, s.name FROM hall_tickets ht JOIN students s ON ht.student_id = s.id WHERE ht.status = 'Eligible' $cond");
    while ($t = mysqli_fetch_assoc($q)) {
        $to = $t['email'];
        $subject = "Your Hall Ticket is Ready";
        $message = "Dear " . $t['name'] . ",\n\nYour hall ticket (" . $t['ticket_number'] . ") has been generated. Please print it from the portal.\n\nRegards,\nNova Crest";
        $headers = "From: noreply@novacrest.edu";
        
        @mail($to, $subject, $message, $headers);
        
        $ticket_id = $t['id'];
        mysqli_query($conn, "UPDATE hall_tickets SET status = 'Sent', sent_at = NOW() WHERE id = $ticket_id");
    }
    header("Location: manage_tickets.php");
    exit;
}

// Build condition for role-based access
$cond_sql = "WHERE 1=1";
if ($isStudent) {
    $cond_sql .= " AND s.id = '$studentId'";
} elseif (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $cond_sql .= " AND s.course = '$sc_safe'";
}

// Fetch all relevant students with their hall ticket details
$query = "
    SELECT s.id as student_id, s.student_id as roll_no, s.name, s.email, s.profile_image, s.course, 
           (SELECT SUM(amount) FROM student_fees WHERE student_id = s.id AND status = 'Pending') as pending_fees,
           (SELECT COUNT(*) FROM disciplinary_actions WHERE student_id = s.id AND status = 'Active') as has_disc,
           (SELECT COUNT(*) FROM attendance WHERE student_id = s.id AND status = 'Present') as present_days,
           (SELECT COUNT(*) FROM attendance WHERE student_id = s.id) as total_days,
           ht.id as ticket_id, ht.status as ticket_status, ht.ticket_number, ht.generated_at
    FROM students s
    LEFT JOIN hall_tickets ht ON s.id = ht.student_id
    $cond_sql
    ORDER BY s.id DESC
";
$result = mysqli_query($conn, $query);

// Stats
$total = mysqli_num_rows($result);
$eligible = 0; $hold = 0; $sent = 0;
$students_data = [];
while($r = mysqli_fetch_assoc($result)){
    if($r['ticket_status'] == 'Eligible') $eligible++;
    if($r['ticket_status'] == 'Hold') $hold++;
    if($r['ticket_status'] == 'Sent') $sent++;
    $students_data[] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hall Tickets – Nova Crest University</title>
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
        .liquid-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0d0f12; z-index: 0; overflow: hidden; }
        .liquid-blob { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.7; animation: liquidFlow 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1); }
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
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; scrollbar-gutter: stable; overflow-x: hidden; min-height: 0; }
        .main-content::-webkit-scrollbar { display: none; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }
        .header-actions { display: flex; align-items: center; gap: 12px; }

        .btn { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; border-radius:20px; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.02); color:rgba(255,255,255,0.8); font-family: 'Inter', sans-serif;}
        .btn:hover { background:rgba(255,255,255,0.08); color:#fff; }
        .btn-purple { background:rgba(129, 140, 248, 0.2); border-color:rgba(129, 140, 248, 0.4); color:#fff; }
        .btn-purple:hover { background:rgba(129, 140, 248, 0.3); transform:translateY(-2px); box-shadow:0 4px 15px rgba(129, 140, 248, 0.2); }
        .btn-green { background:rgba(16, 185, 129, 0.2); border-color:rgba(16, 185, 129, 0.4); color:#fff; }
        .btn-green:hover { background:rgba(16, 185, 129, 0.3); transform:translateY(-2px); box-shadow:0 4px 15px rgba(16, 185, 129, 0.2); }
        .btn-blue { background:rgba(96, 165, 250, 0.2); border-color:rgba(96, 165, 250, 0.4); color:#fff; }
        .btn-blue:hover { background:rgba(96, 165, 250, 0.3); transform:translateY(-2px); box-shadow:0 4px 15px rgba(96, 165, 250, 0.2); }
        
        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Mini Stats */
        .metrics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 24px; }
        .metric-card { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 20px; padding: 20px 24px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2), inset 0 0 20px rgba(255,255,255,0.02); display: flex; flex-direction: column; transition: transform 0.3s; }
        .metric-card:hover { transform: translateY(-5px); }
        .metric-card p { font-size: 12px; color: rgba(255,255,255,0.6); margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .metric-card h2 { font-size: 28px; font-weight: 700; color: #fff; line-height: 1; }

        /* Search & Actions */
        .search-wrap { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
        .search-box { width: 300px; position: relative; }
        .search-box i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.4); font-size: 14px; pointer-events: none; }
        .search-box input { width: 100%; padding: 12px 16px 12px 42px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.03); backdrop-filter: blur(20px); color: var(--text-main); font-family: 'Inter', sans-serif; font-size: 14px; outline: none; transition: border-color 0.2s, background 0.2s; }
        .search-box input::placeholder { color: rgba(255,255,255,0.4); }
        .search-box input:focus { border-color: rgba(129, 140, 248, 0.5); background: rgba(255,255,255,0.06); }

        /* Table */
        .table-panel { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 20px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); overflow-y: auto; overflow-x: auto; flex: 1; min-height: 0; }
        .table-panel::-webkit-scrollbar { display: none; }
        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: rgba(255,255,255,0.5); padding: 16px 20px; text-align: left; background: rgba(255,255,255,0.02); border-bottom: 1px solid rgba(255,255,255,0.05); }
        tbody tr { transition: background 0.2s; border-bottom: 1px solid rgba(255,255,255,0.05); }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: rgba(255,255,255,0.04); }
        tbody td { padding: 16px 20px; font-size: 14px; color: rgba(255,255,255,0.9); vertical-align: middle; }
        
        .student-cell { display: flex; align-items: center; gap: 14px; }
        .avatar-wrap { position: relative; display: inline-block; flex-shrink: 0; }
        .avatar-img { width: 40px; height: 40px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.1); object-fit: cover; }
        .student-name { font-weight: 600; color: #fff; }

        .badge { padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600; width:max-content; display:inline-flex; align-items:center; gap:4px; text-transform:uppercase; letter-spacing:1px;}
        .badge.eligible { background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3); }
        .badge.hold { background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3); }
        .badge.sent { background:rgba(96,165,250,0.15); color:#60a5fa; border:1px solid rgba(96,165,250,0.3); }
        .badge.none { background:rgba(255,255,255,0.05); color:rgba(255,255,255,0.5); border:1px solid rgba(255,255,255,0.1); }
        
        /* Enhanced Alert Icons */
        .conditions-cell { display:flex; align-items:center; gap:12px; }
        .alert-wrap { 
            width:32px; height:32px; border-radius:10px; 
            display:flex; align-items:center; justify-content:center;
            cursor:pointer; transition:all 0.3s; position:relative;
        }
        .alert-wrap:hover { transform:translateY(-3px) scale(1.05); }
        .alert-fees { background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.3); color:#ef4444; }
        .alert-fees:hover { background:rgba(239,68,68,0.25); box-shadow:0 0 15px rgba(239,68,68,0.3); }
        
        .alert-disc { background:rgba(249,115,22,0.15); border:1px solid rgba(249,115,22,0.3); color:#f97316; }
        .alert-disc:hover { background:rgba(249,115,22,0.25); box-shadow:0 0 15px rgba(249,115,22,0.3); }

        .alert-att { background:rgba(129,140,248,0.15); border:1px solid rgba(129,140,248,0.3); color:#818cf8; }
        .alert-att:hover { background:rgba(129,140,248,0.25); box-shadow:0 0 15px rgba(129,140,248,0.3); }

        .alert-icon { font-size:14px; opacity:0.9; }
        
        /* Tooltip Style */
        .tooltip-container { position:relative; display:inline-block; }
        .tooltip-text {
            visibility:hidden; width:max-content; background:rgba(0,0,0,0.8); backdrop-filter:blur(12px);
            color:#fff; text-align:center; border-radius:8px; padding:6px 12px; position:absolute; z-index:100;
            bottom:140%; left:50%; transform:translateX(-50%); opacity:0; transition:all 0.3s;
            font-size:11px; font-weight:600; border:1px solid rgba(255,255,255,0.1); pointer-events:none;
            white-space:nowrap;
        }
        .tooltip-container:hover .tooltip-text { visibility:visible; opacity:1; transform:translate(-50%, -5px); }

        .action-btns { display:flex; gap:8px; justify-content:flex-end;}
        .btn-icon { width:34px; height:34px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; border:none; cursor:pointer; font-size:14px; transition:all 0.2s; text-decoration:none; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:rgba(255,255,255,0.7); }
        .btn-icon:hover { transform:translateY(-2px); }
        
        .btn-gen:hover { background:rgba(129,140,248,0.2); color:#818cf8; border-color:rgba(129,140,248,0.3); }
        .btn-mail:hover { background:rgba(96,165,250,0.2); color:#60a5fa; border-color:rgba(96,165,250,0.3); }
        .btn-view:hover { background:rgba(16,185,129,0.2); color:#10b981; border-color:rgba(16,185,129,0.3); }
        .btn-hold:hover { background:rgba(245,158,11,0.2); color:#f59e0b; border-color:rgba(245,158,11,0.3); }
        
        .modal-overlay { display:none; position:fixed; inset:0; z-index:1000; background:rgba(0,0,0,0.85); backdrop-filter:blur(8px); align-items:center; justify-content:center; }
        .modal-overlay.show { display:flex; }
        .modal { background:transparent; border:none; box-shadow:none; width: 100%; max-width: 1000px; height: 95vh; animation:fadeUp 0.3s forwards; position:relative; display: flex; flex-direction: column; }
        @keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

    </style>
</head>
<body>
    <div class="liquid-bg">
        <div class="liquid-blob blob-1"></div>
        <div class="liquid-blob blob-2"></div>
        <div class="liquid-blob blob-3"></div>
        <div class="liquid-blob blob-4"></div>
    </div>

    <!-- Ticket Preview Modal -->
    <div class="modal-overlay" id="ticketPreviewModal">
        <div class="modal">
            <div style="flex: 1; position: relative;">
                <iframe id="ticketPreviewFrame" src="" allowtransparency="true" style="width: 100%; height: 100%; border: none; display: block; background: transparent;"></iframe>
            </div>
            <div style="background: rgba(255,255,255,0.02); padding: 16px; border-top: 1px solid rgba(255,255,255,0.1); text-align: center;">
                <button type="button" class="btn btn-purple" style="display:inline-flex; width: auto;" onclick="closeModal('ticketPreviewModal')">Close Preview</button>
            </div>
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
            <div class="header-section">
                <div class="header-info">
                    <h1 style="display:flex; align-items:center;">
                        <a href="<?= $isStudent ? '../portal/index.php' : '../dashboard.php' ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                        <?= $isStudent ? 'My Hall Ticket' : 'Hall Tickets' ?>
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
                        <?php endif; ?>
                    </h1>
                    <p style="margin-left:52px;"><?= $isStudent ? 'Your examination admission pass and eligibility status' : 'Generate and manage exam hall tickets' ?></p>
                </div>
                <div class="header-actions">
                    <?php if($isAdmin): ?>
                    <form method="POST" style="display:flex; gap:12px; margin:0;">
                        <button type="submit" name="send_all" class="btn btn-blue"><i class="fas fa-paper-plane"></i> Send All</button>
                        <button type="submit" name="export_excel" class="btn btn-green"><i class="fas fa-file-excel"></i> Export</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if(!$isStudent): ?>
            <div class="metrics-grid">
                <div class="metric-card"><p>Total Students</p><h2><?= $total ?></h2></div>
                <div class="metric-card"><p>Eligible</p><h2 style="color:#10b981;"><?= $eligible ?></h2></div>
                <div class="metric-card"><p>On Hold</p><h2 style="color:#f59e0b;"><?= $hold ?></h2></div>
                <div class="metric-card"><p>Sent</p><h2 style="color:#60a5fa;"><?= $sent ?></h2></div>
            </div>

            <div class="search-wrap">
                <div class="search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search students...">
                </div>
            </div>

            <div class="table-panel">
                <table>
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Email ID</th>
                            <th>Conditions</th>
                            <th>Ticket Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ticketsTableBody">
                        <?php if(count($students_data) == 0): ?>
                            <tr><td colspan="6" style="text-align:center;color:rgba(255,255,255,0.5)">No students found.</td></tr>
                        <?php endif; ?>
                        <?php foreach($students_data as $s): ?>
                        <tr>
                            <td style="color:rgba(255,255,255,0.6)"><?= htmlspecialchars($s['roll_no']) ?></td>
                            <td>
                                <div class="student-cell">
                                    <div class="avatar-wrap">
                                        <?php 
                                            $avatarUrl = !empty($s['profile_image']) 
                                                ? '../uploads/students/' . htmlspecialchars($s['profile_image']) 
                                                : 'https://ui-avatars.com/api/?name=' . urlencode($s['name']) . '&background=random&color=fff&size=72';
                                        ?>
                                        <img class="avatar-img" src="<?= $avatarUrl ?>" alt="">
                                    </div>
                                    <div style="display:flex; flex-direction:column;">
                                        <span class="student-name"><?= htmlspecialchars($s['name']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td style="color:rgba(255,255,255,0.6); font-size:13px;"><?= htmlspecialchars($s['email']) ?></td>
                            <td>
                                <div class="conditions-cell">
                                    <?php 
                                        $att_percent = ($s['total_days'] > 0) ? ($s['present_days'] / $s['total_days'] * 100) : 100;
                                    ?>
                                    <?php if($att_percent < 75): ?>
                                        <div class="tooltip-container">
                                            <div class="alert-wrap alert-att">
                                                <i class="fas fa-calendar-xmark alert-icon"></i>
                                            </div>
                                            <span class="tooltip-text">Low Attendance: <?= round($att_percent, 1) ?>%</span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if($s['pending_fees'] > 0): ?>
                                        <div class="tooltip-container">
                                            <div class="alert-wrap alert-fees">
                                                <i class="fas fa-triangle-exclamation alert-icon"></i>
                                            </div>
                                            <span class="tooltip-text">Pending Fees: ₹<?= number_format($s['pending_fees'], 2) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if($s['has_disc'] > 0): ?>
                                        <div class="tooltip-container">
                                            <div class="alert-wrap alert-disc">
                                                <i class="fas fa-gavel alert-icon"></i>
                                            </div>
                                            <span class="tooltip-text">Active Disciplinary Action</span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if($s['pending_fees'] <= 0 && $s['has_disc'] <= 0 && $att_percent >= 75): ?>
                                        <span style="color:rgba(255,255,255,0.5);font-size:12px;padding:5px 10px;border-radius:6px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);"><i class="fas fa-check-circle" style="color:#10b981;margin-right:5px;"></i> Clear</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php 
                                    if(!$s['ticket_status']) echo '<span class="badge none">Not Generated</span>';
                                    else if($s['ticket_status'] == 'Eligible') echo '<span class="badge eligible"><i class="fas fa-check"></i> Eligible</span>';
                                    else if($s['ticket_status'] == 'Hold') echo '<span class="badge hold"><i class="fas fa-ban"></i> Hold</span>';
                                    else if($s['ticket_status'] == 'Sent') echo '<span class="badge sent"><i class="fas fa-envelope"></i> Sent</span>';
                                ?>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <?php if(!$s['ticket_status']): ?>
                                        <?php if($isAdmin): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="student_id" value="<?= $s['student_id'] ?>">
                                            <button type="submit" name="generate_ticket" class="btn-icon btn-gen" title="Generate Ticket"><i class="fas fa-plus"></i></button>
                                        </form>
                                        <?php else: ?>
                                            <span style="font-size:12px; color:rgba(255,255,255,0.3);">Processing...</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button type="button" onclick="openTicketModal(<?= $s['ticket_id'] ?>)" class="btn-icon btn-view" title="Preview Ticket"><i class="fas fa-eye"></i></button>
                                        
                                        <?php if($isAdmin): ?>
                                            <?php if($s['ticket_status'] == 'Hold'): ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="ticket_id" value="<?= $s['ticket_id'] ?>">
                                                    <input type="hidden" name="new_status" value="Eligible">
                                                    <button type="submit" name="change_status" class="btn-icon btn-view" title="Approve/Release Hold"><i class="fas fa-unlock"></i></button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="ticket_id" value="<?= $s['ticket_id'] ?>">
                                                    <input type="hidden" name="new_status" value="Hold">
                                                    <button type="submit" name="change_status" class="btn-icon btn-hold" title="Put on Hold"><i class="fas fa-lock"></i></button>
                                                </form>
                                                
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="ticket_id" value="<?= $s['ticket_id'] ?>">
                                                    <button type="submit" name="send_email" class="btn-icon btn-mail" title="Send Email"><i class="fas fa-paper-plane"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: 
                $s = $students_data[0] ?? null;
                if($s):
                    $isReady = ($s['ticket_status'] == 'Eligible' || $s['ticket_status'] == 'Sent');
                    $att_percent = ($s['total_days'] > 0) ? ($s['present_days'] / $s['total_days'] * 100) : 100;
            ?>
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; flex: 1; padding: 40px 0;">
                    <div style="width: 100%; max-width: 600px; background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); border-radius: 32px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 20px 60px rgba(0,0,0,0.3); padding: 48px; text-align: center;">
                        <div style="width: 80px; height: 80px; border-radius: 24px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 32px; color: #818cf8; margin: 0 auto 32px;">
                            <i class="fas fa-ticket"></i>
                        </div>
                        <h2 style="font-size: 28px; font-weight: 800; margin-bottom: 12px; letter-spacing: -0.5px;">Admission Status</h2>
                        <p style="color: rgba(255,255,255,0.5); font-size: 15px; margin-bottom: 40px; line-height: 1.6;">Your digital hall ticket is issued upon verification of academic and financial eligibility. Carry a printed copy to the examination center.</p>

                        <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 24px; padding: 24px; margin-bottom: 40px; text-align: left;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                <span style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.4); text-transform: uppercase; letter-spacing: 1px;">Current Status</span>
                                <?php 
                                    if(!$s['ticket_status']) echo '<span class="badge none">Processing</span>';
                                    else if($s['ticket_status'] == 'Eligible') echo '<span class="badge eligible" style="padding:6px 16px; font-size:12px;"><i class="fas fa-check"></i> Eligible</span>';
                                    else if($s['ticket_status'] == 'Hold') echo '<span class="badge hold" style="padding:6px 16px; font-size:12px;"><i class="fas fa-ban"></i> On Hold</span>';
                                    else if($s['ticket_status'] == 'Sent') echo '<span class="badge sent" style="padding:6px 16px; font-size:12px;"><i class="fas fa-envelope"></i> Published</span>';
                                ?>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 32px; height: 32px; border-radius: 10px; background: <?= $att_percent >= 75 ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>; display: flex; align-items: center; justify-content: center; font-size: 12px; color: <?= $att_percent >= 75 ? '#10b981' : '#ef4444' ?>;">
                                        <i class="fas fa-calendar-check"></i>
                                    </div>
                                    <div style="font-size: 12px; font-weight: 600;">Attendance: <?= round($att_percent) ?>%</div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 32px; height: 32px; border-radius: 10px; background: <?= $s['pending_fees'] <= 0 ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>; display: flex; align-items: center; justify-content: center; font-size: 12px; color: <?= $s['pending_fees'] <= 0 ? '#10b981' : '#ef4444' ?>;">
                                        <i class="fas fa-wallet"></i>
                                    </div>
                                    <div style="font-size: 12px; font-weight: 600;">Fees: <?= $s['pending_fees'] <= 0 ? 'Clear' : 'Pending' ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if($isReady): ?>
                            <button onclick="openTicketModal(<?= $s['ticket_id'] ?>)" style="width: 100%; padding: 20px; border-radius: 20px; background: #fff; color: #000; border: none; font-size: 16px; font-weight: 800; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 12px; box-shadow: 0 10px 30px rgba(255,255,255,0.15);">
                                <i class="fas fa-print"></i> Generate & Preview Ticket
                            </button>
                        <?php else: ?>
                            <div style="width: 100%; padding: 20px; border-radius: 20px; background: rgba(255,255,255,0.05); color: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.05); font-size: 16px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 12px; cursor: not-allowed;">
                                <i class="fas fa-lock"></i> Admission Pass Locked
                            </div>
                            <p style="margin-top: 20px; font-size: 12px; color: rgba(255,255,255,0.3);">Please resolve pending requirements to unlock your ticket.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

<script>
function openTicketModal(id) {
    document.getElementById('ticketPreviewFrame').src = 'view_ticket.php?id=' + id + '&iframe=1&t=' + new Date().getTime();
    document.getElementById('ticketPreviewModal').classList.add('show');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('show');
    if (id === 'ticketPreviewModal') {
        setTimeout(() => { document.getElementById('ticketPreviewFrame').src = ''; }, 300);
    }
}
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) closeModal(el.id); });
});
function filterTable() {
    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();
    let tbody = document.getElementById("ticketsTableBody");
    let tr = tbody.getElementsByTagName("tr");

    for (let i = 0; i < tr.length; i++) {
        let tdRoll = tr[i].getElementsByTagName("td")[0];
        let tdName = tr[i].getElementsByTagName("td")[1];
        let tdEmail = tr[i].getElementsByTagName("td")[2];
        if (tdName || tdRoll || tdEmail) {
            let txtValue = (tdName.textContent || tdName.innerText) + " " + (tdRoll.textContent || tdRoll.innerText) + " " + (tdEmail.textContent || tdEmail.innerText);
            if (txtValue.toLowerCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }       
    }
}
</script>
</body>
</html>




