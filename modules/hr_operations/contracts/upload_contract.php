<?php
require_once __DIR__ . '/../../../config/bootstrap.php';

/*
|--------------------------------------------------------------------------
| UPLOAD CONTRACT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $employee_id = (int)$_POST['employee_id'];

    $file = $_FILES['contract']['name'];
    $tmp  = $_FILES['contract']['tmp_name'];

    if (!empty($file)) {

        $uploadPath = "../../../uploads/contracts/";

        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $newFileName = time() . "_" . basename($file);

        move_uploaded_file($tmp, $uploadPath . $newFileName);

        $conn->query("
            INSERT INTO hr_employee_documents (
                employee_id,
                document_file,
                document_type
            ) VALUES (
                '$employee_id',
                '$newFileName',
                'Contract'
            )
        ");

        header("Location: contract_list.php?msg=success");
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| EMPLOYEES LIST
|--------------------------------------------------------------------------
*/
$employees = $conn->query("
    SELECT id, full_name, employee_id 
    FROM hr_employees 
    ORDER BY full_name ASC
");

include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<style>
body {
    background: #f4f6f9;
}

.upload-wrapper {
    min-height: 80vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.upload-card {
    width: 100%;
    max-width: 600px;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(0,0,0,0.1);
    border: none;
}

.upload-header {
    background: linear-gradient(135deg, #0d6efd, #20c997);
    color: white;
    padding: 25px;
    text-align: center;
}

.upload-header h4 {
    margin: 0;
    font-weight: 700;
}

.upload-body {
    padding: 30px;
    background: white;
}

.form-control, .form-select {
    border-radius: 10px;
    padding: 10px;
}

.upload-btn {
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    font-weight: bold;
    background: linear-gradient(135deg, #0d6efd, #6610f2);
    border: none;
    color: white;
    transition: 0.3s;
}

.upload-btn:hover {
    transform: scale(1.02);
}

.file-box {
    border: 2px dashed #ced4da;
    padding: 20px;
    text-align: center;
    border-radius: 12px;
    background: #f8f9fa;
}
</style>

<div class="main-content">
<div class="container-fluid">

<div class="upload-wrapper">

    <div class="card upload-card">

        <div class="upload-header">
            <h4>📄 Upload Employee Contract</h4>
            <small>Secure HR Document Management</small>
        </div>

        <div class="upload-body">

            <form method="POST" enctype="multipart/form-data">

                <!-- Employee -->
                <label class="form-label fw-bold">Select Employee</label>
                <select name="employee_id" class="form-select mb-3" required>
                    <option value="">-- Choose Employee --</option>
                    <?php while($e = $employees->fetch_assoc()): ?>
                        <option value="<?= $e['id'] ?>">
                            <?= htmlspecialchars($e['full_name']) ?> (<?= $e['employee_id'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>

                <!-- File Upload -->
                <label class="form-label fw-bold">Upload Contract File</label>

                <div class="file-box mb-4">
                    <input type="file" name="contract" class="form-control" required>
                    <small class="text-muted">PDF, DOC, DOCX supported</small>
                </div>

                <!-- Submit -->
                <button type="submit" class="upload-btn">
                    ⬆ Upload Contract
                </button>

            </form>

        </div>

    </div>

</div>

</div>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>