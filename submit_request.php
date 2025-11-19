<?php
session_start();

$conn = new mysqli('localhost', 'root', '', 'orgportal');

// Common fields
$organization = $_POST['organization_name'];
$school_year = $_POST['school_year'];

// Check if it's an update (adviser) or insert (officer)
if (isset($_POST['request_id']) && !empty($_POST['request_id'])) {
    // === ADVISER POV: Update ===
    $request_id = intval($_POST['request_id']);
    $adviser_id = $_SESSION['id_no'];
    $adviser_name = $_POST['adviser_name'];

    // Handle signature uploads
    $uploadDir = 'uploads/';
    $officer_signature = null;
    $adviser_signature = null;

    // Get existing signatures to keep them if not replaced
    $stmt = $conn->prepare("SELECT officer_signature, adviser_signature FROM document_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();
    $officer_signature = $existing['officer_signature'];
    $adviser_signature = $existing['adviser_signature'];

    if (isset($_FILES['officer_signature']) && $_FILES['officer_signature']['error'] === UPLOAD_ERR_OK) {
        $officerSigName = time() . '_' . basename($_FILES['officer_signature']['name']);
        move_uploaded_file($_FILES['officer_signature']['tmp_name'], $uploadDir . $officerSigName);
        $officer_signature = $officerSigName;
    }

    if (isset($_FILES['adviser_signature']) && $_FILES['adviser_signature']['error'] === UPLOAD_ERR_OK) {
        $adviserSigName = time() . '_' . basename($_FILES['adviser_signature']['name']);
        move_uploaded_file($_FILES['adviser_signature']['tmp_name'], $uploadDir . $adviserSigName);
        $adviser_signature = $adviserSigName;
    }

    // Perform update
    $sql = "UPDATE document_requests 
            SET adviser_name = ?, organization_name = ?, school_year = ?, 
                officer_signature = ?, adviser_signature = ?, adviser_id = ?
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $adviser_name, $organization, $school_year, $officer_signature, $adviser_signature, $adviser_id, $request_id);
    $stmt->execute();

    } else {
        // === OFFICER POV: Insert ===
        $officer_id = $_SESSION['id_no'];
        $adviser_id = $_POST['adviser_id'];

        $sql = "INSERT INTO document_requests (officer_id, adviser_id, organization_name, school_year)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiss", $officer_id, $adviser_id, $organization, $school_year);
        $stmt->execute();
    }

    if (isset($_POST['request_id']) && !empty($_POST['request_id'])) {
        // Redirect adviser back to request page
        header("Location: /officerDashboardCopy/request.php");
    } else {
        // Redirect officer back to docs page
        header("Location: /officerDashboardCopy/create_org/docs1.php");
    }
    exit();
