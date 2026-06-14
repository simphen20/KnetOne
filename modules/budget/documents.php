<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$id = intval($_GET['id']);

/* UPLOAD */
if(isset($_POST['upload'])) {

    $title = $_POST['title'];
    $file = $_FILES['file']['name'];
    $path = "../../uploads/budget_documents/".$file;

    move_uploaded_file($_FILES['file']['tmp_name'],$path);

    $conn->query("
        INSERT INTO budget_documents (budget_id,title,file_path)
        VALUES ($id,'$title','$file')
    ");
}

$docs = $conn->query("SELECT * FROM budget_documents WHERE budget_id=$id");

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4">

<h3>Budget Documents</h3>

<form method="POST" enctype="multipart/form-data">
<input name="title" placeholder="Document Title" class="form-control mb-2">
<input type="file" name="file" class="form-control mb-2">
<button name="upload" class="btn btn-primary">Upload</button>
</form>

<hr>

<?php while($d=$docs->fetch_assoc()): ?>
<p>
<b><?= $d['title'] ?></b> -
<a href="../../uploads/budget_documents/<?= $d['file_path'] ?>" target="_blank">View</a>
</p>
<?php endwhile; ?>

</div>

<?php include '../../includes/footer.php'; ?>