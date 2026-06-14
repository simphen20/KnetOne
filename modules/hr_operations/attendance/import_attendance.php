<?php
require_once '../../../includes/auth.php';
require_once '../../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| CSV IMPORT
|--------------------------------------------------------------------------
| Format:
| employee_id, date, status, time_in, time_out, remarks
*/
if (isset($_POST['upload'])) {

    $file = $_FILES['csv_file']['tmp_name'];

    if (($handle = fopen($file, "r")) !== FALSE) {

        $row = 0;

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {

            $row++;

            if ($row == 1) continue; // skip header

            $employee_id = (int)$data[0];
            $date = $data[1];
            $status = $data[2];
            $time_in = $data[3];
            $time_out = $data[4];
            $remarks = mysqli_real_escape_string($conn, $data[5]);

            // prevent duplicates
            $check = $conn->query("
                SELECT id FROM hr_attendance 
                WHERE employee_id=$employee_id AND attendance_date='$date'
            ");

            if ($check->num_rows == 0) {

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
            }
        }

        fclose($handle);

        $message = "<div class='alert alert-success'>CSV Imported Successfully.</div>";
    }
}

include '../../../includes/header.php';
include '../../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3>Import Attendance (CSV)</h3>

<?= $message ?>

<div class="card shadow p-4">

<form method="POST" enctype="multipart/form-data">

    <label>Upload CSV File</label>
    <input type="file" name="csv_file" class="form-control" required>

    <small class="text-muted">
        Format: employee_id, date, status, time_in, time_out, remarks
    </small>

    <br><br>

    <button name="upload" class="btn btn-primary">
        Upload & Import
    </button>

</form>

</div>

</div>
</div>

<?php include '../../../includes/footer.php'; ?>