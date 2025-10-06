<?php
session_start();
header('Content-Type: application/json');

require_once 'config/database.php';

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// A user should be "logged in" to report content
if (!isset($_SESSION['user_name'])) {
    $response['message'] = 'You must have a name set to report content.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$media_id = isset($data['media_id']) ? (int)$data['media_id'] : 0;
$reason = isset($data['reason']) ? trim($data['reason']) : '';

if (empty($media_id) || empty($reason)) {
    $response['message'] = 'Media ID and reason are required.';
    echo json_encode($response);
    exit();
}

$conn = get_db_connection_with_db();

// Use a transaction to ensure both queries succeed or fail together
$conn->begin_transaction();

try {
    // 1. Mark the media item as reported
    $stmt1 = $conn->prepare("UPDATE media SET reported = TRUE WHERE id = ?");
    $stmt1->bind_param("i", $media_id);
    $stmt1->execute();

    if ($stmt1->affected_rows === 0) {
        throw new Exception('Media not found or already reported.');
    }
    $stmt1->close();

    // 2. Insert the report details into the reports table
    $stmt2 = $conn->prepare("INSERT INTO reports (media_id, reason) VALUES (?, ?)");
    $stmt2->bind_param("is", $media_id, $reason);
    $stmt2->execute();
    $stmt2->close();

    // If both queries were successful, commit the transaction
    $conn->commit();

    $response['success'] = true;
    $response['message'] = 'Media has been reported successfully and will be hidden.';

} catch (Exception $e) {
    // If any query fails, roll back the transaction
    $conn->rollback();
    $response['message'] = 'Failed to report media: ' . $e->getMessage();
}

$conn->close();

echo json_encode($response);
?>