<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = $_GET['id'];
$action = $_GET['action'];

if ($action === 'approve') {
    $conn->query("DELETE FROM user_organizations WHERE user_id = (SELECT id_no FROM leave_requests WHERE id = $id) AND organization_name = (SELECT organization FROM leave_requests WHERE id = $id)");
    $conn->query("UPDATE leave_requests SET status = 'approved' WHERE id = $id");
    echo "Request approved and user removed from organization.";
} elseif ($action === 'reject') {
    $conn->query("UPDATE leave_requests SET status = 'rejected' WHERE id = $id");
    echo "Request rejected.";
}

$conn->close();
?>
