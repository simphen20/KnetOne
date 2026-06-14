<?php
// modules/ar/edit_client.php - Edit Client / Member (Fixed - No gl_code column)
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: client.php");
    exit;
}

$success = '';
$error = '';

// Fetch current client data
$stmt = $conn->prepare("SELECT * FROM members_clients WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $client = $stmt->get_result()->fetch_assoc();
} else {
    $client = null;
}

if (!$client) {
    header("Location: client.php");
    exit;
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name       = trim($_POST['full_name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $phone           = trim($_POST['phone'] ?? '');
    $contribution_balance = floatval($_POST['contribution_balance'] ?? 0);

    if (empty($full_name)) {
        $error = "Full Name is required.";
    } else {
        $stmt = $conn->prepare("UPDATE members_clients SET 
            full_name = ?, 
            email = ?, 
            phone = ?, 
            contribution_balance = ? 
            WHERE id = ?");

        if ($stmt) {
            $stmt->bind_param("sssdi", $full_name, $email, $phone, $contribution_balance, $id);

            if ($stmt->execute()) {
                $success = "Client information updated successfully.";

                // Refresh data
                $stmt = $conn->prepare("SELECT * FROM members_clients WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $client = $stmt->get_result()->fetch_assoc();
                }
            } else {
                $error = "Failed to update client: " . $conn->error;
            }
        } else {
            $error = "Prepare failed: " . $conn->error;
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="text-primary fw-bold mb-4">
            <i class="fas fa-user-edit"></i> Edit Client
        </h2>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Client Number</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($client['member_number'] ?? '') ?>" readonly>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($client['full_name'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($client['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($client['phone'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Current Balance (RWF)</label>
                            <input type="number" step="0.01" name="contribution_balance" class="form-control" 
                                   value="<?= number_format($client['contribution_balance'] ?? 0, 2, '.', '') ?>">
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary px-5">Save Changes</button>
                        <a href="client.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>