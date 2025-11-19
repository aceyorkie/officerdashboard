<?php
// view_joiners.php
session_start();

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed.']));
}

if (!isset($_GET['postId'])) {
    echo json_encode(['success' => false, 'message' => 'Post ID is required.']);
    exit();
}

$postId = $conn->real_escape_string($_GET['postId']);

$sql = "SELECT joiners.name, joiners.id_no 
        FROM joiners 
        INNER JOIN posts ON joiners.post_id = posts.id 
        WHERE posts.id = '$postId'";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $joiners = [];
    while ($row = $result->fetch_assoc()) {
        $joiners[] = $row;
    }
    echo json_encode(['success' => true, 'joiners' => $joiners]);
} else {
    echo json_encode(['success' => false, 'message' => 'No joiners found.']);
}

$conn->close();
?>
