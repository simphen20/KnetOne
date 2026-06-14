<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$document_id = intval($_POST['document_id'] ?? 0);
$comment     = trim($_POST['comment'] ?? '');
$user_id     = $_SESSION['user_id'] ?? 0;

if (!$document_id || !$comment) {
    echo json_encode(["status" => "error", "message" => "Missing data"]);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO dts_comments
    (document_id, user_id, comment)
    VALUES (?, ?, ?)
");

if (!$stmt) {
    echo json_encode(["status" => "error", "message" => $conn->error]);
    exit;
}

$stmt->bind_param("iis", $document_id, $user_id, $comment);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => "Insert failed"]);
}