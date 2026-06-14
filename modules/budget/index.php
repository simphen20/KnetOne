<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';
include '../../includes/header.php';
include '../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| DELETE HANDLER
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM budgets WHERE id = $id");
    header("Location: index.php?status=deleted");
    exit();
}

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/
$year = $_GET['year'] ?? '';
$period = $_GET['period'] ?? '';

$where = "WHERE 1=1";

if ($year != '') {
    $where .= " AND budget_year = '$year'";
}
if ($period != '') {
    $where .= " AND budget_period = '$period'";
}

/*
|--------------------------------------------------------------------------
| TOTALS
|--------------------------------------------------------------------------
*/
$stats = $conn->query("
    SELECT 
        SUM(budgeted_amount) AS total_orig,
        SUM(revised_amount) AS total_rev
    FROM budgets
")->fetch_assoc();

$orig_total = $stats['total_orig'] ?? 0;
$rev_total  = $stats['total_rev'] ?? 0;
$variance   = $rev_total - $orig_total;
?>

<div class="main-content p-4">

<div class="d-flex justify-content-between mb-3">
    <h4>📌 Budget Overview</h4>
    <a href="add.php" class="btn btn-primary">➕ Create Budget</a>
</div>

<!-- FILTERS -->
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-3">
        <select name="year" class="form-select">
            <option value="">All Years</option>
            <option value="2025">2025</option>
            <option value="2026">2026</option>
            <option value="2027">2027</option>
        </select>
    </div>

    <div class="col-md-3">
        <select name="period" class="form-select">
            <option value="">All Periods</option>
            <option value="Annual">Annual</option>
            <option value="Quarterly">Quarterly</option>
            <option value="Semi-Annual">Semi-Annual</option>
        </select>
    </div>

    <div class="col-md-2">
        <button class="btn btn-dark">Filter</button>
    </div>
</form>

<!-- SUMMARY -->
<div class="row mb-3">
    <div class="col-md-4">
        <div class="card p-3 shadow-sm">
            <small>Total Budget</small>
            <h4><?= number_format($orig_total,2) ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm bg-primary text-white">
            <small>Revised</small>
            <h4><?= number_format($rev_total,2) ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm">
            <small>Variance</small>
            <h4><?= number_format($variance,2) ?></h4>
        </div>
    </div>
</div>

<!-- TABLE -->
<div class="card shadow-sm">
<div class="card-body table-responsive">

<table class="table table-hover">
<thead>
<tr>
    <th>Year</th>
    <th>Period</th>
    <th>GL Account</th>
    <th>Department</th>
    <th>Budget</th>
    <th>Revised</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>
<?php
$sql = "
SELECT b.*, c.account_name, c.account_code
FROM budgets b
LEFT JOIN chart_of_accounts c ON b.account_id = c.id
$where
ORDER BY b.id DESC
";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()):
?>
<tr>
    <td><?= $row['budget_year'] ?></td>

    <td>
        <?= $row['budget_period'] ?>
        <?php if ($row['quarter']) echo " (Q{$row['quarter']})"; ?>
        <?php if ($row['half_year']) echo " (H{$row['half_year']})"; ?>
    </td>

    <td>
        <?= $row['account_code'] ?> - <?= $row['account_name'] ?>
    </td>

    <td><?= $row['department'] ?></td>
    <td><?= number_format($row['budgeted_amount'],2) ?></td>
    <td><?= number_format($row['revised_amount'],2) ?></td>

    <td>
        <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
        <a href="view_documents.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info">Docs</a>
        <a href="index.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger"
           onclick="return confirm('Delete budget?')">Delete</a>
    </td>
</tr>
<?php endwhile; ?>
</tbody>

</table>

</div>
</div>

</div>

<?php include '../../includes/footer.php'; ?>