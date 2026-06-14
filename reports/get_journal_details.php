<?php
// reports/get_journal_details.php

require_once '../includes/auth.php';
require_once '../config/db.php';

if (!isset($_GET['id'])) {
    die("Invalid request");
}

$journal_id = intval($_GET['id']);

/*
|--------------------------------------------------------------------------
| JOURNAL HEADER
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("SELECT * FROM journals WHERE id = ?");
$stmt->bind_param("i", $journal_id);
$stmt->execute();
$journal = $stmt->get_result()->fetch_assoc();

if (!$journal) {
    die("<div class='alert alert-danger'>Journal not found</div>");
}

/*
|--------------------------------------------------------------------------
| JOURNAL LINES
|--------------------------------------------------------------------------
*/
$stmt2 = $conn->prepare("
    SELECT jl.*, 
           coa.account_name,
           coa.account_code
    FROM journal_lines jl
    LEFT JOIN chart_of_accounts coa ON jl.account_id = coa.id
    WHERE jl.journal_id = ?
");
$stmt2->bind_param("i", $journal_id);
$stmt2->execute();
$lines = $stmt2->get_result();

/*
|--------------------------------------------------------------------------
| COMPANY INFO
|--------------------------------------------------------------------------
*/
$company = $conn->query("SELECT * FROM company_settings LIMIT 1")->fetch_assoc();
?>

<!-- PRINT STYLE -->
<style>
.print-area { font-family: Arial; }
.table th { background:#0d6efd; color:#fff; }
@media print {
    .no-print { display:none; }
}
</style>

<div class="print-area">

    <!-- COMPANY HEADER -->
    <div class="text-center border-bottom pb-2 mb-3">
        <?php if (!empty($company['logo'])): ?>
            <img src="../<?= $company['logo'] ?>" style="height:70px;">
        <?php endif; ?>

        <h4 class="mt-2 mb-0"><?= htmlspecialchars($company['company_name'] ?? 'COMPANY') ?></h4>
        <small>
            <?= htmlspecialchars($company['address'] ?? '') ?> |
            <?= htmlspecialchars($company['phone'] ?? '') ?> |
            <?= htmlspecialchars($company['email'] ?? '') ?>
        </small>
    </div>

    <!-- JOURNAL INFO -->
    <div class="row mb-3">
        <div class="col-md-6">
            <b>Journal Ref:</b> <?= $journal['journal_reference'] ?>
        </div>
        <div class="col-md-6 text-end">
            <b>Date:</b> <?= $journal['journal_date'] ?>
        </div>
    </div>

    <p><b>Description:</b> <?= htmlspecialchars($journal['description']) ?></p>

    <!-- LINES -->
    <div class="table-responsive">
        <table class="table table-bordered table-sm">
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Description</th>
                    <th class="text-end">Debit</th>
                    <th class="text-end">Credit</th>
                </tr>
            </thead>

            <tbody>
                <?php
                $debit = 0;
                $credit = 0;

                while ($row = $lines->fetch_assoc()):
                    $debit += $row['debit'];
                    $credit += $row['credit'];
                ?>
                    <tr>
                        <td>
                            <?= $row['account_code'] ?> - <?= $row['account_name'] ?>
                        </td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td class="text-end"><?= number_format($row['debit'], 2) ?></td>
                        <td class="text-end"><?= number_format($row['credit'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>

            <tfoot>
                <tr>
                    <th colspan="2" class="text-end">TOTAL</th>
                    <th class="text-end"><?= number_format($debit, 2) ?></th>
                    <th class="text-end"><?= number_format($credit, 2) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- SIGNATURES -->
    <div class="row mt-5 text-center">
        <div class="col-md-4">
            <hr>
            <b>Prepared By</b>
        </div>

        <div class="col-md-4">
            <hr>
            <b>Reviewed / Verified</b>
        </div>

        <div class="col-md-4">
            <hr>
            <b>Approved By</b>
        </div>
    </div>

    <!-- PRINT BUTTON -->
    <div class="text-end no-print mt-3">
        <button onclick="window.print()" class="btn btn-dark">
            <i class="fas fa-print"></i> Print
        </button>
    </div>

</div>