<?php
header("Content-Type: application/json");

$host = "localhost";
$user = "root";
$pass = "";
$db = "orgportal";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

$activityId = intval($data['id']);
$newStatus = $conn->real_escape_string($data['status']);

// Validate status
$allowed = ["pending", "approved", "declined"];
if (!in_array($newStatus, $allowed)) {
    echo json_encode(["success" => false, "message" => "Invalid status"]);
    exit();
}

// Get post_id for refreshing modal after update
$fetch_sql = "SELECT post_id FROM user_activity WHERE id = $activityId";
$post_res = $conn->query($fetch_sql);
$post_row = $post_res->fetch_assoc();
$postId = $post_row['post_id'] ?? 0;

$sql = "UPDATE user_activity SET status='$newStatus' WHERE id=$activityId";

if ($conn->query($sql) === TRUE) {
    echo json_encode([
        "success" => true, 
        "message" => "Status updated to $newStatus",
        "post_id" => $postId
    ]);
} else {
    echo json_encode([
        "success" => false, 
        "message" => "DB error: " . $conn->error
    ]);
}
?>
