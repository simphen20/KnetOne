<?php
// about.php (PUBLIC - NO LOGIN REQUIRED)

// PUBLIC PAGE
require_once __DIR__ . '/config/db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>About KNET One System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
body{
    background:#f4f7fb;
    font-family: Arial, sans-serif;
}

/* HERO SECTION */
.hero{
    background:linear-gradient(90deg,#004a99,#007bff);
    color:white;
    padding:40px;
    border-radius:15px;
    text-align:left;
}

/* CONTENT CARDS */
.card-box{
    background:white;
    border-radius:15px;
    padding:25px;
    box-shadow:0 8px 20px rgba(0,0,0,0.08);
    margin-bottom:20px;
    text-align:left;
}

/* ICONS */
.icon{
    font-size:30px;
    color:#004a99;
    margin-bottom:10px;
    text-align:left;
}

/* FOOTER SECTION */
.footer-contact{
    text-align:left;
    background:white;
    padding:25px;
    border-top:3px solid #004a99;
    margin-top:30px;
    border-radius:10px;
}

/* BADGE */
.badge-custom{
    background:#e7f1ff;
    color:#004a99;
    font-weight:600;
    padding:5px 10px;
    border-radius:20px;
}

/* BUTTON SPACING */
.action-buttons a{
    margin-right:10px;
    margin-top:10px;
}
</style>

</head>

<body>

<div class="container-fluid p-4">

    <!-- HERO SECTION -->
    <div class="hero mb-4">
        <h2>
            <i class="fas fa-cube me-2"></i>
            KNET One System
        </h2>

        <p class="mb-0">
            The <strong>First of Its Kind</strong> Fully Integrated Corporate Financial & Operations Platform
        </p>

        <div class="mt-3 action-buttons">
            <a href="index.php" class="btn btn-light btn-sm">
                <i class="fas fa-sign-in-alt me-1"></i> Login to System
            </a>

            <a href="#contact" class="btn btn-warning btn-sm">
                <i class="fas fa-headset me-1"></i> Contact Support
            </a>
        </div>
    </div>


    <!-- INTRO -->
    <div class="card-box">
        <div class="icon">
            <i class="fas fa-star"></i>
        </div>

        <h4>Revolutionary Digital Enterprise System</h4>

        <p>
            <strong>KNET One</strong> is a next-generation enterprise solution designed to eliminate limitations 
            in business systems by integrating all major organizational operations into one powerful platform.
        </p>

        <span class="badge-custom">
            No Limits • Fully Scalable • Enterprise Ready
        </span>
    </div>


    <!-- NO LIMIT SECTION -->
    <div class="card-box">
        <div class="icon">
            <i class="fas fa-infinity"></i>
        </div>

        <h4>No Limit System Architecture</h4>

        <ul>
            <li>Unlimited users and departments</li>
            <li>Unlimited data processing capacity</li>
            <li>Unlimited module expansion</li>
            <li>Unlimited workflow automation</li>
        </ul>
    </div>


    <!-- MODULES -->
    <div class="card-box">
        <div class="icon">
            <i class="fas fa-layer-group"></i>
        </div>

        <h4>Core Modules</h4>

        <ul>
            <li>Stock & Inventory Management</li>
            <li>Fixed Assets & Depreciation</li>
            <li>Human Resource & Payroll</li>
            <li>Budgeting & Financial Control</li>
            <li>Procurement System</li>
            <li>Document Workflow (DTS)</li>
            <li>Reporting & Analytics</li>
            <li>General Ledger</li>
            <li>Accounts Payable</li>
            <li>Accounts Receivable</li>
            <li>Investment Portfolio Management</li>
        </ul>
    </div>


    <!-- VISION -->
    <div class="card-box">
        <div class="icon">
            <i class="fas fa-bullseye"></i>
        </div>

        <h4>Vision</h4>

        <p>
            To create a fully centralized digital ecosystem that replaces fragmented software 
            systems with one intelligent enterprise platform.
        </p>
    </div>


    <!-- WHY CHOOSE US -->
    <div class="card-box">
        <div class="icon">
            <i class="fas fa-check-circle"></i>
        </div>

        <h4>Why Organizations Choose KNET One</h4>

        <ul>
            <li>Fully customizable to any business structure</li>
            <li>Multi-user environment</li>
            <li>Real-time reporting</li>
            <li>Integrated approval workflows</li>
            <li>Secure cloud or local deployment</li>
            <li>Scalable architecture for future expansion</li>
        </ul>
    </div>


    <!-- CONTACT SECTION -->
    <div id="contact" class="footer-contact">

        <h4 class="mb-3">
            <i class="fas fa-address-book me-2"></i>
            Contact & Support
        </h4>

        <p>
            <i class="fas fa-phone text-primary me-2"></i>
            <strong>+250783673863</strong>
            <span class="text-muted">(WhatsApp Available)</span>
        </p>

        <p>
            <i class="fas fa-phone text-success me-2"></i>
            <strong>+256777665075</strong>
        </p>

        <p>
            <i class="fas fa-envelope text-danger me-2"></i>
            <strong>rpcclimited@gmail.com</strong>
        </p>

        <p>
            <i class="fas fa-envelope text-warning me-2"></i>
            <strong>kasoobayahaya@gmail.com</strong>
        </p>

        <hr>

        <p class="fw-bold text-primary">
            System can be customized to suit any organization. 
            Contact us for deployment, customization, training, and integration support.
        </p>

    </div>

</div>

</body>
</html>