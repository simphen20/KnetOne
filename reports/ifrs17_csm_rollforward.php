<?php
// reports/ifrs17_csm_rollforward.php - IFRS 17 CSM Roll-Forward (Enhanced)
require_once '../includes/auth.php';
require_once '../config/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$period = $_GET['period'] ?? date('Y-m');

$total_opening = 0;
$total_interest = 0;
$total_new = 0;
$total_release = 0;
$total_closing = 0;
?>

<div class="main-content bg-light">
    <div class="container-fluid py-4">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-primary mb-0">
                    <i class="fas fa-sync-alt me-2"></i> IFRS 17 CSM Roll-Forward
                </h2>
                <p class="text-muted small mb-0">Contract Service Margin Movement Analysis</p>
            </div>

            <form class="d-flex align-items-center gap-2 bg-white p-2 rounded shadow-sm border">
                <label class="small fw-bold text-muted">Period</label>
                <input type="month" name="period" value="<?= $period ?>" class="form-control form-control-sm">
                <button class="btn btn-primary btn-sm px-3">Refresh</button>
            </form>
        </div>

        <!-- CARD -->
        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between">
                <div>
                    <span class="fw-bold text-dark">
                        Reporting Period: <?= date('F Y', strtotime($period)) ?>
                    </span>
                </div>
                <button onclick="window.print()" class="btn btn-outline-dark btn-sm">
                    <i class="fas fa-print me-1"></i> Print
                </button>
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-dark">
                            <tr>
                                <th>Contract</th>
                                <th class="text-end">Opening CSM</th>
                                <th class="text-end">Interest</th>
                                <th class="text-end text-success">New Business</th>
                                <th class="text-end text-danger">Release to P&L</th>
                                <th class="text-end text-primary fw-bold">Closing CSM</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php
                        $stmt = $conn->prepare("
                            SELECT 
                                c.contract_number,
                                cr.opening_csm,
                                cr.interest_accrual,
                                cr.new_contracts,
                                cr.release_to_revenue,
                                cr.closing_csm
                            FROM ifrs_csm_rollforward cr
                            JOIN ifrs_contracts c ON cr.contract_id = c.id
                            WHERE cr.reporting_period = ?
                            ORDER BY c.contract_number ASC
                        ");

                        $stmt->bind_param("s", $period);
                        $stmt->execute();
                        $result = $stmt->get_result();

                        if ($result->num_rows > 0):

                            while ($row = $result->fetch_assoc()):

                                $opening  = (float)$row['opening_csm'];
                                $interest = (float)$row['interest_accrual'];
                                $new      = (float)$row['new_contracts'];
                                $release  = (float)$row['release_to_revenue'];
                                $closing  = (float)$row['closing_csm'];

                                $total_opening += $opening;
                                $total_interest += $interest;
                                $total_new += $new;
                                $total_release += $release;
                                $total_closing += $closing;
                        ?>
                            <tr>
                                <td class="fw-bold text-dark">
                                    <?= htmlspecialchars($row['contract_number']) ?>
                                </td>

                                <td class="text-end font-monospace">
                                    <?= number_format($opening, 2) ?>
                                </td>

                                <td class="text-end font-monospace text-muted">
                                    <?= number_format($interest, 2) ?>
                                </td>

                                <td class="text-end font-monospace text-success">
                                    +<?= number_format($new, 2) ?>
                                </td>

                                <td class="text-end font-monospace text-danger">
                                    (<?= number_format($release, 2) ?>)
                                </td>

                                <td class="text-end fw-bold text-primary font-monospace">
                                    <?= number_format($closing, 2) ?>
                                </td>
                            </tr>

                        <?php
                            endwhile;

                        else:
                        ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    No CSM records found for <?= date('F Y', strtotime($period)) ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>

                        <!-- TOTAL ROW -->
                        <tfoot class="table-light border-top">
                            <tr class="fw-bold">
                                <td class="text-dark">TOTAL</td>
                                <td class="text-end"><?= number_format($total_opening, 2) ?></td>
                                <td class="text-end"><?= number_format($total_interest, 2) ?></td>
                                <td class="text-end text-success">+<?= number_format($total_new, 2) ?></td>
                                <td class="text-end text-danger">(<?= number_format($total_release, 2) ?>)</td>
                                <td class="text-end text-primary"><?= number_format($total_closing, 2) ?></td>
                            </tr>
                        </tfoot>

                    </table>
                </div>
            </div>

            <!-- FOOTER NOTE -->
            <div class="card-footer bg-white border-0">
                <small class="text-muted">
                    <i class="fas fa-info-circle text-primary me-1"></i>
                    Closing CSM = Opening + Interest + New Business − Release to Revenue
                </small>
            </div>

        </div>
    </div>
</div>

<style>
.font-monospace { font-family: "Courier New", monospace; }
.table-dark th { font-size: 13px; }
</style>

<?php include '../includes/footer.php'; ?>