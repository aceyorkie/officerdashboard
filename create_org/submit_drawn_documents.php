<?php
$host = 'localhost';
$db = 'practice_db';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $role = $_POST['role'];

    $upload_dir = "annotated_docs/request_$request_id/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    if (isset($_FILES['final_pdf'])) {
        $originalPath = $_POST['original_path'] ?? '';
        $originalName = basename($originalPath); // Get just the filename from full path
        $targetFilename = $originalName;
        $target = $upload_dir . $targetFilename;

        if (move_uploaded_file($_FILES['final_pdf']['tmp_name'], $target)) {
            $doc_type_map = [
                'application letter' => 'Application Letter',
                'constitution and by-laws' => 'Constitution and By-laws',
                'list of officers' => 'List of Officers and Members',
                'advisorship letter' => 'Advisorship Letter',
                'annual operational plan' => 'Annual Operational Plan',
                'additional document' => 'Additional Document'
            ];

            $lower_name = strtolower($originalName);
            $matched_doc_type = null;
            foreach ($doc_type_map as $key => $label) {
                if (strpos($lower_name, str_replace(' ', '', $key)) !== false || strpos($lower_name, $key) !== false) {
                    $matched_doc_type = $label;
                    break;
                }
            }

            if ($matched_doc_type) {
                $stmt = $conn->prepare("UPDATE document_files SET file_path = ? WHERE request_id = ? AND doc_type = ?");
                $stmt->bind_param("sis", $target, $request_id, $matched_doc_type);
                $stmt->execute();
                $stmt->close();
            } else {
                error_log("Unknown doc type: $originalName");
            }
        }
    }

    // ✅ Update signature_flow table
    $now = date("Y-m-d H:i:s");
    $stmt = $conn->prepare("UPDATE signature_flow SET signed_at = ?, status = 'signed' WHERE request_id = ? AND role = ?");
    $stmt->bind_param("sis", $now, $request_id, $role);
    $stmt->execute();
    $stmt->close();

    // ➡️ Move to next signer
    $stmt = $conn->prepare("SELECT sequence_order FROM signature_flow WHERE request_id = ? AND role = ?");
    $stmt->bind_param("is", $request_id, $role);
    $stmt->execute();
    $stmt->bind_result($order);
    $stmt->fetch();
    $stmt->close();

    $next = $order + 1;
    $stmt = $conn->prepare("UPDATE signature_flow SET status = 'pending' WHERE request_id = ? AND sequence_order = ?");
    $stmt->bind_param("ii", $request_id, $next);
    $stmt->execute();
    $stmt->close();

    echo "Document signed and updated.";
    exit;
}
?>
