<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$journal_id = intval($_GET['id'] ?? 0);

if ($journal_id <= 0) {
    die("<div class='alert alert-danger'>Invalid Journal ID</div>");
}

/*
|--------------------------------------------------------------------------
| Fetch Journal Header
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT *
    FROM journals
    WHERE id = ?
");
$stmt->bind_param("i", $journal_id);
$stmt->execute();
$journal = $stmt->get_result()->fetch_assoc();

if (!$journal) {
    die("<div class='alert alert-danger'>Journal not found.</div>");
}

/*
|--------------------------------------------------------------------------
| Fetch Journal Lines
|--------------------------------------------------------------------------
*/
$lines_stmt = $conn->prepare("
    SELECT *
    FROM journal_lines
    WHERE journal_id = ?
    ORDER BY id ASC
");
$lines_stmt->bind_param("i", $journal_id);
$lines_stmt->execute();
$lines = $lines_stmt->get_result();

$totalDebit = 0;
$totalCredit = 0;
?>

<div class="container-fluid">

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h5 class="fw-bold text-primary">
                <?= htmlspecialchars($journal['journal_reference']) ?>
            </h5>
        </div>

        <div class="col-md-6 text-end">
            <span class="badge bg-success">
                <?= strtoupper($journal['status']) ?>
            </span>
        </div>
    </div>

    <!-- Journal Info -->
    <div class="row mb-3">
        <div class="col-md-4">
            <strong>Date:</strong><br>
            <?= date('d M Y', strtotime($journal['journal_date'])) ?>
        </div>

        <div class="col-md-4">
            <strong>Period:</strong><br>
            <?= htmlspecialchars($journal['period']) ?>
        </div>

        <div class="col-md-4">
            <strong>Reference:</strong><br>
            <?= htmlspecialchars($journal['reference']) ?>
        </div>
    </div>

    <div class="mb-4">
        <strong>Description:</strong><br>
        <?= nl2br(htmlspecialchars($journal['description'])) ?>
    </div>

    <!-- Lines -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-primary">
                <tr>
                    <th>#</th>
                    <th>GL Code</th>
                    <th>Account Name</th>
                    <th>Description</th>
                    <th class="text-end">Debit</th>
                    <th class="text-end">Credit</th>
                </tr>
            </thead>
            <tbody>

            <?php 
            $i = 1;
            while ($line = $lines->fetch_assoc()):
                $totalDebit += $line['debit'];
                $totalCredit += $line['credit'];
            ?>

                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($line['gl_code']) ?></td>
                    <td><?= htmlspecialchars($line['account_name']) ?></td>
                    <td><?= htmlspecialchars($line['description']) ?></td>

                    <td class="text-end text-primary fw-bold">
                        <?= number_format($line['debit'], 2) ?>
                    </td>

                    <td class="text-end text-danger fw-bold">
                        <?= number_format($line['credit'], 2) ?>
                    </td>
                </tr>

            <?php endwhile; ?>

            </tbody>

            <tfoot>
                <tr class="table-dark">
                    <th colspan="4" class="text-end">
                        TOTAL
                    </th>

                    <th class="text-end">
                        <?= number_format($totalDebit, 2) ?>
                    </th>

                    <th class="text-end">
                        <?= number_format($totalCredit, 2) ?>
                    </th>
                </tr>
            </tfoot>
        </table>
    </div>

</div>