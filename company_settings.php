<?php
require_once 'includes/auth.php';
require_once 'config/db.php';

if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    header("Location: user/dashboard.php");
    exit();
}

/*
|---------------------------------------------
| ENSURE DEFAULT ROW EXISTS
|---------------------------------------------
*/
$check = $conn->query("SELECT id FROM company_settings LIMIT 1");
if ($check->num_rows == 0) {
    $conn->query("
        INSERT INTO company_settings 
        (company_name, address, phone, email, website, tin_number, logo)
        VALUES 
        ('MMI CFMS', '', '', '', '', '', '')
    ");
}

/*
|---------------------------------------------
| FETCH SETTINGS SAFELY
|---------------------------------------------
*/
$settings = $conn->query("SELECT * FROM company_settings LIMIT 1");
$company = $settings ? $settings->fetch_assoc() : [];

/*
|---------------------------------------------
| SAVE SETTINGS
|---------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {

    $company_name = $_POST['company_name'] ?? '';
    $address      = $_POST['address'] ?? '';
    $phone        = $_POST['phone'] ?? '';
    $email        = $_POST['email'] ?? '';
    $website      = $_POST['website'] ?? '';
    $tin_number   = $_POST['tin_number'] ?? '';

    $logoPath = $company['logo'] ?? '';

    /*
    |---------------------------
    | LOGO UPLOAD
    |---------------------------
    */
    if (!empty($_FILES['logo']['name'])) {

        $targetDir = "uploads/logo/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileName = time() . "_" . basename($_FILES["logo"]["name"]);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["logo"]["tmp_name"], $targetFile)) {
            $logoPath = $targetFile;
        }
    }

    $stmt = $conn->prepare("
        UPDATE company_settings SET
            company_name=?,
            address=?,
            phone=?,
            email=?,
            website=?,
            tin_number=?,
            logo=?
        WHERE id=1
    ");

    $stmt->bind_param(
        "sssssss",
        $company_name,
        $address,
        $phone,
        $email,
        $website,
        $tin_number,
        $logoPath
    );

    $stmt->execute();

    header("Location: company_settings.php?saved=1");
    exit();
}
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="main-content p-4 bg-light">
<div class="container-fluid">

<h3 class="fw-bold text-primary mb-4">
    <i class="fas fa-building me-2"></i> Company Settings
</h3>

<?php if (isset($_GET['saved'])): ?>
<div class="alert alert-success">Company settings updated successfully.</div>
<?php endif; ?>

<div class="card shadow-sm border-0">
<div class="card-body">

<form method="POST" enctype="multipart/form-data">

<div class="row">

    <div class="col-md-6 mb-3">
        <label>Company Name</label>
        <input type="text" name="company_name"
               value="<?= htmlspecialchars($company['company_name'] ?? '') ?>"
               class="form-control">
    </div>

    <div class="col-md-6 mb-3">
        <label>Phone</label>
        <input type="text" name="phone"
               value="<?= htmlspecialchars($company['phone'] ?? '') ?>"
               class="form-control">
    </div>

    <div class="col-md-6 mb-3">
        <label>Email</label>
        <input type="text" name="email"
               value="<?= htmlspecialchars($company['email'] ?? '') ?>"
               class="form-control">
    </div>

    <div class="col-md-6 mb-3">
        <label>Website</label>
        <input type="text" name="website"
               value="<?= htmlspecialchars($company['website'] ?? '') ?>"
               class="form-control">
    </div>

    <div class="col-md-12 mb-3">
        <label>TIN Number</label>
        <input type="text" name="tin_number"
               value="<?= htmlspecialchars($company['tin_number'] ?? '') ?>"
               class="form-control">
    </div>

    <div class="col-md-12 mb-3">
        <label>Address</label>
        <textarea name="address" class="form-control"><?= htmlspecialchars($company['address'] ?? '') ?></textarea>
    </div>

    <div class="col-md-6 mb-3">
        <label>Upload Logo</label>
        <input type="file" name="logo" class="form-control">
    </div>

    <div class="col-md-6 mb-3">
        <label>Current Logo</label><br>

        <?php if (!empty($company['logo']) && file_exists($company['logo'])): ?>
            <img src="<?= $company['logo'] ?>" style="height:80px;">
        <?php else: ?>
            <span class="text-muted">No logo uploaded</span>
        <?php endif; ?>
    </div>

</div>

<button class="btn btn-primary" name="save">
    Save Settings
</button>

</form>

</div>
</div>

</div>
</div>

<?php include 'includes/footer.php'; ?>