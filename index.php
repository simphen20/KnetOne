<?php
// index.php - MMI Login Page

session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}

require_once 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {

        $stmt = secure_query(
            "SELECT id, username, password_hash, full_name, role_id 
             FROM users 
             WHERE username = ?",
            [$username]
        );

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password_hash'])) {

                secure_query("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);

                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role_id']   = $user['role_id'];

                log_audit($user['id'], 'User Login Successful', 'users', $user['id']);

                header("Location: admin/dashboard.php");
                exit();

            } else {
                $error = "Invalid username or password.";
            }

        } else {
            $error = "Invalid username or password.";
        }

    } else {
        $error = "Please enter both username and password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>KNET One | Login</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root {
    --sky: #00BFFF;
    --sky-dark: #009ACD;
    --white: #ffffff;
}

.login-container {
    min-height: 100vh;
    background: linear-gradient(135deg, var(--sky) 0%, #20B2AA 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.login-card {
    background: var(--white);
    border-radius: 18px;
    box-shadow: 0 18px 45px rgba(0,0,0,0.15);
    max-width: 460px;
    width: 100%;
    overflow: hidden;
}

.login-header {
    background: linear-gradient(90deg, var(--sky), var(--sky-dark));
    color: white;
    padding: 40px 30px;
    text-align: center;
}

.login-header img {
    height: 80px;
    margin-bottom: 15px;
    border-radius: 10px;
    background: white;
    padding: 5px;
}

.login-header h2 {
    font-weight: 700;
    margin-bottom: 5px;
}

.login-header p {
    margin-bottom: 0;
    font-size: 14px;
    opacity: 0.95;
}

.login-body {
    padding: 40px;
}

.form-control {
    border-radius: 10px;
    padding: 12px;
}

.btn-primary {
    background: var(--sky);
    border: none;
    border-radius: 10px;
    font-weight: 600;
}

.btn-primary:hover {
    background: var(--sky-dark);
}

.footer-text {
    font-size: 12px;
}

/* ABOUT LINK */
.about-link {
    display: block;
    text-align: center;
    margin-top: 15px;
    font-size: 14px;
    text-decoration: none;
    font-weight: 600;
    color: #004a99;
}

.about-link:hover {
    color: #009ACD;
    text-decoration: underline;
}
</style>

</head>

<body>

<div class="login-container">

    <div class="login-card">

        <!-- HEADER -->
        <div class="login-header">

            <img src="assets/images/logo.jpg?v=<?= time() ?>" alt="KNET One Logo">

            <h2>KNET One</h2>

            <p>Military Medical Insurance System</p>

            <small>Financial Operations & Enterprise Management Platform</small>

        </div>

        <!-- BODY -->
        <div class="login-body">

            <?php if ($error): ?>
                <div class="alert alert-danger text-center">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <input type="text"
                           name="username"
                           class="form-control"
                           placeholder="Enter username"
                           required
                           autofocus>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Password</label>
                    <input type="password"
                           name="password"
                           class="form-control"
                           placeholder="Enter password"
                           required>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    Sign In to KNET One
                </button>

            </form>

            <!-- ABOUT LINK ADDED -->
            <a href="about.php" class="about-link">
                <i class="fas fa-info-circle me-1"></i>
                Learn more about KNET One System
            </a>

        </div>

        <!-- FOOTER -->
        <div class="text-center py-3 border-top">
            <small class="text-muted footer-text">
                &copy; <?= date('Y') ?> KNET One System. All Rights Reserved.
            </small>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>