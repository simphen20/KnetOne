<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $run_id = $data['run_id'];
    $target_status = $data['status']; // 'Verified' or 'Approved'
    $payroll_data = $data['items']; // Array of staff calculations

    $conn->begin_transaction();

    try {
        // 1. Update the Payroll Run Status
        $stmt = $conn->prepare("UPDATE payroll_runs SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $target_status, $run_id);
        $stmt->execute();

        // 2. If APPROVED, Post to Journal Entries
        if ($target_status === 'Approved') {
            $ref = "PAY-" . date('Ym') . "-" . $run_id;
            $date = date('Y-m-d');
            $user_id = $_SESSION['user_id'];

            $total_gross = 0;
            $total_advances = 0;
            $total_net = 0;

            foreach ($payroll_data as $item) {
                $total_gross += $item['gross'];
                $total_advances += $item['advance_deduction'];
                $total_net += $item['net_pay'];

                // Mark Advances as 'Deducted' in the HR system
                if($item['advance_deduction'] > 0) {
                    $upd_adv = $conn->prepare("UPDATE staff_advances SET status = 'Deducted' WHERE staff_id = ? AND status = 'Approved'");
                    $upd_adv->bind_param("i", $item['staff_id']);
                    $upd_adv->execute();
                }
            }

            // --- JOURNAL POSTING ---
            $j_stmt = $conn->prepare("INSERT INTO journal_entries (transaction_date, gl_code, account_code, account_name, debit, credit, description, reference, member_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $zero = 0.00;

            // DEBIT: Staff Basic Salary (Expense)
            $desc_exp = "Monthly Payroll Gross - " . date('F Y');
            $j_stmt->bind_param("ssssddssi", $date, $c="51100", $c, $n="Staff Basic Salary", $total_gross, $zero, $desc_exp, $ref, $user_id);
            $j_stmt->execute();

            // CREDIT: Staff Advances (Asset Recovery)
            if ($total_advances > 0) {
                $desc_adv = "Staff Advance Deductions - " . date('F Y');
                $j_stmt->bind_param("ssssddssi", $date, $c="16120", $c, $n="Staff Advances", $zero, $total_advances, $desc_adv, $ref, $user_id);
                $j_stmt->execute();
            }

            // CREDIT: Salaries Payable (Liability)
            $desc_pay = "Net Salaries Payable - " . date('F Y');
            $j_stmt->bind_param("ssssddssi", $date, $c="21200", $c, $n="Salaries Payable", $zero, $total_net, $desc_pay, $ref, $user_id);
            $j_stmt->execute();
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Payroll $target_status successfully!"]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}