<?php
// reports/changes_in_equity.php - Statement of Changes in Equity (Inventory Integrated)
require_once '../includes/auth.php';
require_once '../config/db.php';

$start_date = $_GET['start_date'] ?? date('Y-01-01');
$end_date   = $_GET['end_date']   ?? date('Y-m-d');

/**
 * 1. Physical Stock Movement Logic
 * We calculate the net financial impact of stock issues and write-offs 
 * during the period to ensure they are reflected in the Retained Earnings.
 */
$stock_impact_sql = "SELECT SUM(CASE 
    WHEN movement_type IN ('Issue', 'WriteOff') THEN (quantity * unit_cost)
    ELSE 0 END) AS total_stock_expense
    FROM stock_movements 
    WHERE movement_date BETWEEN ? AND ?";
$st_stmt = $conn->prepare($stock_impact_sql);
$st_stmt->bind_param("ss", $start_date, $end_date);
$st_stmt->execute();
$physical_stock_expense = (float)($st_stmt->get_result()->fetch_assoc()['total_stock_expense'] ?? 0);

/**
 * 2. Calculate Net Surplus / Deficit
 * Note: We exclude manual stock GL entries (15100-15119) to prevent double counting
 * if physical stock movements are already being used to calculate the surplus.
 */
$surplus_sql = "SELECT 
    SUM(CASE WHEN ca.account_type = 'Revenue' THEN (je.credit - je.debit) ELSE 0 END) AS total_revenue,
    SUM(CASE WHEN ca.account_type = 'Expense' AND (je.gl_code < 15100 OR je.gl_code > 15119) 
             THEN (je.debit - je.credit) ELSE 0 END) AS total_expense
FROM journal_entries je
LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
WHERE je.transaction_date BETWEEN ? AND ?";

$stmt = $conn->prepare($surplus_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$pl_data = $stmt->get_result()->fetch_assoc();

$total_revenue = (float)($pl_data['total_revenue'] ?? 0);
$total_expense = (float)($pl_data['total_expense'] ?? 0) + $physical_stock_expense;
$net_profit_before_tax = $total_revenue - $total_expense;

// Applying 28% Corporate Tax for MMI Compliance
$corp_tax = ($net_profit_before_tax > 0) ? round($net_profit_before_tax * 0.28, 2) : 0;
$current_surplus = $net_profit_before_tax - $corp_tax;

/**
 * 3. Opening Equity Balances (Accumulated before start_date)
 */
$opening_sql = "SELECT 
    SUM(CASE WHEN (ca.account_type = 'Equity' AND ca.account_name LIKE '%Capital%') THEN (je.credit - je.debit) ELSE 0 END) AS open_capital,
    SUM(CASE WHEN (ca.account_type = 'Equity' AND ca.account_name NOT LIKE '%Capital%') OR ca.account_type IN ('Revenue','Expense') THEN (je.credit - je.debit) ELSE 0 END) AS open_retained
FROM journal_entries je
LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
WHERE je.transaction_date < ?";

$open_stmt = $conn->prepare($opening_sql);
$open_stmt->bind_param("s", $start_date);
$open_stmt->execute();
$open_data = $open_stmt->get_result()->fetch_assoc();

$open_capital  = (float)($open_data['open_capital'] ?? 0);
$open_retained = (float)($open_data['open_retained'] ?? 0);

/**
 * 4. Capital Contributions (Current Period)
 */
$capital_sql = "SELECT SUM(je.credit - je.debit) AS cap_move
                FROM journal_entries je
                LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
                WHERE ca.account_type = 'Equity' 
                  AND ca.account_name LIKE '%Capital%'
                  AND je.transaction_date BETWEEN ? AND ?";

$cap_stmt = $conn->prepare($capital_sql);
$cap_stmt->bind_param("ss", $start_date, $end_date);
$cap_stmt->execute();
$capital_contributions = (float)($cap_stmt->get_result()->fetch_assoc()['cap_move'] ?? 0);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    /* 20% Font scale reduction and tight line spacing */
    .table-equity-compact {
        font-size: 0.8rem !important;
        width: 100%;
    }
    
    /* 50% Row height compression via extreme padding reductions */
    .table-equity-compact th,
    .table-equity-compact td {
        padding: 4px 12px !important;
        line-height: 1.2 !important;
        vertical-align: middle !important;
    }

    .table-equity-compact td { 
        border-color: #e9ecef !important; 
    }
    
    @media print {
        .no-print { display: none !important; }
        .main-content { margin: 0; padding: 0; }
        .bg-primary { background-color: #000 !important; color: #fff !important; }
    }
</style>

<div class="main-content">
    <div class="container-fluid py-3">
        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <div>
                <h3 class="text-primary fw-bold mb-0" style="font-size: 1.25rem;"><i class="fas fa-chart-line"></i> Statement of Changes in Equity</h3>
                <small class="text-muted">Period: <?= date('d M Y', strtotime($start_date)) ?> to <?= date('d M Y', strtotime($end_date)) ?></small>
            </div>
            <form class="d-flex gap-2 bg-white p-2 rounded shadow-sm border mb-0">
                <div>
                    <label class="small fw-bold" style="font-size: 0.72rem;">From</label>
                    <input type="date" name="start_date" class="form-control form-control-sm py-0 px-2" style="font-size: 0.75rem; height: 26px;" value="<?= $start_date ?>">
                </div>
                <div>
                    <label class="small fw-bold" style="font-size: 0.72rem;">To</label>
                    <input type="date" name="end_date" class="form-control form-control-sm py-0 px-2" style="font-size: 0.75rem; height: 26px;" value="<?= $end_date ?>">
                </div>
                <button type="submit" class="btn btn-sm btn-primary btn-compact align-self-end" style="height: 26px; padding: 2px 10px !important; font-size: 0.75rem;">Filter</button>
            </form>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table table-bordered align-middle mb-0 table-equity-compact">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th class="text-start">Equity Components</th>
                            <th class="text-end" style="width: 22%;">Share Capital (Rwf)</th>
                            <th class="text-end" style="width: 22%;">Retained Earnings (Rwf)</th>
                            <th class="text-end" style="width: 22%;">Total Equity (Rwf)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fw-bold bg-light">
                            <td>Balance as at <?= date('d M Y', strtotime($start_date)) ?></td>
                            <td class="text-end"><?= number_format($open_capital, 2) ?></td>
                            <td class="text-end"><?= number_format($open_retained, 2) ?></td>
                            <td class="text-end"><?= number_format($open_capital + $open_retained, 2) ?></td>
                        </tr>

                        <tr>
                            <td>
                                Net Surplus / (Deficit) for the period
                                <br><small class="text-muted" style="font-size: 0.68rem;">(Includes physical stock adjustments & 28% tax)</small>
                            </td>
                            <td class="text-end text-muted">-</td>
                            <td class="text-end <?= $current_surplus >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= number_format($current_surplus, 2) ?>
                            </td>
                            <td class="text-end"><?= number_format($current_surplus, 2) ?></td>
                        </tr>

                        <tr>
                            <td>Additional Capital Contributed</td>
                            <td class="text-end"><?= number_format($capital_contributions, 2) ?></td>
                            <td class="text-end text-muted">-</td>
                            <td class="text-end"><?= number_format($capital_contributions, 2) ?></td>
                        </tr>

                        <?php 
                        $final_capital = $open_capital + $capital_contributions;
                        $final_retained = $open_retained + $current_surplus;
                        $final_total = $final_capital + $final_retained;
                        ?>
                        <tr class="table-primary fw-bold">
                            <td>Balance as at <?= date('d M Y', strtotime($end_date)) ?></td>
                            <td class="text-end"><?= number_format($final_capital, 2) ?></td>
                            <td class="text-end"><?= number_format($final_retained, 2) ?></td>
                            <td class="text-end" style="border-bottom: 4px double #000;">
                                <?= number_format($final_total, 2) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>