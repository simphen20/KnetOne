<?php
// reports/custom_report_builder.php - Enterprise Report Builder v2

require_once '../includes/auth.php';
require_once '../config/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$is_generated = isset($_POST['generate_report']);

$report_data = [];
$format = $_POST['format'] ?? 'summary';
$title = $_POST['title'] ?? 'Custom Financial Report';

$from_date = $_POST['from_date'] ?? date('Y-01-01');
$to_date   = $_POST['to_date'] ?? date('Y-m-d');

$selected_accounts = $_POST['accounts'] ?? [];

$total_debit = 0;
$total_credit = 0;
$total_balance = 0;

/**
 * EXPORT TO CSV (Excel-ready)
 */
if (isset($_POST['export_csv']) && isset($_SESSION['report_cache'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="report_export.csv"');

    $output = fopen("php://output", "w");

    fputcsv($output, ['GL Code', 'Account', 'Debit', 'Credit', 'Balance']);

    foreach ($_SESSION['report_cache'] as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

/**
 * GENERATE REPORT
 */
if ($is_generated) {

    if (empty($selected_accounts)) {
        $error = "Select at least one account.";
    } else {

        $placeholders = implode(',', array_fill(0, count($selected_accounts), '?'));
        $types = str_repeat('i', count($selected_accounts));

        if ($format === 'detailed') {

            $sql = "SELECT 
                        je.transaction_date,
                        je.gl_code,
                        COALESCE(ca.account_name, je.account_name) AS account_name,
                        je.description,
                        je.debit,
                        je.credit
                    FROM journal_entries je
                    LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
                    WHERE je.gl_code IN ($placeholders)
                    AND je.transaction_date BETWEEN ? AND ?
                    ORDER BY je.transaction_date DESC";

            $stmt = $conn->prepare($sql);
            $params = array_merge($selected_accounts, [$from_date, $to_date]);
            $stmt->bind_param($types . "ss", ...$params);
            $stmt->execute();
            $report_data = $stmt->get_result();

        } else {

            $sql = "SELECT 
                        je.gl_code,
                        COALESCE(ca.account_name, je.account_name) AS account_name,
                        SUM(je.debit) AS debit,
                        SUM(je.credit) AS credit,
                        SUM(je.debit - je.credit) AS balance
                    FROM journal_entries je
                    LEFT JOIN chart_of_accounts ca ON je.gl_code = ca.account_code
                    WHERE je.gl_code IN ($placeholders)
                    AND je.transaction_date BETWEEN ? AND ?
                    GROUP BY je.gl_code, account_name";

            $stmt = $conn->prepare($sql);
            $params = array_merge($selected_accounts, [$from_date, $to_date]);
            $stmt->bind_param($types . "ss", ...$params);
            $stmt->execute();
            $report_data = $stmt->get_result();
        }

        // Cache for export
        $_SESSION['report_cache'] = [];

    }
}
?>

<style>
/* ===========================
   REPORT ENGINE STYLING
=========================== */

.report-box {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
}

.report-title {
    font-size: 22px;
    font-weight: 700;
    color: #0d6efd;
}

.report-table th {
    background: #f1f3f5;
    font-size: 13px;
}

.text-debit { color: #dc3545; font-weight: 600; }
.text-credit { color: #198754; font-weight: 600; }
.text-bold { font-weight: 700; }
.text-underline { text-decoration: underline; }
.section-header {
    background: #e9ecef;
    font-weight: bold;
    padding: 8px;
}
</style>

<div class="main-content">
<div class="container-fluid">

    <div class="d-flex justify-content-between mb-3">
        <div>
            <h3 class="report-title"><?= htmlspecialchars($title) ?></h3>
            <small class="text-muted">Financial Report Engine v2</small>
        </div>
    </div>

    <!-- BUILDER FORM -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <form method="POST">

                <div class="row">

                    <div class="col-md-6">
                        <label class="fw-bold">Select Accounts</label>
                        <select name="accounts[]" multiple class="form-control" size="10" required>
                            <?php
                            $accs = $conn->query("SELECT account_code, account_name FROM chart_of_accounts");
                            while ($a = $accs->fetch_assoc()) {
                                echo "<option value='{$a['account_code']}'>{$a['account_code']} - {$a['account_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-6">

                        <label>Date Range</label>
                        <div class="input-group mb-3">
                            <input type="date" name="from_date" class="form-control" value="<?= $from_date ?>">
                            <input type="date" name="to_date" class="form-control" value="<?= $to_date ?>">
                        </div>

                        <label>Format</label><br>

                        <input type="radio" name="format" value="summary" checked> Summary
                        <input type="radio" name="format" value="detailed" class="ms-3"> Detailed

                        <hr>

                        <button class="btn btn-primary w-100" name="generate_report">
                            Generate Report
                        </button>

                        <?php if ($is_generated): ?>
                        <button class="btn btn-success w-100 mt-2" name="export_csv">
                            Export Excel (CSV)
                        </button>
                        <?php endif; ?>

                    </div>

                </div>

            </form>

        </div>
    </div>

    <!-- REPORT OUTPUT -->
    <?php if ($is_generated && !$error): ?>
    <div class="report-box shadow-sm">

        <table class="table report-table table-bordered">
            <thead>
                <tr>
                    <?php if ($format === 'detailed'): ?>
                        <th>Date</th>
                        <th>Account</th>
                        <th>Description</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Credit</th>
                    <?php else: ?>
                        <th>GL Code</th>
                        <th>Account</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Credit</th>
                        <th class="text-end">Balance</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody>
                <?php while ($row = $report_data->fetch_assoc()): ?>

                    <?php
                    $total_debit += $row['debit'] ?? 0;
                    $total_credit += $row['credit'] ?? 0;
                    $total_balance += $row['balance'] ?? 0;
                    ?>

                    <tr>
                        <?php if ($format === 'detailed'): ?>
                            <td><?= $row['transaction_date'] ?></td>
                            <td><?= $row['account_name'] ?></td>
                            <td><?= $row['description'] ?></td>
                            <td class="text-debit text-end"><?= number_format($row['debit'],2) ?></td>
                            <td class="text-credit text-end"><?= number_format($row['credit'],2) ?></td>
                        <?php else: ?>
                            <td><?= $row['gl_code'] ?></td>
                            <td class="text-bold"><?= $row['account_name'] ?></td>
                            <td class="text-end"><?= number_format($row['debit'],2) ?></td>
                            <td class="text-end"><?= number_format($row['credit'],2) ?></td>
                            <td class="text-end text-bold"><?= number_format($row['balance'],2) ?></td>
                        <?php endif; ?>
                    </tr>

                <?php endwhile; ?>
            </tbody>

            <tfoot>
                <tr class="fw-bold bg-light">
                    <td colspan="<?= $format === 'detailed' ? 3 : 2 ?>">TOTAL</td>
                    <td class="text-end"><?= number_format($total_debit,2) ?></td>
                    <td class="text-end"><?= number_format($total_credit,2) ?></td>
                    <?php if ($format === 'summary'): ?>
                        <td class="text-end"><?= number_format($total_balance,2) ?></td>
                    <?php endif; ?>
                </tr>
            </tfoot>

        </table>

    </div>
    <?php endif; ?>

</div>
</div>

<?php include '../includes/footer.php'; ?>