<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

/*
|--------------------------------------------------------------------------
| SECURE DELETE
|--------------------------------------------------------------------------
*/
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

/*
|--------------------------------------------------------------------------
| OPTIONAL: CHECK IF EXISTS
|--------------------------------------------------------------------------
*/
$check = $conn->prepare("SELECT id FROM budgets WHERE id=?");
$check->bind_param("i", $id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows == 0) {
    header("Location: index.php?status=notfound");
    exit();
}

/*
|--------------------------------------------------------------------------
| DELETE
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("DELETE FROM budgets WHERE id=?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: index.php?status=deleted");
} else {
    header("Location: index.php?status=error");
}
exit();
?>