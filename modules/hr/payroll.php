<?php
/**
 * modules/hr/payroll.php - Exact Excel Formula Implementation with GL Posting & Access Window Locking
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$message = "";
$current_month = date('Y-m');

/*
|--------------------------------------------------------------------------
| ACCESS CONTROLS & DYNAMIC LOCK WINDOW ENGINE
|--------------------------------------------------------------------------
*/
$user_role = $_SESSION['role'] ?? 'Staff'; // Adjust string based on your session configuration 
$is_admin = (strcasecmp($user_role, 'Admin') === 0);

$current_day = (int)date('j'); 
$ref_check = "PAYROLL-" . date('Ym');

// Check if payroll has already been posted to the journal entries table for this period
$check_stmt = $conn->prepare("SELECT COUNT(*) as posted FROM journal_entries WHERE reference = ?");
$check_stmt->bind_param("s", $ref_check);
$check_stmt->execute();
$is_already_posted = ($check_stmt->get_result()->fetch_assoc()['posted'] ?? 0) > 0;

// Default lock states
$allow_posting = false;
$button_color = "btn-danger"; // Stays red by default

if ($is_already_posted) {
    // Rule: Once posted, it turns red for everyone to prevent double entries
    $allow_posting = false;
    $button_color = "btn-danger";
} else {
    if ($is_admin) {
        // Rule: Admin can post anytime from the 1st day onwards if not yet posted
        $allow_posting = true;
        $button_color = "btn-success";
    } else {
        // Rule: Non-admins can only post between the 25th and the end of the month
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
| POSTING TRANSACTION LOGIC
|--------------------------------------------------------------------------
*/
if (isset($_POST['approve_payroll'])) {
    
    // Server-side guard reinforcement matching visual states
    if (!$allow_posting) {
        $message = "<div class='alert alert-danger'>Posting rejected: This operation is currently locked out or already processed for this period.</div>";
    } else {
        $month = $_POST['payroll_month'];
        
        // 1. Initialize Posting Variables
        $ref = "PAYROLL-" . date('Ym');
        $desc = "Monthly Payroll Posting - " . date('F Y');
        $date = date('Y-m-d');

        // Totals for the Journal Entry
        $grand_totals = array_fill_keys(['gross', 'paye', 'csr_total', 'rama_total', 'mat_total', 'cbhi', 'net'], 0);

        $query = "SELECT * FROM hr_employees WHERE status = 'Active'";
        $result = $conn->query($query);

        while($row = $result->fetch_assoc()) {
            $d = (float)$row['gross_salary'];
            $e = $d * 0.5; // Basic
            $g = $d * 0.2; // Housing
            $j = $e + $g;  // CSR Base

            // 2026 Progressive PAYE
            $paye = 0;
            $temp_h = $d;
            if ($temp_h > 200000) { $paye += ($temp_h - 200000) * 0.30; $temp_h = 200000; }
            if ($temp_h > 100000) { $paye += ($temp_h - 100000) * 0.20; $temp_h = 100000; }
            if ($temp_h > 60000)  { $paye += ($temp_h - 60000) * 0.10; }

            $csr_total = $j * 0.12; // Total of CSR Details (8% legacy updated to 12% for 2026)
            $rama_total = $e * 0.15; // Total of RAMA Details (15%)
            $mat_total = $j * 0.006; // Total of Maternity Details (0.6%)

            // CBHI (0.5%) - calculated on remaining balance
            $u = $d - $paye - $csr_total - $rama_total - $mat_total;
            $cbhi = $u * 0.005;
            
            // Final Net per User Formula
            $net = $d - $paye - $csr_total - $rama_total - $mat_total - $cbhi;

            $grand_totals['gross'] += $d;
            $grand_totals['paye'] += $paye;
            $grand_totals['csr_total'] += $csr_total;
            $grand_totals['rama_total'] += $rama_total;
            $grand_totals['mat_total'] += $mat_total;
            $grand_totals['cbhi'] += $cbhi;
            $grand_totals['net'] += $net;
        }

        $conn->begin_transaction();
        try {
            $postings = [
                ['51100', 'Gross Salary Expense', $grand_totals['gross'], 0],
                ['21310', 'PAYE Payable', 0, $grand_totals['paye']],
                ['21320', 'RSSB Pension Payable', 0, $grand_totals['csr_total']],
                ['21330', 'RAMA Medical Payable', 0, $grand_totals['rama_total']],
                ['21340', 'Maternity Leave Payable', 0, $grand_totals['mat_total']],
                ['21350', 'CBHI Payable', 0, $grand_totals['cbhi']],
                ['21200', 'Net Salary Payable', 0, $grand_totals['net']]
            ];

            $stmt = $conn->prepare("INSERT INTO journal_entries (transaction_date, account_code, gl_code, description, debit, credit, reference) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($postings as $p) {
                $stmt->bind_param("ssssdds", $date, $p[0], $p[0], $desc, $p[2], $p[3], $ref);
                $stmt->execute();
            }

            $conn->query("UPDATE staff_advances SET status = 'Deducted' WHERE status = 'Approved'");
            $conn->commit();
            $message = "<div class='alert alert-success'>Payroll Approved & Posted to GL ($ref).</div>";
            
            // Re-evaluate state immediately following successful execution context tracking 
            $allow_posting = false;
            $button_color = "btn-danger";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "<div class='alert alert-danger'>GL Error: " . $e->getMessage() . "</div>";
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<style>
    .table-payroll { font-size: 0.68rem; }
    .table-payroll th { background-color: #000080; color: white; text-align: center; border: 1px solid #dee2e6; }
    .table-payroll td { border: 1px solid #dee2e6; }
    .total-row { background-color: #212529; color: white; font-weight: bold; }
</style>

<div class="main-content">
    <div class="container-fluid p-2">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="fw-bold text-primary">Payroll Processing Center</h5>
            <form method="POST">
                <input type="hidden" name="payroll_month" value="<?= htmlspecialchars($current_month) ?>">
                <button type="submit" 
                        name="approve_payroll" 
                        class="btn btn-sm <?= $button_color ?>" 
                        <?= !$allow_posting ? 'disabled onclick="return false;"' : '' ?>>
                    Approve & Post
                </button>
            </form>
        </div>

        <?= $message ?>

        <div class="table-responsive">
            <table class="table table-bordered table-payroll">
                <thead>
                    <tr>
                        <th rowspan="2">Employee</th>
                        <th rowspan="2">Gross (D)</th>
                        <th colspan="3">Split</th>
                        <th rowspan="2">PAYE (I)</th>
                        <th colspan="3">CSR (12%)</th>
                        <th colspan="3">RAMA (15%)</th>
                        <th colspan="3">MAT (0.6%)</th>
                        <th rowspan="2">CBHI (V)</th>
                        <th rowspan="2">Net (W)</th>
                    </tr>
                    <tr>
                        <th>Basic</th><th>Trans</th><th>Hous</th>
                        <th>6%</th><th>6%</th><th>Total</th>
                        <th>7.5%</th><th>7.5%</th><th>Total</th>
                        <th>0.3%</th><th>0.3%</th><th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = $conn->query("SELECT * FROM hr_employees WHERE status = 'Active'");
                    $totals = array_fill_keys(['d','i','csr_t','rama_t','mat_t','v','w'], 0);
                    while($row = $res->fetch_assoc()):
                        $d = (float)$row['gross_salary'];
                        $e = $d * 0.5; $f = $d * 0.3; $g = $d * 0.2; $j = $e + $g;

                        // PAYE Calculation
                        $i = 0; $th = $d;
                        if ($th > 200000) { $i += ($th - 200000) * 0.30; $th = 200000; }
                        if ($th > 100000) { $i += ($th - 100000) * 0.20; $th = 100000; }
                        if ($th > 60000)  { $i += ($th - 60000) * 0.10; }

                        $csr1 = $j * 0.06; $csr2 = $j * 0.06; $csr_t = $csr1 + $csr2;
                        $rama1 = $e * 0.075; $rama2 = $e * 0.075; $rama_t = $rama1 + $rama2;
                        $mat1 = $j * 0.003; $mat2 = $j * 0.003; $mat_t = $mat1 + $mat2;

                        $v = ($d - $i - $csr_t - $rama_t - $mat_t) * 0.005;
                        $w = $d - $i - $csr_t - $rama_t - $mat_t - $v;

                        // Add to Totals
                        $totals['d'] += $d; $totals['i'] += $i; $totals['csr_t'] += $csr_t; 
                        $totals['rama_t'] += $rama_t; $totals['mat_t'] += $mat_t; $totals['v'] += $v; $totals['w'] += $w;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td class="text-end fw-bold"><?= number_format($d) ?></td>
                        <td class="text-end"><?= number_format($e) ?></td>
                        <td class="text-end"><?= number_format($f) ?></td>
                        <td class="text-end"><?= number_format($g) ?></td>
                        <td class="text-end text-danger"><?= number_format($i) ?></td>
                        <td class="text-end"><?= number_format($csr1) ?></td>
                        <td class="text-end"><?= number_format($csr2) ?></td>
                        <td class="text-end fw-bold"><?= number_format($csr_t) ?></td>
                        <td class="text-end"><?= number_format($rama1) ?></td>
                        <td class="text-end"><?= number_format($rama2) ?></td>
                        <td class="text-end fw-bold"><?= number_format($rama_t) ?></td>
                        <td class="text-end"><?= number_format($mat1) ?></td>
                        <td class="text-end"><?= number_format($mat2) ?></td>
                        <td class="text-end fw-bold"><?= number_format($mat_t) ?></td>
                        <td class="text-end"><?= number_format($v) ?></td>
                        <td class="text-end fw-bold text-primary"><?= number_format($w) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr class="total-row">
                        <td>TOTALS</td>
                        <td class="text-end"><?= number_format($totals['d']) ?></td>
                        <td colspan="3"></td>
                        <td class="text-end"><?= number_format($totals['i']) ?></td>
                        <td colspan="2"></td><td class="text-end"><?= number_format($totals['csr_t']) ?></td>
                        <td colspan="2"></td><td class="text-end"><?= number_format($totals['rama_t']) ?></td>
                        <td colspan="2"></td><td class="text-end"><?= number_format($totals['mat_t']) ?></td>
                        <td class="text-end"><?= number_format($totals['v']) ?></td>
                        <td class="text-end text-info"><?= number_format($totals['w']) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>