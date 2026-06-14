<?php
/**
 * modules/gl/cash_bank_statement.php
 * Path Fix: Using ../../ to reach root directory from /modules/gl/[cite: 2]
 */
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date   = $_GET['to_date'] ?? date('Y-m-d');
$gl_code   = $_GET['gl_code'] ?? '';

// Fetch only Cash/Bank Accounts for the dropdown[cite: 2]
$accounts_query = $conn->query("SELECT account_code, account_name FROM chart_of_accounts WHERE account_code BETWEEN '17000' AND '17399' ORDER BY account_code ASC");

include '../../includes/header.php';
include '../../includes/sidebar.php';

$transactions = [];
$opening_balance = 0;
$account_name = "All Cash & Bank Accounts";

if ($gl_code) {
    // Get account name[cite: 2]
    $name_stmt = $conn->prepare("SELECT account_name FROM chart_of_accounts WHERE account_code = ?");
    $name_stmt->bind_param("s", $gl_code);
    $name_stmt->execute();
    $account_name = $name_stmt->get_result()->fetch_assoc()['account_name'] ?? $gl_code;

    // Calculate Opening Balance[cite: 2]
    $ob_stmt = $conn->prepare("SELECT SUM(debit - credit) as balance FROM journal_entries WHERE gl_code = ? AND transaction_date < ?");
    $ob_stmt->bind_param("ss", $gl_code, $from_date);
    $ob_stmt->execute();
    $opening_balance = (float)($ob_stmt->get_result()->fetch_assoc()['balance'] ?? 0);

    // Fetch Transactions for selected period[cite: 2]
    $tr_stmt = $conn->prepare("SELECT transaction_date, reference, description, debit, credit FROM journal_entries WHERE gl_code = ? AND transaction_date BETWEEN ? AND ? ORDER BY transaction_date ASC, id ASC");
    $tr_stmt->bind_param("sss", $gl_code, $from_date, $to_date);
    $tr_stmt->execute();
    $transactions = $tr_stmt->get_result();
}
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div>
                <h3 class="fw-bold text-primary"><i class="fas fa-university me-2"></i>Cash & Bank Statement</h3>
                <p class="text-muted small">GL Range: 17000 - 17399</p>
            </div>
            
            <!-- Updated Links with Corrected Local Paths[cite: 1] -->
            <div class="btn-group shadow-sm ms-3">
                <a href="/mmi_cfms/reports/balance_sheet.php" class="btn btn-sm btn-success">Balance Sheet</a>
                <a href="/mmi_cfms/reports/chart_of_accounts.php" class="btn btn-sm btn-outline-secondary">Chart of Accounts</a>
                <a href="/mmi_cfms/modules/gl/journal_list.php" class="btn btn-sm btn-outline-secondary">Journal List</a>
            </div>

            <form class="row g-2 bg-white p-3 rounded shadow-sm border ms-auto">
                <div class="col-auto">
                    <select name="gl_code" class="form-select form-select-sm" required>
                        <option value="">-- Select Account --</option>
                        <?php while($acc = $accounts_query->fetch_assoc()): ?>
                            <option value="<?= $acc['account_code'] ?>" <?= $gl_code == $acc['account_code'] ? 'selected' : '' ?>>
                                <?= $acc['account_code'] ?> - <?= $acc['account_name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <input type="date" name="from_date" class="form-control form-control-sm" value="<?= $from_date ?>">
                </div>
                <div class="col-auto">
                    <input type="date" name="to_date" class="form-control form-control-sm" value="<?= $to_date ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Generate</button>
                </div>
                <div class="col-auto">
                    <button onclick="window.print()" type="button" class="btn btn-sm btn-dark"><i class="fas fa-print"></i></button>
                </div>
            </form>
        </div>

        <?php if ($gl_code): ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 text-center">
                <h4 class="mb-0 fw-bold"><?= htmlspecialchars($account_name) ?></h4>
                <p class="text-muted mb-0">Period: <?= date('d M Y', strtotime($from_date)) ?> to <?= date('d M Y', strtotime($to_date)) ?></p>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Description</th>
                            <th class="text-end">Debit (In)</th>
                            <th class="text-end">Credit (Out)</th>
                            <th class="text-end">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-light italic">
                            <td colspan="3" class="text-end fw-bold">Opening Balance</td>
                            <td></td>
                            <td></td>
                            <td class="text-end fw-bold font-monospace"><?= number_format($opening_balance, 2) ?></td>
                        </tr>
                        <?php 
                        $running_balance = $opening_balance;
                        while($row = $transactions->fetch_assoc()): 
                            $running_balance += ($row['debit'] - $row['credit']);
                        ?>
                        <tr>
                            <td><?= date('d-m-Y', strtotime($row['transaction_date'])) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= $row['reference'] ?></span></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td class="text-end text-success"><?= $row['debit'] > 0 ? number_format($row['debit'], 2) : '-' ?></td>
                            <td class="text-end text-danger"><?= $row['credit'] > 0 ? number_format($row['credit'], 2) : '-' ?></td>
                            <td class="text-end font-monospace fw-bold"><?= number_format($running_balance, 2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot class="table-dark">
                        <tr>
                            <td colspan="5" class="text-end fw-bold">Closing Balance</td>
                            <td class="text-end fw-bold font-monospace"><?= number_format($running_balance, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-info text-center border-0 shadow-sm py-5">
            <i class="fas fa-info-circle fa-3x mb-3"></i>
            <h4>Please select a Cash or Bank account to generate the statement.</h4>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .font-monospace { font-family: 'Courier New', monospace; }
    @media print { 
        .no-print { display: none !important; } 
        .main-content { padding: 0; } 
        .card { border: none !important; } 
    }
</style>

<?php include '../../includes/footer.php'; ?>