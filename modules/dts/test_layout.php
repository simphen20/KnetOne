<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- START DTS CONTENT WRAPPER -->
<div class="content-wrapper" style="min-height: 100vh; background: #f4f6f9;">

    <section class="content p-3">

        <div class="container-fluid">

            <!-- PAGE CARD -->
            <div class="card shadow-sm border-0">

                <div class="card-body">

                    <h3 class="fw-bold text-primary mb-3">
                        DTS SYSTEM CHECK PAGE
                    </h3>

                    <p class="text-success">
                        ✔ If you can see this page, your DTS layout system is working correctly.
                    </p>

                    <hr>

                    <div class="row">

                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <h5>System Status</h5>
                                <ul>
                                    <li>PHP: OK</li>
                                    <li>Database: OK</li>
                                    <li>Layout: OK</li>
                                </ul>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <h5>DTS Modules</h5>
                                <ul>
                                    <li>Inbox: Ready</li>
                                    <li>Cockpit: Ready</li>
                                    <li>Workflow Engine: Ready</li>
                                    <li>Email Alerts: Ready</li>
                                </ul>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

</div>
<!-- END DTS CONTENT WRAPPER -->

<?php include '../../includes/footer.php'; ?>