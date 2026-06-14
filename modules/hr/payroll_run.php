<?php
/**
 * modules/hr/payroll_run.php
 * FINAL PAYROLL DISBURSEMENT MODULE - EXACT NET (W) FORMULA MATCH WITH FINAL PAY COLUMN
 * WITH ACCESS WINDOW LOCKS & PRE-POSTING SAFEGUARD ENGINE
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$current_month = date('F Y');
$msg = "";
$preview_mode = false;
$preview_data = [];

/*
|--------------------------------------------------------------------------
| GL CONFIG
|--------------------------------------------------------------------------
*/
$GL_PAYABLE_DEBIT = "21200";   // Salaries Payable
$GL_ADVANCE_CREDIT = "16120";  // Staff Advances


/*
|--------------------------------------------------------------------------
| ACCESS CONTROLS & DYNAMIC LOCK WINDOW ENGINE
|--------------------------------------------------------------------------
*/
$user_role = $_SESSION['role'] ?? 'Staff'; 
$is_admin = (strcasecmp($user_role, 'Admin') === 0);

$current_day = (int)date('j'); 
$batch_ref_check = "PAY-" . date("Ymd"); // Evaluates unique daily/monthly batch footprints

// Query the journal ledger to check if final bank/cash payroll settlement has already occurred today/this period
$check_stmt = $conn->prepare("SELECT COUNT(*) as posted FROM journal_entries WHERE reference LIKE ?");
$search_ref = "PAY-" . date("Ym") . "%";
$check_stmt->bind_param("s", $search_ref);
$check_stmt->execute();
$is_already_posted = ($check_stmt->get_result()->fetch_assoc()['posted'] ?? 0) > 0;

// Calculate dynamic status configurations
$allow_posting = false;
$button_color = "btn-danger";

if ($is_already_posted) {
    // Rule: Once posted, immediately locks out duplication vectors
    $allow_posting = false;
    $button_color = "btn-danger";
} else {
    if ($is_admin) {
        // Rule: Admin can execute settlement posting anytime from the 1st of the month
        $allow_posting = true;
        $button_color = "btn-success";
    } else {
        // Rule: Permitted staff can only unlock disbursement windows between 25th and end of month
        if ($current_day >= 25) {
            $allow_posting = true;
            $button_color = "btn-success";
        } else {
            $allow_posting = false;
            $button_color = "btn-danger";
        }
    }
}


/*
|--------------------------------------------------------------------------
| GET ACCOUNT NAME
|--------------------------------------------------------------------------
*/
function getAccountName($conn, $code)
{
    $stmt = $conn->prepare("
        SELECT account_name 
        FROM chart_of_accounts 
        WHERE account_code=?
    ");
    $stmt->bind_param("s", $code);
    $stmt->execute();

    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    return $row['account_name'] ?? "Unknown Account";
}


/*
|--------------------------------------------------------------------------
| EXACT PAYROLL NET (W) FORMULA ENGINE
|--------------------------------------------------------------------------
*/
function calculateExactNetW($gross_salary)
{
    $d = (float)$gross_salary;
    
    // Split allocations
    $e = $d * 0.5; // Basic
    $g = $d * 0.2; // Housing
    $j = $e + $g;  // CSR Base

    // 2026 Progressive PAYE (i)
    $i = 0; 
    $th = $d;
    if ($th > 200000) { $i += ($th - 200000) * 0.30; $th = 200000; }
    if ($th > 100000) { $i += ($th - 100000) * 0.20; $th = 100000; }
    if ($th > 60000)  { $i += ($th - 60000) * 0.10; }

    // Statutory Contributions
    $csr_t  = ($j * 0.06) + ($j * 0.06);     // 12% Total
    $rama_t = ($e * 0.075) + ($e * 0.075);   // 15% Total
    $mat_t  = ($j * 0.003) + ($j * 0.003);   // 0.6% Total

    // CBHI (V) - Cascaded remaining balance computation
    $v = ($d - $i - $csr_t - $rama_t - $mat_t) * 0.005;
    
    // Final Net (W)
    $w = $d - $i - $csr_t - $rama_t - $mat_t - $v;

    return max($w, 0);
}


/*
|--------------------------------------------------------------------------
| PREVIEW PAYROLL
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_preview'])) {

    $selected_ids = $_POST['selected_emps'] ?? [];

    if (empty($selected_ids)) {
        $msg = "
            <div class='alert alert-warning'>
                Please select employees first.
            </div>
        ";
    } else {

        $preview_mode = true;

        foreach ($selected_ids as $emp_id) {

            $stmt = $conn->prepare("
                SELECT id, full_name, gross_salary
                FROM hr_employees
                WHERE id=?
            ");
            $stmt->bind_param("i", $emp_id);
            $stmt->execute();

            $emp = $stmt->get_result()->fetch_assoc();

            if ($emp) {

                // Calculate Net (W)
                $net_w = calculateExactNetW($emp['gross_salary']);

                $deduction = (float)($_POST['deduction_' . $emp_id] ?? 0);

                if ($deduction > $net_w) {
                    $deduction = $net_w;
                }

                $payout = $net_w - $deduction;

                $preview_data[] = [
                    'id' => $emp['id'],
                    'name' => $emp['full_name'],
                    'total_due' => $net_w,
                    'deduction' => $deduction,
                    'payout' => $payout
                ];
            }
        }
    }
}



/*
|--------------------------------------------------------------------------
| FINAL POSTING
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_confirm_post'])) {

    // Server-side lock enforcement mechanism
    if (!$allow_posting) {
        die("Posting Error: This payroll window is closed or already posted.");
    }

    $emp_ids = $_POST['post_emp_id'] ?? [];
    $source_account = $_POST['source_account'];

    $batch_ref = "PAY-" . date("YmdHis");

    $conn->begin_transaction();

    try {

        $sql = "
            INSERT INTO journal_entries (
                transaction_date,
                account_code,
                full_name,
                gl_code,
                account_name,
                debit,
                credit,
                description,
                reference
            )
            VALUES (
                CURDATE(),
                ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $stmt = $conn->prepare($sql);

        foreach ($emp_ids as $i => $emp_id) {

            $employee_name = $_POST['post_name'][$i];
            $total_due = (float)$_POST['post_total_due'][$i];
            $deduction = (float)$_POST['post_deduction'][$i];
            $payout = (float)$_POST['post_payout'][$i];

            $description = "Payroll settlement for {$employee_name}";

            /*
            --------------------------------------------
            1. Debit Salaries Payable (Clearing Net W liability)
            --------------------------------------------
            */
            $acc_name = getAccountName($conn, $GL_PAYABLE_DEBIT);
            $zero = 0;

            $stmt->bind_param(
                "ssssddss",
                $GL_PAYABLE_DEBIT,
                $employee_name,
                $GL_PAYABLE_DEBIT,
                $acc_name,
                $total_due,
                $zero,
                $description,
                $batch_ref
            );
            $stmt->execute();


            /*
            --------------------------------------------
            2. Credit Bank/Cash Account
            --------------------------------------------
            */
            $bank_name = getAccountName($conn, $source_account);

            $stmt->bind_param(
                "ssssddss",
                $source_account,
                $employee_name,
                $source_account,
                $bank_name,
                $zero,
                $payout,
                $description,
                $batch_ref
            );
            $stmt->execute();


            /*
            --------------------------------------------
            3. Credit Staff Advances (Recovery Allocation)
            --------------------------------------------
            */
            if ($deduction > 0) {

                $advance_name = getAccountName($conn, $GL_ADVANCE_CREDIT);

                $stmt->bind_param(
                    "ssssddss",
                    $GL_ADVANCE_CREDIT,
                    $employee_name,
                    $GL_ADVANCE_CREDIT,
                    $advance_name,
                    $zero,
                    $deduction,
                    $description,
                    $batch_ref
                );
                $stmt->execute();

                /* Register Recovery Record to Balance ledger */
                $stmt2 = $conn->prepare("
                    INSERT INTO hr_advances (
                        employee_id,
                        amount,
                        type,
                        description
                    )
                    VALUES (?, ?, 'Recovery', ?)
                ");

                $negative = $deduction * -1;
                $stmt2->bind_param("ids", $emp_id, $negative, $description);
                $stmt2->execute();
            }

            /* Flag Update per employee card */
            $update = $conn->prepare("
                UPDATE hr_employees
                SET last_paid_month=?
                WHERE id=?
            ");
            $update->bind_param("si", $current_month, $emp_id);
            $update->execute();
        }

        // Keep core advance requests updated sync-state matching payroll table updates
        $conn->query("UPDATE staff_advances SET status = 'Deducted' WHERE status = 'Approved'");

        $conn->commit();
        header("Location: payroll_run.php?success=1");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        die("Posting Error: " . $e->getMessage());
    }
}


include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

    <h2 class="mb-4 text-primary fw-bold">
        Payroll Settlement
    </h2>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Payroll posted and settled successfully.
        </div>
    <?php endif; ?>

    <?= $msg ?>

<?php if(!$preview_mode): ?>

<form method="POST">

<div class="card shadow border-0 rounded-4">

    <div class="card-header bg-dark text-white fw-bold">
        Employee Salary Settlement
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th class="text-center" style="width: 5%;">Select</th>
                    <th>Employee</th>
                    <th>Gross (D)</th>
                    <th>Net (W)</th>
                    <th>Outstanding Advance</th>
                    <th style="width: 15%;">Recovery Amount</th>
                    <th class="text-primary text-end" style="width: 15%;">Final Pay</th>
                </tr>
            </thead>
            <tbody>

            <?php
            $employees = $conn->query("
                SELECT 
                    e.*,
                    COALESCE(
                        (
                            SELECT SUM(amount)
                            FROM hr_advances a
                            WHERE a.employee_id = e.id
                        ),0
                    ) as advance_balance
                FROM hr_employees e
                WHERE e.status='Active'
                ORDER BY e.full_name ASC
            ");

            while($row = $employees->fetch_assoc()):
                $net_w = calculateExactNetW($row['gross_salary']);
                $recovery_default = max(0, (float)$row['advance_balance']);
                
                // Ensure recovery doesn't exceed Net (W)
                if ($recovery_default > $net_w) {
                    $recovery_default = $net_w;
                }
                
                // Final Pay = Net (W) - Recovery Amount
                $final_pay = $net_w - $recovery_default;
            ?>

            <tr>
                <td class="text-center">
                    <input type="checkbox"
                           name="selected_emps[]"
                           value="<?= $row['id'] ?>"
                           class="form-check-input">
                </td>

                <td>
                    <strong><?= htmlspecialchars($row['full_name']) ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($row['employee_id'] ?? '') ?></small>
                </td>

                <td><?= number_format($row['gross_salary']) ?></td>

                <td class="fw-bold"><?= number_format($net_w) ?></td>

                <td class="text-danger fw-bold"><?= number_format($row['advance_balance']) ?></td>

                <td>
                    <input
                        type="number"
                        step="1"
                        class="form-control form-control-sm recovery-input"
                        name="deduction_<?= $row['id'] ?>"
                        value="<?= (int)$recovery_default ?>"
                        data-net-w="<?= $net_w ?>"
                        oninput="updateFinalPay(this, <?= $row['id'] ?>)"
                    >
                </td>

                <td class="text-end fw-bold text-primary">
                    <span id="final_pay_span_<?= $row['id'] ?>"><?= number_format($final_pay) ?></span>
                </td>
            </tr>

            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

    <div class="card-footer text-end bg-light">
        <button class="btn btn-primary px-4" name="btn_preview">
            Preview Settlement Posting
        </button>
    </div>

</div>

</form>

<script>
/**
 * Dynamic front-end updates for the new 'Final Pay' field row interactions
 */
function updateFinalPay(input, id) {
    var netW = parseFloat(input.getAttribute('data-net-w')) || 0;
    var recovery = parseFloat(input.value) || 0;

    // Cap recovery if value entered surpasses limit boundary
    if (recovery > netW) {
        recovery = netW;
        input.value = recovery;
    } else if (recovery < 0) {
        recovery = 0;
        input.value = 0;
    }

    var finalPay = netW - recovery;
    document.getElementById('final_pay_span_' + id).innerText = finalPay.toLocaleString();
}
</script>

<?php else: ?>

<form method="POST">

<div class="card shadow border-0 rounded-4 mb-4">

    <div class="card-header bg-primary text-white fw-bold">
        Payroll Posting Preview
    </div>

    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Employee</th>
                <th>Total Due [Net (W)]</th>
                <th>Advance Deduction</th>
                <th>Final Pay Payout</th>
            </tr>
        </thead>
        <tbody>

        <?php foreach($preview_data as $p): ?>

            <input type="hidden" name="post_emp_id[]" value="<?= $p['id'] ?>">
            <input type="hidden" name="post_name[]" value="<?= htmlspecialchars($p['name']) ?>">
            <input type="hidden" name="post_total_due[]" value="<?= $p['total_due'] ?>">
            <input type="hidden" name="post_deduction[]" value="<?= $p['deduction'] ?>">
            <input type="hidden" name="post_payout[]" value="<?= $p['payout'] ?>">

            <tr>
                <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                <td><?= number_format($p['total_due']) ?></td>
                <td class="text-danger"><?= number_format($p['deduction']) ?></td>
                <td class="text-success fw-bold">
                    <?= number_format($p['payout']) ?>
                </td>
            </tr>

        <?php endforeach; ?>

        </tbody>
    </table>

</div>

<div class="card shadow border-0 rounded-4 p-4">

    <label class="fw-bold mb-2">
        Select Bank/Cash Settlement Account
    </label>

    <select name="source_account" class="form-select" required>
        <option value="">Choose financial account...</option>
        <?php
        $accounts = $conn->query("
            SELECT account_code, account_name
            FROM chart_of_accounts
            WHERE account_code BETWEEN '17001' AND '17219'
        ");

        while($acc = $accounts->fetch_assoc()):
        ?>
        <option value="<?= $acc['account_code'] ?>">
            <?= $acc['account_code'] ?> - <?= htmlspecialchars($acc['account_name']) ?>
        </option>
        <?php endwhile; ?>
    </select>

    <div class="text-end mt-4">
        <button type="submit" 
                class="btn btn-lg px-5 <?= $button_color ?>" 
                name="btn_confirm_post"
                <?= !$allow_posting ? 'disabled onclick="return false;"' : '' ?>>
            Confirm & Post Payroll
        </button>
    </div>

</div>

</form>

<?php endif; ?>

</div>
</div>

<?php include '../../includes/footer.php'; ?>