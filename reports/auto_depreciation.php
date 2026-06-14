<?php
// reports/auto_depreciation.php
require_once '../includes/auth.php';
require_once '../config/db.php';

$start_period = $_GET['start_period'] ?? date('Y-m');
$end_period = $_GET['end_period'] ?? date('Y-m');
$view_mode = $_GET['view_mode'] ?? 'detailed';

/**
 * Logic:
 * 1. Detailed: Show every asset and its specific period charge.
 * 2. Category: Sum costs and depreciation charges grouped by category.
 */

if ($view_mode === 'category') {
    $sql = "SELECT 
                asset_category, 
                '---' as gl_code, 
                'Grouped Summary' as asset_description, 
                '---' as asset_code,
                SUM(cost_value) as cost_value, 
                SUM(accumulated_depreciation) as accumulated_depreciation,
                useful_life_years, salvage_value
            FROM assets 
            WHERE status = 'Active' 
            GROUP BY asset_category";
} else {
    $sql = "SELECT * FROM assets WHERE status = 'Active' ORDER BY asset_category ASC";
}

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $cost = $row['cost_value'];
        $accum = $row['accumulated_depreciation'];
        
        // Calculate charge based on Straight Line parameters
        // For 'Category' mode, we simulate the sum of individual charges
        $life_months = $row['useful_life_years'] * 12;
        $monthly_unit = ($life_months > 0) ? ($cost - ($row['salvage_value'] ?? 0)) / $life_months : 0;
        
        // Calculate how many months are in the selected range
        $ts1 = strtotime($start_period . "-01");
        $ts2 = strtotime($end_period . "-01");
        $month_diff = (($year2 = date('Y', $ts2)) - ($year1 = date('Y', $ts1))) * 12 + (date('m', $ts2) - date('m', $ts1)) + 1;
        $month_diff = max(1, $month_diff);

        $period_charge = $monthly_unit * $month_diff;
        $current_nbv = $cost - $accum;

        // Ensure we don't depreciate below zero
        if ($period_charge > $current_nbv) $period_charge = $current_nbv;
        if ($current_nbv <= 0) $period_charge = 0;

        echo "<tr>
                <td class='ps-4 fw-bold'>" . htmlspecialchars($row['asset_category']) . "</td>
                <td class='font-monospace'>" . htmlspecialchars($row['gl_code']) . "</td>
                <td>
                    <div class='fw-bold'>" . htmlspecialchars($row['asset_description']) . "</div>
                    <small class='text-muted'>" . htmlspecialchars($row['asset_code']) . "</small>
                </td>
                <td class='text-end font-monospace'>" . number_format($cost, 2) . "</td>
                <td class='text-end font-monospace'>" . number_format($accum, 2) . "</td>
                <td class='text-end font-monospace text-primary'>" . number_format($current_nbv, 2) . "</td>
                <td class='text-end pe-4 font-monospace fw-bold text-warning'>+" . number_format($period_charge, 2) . "</td>
              </tr>";
    }
}
?>