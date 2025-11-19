<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'orgportal';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

$student_id = $_POST['student_id'] ?? '';
$student_name = $_POST['student_name'] ?? '';
$course = $_POST['course'] ?? '';
$event_id = $_POST['event_id'] ?? '';

if ($student_id && $student_name && $course && $event_id) {

    // Check if the student already has a record for this event
    $check = $conn->prepare("SELECT id, time_out FROM attendance WHERE student_id = ? AND event_id = ? LIMIT 1");
    $check->bind_param("si", $student_id, $event_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Case 1: Already has a record but time_out is still 'Pending'
        if ($row['time_out'] == 'Pending' || $row['time_out'] == null) {
            $update = $conn->prepare("UPDATE attendance SET time_out = NOW() WHERE id = ?");
            $update->bind_param("i", $row['id']);
            if ($update->execute()) {
                echo "timeout_success"; // For JS handling
            } else {
                echo "Database error (update)";
            }
            $update->close();
        } else {
            // Already timed out
            echo "Already completed attendance";
        }

    } else {
        // Case 2: No record → insert new row (time in)
        $stmt = $conn->prepare("
            INSERT INTO attendance (student_id, student_name, course, event_id, time_in, time_out)
            VALUES (?, ?, ?, ?, NOW(), 'Pending')
        ");
        $stmt->bind_param("sssi", $student_id, $student_name, $course, $event_id);

        if ($stmt->execute()) {
            echo "timein_success";
        } else {
            echo "Database error (insert)";
        }

        $stmt->close();
    }

    $check->close();

} else {
    echo "Missing data";
}

$conn->close();
?>
