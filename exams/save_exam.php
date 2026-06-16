<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$subject_id = (int)($_POST['subject_id'] ?? 0);
$course     = mysqli_real_escape_string($conn, $_POST['course'] ?? 'BCA');

// Fetch subject name from ID
$sub_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT subject_name FROM subjects WHERE id = $subject_id"));
$subject = mysqli_real_escape_string($conn, $sub_info['subject_name'] ?? 'Untitled');

$exam_date  = mysqli_real_escape_string($conn, $_POST['exam_date'] ?? '');
$start_time = mysqli_real_escape_string($conn, $_POST['start_time'] ?? '');
$end_time   = mysqli_real_escape_string($conn, $_POST['end_time'] ?? '');
$hall_rows  = (int)($_POST['hall_rows']  ?? 0);
$hall_cols  = (int)($_POST['hall_cols']  ?? 0);
$seat_count = (int)($_POST['seat_count'] ?? 0);
$invigilators = $_POST['invigilators'] ?? [];

// Validation
$missing = [];
if (empty($subject))              $missing[] = 'Subject';
if (empty($exam_date))            $missing[] = 'Exam Date';
if (!$seat_count || !$hall_rows || !$hall_cols) $missing[] = 'Number of Seats';

if (!empty($missing)) {
    $reason = urlencode(implode(', ', $missing) . ' required');
    header("Location: view_exams.php?toast=error&reason=$reason");
    exit;
}

// Auto-create or reuse an exam hall matching the rows x cols
$hall_name = mysqli_real_escape_string($conn, "Hall {$hall_rows}x{$hall_cols} ({$seat_count} seats)");

$existing = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id FROM exam_halls WHERE rows_count=$hall_rows AND cols_count=$hall_cols LIMIT 1"
));

if ($existing) {
    $hall_id = (int)$existing['id'];
} else {
    mysqli_query($conn,
        "INSERT INTO exam_halls (hall_name, rows_count, cols_count)
         VALUES ('$hall_name', $hall_rows, $hall_cols)"
    );
    $hall_id = mysqli_insert_id($conn);
}

if (!$hall_id) {
    header("Location: view_exams.php?toast=error&reason=" . urlencode('Could not create exam hall'));
    exit;
}

// Insert exam
$ok = mysqli_query($conn,
    "INSERT INTO exams (subject, subject_id, course, hall_id, exam_date, start_time, end_time)
     VALUES ('$subject', $subject_id, '$course', $hall_id, '$exam_date', '$start_time', '$end_time')"
);

if (!$ok) {
    header("Location: view_exams.php?toast=error&reason=" . urlencode(mysqli_error($conn)));
    exit;
}

$exam_id = mysqli_insert_id($conn);

// Assign invigilators
foreach ($invigilators as $inv_id) {
    $inv_id = (int)$inv_id;
    if ($inv_id > 0) {
        mysqli_query($conn, "INSERT INTO exam_invigilators (exam_id, faculty_id) VALUES ($exam_id, $inv_id)");
    }
}

// Auto-assign students to seats based on course
$where_stu = ($course === 'Both') ? '' : "WHERE course='$course'";
$students  = mysqli_query($conn, "SELECT student_id FROM students $where_stu ORDER BY name ASC");

$r = 1; $c = 1;
while ($s = mysqli_fetch_assoc($students)) {
    if ($r > $hall_rows) break;
    $sid = mysqli_real_escape_string($conn, $s['student_id']);
    mysqli_query($conn,
        "INSERT INTO exam_seating (exam_id, student_id, seat_row, seat_col)
         VALUES ($exam_id, '$sid', $r, $c)"
    );
    $c++;
    if ($c > $hall_cols) { $c = 1; $r++; }
}

header("Location: exam_hall.php?id=$exam_id&toast=added");
exit;