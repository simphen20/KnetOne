<?php
// modules/inventory/edit_stock.php - Edit Stock Item
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

if ($id <= 0) {
    header("Location: stock_items.php");
    exit;
}

// Fetch current item
$stmt = $conn->prepare("SELECT * FROM inventory_items WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();

if (!$item) {
    header("Location: stock_items.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $sub_category = trim($_POST['sub_category'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $unit_cost = floatval($_POST['unit_cost'] ?? 0);
    $reorder_level = intval($_POST['reorder_level'] ?? 10);

    if (empty($item_name) || empty($category)) {
        $error = "Item name and category are required.";
    } else {
        $stmt = $conn->prepare("UPDATE inventory_items SET 
            item_name = ?, category = ?, sub_category = ?, unit = ?, 
            unit_cost = ?, reorder_level = ? WHERE id = ?");
        $stmt->bind_param("ssssdii", $item_name, $category, $sub_category, $unit, $unit_cost, $reorder_level, $id);
        
        if ($stmt->execute()) {
            $success = "Stock item updated successfully.";
            // Refresh item data
            $stmt = $conn->prepare("SELECT * FROM inventory_items WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Failed to update item: " . $conn->error;
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="text-primary fw-bold mb-4"><i class="fas fa-edit"></i> Edit Stock Item</h2>

        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Item Code</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($item['item_code']) ?>" readonly>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold">Item Name</label>
                            <input type="text" name="item_name" class="form-control" value="<?= htmlspecialchars($item['item_name']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Category</label>
                            <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($item['category']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Sub-Category</label>
                            <input type="text" name="sub_category" class="form-control" value="<?= htmlspecialchars($item['sub_category']) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold">Unit</label>
                            <input type="text" name="unit" class="form-control" value="<?= htmlspecialchars($item['unit']) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Unit Cost (RWF)</label>
                            <input type="number" step="0.01" name="unit_cost" class="form-control" value="<?= $item['unit_cost'] ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Reorder Level</label>
                            <input type="number" name="reorder_level" class="form-control" value="<?= $item['reorder_level'] ?>" min="0">
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary px-5">Save Changes</button>
                            <a href="stock_items.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>