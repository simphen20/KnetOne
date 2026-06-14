<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../config/email_config.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$success = "";
$error = "";

/*
|--------------------------------------------------------------------------
| FETCH DYNAMIC DEPARTMENTS FROM DATABASE
|--------------------------------------------------------------------------
*/
$dept_query = "SELECT id, dept_name FROM departments WHERE status = 'Active' ORDER BY dept_name ASC";
$dept_result = $conn->query($dept_query);

$departments_list = [];
if ($dept_result) {
    while ($row = $dept_result->fetch_assoc()) {
        $departments_list[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| FETCH ACTIVE USERS
|--------------------------------------------------------------------------
*/
$users_result = $conn->query("
    SELECT id, full_name, email, department
    FROM users
    WHERE status='active'
    ORDER BY full_name ASC
");

$active_users = [];
if ($users_result) {
    while ($row = $users_result->fetch_assoc()) {
        $active_users[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| GENERATE DOC NUMBER
|--------------------------------------------------------------------------
*/
function generateDocNo($conn)
{
    $year = date('Y');

    $res = $conn->query("SELECT COUNT(*) total FROM dts_documents");
    $row = $res->fetch_assoc();

    return "DTS-$year-" . str_pad(($row['total'] + 1), 5, "0", STR_PAD_LEFT);
}

$document_no = generateDocNo($conn);

/*
|--------------------------------------------------------------------------
| SUBMIT DOCUMENT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['save_employee'])) {

    $document_no   = trim($_POST['document_no'] ?? '');
    $title         = trim($_POST['title'] ?? '');
    $category      = trim($_POST['category'] ?? '');
    $department    = trim($_POST['assigned_dept'] ?? '');
    $priority      = trim($_POST['priority'] ?? '');
    $assigned_to   = trim($_POST['assigned_to'] ?? '');
    $comment       = trim($_POST['comment'] ?? '');

    $created_by = $_SESSION['user_id'];
    $sender     = $_SESSION['full_name'];

    $missing = [];

    if(empty($title)) $missing[] = "Title";
    if(empty($category)) $missing[] = "Category";
    if(empty($department)) $missing[] = "Department";
    if(empty($priority)) $missing[] = "Priority";
    if(empty($assigned_to)) $missing[] = "Recipient";

    if(!empty($missing)){
        $error = "Missing required field(s): " . implode(", ", $missing);
    }

    /*
    |--------------------------------------------------------------------------
    | FILE UPLOAD
    |--------------------------------------------------------------------------
    */
    $file_name = NULL;

    if(!$error && !empty($_FILES['attachment']['name'])){
        $allowed = ['pdf','doc','docx','jpg','jpeg','png'];
        $file = $_FILES['attachment'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if(!in_array($ext,$allowed)){
            $error = "Invalid file format.";
        }else{
            $uploadDir = "../../uploads/dts/";
            if(!is_dir($uploadDir)){
                mkdir($uploadDir,0777,true);
            }

            $file_name = "dts_" . time() . "_" . rand(1000,9999) . "." . $ext;
            if(!move_uploaded_file($file['tmp_name'],$uploadDir.$file_name)){
                $error = "File upload failed.";
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT DOCUMENT
    |--------------------------------------------------------------------------
    */
    if(!$error){
        $status = "Pending";
        $current_level = 1;
        $workflow_state = "CREATED";
        $workflow_status = "Pending";
        $date_received = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("
            INSERT INTO dts_documents (
                document_no, title, category, sender, assigned_dept, 
                priority, status, attachment, date_received, 
                current_level, submitted_by, assigned_to, workflow_state, workflow_status
            )
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");

        if(!$stmt){
            die("SQL Error: ".$conn->error);
        }

        $stmt->bind_param(
            "sssssssssiisss",
            $document_no, $title, $category, $sender, $department,
            $priority, $status, $file_name, $date_received,
            $current_level, $created_by, $assigned_to, $workflow_state, $workflow_status
        );

        if($stmt->execute()){
            $doc_id = $stmt->insert_id;

            // Workflow Log
            $log = $conn->prepare("
                INSERT INTO dts_workflow_log (document_id, performed_by, assigned_to, action, target_level, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            if($log){
                $action_type = "Created & Sent";
                $log->bind_param("iiisi", $doc_id, $created_by, $assigned_to, $action_type, $current_level);
                $log->execute();
            }

            // Email Notification
            $recipientQuery = $conn->prepare("SELECT full_name, email FROM users WHERE id=?");
            if($recipientQuery){
                $recipientQuery->bind_param("i", $assigned_to);
                $recipientQuery->execute();
                $recipient = $recipientQuery->get_result()->fetch_assoc();

                if($recipient && !empty($recipient['email'])){
                    $subject = "New Document Assigned - No: " . $document_no;
                    $message = "
                        Hello {$recipient['full_name']},<br><br>
                        A document has been assigned to you.<br><br>
                        <b>Document No:</b> {$document_no}<br>
                        <b>Title:</b> {$title}<br>
                        <b>Category:</b> {$category}<br>
                        <b>Priority:</b> {$priority}<br><br>
                        <b>Comment:</b><br>{$comment}
                    ";
                    sendWorkflowEmail($recipient['email'], $recipient['full_name'], $subject, $message);
                }
            }

            $success = "Document uploaded and sent successfully.";
            $document_no = generateDocNo($conn);
        }else{
            $error = "Database insert failed: ".$stmt->error;
        }
    }
}

// Comprehensive Category Array
$categories = [
    "Financial Documents" => [
        "Invoice", "Purchase Order (PO)", "Receipt", "Quotation / Proforma Invoice", 
        "Expense Claim / Reimbursement", "Payment Voucher", "Tax Clearance / Certificate", 
        "Audit Report", "Financial Statement", "Budget Plan"
    ],
    "Legal & Contracts" => [
        "Employee Contract", "Vendor / Supplier Contract", "Non-Disclosure Agreement (NDA)", 
        "Service Level Agreement (SLA)", "Lease / Rental Agreement", "Memorandum of Understanding (MOU)", 
        "Legal Notice / Power of Attorney"
    ],
    "Internal Communications" => [
        "Memo", "Internal Circular", "Official Letter (Incoming)", "Official Letter (Outgoing)", 
        "Meeting Minutes (MoM)", "Board Resolution", "Policy Document / Handbook"
    ],
    "Human Resources" => [
        "Leave Request Application", "Performance Appraisal", "Resignation Letter", 
        "Offer Letter", "Training Certificate", "Incident Report"
    ],
    "Operations & Technical" => [
        "Project Proposal", "Progress / Status Report", "Technical Specification", 
        "Inventory / Stock Report", "Shipping Manifest / Delivery Note"
    ]
];
?>

<div class="main-content">
    <div class="container-fluid p-4">

        <div class="row">
            <div class="col-lg-10 mx-auto">
                <h3 class="mb-4 fw-bold text-dark"><i class="fas fa-file-medical me-2 text-primary"></i>Create Document</h3>

                <?php if($success): ?>
                <div class="alert alert-success border-0 shadow-sm mb-4">
                    <i class="fas fa-check-circle me-2"></i><?= $success ?>
                </div>
                <?php endif; ?>

                <?php if($error): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-4">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                </div>
                <?php endif; ?>

                <div class="card border-0 shadow rounded-4 overflow-hidden mb-4">
                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-paper-plane me-2"></i>Document Dispatch Form</h5>
                    </div>
                    <div class="card-body p-4">

                        <form method="POST" enctype="multipart/form-data">
                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Document Number</label>
                                    <input type="text" name="document_no" value="<?= $document_no ?>" class="form-control bg-light text-muted fw-mono" readonly>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Document Title</label>
                                    <input type="text" name="title" class="form-control" placeholder="e.g., Q3 Vendor Logistics Agreement" required>
                                </div>

                                <!-- Searchable Document Category Field -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Document Category</label>
                                    <div class="dropdown-search-container position-relative">
                                        <input type="text" id="categorySearchInput" class="form-control mb-1" placeholder="🔍 Type to search categories..." autocomplete="off">
                                        <select name="category" id="categorySelect" class="form-select" size="6" required>
                                            <option value="" disabled selected class="text-muted">-- Select Category --</option>
                                            <?php foreach ($categories as $group => $items): ?>
                                                <optgroup label="<?= htmlspecialchars($group) ?>">
                                                    <?php foreach ($items as $item): ?>
                                                        <option value="<?= htmlspecialchars($item) ?>"><?= htmlspecialchars($item) ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Department Destination</label>
                                    <select name="assigned_dept" class="form-select" required>
                                        <option value="">-- Select Destination Department --</option>
                                        <?php if (!empty($departments_list)): ?>
                                            <?php foreach ($departments_list as $dept): ?>
                                                <option value="<?= htmlspecialchars($dept['dept_name']) ?>"><?= htmlspecialchars($dept['dept_name']) ?></option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>No active departments found</option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Priority Level</label>
                                    <select name="priority" class="form-select" required>
                                        <option value="">-- Select Priority --</option>
                                        <option value="Low">🟢 Low</option>
                                        <option value="Medium">🟡 Medium</option>
                                        <option value="High">🟠 High</option>
                                        <option value="Urgent">🔴 Urgent</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Assign Recipient To</label>
                                    <select name="assigned_to" class="form-select" required>
                                        <option value="">-- Select Recipient --</option>
                                        <?php foreach($active_users as $u): ?>
                                            <option value="<?= $u['id'] ?>">
                                                <?= htmlspecialchars($u['full_name']) ?> (<?= htmlspecialchars($u['department']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold">Comments / Workflow Notes</label>
                                    <textarea name="comment" class="form-control" rows="3" placeholder="Provide context or instructions regarding this document submission..."></textarea>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold">File Attachment <span class="text-muted fw-normal">(PDF, DOC, DOCX, JPG, PNG)</span></label>
                                    <input type="file" name="attachment" class="form-control">
                                </div>

                            </div>

                            <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">
                                    <i class="fas fa-paper-plane me-2"></i>Dispatch Document
                                </button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
.rounded-4 { border-radius: 1rem !important; }
.fw-mono { font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
.form-control:focus, .form-select:focus { box-shadow: none; border-color: #0d6efd; }
/* Clean styling for the scrollable listbox */
#categorySelect {
    overflow-y: auto;
    border-top-left-radius: 0;
    border-top-right-radius: 0;
}
#categorySearchInput {
    border-bottom-left-radius: 0;
    border-bottom-right-radius: 0;
    border-bottom: 1px dashed #dee2e6;
}
optgroup {
    font-weight: 700;
    color: #495057;
    background-color: #f8f9fa;
    padding: 5px 0;
}
optgroup option {
    font-weight: 400;
    color: #212529;
    padding-left: 15px;
    background-color: #fff;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const searchInput = document.getElementById("categorySearchInput");
    const selectBox = document.getElementById("categorySelect");
    const optgroups = selectBox.getElementsByTagName("optgroup");

    searchInput.addEventListener("input", function() {
        const filter = searchInput.value.toLowerCase();
        
        for (let i = 0; i < optgroups.length; i++) {
            const options = optgroups[i].getElementsByTagName("option");
            let groupHasMatch = false;

            for (let j = 0; j < options.length; j++) {
                const txtValue = options[j].textContent || options[j].innerText;
                if (txtValue.toLowerCase().indexOf(filter) > -1) {
                    options[j].style.display = "";
                    groupHasMatch = true;
                } else {
                    options[j].style.display = "none";
                }
            }

            // Hide the entire optgroup header if no elements inside match
            if (groupHasMatch) {
                optgroups[i].style.display = "";
            } else {
                optgroups[i].style.display = "none";
            }
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>