<?php
require_once '../../../config/db.php';

include '../../../includes/header.php';
include '../../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| DELETE CONTRACT
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $res = $conn->query("SELECT document_file FROM hr_employee_documents WHERE id=$id");
    if ($row = $res->fetch_assoc()) {

        $filePath = "../../../uploads/contracts/" . $row['document_file'];

        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    $conn->query("DELETE FROM hr_employee_documents WHERE id=$id");
    header("Location: contract_list.php?msg=deleted");
    exit();
}

/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = "";

if (!empty($search)) {
    $s = mysqli_real_escape_string($conn, $search);

    $where = "
        WHERE e.full_name LIKE '%$s%'
        OR e.employee_id LIKE '%$s%'
        OR d.document_file LIKE '%$s%'
    ";
}

/*
|--------------------------------------------------------------------------
| FETCH CONTRACTS
|--------------------------------------------------------------------------
*/
$sql = "
SELECT 
    d.*,
    e.full_name,
    e.employee_id
FROM hr_employee_documents d
LEFT JOIN hr_employees e ON e.id = d.employee_id
$where
WHERE d.document_type = 'Contract'
ORDER BY d.id DESC
";

$res = $conn->query($sql);
?>

<div class="main-content">
    <div class="container py-4">

        <!-- CENTERED HEADER -->
        <div class="text-center mb-4">
            <h2 class="fw-bold text-primary">
                📄 Contract Management
            </h2>
            <p class="text-muted">
                Uploads & Tracking of Employee Contracts
            </p>
        </div>

        <!-- SEARCH CARD -->
        <div class="card shadow-sm border-0 rounded-4 mb-4 mx-auto" style="max-width:800px;">
            <div class="card-body">
                <form method="GET">
                    <div class="input-group">
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search by employee name or ID..."
                               value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-dark">
                            🔍 Search
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TABLE CARD -->
        <div class="card shadow border-0 rounded-4 mx-auto" style="max-width:1100px;">
            <div class="card-header bg-primary text-white fw-bold">
                Employee Contracts List
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Employee</th>
                                <th>Staff ID</th>
                                <th>Document</th>
                                <th>Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($res && $res->num_rows > 0): ?>
                            <?php while ($row = $res->fetch_assoc()): ?>
                                <tr>

                                    <td class="fw-bold">
                                        <?= htmlspecialchars($row['full_name']) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= $row['employee_id'] ?>
                                        </span>
                                    </td>

                                    <td>
                                        📎 <?= htmlspecialchars($row['document_file']) ?>
                                    </td>

                                    <td>
                                        <?= date('d M Y') ?>
                                    </td>

                                    <td class="text-center">

                                        <a class="btn btn-sm btn-success"
                                           href="../../../uploads/contracts/<?= $row['document_file'] ?>"
                                           target="_blank">
                                            View
                                        </a>

                                        <a class="btn btn-sm btn-danger"
                                           onclick="return confirm('Delete this contract?')"
                                           href="?delete=<?= $row['id'] ?>">
                                            Delete
                                        </a>

                                    </td>

                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted p-4">
                                    No contracts found
                                </td>
                            </tr>
                        <?php endif; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>
</div>

<style>
body{
    background: #f5f7fb;
}

.card{
    border-radius: 16px;
}

.table thead th{
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn{
    border-radius: 10px;
}
</style>

<?php include '../../../includes/footer.php'; ?>