<?php
// modules/gl/journal_list.php

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if (!has_permission('gl_view')) {
    die("Access Denied.");
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-primary">
                    <i class="fas fa-book me-2"></i>Journal Register
                </h2>
                <p class="text-muted mb-0">
                    Review all posted journal transactions
                </p>
            </div>

            <a href="journal.php" class="btn btn-primary shadow-sm">
                <i class="fas fa-plus me-2"></i>New Journal Entry
            </a>
        </div>

        <!-- Journal Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>#</th>
                                <th>Journal Ref</th>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Period</th>
                                <th class="text-end">Total Debit</th>
                                <th class="text-end">Total Credit</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $sql = "
                                SELECT 
                                    j.*,
                                    COALESCE(SUM(jl.debit),0) as total_debit,
                                    COALESCE(SUM(jl.credit),0) as total_credit
                                FROM journals j
                                LEFT JOIN journal_lines jl 
                                    ON j.id = jl.journal_id
                                GROUP BY j.id
                                ORDER BY j.id DESC
                            ";

                            $result = $conn->query($sql);

                            if ($result->num_rows > 0):
                                $i = 1;
                                while ($row = $result->fetch_assoc()):

                                    $statusColor = [
                                        'draft' => 'secondary',
                                        'initiated' => 'warning',
                                        'processed' => 'info',
                                        'verified' => 'primary',
                                        'confirmed' => 'success',
                                        'posted' => 'success',
                                        'rejected' => 'danger'
                                    ];

                                    $badgeColor = $statusColor[$row['status']] ?? 'secondary';
                            ?>
                                <tr>
                                    <td><?= $i++ ?></td>

                                    <td>
                                        <span class="badge bg-dark">
                                            <?= htmlspecialchars($row['journal_reference']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= date('d M Y', strtotime($row['journal_date'])) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['description']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['period']) ?>
                                    </td>

                                    <td class="text-end fw-bold text-primary">
                                        <?= number_format($row['total_debit'], 2) ?>
                                    </td>

                                    <td class="text-end fw-bold text-danger">
                                        <?= number_format($row['total_credit'], 2) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $badgeColor ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        
                                        <!-- View Button -->
                                        <button 
                                            type="button"
                                            class="btn btn-sm btn-primary me-1"
                                            onclick="viewJournal(<?= $row['id'] ?>)">
                                            <i class="fas fa-eye me-1"></i> View
                                        </button>

                                        <!-- Print Button -->
                                        <a 
                                            href="print_journal.php?id=<?= $row['id'] ?>"
                                            target="_blank"
                                            class="btn btn-sm btn-outline-dark">
                                            <i class="fas fa-print me-1"></i> Print
                                        </a>

                                    </td>
                                </tr>

                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="fas fa-folder-open fa-2x mb-2"></i><br>
                                        No journal records found.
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


<!-- View Journal Modal -->
<div class="modal fade" id="journalModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-book-open me-2"></i>
                    Journal Details
                </h5>

                <button 
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body" id="journalModalBody">

                <div class="text-center p-5">
                    <div class="spinner-border text-primary"></div>
                    <p class="mt-3 text-muted">Loading journal details...</p>
                </div>

            </div>

        </div>
    </div>
</div>


<script>
function viewJournal(id) {

    let modal = new bootstrap.Modal(
        document.getElementById('journalModal')
    );

    modal.show();

    document.getElementById('journalModalBody').innerHTML = `
        <div class="text-center p-5">
            <div class="spinner-border text-primary"></div>
            <p class="mt-3 text-muted">Loading journal details...</p>
        </div>
    `;

    fetch('get_journal_details.php?id=' + id)
        .then(response => {
            if (!response.ok) {
                throw new Error('Failed to load journal');
            }
            return response.text();
        })
        .then(data => {
            document.getElementById('journalModalBody').innerHTML = data;
        })
        .catch(error => {
            document.getElementById('journalModalBody').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    Failed to load journal details.
                </div>
            `;
        });
}
</script>

<?php include '../../includes/footer.php'; ?>