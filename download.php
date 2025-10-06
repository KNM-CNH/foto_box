<?php
session_start();
require_once 'config/database.php';

// Check if media ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    http_response_code(400);
    die('Error: Media ID is missing.');
}

$media_id = (int)$_GET['id'];

$conn = get_db_connection_with_db();
$stmt = $conn->prepare("SELECT filename, original_name, mime_type, reported FROM media WHERE id = ?");
$stmt->bind_param("i", $media_id);
$stmt->execute();
$result = $stmt->get_result();
$media = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Check if media exists and is not reported
if (!$media || $media['reported']) {
    http_response_code(404);
    die('Error: Media not found or access denied.');
}

// Determine the file path
$is_image = strpos($media['mime_type'], 'image/') === 0;
$upload_dir = $is_image ? 'uploads/original/' : 'uploads/videos/';
$file_path = $upload_dir . $media['filename'];

if (!file_exists($file_path)) {
    http_response_code(404);
    die('Error: File does not exist on the server.');
}

// Set headers to trigger download
header('Content-Description: File Transfer');
header('Content-Type: ' . $media['mime_type']);
header('Content-Disposition: attachment; filename="' . basename($media['original_name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file_path));

// Clear output buffer
flush();

// Read the file and send it to the browser
readfile($file_path);
exit();
?>