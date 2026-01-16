<?php
header('Content-Type: application/json');

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}

$q = $_GET['q'] ?? '';

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

// Use prepared statements (safer)
$search = "%{$q}%";

$stmt = $conn->prepare("
    SELECT id_no, name 
    FROM adviser 
    WHERE name LIKE ?
    ORDER BY name
    LIMIT 10
");

$stmt->bind_param("s", $search);
$stmt->execute();
$result = $stmt->get_result();

$advisers = [];
while ($row = $result->fetch_assoc()) {
    $advisers[] = [
        'id'   => $row['id_no'],
        'name' => $row['name']
    ];
}

echo json_encode($advisers);
