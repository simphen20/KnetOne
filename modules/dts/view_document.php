<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if(!$id || $id <= 0){
    die("Invalid document ID");
}

// 1. Fetch Original Document Info safely
$stmt = $conn->prepare("
    SELECT d.*, u.full_name as assigned_user
    FROM dts_documents d
    LEFT JOIN users u ON d.assigned_user = u.id
    WHERE d.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$doc = $stmt->get_result()->fetch_assoc();

if(!$doc){
    die("Document not found");
}

// 2. Clear out any local connection cache and pull the absolute freshest revision record
$conn->query("RESET QUERY CACHE"); 
$rev_stmt = $conn->prepare("
    SELECT attachment_name, version_number 
    FROM dts_document_revisions 
    WHERE document_id = ? 
    ORDER BY id DESC LIMIT 1
");
$rev_stmt->bind_param("i", $id);
$rev_stmt->execute();
$latest_revision = $rev_stmt->get_result()->fetch_assoc();

/*
|--------------------------------------------------------------------------
| COMMENTS & WORKFLOW TRACKING
|--------------------------------------------------------------------------
*/
$comments = [];
$cq = $conn->prepare("
    SELECT 
        dc.*, 
        u.full_name AS comment_author,
        COALESCE(u.full_name, 'System User (ID: ' || dc.user_id || ')') as fallback_name
    FROM dts_comments dc
    LEFT JOIN users u ON dc.user_id = u.id
    WHERE dc.document_no = ?
    ORDER BY dc.created_at DESC
");
$cq->bind_param("s", $doc['document_no']);
$cq->execute();
$res = $cq->get_result();

while($row = $res->fetch_assoc()){
    $comments[] = $row;
}

/*
|--------------------------------------------------------------------------
| DYNAMIC STATUS COLOR MAPPER
|--------------------------------------------------------------------------
*/
$status_clean = trim($doc['status'] ?? '');
$badge_color = "bg-secondary text-white"; 

if (stripos($status_clean, 'Fully Approved') !== false || stripos($status_clean, 'Approved') !== false) {
    $badge_color = "bg-success text-white";
} elseif (stripos($status_clean, 'Rejected') !== false) {
    $badge_color = "bg-danger text-white";
} elseif (stripos($status_clean, 'Revision') !== false || stripos($status_clean, 'Revise') !== false) {
    $badge_color = "bg-warning text-dark";
} elseif (stripos($status_clean, 'Level 1') !== false) {
    $badge_color = "bg-primary text-white";
} elseif (stripos($status_clean, 'Level 2') !== false) {
    $badge_color = "bg-info text-dark";
} elseif (stripos($status_clean, 'Level 3') !== false) {
    $badge_color = "bg-dark text-white";
} elseif (stripos($status_clean, 'Pending') !== false) {
    $badge_color = "bg-info text-dark";
}
?>

<div class="main-content p-4">
<div class="container-fluid">

<h3>Document Review</h3>

<div class="card mb-3">
<div class="card-body">

    <h4><?= htmlspecialchars($doc['title']) ?></h4>
    <p><b>Document No:</b> <?= htmlspecialchars($doc['document_no']) ?></p>

    <p>
        <b>Status:</b> 
        <span class="badge <?= $badge_color ?> px-3 py-2 fs-6 rounded">
            <?= htmlspecialchars($status_clean) ?>
        </span>
    </p>

    <p><b>Priority:</b> <?= htmlspecialchars($doc['priority']) ?></p>
    <p><b>Department:</b> <?= htmlspecialchars($doc['assigned_dept']) ?></p>

    <!-- ACTION BUTTON GROUP -->
    <div class="d-flex flex-wrap gap-2 mt-3 p-3 bg-light rounded border">
        
        <!-- Button 1: Original File uploaded by Creator -->
        <?php if(!empty($doc['attachment'])): ?>
        <a class="btn btn-primary btn-sm px-3"
           href="/KnetOne/uploads/dts/<?= urlencode($doc['attachment']) ?>"
           target="_blank">
           <i class="bi bi-file-earmark-lock"></i> View Original Version
        </a>
        <?php else: ?>
        <button class="btn btn-secondary btn-sm px-3" disabled>No Original File</button>
        <?php endif; ?>

        <!-- Button 2: Dynamic Revised Version File Check Logic -->
        <?php if(is_array($latest_revision) && !empty($latest_revision['attachment_name'])): ?>
        <a class="btn btn-success btn-sm px-3"
           href="/KnetOne/uploads/dts/<?= urlencode($latest_revision['attachment_name']) ?>"
           target="_blank">
           <i class="bi bi-file-earmark-arrow-up"></i> View Revised Version (v<?= intval($latest_revision['version_number']) ?>)
        </a>
        <?php else: ?>
        <button class="btn btn-outline-secondary btn-sm px-3" disabled id="revised_disabled_btn">
            <i class="bi bi-slash-circle"></i> No Revisions Uploaded Yet
        </button>
        <?php endif; ?>

        <!-- Form Action Trigger: Upload a new revision -->
        <button class="btn btn-warning btn-sm px-3 fw-bold text-dark ms-auto" data-bs-toggle="modal" data-bs-target="#revisionModal">
            <i class="bi bi-cloud-upload"></i> Upload New Revision
        </button>
    </div>

</div>
</div>

<div class="row">
<!-- COMMENTS SECTION -->
<div class="col-md-8">
<div class="card">
<div class="card-header fw-bold">Workflow Comments</div>
<div class="card-body">
<?php if(count($comments)): ?>
    <?php foreach($comments as $c): ?>
        <div class="border-bottom mb-2 pb-2">
            <b class="text-primary">
                <?= htmlspecialchars(!empty($c['comment_author']) ? $c['comment_author'] : (!empty($c['fallback_name']) ? $c['fallback_name'] : 'Authenticated User (ID: '.$c['user_id'].')')) ?>
            </b>
            <small class="float-end text-muted"><?= date('Y-m-d H:i:s', strtotime($c['created_at'])) ?></small>
            <p class="mb-0 mt-1 text-dark"><?= htmlspecialchars($c['comment']) ?></p>
        </div>
    <?php endforeach; ?>
<?php else: ?>
<p class="text-muted">No comments yet</p>
<?php endif; ?>
</div>
</div>
</div>

<!-- ACTIONS ENGINE -->
<div class="col-md-4">
<div class="card">
<div class="card-header fw-bold">Review Actions</div>
<div class="card-body">
<div class="mb-3">
    <label class="form-label fw-bold">Add Comment</label>
    <textarea id="comment" class="form-control" rows="3" placeholder="Write your comments here..."></textarea>
</div>
<?php if(isset($doc['current_level']) && $doc['current_level'] == 4): ?>
<div class="mb-3">
    <label class="form-label fw-bold">Upload Signature File</label>
    <input type="file" id="signature" class="form-control">
</div>
<?php endif; ?>
<button class="btn btn-secondary w-100 mb-3" onclick="send('comment_only')">
    <i class="bi bi-chat-text"></i> Save Comment Only
</button>
<hr>
<button class="btn btn-success w-100 mb-2" onclick="send('approve')">Approve Document</button>
<button class="btn btn-danger w-100 mb-2" onclick="send('reject')">Reject Document</button>
<button class="btn btn-warning w-100" onclick="send('revise')">Request Revision</button>
</div>
</div>
</div>
</div>

</div>
</div>

<!-- REVISION UPLOAD MODAL -->
<div class="modal fade" id="revisionModal" tabindex="-1" aria-labelledby="revisionModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="revisionModalLabel">Upload Revised Version</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="revisionForm" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label fw-bold">Select Updated Document File</label>
                <input type="file" id="revised_file" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Revision Summary / Note</label>
                <textarea id="revision_note" class="form-control" rows="3" placeholder="What updates were made in this version?"></textarea>
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-warning fw-bold text-dark" onclick="uploadRevisionSubmit()">Upload Revision File</button>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function send(action){
    let commentVal = $("#comment").val().trim();
    if(action === 'comment_only' && commentVal === "") {
        Swal.fire("Warning", "Please type a comment before saving.", "warning");
        return;
    }
    let targetUrl = (action === 'comment_only') ? "save_review_comment.php" : "workflow_engine.php";
    let formData = new FormData();
    formData.append("document_id", <?= $doc['id'] ?>);
    formData.append("document_no", "<?= htmlspecialchars($doc['document_no']) ?>");
    formData.append("action", action);
    formData.append("comment", commentVal);

    let sig = $("#signature")[0];
    if(sig && sig.files.length > 0){ formData.append("signature", sig.files[0]); }

    $.ajax({
        url: targetUrl,
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function(res){
            try {
                let r = (typeof res === "object") ? res : JSON.parse(res);
                if(r.status === "success"){
                    Swal.fire("Success", r.message, "success");
                    setTimeout(() => { window.location.replace(window.location.href); }, 1000);
                } else { Swal.fire("Error", r.message, "error"); }
            } catch(e) { Swal.fire("Error", "Parsing error.", "error"); }
        }
    });
}

function uploadRevisionSubmit() {
    let fileInput = $("#revised_file")[0];
    let noteVal = $("#revision_note").val().trim();

    if (fileInput.files.length === 0) {
        Swal.fire("Warning", "Please choose a file to upload.", "warning");
        return;
    }

    let formData = new FormData();
    formData.append("document_id", <?= intval($doc['id']) ?>);
    formData.append("document_no", "<?= htmlspecialchars($doc['document_no']) ?>");
    formData.append("revised_file", fileInput.files[0]);
    formData.append("note", noteVal);

    Swal.fire({
        title: 'Uploading...',
        text: 'Please wait while the revision file transfers.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    $.ajax({
        url: "upload_revision.php",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function(res) {
            try {
                let r = (typeof res === "object") ? res : JSON.parse(res);
                if (r.status === "success") {
                    Swal.fire({
                        title: "Uploaded!",
                        text: r.message,
                        icon: "success"
                    }).then(() => {
                        window.location.replace(window.location.href);
                    });
                } else { 
                    Swal.fire("Error", r.message, "error"); 
                }
            } catch (e) { 
                Swal.fire("Error", "Unexpected processing response formatting error.", "error"); 
            }
        },
        error: function() { 
            Swal.fire("Error", "Upload processing failure encountered.", "error"); 
        }
    });
}
</script>
<?php include '../../includes/footer.php'; ?>