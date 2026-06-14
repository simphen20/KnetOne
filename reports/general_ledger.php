<?php
// reports/general_ledger.php
require_once '../includes/auth.php';
require_once '../config/db.php';

$start_date = $_GET['start_date'] ?? date('Y-01-01');
$end_date   = $_GET['end_date'] ?? date('Y-m-d');
$filter_id  = $_GET['filter_id'] ?? 'all';

include '../includes/header.php';
include '../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| SAFE WHERE CLAUSE
|--------------------------------------------------------------------------
*/
$where = "je.transaction_date BETWEEN '".$conn->real_escape_string($start_date)."' 
          AND '".$conn->real_escape_string($end_date)."'";

if ($filter_id !== 'all') {
    if (is_numeric($filter_id)) {
        $where .= " AND ca.id = ".intval($filter_id);
    }
}

/*
|--------------------------------------------------------------------------
| FETCH GENERAL LEDGER ENTRIES
|--------------------------------------------------------------------------
*/
$sql = "
SELECT 
    je.id,
    je.transaction_date,
    je.reference,
    je.description,
    je.debit,
    je.credit,
    je.account_code,
    
    COALESCE(
        ca.account_name,
        je.account_name,
        'Unknown Account'
    ) AS account_name

FROM journal_entries je

LEFT JOIN chart_of_accounts ca 
    ON je.account_code = ca.account_code

WHERE $where

ORDER BY 
    je.account_code ASC,
    je.transaction_date ASC,
    je.id ASC
";

$result = $conn->query($sql);

/*
|--------------------------------------------------------------------------
| GROUP BY GL CODE
|--------------------------------------------------------------------------
*/
$ledger_accounts = [];
$grand_debit = 0;
$grand_credit = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {

        $account_code = $row['account_code'] ?: 'UNASSIGNED';

        if (!isset($ledger_accounts[$account_code])) {
            $ledger_accounts[$account_code] = [
                'account_name' => $row['account_name'],
                'transactions' => [],
                'total_debit' => 0,
                'total_credit' => 0
            ];
        }

        $ledger_accounts[$account_code]['transactions'][] = $row;

        $ledger_accounts[$account_code]['total_debit'] += (float)$row['debit'];
        $ledger_accounts[$account_code]['total_credit'] += (float)$row['credit'];

        $grand_debit += (float)$row['debit'];
        $grand_credit += (float)$row['credit'];
    }
}
?>

<style>
    /* Compact ledger table structure */
    .table-compact-gl {
        font-size: 0.55rem !important; 
        width: 100%;
    }

    .table-compact-gl th,
    .table-compact-gl td {
        padding: 2px 4px !important; 
        line-height: 1.1 !important;
        vertical-align: middle !important;
    }

    .account-header {
        background: #1e40af !important;
        color: white !important;
        font-weight: bold;
    }

    .account-header td {
        font-size: 0.6rem !important; 
        padding: 3px 4px !important;
    }

    .subtotal-row {
        background: #f8fafc !important;
        font-weight: bold;
    }

    .gl-badge {
        background: #e2e8f0;
        color: #1e293b;
        padding: 1px 4px;
        border-radius: 3px;
        font-family: monospace;
        font-weight: bold;
        font-size: 0.52rem !important;
    }

    @media print {
        .no-print {
            display: none !important;
        }

        .main-content {
            padding: 0 !important;
        }
    }
</style>

<div class="main-content">
    <!-- Reduced top padding from py-4 to pt-1 for tight layout positioning -->
    <div class="container-fluid pt-1 pb-4">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-2 no-print">
            <div>
                <h2 class="fw-bold text-primary mb-0" style="font-size: 1.3rem;">
                    <i class="fas fa-book-open me-2"></i>
                    General Ledger Report
                </h2>
                <p class="text-muted mb-0 extra-small" style="font-size: 11px;">
                    Grouped by GL Code | <?= date('d M Y', strtotime($start_date)) ?> - <?= date('d M Y', strtotime($end_date)) ?>
                </p>
            </div>

            <button onclick="window.print()" class="btn btn-sm btn-dark">
                <i class="fas fa-print me-1"></i> Print
            </button>
        </div>

        <!-- FILTER -->
        <div class="card shadow-sm border-0 mb-3 no-print">
            <div class="card-body bg-light py-2">
                <form method="GET" class="row g-2 align-items-end">

                    <div class="col-md-5">
                        <label class="fw-bold text-muted mb-1" style="font-size: 11px;">Filter Account</label>
                        <select name="filter_id" class="form-select form-select-sm" style="font-size: 11px;">
                            <option value="all">All Accounts</option>

                            <?php
                            $accounts = $conn->query("
                                SELECT id, account_code, account_name 
                                FROM chart_of_accounts
                                ORDER BY account_code ASC
                            ");

                            while($acc = $accounts->fetch_assoc()):
                                $selected = ($filter_id == $acc['id']) ? 'selected' : '';
                            ?>
                                <option value="<?= $acc['id'] ?>" <?= $selected ?>>
                                    <?= $acc['account_code'] ?> - <?= $acc['account_name'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="fw-bold text-muted mb-1" style="font-size: 11px;">Period</label>
                        <div class="input-group input-group-sm">
                            <input type="date" name="start_date" class="form-control" style="font-size: 11px;" value="<?= $start_date ?>">
                            <input type="date" name="end_date" class="form-control" style="font-size: 11px;" value="<?= $end_date ?>">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <button class="btn btn-sm btn-primary w-100" style="font-size: 11px; height: 31px;">
                            Filter Report
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- SEARCH BAR DIRECTLY ABOVE TABLE -->
        <div class="row mb-2 no-print">
            <div class="col-md-4 ms-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted" style="font-size: 11px;">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" 
                           id="glTableSearch" 
                           class="form-control border-start-0 ps-1" 
                           placeholder="Search reference, description, code..." 
                           style="font-size: 11px; height: 28px;">
                </div>
            </div>
        </div>

        <!-- LEDGER TABLE -->
        <div class="card shadow-sm border-0">
            <div class="table-responsive">

                <table class="table table-bordered table-hover table-compact-gl mb-0" id="glMainTable">

                    <thead class="table-dark">
                        <tr>
                            <th style="width: 8%;">Date</th>
                            <th style="width: 12%;">Reference</th>
                            <th style="width: 30%;">Description</th>
                            <th style="width: 8%;">GL Code</th>
                            <th style="width: 18%;">Account Name</th>
                            <th class="text-end" style="width: 8%;">Debit</th>
                            <th class="text-end" style="width: 8%;">Credit</th>
                            <th class="text-end" style="width: 8%;">Balance</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if(empty($ledger_accounts)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted" style="font-size: 11px;">
                                No transactions found.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach($ledger_accounts as $code => $account): ?>

                            <!-- ACCOUNT HEADER -->
                            <tr class="account-header">
                                <td colspan="8">
                                    GL CODE: <?= htmlspecialchars($code) ?>
                                    -
                                    <?= htmlspecialchars($account['account_name']) ?>
                                </td>
                            </tr>

                            <?php
                            $running_balance = 0;

                            foreach($account['transactions'] as $txn):

                                $debit = (float)$txn['debit'];
                                $credit = (float)$txn['credit'];

                                $running_balance += ($debit - $credit);
                            ?>

                            <tr class="gl-data-row">
                                <td>
                                    <?= date('d/m/Y', strtotime($txn['transaction_date'])) ?>
                                </td>

                                <td class="searchable-cell">
                                    <?= htmlspecialchars($txn['reference']) ?>
                                </td>

                                <td class="searchable-cell">
                                    <?= htmlspecialchars($txn['description']) ?>
                                </td>

                                <td class="searchable-cell">
                                    <span class="gl-badge">
                                        <?= htmlspecialchars($code) ?>
                                    </span>
                                </td>

                                <td class="searchable-cell">
                                    <?= htmlspecialchars($account['account_name']) ?>
                                </td>

                                <td class="text-end">
                                    <?= $debit > 0 ? number_format($debit, 2) : '-' ?>
                                </td>

                                <td class="text-end">
                                    <?= $credit > 0 ? number_format($credit, 2) : '-' ?>
                                </td>

                                <td class="text-end fw-bold">
                                    <?= number_format($running_balance, 2) ?>
                                </td>
                            </tr>

                            <?php endforeach; ?>

                            <!-- ACCOUNT TOTAL -->
                            <tr class="subtotal-row">
                                <td colspan="5" class="text-end">
                                    Total for <?= htmlspecialchars($code) ?>
                                </td>

                                <td class="text-end">
                                    <?= number_format($account['total_debit'], 2) ?>
                                </td>

                                <td class="text-end">
                                    <?= number_format($account['total_credit'], 2) ?>
                                </td>

                                <td class="text-end">
                                    <?= number_format($account['total_debit'] - $account['total_credit'], 2) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    <?php endif; ?>

                    </tbody>

                    <!-- GRAND TOTAL -->
                    <tfoot class="table-primary fw-bold" style="font-size: 0.58rem;">
                        <tr>
                            <td colspan="5" class="text-end">
                                GRAND TOTAL
                            </td>

                            <td class="text-end">
                                <?= number_format($grand_debit, 2) ?>
                            </td>

                            <td class="text-end">
                                <?= number_format($grand_credit, 2) ?>
                            </td>

                            <td class="text-end">
                                <?= number_format($grand_debit - $grand_credit, 2) ?>
                            </td>
                        </tr>
                    </tfoot>

                </table>
            </div>
        </div>

    </div>
</div>

<!-- CLIENT SIDE REAL-TIME SEARCH SCRIPT -->
<script>
document.getElementById('glTableSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase().trim();
    let rows = document.querySelectorAll('#glMainTable tbody .gl-data-row');
    
    rows.forEach(function(row) {
        let contentText = '';
        let cells = row.querySelectorAll('.searchable-cell');
        
        cells.forEach(function(cell) {
            contentText += cell.textContent.toLowerCase() + ' ';
        });
        
        if (contentText.indexOf(filter) > -1) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>