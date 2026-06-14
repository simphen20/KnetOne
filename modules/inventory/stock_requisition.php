<?php
/**
 * modules/inventory/stock_requisition.php
 * Stock Requisition Voucher
 * Fully Fixed Version
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| STOCK VALUATION METHOD
|--------------------------------------------------------------------------
*/
$valuation_method = get_config(
    'stock_valuation_method',
    'Weighted_Average'
);

/*
|--------------------------------------------------------------------------
| FORM SUBMISSION
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $requisition_number = 'REQ-' . date('YmdHis');
    $requisition_date   = $_POST['requisition_date'] ?? date('Y-m-d');
    $department         = trim($_POST['department'] ?? '');
    $requested_name     = trim($_POST['requested_name'] ?? '');
    $item_id            = intval($_POST['item_id'] ?? 0);
    $quantity           = floatval($_POST['quantity'] ?? 0);

    // Required for stock_requisitions table
    $requested_by = $_SESSION['user_id'] ?? 0;

    if (
        !empty($department) &&
        !empty($requested_name) &&
        $item_id > 0 &&
        $quantity > 0 &&
        $requested_by > 0
    ) {

        $conn->begin_transaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | INSERT INTO STOCK REQUISITIONS TABLE
            |--------------------------------------------------------------------------
            */
            $stmt = $conn->prepare("
                INSERT INTO stock_requisitions (
                    requisition_number,
                    requisition_date,
                    requested_by,
                    department,
                    item_id,
                    quantity
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            // Correct datatype:
            // s = requisition_number
            // s = requisition_date
            // i = requested_by
            // s = department
            // i = item_id
            // d = quantity

            $stmt->bind_param(
                "ssisid",
                $requisition_number,
                $requisition_date,
                $requested_by,
                $department,
                $item_id,
                $quantity
            );

            $stmt->execute();

            if ($stmt->affected_rows <= 0) {
                throw new Exception("Failed to save requisition record.");
            }

            $req_id = $conn->insert_id;

            /*
            |--------------------------------------------------------------------------
            | STOCK MOVEMENT LOG
            |--------------------------------------------------------------------------
            */
            $notes = "Requested By: {$requested_name} | Department: {$department}";

            $move_stmt = $conn->prepare("
                INSERT INTO stock_movements (
                    movement_date,
                    movement_type,
                    item_id,
                    quantity,
                    reference,
                    created_by,
                    notes
                )
                VALUES (
                    ?, 
                    'Requisition', 
                    ?, 
                    ?, 
                    ?, 
                    ?, 
                    ?
                )
            ");

            $created_by = $_SESSION['user_id'];

            $move_stmt->bind_param(
                "sidiss",
                $requisition_date,
                $item_id,
                $quantity,
                $requisition_number,
                $created_by,
                $notes
            );

            $move_stmt->execute();

            /*
            |--------------------------------------------------------------------------
            | COMMIT TRANSACTION
            |--------------------------------------------------------------------------
            */
            $conn->commit();

            $success = "
                <strong>Success!</strong><br>
                Stock Requisition 
                <strong>#{$requisition_number}</strong> 
                submitted successfully.<br>

                Requested By: 
                <strong>{$requested_name}</strong><br>

                Valuation Method: 
                <strong>{$valuation_method}</strong>
            ";

            /*
            |--------------------------------------------------------------------------
            | AUDIT LOG
            |--------------------------------------------------------------------------
            */
            if (function_exists('log_audit')) {
                log_audit(
                    $_SESSION['user_id'],
                    'Stock Requisition Created',
                    'stock_requisitions',
                    $req_id
                );
            }

        } catch (Exception $e) {

            $conn->rollback();

            $error = "
                Failed to create requisition:<br>
                " . $e->getMessage();
        }

    } else {
        $error = "Please complete all required fields correctly.";
    }
}
?>

<?php include '../../includes/header.php'; ?>
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid p-4">

        <!-- PAGE HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>
                <h2 class="fw-bold text-primary mb-0">
                    <i class="fas fa-clipboard-list me-2"></i>
                    Stock Requisition Voucher
                </h2>
                <p class="text-muted small mb-0">
                    Create stock requests for departments and wards
                </p>
            </div>

            <div class="text-end">
                <small class="text-muted">
                    Current Valuation Method
                </small><br>

                <span class="badge bg-white text-primary border shadow-sm p-2 px-3">
                    <?= htmlspecialchars($valuation_method) ?>
                </span>
            </div>
        </div>

        <!-- ERROR MESSAGE -->
        <?php if ($error): ?>
            <div class="alert alert-danger border-0 shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- SUCCESS MESSAGE -->
        <?php if ($success): ?>
            <div class="alert alert-success border-0 shadow-sm">
                <i class="fas fa-check-circle me-2"></i>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <div class="row">

            <!-- MAIN FORM -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="fas fa-file-alt me-2 text-primary"></i>
                            New Stock Requisition
                        </h6>
                    </div>

                    <div class="card-body p-4">

                        <form method="POST">

                            <div class="row g-4">

                                <!-- Department -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Department / Section / Ward
                                    </label>

                                    <input
                                        type="text"
                                        name="department"
                                        class="form-control"
                                        placeholder="e.g Pharmacy, ICU, Laboratory"
                                        required
                                    >
                                </div>

                                <!-- Requested By -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Requested By
                                    </label>

                                    <input
                                        type="text"
                                        name="requested_name"
                                        class="form-control"
                                        placeholder="Enter requester full name"
                                        required
                                    >
                                </div>

                                <!-- Date -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Requisition Date
                                    </label>

                                    <input
                                        type="date"
                                        name="requisition_date"
                                        class="form-control"
                                        value="<?= date('Y-m-d') ?>"
                                        required
                                    >
                                </div>

                                <!-- Item -->
                                <div class="col-md-12">
                                    <label class="form-label fw-bold">
                                        Select Item
                                    </label>

                                    <select
                                        name="item_id"
                                        class="form-select"
                                        required
                                    >
                                        <option value="">
                                            -- Select Item --
                                        </option>

                                        <?php
                                        $items = $conn->query("
                                            SELECT 
                                                id,
                                                item_code,
                                                item_name,
                                                category
                                            FROM inventory_items
                                            ORDER BY category,item_name
                                        ");

                                        $current_cat = '';

                                        while ($item = $items->fetch_assoc()) {

                                            if ($current_cat !== $item['category']) {

                                                if ($current_cat !== '') {
                                                    echo "</optgroup>";
                                                }

                                                $current_cat = $item['category'];

                                                echo "<optgroup label='" .
                                                    htmlspecialchars($current_cat) .
                                                    "'>";
                                            }

                                            echo "
                                                <option value='{$item['id']}'>
                                                    [{$item['item_code']}] 
                                                    {$item['item_name']}
                                                </option>
                                            ";
                                        }

                                        if ($current_cat !== '') {
                                            echo "</optgroup>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <!-- Quantity -->
                                <div class="col-md-12">
                                    <label class="form-label fw-bold">
                                        Quantity Requested
                                    </label>

                                    <input
                                        type="number"
                                        step="0.01"
                                        name="quantity"
                                        class="form-control"
                                        placeholder="0.00"
                                        required
                                    >
                                </div>

                            </div>

                            <div class="mt-4">
                                <button
                                    type="submit"
                                    class="btn btn-primary btn-lg px-5 shadow-sm"
                                >
                                    <i class="fas fa-paper-plane me-2"></i>
                                    Submit Requisition
                                </button>
                            </div>

                        </form>

                    </div>
                </div>
            </div>

            <!-- SIDE PANEL -->
            <div class="col-lg-4">

                <div class="card border-0 shadow-sm bg-primary text-white rounded-4 mb-4">
                    <div class="card-body text-center p-4">
                        <i class="fas fa-boxes fa-3x mb-3"></i>
                        <h5 class="fw-bold">Inventory Control</h5>
                        <p class="small mb-0">
                            Requisitions are logged instantly for tracking and approval workflows.
                        </p>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            Workflow Process
                        </h6>

                        <ul class="small text-muted">
                            <li>Create requisition</li>
                            <li>Request gets logged</li>
                            <li>Stock team issues inventory</li>
                            <li>System updates stock balances</li>
                            <li>Financial entries generated during issue</li>
                        </ul>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<style>
.main-content{
    background:#f4f7f6;
    min-height:100vh;
}

.card{
    border-radius:15px;
}

.form-control,
.form-select{
    height:45px;
}

.btn-primary:hover{
    transform:translateY(-2px);
    transition:0.3s ease;
}
</style>

<?php include '../../includes/footer.php'; ?>