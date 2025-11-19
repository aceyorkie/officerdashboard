<?php
session_start();
if (!isset($_SESSION['id_no'])) {
    echo "Not logged in.";
    exit;
}

$user_id = $_SESSION['id_no'];
$mysqli = new mysqli('localhost', 'root', '', 'orgportal');

if ($mysqli->connect_error) {
    die("DB Error: " . $mysqli->connect_error);
}

if (!empty($_POST['signature'])) {
    $signatureData = $_POST['signature'];

    // 1. Check if user is an officer
    $checkOfficer = $mysqli->prepare("SELECT id_no FROM officer WHERE id_no = ?");
    $checkOfficer->bind_param("s", $user_id);
    $checkOfficer->execute();
    $officerResult = $checkOfficer->get_result();

    // 2. Check if user is an adviser
    $checkAdviser = $mysqli->prepare("SELECT id_no FROM adviser WHERE id_no = ?");
    $checkAdviser->bind_param("s", $user_id);
    $checkAdviser->execute();
    $adviserResult = $checkAdviser->get_result();

    if ($officerResult->num_rows > 0) {
        // Save to officer table
        $stmt = $mysqli->prepare("UPDATE officer SET signature = ? WHERE id_no = ?");
        $stmt->bind_param("ss", $signatureData, $user_id);
        $stmt->execute();
        echo "Officer signature saved!";
        $stmt->close();

    } elseif ($adviserResult->num_rows > 0) {
        // Save to adviser table
        $stmt = $mysqli->prepare("UPDATE adviser SET signature = ? WHERE id_no = ?");
        $stmt->bind_param("ss", $signatureData, $user_id);
        $stmt->execute();
        echo "Adviser signature saved!";
        $stmt->close();

    } else {
        echo "User role not found in officer or adviser table.";
    }

} else {
    echo "No signature data received.";
}
?>
