<?php
header('Content-Type: application/json');

// Database connection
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

    $sql = " SELECT id_no, name, position FROM officer WHERE position = 'President' AND name LIKE '%$q%' LIMIT 10";

    $result = $conn->query($sql);

    if (!$result) {
        http_response_code(500);
        echo json_encode(['error' => 'Database query error']);
        exit;
    }

    $officers = [];
    while ($row = $result->fetch_assoc()) {
        $officers[] = [
            'id' => $row['id_no'],
            'name' => $row['name'],
            'position' => $row['position']
        ];
    }

    echo json_encode($officers);
} else {
    echo json_encode([]);
}
?>
