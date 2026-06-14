<?php
// reports/asset_schedule.php
require_once '../includes/auth.php'; 
require_once '../config/db.php'; 

include '../includes/header.php'; 
include '../includes/sidebar.php'; 
?>

<div class="main-content bg-light p-4"> 
    <div class="container-fluid"> 
        <div class="d-flex justify-content-between align-items-center mb-4 no-print"> 
            <div>
                <h2 class="text-primary fw-bold mb-0"><i class="fas fa-layer-group me-2"></i> Asset Schedule & Valuation</h2> 
                <p class="text-muted small">IFRS Compliant | Category & Period Reporting</p>
            </div>
            <div class="btn-group shadow-sm"> 
                <button onclick="window.print()" class="btn btn-white border"><i class="fas fa-print me-1"></i> Print</button> 
                <button class="btn btn-success border" onclick="exportTableToExcel()"><i class="fas fa-file-excel me-1"></i> Excel</button>
            </div> 
        </div>

        <div class="card border-0 shadow-sm mb-4 no-print"> 
            <div class="card-body"> 
                <form id="filterForm" class="row g-3 align-items-end"> 
                    <div class="col-md-2"> 
                        <label class="form-label small fw-bold text-muted">VIEW MODE</label> 
                        <select id="view_mode" class="form-select border-primary">
                            <option value="detailed">Detailed List</option>
                            <option value="category">Category Summary</option>
                        </select>
                    </div> 
                    <div class="col-md-3"> 
                        <label class="form-label small fw-bold text-muted">FROM PERIOD</label> 
                        <input type="month" id="start_period" class="form-control" value="<?= date('Y-m') ?>"> 
                    </div> 
                    <div class="col-md-3"> 
                        <label class="form-label small fw-bold text-muted">TO PERIOD</label> 
                        <input type="month" id="end_period" class="form-control" value="<?= date('Y-m') ?>"> 
                    </div> 
                    <div class="col-md-4"> 
                        <button type="button" class="btn btn-primary w-100 fw-bold" onclick="generateSchedule()"> 
                            <i class="fas fa-sync-alt me-2"></i> Update Valuation
                        </button> 
                    </div> 
                </form> 
            </div> 
        </div> 

        <div class="card border-0 shadow-sm overflow-hidden"> 
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">Valuation Schedule: <span id="display-range" class="text-primary"></span></h6>
                <span class="badge bg-dark">RWF</span>
            </div>
            <div class="card-body p-0"> 
                <div class="table-responsive"> 
                    <table class="table table-hover align-middle mb-0" id="depreciationTable"> 
                        <thead class="bg-dark text-white"> 
                            <tr class="small text-uppercase"> 
                                <th class="ps-4">Category</th> 
                                <th>GL Code</th> 
                                <th>Asset Detail</th> 
                                <th class="text-end">Cost Value</th> 
                                <th class="text-end">Accum. Depr.</th> 
                                <th class="text-end">Current NBV</th> 
                                <th class="text-end pe-4 text-warning">Depr. Charge</th> 
                            </tr> 
                        </thead> 
                        <tbody id="schedule-body"></tbody> 
                        <tfoot class="bg-light fw-bold border-top" id="schedule-footer"></tfoot>
                    </table> 
                </div> 
            </div> 
        </div> 
    </div>
</div> 

<script>
function generateSchedule() {
    const start = document.getElementById('start_period').value;
    const end = document.getElementById('end_period').value;
    const mode = document.getElementById('view_mode').value;
    const body = document.getElementById('schedule-body');
    const footer = document.getElementById('schedule-footer');
    
    document.getElementById('display-range').innerText = `${start} to ${end}`;
    body.innerHTML = '<tr><td colspan="7" class="text-center py-5"><div class="spinner-border text-primary"></div></td></tr>';

    const url = `./auto_depreciation.php?start_period=${start}&end_period=${end}&view_mode=${mode}`;

    fetch(url)
        .then(res => res.text())
        .then(html => {
            body.innerHTML = html || '<tr><td colspan="7" class="text-center py-5 text-muted">No data found.</td></tr>';
            calculateTableTotals();
        })
        .catch(err => {
            body.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-danger">Error loading processor.</td></tr>';
        });
}

function calculateTableTotals() {
    let cost = 0, accum = 0, nbv = 0, charge = 0;
    document.querySelectorAll('#schedule-body tr').forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length >= 7) {
            cost += parseFloat(cells[3].innerText.replace(/,/g, '')) || 0;
            accum += parseFloat(cells[4].innerText.replace(/,/g, '')) || 0;
            nbv += parseFloat(cells[5].innerText.replace(/,/g, '')) || 0;
            charge += parseFloat(cells[6].innerText.replace(/[+,]/g, '')) || 0;
        }
    });

    document.getElementById('schedule-footer').innerHTML = `
        <tr class="table-secondary">
            <td colspan="3" class="ps-4 py-3">GRAND TOTALS</td>
            <td class="text-end font-monospace">${cost.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
            <td class="text-end font-monospace">${accum.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
            <td class="text-end font-monospace">${nbv.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
            <td class="text-end pe-4 text-primary font-monospace">${charge.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
        </tr>`;
}

function exportTableToExcel() {
    const table = document.getElementById("depreciationTable");
    const html = table.outerHTML;
    const blob = new Blob([html], { type: "application/vnd.ms-excel" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.download = `Asset_Schedule_${document.getElementById('start_period').value}.xls`;
    link.href = url;
    link.click();
}

document.addEventListener('DOMContentLoaded', generateSchedule);
</script>

<?php include '../includes/footer.php'; ?>