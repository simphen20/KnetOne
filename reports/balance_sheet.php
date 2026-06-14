<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$as_of_date = $_GET['as_of_date'] ?? date('Y-m-d');
$view_mode  = $_GET['view_mode'] ?? 'detailed'; 

include '../includes/header.php';
include '../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| 1. CALCULATE NET RETAINED EARNINGS
|--------------------------------------------------------------------------
*/
$pl_sql = "SELECT 
            SUM(CASE WHEN ca.account_type='Revenue' THEN (je.credit-je.debit) ELSE 0 END) AS total_revenue,
            SUM(CASE WHEN ca.account_type='Expense' THEN (je.debit-je.credit) ELSE 0 END) AS total_expense
        FROM journal_entries je
        LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
        WHERE je.transaction_date <= ?";

$stmt = $conn->prepare($pl_sql);
$stmt->bind_param("s", $as_of_date);
$stmt->execute();
$pl_data = $stmt->get_result()->fetch_assoc();

$profit_before_tax = (float)($pl_data['total_revenue'] ?? 0) - (float)($pl_data['total_expense'] ?? 0);
$corp_tax = ($profit_before_tax > 0) ? round($profit_before_tax * 0.30, 2) : 0;
$retained_earnings = $profit_before_tax - $corp_tax;

/*
|--------------------------------------------------------------------------
| 2. CLOSING STOCK VALUATION
|--------------------------------------------------------------------------
*/
$stock_sql = "SELECT SUM(CASE
                WHEN movement_type IN ('Receipt','Adjustment') THEN quantity * unit_cost
                WHEN movement_type IN ('Issue','WriteOff') THEN -(quantity * unit_cost)
                ELSE 0 END) AS valuation
              FROM stock_movements WHERE movement_date <= ?";
$stock_stmt = $conn->prepare($stock_sql);
$stock_stmt->bind_param("s", $as_of_date);
$stock_stmt->execute();
$closing_stock = (float)($stock_stmt->get_result()->fetch_assoc()['valuation'] ?? 0);

/*
|--------------------------------------------------------------------------
| 3. MASTER DATA ENGINE WITH INTELLIGENT SENSING (CLASSIFICATION)
|--------------------------------------------------------------------------
*/
$sql = "SELECT je.gl_code, ca.account_type, 
               COALESCE(ca.account_name, je.account_name) AS account_name,
               SUM(CASE WHEN ca.account_type IN ('Asset','Expense') THEN (je.debit - je.credit) ELSE (je.credit - je.debit) END) AS balance
        FROM journal_entries je
        LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
        WHERE je.transaction_date <= ?
        GROUP BY je.gl_code, ca.account_type, account_name
        HAVING ABS(balance) > 0.01
        ORDER BY je.gl_code ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $as_of_date);
$stmt->execute();
$raw_balances = $stmt->get_result();

// Initialize our contextually classified buckets
$groups = [
    'NCA' => ['title' => 'Non-Current Assets', 'total' => 0, 'items' => []],
    'Trade_Receivables' => ['title' => 'Trade Receivables', 'total' => 0, 'items' => []],
    'Other_Receivables' => ['title' => 'Other Receivables', 'total' => 0, 'items' => []],
    'Cash_Equivalents' => ['title' => 'Cash and Cash Equivalents', 'total' => 0, 'items' => []],
    'Equity' => ['title' => 'Equity', 'total' => 0, 'items' => []],
    'Trade_Payables' => ['title' => 'Trade Payables', 'total' => 0, 'items' => []],
    'Other_Payables' => ['title' => 'Other Payables / Provisions', 'total' => 0, 'items' => []],
    'Long_Term_Liabilities' => ['title' => 'Long Term Liabilities', 'total' => 0, 'items' => []],
];

while ($row = $raw_balances->fetch_assoc()) {
    $name = strtolower($row['account_name']);
    $code = (int)$row['gl_code'];
    $bal = (float)$row['balance'];
    $type = $row['account_type'];

    if ($type === 'Asset') {
        // Skip stock sub-ledgers handled by physical valuations
        if ($code >= 15101 && $code <= 15119) continue;

        if ($code < 15000) {
            $groups['NCA']['items'][] = $row;
            $groups['NCA']['total'] += $bal;
        } elseif (strpos($name, 'receivable') !== false && (strpos($name, 'trade') !== false || strpos($name, 'customer') !== false)) {
            $groups['Trade_Receivables']['items'][] = $row;
            $groups['Trade_Receivables']['total'] += $bal;
        } elseif (strpos($name, 'cash') !== false || strpos($name, 'bank') !== false || ($code >= 17000 && $code <= 17399)) {
            $groups['Cash_Equivalents']['items'][] = $row;
            $groups['Cash_Equivalents']['total'] += $bal;
        } else {
            $groups['Other_Receivables']['items'][] = $row;
            $groups['Other_Receivables']['total'] += $bal;
        }
    } elseif ($type === 'Equity') {
        $groups['Equity']['items'][] = $row;
        $groups['Equity']['total'] += $bal;
    } elseif ($type === 'Liability') {
        if (strpos($name, 'payable') !== false && (strpos($name, 'trade') !== false || strpos($name, 'supplier') !== false)) {
            $groups['Trade_Payables']['items'][] = $row;
            $groups['Trade_Payables']['total'] += $bal;
        } elseif (strpos($name, 'long term') !== false || strpos($name, 'non-current') !== false || strpos($name, 'mortgage') !== false || strpos($name, 'bond') !== false) {
            $groups['Long_Term_Liabilities']['items'][] = $row;
            $groups['Long_Term_Liabilities']['total'] += $bal;
        } else {
            $groups['Other_Payables']['items'][] = $row;
            $groups['Other_Payables']['total'] += $bal;
        }
    }
}

// Factor virtual calculated balances into their correct semantic buckets
$total_assets = $groups['NCA']['total'] + $closing_stock + $groups['Trade_Receivables']['total'] + $groups['Other_Receivables']['total'] + $groups['Cash_Equivalents']['total'];
$total_eq_liab = $groups['Equity']['total'] + $retained_earnings + $groups['Trade_Payables']['total'] + $groups['Other_Payables']['total'] + $corp_tax + $groups['Long_Term_Liabilities']['total'];
?>

<style>
.main-content { font-size: 0.85rem; }
.table-compact-bs { font-size: 0.8rem !important; width: 100%; }
.table-compact-bs th, .table-compact-bs td { padding: 4px 12px !important; vertical-align: middle !important; }
.btn-compact { padding: 2px 8px !important; font-size: 0.75rem !important; height: 26px; }
.font-monospace { font-family: "Courier New", monospace; }
.category-header { background-color: #f1f3f5; font-weight: bold; color: #495057; }
</style>

<div class="main-content">
<div class="container-fluid pt-2 pb-4">

    <div class="card shadow-sm border-0 mb-3 no-print">
        <div class="card-body py-2 px-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="text-primary fw-bold mb-0" style="font-size: 1.25rem;"><i class="fas fa-balance-scale me-1"></i> Statement of Financial Position</h3>
                    <small class="text-muted">As at <?= date('d M Y', strtotime($as_of_date)) ?></small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group">
                        <a href="?as_of_date=<?= $as_of_date ?>&view_mode=detailed" class="btn btn-compact <?= $view_mode === 'detailed' ? 'btn-primary' : 'btn-outline-primary' ?>">Detailed View</a>
                        <a href="?as_of_date=<?= $as_of_date ?>&view_mode=condensed" class="btn btn-compact <?= $view_mode === 'condensed' ? 'btn-primary' : 'btn-outline-primary' ?>">Condensed View</a>
                    </div>
                    <form method="GET" class="d-flex gap-1 mb-0 align-items-center">
                        <input type="hidden" name="view_mode" value="<?= htmlspecialchars($view_mode) ?>">
                        <input type="date" name="as_of_date" class="form-control form-control-sm" style="height: 26px; width: 130px;" value="<?= $as_of_date ?>">
                        <button type="submit" class="btn btn-primary btn-compact">Generate</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <table class="table table-hover align-middle mb-0 table-compact-bs">
                <thead class="table-dark">
                    <tr>
                        <th class="ps-3" style="width: 15%;">GL Code</th>
                        <th style="width: 50%;">Account Description</th>
                        <th class="text-end" style="width: 23%;">Amount (RWF)</th>
                        <th class="text-center no-print" style="width: 12%;">Action</th>
                    </tr>
                </thead>
                <tbody>

                <tr class="table-primary fw-bold"><td colspan="4" class="ps-3">1. ASSETS</td></tr>
                
                <?php if ($view_mode === 'condensed'): ?>
                    <tr><td class="ps-3 text-muted">-</td><td class="fw-semibold"><?= $groups['NCA']['title'] ?></td><td class="text-end fw-bold"><?= number_format($groups['NCA']['total'], 2) ?></td><td class="no-print"></td></tr>
                <?php else: ?>
                    <tr class="category-header"><td colspan="4" class="ps-3"><?= $groups['NCA']['title'] ?></td></tr>
                    <?php foreach ($groups['NCA']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td><?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <tr class="category-header"><td colspan="4" class="ps-3">Current Assets</td></tr>
                
                <tr><td class="ps-3 font-monospace">15100</td><td>Closing Stock Valuation</td><td class="text-end fw-semibold text-primary"><?= number_format($closing_stock, 2) ?></td><td class="no-print text-center"><a href="journal_entries_view.php?gl_code=15100&as_of=<?= $as_of_date ?>" class="btn btn-outline-info btn-compact"><i class="fas fa-box"></i></a></td></tr>

                <?php if ($view_mode === 'condensed'): ?>
                    <tr><td class="ps-3 text-muted">-</td><td><?= $groups['Trade_Receivables']['title'] ?></td><td class="text-end"><?= number_format($groups['Trade_Receivables']['total'], 2) ?></td><td class="no-print"></td></tr>
                <?php else: ?>
                    <?php foreach ($groups['Trade_Receivables']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td class="text-muted ps-4">↳ <?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($view_mode === 'condensed'): ?>
                    <tr><td class="ps-3 text-muted">-</td><td><?= $groups['Other_Receivables']['title'] ?></td><td class="text-end"><?= number_format($groups['Other_Receivables']['total'], 2) ?></td><td class="no-print"></td></tr>
                <?php else: ?>
                    <?php foreach ($groups['Other_Receivables']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td class="text-muted ps-4">↳ <?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($view_mode === 'condensed'): ?>
                    <tr><td class="ps-3 text-muted">-</td><td><?= $groups['Cash_Equivalents']['title'] ?></td><td class="text-end fw-bold text-success"><?= number_format($groups['Cash_Equivalents']['total'], 2) ?></td><td class="no-print"></td></tr>
                <?php else: ?>
                    <?php foreach ($groups['Cash_Equivalents']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td class="text-muted ps-4">↳ <?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <tr class="table-success fw-bold"><td colspan="2" class="ps-3 text-end">TOTAL ASSETS</td><td class="text-end text-dark border-bottom"><?= number_format($total_assets, 2) ?></td><td class="no-print"></td></tr>


                <tr class="table-primary fw-bold"><td colspan="4" class="ps-3">2. EQUITY & LIABILITIES</td></tr>
                
                <?php if ($view_mode === 'condensed'): ?>
                    <tr><td class="ps-3 text-muted">-</td><td class="fw-semibold">Total Shareholders Equity</td><td class="text-end fw-bold"><?= number_format($groups['Equity']['total'] + $retained_earnings, 2) ?></td><td class="no-print"></td></tr>
                <?php else: ?>
                    <tr class="category-header"><td colspan="4" class="ps-3"><?= $groups['Equity']['title'] ?></td></tr>
                    <?php foreach ($groups['Equity']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td><?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                    <tr><td class="ps-3 font-monospace">3999</td><td>Retained Earnings (Net Yield)</td><td class="text-end text-success fw-semibold"><?= number_format($retained_earnings, 2) ?></td><td class="text-center no-print"><a href="profit_loss.php?as_of_date=<?= $as_of_date ?>" class="btn btn-outline-success btn-compact"><i class="fas fa-chart-line"></i></a></td></tr>
                <?php endif; ?>

                <tr class="category-header"><td colspan="4" class="ps-3">Liabilities Classification</td></tr>

                <?php if ($view_mode === 'condensed'): ?>
                    <tr><td class="ps-3 text-muted">-</td><td><?= $groups['Long_Term_Liabilities']['title'] ?></td><td class="text-end"><?= number_format($groups['Long_Term_Liabilities']['total'], 2) ?></td><td class="no-print"></td></tr>
                <?php else: ?>
                    <?php foreach ($groups['Long_Term_Liabilities']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td class="text-muted ps-4">↳ Long Term: <?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($view_mode === 'condensed'): ?>
                    <tr><td class="ps-3 text-muted">-</td><td><?= $groups['Trade_Payables']['title'] ?></td><td class="text-end"><?= number_format($groups['Trade_Payables']['total'], 2) ?></td><td class="no-print"></td></tr>
                <?php else: ?>
                    <?php foreach ($groups['Trade_Payables']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td class="text-muted ps-4">↳ <?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <tr><td class="ps-3 font-monospace">21499</td><td>Corporation Tax Provisions (30%)</td><td class="text-end text-danger"><?= number_format($corp_tax, 2) ?></td><td class="no-print"></td></tr>
                <?php if ($view_mode === 'detailed'): ?>
                    <?php foreach ($groups['Other_Payables']['items'] as $item): ?>
                        <tr><td class="ps-3 font-monospace"><?= $item['gl_code'] ?></td><td class="text-muted ps-4">↳ <?= $item['account_name'] ?></td><td class="text-end"><?= number_format($item['balance'], 2) ?></td><td class="text-center no-print"><a href="journal_entries_view.php?gl_code=<?= $item['gl_code'] ?>&as_of=<?= $as_of_date ?>" class="btn btn-outline-primary btn-compact"><i class="fas fa-eye"></i></a></td></tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td class="ps-3 text-muted">-</td><td>Other Operating Payables</td><td class="text-end"><?= number_format($groups['Other_Payables']['total'], 2) ?></td><td class="no-print"></td></tr>
                <?php endif; ?>

                <tr class="table-success fw-bold"><td colspan="2" class="ps-3 text-end">TOTAL EQUITY & LIABILITIES</td><td class="text-end text-dark border-bottom"><?= number_format($total_eq_liab, 2) ?></td><td class="no-print"></td></tr>

                </tbody>
            </table>

            <?php
            $difference = round($total_assets - $total_eq_liab, 2);
            $balanced = abs($difference) < 1;
            ?>
            <div class="p-2 bg-light border-top no-print">
                <div class="alert <?= $balanced ? 'alert-success' : 'alert-danger' ?> alert-compact mb-0 row align-items-center mx-0">
                    <div class="col">
                        <i class="fas <?= $balanced ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> me-1"></i>
                        <strong><?= $balanced ? 'Balanced Successfully' : 'Out of Balance' ?></strong>
                        <?php if (!$balanced): ?>
                            | Difference Error: <span class="fw-bold"><?= number_format($difference, 2) ?> Rwf</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>