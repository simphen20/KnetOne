<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| EXACT NET CALCULATOR
|--------------------------------------------------------------------------
| Must match payroll.php exactly
*/
function calculateNetFromGross($gross)
{
    $d = $gross;

    // Salary split
    $basic = $d * 0.5;
    $transport = $d * 0.3;
    $housing = $d * 0.2;

    $csr_base = $basic + $housing;

    /*
    |--------------------------------------------------------------------------
    | PAYE Calculation (same as payroll.php)
    |--------------------------------------------------------------------------
    */
    $paye = 0;
    $temp = $d;

    if ($temp > 200000) {
        $paye += ($temp - 200000) * 0.30;
        $temp = 200000;
    }

    if ($temp > 100000) {
        $paye += ($temp - 100000) * 0.20;
        $temp = 100000;
    }

    if ($temp > 60000) {
        $paye += ($temp - 60000) * 0.10;
    }

    /*
    |--------------------------------------------------------------------------
    | Other deductions
    |--------------------------------------------------------------------------
    */
    $csr = $csr_base * 0.12;
    $rama = $basic * 0.15;
    $mat = $csr_base * 0.006;

    $remaining = $d - $paye - $csr - $rama - $mat;

    $cbhi = $remaining * 0.005;

    $net = $d - $paye - $csr - $rama - $mat - $cbhi;

    return round($net, 2);
}

/*
|--------------------------------------------------------------------------
| Reverse Gross Calculator
|--------------------------------------------------------------------------
*/
function calculateGrossFromNet($targetNet)
{
    if ($targetNet <= 0) {
        return 0;
    }

    $low = $targetNet;
    $high = $targetNet * 3;
    $gross = ($low + $high) / 2;

    for ($i = 0; $i < 100; $i++) {

        $calculatedNet = calculateNetFromGross($gross);

        if (abs($calculatedNet - $targetNet) <= 1) {
            break;
        }

        if ($calculatedNet < $targetNet) {
            $low = $gross;
        } else {
            $high = $gross;
        }

        $gross = ($low + $high) / 2;
    }

    return round($gross, 2);
}

/*
|--------------------------------------------------------------------------
| VALIDATE EMPLOYEE ID
|--------------------------------------------------------------------------
*/
if (!isset($_GET['id'])) {
    header("Location: employees.php");
    exit();
}

$id = (int)$_GET['id'];

/*
|--------------------------------------------------------------------------
| FETCH EMPLOYEE
|--------------------------------------------------------------------------
*/
$res = $conn->query("SELECT * FROM hr_employees WHERE id = $id");

if (!$res || $res->num_rows == 0) {
    header("Location: employees.php");
    exit();
}

$emp = $res->fetch_assoc();

/*
|--------------------------------------------------------------------------
| FETCH DEPARTMENTS FOR SELECT FIELD
|--------------------------------------------------------------------------
*/
$dept_res = $conn->query("SELECT id, dept_name FROM departments WHERE status = 'Active' ORDER BY dept_name ASC");
$departments_list = [];
if ($dept_res) {
    while ($row = $dept_res->fetch_assoc()) {
        $departments_list[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| UPDATE EMPLOYEE
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_employee'])) {

    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $employee_id = mysqli_real_escape_string($conn, $_POST['employee_id']);
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    $designation = mysqli_real_escape_string($conn, $_POST['designation']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $contract_type = mysqli_real_escape_string($conn, $_POST['contract_type']);

    $net_salary = (float)$_POST['net_salary'];

    /*
    |--------------------------------------------------------------------------
    | FIX EMPTY CONTRACT DATES
    |--------------------------------------------------------------------------
    */
    $contract_start_date = !empty($_POST['contract_start_date']) ? $_POST['contract_start_date'] : NULL;
    $contract_end_date = !empty($_POST['contract_end_date']) ? $_POST['contract_end_date'] : NULL;

    $contract_start_sql = $contract_start_date ? "'$contract_start_date'" : "NULL";
    $contract_end_sql = $contract_end_date ? "'$contract_end_date'" : "NULL";

    /*
    |--------------------------------------------------------------------------
    | Reverse compute exact gross
    |--------------------------------------------------------------------------
    */
    $gross_salary = calculateGrossFromNet($net_salary);

    $sql = "
        UPDATE hr_employees SET
            full_name = '$full_name',
            employee_id = '$employee_id',
            department = '$department',
            designation = '$designation',
            net_salary = '$net_salary',
            gross_salary = '$gross_salary',
            contract_type = '$contract_type',
            contract_start_date = $contract_start_sql,
            contract_end_date = $contract_end_sql,
            status = '$status'
        WHERE id = $id
    ";

    if ($conn->query($sql)) {
        header("Location: employees.php?msg=success");
        exit();
    } else {
        $message = "
            <div class='alert alert-danger'>
                <i class='fas fa-exclamation-triangle me-2'></i> Failed to update employee: {$conn->error}
            </div>
        ";
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">

        <?= $message ?>

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="employees.php" class="text-decoration-none">
                        Staff Registry
                    </a>
                </li>
                <li class="breadcrumb-item active">
                    Edit Employee
                </li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-lg-10 mx-auto">

                <div class="card border-0 shadow rounded-4 overflow-hidden">

                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-user-edit me-2"></i>
                            Edit Employee Profile
                        </h5>
                    </div>

                    <div class="card-body p-4">

                        <form method="POST">

                            <div class="row g-4">

                                <!-- Full Name -->
                                <div class="col-md-8">
                                    <label class="form-label fw-bold">
                                        Full Name
                                    </label>
                                    <input
                                        type="text"
                                        name="full_name"
                                        class="form-control"
                                        value="<?= htmlspecialchars($emp['full_name']) ?>"
                                        required>
                                </div>

                                <!-- Employee Code -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Staff ID
                                    </label>
                                    <input
                                        type="text"
                                        name="employee_id"
                                        class="form-control"
                                        value="<?= htmlspecialchars($emp['employee_id']) ?>"
                                        required>
                                </div>

                                <!-- Department Selection Field -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Department
                                    </label>
                                    <select name="department" class="form-select" required>
                                        <option value="">-- Select Department --</option>
                                        <?php 
                                        $current_dept_exists = false;
                                        foreach ($departments_list as $dept): 
                                            $selected = ($emp['department'] == $dept['dept_name']) ? 'selected' : '';
                                            if ($selected) { $current_dept_exists = true; }
                                        ?>
                                            <option value="<?= htmlspecialchars($dept['dept_name']) ?>" <?= $selected ?>>
                                                <?= htmlspecialchars($dept['dept_name']) ?>
                                            </option>
                                        <?php endforeach; ?>

                                        <?php 
                                        // Fallback Safety Check
                                        if (!$current_dept_exists && !empty($emp['department'])): ?>
                                            <option value="<?= htmlspecialchars($emp['department']) ?>" selected>
                                                <?= htmlspecialchars($emp['department']) ?> (Inactive/Archived)
                                            </option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <!-- Designation -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Designation
                                    </label>
                                    <input
                                        type="text"
                                        name="designation"
                                        class="form-control"
                                        value="<?= htmlspecialchars($emp['designation']) ?>"
                                        required>
                                </div>

                                <!-- Contract Type -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Contract Type
                                    </label>
                                    <select name="contract_type" class="form-select">
                                        <option value="Permanent" <?= ($emp['contract_type'] == 'Permanent') ? 'selected' : '' ?>>Permanent</option>
                                        <option value="Contract" <?= ($emp['contract_type'] == 'Contract') ? 'selected' : '' ?>>Contract</option>
                                        <option value="Temporary" <?= ($emp['contract_type'] == 'Temporary') ? 'selected' : '' ?>>Temporary</option>
                                    </select>
                                </div>

                                <!-- Contract Start -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Contract Start Date
                                    </label>
                                    <input
                                        type="date"
                                        name="contract_start_date"
                                        class="form-control"
                                        value="<?= $emp['contract_start_date'] ?>">
                                </div>

                                <!-- Contract End -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Contract End Date
                                    </label>
                                    <input
                                        type="date"
                                        name="contract_end_date"
                                        class="form-control"
                                        value="<?= $emp['contract_end_date'] ?>">
                                </div>

                                <!-- Salary Section -->
                                <div class="col-12">
                                    <div class="p-4 bg-light rounded-4 border">

                                        <h6 class="fw-bold text-primary mb-3">
                                            Salary Review
                                        </h6>

                                        <div class="row">

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">
                                                    Contractual Net Salary
                                                </label>

                                                <div class="input-group">
                                                    <span class="input-group-text">RWF</span>
                                                    <input
                                                        type="number"
                                                        name="net_salary"
                                                        id="net_salary"
                                                        class="form-control"
                                                        value="<?= (int)$emp['net_salary'] ?>"
                                                        required>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">
                                                    Current Gross Salary
                                                </label>

                                                <input
                                                    type="text"
                                                    class="form-control bg-light"
                                                    value="<?= number_format($emp['gross_salary']) ?>"
                                                    readonly>
                                            </div>
                                        </div>

                                        <small class="text-muted mt-2 d-block">
                                            Gross salary is automatically recalculated using the exact payroll deduction formula.
                                        </small>

                                    </div>
                                </div>

                                <!-- Status -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Employment Status
                                    </label>

                                    <select name="status" class="form-select">
                                        <option value="Active" <?= ($emp['status'] == 'Active') ? 'selected' : '' ?>>Active</option>
                                        <option value="On Leave" <?= ($emp['status'] == 'On Leave') ? 'selected' : '' ?>>On Leave</option>
                                        <option value="Terminated" <?= ($emp['status'] == 'Terminated') ? 'selected' : '' ?>>Terminated</option>
                                    </select>
                                </div>

                            </div>

                            <!-- Footer -->
                            <div class="mt-5 border-top pt-4 d-flex justify-content-between">
                                <a href="employees.php" class="btn btn-light">
                                    Cancel
                                </a>
                                <button
                                    type="submit"
                                    name="update_employee"
                                    class="btn btn-primary px-5">
                                    <i class="fas fa-save me-2"></i>
                                    Update Employee
                                </button>
                            </div>

                        </form>

                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<style>
.rounded-4 {
    border-radius: 1rem !important;
}

.form-control:focus,
.form-select:focus {
    box-shadow: none;
    border-color: #0d6efd;
}
</style>

<?php include '../../includes/footer.php'; ?>