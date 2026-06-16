<?php
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$exam_id = (int)($_GET['id'] ?? 0);
if (!$exam_id) { die("Invalid Exam ID"); }

$exam = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT e.*,h.hall_name,h.rows_count,h.cols_count FROM exams e
     JOIN exam_halls h ON e.hall_id=h.id WHERE e.id=$exam_id"));
if (!$exam) { die("Exam not found"); }

$rows_count  = (int)$exam['rows_count'];
$cols_count  = (int)$exam['cols_count'];

$seating_raw = mysqli_query($conn,
    "SELECT es.seat_row,es.seat_col,s.student_id,s.name,s.email,s.course
     FROM exam_seating es JOIN students s ON es.student_id=s.student_id
     WHERE es.exam_id=$exam_id");
$seats = [];
$student_list = [];
while ($row = mysqli_fetch_assoc($seating_raw)) {
    $seats[$row['seat_row']][$row['seat_col']] = $row;
    $student_list[] = $row;
}
$total_seated = count($student_list);

$invig_res = mysqli_query($conn,
    "SELECT f.* FROM exam_invigilators ei JOIN faculty f ON ei.faculty_id=f.id WHERE ei.exam_id=$exam_id");
$invig_list = [];
while ($iv = mysqli_fetch_assoc($invig_res)) $invig_list[] = $iv;

$row_labels = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z'];

$sanitized_subject = preg_replace('/[^A-Za-z0-9]/', '_', $exam['subject']);
$filename = "SeatingPlan_" . $sanitized_subject . "_" . date('Ymd') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <!--[if gte mso 9]>
    <xml>
        <x:ExcelWorkbook>
            <x:ExcelWorksheets>
                <x:ExcelWorksheet>
                    <x:Name>Seating Plan</x:Name>
                    <x:WorksheetOptions>
                        <x:DisplayGridlines/>
                    </x:WorksheetOptions>
                </x:ExcelWorksheet>
            </x:ExcelWorksheets>
        </x:ExcelWorkbook>
    </xml>
    <![endif]-->
    <meta charset="utf-8">
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; }
        .table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        .table th, .table td { border: 1px solid #000; padding: 6px; text-align: center; vertical-align: middle; }
        .bg-primary { background-color: #6d28d9; color: #ffffff; font-weight: bold; font-size: 16px; }
        .bg-secondary { background-color: #f3f4f6; font-weight: bold; }
        .text-left { text-align: left !important; }
        .occupied { background-color: #e0e7ff; color: #3730a3; font-weight: bold; vertical-align: top; height: 50px; }
        .empty-seat { background-color: #fef2f2; color: #991b1b; vertical-align: top; height: 50px; font-size: 11px;}
        .col-header { background-color: #4c1d95; color: white; font-weight: bold; }
        .row-header { background-color: #4c1d95; color: white; font-weight: bold; width: 40px; }
        .student-id { font-size: 11px; color: #4338ca; }
    </style>
</head>
<body>

    <table class="table">
        <tr>
            <th colspan="<?= $cols_count + 1 ?>" class="bg-primary" style="font-size: 20px; padding: 15px;">
                SEATING ARRANGEMENT — <?= mb_strtoupper($exam['hall_name']) ?>
            </th>
        </tr>
        <tr>
            <td colspan="<?= $cols_count + 1 ?>" class="bg-secondary text-left">
                <strong>Subject:</strong> <?= htmlspecialchars($exam['subject']) ?> &nbsp;|&nbsp; 
                <strong>Course:</strong> <?= htmlspecialchars($exam['course']) ?> &nbsp;|&nbsp; 
                <strong>Date:</strong> <?= $exam['exam_date'] ? date('d M Y', strtotime($exam['exam_date'])) : '—' ?> &nbsp;|&nbsp; 
                <strong>Time:</strong> <?= ($exam['start_time'] && $exam['end_time']) ? substr($exam['start_time'],0,5).' – '.substr($exam['end_time'],0,5) : '—' ?>
            </td>
        </tr>
        <tr>
            <td colspan="<?= $cols_count + 1 ?>" class="text-left">
                <strong>Total Capacity:</strong> <?= $rows_count * $cols_count ?> seats &nbsp;|&nbsp; 
                <strong>Assigned Students:</strong> <?= $total_seated ?> &nbsp;|&nbsp; 
                <strong>Empty Seats:</strong> <?= ($rows_count * $cols_count) - $total_seated ?>
            </td>
        </tr>
        <?php if (!empty($invig_list)): ?>
        <tr>
            <td colspan="<?= $cols_count + 1 ?>" class="text-left">
                <strong>Invigilators on Duty:</strong> 
                <?php 
                $inv = [];
                foreach ($invig_list as $i) $inv[] = $i['name'] . " (" . $i['department'] . ")";
                echo htmlspecialchars(implode(', ', $inv));
                ?>
            </td>
        </tr>
        <?php endif; ?>
    </table>

    <table class="table">
        <tr>
            <th colspan="<?= $cols_count + 1 ?>" class="bg-secondary">HALL LAYOUT GRID</th>
        </tr>
        <tr>
            <th class="col-header"></th>
            <?php for($c=1; $c<=$cols_count; $c++): ?>
                <th class="col-header">COL <?= $c ?></th>
            <?php endfor; ?>
        </tr>
        <?php for($r=1; $r<=$rows_count; $r++): ?>
        <tr>
            <td class="row-header">ROW <?= $row_labels[$r-1] ?? $r ?></td>
            <?php for($c=1; $c<=$cols_count; $c++): 
                $student = $seats[$r][$c]??null;
                $seatCode = ($row_labels[$r-1]??$r).$c;
            ?>
                <?php if($student): ?>
                    <td class="occupied">
                        <?= htmlspecialchars($student['name']) ?><br>
                        <span class="student-id"><?= htmlspecialchars($student['student_id']) ?></span>
                    </td>
                <?php else: ?>
                    <td class="empty-seat">
                        Seat <?= $seatCode ?><br><span style="color:#ef4444">(Empty)</span>
                    </td>
                <?php endif; ?>
            <?php endfor; ?>
        </tr>
        <?php endfor; ?>
    </table>

    <br><br>

    <table class="table">
        <tr>
            <th colspan="4" class="bg-primary">DETAILED STUDENT LIST</th>
        </tr>
        <tr>
            <th class="bg-secondary" style="width: 100px;">Seat No</th>
            <th class="bg-secondary" style="width: 150px;">Student ID</th>
            <th class="bg-secondary" style="width: 300px;">Student Name</th>
            <th class="bg-secondary" style="width: 200px;">Course</th>
        </tr>
        <?php 
        usort($student_list, function($a, $b) {
            if ($a['seat_row'] == $b['seat_row']) return $a['seat_col'] <=> $b['seat_col'];
            return $a['seat_row'] <=> $b['seat_row'];
        });
        
        foreach($student_list as $st): 
            $sc = ($row_labels[$st['seat_row']-1] ?? $st['seat_row']) . $st['seat_col'];
        ?>
        <tr>
            <td style="font-weight: bold; color: #4c1d95;"><?= $sc ?></td>
            <td><?= htmlspecialchars($st['student_id']) ?></td>
            <td class="text-left"><?= htmlspecialchars($st['name']) ?></td>
            <td><?= htmlspecialchars($st['course']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($student_list)): ?>
        <tr><td colspan="4">No students assigned yet.</td></tr>
        <?php endif; ?>
    </table>

    <p style="text-align: center; color: #6b7280; font-size: 12px; margin-top: 30px;">
        Generated on <?= date('d M Y, h:i A') ?> • Nova Crest
    </p>

</body>
</html>