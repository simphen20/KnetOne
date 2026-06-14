<?php
/**
 * modules/hr/advance_approval.php
 * HR ONLY: Advance Request Approval Module
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| APPROVE / REJECT (HR ONLY)
|--------------------------------------------------------------------------
*/
if (isset($_GET['action'], $_GET['id'])) {

    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    $stmt = $conn->prepare("
        SELECT *
        FROM hr_advance_requests
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $req = $stmt->get_result()->fetch_assoc();

    if (!$req) {
        die("Request not found");
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVE
    |--------------------------------------------------------------------------
    */
    if ($action === 'approve') {

        if ($req['status'] !== 'Pending') {
            header("Location: advance_approval.php?msg=already_processed");
            exit();
        }

        $stmt = $conn->prepare("
            UPDATE hr_advance_requests
            SET status='Approved',
                approved_by=?,
                approved_at=NOW()
            WHERE id=? AND status='Pending'
        ");

        $stmt->bind_param("ii", $_SESSION['user_id'], $id);
        $stmt->execute();

        header("Location: advance_approval.php?msg=approved");
        exit();
    }

    /*
    |--------------------------------------------------------------------------
    | REJECT
    |--------------------------------------------------------------------------
    */
    if ($action === 'reject') {

        if ($req['status'] !== 'Pending') {
            header("Location: advance_approval.php?msg=already_processed");
            exit();
        }

        $stmt = $conn->prepare("
            UPDATE hr_advance_requests
            SET status='Rejected'
            WHERE id=? AND status='Pending'
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();

        header("Location: advance_approval.php?msg=rejected");
        exit();
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

    <h4 class="fw-bold text-primary mb-4">
        HR Advance Approval
    </h4>

    <?php if(isset($_GET['msg']) && $_GET['msg']=='approved'): ?>
        <div class="alert alert-success">Request Approved</div>
    <?php elseif(isset($_GET['msg']) && $_GET['msg']=='rejected'): ?>
        <div class="alert alert-warning">Request Rejected</div>
    <?php elseif(isset($_GET['msg']) && $_GET['msg']=='already_processed'): ?>
        <div class="alert alert-info">Already Processed</div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="table-responsive">

            <table class="table table-hover">

                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Reason</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $sql = "
                    SELECT r.*, e.full_name, e.employee_id
                    FROM hr_advance_requests r
                    JOIN hr_employees e ON e.id = r.employee_id
                    ORDER BY r.id DESC
                ";

                $res = $conn->query($sql);

                while($row = $res->fetch_assoc()):
                ?>

                    <tr>

                        <td><?= $row['request_date'] ?></td>

                        <td>
                            <b><?= $row['full_name'] ?></b><br>
                            <small><?= $row['employee_id'] ?></small>
                        </td>

                        <td><?= $row['reason'] ?></td>

                        <td class="text-end fw-bold">
                            <?= number_format($row['amount'],2) ?>
                        </td>

                        <td>
                            <span class="badge bg-<?= 
                                $row['status']=='Approved'?'success':
                                ($row['status']=='Rejected'?'danger':'warning')
                            ?>">
                                <?= $row['status'] ?>
                            </span>
                        </td>

                        <td class="text-center">

                            <?php if($row['status'] == 'Pending'): ?>

                                <a href="?action=approve&id=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-success">
                                    Approve
                                </a>

                                <a href="?action=reject&id=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-danger">
                                    Reject
                                </a>

                            <?php else: ?>

                                <span class="text-muted small">Locked</span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>

        </div>
    </div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>