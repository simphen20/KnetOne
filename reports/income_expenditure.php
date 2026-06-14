<?php
// reports/income_expenditure.php
require_once '../includes/auth.php';
require_once '../config/db.php';

$start_date = $_GET['start_date'] ?? date('Y-01-01');
$end_date   = $_GET['end_date'] ?? date('Y-m-d');

include '../includes/header.php';
include '../includes/sidebar.php';


/*
|--------------------------------------------------------------------------
| FETCH REVENUE / EXPENSE DATA
|--------------------------------------------------------------------------
*/
function getIEData($conn, $account_type, $start, $end)
{
    $sql = "
        SELECT 
            je.gl_code,
            COALESCE(ca.account_name, je.account_name) AS account_name,
            
            SUM(
                CASE 
                    WHEN ca.account_type='Revenue'
                        THEN (je.credit - je.debit)

                    WHEN ca.account_type='Expense'
                        THEN (je.debit - je.credit)

                    ELSE 0
                END
            ) AS balance

        FROM journal_entries je
        LEFT JOIN chart_of_accounts ca 
            ON je.gl_code = ca.account_code

        WHERE ca.account_type = ?
        AND je.transaction_date BETWEEN ? AND ?

        GROUP BY je.gl_code, account_name
        HAVING ABS(balance) > 0.01
        ORDER BY je.gl_code ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $account_type, $start, $end);
    $stmt->execute();

    return $stmt->get_result();
}


/*
|--------------------------------------------------------------------------
| REVENUE
|--------------------------------------------------------------------------
*/
$revenue_rows = [];
$total_revenue = 0;

$rev_result = getIEData($conn, 'Revenue', $start_date, $end_date);

while ($row = $rev_result->fetch_assoc()) {
    $revenue_rows[] = $row;
    $total_revenue += $row['balance'];
}


/*
|--------------------------------------------------------------------------
| EXPENSES
|--------------------------------------------------------------------------
*/
$expense_rows = [];
$total_expenses = 0;

$exp_result = getIEData($conn, 'Expense', $start_date, $end_date);

while ($row = $exp_result->fetch_assoc()) {
    $expense_rows[] = $row;
    $total_expenses += $row['balance'];
}


/*
|--------------------------------------------------------------------------
| PURCHASES
|--------------------------------------------------------------------------
*/
$purchase_sql = "
    SELECT 
        SUM(debit - credit) AS purchases
    FROM journal_entries
    WHERE gl_code BETWEEN 15101 AND 15119
    AND transaction_date BETWEEN ? AND ?
";

$stmt = $conn->prepare($purchase_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();

$purchases = (float)($stmt->get_result()->fetch_assoc()['purchases'] ?? 0);


/*
|--------------------------------------------------------------------------
| STOCK VALUATION
|--------------------------------------------------------------------------
*/
$stock_sql = "
    SELECT 
        SUM(
            CASE
                WHEN movement_type IN ('Receipt','Adjustment')
                    THEN quantity * unit_cost

                WHEN movement_type IN ('Issue','WriteOff')
                    THEN -(quantity * unit_cost)

                ELSE 0
            END
        ) AS valuation
    FROM stock_movements
    WHERE movement_date <= ?
";

/* Opening Stock */
$opening_date = date('Y-m-d', strtotime($start_date . ' -1 day'));

$stmt = $conn->prepare($stock_sql);
$stmt->bind_param("s", $opening_date);
$stmt->execute();

$opening_stock = (float)($stmt->get_result()->fetch_assoc()['valuation'] ?? 0);


/* Closing Stock */
$stmt = $conn->prepare($stock_sql);
$stmt->bind_param("s", $end_date);
$stmt->execute();

$closing_stock = (float)($stmt->get_result()->fetch_assoc()['valuation'] ?? 0);


/*
|--------------------------------------------------------------------------
| PROFIT CALCULATIONS
|--------------------------------------------------------------------------
*/
$cogs = ($opening_stock + $purchases) - $closing_stock;

$gross_profit = $total_revenue - $cogs;

$net_profit_before_tax = $gross_profit - $total_expenses;


/*
|--------------------------------------------------------------------------
| FETCH TAX RATE FROM tax_rates TABLE
|--------------------------------------------------------------------------
*/
$tax_rate = 0;
$tax_name = "Corporation Tax";

$tax_sql = "
    SELECT tax_name, tax_rate
    FROM tax_rates
    WHERE tax_name LIKE '%Corporation%'
    LIMIT 1
";

$tax_result = $conn->query($tax_sql);

if ($tax_result && $tax_result->num_rows > 0) {
    $tax_data = $tax_result->fetch_assoc();

    $tax_name = $tax_data['tax_name'];
    $tax_rate = (float)$tax_data['tax_rate'];
}


/*
|--------------------------------------------------------------------------
| CALCULATE TAX
|--------------------------------------------------------------------------
*/
$tax = ($net_profit_before_tax > 0)
    ? round(($net_profit_before_tax * $tax_rate) / 100, 2)
    : 0;


$net_profit_after_tax = $net_profit_before_tax - $tax;
?>

<style>
/* Typography Tuning (-20% font scale inside the data context) */
.main-content {
    font-size: 0.85rem;
}

/* 50% Row Height reduction via line-height and tight vertical padding adjustments */
.table-compact-ie {
    font-size: 0.8rem !important; 
    width: 100%;
}

.table-compact-ie th,
.table-compact-ie td {
    padding: 3px 6px !important; 
    line-height: 1.1 !important;
    vertical-align: middle !important;
}

/* Grouping sub-headers compaction */
.table-compact-ie .table-success td,
.table-compact-ie .table-warning td,
.table-compact-ie .table-danger td,
.table-compact-ie .table-info td,
.table-compact-ie .table-secondary td,
.table-compact-ie .table-light td {
    padding: 4px 6px !important;
}

.table-compact-ie .table-success td,
.table-compact-ie .table-warning td,
.table-compact-ie .table-danger td,
.table-compact-ie .table-info td,
.table-compact-ie .table-secondary td {
    font-size: 0.82rem !important;
}

.card {
    border-radius: 8px;
}

/* Summary metrics cards design compression */
.card-metric-compact {
    border-radius: 6px;
}
.card-metric-compact .card-body {
    padding: 6px 12px !important;
}
.card-metric-compact h6 {
    font-size: 0.72rem !important;
    margin-bottom: 2px !important;
    text-uppercase: uppercase;
    letter-spacing: 0.3px;
}
.card-metric-compact h4 {
    font-size: 1.05rem !important;
    margin-bottom: 0 !important;
    font-weight: 700 !important;
}

/* Form filter layout adjustments */
.btn-compact {
    padding: 2px 6px !important;
    font-size: 0.75rem !important;
    line-height: 1.2 !important;
}
</style>

<div class="main-content">
<div class="container-fluid pt-1 pb-4">

    <!-- HEADER -->
    <div class="card shadow-sm border-0 mb-2 no-print">
        <div class="card-body py-2 px-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3 class="text-primary fw-bold mb-0" style="font-size: 1.3rem;">
                        <i class="fas fa-chart-line me-1"></i>
                        Income & Expenditure Statement
                    </h3>
                    <small class="text-muted" style="font-size: 0.72rem;">
                        Period: <?= date('d M Y', strtotime($start_date)) ?> - <?= date('d M Y', strtotime($end_date)) ?>
                    </small>
                </div>

                <form class="d-flex gap-2 mb-0 align-items-center">
                    <div class="d-flex align-items-center gap-1">
                        <label class="small text-muted mb-0" style="font-size: 0.7rem;">From</label>
                        <input type="date"
                               name="start_date"
                               class="form-control form-control-sm py-0 px-2"
                               style="font-size: 0.75rem; height: 26px; width: 125px;"
                               value="<?= $start_date ?>">
                    </div>

                    <div class="d-flex align-items-center gap-1">
                        <label class="small text-muted mb-0" style="font-size: 0.7rem;">To</label>
                        <input type="date"
                               name="end_date"
                               class="form-control form-control-sm py-0 px-2"
                               style="font-size: 0.75rem; height: 26px; width: 125px;"
                               value="<?= $end_date ?>">
                    </div>

                    <button class="btn btn-primary btn-compact" style="height: 26px;">
                        Generate
                    </button>

                    <button type="button"
                            onclick="window.print()"
                            class="btn btn-dark btn-compact" style="height: 26px;">
                        <i class="fas fa-print"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>


    <!-- SUMMARY CARDS -->
    <div class="row g-2 mb-2">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 bg-success text-white card-metric-compact">
                <div class="card-body">
                    <h6>Total Revenue</h6>
                    <h4><?= number_format($total_revenue,2) ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 bg-danger text-white card-metric-compact">
                <div class="card-body">
                    <h6>Total Expenses</h6>
                    <h4><?= number_format($total_expenses,2) ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 bg-info text-white card-metric-compact">
                <div class="card-body">
                    <h6>Gross Profit</h6>
                    <h4><?= number_format($gross_profit,2) ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 bg-dark text-white card-metric-compact">
                <div class="card-body">
                    <h6>Net Profit</h6>
                    <h4><?= number_format($net_profit_after_tax,2) ?></h4>
                </div>
            </div>
        </div>
    </div>


    <!-- INCOME STATEMENT TABLE -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">

            <table class="table table-hover align-middle mb-0 table-compact-ie">

                <thead class="table-dark">
                    <tr>
                        <th class="ps-3" style="width: 15%;">GL Code</th>
                        <th style="width: 50%;">Account Name</th>
                        <th class="text-end" style="width: 23%;">Amount</th>
                        <th class="text-center no-print" style="width: 12%;">Details</th>
                    </tr>
                </thead>

                <tbody>

                    <!-- REVENUE -->
                    <tr class="table-success fw-bold">
                        <td colspan="4" class="ps-3">REVENUE</td>
                    </tr>

                    <?php foreach ($revenue_rows as $row): ?>
                    <tr>
                        <td class="ps-3 font-monospace"><?= $row['gl_code'] ?></td>
                        <td><?= htmlspecialchars($row['account_name']) ?></td>
                        <td class="text-end text-success fw-bold">
                            <?= number_format($row['balance'],2) ?>
                        </td>
                        <td class="text-center no-print">
                            <a href="journal_entries_view.php?gl_code=<?= urlencode($row['gl_code']) ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>"
                               class="btn btn-outline-primary btn-compact" style="font-size: 0.68rem !important; padding: 1px 4px !important;">
                                View Details
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <tr class="table-light fw-bold">
                        <td colspan="2" class="ps-3 text-end text-uppercase" style="font-size: 0.78rem;">TOTAL REVENUE</td>
                        <td class="text-end text-success">
                            <?= number_format($total_revenue,2) ?>
                        </td>
                        <td class="no-print"></td>
                    </tr>


                    <!-- COGS -->
                    <tr class="table-warning fw-bold">
                        <td colspan="4" class="ps-3">COST OF CONSUMABLE GOODS/ MATERIALS</td>
                    </tr>

                    <tr>
                        <td class="ps-3 font-monospace">STK001</td>
                        <td>Opening Stock</td>
                        <td class="text-end"><?= number_format($opening_stock,2) ?></td>
                        <td class="no-print"></td>
                    </tr>

                    <tr>
                        <td class="ps-3 font-monospace">PUR001</td>
                        <td>Purchases</td>
                        <td class="text-end"><?= number_format($purchases,2) ?></td>
                        <td class="no-print"></td>
                    </tr>

                    <tr>
                        <td class="ps-3 font-monospace">STK002</td>
                        <td>Closing Stock</td>
                        <td class="text-end text-danger">
                            (<?= number_format($closing_stock,2) ?>)
                        </td>
                        <td class="no-print"></td>
                    </tr>

                    <tr class="table-light fw-bold">
                        <td colspan="2" class="ps-3 text-end text-uppercase" style="font-size: 0.78rem;">TOTAL COGS</td>
                        <td class="text-end"><?= number_format($cogs,2) ?></td>
                        <td class="no-print"></td>
                    </tr>


                    <!-- GROSS PROFIT -->
                    <tr class="table-info fw-bold">
                        <td colspan="2" class="ps-3 text-end text-uppercase" style="font-size: 0.78rem;">GROSS PROFIT</td>
                        <td class="text-end text-dark">
                            <?= number_format($gross_profit,2) ?>
                        </td>
                        <td class="no-print"></td>
                    </tr>


                    <!-- EXPENSES -->
                    <tr class="table-danger fw-bold">
                        <td colspan="4" class="ps-3">OPERATING EXPENSES</td>
                    </tr>

                    <?php foreach ($expense_rows as $row): ?>
                    <tr>
                        <td class="ps-3 font-monospace"><?= $row['gl_code'] ?></td>
                        <td><?= htmlspecialchars($row['account_name']) ?></td>
                        <td class="text-end text-danger fw-bold">
                            (<?= number_format($row['balance'],2) ?>)
                        </td>
                        <td class="text-center no-print">
                            <a href="journal_entries_view.php?gl_code=<?= urlencode($row['gl_code']) ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>"
                               class="btn btn-outline-primary btn-compact" style="font-size: 0.68rem !important; padding: 1px 4px !important;">
                                View Details
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <tr class="table-light fw-bold">
                        <td colspan="2" class="ps-3 text-end text-uppercase" style="font-size: 0.78rem;">TOTAL EXPENSES</td>
                        <td class="text-end text-danger">
                            (<?= number_format($total_expenses,2) ?>)
                        </td>
                        <td class="no-print"></td>
                    </tr>


                    <!-- NET PROFIT BEFORE TAX -->
                    <tr class="table-secondary fw-bold">
                        <td colspan="2" class="ps-3 text-end text-uppercase" style="font-size: 0.78rem;">NET PROFIT BEFORE TAX</td>
                        <td class="text-end text-dark">
                            <?= number_format($net_profit_before_tax,2) ?>
                        </td>
                        <td class="no-print"></td>
                    </tr>


                    <!-- TAX -->
                    <tr>
                        <td class="ps-3 font-monospace">TAX</td>
                        <td><?= htmlspecialchars($tax_name) ?></td>
                        <td class="text-end text-danger fw-semibold">
                            <?= number_format($tax,2) ?>
                        </td>
                        <td class="text-center no-print">
                            <a href="../tax_rates/manage_tax_rates.php"
                               class="btn btn-outline-warning btn-compact" style="font-size: 0.68rem !important; padding: 1px 4px !important;">
                                Manage Tax
                            </a>
                        </td>
                    </tr>


                    <!-- FINAL PROFIT -->
                    <tr class="table-dark text-white fw-bold">
                        <td colspan="2" class="ps-3 text-end text-uppercase" style="font-size: 0.78rem;">NET SURPLUS / DEFICIT</td>
                        <td class="text-end">
                            <?= number_format($net_profit_after_tax,2) ?>
                        </td>
                        <td class="no-print"></td>
                    </tr>

                </tbody>
            </table>

        </div>
    </div>

</div>
</div>


<style>
.table td,
.table th {
    vertical-align: middle;
}

.font-monospace {
    font-family: "Courier New", monospace;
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

<?php include '../includes/footer.php'; ?>