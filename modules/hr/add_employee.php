<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| FETCH DYNAMIC DEPARTMENTS FROM DATABASE
|--------------------------------------------------------------------------
*/
$dept_query = "SELECT id, dept_name FROM departments WHERE status = 'Active' ORDER BY dept_name ASC";
$dept_result = $conn->query($dept_query);

$departments_list = [];
if ($dept_result) {
    while ($row = $dept_result->fetch_assoc()) {
        $departments_list[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| EXACT PAYROLL NET CALCULATOR (DO NOT CHANGE)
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
| SAVE EMPLOYEE WITH AUTO-GENERATED EMPLOYEE ID
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_employee'])) {

    /*
    |--------------------------------------------------------------------------
    | AUTOMATIC UNIQUE ID GENERATION (EMP-0001 Pattern)
    |--------------------------------------------------------------------------
    */
    $id_query = "SELECT MAX(CAST(SUBSTRING(employee_id, 5) AS UNSIGNED)) AS max_id FROM hr_employees WHERE employee_id LIKE 'EMP-%'";
    $id_result = $conn->query($id_query);
    $next_num = 1;
    
    if ($id_result && $row = $id_result->fetch_assoc()) {
        if ($row['max_id'] !== null) {
            $next_num = (int)$row['max_id'] + 1;
        }
    }
    $employee_id = "EMP-" . str_pad($next_num, 4, "0", STR_PAD_LEFT);

    $full_name   = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email       = mysqli_real_escape_string($conn, $_POST['email']);
    $phone       = mysqli_real_escape_string($conn, $_POST['phone']);
    $department  = mysqli_real_escape_string($conn, $_POST['department']);
    $designation = mysqli_real_escape_string($conn, $_POST['designation']);
    $status      = mysqli_real_escape_string($conn, $_POST['status']);
    $contract_type = mysqli_real_escape_string($conn, $_POST['contract_type']);

    /*
    |--------------------------------------------------------------------------
    | FIX EMPTY CONTRACT DATES
    |--------------------------------------------------------------------------
    */
    $join_date = !empty($_POST['join_date']) ? $_POST['join_date'] : date('Y-m-d');
    $contract_start = !empty($_POST['contract_start_date']) ? $_POST['contract_start_date'] : NULL;
    $contract_end   = !empty($_POST['contract_end_date']) ? $_POST['contract_end_date'] : NULL;

    $net_salary = (float)$_POST['net_salary'];
    $gross_salary = calculateGrossFromNet($net_salary);

    /*
    |--------------------------------------------------------------------------
    | PHOTO UPLOAD
    |--------------------------------------------------------------------------
    */
    $photo = "default_avatar.png";

    if (!empty($_FILES['photo']['name'])) {

        $uploadDir = "C:/xampp/htdocs/mmi_cfms/uploads/hr_documents/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = "emp_" . time() . "." . $ext;

        move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photo);
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT EMPLOYEE
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        INSERT INTO hr_employees (
            employee_id,
            full_name,
            email,
            phone,
            department,
            designation,
            net_salary,
            join_date,
            photo,
            status,
            gross_salary,
            contract_type,
            contract_start_date,
            contract_end_date
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        die("SQL Error: " . $conn->error);
    }

    $stmt->bind_param(
        "ssssssdsssdsss",
        $employee_id,
        $full_name,
        $email,
        $phone,
        $department,
        $designation,
        $net_salary,
        $join_date,
        $photo,
        $status,
        $gross_salary,
        $contract_type,
        $contract_start,
        $contract_end
    );

    if ($stmt->execute()) {
        $message = "
            <div class='alert alert-success' role='alert'>
                <i class='fas fa-check-circle me-2'></i> Employee added successfully with ID: <strong>" . htmlspecialchars($employee_id) . "</strong>
            </div>
        ";
    } else {
        $message = "
            <div class='alert alert-danger' role='alert'>
                <i class='fas fa-exclamation-triangle me-2'></i> Error: " . $stmt->error . "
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
                    Add Employee
                </li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-lg-10 mx-auto">

                <div class="card border-0 shadow rounded-4 overflow-hidden">

                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-user-plus me-2"></i>
                            Add Employee Profile
                        </h5>
                    </div>

                    <div class="card-body p-4">

                        <form method="POST" enctype="multipart/form-data">

                            <div class="row g-4">

                                <!-- Employee ID (Auto) -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Staff ID
                                    </label>
                                    <input 
                                        type="text" 
                                        class="form-control text-muted bg-light" 
                                        value="[ AUTO-GENERATED ]" 
                                        readonly 
                                        disabled>
                                </div>

                                <!-- Full Name -->
                                <div class="col-md-8">
                                    <label class="form-label fw-bold">
                                        Full Name
                                    </label>
                                    <input 
                                        type="text" 
                                        name="full_name" 
                                        class="form-control" 
                                        required>
                                </div>

                                <!-- Email -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Email Address
                                    </label>
                                    <input 
                                        type="email" 
                                        name="email" 
                                        class="form-control">
                                </div>

                                <!-- Phone -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Phone Number
                                    </label>
                                    <input 
                                        type="text" 
                                        name="phone" 
                                        class="form-control">
                                </div>

                                <!-- Department Dropdown Field -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Department
                                    </label>
                                    <select name="department" class="form-select" required>
                                        <option value="">-- Select Department --</option>
                                        <?php if (!empty($departments_list)): ?>
                                            <?php foreach ($departments_list as $dept): ?>
                                                <option value="<?= htmlspecialchars($dept['dept_name']) ?>">
                                                    <?= htmlspecialchars($dept['dept_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="">No active departments found</option>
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
                                        required>
                                </div>

                                <!-- Contract Type -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Contract Type
                                    </label>
                                    <select name="contract_type" class="form-select">
                                        <option value="Permanent">Permanent</option>
                                        <option value="Contract">Contract</option>
                                        <option value="Temporary">Temporary</option>
                                    </select>
                                </div>

                                <!-- Join Date -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Join Date
                                    </label>
                                    <input 
                                        type="date" 
                                        name="join_date" 
                                        class="form-control" 
                                        value="<?= date('Y-m-d') ?>">
                                </div>

                                <!-- Profile Image Upload -->
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Employee Photo
                                    </label>
                                    <input 
                                        type="file" 
                                        name="photo" 
                                        class="form-control">
                                </div>

                                <!-- Contract Dates Section -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Contract Start Date
                                    </label>
                                    <input 
                                        type="date" 
                                        name="contract_start_date" 
                                        class="form-control">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Contract End Date
                                    </label>
                                    <input 
                                        type="date" 
                                        name="contract_end_date" 
                                        class="form-control">
                                </div>

                                <!-- Salary Section -->
                                <div class="col-12">
                                    <div class="p-4 bg-light rounded-4 border">
                                        
                                        <h6 class="fw-bold text-primary mb-3">
                                            Salary Composition Structure
                                        </h6>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">
                                                    Contractual Net Salary Target
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text">RWF</span>
                                                    <input 
                                                        type="number" 
                                                        name="net_salary" 
                                                        id="net_salary" 
                                                        class="form-control" 
                                                        placeholder="Enter target net amount" 
                                                        required>
                                                </div>
                                                <small class="text-muted mt-2 d-block">
                                                    Gross salary parameter is dynamically generated upon record submission using mathematical convergence models.
                                                </small>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                                <!-- Employment Status -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Employment Status
                                    </label>
                                    <select name="status" class="form-select">
                                        <option value="Active">Active</option>
                                        <option value="On Leave">On Leave</option>
                                        <option value="Terminated">Terminated</option>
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
                                    name="save_employee" 
                                    class="btn btn-primary px-5">
                                    <i class="fas fa-save me-2"></i>
                                    Save Employee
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