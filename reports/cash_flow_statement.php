<?php
// reports/cash_flow_statement.php
require_once '../includes/auth.php';
require_once '../config/db.php';

// Get and sanitize reporting parameters
$as_of_date   = $_GET['as_of_date'] ?? date('Y-m-d');
$start_date   = $_GET['start_date'] ?? date('Y-01-01', strtotime($as_of_date));
$view_mode    = $_GET['view_mode'] ?? 'detailed';     // Options: detailed | condensed
$group_layout = $_GET['group_layout'] ?? 'standard';  // Options: standard | bs_category

/**
 * HELPER: Fetch dynamic balance sheet movements safely partitioned by type.
 * Excludes Cash (17000-17399) and Inventory (15100-15119).
 */
function getPartitionedMovement($conn, $account_type, $start, $end) {
    $sql = "SELECT 
                ca.account_type,
                ca.account_code,
                COALESCE(ca.account_name, je.account_name) AS account_name,
                SUM(je.debit - je.credit) AS raw_movement
            FROM journal_entries je
            LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
            WHERE ca.account_type = ? 
              AND (CAST(je.gl_code AS UNSIGNED) NOT BETWEEN 17000 AND 17399)
              AND (CAST(je.gl_code AS UNSIGNED) NOT BETWEEN 15100 AND 15119)
              AND je.transaction_date BETWEEN ? AND ?
            GROUP BY je.gl_code, ca.account_type, ca.account_name
            HAVING ABS(raw_movement) > 0.01";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $account_type, $start, $end);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * HELPER: Fetch physical stock metrics
 */
function getStockValuation($conn, $date) {
    $sql = "SELECT SUM(CASE 
                WHEN movement_type IN ('Receipt', 'Adjustment') THEN (quantity * unit_cost)
                WHEN movement_type IN ('Issue', 'WriteOff') THEN -(quantity * unit_cost)
                ELSE 0 END) AS valuation
              FROM stock_movements 
              WHERE movement_date <= ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    return (float)($stmt->get_result()->fetch_assoc()['valuation'] ?? 0);
}

/**
 * HELPER: Fetch opening and closing cash pool balances
 */
function getCashPoolBalance($conn, $date, $is_before = true) {
    $operator = $is_before ? "<" : "<=";
    $sql = "SELECT SUM(je.debit - je.credit) as balance 
            FROM journal_entries je 
            WHERE CAST(je.gl_code AS UNSIGNED) BETWEEN 17000 AND 17399 
              AND je.transaction_date $operator ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    return (float)($stmt->get_result()->fetch_assoc()['balance'] ?? 0);
}

// --- CORE DATA COMPILATION ---
$pl_sql = "SELECT 
    SUM(CASE WHEN ca.account_type = 'Revenue' THEN (je.credit - je.debit) ELSE 0 END) AS total_revenue,
    SUM(CASE WHEN ca.account_type = 'Expense' THEN (je.debit - je.credit) ELSE 0 END) AS total_expense
FROM journal_entries je
LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
WHERE je.transaction_date BETWEEN ? AND ?";

$stmt_pl = $conn->prepare($pl_sql);
$stmt_pl->bind_param("ss", $start_date, $as_of_date);
$stmt_pl->execute();
$pl_data = $stmt_pl->get_result()->fetch_assoc();
$profit_before_tax = ($pl_data['total_revenue'] ?? 0) - ($pl_data['total_expense'] ?? 0);

$depreciation_adjustments = 0.00; 

$opening_stock = getStockValuation($conn, date('Y-m-d', strtotime($start_date . ' -1 day')));
$closing_stock = getStockValuation($conn, $as_of_date);
$inventory_impact = $opening_stock - $closing_stock; 

$cash_opening_balance = getCashPoolBalance($conn, $start_date, true);
$cash_closing_balance = getCashPoolBalance($conn, $as_of_date, false);

// Process data arrays to support dynamic layout mapping orders
$assets_array = [];
$total_receivables_impact = 0;
$res_assets = getPartitionedMovement($conn, 'Asset', $start_date, $as_of_date);
while($row = $res_assets->fetch_assoc()) {
    $impact = -$row['raw_movement'];
    $total_receivables_impact += $impact;
    $assets_array[] = ['name' => $row['account_name'], 'impact' => $impact];
}

$payables_array = [];
$borrowings_array = [];
$total_payables_impact = 0;
$short_term_borrowings_impact = 0;
$res_liab = getPartitionedMovement($conn, 'Liability', $start_date, $as_of_date);
while($row = $res_liab->fetch_assoc()) {
    $impact = $row['raw_movement']; 
    if (strpos(strtolower($row['account_name']), 'borrowing') !== false || strpos(strtolower($row['account_name']), 'loan') !== false) {
        $short_term_borrowings_impact += $impact;
        $borrowings_array[] = ['name' => $row['account_name'], 'impact' => $impact];
    } else {
        $total_payables_impact += $impact;
        $payables_array[] = ['name' => $row['account_name'], 'impact' => $impact];
    }
}

$total_financing_impact = 0;
$equity_array = [];
$res_equity = getPartitionedMovement($conn, 'Equity', $start_date, $as_of_date);
while($row = $res_equity->fetch_assoc()) {
    $total_financing_impact += $row['raw_movement'];
    $equity_array[] = ['name' => $row['account_name'], 'impact' => $row['raw_movement']];
}

$operating_loss_pre_wc = $profit_before_tax + $depreciation_adjustments;
$cash_generated_ops = $operating_loss_pre_wc + $total_receivables_impact + $inventory_impact + $total_payables_impact + $short_term_borrowings_impact;
$investing_net = 0.00;
$net_increase_cash = $cash_generated_ops + $investing_net + $total_financing_impact;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
.main-content { font-size: 0.85rem; }
.table-compact-cf { font-size: 0.82rem !important; width: 100%; }
.table-compact-cf th, .table-compact-cf td { padding: 5px 12px !important; line-height: 1.2 !important; }
.table-compact-cf .section-row td { padding-top: 6px !important; padding-bottom: 6px !important; border-top: 1px solid #dee2e6 !important; font-size: 0.85rem !important; }
.btn-compact { padding: 2px 8px !important; font-size: 0.75rem !important; height: 26px; }
.input-group-compact { height: 26px; }
.input-group-compact .form-control { padding: 0 6px !important; font-size: 0.75rem !important; height: 26px; width: 110px; }
.text-danger-balance { color: #dc3545 !important; }
.group-header { background-color: #f8f9fa; font-weight: bold; color: #495057; }
</style>

<div class="main-content">
    <div class="container-fluid pt-2 pb-4">

        <div class="card shadow-sm border-0 mb-3 no-print">
            <div class="card-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h3 class="text-dark fw-bold mb-0" style="font-size: 1.2rem;">STATEMENT OF CASH FLOWS</h3>
                        <small class="text-muted">Format Optimization Engine</small>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="btn-group" role="group">
                            <a href="?start_date=<?= $start_date ?>&as_of_date=<?= $as_of_date ?>&group_layout=<?= $group_layout ?>&view_mode=detailed" 
                               class="btn btn-compact <?= $view_mode === 'detailed' ? 'btn-primary' : 'btn-outline-primary' ?>">Detailed Button</a>
                            <a href="?start_date=<?= $start_date ?>&as_of_date=<?= $as_of_date ?>&group_layout=<?= $group_layout ?>&view_mode=condensed" 
                               class="btn btn-compact <?= $view_mode === 'condensed' ? 'btn-primary' : 'btn-outline-primary' ?>">Condensed Button</a>
                        </div>

                        <div class="btn-group" role="group">
                            <a href="?start_date=<?= $start_date ?>&as_of_date=<?= $as_of_date ?>&view_mode=<?= $view_mode ?>&group_layout=standard" 
                               class="btn btn-compact <?= $group_layout === 'standard' ? 'btn-dark' : 'btn-outline-dark' ?>"><i class="fas fa-stream me-1"></i> Standard View</a>
                            <a href="?start_date=<?= $start_date ?>&as_of_date=<?= $as_of_date ?>&view_mode=<?= $view_mode ?>&group_layout=bs_category" 
                               class="btn btn-compact <?= $group_layout === 'bs_category' ? 'btn-dark' : 'btn-outline-dark' ?>"><i class="fas fa-layer-group me-1"></i> Group by Balance Sheet Category</a>
                        </div>

                        <form method="GET" class="d-flex align-items-center gap-1 mb-0">
                            <input type="hidden" name="view_mode" value="<?= htmlspecialchars($view_mode) ?>">
                            <input type="hidden" name="group_layout" value="<?= htmlspecialchars($group_layout) ?>">
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= $start_date ?>">
                            <input type="date" name="as_of_date" class="form-control form-control-sm" value="<?= $as_of_date ?>">
                            <button type="submit" class="btn btn-primary btn-compact">Go</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table align-middle mb-0 table-compact-cf">
                    <thead>
                        <tr class="table-light border-bottom">
                            <th class="ps-4" style="width: 60%;">Financial Account Activity</th>
                            <th style="width: 10%;">Note</th>
                            <th class="text-end pe-4" style="width: 30%;">2023 Rwf</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if ($group_layout === 'standard'): ?>
                        <tr class="fw-bold"><td colspan="3" class="ps-4 pt-2 text-dark">Cash flows from operating activities</td></tr>
                        <tr>
                            <td class="ps-4">Profit before income tax</td>
                            <td></td>
                            <td class="text-end pe-4 <?= $profit_before_tax < 0 ? 'text-danger-balance' : '' ?>">
                                <?= $profit_before_tax < 0 ? "(" . number_format(abs($profit_before_tax)) . ")" : number_format($profit_before_tax) ?>
                            </td>
                        </tr>
                        <tr class="italic text-muted"><td colspan="3" class="ps-4">Adjustments for:</td></tr>
                        <tr>
                            <td class="ps-5 text-muted">Depreciation of property, plant and equipment</td>
                            <td>10</td>
                            <td class="text-end pe-4"><?= number_format($depreciation_adjustments) ?></td>
                        </tr>
                        <tr class="fw-bold border-top">
                            <td class="ps-4">Operating loss before working capital changes</td>
                            <td></td>
                            <td class="text-end pe-4"><?= $operating_loss_pre_wc < 0 ? "(".number_format(abs($operating_loss_pre_wc)).")" : number_format($operating_loss_pre_wc) ?></td>
                        </tr>

                        <tr class="italic text-muted"><td colspan="3" class="ps-4">Increase / (decrease) in:</td></tr>
                        
                        <?php if ($view_mode === 'detailed'): ?>
                            <?php foreach($assets_array as $asset): ?>
                                <tr>
                                    <td class="ps-5 text-muted">Trade and other receivables (<?= htmlspecialchars($asset['name']) ?>)</td>
                                    <td></td>
                                    <td class="text-end pe-4 <?= $asset['impact'] < 0 ? 'text-danger-balance' : '' ?>"><?= $asset['impact'] < 0 ? "(".number_format(abs($asset['impact'])).")" : number_format($asset['impact']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="ps-5">Trade and other receivables</td>
                                <td></td>
                                <td class="text-end pe-4 <?= $total_receivables_impact < 0 ? 'text-danger-balance' : '' ?>"><?= $total_receivables_impact < 0 ? "(".number_format(abs($total_receivables_impact)).")" : number_format($total_receivables_impact) ?></td>
                            </tr>
                        <?php endif; ?>

                        <tr>
                            <td class="ps-5">Inventories</td>
                            <td></td>
                            <td class="text-end pe-4"><?= $inventory_impact < 0 ? "(".number_format(abs($inventory_impact)).")" : ($inventory_impact == 0 ? '-' : number_format($inventory_impact)) ?></td>
                        </tr>

                        <?php if ($view_mode === 'detailed'): ?>
                            <?php foreach($payables_array as $pay): ?>
                                <tr>
                                    <td class="ps-5 text-muted">Trade and other payables (<?= htmlspecialchars($pay['name']) ?>)</td>
                                    <td>13</td>
                                    <td class="text-end pe-4 <?= $pay['impact'] < 0 ? 'text-danger-balance' : '' ?>"><?= $pay['impact'] < 0 ? "(".number_format(abs($pay['impact'])).")" : number_format($pay['impact']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="ps-5">Trade and other payables</td>
                                <td>13</td>
                                <td class="text-end pe-4 <?= $total_payables_impact < 0 ? 'text-danger-balance' : '' ?>"><?= $total_payables_impact < 0 ? "(".number_format(abs($total_payables_impact)).")" : number_format($total_payables_impact) ?></td>
                            </tr>
                        <?php endif; ?>

                        <tr>
                            <td class="ps-5 font-weight-bold">Proceeds from Short-term borrowings</td>
                            <td>8.</td>
                            <td class="text-end pe-4"><?= number_format($short_term_borrowings_impact) ?></td>
                        </tr>
                        <tr class="fw-bold border-top border-bottom">
                            <td class="ps-4">Cash generated from operations</td>
                            <td></td>
                            <td class="text-end pe-4"><?= number_format($cash_generated_ops) ?></td>
                        </tr>
                        <tr><td>Income tax paid</td><td></td><td class="text-end pe-4">-</td></tr>
                        <tr class="fw-bold table-light border-bottom"><td class="ps-4 text-primary">Net cash generated from operating activities</td><td></td><td class="text-end pe-4 text-primary"><?= number_format($cash_generated_ops) ?></td></tr>

                        <tr class="fw-bold"><td colspan="3" class="ps-4 pt-2 text-dark">Cash flows from investing activities</td></tr>
                        <tr><td class="ps-5 text-muted">Purchase of property, plant and equipment</td><td>10</td><td class="text-end pe-4">0</td></tr>
                        <tr class="fw-bold border-top border-bottom"><td class="ps-4 text-primary">Net cash used in investing activities</td><td></td><td class="text-end pe-4 text-primary">0.00</td></tr>

                        <tr class="fw-bold"><td colspan="3" class="ps-4 pt-2 text-dark">Cash flows from financing activities</td></tr>
                        <tr><td class="ps-5 text-muted">Proceeds from long-term borrowings</td><td>8.</td><td class="text-end pe-4"><?= number_format($total_financing_impact) ?></td></tr>
                        <tr class="fw-bold border-top border-bottom"><td class="ps-4 text-primary">Net cash generated from financing activities</td><td></td><td class="text-end pe-4 text-primary"><?= number_format($total_financing_impact) ?></td></tr>

                    <?php else: ?>
                        <tr class="group-header"><td colspan="3" class="ps-4">Consolidated Profit & Loss Summary Start</td></tr>
                        <tr>
                            <td class="ps-4 fw-semibold">Consolidated Profit Before Income Tax</td>
                            <td></td>
                            <td class="text-end pe-4"><?= number_format($profit_before_tax) ?></td>
                        </tr>
                        <tr>
                            <td class="ps-4 text-muted italic">Adjustments for Non-Cash Depreciation Matrix</td>
                            <td>10</td>
                            <td class="text-end pe-4"><?= number_format($depreciation_adjustments) ?></td>
                        </tr>

                        <tr class="group-header"><td colspan="3" class="ps-4">Asset Class Balance Sheet Groupings (Excluding Liquid Cash Pool)</td></tr>
                        <tr>
                            <td class="ps-4 fw-semibold">Inventory Valuation Movement Impact</td>
                            <td></td>
                            <td class="text-end pe-4"><?= number_format($inventory_impact) ?></td>
                        </tr>
                        <?php if ($view_mode === 'detailed'): ?>
                            <?php foreach($assets_array as $asset): ?>
                                <tr>
                                    <td class="ps-5 text-muted">Asset Account Change impact: <?= htmlspecialchars($asset['name']) ?></td>
                                    <td></td>
                                    <td class="text-end pe-4"><?= number_format($asset['impact']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="ps-4 text-secondary">Summary Total of Remaining Asset Account Structure Shifts</td>
                                <td></td>
                                <td class="text-end pe-4"><?= number_format($total_receivables_impact) ?></td>
                            </tr>
                        <?php endif; ?>

                        <tr class="group-header"><td colspan="3" class="ps-4">Liability Class Balance Sheet Groupings</td></tr>
                        <?php if ($view_mode === 'detailed'): ?>
                            <?php foreach($payables_array as $pay): ?>
                                <tr>
                                    <td class="ps-5 text-muted">Operating Liability Change: <?= htmlspecialchars($pay['name']) ?></td>
                                    <td>13</td>
                                    <td class="text-end pe-4"><?= number_format($pay['impact']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach($borrowings_array as $b): ?>
                                <tr>
                                    <td class="ps-5 text-muted">Financing Borrowing Allocation Change: <?= htmlspecialchars($b['name']) ?></td>
                                    <td>8.</td>
                                    <td class="text-end pe-4"><?= number_format($b['impact']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="ps-4 text-secondary">Summary Total of Net Changes in Operating Liabilities</td>
                                <td>13</td>
                                <td class="text-end pe-4"><?= number_format($total_payables_impact) ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-secondary">Summary Total of Short-term Borrowing Accounts</td>
                                <td>8.</td>
                                <td class="text-end pe-4"><?= number_format($short_term_borrowings_impact) ?></td>
                            </tr>
                        <?php endif; ?>

                        <tr class="group-header"><td colspan="3" class="ps-4">Equity Class Balance Sheet Groupings</td></tr>
                        <?php if ($view_mode === 'detailed'): ?>
                            <?php foreach($equity_array as $eq): ?>
                                <tr>
                                    <td class="ps-5 text-muted">Equity Modification Track inside: <?= htmlspecialchars($eq['name']) ?></td>
                                    <td></td>
                                    <td class="text-end pe-4"><?= number_format($eq['impact']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td class="ps-4 text-secondary">Summary Net Equity Structural Shifts</td>
                                <td></td>
                                <td class="text-end pe-4"><?= number_format($total_financing_impact) ?></td>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>

                    <tr class="table-dark"><td colspan="3" class="ps-4 text-uppercase">Cash and Cash Equivalents Reconciliation Balance Matrix</td></tr>
                    <tr class="fw-bold bg-light">
                        <td class="ps-4 text-danger">Net increase / (decrease) in cash and cash equivalents</td>
                        <td></td>
                        <td class="text-end pe-4 text-danger border-bottom"><?= $net_increase_cash < 0 ? "(".number_format(abs($net_increase_cash)).")" : number_format($net_increase_cash) ?></td>
                    </tr>
                    <tr>
                        <td class="ps-4 text-secondary">Cash and cash equivalents at 1st January 2023</td>
                        <td>12</td>
                        <td class="text-end pe-4 fw-bold text-muted"><?= number_format($cash_opening_balance) ?></td>
                    </tr>
                    <tr class="table-info fw-bold" style="border-bottom: 4px double #000 !important;">
                        <td class="ps-4 text-dark text-uppercase">Cash and cash equivalents at 31 December 2023</td>
                        <td>12</td>
                        <td class="text-end pe-4 text-dark"><?= number_format($cash_closing_balance) ?></td>
                    </tr>

                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>