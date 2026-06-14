<?php
// modules/gl/process_reversal.php

require_once '../../config/db.php';
require_once '../../includes/auth.php';

if (!has_permission('gl_post')) {
    die("Access Denied");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$journal_reference = trim($_POST['journal_reference'] ?? '');
$narration         = trim($_POST['narration'] ?? '');
$confirm_reversal  = $_POST['confirm_reversal'] ?? '';

if (empty($journal_reference)) {
    die("Journal reference is required.");
}

/*
|--------------------------------------------------------------------------
| FETCH ORIGINAL ENTRIES
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT *
    FROM journal_entries
    WHERE reference = ?
    ORDER BY id ASC
");
$stmt->bind_param("s", $journal_reference);
$stmt->execute();
$entries = $stmt->get_result();

if ($entries->num_rows == 0) {
    die("
        <div style='padding:20px'>
            <h3 style='color:red'>Journal Not Found</h3>
            <p>No journal entries found for reference:
            <strong>{$journal_reference}</strong></p>
        </div>
    ");
}

/*
|--------------------------------------------------------------------------
| STEP 1: SHOW PREVIEW BEFORE REVERSAL
|--------------------------------------------------------------------------
*/
if ($confirm_reversal !== "YES") {
?>
<!DOCTYPE html>
<html>
<head>
    <title>Journal Reversal Preview</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/plugins/fontawesome/css/all.min.css">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-lg border-0">

        <div class="card-header bg-danger text-white">
            <h3 class="mb-0">
                <i class="fas fa-exchange-alt me-2"></i>
                Journal Reversal Confirmation
            </h3>
        </div>

        <div class="card-body">

            <div class="alert alert-warning">
                <strong>Original Journal Reference:</strong>
                <?= htmlspecialchars($journal_reference) ?><br>

                <strong>Reversal Narration:</strong>
                <?= htmlspecialchars($narration) ?>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Account</th>
                            <th class="text-end">Original Debit</th>
                            <th class="text-end">Original Credit</th>
                            <th class="text-end text-success">Reversal Debit</th>
                            <th class="text-end text-danger">Reversal Credit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $entries->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($row['account_name']) ?><br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($row['account_code']) ?>
                                    </small>
                                </td>

                                <td class="text-end">
                                    <?= number_format($row['debit'], 2) ?>
                                </td>

                                <td class="text-end">
                                    <?= number_format($row['credit'], 2) ?>
                                </td>

                                <td class="text-end text-success fw-bold">
                                    <?= number_format($row['credit'], 2) ?>
                                </td>

                                <td class="text-end text-danger fw-bold">
                                    <?= number_format($row['debit'], 2) ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="reversal_journal.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-arrow-left me-2"></i>Cancel
                </a>

                <form method="POST">
                    <input type="hidden"
                           name="journal_reference"
                           value="<?= htmlspecialchars($journal_reference) ?>">

                    <input type="hidden"
                           name="narration"
                           value="<?= htmlspecialchars($narration) ?>">

                    <input type="hidden"
                           name="confirm_reversal"
                           value="YES">

                    <button type="submit" class="btn btn-danger btn-lg">
                        <i class="fas fa-check-circle me-2"></i>
                        Confirm Reversal
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

</body>
</html>
<?php
exit;
}

/*
|--------------------------------------------------------------------------
| STEP 2: FINAL REVERSAL POSTING
|--------------------------------------------------------------------------
*/
try {

    $conn->begin_transaction();

    $reverse_ref = "REV-" . $journal_reference;

    /*
    |--------------------------------------------------------------------------
    | Prevent duplicate reversal
    |--------------------------------------------------------------------------
    */
    $check = $conn->prepare("
        SELECT id
        FROM journals
        WHERE journal_reference = ?
    ");
    $check->bind_param("s", $reverse_ref);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        throw new Exception("This journal has already been reversed.");
    }

    /*
    |--------------------------------------------------------------------------
    | Create reversal journal header
    |--------------------------------------------------------------------------
    */
    $period  = date('Y-m');
    $user_id = $_SESSION['user_id'];

    $insertJournal = $conn->prepare("
        INSERT INTO journals
        (
            reference,
            journal_date,
            journal_reference,
            description,
            period,
            initiated_by,
            status
        )
        VALUES
        (
            ?,
            CURDATE(),
            ?,
            ?,
            ?,
            ?,
            'posted'
        )
    ");

    $insertJournal->bind_param(
        "ssssi",
        $journal_reference,
        $reverse_ref,
        $narration,
        $period,
        $user_id
    );

    $insertJournal->execute();

    $newJournalId = $conn->insert_id;

    /*
    |--------------------------------------------------------------------------
    | Fetch original entries again
    |--------------------------------------------------------------------------
    */
    $entries2 = $conn->prepare("
        SELECT *
        FROM journal_entries
        WHERE reference = ?
    ");
    $entries2->bind_param("s", $journal_reference);
    $entries2->execute();
    $result = $entries2->get_result();

    while ($row = $result->fetch_assoc()) {

        /*
        ---------------------------------------
        Reverse debits and credits
        ---------------------------------------
        */
        $reversalDebit  = $row['credit'];
        $reversalCredit = $row['debit'];

        /*
        ---------------------------------------
        Find actual account ID
        ---------------------------------------
        */
        $accStmt = $conn->prepare("
            SELECT id
            FROM chart_of_accounts
            WHERE account_code = ?
            LIMIT 1
        ");

        $accStmt->bind_param("s", $row['account_code']);
        $accStmt->execute();

        $accountResult = $accStmt->get_result()->fetch_assoc();

        if (!$accountResult) {
            throw new Exception(
                "Account not found for Account Code: " .
                $row['account_code']
            );
        }

        $account_id = $accountResult['id'];

        /*
        |--------------------------------------------------------------------------
        | Insert into journal_lines
        |--------------------------------------------------------------------------
        */
        $line = $conn->prepare("
            INSERT INTO journal_lines
            (
                journal_id,
                account_id,
                gl_code,
                account_name,
                debit,
                credit,
                description
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $line->bind_param(
            "iissdds",
            $newJournalId,
            $account_id,
            $row['gl_code'],
            $row['account_name'],
            $reversalDebit,
            $reversalCredit,
            $narration
        );

        $line->execute();

        /*
        |--------------------------------------------------------------------------
        | Insert into journal_entries (Actual Ledger)
        |--------------------------------------------------------------------------
        */
        $entry = $conn->prepare("
            INSERT INTO journal_entries
            (
                transaction_date,
                account_code,
                gl_code,
                account_name,
                debit,
                credit,
                description,
                transaction_type,
                reference,
                journal_id
            )
            VALUES
            (
                CURDATE(),
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                'Journal Reversal',
                ?,
                ?
            )
        ");

        $entry->bind_param(
            "sssddssi",
            $row['account_code'],
            $row['gl_code'],
            $row['account_name'],
            $reversalDebit,
            $reversalCredit,
            $narration,
            $reverse_ref,
            $newJournalId
        );

        $entry->execute();
    }

    /*
    |--------------------------------------------------------------------------
    | Commit Transaction
    |--------------------------------------------------------------------------
    */
    $conn->commit();

    echo "
    <script>
        alert('Journal reversed successfully and posted to ledger.');
        window.location='journal_list.php';
    </script>
    ";

} catch (Exception $e) {

    $conn->rollback();

    echo "
    <div class='container mt-5'>
        <div class='alert alert-danger shadow'>
            <h4>Reversal Failed</h4>
            <p>{$e->getMessage()}</p>

            <a href='reversal_journal.php' class='btn btn-secondary'>
                Back
            </a>
        </div>
    </div>
    ";
}
?>