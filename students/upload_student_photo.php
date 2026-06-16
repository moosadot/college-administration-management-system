<?php
session_start();
if (!isset($_SESSION['admin'])) { http_response_code(403); exit; }
include '../db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_id'])) {
    $sid = mysqli_real_escape_string($conn, $_POST['student_id']);
    
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/students/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $baseName = preg_replace("/[^a-zA-Z0-9\.\-_]/", "_", basename($_FILES['profile_image']['name']));
        $fileName = time() . '_' . $baseName;
        
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadDir . $fileName)) {
            // Get old file to delete
            $q = mysqli_query($conn, "SELECT profile_image FROM students WHERE student_id='$sid'");
            $old = mysqli_fetch_assoc($q);
            if ($old && !empty($old['profile_image'])) {
                $oldPath = $uploadDir . $old['profile_image'];
                if (file_exists($oldPath)) unlink($oldPath);
            }
            
            // Save new
            mysqli_query($conn, "UPDATE students SET profile_image='$fileName' WHERE student_id='$sid'");
            echo json_encode(['success' => true, 'new_src' => '../uploads/students/' . $fileName]);
            exit;
        }
    }
}
echo json_encode(['success' => false]);
exit;
