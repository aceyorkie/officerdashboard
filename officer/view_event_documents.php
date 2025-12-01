<?php
header('Content-Type: application/json');
session_start();

/* Officer must be logged in */
if (!isset($_SESSION['id_no'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$student_id = intval($_SESSION['id_no']);

$host = 'localhost';
$db = 'practice_db';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed.']);
    exit;
}

/* Validate inputs */
$request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;
$event_id   = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;

if ($request_id <= 0 || $event_id <= 0) {
    echo json_encode(['error' => 'Invalid request or event ID']);
    exit;
}

/* OFFICER ACCESS CHECK */
$checkSql = "
    SELECT 1 
    FROM event_signature_flow 
    WHERE request_id = ? AND event_id = ?
      AND role = 'President'
      AND signatory_id = ?
    LIMIT 1
";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("iii", $request_id, $event_id, $student_id);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows === 0) {
    echo json_encode([]); 
    $checkStmt->close();
    $conn->close();
    exit;
}
$checkStmt->close();

/* ABSOLUTE URL (REQUIRED FOR PDF.js) */
$basePath = 'http://localhost/officerDashboardCopy/create_event/';

/* Fetch documents */
$stmt = $conn->prepare("
    SELECT file_name, file_path, doc_type 
    FROM event_document_files 
    WHERE request_id = ? AND event_id = ?
");
$stmt->bind_param("ii", $request_id, $event_id);
$stmt->execute();
$result = $stmt->get_result();

$docs = [];
while ($row = $result->fetch_assoc()) {

    /* Convert relative path → absolute URL */
    if (!preg_match('/^https?:\/\//', $row['file_path'])) {
        $row['file_path'] = $basePath . ltrim($row['file_path'], '/');
    }

    $docs[] = $row;
}

echo json_encode($docs);
$stmt->close();
$conn->close();
