<?php
require_once '../../../includes/auth.php';
require_once '../../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| CREATE LEAVE TYPE
|--------------------------------------------------------------------------
*/
if (isset($_POST['add_type'])) {

    $name = trim($_POST['name']);
    $paid = $_POST['paid'];

    if (!empty($name)) {

        $stmt = $conn->prepare("
            INSERT INTO hr_leave_types (name, paid)
            VALUES (?, ?)
        ");

        if ($stmt) {
            $stmt->bind_param("ss", $name, $paid);

            if ($stmt->execute()) {
                header("Location: leave_application.php?type_created=1");
                exit;
            } else {
                $message = "<div class='alert alert-danger'>Failed to create leave type.</div>";
            }

        } else {
            $message = "<div class='alert alert-danger'>
                SQL Error: " . $conn->error . "
            </div>";
        }

    } else {
        $message = "<div class='alert alert-warning'>Leave type name required.</div>";
    }
}


/*
|--------------------------------------------------------------------------
| SUBMIT LEAVE REQUEST
|--------------------------------------------------------------------------
*/
if (isset($_POST['submit_leave'])) {

    $employee_id   = (int)$_POST['employee_id'];
    $leave_type_id = (int)$_POST['leave_type_id'];
    $start_date    = $_POST['start_date'];
    $end_date      = $_POST['end_date'];
    $reason        = trim($_POST['reason']);

    $stmt = $conn->prepare("
        INSERT INTO hr_leave_requests (
            employee_id,
            leave_type_id,
            start_date,
            end_date,
            reason,
            status
        )
        VALUES (?, ?, ?, ?, ?, 'Pending')
    ");

    if ($stmt) {

        $stmt->bind_param(
            "iisss",
            $employee_id,
            $leave_type_id,
            $start_date,
            $end_date,
            $reason
        );

        if ($stmt->execute()) {
            $message = "
                <div class='alert alert-success'>
                    Leave request submitted successfully.
                </div>
            ";
        } else {
            $message = "
                <div class='alert alert-danger'>
                    Failed to submit leave request.
                </div>
            ";
        }

    } else {
        $message = "
            <div class='alert alert-danger'>
                SQL Error: " . $conn->error . "
            </div>
        ";
    }
}


/*
|--------------------------------------------------------------------------
| FETCH EMPLOYEES
|--------------------------------------------------------------------------
*/
$employees = $conn->query("
    SELECT id, employee_id, full_name
    FROM hr_employees
    ORDER BY full_name ASC
");


/*
|--------------------------------------------------------------------------
| FETCH LEAVE TYPES
|--------------------------------------------------------------------------
*/
$leaveTypes = $conn->query("
    SELECT id, name, paid
    FROM hr_leave_types
    ORDER BY name ASC
");

include '../../../includes/header.php';
include '../../../includes/sidebar.php';
?>

<style>
.modal-bg{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.5);
    justify-content:center;
    align-items:center;
    z-index:9999;
}

.modal-box{
    width:450px;
    background:white;
    padding:25px;
    border-radius:15px;
    box-shadow:0 10px 30px rgba(0,0,0,0.2);
}
</style>

<div class="main-content">
<div class="container-fluid p-4">

<h3 class="mb-4">Leave Application</h3>

<?= $message ?>

<?php if(isset($_GET['type_created'])): ?>
    <div class="alert alert-success">
        Leave type created successfully.
    </div>
<?php endif; ?>

<div class="card shadow p-4">

<form method="POST">

<div class="row">

    <!-- Employee -->
    <div class="col-md-4">
        <label>Employee</label>
        <select name="employee_id" class="form-select" required>
            <option value="">Select Employee</option>

            <?php while($emp = $employees->fetch_assoc()): ?>
                <option value="<?= $emp['id'] ?>">
                    <?= $emp['employee_id'] ?> - <?= $emp['full_name'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>


    <!-- Leave Type -->
    <div class="col-md-4">
        <label>
            Leave Type
            <button
                type="button"
                class="btn btn-sm btn-success"
                onclick="openModal()"
            >
                + Add Type
            </button>
        </label>

        <select name="leave_type_id" class="form-select" required>
            <option value="">Select Leave Type</option>

            <?php if($leaveTypes && $leaveTypes->num_rows > 0): ?>
                <?php while($type = $leaveTypes->fetch_assoc()): ?>
                    <option value="<?= $type['id'] ?>">
                        <?= $type['name'] ?>
                        (Paid: <?= $type['paid'] ?>)
                    </option>
                <?php endwhile; ?>
            <?php else: ?>
                <option>No leave types found</option>
            <?php endif; ?>
        </select>
    </div>


    <!-- Start Date -->
    <div class="col-md-2">
        <label>Start Date</label>
        <input
            type="date"
            name="start_date"
            class="form-control"
            required
        >
    </div>


    <!-- End Date -->
    <div class="col-md-2">
        <label>End Date</label>
        <input
            type="date"
            name="end_date"
            class="form-control"
            required
        >
    </div>


    <!-- Reason -->
    <div class="col-md-12 mt-3">
        <label>Reason</label>
        <textarea
            name="reason"
            class="form-control"
            rows="3"
            placeholder="Enter leave reason..."
        ></textarea>
    </div>

</div>

<button name="submit_leave" class="btn btn-primary mt-4">
    Submit Leave Request
</button>

</form>

</div>
</div>
</div>


<!-- CREATE LEAVE TYPE MODAL -->
<div class="modal-bg" id="leaveModal">
    <div class="modal-box">

        <h5>Create Leave Type</h5>

        <form method="POST">

            <div class="mb-3">
                <label>Leave Type Name</label>
                <input
                    type="text"
                    name="name"
                    class="form-control"
                    required
                >
            </div>

            <div class="mb-3">
                <label>Paid Leave?</label>
                <select name="paid" class="form-select">
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                </select>
            </div>

            <button name="add_type" class="btn btn-success w-100">
                Save Leave Type
            </button>

            <button
                type="button"
                class="btn btn-secondary w-100 mt-2"
                onclick="closeModal()"
            >
                Cancel
            </button>

        </form>

    </div>
</div>


<script>
function openModal(){
    document.getElementById("leaveModal").style.display = "flex";
}

function closeModal(){
    document.getElementById("leaveModal").style.display = "none";
}
</script>

<?php include '../../../includes/footer.php'; ?>