<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$success = "";
$error = "";

/*
|--------------------------------------------------------------------------
| DELETE CLIENT
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $stmt = $conn->prepare("DELETE FROM members_clients WHERE id=?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: client.php?success=deleted");
        exit();
    } else {
        $error = "Failed to delete client.";
    }
}

/*
|--------------------------------------------------------------------------
| REGISTER CLIENT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_client'])) {

    $client_no = trim($_POST['client_number']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $balance = floatval($_POST['initial_balance']);

    if (empty($client_no) || empty($full_name)) {
        $error = "Client number and full name are required.";
    } else {

        $check = $conn->prepare("
            SELECT id 
            FROM members_clients 
            WHERE member_number=?
        ");

        $check->bind_param("s", $client_no);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Client number already exists.";
        } else {

            $stmt = $conn->prepare("
                INSERT INTO members_clients
                (
                    member_number,
                    full_name,
                    email,
                    phone,
                    contribution_balance
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssssd",
                $client_no,
                $full_name,
                $email,
                $phone,
                $balance
            );

            if ($stmt->execute()) {
                header("Location: client.php?success=created");
                exit();
            } else {
                $error = "Registration failed.";
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| DASHBOARD STATS
|--------------------------------------------------------------------------
*/
$totalClients = $conn->query("
    SELECT COUNT(*) total 
    FROM members_clients
")->fetch_assoc()['total'];

$totalReceivables = $conn->query("
    SELECT COALESCE(SUM(contribution_balance),0) total 
    FROM members_clients
")->fetch_assoc()['total'];

$newClients = $conn->query("
    SELECT COUNT(*) total 
    FROM members_clients
    WHERE DATE(created_at)=CURDATE()
")->fetch_assoc()['total'] ?? 0;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4 bg-light" style="min-height:100vh;">
<div class="container-fluid">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-primary mb-0">
                <i class="fas fa-users me-2"></i>
                Client Registry
            </h2>
            <small class="text-muted">
                Accounts Receivable Client Management
            </small>
        </div>

        <button 
            class="btn btn-primary shadow-sm"
            data-bs-toggle="modal"
            data-bs-target="#addClientModal"
        >
            <i class="fas fa-plus-circle me-2"></i>
            Register Client
        </button>
    </div>

    <!-- ALERTS -->
    <?php if(isset($_GET['success']) && $_GET['success']=="created"): ?>
        <div class="alert alert-success">
            Client registered successfully.
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['success']) && $_GET['success']=="deleted"): ?>
        <div class="alert alert-success">
            Client deleted successfully.
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <small class="text-muted">Total Clients</small>
                    <h3 class="fw-bold">
                        <?= number_format($totalClients) ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <small class="text-muted">Total Receivables</small>
                    <h3 class="fw-bold text-primary">
                        <?= number_format($totalReceivables,2) ?> RWF
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <small class="text-muted">New Today</small>
                    <h3 class="fw-bold text-success">
                        <?= number_format($newClients) ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- CLIENT TABLE -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 py-3">

            <div class="row">
                <div class="col-md-6">
                    <h5 class="fw-bold mb-0">
                        Registered Clients
                    </h5>
                </div>

                <div class="col-md-6 text-end">
                    <input 
                        type="text" 
                        id="searchClient"
                        class="form-control"
                        placeholder="Search client..."
                    >
                </div>
            </div>

        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" id="clientTable">

                <thead class="table-light">
                    <tr>
                        <th>Client No</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th class="text-end">Balance</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $clients = $conn->query("
                    SELECT *
                    FROM members_clients
                    ORDER BY full_name ASC
                ");

                if($clients->num_rows > 0):
                    while($row = $clients->fetch_assoc()):
                ?>

                    <tr>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <?= $row['member_number'] ?>
                            </span>
                        </td>

                        <td class="fw-bold">
                            <?= $row['full_name'] ?>
                        </td>

                        <td>
                            <?= $row['email'] ?: '—' ?>
                        </td>

                        <td>
                            <?= $row['phone'] ?: '—' ?>
                        </td>

                        <td class="text-end fw-bold text-primary">
                            <?= number_format($row['contribution_balance'],2) ?>
                        </td>

                        <td class="text-center">

                            <div class="btn-group">

                                <a href="client_statement.php?member_id=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-outline-success">
                                    Statement
                                </a>

                                <a href="edit_client.php?id=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    Edit
                                </a>

                                <a href="client.php?delete=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Delete this client?')">
                                    Delete
                                </a>

                            </div>

                        </td>
                    </tr>

                <?php 
                    endwhile;
                else:
                ?>

                    <tr>
                        <td colspan="6" class="text-center py-5">
                            No clients registered
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>
        </div>
    </div>

</div>
</div>

<!-- REGISTER MODAL -->
<div class="modal fade" id="addClientModal">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content border-0 shadow">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    Register New Client
                </h5>
                <button 
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body p-4">

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="fw-bold">
                            Client Number
                        </label>
                        <input type="text"
                               name="client_number"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-md-8">
                        <label class="fw-bold">
                            Full Name
                        </label>
                        <input type="text"
                               name="full_name"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="fw-bold">
                            Email
                        </label>
                        <input type="email"
                               name="email"
                               class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-bold">
                            Phone
                        </label>
                        <input type="text"
                               name="phone"
                               class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-bold">
                            Opening Balance
                        </label>
                        <input type="number"
                               step="0.01"
                               name="initial_balance"
                               class="form-control"
                               value="0">
                    </div>

                </div>

            </div>

            <div class="modal-footer">
                <button class="btn btn-light" data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="submit"
                        name="add_client"
                        class="btn btn-primary">
                    Save Client
                </button>
            </div>

        </form>
    </div>
</div>

<script>
document.getElementById('searchClient').addEventListener('keyup', function() {
    let value = this.value.toLowerCase();

    document.querySelectorAll('#clientTable tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value)
            ? ''
            : 'none';
    });
});
</script>

<style>
.rounded-4{
    border-radius:16px;
}
</style>

<?php include '../../includes/footer.php'; ?>