<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary">
            <i class="fas fa-project-diagram me-2"></i> Document Approval Workflow
        </h3>
        <small class="text-muted">
            Standard enterprise approval flow (MMI CFMS DTS Engine)
        </small>
    </div>

    <span class="badge bg-dark px-3 py-2">
        SAP-Style Workflow Model
    </span>
</div>

<!-- FLOW STEPS -->
<div class="row g-4">

    <!-- LEVEL 1 -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-user fa-2x text-info"></i>
                </div>
                <h6 class="fw-bold">Level 1</h6>
                <h5 class="text-info">Department Officer</h5>
                <hr>
                <small class="text-muted">
                    • Document creation<br>
                    • Initial validation<br>
                    • Submission to HOD
                </small>
            </div>
        </div>
    </div>

    <!-- LEVEL 2 -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-user-tie fa-2x text-warning"></i>
                </div>
                <h6 class="fw-bold">Level 2</h6>
                <h5 class="text-warning">Head of Department</h5>
                <hr>
                <small class="text-muted">
                    • Review submission<br>
                    • Approve / Reject<br>
                    • Forward to Finance/Admin
                </small>
            </div>
        </div>
    </div>

    <!-- LEVEL 3 -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-calculator fa-2x text-success"></i>
                </div>
                <h6 class="fw-bold">Level 3</h6>
                <h5 class="text-success">Finance / Admin</h5>
                <hr>
                <small class="text-muted">
                    • Budget validation<br>
                    • Compliance check<br>
                    • Financial approval routing
                </small>
            </div>
        </div>
    </div>

    <!-- LEVEL 4 -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-crown fa-2x text-danger"></i>
                </div>
                <h6 class="fw-bold">Level 4</h6>
                <h5 class="text-danger">Director</h5>
                <hr>
                <small class="text-muted">
                    • Final approval authority<br>
                    • Reject / Approve final release<br>
                    • System closure
                </small>
            </div>
        </div>
    </div>

</div>

<!-- FLOW DIAGRAM -->
<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-bold text-muted">
            Workflow Process Overview
        </h6>
    </div>

    <div class="card-body text-center">

        <div class="d-flex justify-content-center align-items-center flex-wrap gap-3">

            <span class="badge bg-info p-3">Department Officer</span>
            <i class="fas fa-arrow-right text-muted"></i>

            <span class="badge bg-warning text-dark p-3">HOD Review</span>
            <i class="fas fa-arrow-right text-muted"></i>

            <span class="badge bg-success p-3">Finance Check</span>
            <i class="fas fa-arrow-right text-muted"></i>

            <span class="badge bg-danger p-3">Director Approval</span>

        </div>

        <hr>

        <p class="text-muted small">
            All documents must pass sequential approval levels before final system posting.
            Any rejection returns the document to previous level with audit logging.
        </p>

    </div>
</div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>