<?php
header("Content-Type: application/json");

$host = "localhost";
$user = "root";
$pass = "";
$db = "orgportal";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["success" => false]);
    exit();
}

$post_id = intval($_GET['post_id']);

// Get joiners with pending status
$sql = "SELECT id, name, year,course, status 
        FROM user_activity
        WHERE post_id = $post_id";

$result = $conn->query($sql);

$joiners = [];

while ($row = $result->fetch_assoc()) {
    $joiners[] = $row;
}

echo json_encode([
    "success" => true,
    "joiners" => $joiners
]);

$conn->close();
?>
