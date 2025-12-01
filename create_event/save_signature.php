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

    $checkOfficer = $mysqli->prepare("SELECT id_no FROM officer WHERE id_no = ?");
    $checkOfficer->bind_param("s", $user_id);
    $checkOfficer->execute();
    $officerResult = $checkOfficer->get_result();

    $checkAdviser = $mysqli->prepare("SELECT id_no FROM adviser WHERE id_no = ?");
    $checkAdviser->bind_param("s", $user_id);
    $checkAdviser->execute();
    $adviserResult = $checkAdviser->get_result();

    $checkProgramhead = $mysqli->prepare("SELECT id_no FROM programhead WHERE id_no = ?");
    $checkProgramhead->bind_param("s", $user_id);
    $checkProgramhead->execute();
    $programheadResult = $checkProgramhead->get_result();

    $checkDean = $mysqli->prepare("SELECT id_no FROM dean WHERE id_no = ?");
    $checkDean->bind_param("s", $user_id);
    $checkDean->execute();
    $deanResult = $checkDean->get_result();

    $checkOsa = $mysqli->prepare("SELECT id_no FROM osa WHERE id_no = ?");
    $checkOsa->bind_param("s", $user_id);
    $checkOsa->execute();
    $osaResult = $checkOsa->get_result();

    $checkVp = $mysqli->prepare("SELECT id_no FROM vp WHERE id_no = ?");
    $checkVp->bind_param("s", $user_id);
    $checkVp->execute();
    $vpResult = $checkVp->get_result();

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

    } elseif ($programheadResult->num_rows > 0) {
        $stmt = $mysqli->prepare("UPDATE programhead SET signature = ? WHERE id_no = ?");
        $stmt->bind_param("ss", $signatureData, $user_id);
        $stmt->execute();
        echo "Program Head signature saved!";
        $stmt->close();

    } elseif ($deanResult->num_rows > 0) {
        $stmt = $mysqli->prepare("UPDATE dean SET signature = ? WHERE id_no = ?");
        $stmt->bind_param("ss", $signatureData, $user_id);
        $stmt->execute();
        echo "Dean signature saved!";
        $stmt->close();
    } elseif ($osaResult->num_rows > 0) {
        $stmt = $mysqli->prepare("UPDATE osa SET signature = ? WHERE id_no = ?");
        $stmt->bind_param("ss", $signatureData, $user_id);
        $stmt->execute();
        echo "OSA signature saved!";
        $stmt->close();
    } elseif ($vpResult->num_rows > 0) {
        $stmt = $mysqli->prepare("UPDATE vp SET signature = ? WHERE id_no = ?");
        $stmt->bind_param("ss", $signatureData, $user_id);
        $stmt->execute();
        echo "VP signature saved!";
        $stmt->close();
    } else {
        echo "User role not found in officer or adviser table.";
    }

} else {
    echo "No signature data received.";
}
?>
