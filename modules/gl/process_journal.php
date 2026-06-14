<?php
// modules/gl/process_journal.php

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if (!has_permission('gl_post')) {
    die("Access Denied.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = $_SESSION['user_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: journal.php");
    exit;
}

$journal_date = $_POST['journal_date'] ?? date('Y-m-d');
$description  = trim($_POST['description'] ?? '');
$accounts      = $_POST['acc'] ?? [];
$memos         = $_POST['memo'] ?? [];
$debits        = $_POST['dr'] ?? [];
$credits       = $_POST['cr'] ?? [];

if (empty($accounts)) {
    die("No journal lines submitted.");
}

/*
|--------------------------------------------------------------------------
| Validate Journal Balance
|--------------------------------------------------------------------------
*/
$totalDebit = 0;
$totalCredit = 0;

foreach ($accounts as $i => $account_id) {
    $dr = floatval($debits[$i] ?? 0);
    $cr = floatval($credits[$i] ?? 0);

    $totalDebit += $dr;
    $totalCredit += $cr;
}

if ($totalDebit <= 0 || $totalCredit <= 0) {
    die("Journal must contain debit and credit values.");
}

if (round($totalDebit,2) != round($totalCredit,2)) {
    die("Journal is not balanced.");
}

/*
|--------------------------------------------------------------------------
| Generate Journal Reference
|--------------------------------------------------------------------------
*/
$journal_reference = "JRN-" . date('YmdHis');
$period = date('Y-m', strtotime($journal_date));

try {
    $conn->begin_transaction();

    /*
    |--------------------------------------------------------------------------
    | Insert Into journals table
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        INSERT INTO journals (
            reference,
            journal_date,
            journal_reference,
            description,
            period,
            initiated_by,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, 'posted')
    ");

    $reference = $journal_reference;

    $stmt->bind_param(
        "sssssi",
        $reference,
        $journal_date,
        $journal_reference,
        $description,
        $period,
        $user_id
    );

    $stmt->execute();

    $journal_id = $conn->insert_id;

    /*
    |--------------------------------------------------------------------------
    | Insert Journal Lines + Journal Entries
    |--------------------------------------------------------------------------
    */
    foreach ($accounts as $i => $account_id) {

        $account_id = intval($account_id);
        $memo = trim($memos[$i] ?? '');
        $debit = floatval($debits[$i] ?? 0);
        $credit = floatval($credits[$i] ?? 0);

        if ($account_id <= 0) {
            continue;
        }

        if ($debit <= 0 && $credit <= 0) {
            continue;
        }

        /*
        ---------------------------------------------------------
        Fetch account details
        ---------------------------------------------------------
        */
        $acc_stmt = $conn->prepare("
            SELECT account_code, account_name
            FROM chart_of_accounts
            WHERE id = ?
        ");
        $acc_stmt->bind_param("i", $account_id);
        $acc_stmt->execute();

        $acc = $acc_stmt->get_result()->fetch_assoc();

        if (!$acc) {
            throw new Exception("Invalid account selected.");
        }

        $gl_code = $acc['account_code'];
        $account_name = $acc['account_name'];

        /*
        ---------------------------------------------------------
        Insert into journal_lines
        ---------------------------------------------------------
        */
        $line_stmt = $conn->prepare("
            INSERT INTO journal_lines (
                journal_id,
                account_id,
                gl_code,
                account_name,
                debit,
                credit,
                description
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $line_stmt->bind_param(
            "iissdds",
            $journal_id,
            $account_id,
            $gl_code,
            $account_name,
            $debit,
            $credit,
            $memo
        );

        $line_stmt->execute();

        /*
        ---------------------------------------------------------
        Insert into journal_entries (GL Posting Table)
        ---------------------------------------------------------
        */
        $entry_stmt = $conn->prepare("
            INSERT INTO journal_entries (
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
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $transaction_type = "Manual Journal";

        $entry_stmt->bind_param(
            "ssssddsssi",
            $journal_date,
            $gl_code,
            $gl_code,
            $account_name,
            $debit,
            $credit,
            $description,
            $transaction_type,
            $journal_reference,
            $journal_id
        );

        $entry_stmt->execute();
    }

    $conn->commit();

    $_SESSION['success'] = "Journal posted successfully. Ref: " . $journal_reference;

    header("Location: journal_list.php");
    exit;

} catch (Exception $e) {
    $conn->rollback();

    die("Posting failed: " . $e->getMessage());
}
?>