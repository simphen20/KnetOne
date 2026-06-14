<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
*/
$uploadDir = "C:/xampp/htdocs/mmi_cfms/uploads/hr_documents/";

/*
|--------------------------------------------------------------------------
| CREATE FOLDER IF NOT EXISTS
|--------------------------------------------------------------------------
*/
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

/*
|--------------------------------------------------------------------------
| HANDLE UPLOAD
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $related_id = intval($_POST['related_id']); // budget id or employee id
    $module = mysqli_real_escape_string($conn, $_POST['module']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);

    if (empty($title)) {
        die("Document title is required.");
    }

    if (!isset($_FILES['document']) || $_FILES['document']['error'] != 0) {
        die("File upload failed or no file selected.");
    }

    $file = $_FILES['document'];

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */
    $allowedTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];

    if (!in_array($file['type'], $allowedTypes)) {
        die("Invalid file type. Only PDF, JPG, PNG, DOC, DOCX allowed.");
    }

    if ($file['size'] > 10 * 1024 * 1024) {
        die("File too large. Max 10MB allowed.");
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE FILE NAME
    |--------------------------------------------------------------------------
    */
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safeName = "DOC_" . $related_id . "_" . time() . "_" . rand(1000, 9999) . "." . $ext;

    $fullPath = $uploadDir . $safeName;

    /*
    |--------------------------------------------------------------------------
    | MOVE FILE
    |--------------------------------------------------------------------------
    */
    if (move_uploaded_file($file['tmp_name'], $fullPath)) {

        $stmt = $conn->prepare("
            INSERT INTO hr_documents 
            (related_id, module, title, file_name, file_path, file_type)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $relativePath = "uploads/hr_documents/" . $safeName;

        $stmt->bind_param(
            "isssss",
            $related_id,
            $module,
            $title,
            $safeName,
            $relativePath,
            $file['type']
        );

        if ($stmt->execute()) {
            header("Location: view_documents.php?id=$related_id&msg=uploaded");
            exit();
        } else {
            die("Database error: " . $conn->error);
        }

    } else {
        die("Failed to move uploaded file.");
    }
}