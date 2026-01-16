<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = intval($_GET['id']); // leave request ID
$action = $_GET['action'];

if ($action === 'approve') {

    // STEP 1: GET MEMBER INFO FROM leave_requests
    $query = $conn->prepare("
        SELECT lr.id_no AS user_id, u.username, u.user_year, lr.organization
        FROM leave_requests lr
        LEFT JOIN user_organizations u 
        ON lr.id_no = u.user_id AND lr.organization = u.organization_name
        WHERE lr.id = ?
    ");
    $query->bind_param("i", $id);
    $query->execute();
    $result = $query->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        $userId = $user['user_id'];
        $username = $user['username'] ?: 'Unknown';
        $year = $user['user_year'] ?: 'Unknown';
        $org = $user['organization'];

        // STEP 2: INSERT INTO left_members
        $insertLeft = $conn->prepare("
            INSERT INTO left_members (user_id, username, user_year, organization_name)
            VALUES (?, ?, ?, ?)
        ");
        $insertLeft->bind_param("ssss", $userId, $username, $year, $org);
        $insertLeft->execute();

        // STEP 3: DELETE FROM user_organizations
        $delete = $conn->prepare("
            DELETE FROM user_organizations 
            WHERE user_id = ? AND organization_name = ?
        ");
        $delete->bind_param("ss", $userId, $org);
        $delete->execute();
    }

    // STEP 4: UPDATE REQUEST STATUS
    $updateReq = $conn->prepare("UPDATE leave_requests SET status = 'approved' WHERE id = ?");
    $updateReq->bind_param("i", $id);
    $updateReq->execute();

    echo "Request approved. User moved to left_members.";
}

elseif ($action === 'reject') {

    $updateReq = $conn->prepare("UPDATE leave_requests SET status = 'rejected' WHERE id = ?");
    $updateReq->bind_param("i", $id);
    $updateReq->execute();

    echo "Request rejected.";
}

$conn->close();
?>
