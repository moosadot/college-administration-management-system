<?php
session_start();
if (!isset($_SESSION['student_id']) && !isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) {

    header("Location: ../index.php");
    exit;
}
include '../db.php';

$student_id = $_SESSION['student_id'] ?? 0;
$student = null;
if ($student_id) {
    $q = mysqli_query($conn, "SELECT * FROM students WHERE id = $student_id");
    $student = mysqli_fetch_assoc($q);
}

if (!$student && !isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) {

    session_destroy();
    header("Location: ../index.php?error=account_not_found");
    exit;
}

$student_code          = $student['student_id'] ?? 'ADMIN';
$student_name          = $student['name'] ?? 'Administrator';
$student_course        = $student['course'] ?? 'All';
$student_semester      = $student['semester'] ?? 1;
$student_profile_image = $student['profile_image'] ?? '';
?>
