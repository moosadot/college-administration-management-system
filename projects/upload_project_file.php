<?php
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) { header("Location: ../index.php"); exit; }
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['project_id'])) {
    $project_id = (int)$_POST['project_id'];
    
    if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/projects/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $tempPath = $_FILES['project_file']['tmp_name'];
        // Generate a safe unique filename avoiding spaces and irregular chars
        $baseName = preg_replace("/[^a-zA-Z0-9\.\-_]/", "_", basename($_FILES['project_file']['name']));
        $fileName = time() . '_' . $baseName;
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($tempPath, $targetPath)) {
            $stmt = $conn->prepare("UPDATE projects SET project_file = ? WHERE id = ?");
            $stmt->bind_param("si", $fileName, $project_id);
            $stmt->execute();
            header("Location: view_projects.php?toast=uploaded");
            exit;
        } else {
            header("Location: view_projects.php?toast=upload_failed");
            exit;
        }
    } else {
        header("Location: view_projects.php?toast=no_file");
        exit;
    }
}
header("Location: view_projects.php");
exit;
