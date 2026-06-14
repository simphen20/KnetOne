<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

/**
 * SUMMARY TOTALS (LRC / RA / Groups)
 */
$totals_stmt = $conn->query("
    SELECT 
        SUM(COALESCE(pvfcf,0) + COALESCE(risk_adj,0) + COALESCE(csm,0)) AS total_lrc,
        SUM(COALESCE(risk_adj,0)) AS total_ra,
        COUNT(*) AS group_count
    FROM ifrs17_groups
");

$totals = $totals_stmt->fetch_assoc();
?>

<div class="main-content bg-light p-4" style="min-height:100vh;">
    <div class="container-fluid">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">IFRS 17 Liability Analysis</h3>
                <p class="text-muted small mb-0">LRC vs LIC Breakdown by Contract Groups</p>
            </div>

            <div class="btn-group">
                <button class="btn btn-outline-primary btn-sm" onclick="window.print()">
                    <i class="fas fa-file-pdf me-1"></i> Export
                </button>
                <button class="btn btn-primary btn-sm" onclick="location.reload()">
                    <i class="fas fa-sync-alt me-1"></i> Refresh
                </button>
            </div>
        </div>

        <!-- KPI CARDS -->
        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card shadow-sm border-0 p-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white rounded p-3 me-3">
                            <i class="fas fa-umbrella"></i>
                        </div>
                        <div>
                            <small class="text-muted text-uppercase">Total LRC</small>
                            <h4 class="fw-bold mb-0 text-primary">
                                <?= number_format($totals['total_lrc'] ?? 0, 2) ?>
                            </h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm border-0 p-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-warning text-dark rounded p-3 me-3">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <small class="text-muted text-uppercase">Risk Adjustment</small>
                            <h4 class="fw-bold mb-0 text-warning">
                                <?= number_format($totals['total_ra'] ?? 0, 2) ?>
                            </h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm border-0 p-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-success text-white rounded p-3 me-3">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div>
                            <small class="text-muted text-uppercase">Active Groups</small>
                            <h4 class="fw-bold mb-0 text-success">
                                <?= $totals['group_count'] ?? 0 ?>
                            </h4>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <?php
        $groups = $conn->query("SELECT * FROM ifrs17_groups");
        ?>

        <div class="row g-4">

            <!-- LRC SECTION -->
            <div class="col-lg-12">
                <div class="card border-0 shadow-sm">

                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-primary mb-0">
                            Component A: LRC (Remaining Coverage)
                        </h6>
                        <span class="badge bg-primary">Future Service Obligation</span>
                    </div>

                    <div class="card-body p-0 table-responsive">

                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Group</th>
                                    <th class="text-end">PV Cashflows</th>
                                    <th class="text-end">Risk Adj.</th>
                                    <th class="text-end">CSM</th>
                                    <th class="text-end text-primary">Total LRC</th>
                                </tr>
                            </thead>

                            <tbody>
                            <?php if ($groups->num_rows > 0): ?>
                                <?php while ($g = $groups->fetch_assoc()): 
                                    $lrc = ($g['pvfcf'] ?? 0) + ($g['risk_adj'] ?? 0) + ($g['csm'] ?? 0);
                                ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($g['group_id']) ?></td>
                                    <td class="text-end"><?= number_format($g['pvfcf'], 2) ?></td>
                                    <td class="text-end"><?= number_format($g['risk_adj'], 2) ?></td>
                                    <td class="text-end text-info"><?= number_format($g['csm'], 2) ?></td>
                                    <td class="text-end fw-bold text-primary">
                                        <?= number_format($lrc, 2) ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No LRC data available
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>

                        </table>

                    </div>
                </div>
            </div>

            <!-- LIC SECTION -->
            <div class="col-lg-12">
                <div class="card border-0 shadow-sm">

                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-danger mb-0">
                            Component B: LIC (Incurred Claims)
                        </h6>
                        <span class="badge bg-danger">Past Service Claims</span>
                    </div>

                    <div class="card-body p-0 table-responsive">

                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Group</th>
                                    <th class="text-end">Claims Payable</th>
                                    <th class="text-end">IBNR</th>
                                    <th class="text-end">Risk Adj.</th>
                                    <th class="text-end text-danger">Total LIC</th>
                                </tr>
                            </thead>

                            <tbody>
                            <?php if ($groups->num_rows > 0):
                                mysqli_data_seek($groups, 0);
                                while ($g = $groups->fetch_assoc()):

                                    $claims = ($g['pvfcf'] ?? 0) * 0.15;
                                    $ibnr   = $claims * 0.05;
                                    $ra     = ($g['risk_adj'] ?? 0) * 0.2;
                                    $lic    = $claims + $ibnr + $ra;
                            ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($g['group_id']) ?></td>
                                    <td class="text-end"><?= number_format($claims, 2) ?></td>
                                    <td class="text-end"><?= number_format($ibnr, 2) ?></td>
                                    <td class="text-end"><?= number_format($ra, 2) ?></td>
                                    <td class="text-end fw-bold text-danger">
                                        <?= number_format($lic, 2) ?>
                                    </td>
                                </tr>
                            <?php endwhile; endif; ?>
                            </tbody>

                        </table>

                    </div>

                </div>
            </div>

        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>