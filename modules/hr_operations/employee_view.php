<?php
require_once __DIR__ . '/../../config/db.php';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';

/**
 * GET SELECTED EMPLOYEE ID
 */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/**
 * LOAD ALL EMPLOYEES FOR DROPDOWN
 */
$employees = $conn->query("SELECT id, employee_id, full_name FROM hr_employees ORDER BY full_name ASC");

/**
 * LOAD SELECTED EMPLOYEE
 */
$emp = null;

if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM hr_employees WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();
}
?>

<style>
.page-wrap{
    max-width: 1000px;
    margin: 30px auto;
}

.selector-box{
    background:#fff;
    padding:20px;
    border-radius:15px;
    box-shadow:0 5px 15px rgba(0,0,0,0.08);
    margin-bottom:20px;
}

.profile-card{
    background:#fff;
    border-radius:20px;
    padding:25px;
    box-shadow:0 10px 25px rgba(0,0,0,0.1);
}

.avatar{
    width:70px;
    height:70px;
    border-radius:50%;
    background:linear-gradient(135deg,#0dcaf0,#0d6efd);
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
    font-weight:bold;
    margin:auto;
}

.info{
    background:#f8f9fa;
    padding:12px;
    border-radius:10px;
    margin-bottom:10px;
}
</style>

<div class="main-content">

<div class="page-wrap">

    <!-- EMPLOYEE SELECTOR -->
    <div class="selector-box">

        <form method="GET">

            <label><b>Select Employee</b></label>

            <select name="id" class="form-control" onchange="this.form.submit()">
                <option value="">-- Choose Employee --</option>

                <?php while($row = $employees->fetch_assoc()): ?>
                    <option value="<?= $row['id'] ?>" <?= $id == $row['id'] ? 'selected' : '' ?>>
                        <?= $row['employee_id'] ?> - <?= $row['full_name'] ?>
                    </option>
                <?php endwhile; ?>

            </select>

        </form>

    </div>

    <!-- PROFILE DISPLAY -->
    <?php if ($emp): ?>

        <div class="profile-card text-center">

            <div class="avatar">
                <?= strtoupper(substr($emp['full_name'], 0, 1)) ?>
            </div>

            <h3 class="mt-2"><?= htmlspecialchars($emp['full_name']) ?></h3>
            <p class="text-muted">
                <?= htmlspecialchars($emp['department']) ?> • <?= htmlspecialchars($emp['designation']) ?>
            </p>

            <hr>

            <div class="row text-left">

                <div class="col-md-6">

                    <div class="info">
                        <b>Employee ID:</b><br>
                        <?= $emp['employee_id'] ?>
                    </div>

                    <div class="info">
                        <b>Email:</b><br>
                        <?= $emp['email'] ?>
                    </div>

                    <div class="info">
                        <b>Phone:</b><br>
                        <?= $emp['phone'] ?>
                    </div>

                </div>

                <div class="col-md-6">

                    <div class="info">
                        <b>Net Salary:</b><br>
                        <?= number_format($emp['net_salary'], 2) ?>
                    </div>

                    <div class="info">
                        <b>Gross Salary:</b><br>
                        <?= number_format($emp['gross_salary'], 2) ?>
                    </div>

                    <div class="info">
                        <b>Status:</b><br>
                        <?= $emp['status'] ?>
                    </div>

                </div>

            </div>

        </div>

    <?php else: ?>

        <div class="alert alert-info text-center">
            Please select an employee to view profile
        </div>

    <?php endif; ?>

</div>

</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>