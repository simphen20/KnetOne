<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$gl_code = $_GET['gl_code'] ?? '';
$as_of   = $_GET['as_of'] ?? date('Y-m-d');

include '../includes/header.php';
include '../includes/sidebar.php';

if (empty($gl_code)) {
    die("Invalid GL Code.");
}

/*
|--------------------------------------------------------------------------
| FETCH ACCOUNT NAME
|--------------------------------------------------------------------------
*/
$account_sql = "SELECT account_name 
                FROM chart_of_accounts 
                WHERE account_code = ?
                LIMIT 1";

$account_stmt = $conn->prepare($account_sql);
$account_stmt->bind_param("s", $gl_code);
$account_stmt->execute();

$account_result = $account_stmt->get_result()->fetch_assoc();
$account_name = $account_result['account_name'] ?? 'Unknown Account';

/*
|--------------------------------------------------------------------------
| FETCH JOURNAL TRANSACTIONS & SINGLE-PASS PROCESSING
|--------------------------------------------------------------------------
*/
$sql = "SELECT 
            id,
            transaction_date,
            reference,
            full_name,
            supplier_name,
            description,
            transaction_type,
            debit,
            credit
        FROM journal_entries
        WHERE gl_code = ?
        AND transaction_date <= ?
        ORDER BY transaction_date DESC, id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $gl_code, $as_of);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
$summary_by_name = [];
$total_debit = 0.0;
$total_credit = 0.0;

// Process transactions, accumulate global totals, and group by full name in a single pass
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
    
    $debit_val  = (float)$row['debit'];
    $credit_val = (float)$row['credit'];
    
    $total_debit  += $debit_val;
    $total_credit += $credit_val;
    
    // Aggregate data for the Name Summary breakdown
    $name_key = !empty(trim($row['full_name'])) ? trim($row['full_name']) : 'Unassigned / Other';
    if (!isset($summary_by_name[$name_key])) {
        $summary_by_name[$name_key] = [
            'debit'  => 0.0,
            'credit' => 0.0
        ];
    }
    $summary_by_name[$name_key]['debit']  += $debit_val;
    $summary_by_name[$name_key]['credit'] += $credit_val;
}

$balance = $total_debit - $total_credit;
ksort($summary_by_name); // Keep summary sorted alphabetically
?>

<div class="main-content">
    <div class="container-fluid py-4">

        <!-- HEADER -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3 class="text-primary fw-bold mb-1">
                        <i class="fas fa-book"></i> Journal Entry Details
                    </h3>
                    <p class="mb-0 text-muted">
                        GL Code:
                        <strong><?= htmlspecialchars($gl_code) ?></strong>
                        —
                        <?= htmlspecialchars($account_name) ?>
                    </p>
                    <small class="text-muted">
                        Transactions up to:
                        <?= date('d M Y', strtotime($as_of)) ?>
                    </small>
                </div>

                <div class="no-print">
                    <a href="balance_sheet.php?as_of_date=<?= $as_of ?>"
                       class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button onclick="window.print()"
                            class="btn btn-dark">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>

        <!-- SEARCH AND SUMMARY CONTROLS -->
        <div class="row mb-4 g-3 no-print">
            <div class="col-md-6">
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" 
                           id="nameSearchInput" 
                           class="form-control border-start-0" 
                           placeholder="Filter ledger by Full Name..." 
                           onkeyup="filterLedgerByName()">
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <button class="btn btn-outline-primary shadow-sm" 
                        type="button" 
                        data-bs-toggle="collapse" 
                        data-bs-target="#fullNameSummaryCollapse" 
                        aria-expanded="false" 
                        aria-controls="fullNameSummaryCollapse">
                    <i class="fas fa-chart-pie me-1"></i> View Summary by Full Name
                </button>
            </div>
        </div>

        <!-- COLLAPSIBLE SUMMARY SECTION -->
        <div class="collapse mb-4" id="fullNameSummaryCollapse">
            <div class="card card-body shadow-sm border-0 bg-light">
                <h5 class="text-dark fw-bold mb-3">
                    <i class="fas fa-calculator text-primary me-2"></i> Financial Summary per Full Name
                </h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered bg-white mb-0 align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Full Name</th>
                                <th class="text-end" style="width: 20%;">Total Debit</th>
                                <th class="text-end" style="width: 20%;">Total Credit</th>
                                <th class="text-end" style="width: 20%;">Net Position</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($summary_by_name)): ?>
                                <?php foreach ($summary_by_name as $name => $amounts): 
                                    $net_position = $amounts['debit'] - $amounts['credit'];
                                    $position_class = $net_position >= 0 ? 'text-success' : 'text-danger';
                                ?>
                                    <tr>
                                        <td class="fw-semibold text-secondary"><?= htmlspecialchars($name) ?></td>
                                        <td class="text-end text-success"><?= number_format($amounts['debit'], 2) ?></td>
                                        <td class="text-end text-danger"><?= number_format($amounts['credit'], 2) ?></td>
                                        <td class="text-end fw-bold <?= $position_class ?>"><?= number_format($net_position, 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-2 text-muted">No summary data available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TRANSACTION TABLE -->
        <div class="card shadow border-0">
            <div class="card-body p-0">
                <table class="table table-hover table-bordered mb-0 align-middle" id="journalEntriesTable">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Full Name</th>
                            <th>Supplier</th>
                            <th>Description</th>
                            <th>Transaction Type</th>
                            <th class="text-end" style="width: 12%;">Debit</th>
                            <th class="text-end" style="width: 12%;">Credit</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($transactions)): ?>
                            <?php foreach ($transactions as $row): ?>
                                <tr class="ledger-row">
                                    <td>
                                        <?= date('d M Y', strtotime($row['transaction_date'])) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($row['reference']) ?>
                                    </td>
                                    <td class="target-full-name">
                                        <?= htmlspecialchars($row['full_name'] ?: '-') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($row['supplier_name'] ?: '-') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($row['description']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?= htmlspecialchars($row['transaction_type']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-success fw-bold">
                                        <?= number_format($row['debit'], 2) ?>
                                    </td>
                                    <td class="text-end text-danger fw-bold">
                                        <?= number_format($row['credit'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr id="noTransactionsRow">
                                <td colspan="8" class="text-center py-4 text-muted">
                                    No transactions found for this GL Code.
                                </td>
                            </tr>
                        <?php endif; ?>
                        <!-- Dynamic JS fallback fallback when filters find nothing -->
                        <tr id="noResultsRow" style="display: none;">
                            <td colspan="8" class="text-center py-4 text-muted">
                                No matching names found matching your current filter.
                            </td>
                        </tr>
                    </tbody>

                    <!-- TOTALS -->
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="6" class="text-end">Total Debit:</td>
                            <td class="text-end text-success"><?= number_format($total_debit, 2) ?></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end">Total Credit:</td>
                            <td></td>
                            <td class="text-end text-danger"><?= number_format($total_credit, 2) ?></td>
                        </tr>
                        <tr class="table-primary">
                            <td colspan="6" class="text-end">Net Balance:</td>
                            <td colspan="2" class="text-end text-dark">
                                <?= number_format($balance, 2) ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
/**
 * Filters the primary journal entry table in real-time based on Full Name input.
 */
function filterLedgerByName() {
    const input = document.getElementById("nameSearchInput");
    const filter = input.value.trim().toUpperCase();
    const table = document.getElementById("journalEntriesTable");
    const rows = table.getElementsByClassName("ledger-row");
    const noResultsRow = document.getElementById("noResultsRow");
    
    let visibleCount = 0;

    for (let i = 0; i < rows.length; i++) {
        const nameCell = rows[i].getElementsByClassName("target-full-name")[0];
        if (nameCell) {
            const txtValue = nameCell.textContent || nameCell.innerText;
            
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                rows[i].style.display = "";
                visibleCount++;
            } else {
                rows[i].style.display = "none";
            }
        }
    }

    // Toggle alternative empty row placeholder if search matches nothing
    if (rows.length > 0) {
        noResultsRow.style.display = (visibleCount === 0) ? "" : "none";
    }
}
</script>

<style>
.table td,
.table th {
    vertical-align: middle;
}

.badge {
    font-size: 11px;
}

#nameSearchInput:focus {
    box-shadow: none;
    border-color: #ced4da;
}

@media print {
    .btn,
    .sidebar,
    .navbar,
    .no-print,
    .collapse:not(.show) {
        display: none !important;
    }

    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    
    .collapse.show {
        display: block !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

<?php include '../includes/footer.php'; ?>