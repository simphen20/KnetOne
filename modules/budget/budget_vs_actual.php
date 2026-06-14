<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$data = $conn->query("
SELECT b.department,
SUM(b.budgeted_amount) budget,
COALESCE(SUM(j.debit),0) actual
FROM budgets b
LEFT JOIN journal_entries j ON b.account_id = j.gl_code
GROUP BY b.department
");

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4">

<h3>Budget vs Actual</h3>

<table class="table">
<tr>
<th>Department</th>
<th>Budget</th>
<th>Actual</th>
<th>Variance</th>
</tr>

<?php while($r=$data->fetch_assoc()): ?>
<tr>
<td><?= $r['department'] ?></td>
<td><?= number_format($r['budget'],2) ?></td>
<td><?= number_format($r['actual'],2) ?></td>
<td><?= number_format($r['budget']-$r['actual'],2) ?></td>
</tr>
<?php endwhile; ?>

</table>

</div>

<?php include '../../includes/footer.php'; ?>