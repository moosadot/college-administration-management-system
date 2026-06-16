<?php
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) { header("Location: ../index.php"); exit; }
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['project_id'])) {
    $project_id = (int)$_POST['project_id'];
    
    $stmt = $conn->prepare("SELECT project_file FROM projects WHERE id = ?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (!empty($row['project_file'])) {
            $filePath = '../uploads/projects/' . $row['project_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $upd = $conn->prepare("UPDATE projects SET project_file = NULL WHERE id = ?");
            $upd->bind_param("i", $project_id);
            $upd->execute();
            header("Location: view_projects.php?toast=file_deleted");
            exit;
        }
    }
}
header("Location: view_projects.php");
exit;
