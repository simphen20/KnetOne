<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

if(isset($_POST['request_advance'])) {
    $staff_id = $_POST['staff_id'];
    $amount = $_POST['amount'];
    $desc = $_POST['description'];
    
    $stmt = $conn->prepare("INSERT INTO staff_advances (staff_id, amount, request_date, status, description) VALUES (?, ?, CURDATE(), 'Pending', ?)");
    $stmt->bind_param("ids", $staff_id, $amount, $desc);
    $stmt->execute();
}

// Approval Logic for Advances
if(isset($_GET['approve_id'])) {
    $aid = $_GET['approve_id'];
    $conn->query("UPDATE staff_advances SET status = 'Approved' WHERE id = $aid");
    header("Location: staff_advances.php");
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <h3 class="fw-bold text-primary mb-4">Staff Advance Management</h3>
        
        <div class="row">
            <!-- Request Form -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h6 class="fw-bold">New Advance Request</h6>
                        <form method="POST">
                            <select name="staff_id" class="form-select mb-3" required>
                                <?php 
                                $staff = $conn->query("SELECT id, full_name FROM hr_staff");
                                while($s = $staff->fetch_assoc()) echo "<option value='{$s['id']}'>{$s['full_name']}</option>";
                                ?>
                            </select>
                            <input type="number" name="amount" class="form-control mb-3" placeholder="Amount" required>
                            <textarea name="description" class="form-control mb-3" placeholder="Reason..."></textarea>
                            <button name="request_advance" class="btn btn-primary w-100">Submit Request</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">Requests Awaiting Approval</div>
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Staff</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $list = $conn->query("SELECT a.*, s.full_name FROM staff_advances a JOIN hr_staff s ON a.staff_id = s.id WHERE a.status = 'Pending'");
                            while($row = $list->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['full_name'] ?></td>
                                <td><?= number_format($row['amount'], 2) ?></td>
                                <td><span class="badge bg-warning text-dark"><?= $row['status'] ?></span></td>
                                <td><a href="?approve_id=<?= $row['id'] ?>" class="btn btn-sm btn-success">Approve</a></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>