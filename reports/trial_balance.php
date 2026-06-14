<?php
// reports/trial_balance.php
require_once '../includes/auth.php';
require_once '../config/db.php';

$as_of_date = $_GET['as_of_date'] ?? date('Y-m-d');
$view_type  = $_GET['view'] ?? 'condensed';

include '../includes/header.php';
include '../includes/sidebar.php';


/*
|--------------------------------------------------------------------------
| CONDENSED TRIAL BALANCE QUERY
|--------------------------------------------------------------------------
*/
$condensed_sql = "
    SELECT 
        ca.account_type,
        je.gl_code,
        COALESCE(ca.account_name, je.account_name) AS account_name,
        SUM(je.debit) AS total_debit,
        SUM(je.credit) AS total_credit
    FROM journal_entries je
    LEFT JOIN chart_of_accounts ca 
        ON je.gl_code = ca.account_code
    WHERE je.transaction_date <= ?
    GROUP BY 
        ca.account_type,
        je.gl_code,
        account_name
    HAVING total_debit != 0 
       OR total_credit != 0
    ORDER BY 
        FIELD(
            ca.account_type,
            'Asset',
            'Liability',
            'Equity',
            'Revenue',
            'Expense'
        ),
        je.gl_code ASC
";

$stmt = $conn->prepare($condensed_sql);

if (!$stmt) {
    die("SQL Error (Condensed Query): " . $conn->error);
}

$stmt->bind_param("s", $as_of_date);
$stmt->execute();
$condensed_result = $stmt->get_result();


/*
|--------------------------------------------------------------------------
| STORE DATA + CALCULATE TOTALS FIRST
|--------------------------------------------------------------------------
*/
$trial_data = [];
$grand_debit = 0;
$grand_credit = 0;

while ($row = $condensed_result->fetch_assoc()) {
    $trial_data[] = $row;

    $grand_debit += $row['total_debit'];
    $grand_credit += $row['total_credit'];
}


/*
|--------------------------------------------------------------------------
| DETAILED QUERY
|--------------------------------------------------------------------------
| Uses safer columns only
*/
$detailed_sql = "
    SELECT 
        je.transaction_date,
        je.gl_code,
        COALESCE(ca.account_name, je.account_name) AS account_name,
        je.debit,
        je.credit,
        je.description
    FROM journal_entries je
    LEFT JOIN chart_of_accounts ca 
        ON je.gl_code = ca.account_code
    WHERE je.transaction_date <= ?
    ORDER BY je.transaction_date ASC, je.id ASC
";

$stmt2 = $conn->prepare($detailed_sql);

if (!$stmt2) {
    die("SQL Error (Detailed Query): " . $conn->error);
}

$stmt2->bind_param("s", $as_of_date);
$stmt2->execute();
$detailed_result = $stmt2->get_result();


/*
|--------------------------------------------------------------------------
| BALANCE CHECK
|--------------------------------------------------------------------------
*/
$difference = round($grand_debit - $grand_credit, 2);
$isBalanced = ($difference == 0);
?>

<style>
/* Base Typography Tuning (-20% font metrics globally inside elements) */
.main-content {
    font-size: 0.85rem;
}

/* 50% Row Height reduction via padding and line height configuration */
.table-compact-tb {
    font-size: 0.8rem !important; 
    width: 100%;
}

.table-compact-tb th,
.table-compact-tb td {
    padding: 2px 6px !important; 
    line-height: 1.1 !important;
    vertical-align: middle !important;
}

/* Category headers compaction */
.table-compact-tb .table-light td {
    padding: 3px 6px !important;
    font-size: 0.78rem !important;
}

.card {
    border-radius: 8px;
}

/* Inline action UI text component override */
.btn-compact {
    padding: 2px 6px !important;
    font-size: 0.72rem !important;
    line-height: 1.1 !important;
}

@media print {
    .no-print {
        display: none !important;
    }

    .main-content {
        margin: 0;
        padding: 0;
    }

    .card {
        box-shadow: none !important;
        border: none !important;
    }
}
</style>

<div class="main-content">
<div class="container-fluid pt-2 pb-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h3 class="fw-bold text-primary mb-0" style="font-size: 1.4rem;">
                <i class="fas fa-balance-scale me-1"></i>
                Trial Balance
            </h3>
            <small class="text-muted" style="font-size: 0.75rem;">
                As at <?= date('d M Y', strtotime($as_of_date)) ?>
            </small>
        </div>

        <form class="d-flex gap-2 align-items-end bg-white p-2 rounded shadow-sm border mb-0">
            <div>
                <label class="text-muted d-block mb-1" style="font-size: 0.7rem; font-weight: bold;">As Of Date</label>
                <input type="date"
                       name="as_of_date"
                       class="form-control form-control-sm py-0 px-2"
                       style="font-size: 0.75rem; height: 26px;"
                       value="<?= $as_of_date ?>">
            </div>

            <div class="d-flex gap-1">
                <button type="submit"
                        name="view"
                        value="condensed"
                        class="btn btn-primary btn-compact">
                    Condensed
                </button>

                <button type="submit"
                        name="view"
                        value="detailed"
                        class="btn btn-info btn-compact text-white">
                    Detailed
                </button>

                <button type="button"
                        onclick="window.print()"
                        class="btn btn-dark btn-compact">
                    <i class="fas fa-print"></i>
                </button>
            </div>
        </form>
    </div>


    <!-- SUMMARY CARDS -->
    <div class="row g-2 mb-3 text-center">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-primary text-white">
                <div class="card-body py-2 px-3">
                    <h6 class="mb-0" style="font-size: 0.75rem; opacity: 0.9;">Total Debits</h6>
                    <h4 class="fw-bold mb-0" style="font-size: 1.15rem;"><?= number_format($grand_debit, 2) ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-success text-white">
                <div class="card-body py-2 px-3">
                    <h6 class="mb-0" style="font-size: 0.75rem; opacity: 0.9;">Total Credits</h6>
                    <h4 class="fw-bold mb-0" style="font-size: 1.15rem;"><?= number_format($grand_credit, 2) ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 <?= $isBalanced ? 'bg-dark' : 'bg-danger' ?> text-white">
                <div class="card-body py-2 px-3">
                    <h6 class="mb-0" style="font-size: 0.75rem; opacity: 0.9;">Status</h6>
                    <h4 class="fw-bold mb-0" style="font-size: 1.15rem;">
                        <?= $isBalanced 
                            ? 'Balanced ✓'
                            : 'Out by ' . number_format(abs($difference), 2)
                        ?>
                    </h4>
                </div>
            </div>
        </div>
    </div>


    <!-- CONDENSED VIEW -->
    <?php if ($view_type == 'condensed'): ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white fw-bold py-2" style="font-size: 0.85rem;">
            Condensed Trial Balance
        </div>

        <div class="card-body p-0">
            <table class="table table-hover table-compact-tb mb-0">

                <thead class="table-dark">
                    <tr>
                        <th style="width: 15%;">GL Code</th>
                        <th style="width: 45%;">Account Name</th>
                        <th class="text-end" style="width: 15%;">Debit</th>
                        <th class="text-end" style="width: 15%;">Credit</th>
                        <th class="text-center no-print" style="width: 10%;">Details</th>
                    </tr>
                </thead>

                <tbody>
                <?php
                $current_group = "";

                foreach ($trial_data as $row):

                    if ($current_group != $row['account_type']):
                        $current_group = $row['account_type'];
                ?>
                    <tr class="table-light">
                        <td colspan="5" class="fw-bold text-primary text-uppercase font-monospace">
                            <?= htmlspecialchars($current_group) ?>
                        </td>
                    </tr>
                <?php endif; ?>

                    <tr>
                        <td class="font-monospace fw-bold"><?= htmlspecialchars($row['gl_code']) ?></td>
                        <td><?= htmlspecialchars($row['account_name']) ?></td>
                        <td class="text-end fw-semibold">
                            <?= $row['total_debit'] > 0 ? number_format($row['total_debit'], 2) : '-' ?>
                        </td>
                        <td class="text-end fw-semibold">
                            <?= $row['total_credit'] > 0 ? number_format($row['total_credit'], 2) : '-' ?>
                        </td>
                        <td class="text-center no-print">
                            <a href="journal_entries_view.php?gl_code=<?= urlencode($row['gl_code']) ?>&as_of_date=<?= $as_of_date ?>"
                               class="btn btn-outline-primary btn-compact" style="font-size: 0.68rem !important; padding: 1px 4px !important;">
                                View
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>
                </tbody>

                <tfoot class="table-dark text-white fw-bold">
                    <tr>
                        <td colspan="2" class="text-end">Grand Total Valuation</td>
                        <td class="text-end"><?= number_format($grand_debit, 2) ?></td>
                        <td class="text-end"><?= number_format($grand_credit, 2) ?></td>
                        <td class="no-print"></td>
                    </tr>
                </tfoot>

            </table>
        </div>
    </div>

    <?php endif; ?>


    <!-- DETAILED VIEW -->
    <?php if ($view_type == 'detailed'): ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-info text-white fw-bold py-2" style="font-size: 0.85rem;">
            Detailed Journal Transactions
        </div>

        <div class="card-body p-0">
            <table class="table table-striped table-hover table-compact-tb mb-0">

                <thead class="table-dark">
                    <tr>
                        <th style="width: 12%;">Date</th>
                        <th style="width: 38%;">Description</th>
                        <th style="width: 12%;">GL Code</th>
                        <th style="width: 18%;">Account</th>
                        <th class="text-end" style="width: 10%;">Debit</th>
                        <th class="text-end" style="width: 10%;">Credit</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($row = $detailed_result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?= date('d-M-Y', strtotime($row['transaction_date'])) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['description'] ?? '-') ?>
                        </td>

                        <td class="font-monospace">
                            <?= htmlspecialchars($row['gl_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['account_name']) ?>
                        </td>

                        <td class="text-end">
                            <?= $row['debit'] > 0 ? number_format($row['debit'], 2) : '-' ?>
                        </td>

                        <td class="text-end">
                            <?= $row['credit'] > 0 ? number_format($row['credit'], 2) : '-' ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>

                <tfoot class="table-dark text-white fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">Sum Ledger Postings</td>
                        <td class="text-end"><?= number_format($grand_debit, 2) ?></td>
                        <td class="text-end"><?= number_format($grand_credit, 2) ?></td>
                    </tr>
                </tfoot>

            </table>
        </div>
    </div>

    <?php endif; ?>

</div>
</div>

<?php include '../includes/footer.php'; ?>