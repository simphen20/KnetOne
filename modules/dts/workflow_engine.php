<?php
error_reporting(E_ALL);
ini_set('display_errors',1);

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../config/email_config.php';

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? '';
$user_responsibility = $_SESSION['responsibility'] ?? '';

$document_id = intval($_POST['document_id'] ?? 0);
$action = $_POST['action'] ?? '';
$comment = trim($_POST['comment'] ?? '');

if(!$document_id || !$action){
    echo json_encode([
        'status'=>'error',
        'message'=>'Invalid request'
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| GET DOCUMENT
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("SELECT * FROM dts_documents WHERE id=?");
$stmt->bind_param("i",$document_id);
$stmt->execute();
$doc = $stmt->get_result()->fetch_assoc();

if(!$doc){
    echo json_encode([
        'status'=>'error',
        'message'=>'Document not found'
    ]);
    exit;
}

$currentLevel = (int)$doc['current_level'];

/*
|--------------------------------------------------------------------------
| NOTIFICATION HELPER (SAFE - NO SCHEMA CHANGES)
|--------------------------------------------------------------------------
*/
function notify($conn, $user_id, $doc_id, $message, $type='info'){

    // only insert if table exists (prevents fatal errors)
    $check = $conn->query("SHOW TABLES LIKE 'dts_notifications'");

    if($check && $check->num_rows > 0){

        $stmt = $conn->prepare("
            INSERT INTO dts_notifications(user_id, document_id, message, is_read)
            VALUES(?,?,?,0)
        ");

        $stmt->bind_param("iis", $user_id, $doc_id, $message);
        $stmt->execute();
    }
}

/*
|--------------------------------------------------------------------------
| STRICT WORKFLOW RULES
|--------------------------------------------------------------------------
| 1 Officer → 2 HOD → 3 Finance/Admin → 4 Director
*/
function canApprove($level,$role,$resp){

    if($level == 1 && $resp == 'HOD') return true;

    if($level == 2 && in_array($role,['finance','admin'])) return true;

    if($level == 3 && $resp == 'Director') return true;

    if($level == 4 && $resp == 'Director') return true;

    return false;
}

/*
|--------------------------------------------------------------------------
| APPROVE
|--------------------------------------------------------------------------
*/
if($action == "approve"){

    if(!canApprove($currentLevel,$user_role,$user_responsibility)){
        echo json_encode([
            'status'=>'error',
            'message'=>'Not authorized for this level'
        ]);
        exit;
    }

    if($currentLevel < 4){
        $newLevel = $currentLevel + 1;
        $status = "Pending Level $newLevel";
    } else {
        $newLevel = 4;
        $status = "Fully Approved";
    }

    $update = $conn->prepare("
        UPDATE dts_documents
        SET current_level=?,
            status=?,
            workflow_status=?
        WHERE id=?
    ");

    $update->bind_param("issi",$newLevel,$status,$status,$document_id);
    $update->execute();

    // 🔔 NOTIFY
    notify(
        $conn,
        $user_id,
        $document_id,
        "Document #$document_id moved to Level $newLevel (Approved)"
    );
}

/*
|--------------------------------------------------------------------------
| REJECT
|--------------------------------------------------------------------------
*/
elseif($action == "reject"){

    $update = $conn->prepare("
        UPDATE dts_documents
        SET status='Rejected',
            workflow_status='Rejected'
        WHERE id=?
    ");

    $update->bind_param("i",$document_id);
    $update->execute();

    notify(
        $conn,
        $user_id,
        $document_id,
        "Document #$document_id has been REJECTED",
        "danger"
    );
}

/*
|--------------------------------------------------------------------------
| REVISION
|--------------------------------------------------------------------------
*/
elseif($action == "revise"){

    $update = $conn->prepare("
        UPDATE dts_documents
        SET status='Revision Requested',
            workflow_status='Revision Requested'
        WHERE id=?
    ");

    $update->bind_param("i",$document_id);
    $update->execute();

    notify(
        $conn,
        $user_id,
        $document_id,
        "Document #$document_id sent for REVISION",
        "warning"
    );
}

/*
|--------------------------------------------------------------------------
| WORKFLOW LOG (UNCHANGED - YOUR SYSTEM SAFE)
|--------------------------------------------------------------------------
*/
$log = $conn->prepare("
    INSERT INTO workflow_logs
    (document_id, action_by, action_type, comments, created_at)
    VALUES (?,?,?,?,NOW())
");

$log->bind_param("iiss",$document_id,$user_id,$action,$comment);
$log->execute();

/*
|--------------------------------------------------------------------------
| OPTIONAL EMAIL HOOK (SAFE PLACEHOLDER)
|--------------------------------------------------------------------------
*/
try {
    // You can later activate SMTP here
    // mail($email, "DTS Update", $message);
} catch(Exception $e){}

/*
|--------------------------------------------------------------------------
| RESPONSE
|--------------------------------------------------------------------------
*/
echo json_encode([
    'status'=>'success',
    'message'=>'Workflow updated successfully'
]);
?>