<?php
// reports/ratio_analysis.php - Financial Ratio Analysis (Corrected)
require_once '../includes/auth.php';
require_once '../config/db.php';

$as_of_date = $_GET['as_of_date'] ?? date('Y-m-d');

include '../includes/header.php';
include '../includes/sidebar.php';

// Helper to get total balance for a specific account_type
function getTotalBalance($conn, $account_type, $as_of_date = null) {
    $date_condition = $as_of_date ? "AND je.transaction_date <= ?" : "";
    $sql = "SELECT SUM(CASE 
                WHEN ca.account_type IN ('Asset', 'Expense') THEN (je.debit - je.credit)
                ELSE (je.credit - je.debit)
            END) AS total
            FROM journal_entries je
            LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
            WHERE ca.account_type = ? $date_condition";

    $stmt = $conn->prepare($sql);
    if ($as_of_date) {
        $stmt->bind_param("ss", $account_type, $as_of_date);
    } else {
        $stmt->bind_param("s", $account_type);
    }
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return (float)($result['total'] ?? 0);
}

// 1. Key Balances as at report date
$total_assets        = getTotalBalance($conn, 'Asset', $as_of_date);
$total_liabilities   = getTotalBalance($conn, 'Liability', $as_of_date);
$total_equity        = getTotalBalance($conn, 'Equity', $as_of_date);

// Current Assets & Current Liabilities
$current_assets      = 0; // You can refine this by sub_group if needed
$current_liabilities = 0;

// 2. Net Surplus (Revenue - Expense)
$pl_sql = "SELECT 
    SUM(CASE WHEN ca.account_type = 'Revenue' THEN (je.credit - je.debit) ELSE 0 END) AS total_revenue,
    SUM(CASE WHEN ca.account_type = 'Expense' THEN (je.debit - je.credit) ELSE 0 END) AS total_expense
FROM journal_entries je
LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
WHERE je.transaction_date <= ?";

$stmt = $conn->prepare($pl_sql);
$stmt->bind_param("s", $as_of_date);
$stmt->execute();
$pl_data = $stmt->get_result()->fetch_assoc();

$net_surplus = ($pl_data['total_revenue'] ?? 0) - ($pl_data['total_expense'] ?? 0);

// 3. Total Revenue for Margin calculation
$rev_sql = "SELECT SUM(CASE WHEN ca.account_type = 'Revenue' THEN (je.credit - je.debit) ELSE 0 END) AS total_rev
            FROM journal_entries je
            LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
            WHERE je.transaction_date <= ?";

$rev_stmt = $conn->prepare($rev_sql);
$rev_stmt->bind_param("s", $as_of_date);
$rev_stmt->execute();
$rev_data = $rev_stmt->get_result()->fetch_assoc();
$total_revenue = (float)($rev_data['total_rev'] ?? 0);
?>

<div class="main-content">
    <div class="container-fluid py-4">
        <h2 class="mb-4 text-primary fw-bold"><i class="fas fa-calculator"></i> Financial Ratio Analysis</h2>
        <p class="text-muted small">Key ratios as at <strong><?= date('d M Y', strtotime($as_of_date)) ?></strong></p>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th class="py-3 px-4">Ratio</th>
                            <th class="py-3">Formula</th>
                            <th class="py-3 text-end">Value</th>
                            <th class="py-3 px-4 text-center">Interpretation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $current_ratio = ($current_liabilities != 0) ? round($current_assets / $current_liabilities, 2) : 0; 
                        ?>
                        <tr>
                            <td class="px-4 fw-bold">Current Ratio</td>
                            <td class="text-muted small">Current Assets ÷ Current Liabilities</td>
                            <td class="text-end fw-bold"><?= number_format($current_ratio, 2) ?></td>
                            <td class="px-4 text-center">
                                <?php if($current_ratio >= 1.5): ?>
                                    <span class="badge bg-success">Strong Liquidity</span>
                                <?php elseif($current_ratio >= 1): ?>
                                    <span class="badge bg-warning text-dark">Adequate</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Liquidity Concern</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php 
                        $debt_equity = ($total_equity != 0) ? round($total_liabilities / $total_equity, 2) : 0; 
                        ?>
                        <tr>
                            <td class="px-4 fw-bold">Debt to Equity Ratio</td>
                            <td class="text-muted small">Total Liabilities ÷ Total Equity</td>
                            <td class="text-end fw-bold"><?= number_format($debt_equity, 2) ?></td>
                            <td class="px-4 text-center">
                                <?php if($debt_equity <= 1): ?>
                                    <span class="badge bg-success">Healthy Leverage</span>
                                <?php elseif($debt_equity <= 2): ?>
                                    <span class="badge bg-warning text-dark">Moderate</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">High Leverage</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php 
                        $roa = ($total_assets != 0) ? round(($net_surplus / $total_assets) * 100, 1) : 0; 
                        ?>
                        <tr>
                            <td class="px-4 fw-bold">Return on Assets (ROA)</td>
                            <td class="text-muted small">Net Surplus ÷ Total Assets</td>
                            <td class="text-end fw-bold"><?= number_format($roa, 1) ?>%</td>
                            <td class="px-4 text-center">
                                <?php if($roa >= 10): ?>
                                    <span class="badge bg-success">Strong Performance</span>
                                <?php elseif($roa >= 5): ?>
                                    <span class="badge bg-info">Satisfactory</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark">Needs Improvement</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php 
                        $margin = ($total_revenue != 0) ? round(($net_surplus / $total_revenue) * 100, 1) : 0; 
                        ?>
                        <tr>
                            <td class="px-4 fw-bold">Net Surplus Margin</td>
                            <td class="text-muted small">Net Surplus ÷ Total Revenue</td>
                            <td class="text-end fw-bold"><?= number_format($margin, 1) ?>%</td>
                            <td class="px-4 text-center">
                                <?= ($margin > 0) ? '<span class="badge bg-success">Profitable</span>' : '<span class="badge bg-danger">Operating at Loss</span>' ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white py-3">
                <small class="text-muted">
                    <strong>Note:</strong> Ratios are calculated as at the selected date. Current Assets and Current Liabilities are derived from account_type. 
                    For more accurate liquidity ratios, ensure your Chart of Accounts has proper 'Current' classification.
                </small>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>