<?php
include 'header.php';
$relPath = '../';

// Fetch stats for dashboard
$exams_q = mysqli_query($conn, "SELECT 
    COUNT(*) as total, 
    SUM(CASE WHEN exam_date >= CURRENT_DATE THEN 1 ELSE 0 END) as upcoming,
    SUM(CASE WHEN exam_date < CURRENT_DATE THEN 1 ELSE 0 END) as completed 
    FROM exams WHERE course = '$student_course' OR course = 'Both'");

$exm = mysqli_fetch_assoc($exams_q);
$ex_total = $exm['total'] ?? 0;
$ex_upcoming = $exm['upcoming'] ?? 0;
$ex_completed = $exm['completed'] ?? 0;

$fees_q = mysqli_query($conn, "SELECT SUM(amount) as pending FROM student_fees WHERE student_id = $student_id AND status = 'Pending'");
$pending_fees = mysqli_fetch_assoc($fees_q)['pending'] ?? 0;

$hall_ticket_q = mysqli_query($conn, "SELECT status FROM hall_tickets WHERE student_id = $student_id");
$ht_row = mysqli_fetch_assoc($hall_ticket_q);
$ht_status = $ht_row['status'] ?? 'Not Generated';

$att_q = mysqli_query($conn, "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) as present
    FROM attendance WHERE student_id = '$student_code'");
$att_data = mysqli_fetch_assoc($att_q);
$att_total = $att_data['total'] ?? 0;
$att_present = $att_data['present'] ?? 0;
$att_perc = ($att_total > 0) ? round(($att_present / $att_total) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Nova Crest University</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --text-main:    #ffffff;
            --text-muted:   rgba(255, 255, 255, 0.65);
            --accent:       #a78bfa;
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

        /* Main Content */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; position: relative; }
        .main-content::-webkit-scrollbar { width: 6px; }
        .main-content::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }
        
        .top-container { width: 100%; max-width: 1400px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 32px; }
        .stat-card { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); padding: 24px; border-radius: 24px; backdrop-filter: blur(10px); display: flex; align-items: center; gap: 16px; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-4px); background: rgba(255,255,255,0.05); }
        .stat-icon { width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--accent); }
        .stat-info h3 { font-size: 11px; font-weight: 700; text-transform: uppercase; color: rgba(255,255,255,0.4); letter-spacing: 1px; margin-bottom: 4px; }
        .stat-info div { font-size: 22px; font-weight: 800; color: #fff; }

        /* Main Grid */
        .main-grid { display: grid; grid-template-columns: 1.6fr 1fr; gap: 32px; margin-bottom: 32px; }
        @media(max-width: 1100px) { .main-grid { grid-template-columns: 1fr; } }

        .glass-panel { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 28px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); box-shadow: 0 10px 30px rgba(0,0,0,0.2); padding: 32px; }
        .panel-hdr { font-size: 18px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }

        /* Hall Ticket Status */
        .ht-banner { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 24px; display: flex; align-items: center; gap: 20px; }
        .ht-status-circle { width: 14px; height: 14px; border-radius: 50%; }
        .status-Eligible { background: #10b981; box-shadow: 0 0 15px rgba(16, 185, 129, 0.5); }
        .status-Hold { background: #f59e0b; box-shadow: 0 0 15px rgba(245, 158, 11, 0.5); }
        .status-Pending { background: rgba(255,255,255,0.2); }

        .ht-text h4 { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
        .ht-text p { font-size: 13px; color: rgba(255,255,255,0.5); line-height: 1.5; }
        .btn-action { margin-left: auto; background: #fff; color: #000; padding: 12px 24px; border-radius: 14px; font-weight: 700; text-decoration: none; font-size: 14px; transition: 0.2s; border: none; }
        .btn-action:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(255,255,255,0.3); }
        .btn-disabled { margin-left: auto; background: rgba(255,255,255,0.05); color: rgba(255,255,255,0.3); padding: 12px 24px; border-radius: 14px; font-weight: 700; font-size: 14px; border: 1px solid rgba(255,255,255,0.05); cursor: not-allowed; }

        /* Nav Grid */
        .nav-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .nav-box { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); padding: 20px; border-radius: 20px; text-decoration: none; color: #fff; transition: 0.3s; display: flex; flex-direction: column; gap: 12px; }
        .nav-box:hover { background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.2); transform: translateY(-4px); }
        .nav-box i { width: 40px; height: 40px; border-radius: 12px; background: rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--accent); }
        .nav-box h5 { font-size: 15px; font-weight: 700; }
        .nav-box span { font-size: 12px; color: rgba(255,255,255,0.4); }

        /* Welcome Card */
        .welcome-card { background: linear-gradient(135deg, rgba(167, 139, 250, 0.15), rgba(255, 255, 255, 0.05)); border: 1px solid rgba(167, 139, 250, 0.2); padding: 32px; border-radius: 28px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 32px; backdrop-filter: blur(20px); }
        .welcome-card h2 { font-size: 28px; font-weight: 800; margin-bottom: 8px; }
        .welcome-card p { font-size: 15px; color: rgba(255,255,255,0.6); max-width: 500px; line-height: 1.6; }
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<div class="glass-app-container">
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="top-container">
            <div class="header-section">
                <div class="header-info">
                    <h1>Student Portal</h1>
                    <p>Academic Year 2023-24 &nbsp;·&nbsp; Nova Crest University</p>
                </div>
            </div>

            <div class="welcome-card">
                <div>
                    <h2>Hello, <?= explode(' ', $student_name)[0] ?>! 👋</h2>
                    <p>Welcome to your academic dashboard. You have <?= $ex_upcoming ?> upcoming exams. Track your progress, manage projects, and access your university records all in one place.</p>
                </div>
                <div style="font-size: 80px; opacity: 0.15;"><i class="fas fa-graduation-cap"></i></div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-file-pen"></i></div>
                    <div class="stat-info"><h3>Exams</h3><div><?= $ex_upcoming ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color:#f59e0b"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="stat-info"><h3>Fees</h3><div>₹<?= number_format($pending_fees) ?></div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color:#10b981"><i class="fas fa-calendar-check"></i></div>
                    <div class="stat-info"><h3>Attendance</h3><div><?= $att_perc ?>%</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color:#3b82f6"><i class="fas fa-id-badge"></i></div>
                    <div class="stat-info"><h3>ID Code</h3><div style="font-size:16px"><?= htmlspecialchars($student_code) ?></div></div>
                </div>
            </div>

            <div class="main-grid">
                <div class="glass-panel">
                    <div class="panel-hdr"><i class="fas fa-ticket"></i> Semester Hall Ticket</div>
                    <div class="ht-banner">
                        <div class="ht-status-circle status-<?= str_contains($ht_status,'Eligible') ? 'Eligible' : (str_contains($ht_status,'Hold') ? 'Hold' : 'Pending') ?>"></div>
                        <div class="ht-text">
                            <h4><?= $ht_status ?></h4>
                            <p><?= ($ht_status=='Eligible' || $ht_status=='Sent') ? 'Your digital hall ticket is ready. Carry a printout to the exam hall.' : 'Contact administration if your status remains pending.' ?></p>
                        </div>
                        <?php if($ht_status=='Eligible' || $ht_status=='Sent'): ?>
                            <a href="hall_ticket.php" class="btn-action"><i class="fas fa-download"></i> Download</a>
                        <?php else: ?>
                            <div class="btn-disabled"><i class="fas fa-lock"></i> Locked</div>
                        <?php endif; ?>
                    </div>
                    <p style="margin-top: 24px; font-size: 13px; color: rgba(255,255,255,0.4); line-height: 1.6; padding: 0 8px;">
                        <strong>Note:</strong> Hall tickets are released based on 75% minimum attendance, fee clearance, and academic eligibility.
                    </p>
                </div>

                <div class="glass-panel">
                    <div class="panel-hdr"><i class="fas fa-bolt"></i> Quick Links</div>
                    <div class="nav-grid">
                        <a href="exams.php" class="nav-box">
                            <i class="fas fa-file-pen"></i>
                            <div><h5>My Exams</h5><span>Schedule & Halls</span></div>
                        </a>
                        <a href="projects.php" class="nav-box">
                            <i class="fas fa-tasks"></i>
                            <div><h5>Projects</h5><span>Assignments</span></div>
                        </a>
                        <a href="academics.php" class="nav-box">
                            <i class="fas fa-graduation-cap"></i>
                            <div><h5>Academics</h5><span>Marks & CGPA</span></div>
                        </a>
                        <a href="timetable.php" class="nav-box">
                            <i class="fas fa-calendar-alt"></i>
                            <div><h5>Timetable</h5><span>Weekly Classes</span></div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>
