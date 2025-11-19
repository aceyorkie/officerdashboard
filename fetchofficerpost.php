<?php
session_start();

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$organization = 'GMITS'; 

$sql = "SELECT id, title, content, status FROM posts WHERE organization = '$organization' ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $posts = [];
    while ($row = $result->fetch_assoc()) {
        $posts[] = $row;
    }
    echo json_encode(['success' => true, 'posts' => $posts]);
} else {
    echo json_encode(['success' => false, 'message' => 'No posts found']);
}

$conn->close();
?>
