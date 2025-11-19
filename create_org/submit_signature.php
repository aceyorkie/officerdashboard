<?php
$host = 'localhost';
$db = 'practice_db';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required fields
    if (!isset($_POST['request_id'], $_POST['role'], $_POST['signature_image'])) {
        echo "Missing required data.";
        exit;
    }

    $request_id = intval($_POST['request_id']); // Ensure it's an integer
    $role = $_POST['role'];
    $signature_image = $_POST['signature_image'];

    // Save signature image as file
    $folder = 'signatures';
    if (!file_exists($folder)) {
        mkdir($folder, 0777, true);
    }

    $file_path = $folder . '/' . $role . '_request_' . $request_id . '.png';
    $signature_image_clean = str_replace('data:image/png;base64,', '', $signature_image);
    $signature_image_clean = str_replace(' ', '+', $signature_image_clean);

    if (!file_put_contents($file_path, base64_decode($signature_image_clean))) {
        echo "Failed to save signature image.";
        exit;
    }

    $now = date("Y-m-d H:i:s");

    // Update current signer's record
    $stmt = $conn->prepare("UPDATE signature_flow SET signature_image = ?, signed_at = ?, status = 'signed' WHERE request_id = ? AND role = ?");
    if (!$stmt) {
        echo "Prepare failed: " . $conn->error;
        exit;
    }
    $stmt->bind_param("ssis", $signature_image, $now, $request_id, $role);

    if ($stmt->execute()) {
        // Get the current sequence order
        $stmt2 = $conn->prepare("SELECT sequence_order FROM signature_flow WHERE request_id = ? AND role = ?");
        $stmt2->bind_param("is", $request_id, $role);
        $stmt2->execute();
        $stmt2->bind_result($current_order);
        $stmt2->store_result();  // FIX: Prevents "commands out of sync"

        if ($stmt2->fetch()) {
            $next_order = $current_order + 1;

            // Activate the next role in the sequence
            $stmt3 = $conn->prepare("UPDATE signature_flow SET status = 'pending' WHERE request_id = ? AND sequence_order = ?");
            $stmt3->bind_param("ii", $request_id, $next_order);
            $stmt3->execute();
            $stmt3->close();
        }

        $stmt2->close();
        echo "Signature saved successfully. Next signer notified.";
    } else {
        echo "Execution failed: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>
