<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$document_id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT c.*, u.full_name
    FROM dts_comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.document_id = ?
    ORDER BY c.created_at DESC
");

$stmt->bind_param("i", $document_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<div class='text-muted text-center'>No comments yet</div>";
    exit;
}

while ($row = $result->fetch_assoc()) {

    echo "
    <div class='border-bottom mb-2 pb-2'>
        <strong>{$row['full_name']}</strong>
        <small class='text-muted float-end'>{$row['created_at']}</small>
        <br>
        " . nl2br(htmlspecialchars($row['comment'])) . "
    </div>
    ";
}