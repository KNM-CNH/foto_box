<?php
session_start();
header('Content-Type: application/json');

require_once 'config/database.php';
require_once 'includes/functions.php';

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// 1. Check for user session
if (!isset($_SESSION['user_name'])) {
    $response['message'] = 'User not logged in. Please set a name first.';
    echo json_encode($response);
    exit();
}

// 2. Check for POST request and files
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['media'])) {
    $response['message'] = 'Invalid request.';
    echo json_encode($response);
    exit();
}

$user_name = $_SESSION['user_name'];

// 3. Define upload parameters
$upload_dir_original = 'uploads/original/';
$upload_dir_thumb = 'uploads/thumb/';
$upload_dir_videos = 'uploads/videos/';

$allowed_image_types = ['image/jpeg', 'image/png', 'image/gif'];
$allowed_video_types = ['video/mp4', 'video/webm'];
$allowed_types = array_merge($allowed_image_types, $allowed_video_types);

$max_image_size = 20 * 1024 * 1024; // 20MB
$max_video_size = 100 * 1024 * 1024; // 100MB

$uploaded_files = [];
$errors = [];

// 4. Process each uploaded file
$files = $_FILES['media'];
$file_count = count($files['name']);

for ($i = 0; $i < $file_count; $i++) {
    $file_name = $files['name'][$i];
    $file_tmp_name = $files['tmp_name'][$i];
    $file_size = $files['size'][$i];
    $file_error = $files['error'][$i];
    $file_type = mime_content_type($file_tmp_name); // More reliable than $files['type']

    // 5. Validation
    if ($file_error !== UPLOAD_ERR_OK) {
        $errors[] = "Error uploading '$file_name': " . upload_error_string($file_error);
        continue;
    }

    if (!in_array($file_type, $allowed_types)) {
        $errors[] = "File type not allowed for '$file_name'.";
        continue;
    }

    $is_image = in_array($file_type, $allowed_image_types);
    if ($is_image && $file_size > $max_image_size) {
        $errors[] = "Image '$file_name' exceeds the 20MB size limit.";
        continue;
    }
    if (!$is_image && $file_size > $max_video_size) {
        $errors[] = "Video '$file_name' exceeds the 100MB size limit.";
        continue;
    }

    // 6. Generate unique filename and set path
    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $new_filename = uniqid('', true) . '.' . $file_extension;

    $upload_dir = $is_image ? $upload_dir_original : $upload_dir_videos;
    $destination = $upload_dir . $new_filename;

    // 7. Move the file
    if (move_uploaded_file($file_tmp_name, $destination)) {
        // 8. Create thumbnail for images
        if ($is_image) {
            create_thumbnail($destination, $upload_dir_thumb . $new_filename, 400);
        }

        // 9. Insert into database
        $conn = get_db_connection_with_db();
        $stmt = $conn->prepare("INSERT INTO media (filename, original_name, file_size, mime_type, user_name) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("ssiss", $new_filename, $file_name, $file_size, $file_type, $user_name);
            if ($stmt->execute()) {
                $uploaded_files[] = [
                    'original_name' => htmlspecialchars($file_name),
                    'new_filename' => $new_filename,
                    'type' => $file_type
                ];
            } else {
                $errors[] = "Database error for '$file_name': " . $stmt->error;
                unlink($destination); // Delete file if DB insert fails
                if ($is_image) unlink($upload_dir_thumb . $new_filename);
            }
            $stmt->close();
        } else {
             $errors[] = "Database prepare error for '$file_name': " . $conn->error;
        }
        $conn->close();
    } else {
        $errors[] = "Failed to move uploaded file '$file_name'.";
    }
}

// 10. Final JSON response
if (!empty($uploaded_files)) {
    $response['success'] = true;
    $response['message'] = count($uploaded_files) . " file(s) uploaded successfully.";
    $response['files'] = $uploaded_files;
    if (!empty($errors)) {
        $response['message'] .= " Some files failed.";
        $response['errors'] = $errors;
    }
} else {
    $response['message'] = "Upload failed.";
    $response['errors'] = $errors;
}

echo json_encode($response);

// Helper function to create thumbnails
function create_thumbnail($source_path, $dest_path, $thumb_width) {
    list($width, $height, $type) = getimagesize($source_path);
    $thumb_height = floor($height * ($thumb_width / $width));
    $thumbnail = imagecreatetruecolor($thumb_width, $thumb_height);

    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($source_path);
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($source_path);
            break;
        default:
            return false;
    }

    imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $thumb_width, $thumb_height, $width, $height);

    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumbnail, $dest_path, 90);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumbnail, $dest_path);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumbnail, $dest_path);
            break;
    }

    imagedestroy($source);
    imagedestroy($thumbnail);
    return true;
}

// Helper for upload error messages
function upload_error_string($error_code) {
    switch ($error_code) {
        case UPLOAD_ERR_INI_SIZE:   return "The uploaded file exceeds the upload_max_filesize directive in php.ini.";
        case UPLOAD_ERR_FORM_SIZE:  return "The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.";
        case UPLOAD_ERR_PARTIAL:    return "The uploaded file was only partially uploaded.";
        case UPLOAD_ERR_NO_FILE:    return "No file was uploaded.";
        case UPLOAD_ERR_NO_TMP_DIR: return "Missing a temporary folder.";
        case UPLOAD_ERR_CANT_WRITE: return "Failed to write file to disk.";
        case UPLOAD_ERR_EXTENSION:  return "A PHP extension stopped the file upload.";
        default:                    return "Unknown upload error.";
    }
}
?>