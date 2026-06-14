<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$docs = $conn->query("SELECT * FROM budget_documents ORDER BY id DESC");
?>

<div class="main-content p-4">

<h3>📎 Budget Documents</h3>

<!-- UPLOAD FORM -->
<div class="card p-3 mb-4">
    <form action="upload_handler.php" method="POST" enctype="multipart/form-data">

        <div class="row">

            <div class="col-md-4">
                <input type="text" name="title" class="form-control" placeholder="Document Title" required>
            </div>

            <div class="col-md-5">
                <input type="file" name="document" class="form-control" required>
            </div>

            <div class="col-md-3">
                <button class="btn btn-primary w-100" type="submit">
                    Upload Document
                </button>
            </div>

        </div>

    </form>
</div>

<!-- DOCUMENT LIST -->
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Title</th>
            <th>File</th>
        </tr>
    </thead>

    <tbody>
        <?php while($d = $docs->fetch_assoc()): ?>
        <tr>
            <td><?= $d['title'] ?></td>
            <td>
                <a href="../../uploads/hr_documents/<?= $d['file_name'] ?>" target="_blank">
                    View
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</div>

<?php include '../../includes/footer.php'; ?>