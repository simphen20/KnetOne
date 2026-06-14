<?php
require_once '../../../includes/auth.php';
require_once '../../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| SUBMIT ATTENDANCE
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $employee_id = (int)$_POST['employee_id'];
    $date = $_POST['attendance_date'];
    $status = $_POST['status'];
    $time_in = $_POST['time_in'];
    $time_out = $_POST['time_out'];
    $remarks = mysqli_real_escape_string($conn, $_POST['remarks']);

    // prevent duplicate entry
    $check = $conn->query("
        SELECT id FROM hr_attendance 
        WHERE employee_id=$employee_id AND attendance_date='$date'
    ");

    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-warning'>Attendance already recorded for this date.</div>";
    } else {

        $conn->query("
            INSERT INTO hr_attendance (
                employee_id,
                attendance_date,
                status,
                time_in,
                time_out,
                remarks
            )
            VALUES (
                $employee_id,
                '$date',
                '$status',
                '$time_in',
                '$time_out',
                '$remarks'
            )
        ");

        $message = "<div class='alert alert-success'>Attendance saved successfully.</div>";
    }
}

$employees = $conn->query("SELECT id, full_name FROM hr_employees ORDER BY full_name ASC");

include '../../../includes/header.php';
include '../../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3 class="mb-3">Daily Attendance Entry</h3>

<?= $message ?>

<div class="card shadow p-4">

<form method="POST">

    <div class="row">

        <div class="col-md-4">
            <label>Employee</label>
            <select name="employee_id" class="form-select" required>
                <option value="">Select Employee</option>
                <?php while($e = $employees->fetch_assoc()): ?>
                    <option value="<?= $e['id'] ?>">
                        <?= $e['full_name'] ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label>Date</label>
            <input type="date" name="attendance_date" class="form-control" required>
        </div>

        <div class="col-md-4">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="Present">Present</option>
                <option value="Absent">Absent</option>
                <option value="Leave">Leave</option>
                <option value="Half Day">Half Day</option>
            </select>
        </div>

        <div class="col-md-4 mt-3">
            <label>Time In</label>
            <input type="time" name="time_in" class="form-control">
        </div>

        <div class="col-md-4 mt-3">
            <label>Time Out</label>
            <input type="time" name="time_out" class="form-control">
        </div>

        <div class="col-md-12 mt-3">
            <label>Remarks</label>
            <textarea name="remarks" class="form-control"></textarea>
        </div>

    </div>

    <button class="btn btn-primary mt-3">Save Attendance</button>

</form>

</div>

</div>
</div>

<?php include '../../../includes/footer.php'; ?>