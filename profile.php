<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

/*
|--------------------------------------------------------------------------
| FETCH USER DETAILS
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT 
        u.id,
        u.username,
        u.full_name,
        u.email,
        u.department,
        u.responsibility,
        u.status,
        u.created_at,
        r.role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE u.id = ?
");

if (!$stmt) {
    die("SQL Error: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User account not found.");
}

/*
|--------------------------------------------------------------------------
| UPDATE PROFILE
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $department = trim($_POST['department']);
    $responsibility = trim($_POST['responsibility']);

    if (empty($full_name) || empty($email)) {
        $error = "Full Name and Email are required.";
    } else {

        $update = $conn->prepare("
            UPDATE users 
            SET full_name=?, email=?, department=?, responsibility=?
            WHERE id=?
        ");

        if (!$update) {
            die("Update Error: " . $conn->error);
        }

        $update->bind_param(
            "ssssi",
            $full_name,
            $email,
            $department,
            $responsibility,
            $user_id
        );

        if ($update->execute()) {
            $success = "Profile updated successfully.";

            // Refresh user data
            header("Location: profile.php?success=1");
            exit;
        } else {
            $error = "Failed to update profile.";
        }

        $update->close();
    }
}

/*
|--------------------------------------------------------------------------
| CHANGE PASSWORD
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($current_password) || empty($new_password)) {
        $error = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } else {

        $passStmt = $conn->prepare("
            SELECT password_hash 
            FROM users 
            WHERE id = ?
        ");

        $passStmt->bind_param("i", $user_id);
        $passStmt->execute();
        $result = $passStmt->get_result()->fetch_assoc();
        $passStmt->close();

        if (!$result || !password_verify($current_password, $result['password_hash'])) {
            $error = "Current password is incorrect.";
        } else {

            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

            $updatePass = $conn->prepare("
                UPDATE users 
                SET password_hash=?
                WHERE id=?
            ");

            $updatePass->bind_param("si", $new_hash, $user_id);

            if ($updatePass->execute()) {
                $success = "Password changed successfully.";
            } else {
                $error = "Failed to update password.";
            }

            $updatePass->close();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="main-content p-4">
    <div class="container-fluid">

        <h3 class="fw-bold mb-4">My Profile</h3>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">
                Profile updated successfully.
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert alert-success">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <div class="row">

            <!-- PROFILE INFO -->
            <div class="col-md-7">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        Profile Information
                    </div>

                    <div class="card-body">
                        <form method="POST">

                            <div class="mb-3">
                                <label>Full Name</label>
                                <input type="text"
                                       name="full_name"
                                       class="form-control"
                                       value="<?= htmlspecialchars($user['full_name']) ?>">
                            </div>

                            <div class="mb-3">
                                <label>Username</label>
                                <input type="text"
                                       class="form-control"
                                       value="<?= htmlspecialchars($user['username']) ?>"
                                       readonly>
                            </div>

                            <div class="mb-3">
                                <label>Email</label>
                                <input type="email"
                                       name="email"
                                       class="form-control"
                                       value="<?= htmlspecialchars($user['email']) ?>">
                            </div>

                            <div class="mb-3">
                                <label>Department</label>
                                <input type="text"
                                       name="department"
                                       class="form-control"
                                       value="<?= htmlspecialchars($user['department']) ?>">
                            </div>

                            <div class="mb-3">
                                <label>Responsibility</label>
                                <textarea name="responsibility"
                                          class="form-control"
                                          rows="3"><?= htmlspecialchars($user['responsibility']) ?></textarea>
                            </div>

                            <button type="submit"
                                    name="update_profile"
                                    class="btn btn-primary">
                                Update Profile
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ACCOUNT INFO -->
            <div class="col-md-5">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-dark text-white">
                        Account Information
                    </div>

                    <div class="card-body">
                        <p><strong>Role:</strong> <?= htmlspecialchars($user['role_name']) ?></p>
                        <p><strong>Status:</strong> <?= ucfirst($user['status']) ?></p>
                        <p><strong>Joined:</strong> <?= date("d M Y", strtotime($user['created_at'])) ?></p>
                    </div>
                </div>

                <!-- CHANGE PASSWORD -->
                <div class="card shadow-sm">
                    <div class="card-header bg-warning">
                        Change Password
                    </div>

                    <div class="card-body">
                        <form method="POST">

                            <div class="mb-3">
                                <label>Current Password</label>
                                <input type="password"
                                       name="current_password"
                                       class="form-control"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label>New Password</label>
                                <input type="password"
                                       name="new_password"
                                       class="form-control"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label>Confirm New Password</label>
                                <input type="password"
                                       name="confirm_password"
                                       class="form-control"
                                       required>
                            </div>

                            <button type="submit"
                                    name="change_password"
                                    class="btn btn-warning">
                                Change Password
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>