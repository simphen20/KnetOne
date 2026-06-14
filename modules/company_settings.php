<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../user/dashboard.php");
    exit();
}

$success = "";
$error = "";

/*
|--------------------------------------------------------------------------
| SAVE COMPANY SETTINGS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_company'])) {

    $company_name = trim($_POST['company_name']);
    $company_address = trim($_POST['company_address']);
    $company_phone = trim($_POST['company_phone']);
    $company_email = trim($_POST['company_email']);
    $company_tagline = trim($_POST['company_tagline']);

    $logo_path = "";

    /*
    |--------------------------------------------------------------------------
    | HANDLE LOGO UPLOAD
    |--------------------------------------------------------------------------
    */
    if (!empty($_FILES['company_logo']['name'])) {

        $upload_dir = "../uploads/company/";

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $filename = time() . "_" . basename($_FILES['company_logo']['name']);
        $target_file = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $target_file)) {
            $logo_path = "uploads/company/" . $filename;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CHECK EXISTING SETTINGS
    |--------------------------------------------------------------------------
    */
    $check = $conn->query("SELECT id, company_logo FROM company_settings LIMIT 1");

    if ($check->num_rows > 0) {

        $existing = $check->fetch_assoc();

        if (empty($logo_path)) {
            $logo_path = $existing['company_logo'];
        }

        $stmt = $conn->prepare("
            UPDATE company_settings 
            SET company_name=?,
                company_address=?,
                company_phone=?,
                company_email=?,
                company_tagline=?,
                company_logo=?
            WHERE id=?
        ");

        $stmt->bind_param(
            "ssssssi",
            $company_name,
            $company_address,
            $company_phone,
            $company_email,
            $company_tagline,
            $logo_path,
            $existing['id']
        );

    } else {

        $stmt = $conn->prepare("
            INSERT INTO company_settings
            (
                company_name,
                company_address,
                company_phone,
                company_email,
                company_tagline,
                company_logo
            )
            VALUES (?,?,?,?,?,?)
        ");

        $stmt->bind_param(
            "ssssss",
            $company_name,
            $company_address,
            $company_phone,
            $company_email,
            $company_tagline,
            $logo_path
        );
    }

    if ($stmt->execute()) {
        $success = "Company branding updated successfully.";
    } else {
        $error = "Failed to update settings.";
    }
}

/*
|--------------------------------------------------------------------------
| FETCH CURRENT SETTINGS
|--------------------------------------------------------------------------
*/
$settings = $conn->query("
    SELECT * FROM company_settings 
    LIMIT 1
")->fetch_assoc();


include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
<div class="container-fluid">

<h2 class="fw-bold mb-4">
    <i class="fas fa-cogs text-primary me-2"></i>
    System Administration
</h2>

<?php if($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="row">

    <!-- COMPANY SETTINGS -->
    <div class="col-md-7">

        <div class="card shadow border-0">
            <div class="card-header bg-primary text-white">
                Company Branding Setup
            </div>

            <div class="card-body">

                <form method="POST" enctype="multipart/form-data">

                    <div class="mb-3">
                        <label>Company Name</label>
                        <input type="text"
                               name="company_name"
                               class="form-control"
                               value="<?= $settings['company_name'] ?? '' ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label>Company Address</label>
                        <textarea name="company_address"
                                  class="form-control"><?= $settings['company_address'] ?? '' ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label>Company Phone</label>
                        <input type="text"
                               name="company_phone"
                               class="form-control"
                               value="<?= $settings['company_phone'] ?? '' ?>">
                    </div>

                    <div class="mb-3">
                        <label>Company Email</label>
                        <input type="email"
                               name="company_email"
                               class="form-control"
                               value="<?= $settings['company_email'] ?? '' ?>">
                    </div>

                    <div class="mb-3">
                        <label>System Tagline</label>
                        <input type="text"
                               name="company_tagline"
                               class="form-control"
                               value="<?= $settings['company_tagline'] ?? '' ?>">
                    </div>

                    <div class="mb-3">
                        <label>Upload Company Logo</label>
                        <input type="file"
                               name="company_logo"
                               class="form-control">
                    </div>

                    <button class="btn btn-primary w-100"
                            name="save_company">
                        Save Company Settings
                    </button>

                </form>

            </div>
        </div>

    </div>


    <!-- CURRENT PREVIEW -->
    <div class="col-md-5">

        <div class="card shadow border-0">
            <div class="card-header bg-success text-white">
                Current Branding Preview
            </div>

            <div class="card-body text-center">

                <?php if(!empty($settings['company_logo'])): ?>
                    <img src="../<?= $settings['company_logo'] ?>"
                         style="max-height:120px;"
                         class="mb-3">
                <?php endif; ?>

                <h4><?= $settings['company_name'] ?? 'No Company Name' ?></h4>

                <p><?= $settings['company_address'] ?? '' ?></p>

                <p><?= $settings['company_phone'] ?? '' ?></p>

                <p><?= $settings['company_email'] ?? '' ?></p>

                <small class="text-muted">
                    <?= $settings['company_tagline'] ?? '' ?>
                </small>

            </div>
        </div>

    </div>

</div>

</div>
</div>

<?php include '../includes/footer.php'; ?>