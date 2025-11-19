<?php
$conn = new mysqli("localhost", "root", "", "orgportal");
$term = $_GET['term'] ?? '';

$sql = "SELECT id, name, organization FROM advisers WHERE name LIKE ?";
$stmt = $conn->prepare($sql);
$likeTerm = "%$term%";
$stmt->bind_param("s", $likeTerm);
$stmt->execute();
$result = $stmt->get_result();

$advisers = [];
while ($row = $result->fetch_assoc()) {
    $advisers[] = $row;
}
echo json_encode($advisers);
?>
