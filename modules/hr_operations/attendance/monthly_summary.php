<?php
require_once '../../../includes/auth.php';
require_once '../../../config/db.php';

$month = $_GET['month'] ?? date('Y-m');

$sql = "
SELECT 
    e.full_name,
    e.employee_id,

    SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) AS present_days,
    SUM(CASE WHEN a.status='Absent' THEN 1 ELSE 0 END) AS absent_days,
    SUM(CASE WHEN a.status='Leave' THEN 1 ELSE 0 END) AS leave_days,
    SUM(CASE WHEN a.status='Half Day' THEN 1 ELSE 0 END) AS half_days

FROM hr_employees e
LEFT JOIN hr_attendance a 
    ON e.id = a.employee_id 
    AND DATE_FORMAT(a.attendance_date,'%Y-%m') = '$month'

GROUP BY e.id
ORDER BY e.full_name ASC
";

$result = $conn->query($sql);

include '../../../includes/header.php';
include '../../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3>Monthly Attendance Summary</h3>

<form method="GET" class="mb-3">
    <input type="month" name="month" value="<?= $month ?>">
    <button class="btn btn-dark btn-sm">Filter</button>
</form>

<div class="card shadow">

<table class="table table-bordered">

<thead>
<tr>
    <th>Employee</th>
    <th>Present</th>
    <th>Absent</th>
    <th>Leave</th>
    <th>Half Day</th>
</tr>
</thead>

<tbody>
<?php while($row = $result->fetch_assoc()): ?>
<tr>
    <td>
        <b><?= $row['full_name'] ?></b><br>
        <small><?= $row['employee_id'] ?></small>
    </td>
    <td><?= $row['present_days'] ?></td>
    <td><?= $row['absent_days'] ?></td>
    <td><?= $row['leave_days'] ?></td>
    <td><?= $row['half_days'] ?></td>
</tr>
<?php endwhile; ?>
</tbody>

</table>

</div>

</div>
</div>

<?php include '../../../includes/footer.php'; ?>