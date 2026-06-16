<?php
session_start();
if (!isset($_SESSION['admin'])) { http_response_code(403); exit; }
include '../db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $field = isset($_POST['field']) ? $_POST['field'] : '';
    $value = isset($_POST['value']) ? $_POST['value'] : '';

    if ($id > 0 && in_array($field, ['name', 'course'])) {
        $stmt = $conn->prepare("UPDATE students SET $field = ? WHERE id = ?");
        $stmt->bind_param("si", $value, $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
            exit;
        }
    }
}
echo json_encode(['success' => false]);
exit;
