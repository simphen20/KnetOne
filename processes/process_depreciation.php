<?php
/**
 * process_depreciation.php - Multi-Method Version
 * Handles Straight Line, Reducing Balance, and Exempt assets.
 * Ensures both gl_code and account_code are populated for GL visibility.
 */
require_once '../includes/auth.php';
require_once '../config/db.php';

$period = $_GET['period'] ?? date('Y-m');
// Set transaction date to the last day of the selected month
$transaction_date = date('Y-m-t', strtotime($period . "-01")); 
$reference = "DEP-AUTO-" . date('Ym', strtotime($period));

$conn->begin_transaction();

try {
    // 1. CLEAR EXISTING DATA (Prevents doubling if re-posted)
    $stmt_del_je = $conn->prepare("DELETE FROM journal_entries WHERE reference = ?");
    $stmt_del_je->bind_param("s", $reference);
    $stmt_del_je->execute();

    $stmt_del_hist = $conn->prepare("DELETE FROM asset_depreciation_history WHERE DATE_FORMAT(depreciation_date, '%Y-%m') = ?");
    $stmt_del_hist->bind_param("s", $period);
    $stmt_del_hist->execute();

    // 2. CALCULATE DEPRECIATION
    $res = $conn->query("SELECT id, cost_value, salvage_value, useful_life_years, accumulated_depreciation, depreciation_method, depreciation_rate_percent FROM assets WHERE status = 'Active'");
    $grand_total = 0;

    // Prepare history insertion once to use inside the loop
    $stmt_hist = $conn->prepare("INSERT INTO asset_depreciation_history (asset_id, depreciation_date, depreciation_amount) VALUES (?, ?, ?)");

    while ($asset = $res->fetch_assoc()) {
        $monthly = 0;
        $method = $asset['depreciation_method'];
        $cost = (float)$asset['cost_value'];
        $accum = (float)$asset['accumulated_depreciation'];
        $salvage = (float)$asset['salvage_value'];
        $book_value = $cost - $accum;
        
        // Skip calculation for Exempt assets (e.g., Land) or assets already at salvage value
        if ($method === 'Exempt' || $book_value <= $salvage) {
            continue;
        }

        if ($method === 'Reducing Balance') {
            // REDUCING BALANCE MATH: (Cost - Current Accum) * (Rate / 100) / 12
            $rate = (float)$asset['depreciation_rate_percent'];
            if ($rate > 0) {
                $monthly = ($book_value * ($rate / 100)) / 12;
            }
        } else {
            // DEFAULT TO STRAIGHT LINE MATH: (Cost - Salvage) / (Years * 12)
            $life = (float)$asset['useful_life_years'];
            if ($life > 0) {
                $monthly = ($cost - $salvage) / ($life * 12);
            }
        }

        // Safety check: Do not depreciate below salvage value
        if (($book_value - $monthly) < $salvage) {
            $monthly = $book_value - $salvage;
        }

        // Only process if there is a value to post
        if ($monthly > 0.001) { // Avoid micro-remainders
            $monthly = round($monthly, 2);
            $grand_total += $monthly;

            // A. Insert History (Ensure your DB has a trigger to update 'assets' accumulated_depreciation)
            $stmt_hist->bind_param("isd", $asset['id'], $transaction_date, $monthly);
            $stmt_hist->execute();
        }
    }

    // 3. POST TO JOURNAL (Populating both code columns for report compatibility)
    if ($grand_total > 0) {
        $desc = "Monthly Depreciation Posting - " . $period;
        $gl_expense = "50049"; // Depreciation Expense Account
        $gl_contra = "11900";  // Accumulated Depreciation Account

        // B. DEBIT: Depreciation Expense
        $stmt_dr = $conn->prepare("INSERT INTO journal_entries 
            (transaction_date, account_code, gl_code, account_name, reference, description, debit, credit) 
            VALUES (?, ?, ?, 'Depreciation Expense', ?, ?, ?, 0)");
        $stmt_dr->bind_param("sssssd", $transaction_date, $gl_expense, $gl_expense, $reference, $desc, $grand_total);
        $stmt_dr->execute();

        // C. CREDIT: Accumulated Depreciation
        $stmt_cr = $conn->prepare("INSERT INTO journal_entries 
            (transaction_date, account_code, gl_code, account_name, reference, description, debit, credit) 
            VALUES (?, ?, ?, 'Accumulated Depreciation', ?, ?, 0, ?)");
        $stmt_cr->bind_param("sssssd", $transaction_date, $gl_contra, $gl_contra, $reference, $desc, $grand_total);
        $stmt_cr->execute();
    }

    $conn->commit();
    header("Location: ../modules/assets/auto_depreciation.php?msg=posted&period=$period&amt=$grand_total");
    exit();

} catch (Exception $e) {
    if ($conn) $conn->rollback();
    die("CRITICAL ERROR: " . $e->getMessage());
}