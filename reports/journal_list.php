<?php
// reports/journal_list.php

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!has_permission('gl_view')) {
    die("Access Denied.");
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-primary">
                    <i class="fas fa-book me-2"></i> Journal Report
                </h2>
                <p class="text-muted mb-0">
                    All posted journal entries
                </p>
            </div>
        </div>

        <!-- Journal Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Reference</th>
                                <th>Date</th>
                                <th>Full Name</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Credit</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $sql = "
                                SELECT 
                                    j.*,
                                    COALESCE(SUM(l.debit),0) AS total_debit,
                                    COALESCE(SUM(l.credit),0) AS total_credit
                                FROM journals j
                                LEFT JOIN journal_lines l 
                                    ON j.id = l.journal_id
                                GROUP BY j.id
                                ORDER BY j.id DESC
                            ";

                            $result = $conn->query($sql);

                            if ($result && $result->num_rows > 0):
                                $i = 1;

                                while ($row = $result->fetch_assoc()):
                            ?>
                                <tr>
                                    <!-- Row Number -->
                                    <td><?= $i++ ?></td>

                                    <!-- Journal Reference -->
                                    <td>
                                        <span class="badge bg-dark">
                                            <?= htmlspecialchars($row['journal_reference']) ?>
                                        </span>
                                    </td>

                                    <!-- Date -->
                                    <td>
                                        <?= date('d M Y', strtotime($row['journal_date'])) ?>
                                    </td>

                                    <!-- Full Name -->
                                    <td>
                                        <strong>
                                            <?= !empty($row['full_name']) 
                                                ? htmlspecialchars($row['full_name']) 
                                                : '<span class="text-muted">N/A</span>' ?>
                                        </strong>
                                    </td>

                                    <!-- Debit -->
                                    <td class="text-end text-primary fw-bold">
                                        <?= number_format($row['total_debit'], 2) ?>
                                    </td>

                                    <!-- Credit -->
                                    <td class="text-end text-danger fw-bold">
                                        <?= number_format($row['total_credit'], 2) ?>
                                    </td>

                                    <!-- Status -->
                                    <td>
                                        <?php
                                        $statusClass = ($row['status'] == 'posted') 
                                            ? 'success' 
                                            : 'warning';
                                        ?>
                                        <span class="badge bg-<?= $statusClass ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td class="text-center">
                                        <button 
                                            class="btn btn-sm btn-primary"
                                            onclick="viewJournal(<?= $row['id'] ?>)">
                                            
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>

                            <?php 
                                endwhile; 
                            else: 
                            ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        No journal entries found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>
</div>


<!-- Journal Details Modal -->
<div class="modal fade" id="journalModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    Journal Details
                </h5>

                <button 
                    class="btn-close btn-close-white" 
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body" id="journalModalBody">
                <div class="text-center p-4">
                    <div class="spinner-border text-primary"></div>
                </div>
            </div>

        </div>
    </div>
</div>


<script>
function viewJournal(id) {
    const modal = new bootstrap.Modal(
        document.getElementById('journalModal')
    );

    modal.show();

    document.getElementById('journalModalBody').innerHTML = `
        <div class="text-center p-4">
            <div class="spinner-border text-primary"></div>
        </div>
    `;

    fetch('get_journal_details.php?id=' + id)
        .then(response => response.text())
        .then(data => {
            document.getElementById('journalModalBody').innerHTML = data;
        })
        .catch(error => {
            document.getElementById('journalModalBody').innerHTML = `
                <div class="alert alert-danger">
                    Failed to load journal details.
                </div>
            `;
        });
}
</script>

<?php include '../includes/footer.php'; ?>