<?php
require_once '../../../config/db.php';

/*
|--------------------------------------------------------------------------
| EMPLOYEE EXIT PROCESS
|--------------------------------------------------------------------------
| 1. Mark employee inactive
| 2. Trigger GL reversal or final settlement
| 3. Log into journal_entries
*/

$id = (int)$_GET['id'];

// Update employee status
$conn->query("UPDATE hr_employees SET status='Terminated' WHERE id=$id");

// Fetch employee
$emp = $conn->query("SELECT * FROM hr_employees WHERE id=$id")->fetch_assoc();

// Final settlement posting
$amount = $emp['net_salary'];

$conn->query("
INSERT INTO journal_entries (
    entry_date,
    description,
    account_debit,
    account_credit,
    amount,
    reference_type,
    reference_id
)
VALUES (
    CURDATE(),
    'Final Employee Settlement - {$emp['full_name']}',
    52199,
    21219,
    $amount,
    'HR_EXIT',
    $id
)
");

header("Location: ../employee_view.php?id=$id&msg=exited");
exit();