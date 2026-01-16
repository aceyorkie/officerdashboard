<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Connection failed']);
    exit;
}

$id_no = $_SESSION['id_no'];

/* -------------------------------------------------------
   GET OFFICER ORGANIZATION
-------------------------------------------------------*/
$stmt = $conn->prepare("SELECT organization FROM officer WHERE id_no = ?");
$stmt->bind_param("s", $id_no);
$stmt->execute();
$stmt->bind_result($organization);
$stmt->fetch();
$stmt->close();

$orgNormalized = trim((string)$organization);
if ($orgNormalized === '' || strtolower($orgNormalized) === 'no organization') {
    // Try fallback: adviser table (may be in same DB; change DB or connection if needed)
    $stmt2 = $conn->prepare("SELECT organization FROM adviser WHERE id_no = ? LIMIT 1");
    if ($stmt2) {
        $stmt2->bind_param("s", $id_no);
        $stmt2->execute();
        $stmt2->bind_result($adviser_org);
        $stmt2->fetch();
        $stmt2->close();

        $adviser_org = trim((string)$adviser_org);
        if ($adviser_org !== '' && strtolower($adviser_org) !== 'no organization') {
            $organization = $adviser_org; // use adviser organization
        } else {
            // still no organization
            echo json_encode(['success' => false, 'message' => 'No organization assigned']);
            exit;
        }
    } else {
        // prepare failed for adviser lookup
        echo json_encode(['success' => false, 'message' => 'Organization lookup failed']);
        exit;
    }
}

/* -------------------------------------------------------
   FETCH POSTS FOR THIS ORGANIZATION
-------------------------------------------------------*/
$stmt = $conn->prepare("
    SELECT 
        id,
        type,
        title,
        content,
        REPLACE(image_path, 'uploads/', '') AS image, 
        status,
        location,
        from_date,
        to_date,
        event_time,
        created_at
    FROM posts 
    WHERE organization = ? 
    ORDER BY created_at DESC
");

$stmt->bind_param("s", $organization);
$stmt->execute();
$result = $stmt->get_result();

$posts = [];
while ($row = $result->fetch_assoc()) {
    $posts[] = $row;
}

$stmt->close();
$conn->close();

/* -------------------------------------------------------
   RETURN JSON
-------------------------------------------------------*/
if (!empty($posts)) {
    echo json_encode(['success' => true, 'posts' => $posts]);
} else {
    echo json_encode(['success' => false, 'message' => 'No posts found']);
}
