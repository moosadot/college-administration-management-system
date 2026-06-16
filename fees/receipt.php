<?php
ob_start();
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}

include '../db.php';

if (!isset($_GET['id'])) {
    die("Invalid Request");
}

$fid = (int)$_GET['id'];
$query = "
    SELECT sf.*, s.name, s.student_id as roll_no, s.course, s.semester, ft.fee_name 
    FROM student_fees sf
    JOIN students s ON sf.student_id = s.id
    JOIN fee_types ft ON sf.fee_type_id = ft.id
    WHERE sf.id = $fid AND sf.status = 'Paid'
";
$res = mysqli_query($conn, $query);
$f = mysqli_fetch_assoc($res);

if (!$f) {
    die("Receipt not found or fee not paid.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - <?= $f['receipt_no'] ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Outfit',sans-serif; background:#f4f7f6; padding:40px; color:#333; }
        .receipt { max-width:600px; margin:auto; background:#fff; padding:40px; border-radius:12px; box-shadow:0 10px 40px rgba(0,0,0,0.1); border-top:10px solid #6c2fc7; }
        .header { text-align:center; border-bottom:2px solid #f0f0f0; padding-bottom:20px; margin-bottom:30px; }
        .header h1 { margin:0; font-size:24px; color:#6c2fc7; text-transform:uppercase; letter-spacing:1px; }
        .header p { margin:5px 0 0; font-size:12px; color:#666; }
        
        .info-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:30px; }
        .info-box h4 { margin:0 0 5px; color:#999; font-size:10px; text-transform:uppercase; }
        .info-box p { margin:0; font-size:14px; font-weight:600; }
        
        table { width:100%; border-collapse:collapse; margin-bottom:30px; }
        th { text-align:left; background:#f9f9f9; padding:12px; font-size:12px; color:#666; border-bottom:2.5px solid #eee; }
        td { padding:15px 12px; border-bottom:1px solid #eee; font-size:14px; }
        
        .total-row td { font-size:18px; font-weight:700; color:#6c2fc7; border-bottom:none; padding-top:20px; }
        .footer { text-align:center; margin-top:40px; border-top:1px solid #eee; padding-top:20px; }
        .footer p { font-size:11px; color:#999; margin-bottom:15px; }
        .btn-print { background:#6c2fc7; color:#fff; border:none; padding:10px 24px; border-radius:8px; cursor:pointer; font-weight:600; font-family:'Outfit'; }
        
        @media print {
            .btn-print { display:none; }
            body { background:#fff; padding:0; }
            .receipt { box-shadow:none; border:1px solid #eee; }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h1>Nova Crest University</h1>
            <p>Official Payment Receipt • Administrative Office</p>
        </div>
        
        <div class="info-grid">
            <div class="info-box">
                <h4>Receipt Number</h4>
                <p><?= $f['receipt_no'] ?></p>
            </div>
            <div class="info-box" style="text-align:right;">
                <h4>Date of Payment</h4>
                <p><?= date('d M, Y', strtotime($f['payment_date'])) ?></p>
            </div>
            <div class="info-box">
                <h4>Student Name</h4>
                <p><?= htmlspecialchars($f['name']) ?> (<?= $f['roll_no'] ?>)</p>
            </div>
            <div class="info-box" style="text-align:right;">
                <h4>Course / Semester</h4>
                <p><?= $f['course'] ?> - Sem <?= $f['semester'] ?></p>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align:right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= htmlspecialchars($f['fee_name']) ?></td>
                    <td style="text-align:right;">₹<?= number_format($f['amount'], 2) ?></td>
                </tr>
                <tr class="total-row">
                    <td>Total Paid</td>
                    <td style="text-align:right;">₹<?= number_format($f['amount'], 2) ?></td>
                </tr>
            </tbody>
        </table>
        
        <div style="background:#f1fdf6; color:#10b981; padding:10px; border-radius:8px; text-align:center; font-size:13px; font-weight:700;">
            <i class="fas fa-check-circle"></i> PAYMENT STATUS: SUCCESSFUL
        </div>
        
        <div class="footer">
            <p>This is a computer-generated receipt and does not require a physical signature.</p>
        </div>
    </div>
</body>
</html>
