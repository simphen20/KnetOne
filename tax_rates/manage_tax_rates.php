<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$message = '';

/**
 * Add New Tax
 */
if (isset($_POST['add_tax'])) {

    $tax_name = trim($_POST['tax_name']);
    $tax_rate = trim($_POST['tax_rate']);
    $tax_account_code = trim($_POST['tax_account_code']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("
        INSERT INTO tax_rates 
        (tax_name, tax_rate, tax_account_code, description)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "sdss",
        $tax_name,
        $tax_rate,
        $tax_account_code,
        $description
    );

    if ($stmt->execute()) {
        $message = "Tax rate added successfully.";
    } else {
        $message = "Failed to add tax rate.";
    }
}


/**
 * Update Tax
 */
if (isset($_POST['update_tax'])) {

    $id = $_POST['id'];
    $tax_name = trim($_POST['tax_name']);
    $tax_rate = trim($_POST['tax_rate']);
    $tax_account_code = trim($_POST['tax_account_code']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("
        UPDATE tax_rates 
        SET tax_name=?, tax_rate=?, tax_account_code=?, description=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "sdssi",
        $tax_name,
        $tax_rate,
        $tax_account_code,
        $description,
        $id
    );

    if ($stmt->execute()) {
        $message = "Tax rate updated successfully.";
    } else {
        $message = "Update failed.";
    }
}


/**
 * Delete Tax
 */
if (isset($_GET['delete'])) {

    $id = $_GET['delete'];

    $stmt = $conn->prepare("
        DELETE FROM tax_rates 
        WHERE id=?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: manage_tax_rates.php");
    exit;
}

include '../includes/header.php';
include '../includes/sidebar.php';

$taxes = $conn->query("
    SELECT * 
    FROM tax_rates 
    ORDER BY tax_name ASC
");
?>

<div class="main-content">
    <div class="container-fluid py-4">

        <div class="d-flex justify-content-between mb-4">
            <h2 class="text-primary">
                <i class="fas fa-percent"></i> Tax Rate Management
            </h2>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- Add Tax Form -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                Add New Tax Rate
            </div>

            <div class="card-body">
                <form method="POST">
                    <div class="row">

                        <div class="col-md-3">
                            <label>Tax Name</label>
                            <input type="text"
                                   name="tax_name"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="col-md-2">
                            <label>Tax Rate (%)</label>
                            <input type="number"
                                   step="0.01"
                                   name="tax_rate"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="col-md-3">
                            <label>GL Account Code</label>
                            <input type="text"
                                   name="tax_account_code"
                                   class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label>Description</label>
                            <input type="text"
                                   name="description"
                                   class="form-control">
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit"
                                name="add_tax"
                                class="btn btn-success">
                            Add Tax
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tax Table -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                Existing Tax Rates
            </div>

            <div class="card-body p-0">
                <table class="table table-bordered table-striped mb-0">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tax Name</th>
                            <th>Rate (%)</th>
                            <th>GL Code</th>
                            <th>Description</th>
                            <th width="220">Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php while($tax = $taxes->fetch_assoc()): ?>
                    <tr>
                        <form method="POST">

                            <td>
                                <?= $tax['id'] ?>
                                <input type="hidden"
                                       name="id"
                                       value="<?= $tax['id'] ?>">
                            </td>

                            <td>
                                <input type="text"
                                       name="tax_name"
                                       value="<?= htmlspecialchars($tax['tax_name']) ?>"
                                       class="form-control">
                            </td>

                            <td>
                                <input type="number"
                                       step="0.01"
                                       name="tax_rate"
                                       value="<?= $tax['tax_rate'] ?>"
                                       class="form-control">
                            </td>

                            <td>
                                <input type="text"
                                       name="tax_account_code"
                                       value="<?= htmlspecialchars($tax['tax_account_code']) ?>"
                                       class="form-control">
                            </td>

                            <td>
                                <input type="text"
                                       name="description"
                                       value="<?= htmlspecialchars($tax['description']) ?>"
                                       class="form-control">
                            </td>

                            <td>
                                <button type="submit"
                                        name="update_tax"
                                        class="btn btn-primary btn-sm">
                                    Update
                                </button>

                                <a href="?delete=<?= $tax['id'] ?>"
                                   onclick="return confirm('Delete this tax rate?')"
                                   class="btn btn-danger btn-sm">
                                    Delete
                                </a>
                            </td>

                        </form>
                    </tr>
                    <?php endwhile; ?>

                    </tbody>

                </table>
            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>