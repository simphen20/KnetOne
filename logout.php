<?php
// logout.php - Secure Logout for MMI CFMS
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    log_audit($_SESSION['user_id'], 'User Logout', 'users', $_SESSION['user_id']);
}

session_unset();
session_destroy();

header("Location: index.php");
exit();
?>