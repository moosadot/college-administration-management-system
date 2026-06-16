<?php
ob_start();
session_start();

$is_admin   = isset($_SESSION['admin']);
$is_student = isset($_SESSION['student_id']);
$is_faculty = isset($_SESSION['faculty']);

if (!$is_admin && !$is_student && !$is_faculty) {
    header("Location: ../index.php");
    exit;
}

include '../db.php';

if (!isset($_GET['id'])) {
    die("Invalid Ticket ID");
}

$ticket_id = (int)$_GET['id'];
$q = mysqli_query($conn, "
    SELECT ht.ticket_number, ht.generated_at, s.student_id as roll_no, s.name, s.course, s.profile_image 
    FROM hall_tickets ht 
    JOIN students s ON ht.student_id = s.id 
    WHERE ht.id = $ticket_id
");

// Ensure ticket exists
if (mysqli_num_rows($q) == 0) {
    die("Ticket Not Found");
}

$ticket = mysqli_fetch_assoc($q);
$course = mysqli_real_escape_string($conn, $ticket['course']);

// Check exams schedule
$exams_q = mysqli_query($conn, "SELECT subject, exam_date, start_time, end_time FROM exams WHERE course = '$course' ORDER BY exam_date ASC");
$exams = [];
while($ex = mysqli_fetch_assoc($exams_q)) {
    $exams[] = $ex;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hall Ticket - <?= htmlspecialchars($ticket['ticket_number']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --deep: #0d0f12;
            --text-white: #ffffff;
            --box-bg: rgba(255, 255, 255, 0.02);
            --border-light: rgba(255, 255, 255, 0.08);
            --thead-bg: rgba(255, 255, 255, 0.04);
            --text-muted: rgba(255, 255, 255, 0.5);
            --accent: #818cf8;
        }
        
        /* Global Scrollbar */
        ::-webkit-scrollbar { width:8px; height:8px; }
        ::-webkit-scrollbar-track { background:rgba(0,0,0,0.1); }
        ::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:10px; border:2px solid transparent; background-clip:content-box; }
        ::-webkit-scrollbar-thumb:hover { background:rgba(255,255,255,0.4); border:2px solid transparent; background-clip:content-box; }

        body { 
            font-family:'Inter',sans-serif; background:var(--deep); color:var(--text-white); 
            display:flex; justify-content:center; align-items:center; min-height:100vh;
            padding:40px 20px; overflow-x:hidden;
        }

        /* --- LIQUID BACKGROUND (Monochrome Grey Theme) --- */
        .blob-wrap { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 0; overflow: hidden; }
        .blob { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.5; animation: liquidFlow 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1); }
        .blob-1 { width: 55vw; height: 55vw; background: #2f3542; top: -10vw; left: -10vw; }
        .blob-2 { width: 45vw; height: 45vw; background: #57606f; bottom: -10vw; right: -5vw; animation-delay: -5s; }
        .blob-3 { width: 45vw; height: 45vw; background: #1e222b; top: 40vh; left: 30vw; animation-delay: -10s; }
        
        @keyframes liquidFlow {
            0%   { transform: translate(0, 0) scale(1) rotate(0deg); }
            50%  { transform: translate(5vw, 10vh) scale(1.1) rotate(45deg); }
            100% { transform: translate(-5vw, -5vh) scale(0.9) rotate(90deg); }
        }

        .ticket-wrapper {
            position:relative; z-index:10;
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(40px) saturate(1.8);
            -webkit-backdrop-filter: blur(40px) saturate(1.8);
            border: 1px solid var(--border-light);
            border-top: 1px solid rgba(255,255,255,0.15);
            border-left: 1px solid rgba(255,255,255,0.1);
            border-radius:24px; 
            width:100%; max-width:850px; padding:45px 50px; 
            box-shadow: 0 10px 50px rgba(0,0,0,0.4);
            animation: fadeUp 0.5s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        @keyframes fadeUp { from {opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }

        .ticket-header {
            display:flex; justify-content:space-between; align-items:center;
            padding-bottom:30px; border-bottom:1px solid rgba(255, 255, 255, 0.08);
            margin-bottom:32px;
        }

        .college-info { display:flex; align-items:center; gap:20px; }
        .college-logo { width:68px; height:68px; border-radius:18px; background:rgba(255,255,255,0.05); display:flex; align-items:center; justify-content:center; border: 1px solid rgba(255,255,255,0.1); }
        .college-info-text { display:flex; flex-direction:column; gap:6px; }
        .college-name { font-size:26px; font-weight:700; color:var(--text-white); letter-spacing:-0.5px; line-height:1.1; }
        .doc-title { font-size:12px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:1.5px; }

        #qrcode { padding:8px; background:rgba(255,255,255,0.9); border-radius:12px; border: 1px solid rgba(255, 255, 255, 0.1); }

        .student-flex { display:flex; gap:20px; margin-bottom:36px; }

        .student-photo {
            width:140px; height:140px; border-radius:16px; object-fit:cover;
            border:1px solid rgba(255,255,255,0.1); background:var(--box-bg);
            display:flex; align-items:center; justify-content:center; color:rgba(255,255,255,0.15); font-size:55px;
            flex-shrink:0; backdrop-filter: blur(10px);
        }

        .student-details { display:grid; grid-template-columns:1fr 1fr; gap:16px; flex-grow:1; }
        .detail-item { 
            background:var(--box-bg); padding:18px 24px; border-radius:16px; 
            border:1px solid var(--border-light); display:flex; flex-direction:column; justify-content:center; 
        }
        .detail-label { font-size:11px; font-weight:600; color:var(--text-muted); text-transform:uppercase; margin-bottom:8px; letter-spacing:1px; }
        .detail-value { font-size:16px; font-weight:600; color:var(--text-white); }

        .table-title { font-size:14px; font-weight:600; margin-bottom:14px; display:flex; align-items:center; gap:10px; color:rgba(255,255,255,0.8); }
        .table-title i { color: rgba(255,255,255,0.4); }
        .table-wrapper { border-radius:16px; overflow:hidden; border:1px solid var(--border-light); background:var(--box-bg); backdrop-filter: blur(15px); }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:16px 24px; text-align:left; }
        th { background:var(--thead-bg); font-size:11px; font-weight:600; text-transform:uppercase; color:rgba(255,255,255,0.6); letter-spacing:1px; border-bottom: 1px solid var(--border-light);}
        td { background:transparent; font-size:14px; font-weight:500; color:var(--text-white); border-bottom:1px solid rgba(255,255,255,0.05); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(255, 255, 255, 0.02); }

        .footer { margin-top:40px; display:flex; justify-content:space-between; align-items:flex-end; }
        .footer-info { font-size:12px; color:var(--text-muted); line-height:1.6; }
        .signature { width:220px; border-top:1px dashed rgba(255, 255, 255, 0.2); text-align:center; padding-top:10px; font-size:12px; color:var(--text-muted); }

        .actions { margin-top:35px; display:flex; justify-content:center; gap:16px; z-index:20; position:relative; }
        .btn { padding:12px 24px; border-radius:12px; border:none; font-family:'Inter'; font-size:14px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:8px; text-decoration:none; transition:all 0.2s; }
        .btn-primary { background: rgba(129, 140, 248, 0.2); color: #818cf8; border: 1px solid rgba(129, 140, 248, 0.4); backdrop-filter: blur(10px); }
        .btn-primary:hover { background: rgba(129, 140, 248, 0.3); transform: translateY(-2px); }
        .btn-glass { background: rgba(255, 255, 255, 0.05); color: var(--text-white); border: 1px solid rgba(255, 255, 255, 0.15); backdrop-filter: blur(12px); }
        .btn-glass:hover { background: rgba(255, 255, 255, 0.1); transform: translateY(-2px); }

        <?php if(isset($_GET['iframe'])): ?>
        body { background: transparent !important; padding: 20px 0 !important; }
        .blob-wrap { display: none !important; }
        .ticket-wrapper { box-shadow: none !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; padding: 30px !important; margin: 0 auto; background: rgba(255, 255, 255, 0.06) !important; }
        <?php endif; ?>

        @page { margin: 0; }

        .print-mode { background:#fff !important; color:#000 !important; padding:0 !important; display:block !important; }
        .print-mode * { color:#000 !important; -webkit-text-fill-color:#000 !important; text-shadow:none !important; }
        .print-mode .blob-wrap, .print-mode .actions, .print-mode::after { display:none !important; }
        .print-mode .ticket-wrapper { box-shadow:none !important; border:2px solid #000 !important; background:#fff !important; filter:none !important; max-width:100% !important; border-radius: 0 !important; padding: 40px !important; margin: 0 auto !important; }
        .print-mode .college-logo { background: #fff !important; box-shadow:none !important; border-radius: 12px !important; border: 1px solid #000 !important; }
        .print-mode .college-logo img { filter: none !important; }
        .print-mode .detail-item { background:#fff !important; border:1px solid #000 !important; box-shadow:none !important; }
        .print-mode .student-photo { background:#fff !important; border:1px solid #000 !important; box-shadow:none !important; color:#000 !important; }
        .print-mode .table-wrapper { border: 1px solid #000 !important; box-shadow:none !important; background:#fff !important; }
        .print-mode th { background:#f0f0f0 !important; color: #000 !important; border-bottom:2px solid #000 !important; }
        .print-mode td { border-bottom:1px solid #000 !important; background:#fff !important; }
        .print-mode .signature { border-top:1px dashed #000 !important; color:#000 !important; }
        .print-mode #qrcode { border:1px solid #000 !important; padding: 5px !important; box-shadow:none !important; transform:none !important; background: #fff !important; }

        @media print {
            body { background:#fff !important; color:#000 !important; padding:0 !important; display:block !important; }
            * { color:#000 !important; -webkit-text-fill-color:#000 !important; text-shadow:none !important; }
            .blob-wrap, .actions, body::after { display:none !important; }
            .ticket-wrapper { box-shadow:none !important; border:2px solid #000 !important; background:#fff !important; filter:none !important; max-width:100% !important; border-radius: 0 !important; padding: 40px !important; margin: 20px auto !important; }
            .college-logo { background: #fff !important; box-shadow:none !important; border-radius: 12px !important; border: 1px solid #000 !important;}
            .college-logo img { filter: none !important; }
            .detail-item { background:#fff !important; border:1px solid #000 !important; box-shadow:none !important; }
            .student-photo { background:#fff !important; border:1px solid #000 !important; box-shadow:none !important; color:#000 !important; }
            .table-wrapper { border: 1px solid #000 !important; box-shadow:none !important; background:#fff !important; }
            th { background:#f0f0f0 !important; color: #000 !important; border-bottom:2px solid #000 !important; }
            td { border-bottom:1px solid #000 !important; background:#fff !important; }
            .signature { border-top:1px dashed #000 !important; color:#000 !important; }
            #qrcode { border:1px solid #000 !important; padding: 5px !important; box-shadow:none !important; transform:none !important; background: #fff !important; }
        }
    </style>
</head>
<body>

<div class="blob-wrap"><div class="blob blob-1"></div><div class="blob blob-2"></div><div class="blob blob-3"></div></div>

<div style="width:100%;max-width:850px;display:flex;flex-direction:column;align-items:center;">
    <div class="ticket-wrapper">
        <div class="ticket-header">
            <div class="college-info">
                <?php $logoVer = file_exists('../assets/branding/logo.png') ? filemtime('../assets/branding/logo.png') : '1'; ?>
                <div class="college-logo"><img src="../assets/branding/logo.png?v=<?= $logoVer ?>" style="width:48px;height:48px;object-fit:contain;"></div>
                <div class="college-info-text">
                    <div class="college-name">Nova Crest University</div>
                    <div class="doc-title">Examination Hall Ticket</div>
                </div>
            </div>
            <div id="qrcode"></div>
        </div>

        <div class="student-flex">
            <div class="student-photo">
                <?php if(!empty($ticket['profile_image'])): ?>
                    <img src="../uploads/students/<?= htmlspecialchars($ticket['profile_image']) ?>" style="width:100%;height:100%;border-radius:16px;object-fit:cover;">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            
            <div class="student-details">
                <div class="detail-item">
                    <div class="detail-label">Student Name</div>
                    <div class="detail-value"><?= htmlspecialchars($ticket['name']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Roll Number</div>
                    <div class="detail-value"><?= htmlspecialchars($ticket['roll_no']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Course / Program</div>
                    <div class="detail-value"><?= htmlspecialchars($ticket['course']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Ticket Number</div>
                    <div class="detail-value"><?= htmlspecialchars($ticket['ticket_number']) ?></div>
                </div>
            </div>
        </div>

        <div class="table-title"><i class="fas fa-calendar-alt"></i> Exam Schedule</div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Timing</th>
                        <th>Status</th>
                        <th>Invigilator Sign</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($exams) > 0): ?>
                        <?php foreach($exams as $ex): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($ex['subject']) ?></strong></td>
                            <td><?= date('d M Y', strtotime($ex['exam_date'])) ?></td>
                            <td><?= date('h:i A', strtotime($ex['start_time'])) ?> - <?= date('h:i A', strtotime($ex['end_time'])) ?></td>
                            <td>Scheduled</td>
                            <td></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;color:rgba(255,255,255,0.4)">No exams scheduled currently.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="footer">
            <div class="footer-info">
                Generated: <?= date('d M Y h:i A', strtotime($ticket['generated_at'])) ?><br>
                Valid only for the specified examination session.
            </div>
            <div class="signature">Student Signature</div>
        </div>
    </div>

    <div class="actions">
        <button onclick="window.print()" class="btn btn-glass"><i class="fas fa-print"></i> Print</button>
        <button onclick="downloadPDF()" class="btn btn-primary"><i class="fas fa-download"></i> Download PDF</button>
        <?php if(isset($_GET['iframe'])): ?>
        <button type="button" class="btn btn-glass" onclick="window.parent.closeModal('ticketPreviewModal')"><i class="fas fa-arrow-left"></i> Back</button>
        <?php elseif($is_student): ?>
        <a href="../portal/hall_ticket.php" class="btn btn-glass"><i class="fas fa-arrow-left"></i> Back</a>
        <?php else: ?>
        <a href="manage_tickets.php" class="btn btn-glass"><i class="fas fa-arrow-left"></i> Back</a>
        <?php endif; ?>
    </div>
</div>

<script>
    new QRCode(document.getElementById("qrcode"), {
        text: "<?= htmlspecialchars($ticket['ticket_number']) ?>",
        width: 80,
        height: 80,
        colorDark : "#000000",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.M
    });

    function downloadPDF() {
        document.body.classList.add('print-mode');
        const element = document.querySelector('.ticket-wrapper');
        const opt = {
            margin:       0.3,
            filename:     'HallTicket-<?= htmlspecialchars($ticket['roll_no']) ?>.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
            jsPDF:        { unit: 'in', format: 'a4', orientation: 'portrait' }
        };
        html2pdf().set(opt).from(element).save().then(() => {
            document.body.classList.remove('print-mode');
        });
    }
</script>
</body>
</html>
