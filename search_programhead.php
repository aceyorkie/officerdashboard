<?php
header('Content-Type: application/json');

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Connection failed']);
    exit;
}

if (isset($_GET['q'])) {
    $q = $conn->real_escape_string($_GET['q']);

    $sql = "SELECT id_no, name FROM programhead WHERE name LIKE '%$q%' LIMIT 10";
    $result = $conn->query($sql);

    if (!$result) {
        http_response_code(500);
        echo json_encode(['error' => 'Database query error']);
        exit;
    }

    $programheads = [];
    while ($row = $result->fetch_assoc()) {
        $programheads[] = ['id' => $row['id_no'], 'name' => $row['name']];
    }

    echo json_encode($programheads);
} else {
    echo json_encode([]);
}
?>
