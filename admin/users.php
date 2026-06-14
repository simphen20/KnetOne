<?php
// admin/users.php

require_once '../includes/auth.php';
require_once '../config/db.php';

// Only administrators
if (!isset($_SESSION['approval_level']) || $_SESSION['approval_level'] < 4) {
    die("
        <div class='alert alert-danger text-center mt-5'>
            Access Denied. Administrator privileges required.
        </div>
    ");
}

$error = "";
$success = "";
$edit_user = null;

/*
|--------------------------------------------------------------------------
| LOAD USER FOR EDIT
|--------------------------------------------------------------------------
*/
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);

    $stmt = $conn->prepare("
        SELECT u.*, 
               e.full_name AS employee_name,
               e.employee_id AS emp_code
        FROM users u
        LEFT JOIN hr_employees e ON e.id = u.employee_id
        WHERE u.id = ?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| CREATE / UPDATE USER
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    $user_id     = intval($_POST['user_id'] ?? 0);
    $employee_id = intval($_POST['employee_id'] ?? 0);
    $username    = trim($_POST['username'] ?? '');
    $role_id     = intval($_POST['role_id'] ?? 0);
    $status      = $_POST['status'] ?? 'active';
    $password    = trim($_POST['password'] ?? '');

    // Validation fix
    if (($user_id == 0 && $employee_id <= 0) || empty($username)) {
        $error = "Employee selection and Username are required.";
    } 
    else {

        /*
        |--------------------------------------------------------------------------
        | CREATE NEW USER
        |--------------------------------------------------------------------------
        */
        if ($user_id == 0) {

            // Check duplicate employee account
            $check = $conn->prepare("
                SELECT id FROM users 
                WHERE employee_id = ?
            ");
            $check->bind_param("i", $employee_id);
            $check->execute();
            $exists = $check->get_result()->num_rows;
            $check->close();

            if ($exists > 0) {
                $error = "This employee already has a user account.";
            } 
            else {

                // Get employee info
                $emp = $conn->prepare("
                    SELECT full_name, email, department
                    FROM hr_employees
                    WHERE id = ?
                ");

                $emp->bind_param("i", $employee_id);
                $emp->execute();
                $emp_data = $emp->get_result()->fetch_assoc();
                $emp->close();

                if (!$emp_data) {
                    $error = "Employee record not found.";
                } 
                else {

                    $hashed_password = password_hash(
                        !empty($password) ? $password : 'open5',
                        PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare("
                        INSERT INTO users (
                            employee_id,
                            username,
                            password_hash,
                            email,
                            department,
                            role_id,
                            status,
                            full_name
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "issssiss",
                        $employee_id,
                        $username,
                        $hashed_password,
                        $emp_data['email'],
                        $emp_data['department'],
                        $role_id,
                        $status,
                        $emp_data['full_name']
                    );
                }
            }

        } 
        else {

            /*
            |--------------------------------------------------------------------------
            | UPDATE EXISTING USER
            |--------------------------------------------------------------------------
            */

            if (!empty($password)) {

                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("
                    UPDATE users 
                    SET username = ?,
                        role_id = ?,
                        status = ?,
                        password_hash = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "sissi",
                    $username,
                    $role_id,
                    $status,
                    $hashed_password,
                    $user_id
                );

            } 
            else {

                $stmt = $conn->prepare("
                    UPDATE users 
                    SET username = ?,
                        role_id = ?,
                        status = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "sisi",
                    $username,
                    $role_id,
                    $status,
                    $user_id
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | EXECUTE QUERY
        |--------------------------------------------------------------------------
        */
        if (isset($stmt)) {
            if ($stmt->execute()) {
                header("Location: users.php?success=1");
                exit();
            } else {
                $error = "Database Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}


/*
|--------------------------------------------------------------------------
| FETCH USERS
|--------------------------------------------------------------------------
*/
$users = $conn->query("
    SELECT u.*,
           e.full_name AS employee_name,
           e.employee_id AS emp_code,
           COALESCE(r.role_name,'No Role') AS role_name
    FROM users u
    LEFT JOIN hr_employees e ON e.id = u.employee_id
    LEFT JOIN roles r ON r.id = u.role_id
    ORDER BY u.id DESC
");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="main-content p-4">
    <div class="container-fluid">

        <h3 class="fw-bold mb-4">Identity & Access Management</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                User saved successfully.
            </div>
        <?php endif; ?>


        <!-- CREATE / EDIT FORM -->
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-bold">
                <?= $edit_user ? 'Edit User Account' : 'Create User Account' ?>

                <?php if ($edit_user): ?>
                    <a href="users.php" class="btn btn-sm btn-secondary float-end">
                        Cancel Edit
                    </a>
                <?php endif; ?>
            </div>

            <div class="card-body">
                <form method="POST" class="row g-3">

                    <input type="hidden" name="action" value="save">

                    <?php if ($edit_user): ?>
                        <input type="hidden" name="user_id" value="<?= $edit_user['id'] ?>">
                        <input type="hidden" name="employee_id" value="<?= $edit_user['employee_id'] ?>">
                    <?php endif; ?>


                    <!-- Employee -->
                    <div class="col-md-4">
                        <label class="form-label">Employee</label>

                        <?php if (!$edit_user): ?>

                            <select name="employee_id" class="form-select" required>
                                <option value="">-- Select Employee --</option>

                                <?php
                                $employees = $conn->query("
                                    SELECT e.id, e.full_name, e.employee_id
                                    FROM hr_employees e
                                    LEFT JOIN users u 
                                    ON u.employee_id = e.id
                                    WHERE u.employee_id IS NULL
                                    ORDER BY e.full_name ASC
                                ");

                                while ($emp = $employees->fetch_assoc()):
                                ?>
                                    <option value="<?= $emp['id'] ?>">
                                        <?= $emp['full_name'] ?> 
                                        (<?= $emp['employee_id'] ?>)
                                    </option>
                                <?php endwhile; ?>

                            </select>

                        <?php else: ?>

                            <input 
                                type="text"
                                class="form-control bg-light"
                                value="<?= $edit_user['employee_name'] ?>"
                                readonly
                            >

                        <?php endif; ?>
                    </div>


                    <!-- Username -->
                    <div class="col-md-4">
                        <label class="form-label">Username</label>
                        <input 
                            type="text"
                            name="username"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars($edit_user['username'] ?? '') ?>"
                        >
                    </div>


                    <!-- Role -->
                    <div class="col-md-4">
                        <label class="form-label">Role</label>
                        <select name="role_id" class="form-select">

                            <?php
                            $roles = $conn->query("
                                SELECT id, role_name 
                                FROM roles
                            ");

                            while ($role = $roles->fetch_assoc()):
                                $selected = (
                                    $edit_user &&
                                    $edit_user['role_id'] == $role['id']
                                ) ? 'selected' : '';
                            ?>
                                <option 
                                    value="<?= $role['id'] ?>"
                                    <?= $selected ?>
                                >
                                    <?= $role['role_name'] ?>
                                </option>
                            <?php endwhile; ?>

                        </select>
                    </div>


                    <!-- Status -->
                    <div class="col-md-4">
                        <label class="form-label">Status</label>

                        <select name="status" class="form-select">
                            <option value="active"
                                <?= ($edit_user && $edit_user['status']=='active') ? 'selected' : '' ?>>
                                Active
                            </option>

                            <option value="inactive"
                                <?= ($edit_user && $edit_user['status']=='inactive') ? 'selected' : '' ?>>
                                Inactive
                            </option>
                        </select>
                    </div>


                    <!-- Password -->
                    <div class="col-md-8">
                        <label class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            placeholder="<?= $edit_user ? 'Leave blank to keep current password' : 'Default password: open5' ?>"
                        >
                    </div>


                    <div class="col-12 text-end">
                        <button class="btn btn-primary px-5">
                            <?= $edit_user ? 'Update User' : 'Create User' ?>
                        </button>
                    </div>

                </form>
            </div>
        </div>


        <!-- USERS TABLE -->
        <div class="card shadow-sm">
            <div class="card-header fw-bold">
                Registered Users
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Username</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while($user = $users->fetch_assoc()): ?>
                            <tr>

                                <td>
                                    <strong>
                                        <?= $user['employee_name'] ?: $user['full_name'] ?>
                                    </strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= $user['emp_code'] ?>
                                    </small>
                                </td>

                                <td><?= $user['username'] ?></td>

                                <td><?= $user['department'] ?></td>

                                <td><?= $user['role_name'] ?></td>

                                <td>
                                    <span class="badge bg-<?= $user['status']=='active' ? 'success':'secondary' ?>">
                                        <?= ucfirst($user['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="?edit=<?= $user['id'] ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        Edit
                                    </a>
                                </td>

                            </tr>
                        <?php endwhile; ?>
                    </tbody>

                </table>
            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>