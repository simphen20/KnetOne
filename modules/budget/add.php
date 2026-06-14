<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| SAVE BUDGET
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $year = intval($_POST['budget_year']);
    $dept = mysqli_real_escape_string($conn, $_POST['department']);
    $account = intval($_POST['account_id']);
    $amount = floatval($_POST['budgeted_amount']);
    $period = $_POST['budget_period'];
    $quarter = isset($_POST['quarter']) ? intval($_POST['quarter']) : null;
    $half = isset($_POST['half_year']) ? intval($_POST['half_year']) : null;

    $revised = $amount;

    $stmt = $conn->prepare("
        INSERT INTO budgets 
        (budget_year, department, account_id, budgeted_amount, revised_amount, budget_period, quarter, half_year)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "isiddsii",
        $year,
        $dept,
        $account,
        $amount,
        $revised,
        $period,
        $quarter,
        $half
    );

    if ($stmt->execute()) {
        header("Location: index.php?status=created");
        exit();
    } else {
        $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<div class="main-content p-4">
<div class="container-fluid">

<div class="card shadow border-0 rounded-4">
<div class="card-header bg-primary text-white">
<h5 class="mb-0 fw-bold">➕ Create Budget Line (Annual / Quarterly / Semi-Annual)</h5>
</div>

<div class="card-body">

<?= $message ?>

<form method="POST">

<div class="row g-3">

<!-- YEAR -->
<div class="col-md-3">
<label class="fw-bold">Fiscal Year</label>
<select name="budget_year" class="form-select" required>
<option>2025</option>
<option selected>2026</option>
<option>2027</option>
</select>
</div>

<!-- PERIOD TYPE -->
<div class="col-md-3">
<label class="fw-bold">Budget Period</label>
<select name="budget_period" id="budget_period" class="form-select" required>
<option value="Annual">Annual</option>
<option value="Quarterly">Quarterly</option>
<option value="Semi-Annual">Semi-Annual</option>
</select>
</div>

<!-- QUARTER -->
<div class="col-md-3" id="quarter_box" style="display:none;">
<label class="fw-bold">Quarter</label>
<select name="quarter" class="form-select">
<option value="1">Q1</option>
<option value="2">Q2</option>
<option value="3">Q3</option>
<option value="4">Q4</option>
</select>
</div>

<!-- HALF YEAR -->
<div class="col-md-3" id="half_box" style="display:none;">
<label class="fw-bold">Half Year</label>
<select name="half_year" class="form-select">
<option value="1">H1 (Jan–Jun)</option>
<option value="2">H2 (Jul–Dec)</option>
</select>
</div>

<!-- DEPARTMENT -->
<div class="col-md-4">
<label class="fw-bold">Department</label>
<select name="department" class="form-select">
<option>Finance</option>
<option>HR</option>
<option>Operations</option>
<option>IT</option>
<option>Executive</option>
</select>
</div>

<!-- GL ACCOUNT -->
<div class="col-md-8">
<label class="fw-bold">GL Account (Searchable)</label>
<select name="account_id" id="account_id" class="form-select" required>
<option value="">-- Search GL Account --</option>
<?php
$coa = $conn->query("
    SELECT id, account_code, account_name, account_type 
    FROM chart_of_accounts 
    ORDER BY account_name
");

while ($a = $coa->fetch_assoc()):
?>
<option value="<?= $a['id'] ?>">
<?= $a['account_code'] ?> - <?= $a['account_name'] ?> (<?= $a['account_type'] ?>)
</option>
<?php endwhile; ?>
</select>
</div>

<!-- AMOUNT -->
<div class="col-md-12">
<label class="fw-bold">Budgeted Amount</label>
<input type="number" step="0.01" name="budgeted_amount"
class="form-control" required>
</div>

</div>

<div class="mt-4 text-end">
<a href="index.php" class="btn btn-light">Cancel</a>
<button class="btn btn-primary px-4">Save Budget</button>
</div>

</form>

</div>
</div>

</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {

    $('#account_id').select2({
        placeholder: "Search GL Account...",
        width: '100%'
    });

    $('#budget_period').on('change', function() {
        let val = $(this).val();

        $('#quarter_box').hide();
        $('#half_box').hide();

        if (val === 'Quarterly') {
            $('#quarter_box').show();
        }

        if (val === 'Semi-Annual') {
            $('#half_box').show();
        }
    });

});
</script>

<style>
.select2-container--default .select2-selection--single {
    height: 38px;
    padding: 5px;
    border-radius: 6px;
}
</style>

<?php include '../../includes/footer.php'; ?>