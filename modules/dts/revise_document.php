<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$id = $_GET['id'];

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT * FROM dts_documents
    WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

$doc = $stmt->get_result()->fetch_assoc();

if(!$doc){
    die("Document not found");
}

if($_SERVER['REQUEST_METHOD']=="POST"){

    $title = $_POST['title'];
    $comment = $_POST['comment'];

    /*
    SAVE CURRENT VERSION
    */
    $saveVersion = $conn->prepare("
        INSERT INTO dts_document_versions(
            document_id,
            version_no,
            title,
            attachment,
            comments,
            modified_by
        )
        VALUES(?,?,?,?,?,?)
    ");

    $saveVersion->bind_param(
        "iisssi",
        $id,
        $doc['version_no'],
        $doc['title'],
        $doc['attachment'],
        $doc['comments'],
        $user_id
    );

    $saveVersion->execute();

    $newVersion = $doc['version_no'] + 1;

    $update = $conn->prepare("
        UPDATE dts_documents
        SET title=?,
            version_no=?,
            revision_status='Revised',
            status='Pending',
            workflow_status='Resubmitted',
            current_level=1,
            last_modified_by=?,
            last_modified_at=NOW()
        WHERE id=?
    ");

    $update->bind_param(
        "siii",
        $title,
        $newVersion,
        $user_id,
        $id
    );

    $update->execute();

    header("Location: inbox.php");
}
?>