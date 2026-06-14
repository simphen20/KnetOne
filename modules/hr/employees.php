<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

/*
|--------------------------------------------------------------------------
| DELETE EMPLOYEE
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Delete employee documents first
    $docQuery = $conn->query("SELECT document_file FROM hr_employee_documents WHERE employee_id = $id");
    while ($doc = $docQuery->fetch_assoc()) {
        $filePath = "../../uploads/hr_documents/" . $doc['document_file'];

        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    $conn->query("DELETE FROM hr_employee_documents WHERE employee_id = $id");
    $conn->query("DELETE FROM hr_employees WHERE id = $id");

    header("Location: employees.php?msg=deleted");
    exit();
}

/*
|--------------------------------------------------------------------------
| SEARCH FILTER
|--------------------------------------------------------------------------
*/
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = "";
if (!empty($search)) {
    $searchSafe = mysqli_real_escape_string($conn, $search);
    $where = "
        WHERE full_name LIKE '%$searchSafe%'
        OR employee_id LIKE '%$searchSafe%'
        OR department LIKE '%$searchSafe%'
        OR designation LIKE '%$searchSafe%'
    ";
}

/*
|--------------------------------------------------------------------------
| DASHBOARD COUNTS
|--------------------------------------------------------------------------
*/
$totalEmployees = $conn->query("SELECT COUNT(*) total FROM hr_employees")->fetch_assoc()['total'];
$activeEmployees = $conn->query("SELECT COUNT(*) total FROM hr_employees WHERE status='Active'")->fetch_assoc()['total'];

$expiringContracts = $conn->query("
    SELECT COUNT(*) total 
    FROM hr_employees 
    WHERE contract_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetch_assoc()['total'];

$expiredContracts = $conn->query("
    SELECT COUNT(*) total 
    FROM hr_employees 
    WHERE contract_end_date < CURDATE()
")->fetch_assoc()['total'];

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="main-content">
    <div class="container-fluid p-4">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark">Staff Registry</h3>
                <p class="text-muted small mb-0">
                    MMI CFMS Human Resource Management
                </p>
            </div>

            <a href="add_employee.php" class="btn btn-primary px-4 shadow-sm fw-bold rounded-pill">
                <i class="fas fa-user-plus me-2"></i>
                Register Employee
            </a>
        </div>


        <!-- Dashboard Cards -->
        <div class="row mb-4">

            <div class="col-md-3">
                <div class="card shadow-sm border-0 dashboard-card bg-primary text-white">
                    <div class="card-body">
                        <h6>Total Employees</h6>
                        <h2><?= number_format($totalEmployees) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-0 dashboard-card bg-success text-white">
                    <div class="card-body">
                        <h6>Active Staff</h6>
                        <h2><?= number_format($activeEmployees) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-0 dashboard-card bg-warning text-dark">
                    <div class="card-body">
                        <h6>Expiring Contracts</h6>
                        <h2><?= number_format($expiringContracts) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-0 dashboard-card bg-danger text-white">
                    <div class="card-body">
                        <h6>Expired Contracts</h6>
                        <h2><?= number_format($expiredContracts) ?></h2>
                    </div>
                </div>
            </div>

        </div>


        <!-- Search -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body">
                <form method="GET">
                    <div class="row">
                        <div class="col-md-10">
                            <input 
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search employee by name, department, designation..."
                                value="<?= htmlspecialchars($search) ?>">
                        </div>

                        <div class="col-md-2">
                            <button class="btn btn-dark w-100">
                                <i class="fas fa-search me-2"></i>Search
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>


        <!-- Employee Table -->
        <div class="card border-0 shadow rounded-4">
            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr class="text-uppercase small text-muted">
                                <th class="ps-4">ID</th>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Designation</th>
                                <th class="text-end">Net Salary</th>
                                <th class="text-end">Gross Salary</th>
                                <th>Contract Period</th>
                                <th>Status</th>
                                <th>Documents</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php
                        $query = "
                            SELECT e.*,
                            (
                                SELECT COUNT(*)
                                FROM hr_employee_documents d
                                WHERE d.employee_id = e.id
                            ) as total_docs
                            FROM hr_employees e
                            $where
                            ORDER BY e.full_name ASC
                        ";

                        $res = $conn->query($query);

                        while ($row = $res->fetch_assoc()):
                            
                            $contractBadge = "";
                            $today = date('Y-m-d');

                            if (!empty($row['contract_end_date'])) {

                                if ($row['contract_end_date'] < $today) {
                                    $contractBadge = "<span class='badge bg-danger'>Expired</span>";
                                }
                                elseif ($row['contract_end_date'] <= date('Y-m-d', strtotime('+30 days'))) {
                                    $contractBadge = "<span class='badge bg-warning text-dark'>Expiring Soon</span>";
                                }
                                else {
                                    $contractBadge = "<span class='badge bg-success'>Active</span>";
                                }

                            } else {
                                $contractBadge = "<span class='badge bg-secondary'>N/A</span>";
                            }
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-light text-primary border font-monospace">
                                        <?= $row['employee_id'] ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="fw-bold"><?= $row['full_name'] ?></div>
                                    <small class="text-muted"><?= $row['email'] ?></small>
                                </td>

                                <td><?= $row['department'] ?></td>

                                <td><?= $row['designation'] ?></td>

                                <td class="text-end fw-bold text-dark">
                                    <?= number_format($row['net_salary']) ?>
                                </td>

                                <td class="text-end text-primary fw-bold">
                                    <?= number_format($row['gross_salary']) ?>
                                </td>

                                <td>
                                    <?php if (!empty($row['contract_start_date']) && !empty($row['contract_end_date'])): ?>
                                        <small>
                                            <?= date('d M Y', strtotime($row['contract_start_date'])) ?>
                                            <br>
                                            to
                                            <br>
                                            <?= date('d M Y', strtotime($row['contract_end_date'])) ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="text-muted">Not Set</span>
                                    <?php endif; ?>
                                </td>

                                <td><?= $contractBadge ?></td>

                                <td>
                                    <span class="badge bg-info">
                                        <?= $row['total_docs'] ?> Files
                                    </span>
                                </td>

                                <td class="text-center">
                                    <div class="btn-group">

                                        <a href="view_documents.php?id=<?= $row['id'] ?>"
                                           class="btn btn-sm btn-info text-white"
                                           title="Documents">
                                            <i class="fas fa-folder-open"></i>
                                        </a>

                                        <a href="edit_employee.php?id=<?= $row['id'] ?>"
                                           class="btn btn-sm btn-primary"
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <button class="btn btn-sm btn-danger"
                                                onclick="confirmDelete(<?= $row['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>

                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>
</div>


<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Delete Employee?',
        text: 'This employee and all documents will be permanently removed.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Yes Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "employees.php?delete=" + id;
        }
    });
}

const params = new URLSearchParams(window.location.search);

if(params.get('msg') === 'success'){
    Swal.fire('Success', 'Employee updated successfully.', 'success');
}

if(params.get('msg') === 'deleted'){
    Swal.fire('Deleted', 'Employee removed successfully.', 'success');
}
</script>


<style>
.rounded-4{
    border-radius:16px;
}

.dashboard-card{
    border-radius:16px;
}

.table thead th{
    border-bottom:none;
    font-size:12px;
    letter-spacing:0.5px;
}

.table tbody tr:hover{
    background:#f8f9fa;
}

.btn-group .btn{
    border-radius:8px !important;
    margin-right:4px;
}
</style>

<?php include '../../includes/footer.php'; ?>