<?php
// modules/assets/upload_photo.php - Integrated Logic for Asset Photo Management
require_once '../../includes/auth.php';
require_once '../../config/db.php';

/**
 * GOAL: 
 * 1. Process physical file upload.
 * 2. Delete old image to save server storage.
 * 3. Update database image_path.
 */

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['asset_photo'])) {
    $asset_id = (int)$_POST['asset_id']; // Cast to int for safety
    $file = $_FILES['asset_photo'];

    // 1. Setup Upload Directory
    $upload_dir = "../../uploads/assets/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0775, true);
    }

    // 2. Validate File (Security & Constraints)
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file_ext, $allowed_extensions)) {
        die("Error: Invalid file type. Only JPG, PNG, and WebP are allowed.");
    }

    if ($file['size'] > $max_size) {
        die("Error: File exceeds the 5MB limit.");
    }

    // 3. Generate Unique Filename (Prevents browser caching issues)
    $new_filename = "asset_" . $asset_id . "_" . time() . "." . $file_ext;
    $target_path = $upload_dir . $new_filename;

    // 4. Process Upload
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        
        // --- START OF FIX: CLEANUP OLD PHOTO ---
        // We use a prepared statement to check current image_path safely
        $check_stmt = $conn->prepare("SELECT image_path FROM assets WHERE id = ?");
        $check_stmt->bind_param("i", $asset_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            $old_image = $row['image_path'];
            // If an old image exists and is a real file, delete it
            if (!empty($old_image) && file_exists($upload_dir . $old_image)) {
                unlink($upload_dir . $old_image);
            }
        }
        $check_stmt->close();
        // --- END OF FIX ---

        // 5. Update Database with new filename
        $update_stmt = $conn->prepare("UPDATE assets SET image_path = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_filename, $asset_id);
        
        if ($update_stmt->execute()) {
            // Redirect back to the view page with success parameter
            header("Location: view_asset.php?id=" . $asset_id . "&upload=success");
            exit;
        } else {
            // If DB update fails, delete the file we just uploaded to stay clean
            unlink($target_path);
            die("Database Error: " . $conn->error);
        }
        $update_stmt->close();

    } else {
        die("Error: Failed to move file to $upload_dir. Check folder permissions (775).");
    }
} else {
    // If accessed directly without a POST, go back to registry
    header("Location: asset_list.php");
    exit;
}