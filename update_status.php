<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']); // Parse ID as an integer
    $status = $_POST['status'];

    if ($status === 'approved' || $status === 'rejected') {
        // Use prepared statements to avoid affecting unintended rows
        if ($status === 'approved') {
            $stmt = $conn->prepare("UPDATE user_organizations SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $id);

            if ($stmt->execute()) {
                echo "Status updated successfully!";
            } else {
                echo "Error updating status: " . $conn->error;
            }
            $stmt->close();
        } elseif ($status === 'rejected') {
            $deleteStmt = $conn->prepare("DELETE FROM user_organizations WHERE id = ?");
            $deleteStmt->bind_param("i", $id);

            if ($deleteStmt->execute()) {
                echo "Student rejected and can resubmit!";
            } else {
                echo "Error rejecting student: " . $conn->error;
            }
            $deleteStmt->close();
        }
    } else {
        echo "Invalid status provided.";
    }
}

$conn->close();
?>
