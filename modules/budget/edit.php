<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$message = "";

/*
|--------------------------------------------------------------------------
| VALIDATE ID
|--------------------------------------------------------------------------
*/
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

/*
|--------------------------------------------------------------------------
| FETCH BUDGET
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT * FROM budgets WHERE id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: index.php?status=invalid");
    exit();
}

$budget = $result->fetch_assoc();

/*
|--------------------------------------------------------------------------
| UPDATE BUDGET
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $year = intval($_POST['budget_year']);
    $dept = mysqli_real_escape_string($conn, $_POST['department']);
    $account = intval($_POST['account_id']);
    $amount = floatval($_POST['budgeted_amount']);
    $period = $_POST['budget_period'];
    $quarter = $_POST['quarter'] ?? null;
    $half = $_POST['half_year'] ?? null;

    $revised = floatval($_POST['revised_amount']);

    $stmt = $conn->prepare("
        UPDATE budgets 
        SET budget_year=?, department=?, account_id=?, budgeted_amount=?, 
            revised_amount=?, budget_period=?, quarter=?, half_year=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "isiddsiii",
        $year,
        $dept,
        $account,
        $amount,
        $revised,
        $period,
        $quarter,
        $half,
        $id
    );

    if ($stmt->execute()) {
        header("Location: index.php?status=updated");
        exit();
    } else {
        $message = "<div class='alert alert-danger'>Update failed: {$conn->error}</div>";
    }
}
?>

<div class="main-content p-4">
<div class="container-fluid">

<h4 class="mb-3">✏️ Edit Budget Line</h4>

<?= $message ?>

<form method="POST">

<div class="row g-3">

<!-- YEAR -->
<div class="col-md-3">
<label>Year</label>
<select name="budget_year" class="form-select">
<option <?= $budget['budget_year']==2025?'selected':'' ?>>2025</option>
<option <?= $budget['budget_year']==2026?'selected':'' ?>>2026</option>
<option <?= $budget['budget_year']==2027?'selected':'' ?>>2027</option>
</select>
</div>

<!-- PERIOD -->
<div class="col-md-3">
<label>Period</label>
<select name="budget_period" class="form-select">
<option value="Annual" <?= $budget['budget_period']=='Annual'?'selected':'' ?>>Annual</option>
<option value="Quarterly" <?= $budget['budget_period']=='Quarterly'?'selected':'' ?>>Quarterly</option>
<option value="Semi-Annual" <?= $budget['budget_period']=='Semi-Annual'?'selected':'' ?>>Semi-Annual</option>
</select>
</div>

<!-- DEPARTMENT -->
<div class="col-md-3">
<label>Department</label>
<input type="text" name="department" class="form-control"
value="<?= $budget['department'] ?>">
</div>

<!-- GL -->
<div class="col-md-3">
<label>GL Account</label>
<select name="account_id" class="form-select">
<?php
$coa = $conn->query("SELECT id, account_code, account_name FROM chart_of_accounts");
while ($a = $coa->fetch_assoc()):
?>
<option value="<?= $a['id'] ?>"
<?= $budget['account_id']==$a['id']?'selected':'' ?>>
<?= $a['account_code'] ?> - <?= $a['account_name'] ?>
</option>
<?php endwhile; ?>
</select>
</div>

<!-- QUARTER -->
<div class="col-md-3">
<label>Quarter</label>
<input type="number" name="quarter" class="form-control"
value="<?= $budget['quarter'] ?>">
</div>

<!-- HALF YEAR -->
<div class="col-md-3">
<label>Half Year</label>
<input type="number" name="half_year" class="form-control"
value="<?= $budget['half_year'] ?>">
</div>

<!-- AMOUNT -->
<div class="col-md-6">
<label>Budgeted Amount</label>
<input type="number" step="0.01" name="budgeted_amount"
class="form-control"
value="<?= $budget['budgeted_amount'] ?>">
</div>

<!-- REVISED -->
<div class="col-md-6">
<label>Revised Amount</label>
<input type="number" step="0.01" name="revised_amount"
class="form-control"
value="<?= $budget['revised_amount'] ?>">
</div>

</div>

<div class="mt-4 text-end">
<a href="index.php" class="btn btn-light">Cancel</a>
<button class="btn btn-primary">Update Budget</button>
</div>

</form>

</div>
</div>

<?php include '../../includes/footer.php'; ?>