<?php
header('Content-Type: application/json');

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed']));
}

if (isset($_GET['q'])) {
    $q = $conn->real_escape_string($_GET['q']);

    // Query only Adviser positions
    $sql = "SELECT id_no, name FROM adviser WHERE position = 'Adviser' AND name LIKE '%$q%' LIMIT 10";
    $result = $conn->query($sql);

    $advisers = [];
    while ($row = $result->fetch_assoc()) {
        $advisers[] = ['id' => $row['id_no'], 'name' => $row['name']];
    }

    echo json_encode($advisers);
} else {
    echo json_encode([]);
}
?>
