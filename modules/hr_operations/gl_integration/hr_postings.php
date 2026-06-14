<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../../config/db.php';

include '../../../includes/header.php';
include '../../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| HR GL POSTINGS QUERY (FIXED FOR YOUR SCHEMA)
|--------------------------------------------------------------------------
| HR Expenses:
|   gl_code 50101 - 52199 (DEBIT)
|
| HR Liabilities:
|   gl_code 21210 - 21219 (CREDIT)
*/
$sql = "
SELECT 
    id,
    transaction_date,
    account_code,
    gl_code,
    debit,
    credit,
    description,
    reference
FROM journal_entries
WHERE 
    gl_code BETWEEN '50101' AND '52199'
    OR gl_code BETWEEN '21210' AND '21219'
ORDER BY transaction_date DESC, id DESC
";

$result = $conn->query($sql);

if (!$result) {
    die("<div style='padding:20px;color:red'>SQL ERROR: " . $conn->error . "</div>");
}
?>

<div class="main-content">
    <div class="container-fluid p-4">

        <!-- HEADER -->
        <div class="text-center mb-4">
            <h3 class="fw-bold text-primary">HR GL Postings</h3>
            <p class="text-muted">Integration between HR Operations and General Ledger</p>
        </div>

        <!-- TABLE -->
        <div class="card shadow border-0 rounded-4">

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-hover mb-0">

                        <thead class="table-dark">
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Reference</th>
                                <th>GL Code</th>
                                <th>Debit</th>
                                <th>Credit</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($result->num_rows > 0): ?>

                            <?php while ($row = $result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($row['transaction_date']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['description']) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= htmlspecialchars($row['reference']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if ($row['gl_code'] >= 50101 && $row['gl_code'] <= 52199): ?>
                                            <span class="text-danger fw-bold">
                                                <?= $row['gl_code'] ?>
                                                <small>(HR EXP)</small>
                                            </span>
                                        <?php elseif ($row['gl_code'] >= 21210 && $row['gl_code'] <= 21219): ?>
                                            <span class="text-primary fw-bold">
                                                <?= $row['gl_code'] ?>
                                                <small>(LIAB)</small>
                                            </span>
                                        <?php else: ?>
                                            <?= $row['gl_code'] ?>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-success fw-bold">
                                        <?= number_format($row['debit'], 2) ?>
                                    </td>

                                    <td class="text-danger fw-bold">
                                        <?= number_format($row['credit'], 2) ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center text-muted p-4">
                                    No HR postings found in General Ledger
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

    </div>
</div>

<style>
body{
    background:#f5f7fb;
}
.card{
    border-radius:16px;
}
.table thead th{
    font-size:12px;
    text-transform:uppercase;
    letter-spacing:0.5px;
}
</style>

<?php include '../../../includes/footer.php'; ?>