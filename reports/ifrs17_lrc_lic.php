<?php
// reports/ifrs17_lrc_lic.php - IFRS 17 LRC and LIC (FIXED SAFE VERSION)

require_once '../includes/auth.php';
require_once '../config/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$reporting_period = $_GET['period'] ?? date('Y-m');

/**
 * SAFE SUMMARY QUERY (FIXED ERROR HANDLING)
 */
$sql = "SELECT 
            SUM(CASE WHEN cashflow_type = 'premium_in' THEN present_value ELSE 0 END) as total_lrc,
            SUM(CASE WHEN cashflow_type = 'claim_out' THEN present_value ELSE 0 END) as total_lic
        FROM ifrs_fulfilment_cashflows";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("
        <div style='margin:20px;padding:15px;background:#dc3545;color:#fff;border-radius:5px'>
            <h4>Database Query Error</h4>
            <strong>Reason:</strong> " . htmlspecialchars($conn->error) . "
        </div>
    ");
}

$stmt->execute();
$result = $stmt->get_result();
$summary = $result->fetch_assoc() ?? ['total_lrc' => 0, 'total_lic' => 0];
?>

<div class="main-content">
    <div class="container-fluid">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-primary fw-bold">
                <i class="fas fa-file-contract me-2"></i> IFRS 17: LRC & LIC
            </h2>

            <form class="d-flex bg-white p-2 rounded shadow-sm border">
                <input type="month" name="period" value="<?= htmlspecialchars($reporting_period) ?>" class="form-control form-control-sm me-2">
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            </form>
        </div>

        <!-- SUMMARY CARDS -->
        <div class="row mb-4">

            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-info text-white">
                    <div class="card-body">
                        <small class="text-uppercase fw-bold">Total LRC</small>
                        <h3 class="fw-bold">
                            <?= number_format($summary['total_lrc'] ?? 0, 2) ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-warning text-dark">
                    <div class="card-body">
                        <small class="text-uppercase fw-bold">Total LIC</small>
                        <h3 class="fw-bold">
                            <?= number_format($summary['total_lic'] ?? 0, 2) ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-dark text-white">
                    <div class="card-body">
                        <small class="text-uppercase fw-bold">Total Liability</small>
                        <h3 class="fw-bold">
                            <?= number_format(($summary['total_lrc'] ?? 0) + ($summary['total_lic'] ?? 0), 2) ?>
                        </h3>
                    </div>
                </div>
            </div>

        </div>

        <!-- TABLE -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-muted">
                    Contract-Level Fulfilment Cashflows
                </h6>
            </div>

            <div class="card-body p-0 table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Contract Number</th>
                            <th class="text-end">LRC</th>
                            <th class="text-end">LIC</th>
                            <th class="text-end text-primary">Total</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $query = "SELECT c.id, c.contract_number,
                            (SELECT SUM(present_value)
                                FROM ifrs_fulfilment_cashflows
                                WHERE contract_id = c.id AND cashflow_type = 'premium_in'
                            ) as lrc,
                            (SELECT SUM(present_value)
                                FROM ifrs_fulfilment_cashflows
                                WHERE contract_id = c.id AND cashflow_type = 'claim_out'
                            ) as lic
                            FROM ifrs_contracts c";

                        $result = $conn->query($query);

                        if (!$result) {
                            echo "<tr><td colspan='4' class='text-danger text-center p-3'>
                                SQL Error: " . htmlspecialchars($conn->error) . "
                            </td></tr>";
                        } else {

                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {

                                    $lrc = (float)($row['lrc'] ?? 0);
                                    $lic = (float)($row['lic'] ?? 0);
                                    $total = $lrc + $lic;

                                    echo "<tr>
                                        <td class='fw-bold'>{$row['contract_number']}</td>
                                        <td class='text-end'>" . number_format($lrc, 2) . "</td>
                                        <td class='text-end'>" . number_format($lic, 2) . "</td>
                                        <td class='text-end fw-bold text-primary'>" . number_format($total, 2) . "</td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='text-center py-4 text-muted'>
                                    No IFRS 17 data found
                                </td></tr>";
                            }
                        }
                        ?>
                    </tbody>

                </table>

            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>