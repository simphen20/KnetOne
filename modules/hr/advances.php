<?php
/**
 * modules/hr/advances.php - Staff Advance Management (IMPROVED)
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| ISSUE ADVANCE (FROM APPROVED REQUEST ONLY)
|--------------------------------------------------------------------------
*/
if (isset($_POST['issue_advance'])) {

    $request_id     = (int)($_POST['request_id'] ?? 0);
    $employee_id    = (int)($_POST['employee_id'] ?? 0);
    $amount         = (float)($_POST['amount'] ?? 0);
    $description    = $conn->real_escape_string($_POST['description'] ?? '');
    $request_date   = $_POST['request_date'] ?? date('Y-m-d');
    $source_account = $_POST['source_account'] ?? '';

    $advance_gl      = "16120";
    $advance_gl_name = "Staff Advances";

    if ($request_id <= 0) {
        $message = "<div class='alert alert-danger'>Please select an approved advance request.</div>";

    } elseif ($amount <= 0) {
        $message = "<div class='alert alert-danger'>Invalid amount.</div>";

    } elseif (empty($source_account)) {
        $message = "<div class='alert alert-danger'>Select source account.</div>";

    } else {

        $conn->begin_transaction();

        try {

            /*
            |-----------------------------------------
            | CHECK REQUEST STATUS
            |-----------------------------------------
            */
            $req = $conn->query("
                SELECT r.*, e.full_name
                FROM hr_advance_requests r
                INNER JOIN hr_employees e ON e.id = r.employee_id
                WHERE r.id = $request_id
                LIMIT 1
            ")->fetch_assoc();

            if (!$req) {
                throw new Exception("Advance request not found.");
            }

            if ($req['status'] === 'Paid') {
                throw new Exception("This request is already paid.");
            }

            $employee_id = (int)$req['employee_id'];
            $emp_name    = $req['full_name'];
            $amount      = (float)$req['amount'];

            /*
            |-----------------------------------------
            | INSERT HR ADVANCE LEDGER
            |-----------------------------------------
            */
            $conn->query("
                INSERT INTO hr_advances
                (employee_id, amount, type, description, date_posted)
                VALUES
                ($employee_id, $amount, 'Advance', '$description', '$request_date')
            ");

            /*
            |-----------------------------------------
            | BANK ACCOUNT
            |-----------------------------------------
            */
            $bank = $conn->query("
                SELECT account_name
                FROM chart_of_accounts
                WHERE account_code = '$source_account'
                LIMIT 1
            ")->fetch_assoc();

            if (!$bank) {
                throw new Exception("Bank account not found.");
            }

            $bank_name = $bank['account_name'];

            $ref_no = "ADV-" . strtoupper(substr(md5(time()), 0, 6));
            $desc   = "Staff Advance: $emp_name - $description";

            /*
            |-----------------------------------------
            | JOURNAL ENTRY PREP
            |-----------------------------------------
            */
            $stmt = $conn->prepare("
                INSERT INTO journal_entries
                (transaction_date, reference, account_code, account_name, gl_code, full_name, description, debit, credit)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if (!$stmt) {
                throw new Exception($conn->error);
            }

            $zero = 0;

            /*
            |-----------------------------------------
            | DEBIT STAFF ADVANCE (ASSET)
            |-----------------------------------------
            */
            $stmt->bind_param(
                "sssssssdd",
                $request_date,
                $ref_no,
                $advance_gl,
                $advance_gl_name,
                $advance_gl,
                $emp_name,
                $desc,
                $amount,
                $zero
            );
            $stmt->execute();

            /*
            |-----------------------------------------
            | CREDIT CASH/BANK
            |-----------------------------------------
            */
            $stmt->bind_param(
                "sssssssdd",
                $request_date,
                $ref_no,
                $source_account,
                $bank_name,
                $source_account,
                $emp_name,
                $desc,
                $zero,
                $amount
            );
            $stmt->execute();

            /*
            |-----------------------------------------
            | MARK REQUEST PAID
            |-----------------------------------------
            */
            $conn->query("
                UPDATE hr_advance_requests
                SET status='Paid', paid_at=NOW()
                WHERE id=$request_id
            ");

            $conn->commit();

            $message = "<div class='alert alert-success'>
                Advance successfully posted. Reference: <b>$ref_no</b>
            </div>";

        } catch (Exception $e) {
            $conn->rollback();
            $message = "<div class='alert alert-danger'>".$e->getMessage()."</div>";
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3 class="fw-bold text-primary">Staff Advance Ledger</h3>

<?= $message ?>

<!-- FORM -->
<div class="card shadow-sm mb-4">
<div class="card-header bg-primary text-white fw-bold">
    Post Advance from Approved Request
</div>

<div class="card-body">

<form method="POST">

<div class="row g-3">

    <!-- REQUEST SELECT -->
    <div class="col-md-12">
        <label class="form-label fw-bold">Approved Advance Requests</label>

        <select id="requestSelect" class="form-select" required>
            <option value="">-- Select Request --</option>

            <?php
            $reqs = $conn->query("
                SELECT r.*, e.full_name, e.employee_id
                FROM hr_advance_requests r
                INNER JOIN hr_employees e ON e.id = r.employee_id
                WHERE r.status='Approved'
                ORDER BY r.id DESC
            ");

            while ($r = $reqs->fetch_assoc()):
            ?>
            <option
                value="<?= $r['id'] ?>"
                data-employee="<?= $r['employee_id'] ?>"
                data-empname="<?= $r['full_name'] ?>"
                data-amount="<?= $r['amount'] ?>"
                data-desc="<?= htmlspecialchars($r['reason']) ?>"
            >
                <?= $r['full_name'] ?> (<?= $r['employee_id'] ?>)
                - <?= number_format($r['amount'],2) ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>

    <input type="hidden" name="request_id" id="request_id">

    <!-- AUTO EMPLOYEE -->
    <div class="col-md-4">
        <label class="form-label fw-bold">Employee (Auto)</label>
        <input type="text" id="employee_name" class="form-control" readonly>
        <input type="hidden" name="employee_id" id="employee_id">
    </div>

    <!-- AMOUNT -->
    <div class="col-md-4">
        <label class="form-label fw-bold">Amount</label>
        <input type="text" name="amount" id="amount" class="form-control" readonly>
    </div>

    <!-- ACCOUNT -->
    <div class="col-md-4">
        <label class="form-label fw-bold">Source Account</label>
        <select name="source_account" class="form-select" required>
            <option value="">Select Account</option>
            <?php
            $accs = $conn->query("
                SELECT account_code, account_name
                FROM chart_of_accounts
                WHERE account_code BETWEEN '17001' AND '17219'
            ");

            while ($a = $accs->fetch_assoc()):
            ?>
            <option value="<?= $a['account_code'] ?>">
                <?= $a['account_code'] ?> - <?= $a['account_name'] ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>

    <!-- DATE -->
    <div class="col-md-4">
        <label class="form-label fw-bold">Date</label>
        <input type="date" name="request_date" class="form-control" value="<?= date('Y-m-d') ?>">
    </div>

    <!-- DESCRIPTION -->
    <div class="col-md-12">
        <label class="form-label fw-bold">Description</label>
        <input type="text" name="description" id="description" class="form-control">
    </div>

    <div class="col-12 text-end border-top pt-3">
        <button class="btn btn-success px-5" name="issue_advance">
            Post Advance & Create GL Entries
        </button>
    </div>

</div>

</form>

</div>
</div>

</div>
</div>

<script>
document.getElementById('requestSelect').addEventListener('change', function () {

    let opt = this.options[this.selectedIndex];

    document.getElementById('request_id').value = opt.value;
    document.getElementById('employee_id').value = opt.dataset.employee;
    document.getElementById('employee_name').value = opt.dataset.empname;
    document.getElementById('amount').value = opt.dataset.amount;
    document.getElementById('description').value = opt.dataset.desc;
});
</script>

<?php include '../../includes/footer.php'; ?>