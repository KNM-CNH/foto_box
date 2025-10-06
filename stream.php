<?php
session_start();
header('Content-Type: application/json');

require_once 'config/database.php';

// We don't require a user to be logged in to view the stream
// but you could add that check here if needed.

$conn = get_db_connection_with_db();

$album_id = isset($_GET['album_id']) ? (int)$_GET['album_id'] : null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12; // Items per page
$offset = ($page - 1) * $limit;

$sql = "SELECT id, filename, original_name, mime_type, user_name, created_at FROM media WHERE reported = FALSE";

$params = [];
$types = '';

if ($album_id) {
    if ($album_id === -1) {
        $sql .= " AND album_id IS NULL";
    } else {
        $sql .= " AND album_id = ?";
        $params[] = $album_id;
        $types .= 'i';
    }
}

$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$types .= 'i';
$params[] = $offset;
$types .= 'i';

$stmt = $conn->prepare($sql);

if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$media_items = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Sanitize output to prevent XSS
        $row['original_name'] = htmlspecialchars($row['original_name']);
        $row['user_name'] = htmlspecialchars($row['user_name']);
        $media_items[] = $row;
    }
}

$stmt->close();
$conn->close();

echo json_encode($media_items);
?>