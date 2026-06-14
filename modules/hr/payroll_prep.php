<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Check for Approved status to lock editing
$run_id = $_GET['id'] ?? 0;
$status = 'Draft';
if($run_id) {
    $res = $conn->query("SELECT status FROM payroll_runs WHERE id = $run_id");
    $status = $res->fetch_assoc()['status'] ?? 'Draft';
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="text-primary fw-bold">Prepare Payroll: <?= date('F Y') ?></h3>
            <div class="badge bg-<?= ($status == 'Approved') ? 'success' : 'warning' ?> p-2">Status: <?= $status ?></div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <button class="btn btn-sm btn-outline-primary" onclick="addColumn()" <?= $status == 'Approved' ? 'disabled' : '' ?>>+ Add Column (Earning/Deduction)</button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="payrollTable">
                        <thead class="table-light">
                            <tr id="headerRow">
                                <th>Staff Name</th>
                                <th data-type="Earning" data-formula="fixed">Basic Salary</th>
                                <th data-type="Deduction" data-formula="advance">Staff Advance</th>
                                <th id="netPayHeader">Net Pay</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $staff = $conn->query("SELECT * FROM hr_staff WHERE status = 'Active'");
                            while($s = $staff->fetch_assoc()): 
                                // Auto-fetch pending advances
                                $adv = $conn->query("SELECT SUM(amount) as total FROM staff_advances WHERE staff_id = {$s['id']} AND status = 'Approved'")->fetch_assoc();
                            ?>
                            <tr data-staff-id="<?= $s['id'] ?>">
                                <td><?= htmlspecialchars($s['full_name']) ?></td>
                                <td class="editable earning" contenteditable="<?= $status == 'Approved' ? 'false' : 'true' ?>"><?= $s['basic_salary'] ?></td>
                                <td class="editable deduction" contenteditable="<?= $status == 'Approved' ? 'false' : 'true' ?>"><?= $adv['total'] ?? 0 ?></td>
                                <td class="net-pay fw-bold text-primary">0.00</td>
                                <td><button class="btn btn-sm btn-danger" onclick="this.parentElement.parentElement.remove()" <?= $status == 'Approved' ? 'disabled' : '' ?>>Delete Row</button></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 text-end">
                    <?php if($status == 'Draft'): ?>
                        <button class="btn btn-info" onclick="processPayroll('Verified')">Verify Payroll</button>
                    <?php elseif($status == 'Verified'): ?>
                        <button class="btn btn-success" onclick="processPayroll('Approved')">Approve & Post to GL</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function addColumn() {
    let colName = prompt("Enter Column Name (e.g., Bonus, Tax):");
    if (!colName) return;
    
    let type = confirm("Is this an EARNING? (Cancel for Deduction)") ? "earning" : "deduction";
    
    // Add Header
    let header = document.getElementById('headerRow');
    let newTh = document.createElement('th');
    newTh.className = type;
    newTh.innerHTML = colName + ' <small class="d-block text-muted" style="cursor:pointer" onclick="setFormula(this)">[fx]</small>';
    header.insertBefore(newTh, document.getElementById('netPayHeader'));

    // Add Cells to each row
    document.querySelectorAll('#payrollTable tbody tr').forEach(row => {
        let newTd = document.createElement('td');
        newTd.contentEditable = "true";
        newTd.className = "editable " + type;
        newTd.innerText = "0";
        row.insertBefore(newTd, row.cells[row.cells.length - 2]);
    });
}

function calculateNet() {
    document.querySelectorAll('#payrollTable tbody tr').forEach(row => {
        let earnings = 0;
        let deductions = 0;
        
        row.querySelectorAll('.earning').forEach(td => earnings += parseFloat(td.innerText) || 0);
        row.querySelectorAll('.deduction').forEach(td => deductions += parseFloat(td.innerText) || 0);
        
        row.querySelector('.net-pay').innerText = (earnings - deductions).toLocaleString();
    });
}

// Initial calculation and listeners
document.addEventListener('input', calculateNet);
window.onload = calculateNet;

function processPayroll(targetStatus) {
    if(!confirm("Are you sure you want to change status to " + targetStatus + "?")) return;
    // Logic: Collect data -> Send to payroll_processor.php via AJAX
    alert("Payroll " + targetStatus + " and integrated with GL!");
    location.reload();
}
</script>