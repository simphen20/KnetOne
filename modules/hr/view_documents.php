<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

/*
|--------------------------------------------------------------------------
| VALIDATE EMPLOYEE ID
|--------------------------------------------------------------------------
*/
if (!isset($_GET['id'])) {
    header("Location: employees.php");
    exit();
}

$employee_id = (int)$_GET['id'];

/*
|--------------------------------------------------------------------------
| FETCH EMPLOYEE
|--------------------------------------------------------------------------
*/
$employeeQuery = $conn->query("
    SELECT * 
    FROM hr_employees 
    WHERE id = $employee_id
");

if (!$employeeQuery || $employeeQuery->num_rows == 0) {
    header("Location: employees.php");
    exit();
}

$employee = $employeeQuery->fetch_assoc();


/*
|--------------------------------------------------------------------------
| DELETE DOCUMENT
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete_doc'])) {
    $doc_id = (int)$_GET['delete_doc'];

    $docQuery = $conn->query("
        SELECT * 
        FROM employee_documents 
        WHERE id = $doc_id 
        AND employee_id = $employee_id
    ");

    if ($docQuery && $docQuery->num_rows > 0) {
        $doc = $docQuery->fetch_assoc();

        // Delete physical file
        $filePath = "../../uploads/employee_documents/" . $doc['file_name'];

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Delete database record
        $conn->query("
            DELETE FROM employee_documents 
            WHERE id = $doc_id
        ");
    }

    header("Location: view_documents.php?id=$employee_id&msg=deleted");
    exit();
}


/*
|--------------------------------------------------------------------------
| FETCH DOCUMENTS
|--------------------------------------------------------------------------
*/
$documents = $conn->query("
    SELECT * 
    FROM employee_documents
    WHERE employee_id = $employee_id
    ORDER BY uploaded_at DESC
");

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="main-content">
    <div class="container-fluid p-4">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    Employee Documents
                </h3>
                <p class="text-muted mb-0">
                    <?= htmlspecialchars($employee['full_name']) ?> 
                    (<?= htmlspecialchars($employee['employee_id']) ?>)
                </p>
            </div>

            <a href="edit_employee.php?id=<?= $employee['id'] ?>" 
               class="btn btn-primary">
                <i class="fas fa-upload me-2"></i>
                Upload More Documents
            </a>
        </div>


        <!-- Alerts -->
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
            <div class="alert alert-success">
                Document deleted successfully.
            </div>
        <?php endif; ?>


        <!-- Employee Summary -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body">

                <div class="row">

                    <div class="col-md-3">
                        <small class="text-muted d-block">Department</small>
                        <strong><?= htmlspecialchars($employee['department']) ?></strong>
                    </div>

                    <div class="col-md-3">
                        <small class="text-muted d-block">Designation</small>
                        <strong><?= htmlspecialchars($employee['designation']) ?></strong>
                    </div>

                    <div class="col-md-3">
                        <small class="text-muted d-block">Status</small>
                        <strong><?= htmlspecialchars($employee['status']) ?></strong>
                    </div>

                    <div class="col-md-3">
                        <small class="text-muted d-block">Contract Net</small>
                        <strong><?= number_format($employee['net_salary']) ?></strong>
                    </div>

                </div>

            </div>
        </div>


        <!-- Documents Table -->
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom">
                <h5 class="mb-0 fw-bold">
                    Uploaded Files
                </h5>
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">

                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">#</th>
                                <th>Document Title</th>
                                <th>File Name</th>
                                <th>Uploaded Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php 
                            $count = 1;

                            if ($documents && $documents->num_rows > 0):
                                while($doc = $documents->fetch_assoc()):
                            ?>
                            <tr>

                                <td class="ps-4">
                                    <?= $count++ ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($doc['document_title']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="text-muted small">
                                        <?= htmlspecialchars($doc['file_name']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date("d M Y", strtotime($doc['uploaded_at'])) ?>
                                </td>

                                <td class="text-center">

                                    <div class="btn-group">

                                        <!-- View -->
                                        <a href="../../uploads/employee_documents/<?= $doc['file_name'] ?>"
                                           target="_blank"
                                           class="btn btn-sm btn-light border"
                                           title="View Document">
                                            <i class="fas fa-eye text-primary"></i>
                                        </a>

                                        <!-- Download -->
                                        <a href="../../uploads/employee_documents/<?= $doc['file_name'] ?>"
                                           download
                                           class="btn btn-sm btn-light border"
                                           title="Download Document">
                                            <i class="fas fa-download text-success"></i>
                                        </a>

                                        <!-- Delete -->
                                        <button class="btn btn-sm btn-light border"
                                                onclick="deleteDocument(<?= $doc['id'] ?>)"
                                                title="Delete Document">
                                            <i class="fas fa-trash text-danger"></i>
                                        </button>

                                    </div>

                                </td>

                            </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-folder-open fa-2x mb-3 d-block"></i>
                                    No documents uploaded for this employee.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>

                    </table>
                </div>

            </div>
        </div>


        <!-- Back Button -->
        <div class="mt-4">
            <a href="employees.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>
                Back to Staff Registry
            </a>
        </div>

    </div>
</div>


<script>
function deleteDocument(docId) {
    Swal.fire({
        title: 'Delete Document?',
        text: 'This file will be permanently removed.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Yes, Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 
                `view_documents.php?id=<?= $employee_id ?>&delete_doc=${docId}`;
        }
    });
}
</script>


<style>
.rounded-4 {
    border-radius: 1rem !important;
}

.table thead th {
    border-bottom: none;
}

.btn-light:hover {
    background: #f8f9fa;
}
</style>

<?php include '../../includes/footer.php'; ?>