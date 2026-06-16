<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$project_id  = (int)($_POST['project_id'] ?? 0);
$title       = mysqli_real_escape_string($conn, trim($_POST['title'] ?? ''));
$description = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
$course      = mysqli_real_escape_string($conn, $_POST['course'] ?? 'BCA');
$status      = mysqli_real_escape_string($conn, $_POST['status'] ?? 'Pending');
$deadline    = !empty($_POST['deadline']) ? mysqli_real_escape_string($conn, $_POST['deadline']) : NULL;
$students    = $_POST['students'] ?? [];

if (empty($title)) {
    header("Location: view_projects.php");
    exit;
}

$deadlineVal = $deadline ? "'$deadline'" : "NULL";

if ($project_id > 0) {
    // UPDATE existing project
    mysqli_query($conn, "UPDATE projects SET title='$title', description='$description', course='$course', status='$status', deadline=$deadlineVal WHERE id=$project_id");
    mysqli_query($conn, "DELETE FROM project_students WHERE project_id=$project_id");
    $toast = 'updated';
} else {
    // INSERT new project (fallback)
    mysqli_query($conn, "INSERT INTO projects (title, description, course, status, deadline) VALUES ('$title','$description','$course','$status',$deadlineVal)");
    $project_id = mysqli_insert_id($conn);
    $toast = 'added';
}

foreach ($students as $sid) {
    $sid = mysqli_real_escape_string($conn, $sid);
    mysqli_query($conn, "INSERT INTO project_students (project_id, student_id) VALUES ($project_id, '$sid')");
}

header("Location: view_projects.php?toast=$toast");
exit;