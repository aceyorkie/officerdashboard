<?php
session_start();
if (!isset($_SESSION['id_no'])) {
    http_response_code(403);
    exit("Unauthorized: Please log in.");
}

$student_id = intval($_SESSION['id_no']);

// Connect to DB
$db = new mysqli('localhost', 'root', '', 'practice_db');
if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// Delete from document_files
$deleteDocs = $db->prepare("DELETE FROM document_files WHERE request_id = ?");
$deleteDocs->bind_param("i", $student_id);
$deleteDocs->execute();
$deleteDocs->close();

// Delete from signature_flow
$deleteFlow = $db->prepare("DELETE FROM signature_flow WHERE request_id = ?");
$deleteFlow->bind_param("i", $student_id);
$deleteFlow->execute();
$deleteFlow->close();

$db->close();

echo "Cleared successfully";
?>
