<?php
header('Content-Type: application/json');

// Database connection
$host = 'localhost';
$db = 'practice_db';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Database connection failed.']));
}

// Sanitize input
$request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;
$signatory_id = isset($_GET['signatory_id']) ? $conn->real_escape_string($_GET['signatory_id']) : '';

if ($request_id <= 0 || !$signatory_id) {
    echo json_encode(['error' => 'Invalid request ID.']);
    exit;
}

$checkSql = "SELECT 1 FROM signature_flow WHERE request_id = ? AND role = 'Adviser' AND signatory_id = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("is", $request_id, $signatory_id);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows === 0) {
    // Not assigned to this Program Head
    echo json_encode([]);
    $checkStmt->close();
    $conn->close();
    exit;
}
$checkStmt->close();

// Base path (adjust depending on your project location)
$basePath = 'http://localhost/officerDashboardCopy/create_org/'; // or your domain like https://yoursite.com/

// Prepare query to get matching documents
$stmt = $conn->prepare("SELECT file_name, file_path, doc_type FROM document_files WHERE request_id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

$docs = [];
while ($row = $result->fetch_assoc()) {
    // Clean path and build full URL
    $row['file_path'] = $basePath . $row['file_path'];
    $docs[] = $row;
}

echo json_encode($docs);
$stmt->close();
$conn->close();
?>
