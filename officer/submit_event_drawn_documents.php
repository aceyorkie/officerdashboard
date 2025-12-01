<?php
header('Content-Type: application/json');

$host = 'localhost';
$db = 'practice_db';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(['status'=>'error', 'message'=>'DB Connection Failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status'=>'error', 'message'=>'Invalid request method']);
    exit;
}

$request_id = intval($_POST['request_id'] ?? 0);
$event_id   = intval($_POST['event_id'] ?? 0);
$role       = trim($_POST['role'] ?? '');

if ($request_id <= 0 || $event_id <= 0 || $role === '') {
    echo json_encode([
        'status'=>'error', 
        'message'=>"Invalid request (request_id=$request_id, event_id=$event_id, role=$role)"
    ]);
    exit;
}

/* --------------------------
    HANDLE FINAL PDF UPLOAD
---------------------------*/

if (isset($_FILES['final_pdf']) && $_FILES['final_pdf']['error'] === UPLOAD_ERR_OK) {

    $originalPath = $_POST['original_path'] ?? '';
    $originalName = basename($originalPath);
    $dbPath = $originalPath; // do not change folder structure

    // Map file names to doc types
    $doc_type_map = [
        'cover' => 'Cover Letter',
        'proposal' => 'Activity Proposal',
        'financial' => 'Financial Due Diligence',
        'withdrawal' => 'Letter of Withdrawal',
        'documentation' => 'Documentation Report',
        'minutes' => 'Minutes of Meeting'
    ];

    $lower_name = strtolower($originalName);
    $matched_doc_type = null;

    foreach ($doc_type_map as $key => $label) {
        if (strpos($lower_name, $key) !== false) {
            $matched_doc_type = $label;
            break;
        }
    }

    if ($matched_doc_type) {

        $stmt = $conn->prepare("
            UPDATE event_document_files 
            SET file_path = ?
            WHERE request_id = ? AND doc_type = ? AND event_id = ?
        ");

        if (!$stmt) {
            echo json_encode(['status'=>'error','message'=>'Update prepare failed']);
            exit;
        }

        $stmt->bind_param("sisi", $dbPath, $request_id, $matched_doc_type, $event_id);

        if (!$stmt->execute()) {
            echo json_encode(['status'=>'error','message'=>'Failed updating file path: '.$stmt->error]);
            $stmt->close();
            exit;
        }

        $stmt->close();
    }
}

/* --------------------------
    UPDATE SIGNATURE STATUS
---------------------------*/

$now = date("Y-m-d H:i:s");

$stmt = $conn->prepare("
    UPDATE event_signature_flow
    SET signed_at = ?, status='signed'
    WHERE request_id=? AND role=? AND event_id=?
");

if (!$stmt) {
    echo json_encode(['status'=>'error','message'=>'Signature update prepare failed']);
    exit;
}

$stmt->bind_param("sisi", $now, $request_id, $role, $event_id);
$stmt->execute();
$stmt->close();

/* --------------------------
    GET SEQUENCE ORDER
---------------------------*/

$stmt = $conn->prepare("
    SELECT sequence_order 
    FROM event_signature_flow 
    WHERE request_id=? AND role=? AND event_id=?
");

$stmt->bind_param("isi", $request_id, $role, $event_id);
$stmt->execute();
$stmt->bind_result($order);
$stmt->fetch();
$stmt->close();

/* --------------------------
    ACTIVATE NEXT SIGNATORY
---------------------------*/

if ($order > 0) {
    $next = $order + 1;

    $stmt = $conn->prepare("
        UPDATE event_signature_flow
        SET status='pending'
        WHERE request_id=? AND sequence_order=? AND event_id=?
    ");

    $stmt->bind_param("iii", $request_id, $next, $event_id);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(['status'=>'success', 'message'=>'Documents submitted successfully']);
$conn->close();
exit;
?>
