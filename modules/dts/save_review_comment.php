<?php
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$user_id = $_SESSION['user_id'] ?? null;
$document_no = trim($_POST['document_no'] ?? '');
$comment = trim($_POST['comment'] ?? '');
$action = $_POST['action'] ?? '';

if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Session expired. Please log in again.']);
    exit;
}

if ($action !== 'comment_only' || empty($document_no) || empty($comment)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data payload submitted.']);
    exit;
}

// Direct targeted query matching your exact dts_comments schema layout
$stmt = $conn->prepare("INSERT INTO dts_comments (document_no, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");

if ($stmt) {
    $stmt->bind_param("sis", $document_no, $user_id, $comment);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Comment successfully saved!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database failure: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'SQL Precompilation failed: ' . $conn->error]);
}
exit;