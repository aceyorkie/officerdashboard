<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$host = 'localhost';
$user = 'if0_37944662';
$password = '';
$dbname = 'if0_37944662_orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$postId = $conn->real_escape_string($data['postId']);

$sql = "DELETE FROM posts WHERE id = '$postId'";
if ($conn->query($sql) === TRUE) {
    echo json_encode(['success' => true, 'message' => 'Post deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete post']);
}

$conn->close();
?>
