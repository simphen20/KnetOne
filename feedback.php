<?php
require_once 'includes/auth.php';
require_once 'config/db.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

/* =========================
   SUBMIT FEEDBACK
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_feedback'])) {

    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $message = trim($_POST['message']);

    if (!empty($email) && !empty($message)) {

        $stmt = $conn->prepare("
            INSERT INTO feedback (email, phone, message)
            VALUES (?, ?, ?)
        ");

        $stmt->bind_param("sss", $email, $phone, $message);
        $stmt->execute();
        $stmt->close();

        $success = "Thank you! Your feedback has been sent.";
    } else {
        $error = "Email and message are required.";
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
<div class="container-fluid">

    <!-- HEADER -->
    <div class="mb-4">
        <h2 class="fw-bold text-primary">
            <i class="fas fa-comments me-2"></i> Feedback Center
        </h2>
        <p class="text-muted">Send suggestions, complaints, or support requests</p>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- FORM -->
    <div class="card shadow-sm border-0">
        <div class="card-body">

            <form method="POST">

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>

                    <div class="col-md-12 mb-3">
                        <label>Message</label>
                        <textarea name="message" rows="5" class="form-control" required></textarea>
                    </div>

                </div>

                <button type="submit" name="send_feedback" class="btn btn-success">
                    Send Feedback
                </button>

            </form>

        </div>
    </div>

</div>
</div>

<?php include 'includes/footer.php'; ?>