<?php
header('Content-Type: application/json');

$conn = new mysqli('localhost', 'root', '', 'practice_db');
if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}

$org_id = isset($_GET['org_id']) ? intval($_GET['org_id']) : 0;
$signatory_id = isset($_GET['signatory_id']) ? intval($_GET['signatory_id']) : 0;

if ($org_id <= 0 || $signatory_id <= 0) {
    echo json_encode([]);
    exit;
}

/* 🔹 Derive request_id from org_id */
$getRequest = $conn->prepare("
    SELECT request_id
    FROM document_files
    WHERE org_id = ?
    ORDER BY request_id DESC
    LIMIT 1
");
$getRequest->bind_param("i", $org_id);
$getRequest->execute();
$getRequest->bind_result($request_id);
$getRequest->fetch();
$getRequest->close();

if (!$request_id) {
    echo json_encode([]);
    $conn->close();
    exit;
}

/* 🔒 Security check: must be part of signature flow */
$checkStmt = $conn->prepare("
    SELECT 1
    FROM signature_flow
    WHERE request_id = ?
      AND signatory_id = ?
    LIMIT 1
");
$checkStmt->bind_param("ii", $request_id, $signatory_id);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows === 0) {
    echo json_encode([]);
    $checkStmt->close();
    $conn->close();
    exit;
}
$checkStmt->close();

/* 📄 Fetch documents */
$basePath = 'http://localhost/officerDashboardCopy/create_org/';

$stmt = $conn->prepare("
    SELECT file_name, file_path, doc_type
    FROM document_files
    WHERE request_id = ?
");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

$docs = [];
while ($row = $result->fetch_assoc()) {
    $row['file_path'] = $basePath . $row['file_path'];
    $docs[] = $row;
}

echo json_encode($docs);

$stmt->close();
$conn->close();
