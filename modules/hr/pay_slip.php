<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$emp_id = $_GET['id'] ?? null;
$month  = $_GET['month'] ?? null;

/*
|--------------------------------------------------------------------------
| COMPANY DETAILS (SAFE - NO COLUMN ERRORS)
|--------------------------------------------------------------------------
*/
$company = $conn->query("SELECT * FROM company_settings LIMIT 1")->fetch_assoc() ?? [];

$company_name    = $company['company_name'] ?? 'MMI CFMS';
$company_address = $company['address'] ?? '';
$company_phone   = $company['phone'] ?? '';
$company_email   = $company['email'] ?? '';
$company_tin     = $company['tin_number'] ?? 'N/A';
$company_logo    = !empty($company['logo']) ? '../../' . $company['logo'] : null;

/*
|--------------------------------------------------------------------------
| SELECTION PAGE
|--------------------------------------------------------------------------
*/
if (!$emp_id || !$month):
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">

        <div class="card shadow-sm border-0 rounded-4 p-4">
            <h4 class="fw-bold text-primary">Generate Employee Payslip</h4>

            <form method="GET" class="row g-3 mt-3">

                <div class="col-md-5">
                    <label class="form-label">Employee</label>
                    <select name="id" class="form-select" required>
                        <option value="">Select Employee</option>
                        <?php
                        $emp = $conn->query("
                            SELECT id, full_name, employee_id
                            FROM hr_employees
                            WHERE status='Active'
                            ORDER BY full_name
                        ");

                        while($e = $emp->fetch_assoc()):
                        ?>
                        <option value="<?= $e['id'] ?>">
                            <?= $e['full_name'] ?> (<?= $e['employee_id'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Payroll Month</label>
                    <select name="month" class="form-select" required>
                        <option value="">Select Month</option>

                        <?php
                        $months = $conn->query("
                            SELECT DISTINCT DATE_FORMAT(transaction_date,'%M %Y') as payroll_month
                            FROM journal_entries
                            WHERE reference LIKE 'PAYROLL-%'
                            ORDER BY transaction_date DESC
                        ");

                        while($m = $months->fetch_assoc()):
                        ?>
                        <option value="<?= $m['payroll_month'] ?>">
                            <?= $m['payroll_month'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary w-100">Generate Slip</button>
                </div>

            </form>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
exit;
endif;


/*
|--------------------------------------------------------------------------
| EMPLOYEE
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("SELECT * FROM hr_employees WHERE id = ?");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

if (!$employee) {
    die("Employee not found.");
}

/*
|--------------------------------------------------------------------------
| JOURNAL CHECK
|--------------------------------------------------------------------------
*/
$stmt2 = $conn->prepare("
    SELECT *
    FROM journal_entries
    WHERE DATE_FORMAT(transaction_date,'%M %Y') = ?
    AND reference LIKE 'PAYROLL-%'
    LIMIT 1
");

$stmt2->bind_param("s", $month);
$stmt2->execute();
$journal = $stmt2->get_result()->fetch_assoc();

if (!$journal) {
    die("<div style='padding:50px;text-align:center'>
            <h3 style='color:red;'>Payroll Journal Not Found</h3>
            <p>No payroll posting exists for {$month}</p>
            <a href='pay_slip.php'>Go Back</a>
         </div>");
}

/*
|--------------------------------------------------------------------------
| CALCULATIONS (UNCHANGED - VERY IMPORTANT)
|--------------------------------------------------------------------------
*/
$gross = (float)$employee['gross_salary'];

$basic = $gross * 0.50;
$transport = $gross * 0.30;
$housing = $gross * 0.20;

$base = $basic + $housing;

$paye = 0;
$temp = $gross;

if ($temp > 200000) { $paye += ($temp - 200000) * 0.30; $temp = 200000; }
if ($temp > 100000) { $paye += ($temp - 100000) * 0.20; $temp = 100000; }
if ($temp > 60000)  { $paye += ($temp - 60000) * 0.10; }

$csr  = $base * 0.12;
$rama = $basic * 0.15;
$mat  = $base * 0.006;

$u = $gross - $paye - $csr - $rama - $mat;
$cbhi = $u * 0.005;

$net = $gross - $paye - $csr - $rama - $mat - $cbhi;
?>

<!DOCTYPE html>
<html>
<head>
<title>Payslip</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background:#f4f6f9; }
.company-box {
    background: linear-gradient(90deg,#004a99,#007bff);
    color:white;
    padding:20px;
    border-radius:10px;
}
.company-logo {
    height:70px;
    background:white;
    padding:5px;
    border-radius:8px;
}
</style>
</head>

<body>

<div class="container mt-4">

    <!-- COMPANY HEADER -->
    <div class="company-box mb-3 d-flex justify-content-between align-items-center">

        <div class="d-flex align-items-center gap-3">
            <?php if ($company_logo && file_exists($company_logo)): ?>
                <img src="<?= $company_logo ?>" class="company-logo">
            <?php endif; ?>

            <div>
                <h4 class="mb-0 fw-bold"><?= htmlspecialchars($company_name) ?></h4>
                <small><?= htmlspecialchars($company_address) ?></small><br>
                <small><?= htmlspecialchars($company_phone) ?> | <?= htmlspecialchars($company_email) ?></small>
            </div>
        </div>

        <div class="text-end">
            <small><b>TIN:</b> <?= htmlspecialchars($company_tin) ?></small>
        </div>

    </div>

    <!-- PAYSLIP -->
    <div class="card shadow border-0">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between mb-3">
                <div>
                    <h5 class="text-primary fw-bold">PAYSLIP</h5>
                    <small><?= $month ?></small>
                </div>

                <div class="text-end">
                    <small>Posted: <?= date('d M Y', strtotime($journal['transaction_date'])) ?></small>
                </div>
            </div>

            <hr>

            <div class="row mb-3">
                <div class="col-md-6">
                    <b>Name:</b> <?= $employee['full_name'] ?><br>
                    <b>ID:</b> <?= $employee['employee_id'] ?><br>
                    <b>Department:</b> <?= $employee['department'] ?>
                </div>
                <div class="col-md-6 text-end">
                    <b>Designation:</b> <?= $employee['designation'] ?><br>
                    <b>Status:</b> <?= $employee['status'] ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h5 class="text-success">Earnings</h5>
                    <table class="table table-bordered">
                        <tr><td>Basic</td><td class="text-end"><?= number_format($basic,2) ?></td></tr>
                        <tr><td>Transport</td><td class="text-end"><?= number_format($transport,2) ?></td></tr>
                        <tr><td>Housing</td><td class="text-end"><?= number_format($housing,2) ?></td></tr>
                        <tr class="table-success"><td>Gross</td><td class="text-end"><?= number_format($gross,2) ?></td></tr>
                    </table>
                </div>

                <div class="col-md-6">
                    <h5 class="text-danger">Deductions</h5>
                    <table class="table table-bordered">
                        <tr><td>PAYE</td><td class="text-end"><?= number_format($paye,2) ?></td></tr>
                        <tr><td>CSR</td><td class="text-end"><?= number_format($csr,2) ?></td></tr>
                        <tr><td>RAMA</td><td class="text-end"><?= number_format($rama,2) ?></td></tr>
                        <tr><td>Maternity</td><td class="text-end"><?= number_format($mat,2) ?></td></tr>
                        <tr><td>CBHI</td><td class="text-end"><?= number_format($cbhi,2) ?></td></tr>
                    </table>
                </div>
            </div>

            <div class="alert alert-primary d-flex justify-content-between mt-3">
                <b>NET SALARY</b>
                <h4><?= number_format($net,2) ?></h4>
            </div>

            <div class="text-end">
                <button onclick="window.print()" class="btn btn-dark">Print</button>
                <a href="pay_slip.php" class="btn btn-secondary">Back</a>
            </div>

        </div>
    </div>

</div>

</body>
</html>