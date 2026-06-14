<?php
// Prevent any accidental whitespace or HTML generation before header actions
ob_start();

// Disable buffering and caching issues on local XAMPP environments
header('Content-Type: application/json');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Initialize clean system return format structure
$response = [
    'status' => 'error',
    'message' => 'An unexpected server processing error occurred.'
];

try {
    // 1. Verify User Session State Integrity
    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) {
        throw new Exception("Authentication failure: Please log in to complete this operation.");
    }

    // 2. Validate Post Variables Elements
    $doc_id = isset($_POST['document_id']) ? intval($_POST['document_id']) : 0;
    $doc_no = isset($_POST['document_no']) ? trim($_POST['document_no']) : '';
    $note   = isset($_POST['note']) ? trim($_POST['note']) : '';

    if ($doc_id <= 0 || empty($doc_no)) {
        throw new Exception("Structural missing or invalid parameter data fields.");
    }

    // 3. Confirm target Document actually exists inside the ledger
    $stmt = $conn->prepare("SELECT id, title, status FROM dts_documents WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $doc_id);
    $stmt->execute();
    $document_record = $stmt->get_result()->fetch_assoc();

    if (!$document_record) {
        throw new Exception("Target document index matching key could not be located.");
    }

    // 4. Validate System File Upload Status Check
    if (!isset($_FILES['revised_file']) || $_FILES['revised_file']['error'] !== UPLOAD_ERR_OK) {
        $errorCode = $_FILES['revised_file']['error'] ?? UPLOAD_ERR_NO_FILE;
        throw new Exception("File upload failed with operational system error code: " . $errorCode);
    }

    $file = $_FILES['revised_file'];
    
    // 5. Enforce Security Sanitization Checks on file properties
    $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_extensions)) {
        throw new Exception("Invalid file extension. Allowed file formats: " . implode(', ', $allowed_extensions));
    }

    if ($file['size'] > (15 * 1024 * 1024)) {
        throw new Exception("Transferred payload document body size exceeds authorized maximum boundary size limits (15MB).");
    }

    // 6. ABSOLUTE DISK PATH FOR XAMPP SERVER WRITES
    $target_dir = "C:/xampp/htdocs/KnetOne/uploads/dts/";
    
    // Fallback automatic folder creation layer if missing
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    // 7. Calculate Next Sequential Version Number for this specific Document ID
    $v_check = $conn->prepare("SELECT COUNT(*) as version_count FROM dts_document_revisions WHERE document_id = ?");
    $v_check->bind_param("i", $doc_id);
    $v_check->execute();
    $v_res = $v_check->get_result()->fetch_assoc();
    $next_version = intval($v_res['version_count'] ?? 0) + 1;

    // Form cleanly structured system storage name to bypass relative tracking file conflicts
    $clean_filename = "REV_DOC_" . $doc_id . "_V" . $next_version . "_" . time() . "." . $file_ext;
    $destination_path = $target_dir . $clean_filename;

    // 8. Atomic Execution File System Move Verification
    if (!move_uploaded_file($file['tmp_name'], $destination_path)) {
        throw new Exception("Unable to copy uploaded file stream onto local XAMPP storage path directory destination.");
    }

    // Start database structural write operations transaction
    $conn->begin_transaction();

    // 9. Insert into the isolated dynamic revision logging ledger (Keeps original file untouched)
    $rev_insert = $conn->prepare("INSERT INTO dts_document_revisions (document_id, version_number, attachment_name, uploaded_by, notes) VALUES (?, ?, ?, ?, ?)");
    $rev_insert->bind_param("iisis", $doc_id, $next_version, $clean_filename, $user_id, $note);
    if (!$rev_insert->execute()) {
        throw new Exception("Database tracking engine failed to append standard revision record entry row.");
    }

    // 10. Route parent documentation process status state to "Under Review"
    $update_stmt = $conn->prepare("UPDATE dts_documents SET status = 'Under Review' WHERE id = ?");
    $update_stmt->bind_param("i", $doc_id);
    if (!$update_stmt->execute()) {
        throw new Exception("System core tracking workflow status parameter compilation updates failed.");
    }

    // 11. Append System Activity Comment Log Item
    $system_generated_comment = "🔄 [REVISION UPLOADED]: Version " . $next_version . " has been successfully submitted. Summary: " . (!empty($note) ? $note : "An updated structural variation copy was added for validation routing.");
    
    $comment_stmt = $conn->prepare("INSERT INTO dts_comments (document_no, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
    $comment_stmt->bind_param("sis", $doc_no, $user_id, $system_generated_comment);
    if (!$comment_stmt->execute()) {
        throw new Exception("Audit tracking execution stream comments allocation failed.");
    }

    // 12. File transactional log entries safely to complete the run
    $conn->commit();

    $response['status'] = 'success';
    $response['message'] = "Version " . $next_version . " revision successfully applied, uploaded, and indexed.";

} catch (Exception $e) {
    // Rollback changes if process gets interrupted
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollback();
    }
    if (isset($destination_path) && file_exists($destination_path)) {
        unlink($destination_path);
    }
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
}

// Clean transmission generation out onto the stream standard pipeline
ob_end_clean();
echo json_encode($response);
exit;