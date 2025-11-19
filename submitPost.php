<?php
header('Content-Type: application/json');

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

if (!isset($_POST['type'], $_POST['title'], $_POST['content'], $_POST['organization'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

$type = $_POST['type'];
$title = $_POST['title'];
$content = $_POST['content'];
$organization = $_POST['organization'];
$location = isset($_POST['location']) ? $_POST['location'] : '';
$from = isset($_POST['from']) ? $_POST['from'] : '';
$to = isset($_POST['to']) ? $_POST['to'] : '';
$time = isset($_POST['time']) ? $_POST['time'] : '';
$status = 'pending';

$imagePath = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $imageFileType = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($imageFileType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type.']);
        exit;
    }

    $imageName = uniqid('img_', true) . '.' . $imageFileType;
    $imagePath = $uploadDir . $imageName;

    if (!move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload image.']);
        exit;
    }
}

$stmt = $conn->prepare("INSERT INTO posts 
    (type, title, content, organization, status, image_path, location, from_date, to_date, event_time)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssssssss", $type, $title, $content, $organization, $status, $imagePath, $location, $from, $to, $time);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Post submitted successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save post: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>
