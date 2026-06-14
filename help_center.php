<?php
// help.php (FINAL CLEAN ENTERPRISE VERSION)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Help Center - KNET One</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
body{
    background:#f4f7fb;
}

/* HERO */
.help-hero{
    background:linear-gradient(90deg,#004a99,#007bff);
    color:white;
    padding:25px;
    border-radius:12px;
}

/* MODULE CARDS */
.module-card{
    border-radius:12px;
    transition:0.3s;
    cursor:pointer;
}
.module-card:hover{
    transform:translateY(-6px);
    box-shadow:0 12px 25px rgba(0,0,0,0.15);
}

/* SIDEBAR */
.help-sidebar{
    position:fixed;
    top:0;
    right:-420px;
    width:420px;
    height:100vh;
    background:white;
    box-shadow:-10px 0 30px rgba(0,0,0,0.2);
    transition:0.4s;
    z-index:1050;
    overflow-y:auto;
}
.help-sidebar.open{
    right:0;
}
.help-header{
    background:linear-gradient(90deg,#004a99,#007bff);
    color:white;
    padding:15px;
}

/* SEARCH */
.search-input{
    border-radius:50px;
}

/* MODAL CONTENT */
.modal-body ol li{
    margin-bottom:8px;
}

/* FOOTER NOTE */
.system-footer{
    text-align:center;
    padding:15px;
    font-weight:500;
    background:#ffffff;
    border-top:2px solid #004a99;
    color:#004a99;
    margin-top:40px;
}
</style>
</head>

<body>

<?php include_once __DIR__ . '/includes/header.php'; ?>

<div class="container-fluid p-4">

<!-- HERO -->
<div class="help-hero mb-4">
    <h2><i class="fas fa-life-ring me-2"></i> KNET One Help Center</h2>
    <p class="mb-0">Complete system guide, documentation & module training</p>
</div>

<!-- MODULE TITLE -->
<div class="d-flex justify-content-between mb-3">
    <h5>System Modules</h5>
    <button class="btn btn-primary" onclick="toggleSidebar()">
        <i class="fas fa-book-open me-2"></i> Help Panel
    </button>
</div>

<!-- MODULE GRID -->
<div class="row g-4">

<?php
$modules = [
    "Stock & Inventory" => ["icon"=>"fa-boxes","desc"=>"Manage full stock lifecycle"],
    "Fixed Assets" => ["icon"=>"fa-building","desc"=>"Assets tracking & depreciation"],
    "Human Resource" => ["icon"=>"fa-users","desc"=>"Employee management system"],
    "Payroll" => ["icon"=>"fa-money-check","desc"=>"Salary processing system"],
    "Advances & Penalties" => ["icon"=>"fa-hand-holding-dollar","desc"=>"Staff financial control"],
    "Budgeting" => ["icon"=>"fa-chart-line","desc"=>"Budget planning & control"],
    "Procurement" => ["icon"=>"fa-cart-shopping","desc"=>"Purchase workflow system"],
    "Document Workflow" => ["icon"=>"fa-file-signature","desc"=>"Digital approvals system"]
];

foreach($modules as $title=>$data): ?>
<div class="col-md-6 col-lg-3">

    <div class="card module-card text-center p-3"
         data-bs-toggle="modal"
         data-bs-target="#helpModal"
         onclick="openHelp('<?= $title ?>','<?= $data['desc'] ?>')">

        <i class="fas <?= $data['icon'] ?> fa-2x text-primary mb-2"></i>
        <h6><?= $title ?></h6>
        <small class="text-muted">Click for full guide</small>
    </div>

</div>
<?php endforeach; ?>

</div>
</div>

<!-- ================= MODAL ================= -->
<div class="modal fade" id="helpModal">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content">

<div class="modal-header bg-primary text-white">
<h5 class="modal-title" id="mTitle"></h5>
<button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">

<div class="alert alert-light border">
<strong>Overview:</strong>
<p id="mDesc" class="mb-0"></p>
</div>

<h6 class="text-primary">Step-by-Step Process</h6>
<ol id="mSteps"></ol>

<hr>

<h6 class="text-primary">System Rules</h6>
<ul>
<li>All entries must be accurate and verified</li>
<li>Only authorized users can perform actions</li>
<li>Every transaction is logged for audit</li>
<li>Follow approval workflow strictly</li>
</ul>

</div>

</div>
</div>
</div>

<!-- ================= SIDEBAR ================= -->
<div id="sidebar" class="help-sidebar">

<div class="help-header d-flex justify-content-between">
<h5><i class="fas fa-book"></i> Help Panel</h5>
<button class="btn btn-light btn-sm" onclick="toggleSidebar()">X</button>
</div>

<div class="p-3">

<input type="text" class="form-control search-input mb-3" placeholder="Search help...">

<div class="list-group">
<a class="list-group-item">Overview</a>
<a class="list-group-item">Modules</a>
<a class="list-group-item">How To</a>
<a class="list-group-item">Support</a>
</div>

<hr>

<small class="text-muted">
System documentation available 24/7
</small>

</div>
</div>

<div id="backdrop" onclick="toggleSidebar()"
style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;
background:rgba(0,0,0,0.4);z-index:1040;"></div>

<!-- ================= FOOTER MESSAGE ================= -->
<div class="system-footer">
System can be customized to suit any organisation: Please contact:
<strong>+250783673863 | +256777665075 | rpcclimited@gmail.com | kasoobayahaya@gmail.com</strong>
</div>

<!-- ================= JS ================= -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function toggleSidebar(){
    let s=document.getElementById("sidebar");
    let b=document.getElementById("backdrop");

    s.classList.toggle("open");
    b.style.display = s.classList.contains("open") ? "block":"none";
}

function openHelp(title,desc){

    document.getElementById("mTitle").innerText = title;
    document.getElementById("mDesc").innerText = desc;

    let steps = document.getElementById("mSteps");
    steps.innerHTML = "";

    let data = {
        "Stock & Inventory":[
            "Go to Inventory module",
            "Add stock categories",
            "Register stock items",
            "Process GRN & issues",
            "Generate reports"
        ],
        "Fixed Assets":[
            "Register new asset",
            "Assign category",
            "Start depreciation",
            "Track movement",
            "Dispose when needed"
        ],
        "Payroll":[
            "Set salary structure",
            "Run payroll",
            "System calculates deductions",
            "Generate payslips",
            "Export reports"
        ]
    };

    let stepsList = data[title] || [
        "Open module",
        "Fill required forms",
        "Submit for approval",
        "Track status",
        "Generate report"
    ];

    stepsList.forEach(s=>{
        let li=document.createElement("li");
        li.innerText=s;
        steps.appendChild(li);
    });
}
</script>

</body>
</html>