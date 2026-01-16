<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_GET['user_id'];

$getUser = $conn->query("SELECT username FROM user_organizations WHERE user_id='$user_id' LIMIT 1");
$username = $getUser->fetch_assoc()['username'];

$attendance = $conn->query("
    SELECT DATE(time_in) AS date, COUNT(*) AS count
    FROM attendance
    WHERE student_id = '$user_id'
    GROUP BY DATE(time_in)
    ORDER BY DATE(time_in)
");

$attendance_dates = [];
$attendance_counts = [];

while ($row = $attendance->fetch_assoc()) {
    $attendance_dates[] = $row['date'];
    $attendance_counts[] = (int)$row['count'];
}

$total_attendance = array_sum($attendance_counts);

$activity = $conn->query("
    SELECT DATE(created_at) AS date, COUNT(*) AS count
    FROM user_activity
    WHERE id_no = '$user_id' AND status = 'approved'
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at)
");

$activity_dates = [];
$activity_counts = [];

while ($row = $activity->fetch_assoc()) {
    $activity_dates[] = $row['date'];
    $activity_counts[] = (int)$row['count'];
}

$total_activity = array_sum($activity_counts);

echo json_encode([
    'username' => $username,
    'total_attendance' => $total_attendance,
    'total_activity' => $total_activity,
    'attendance_dates' => $attendance_dates,
    'attendance_counts' => $attendance_counts,
    'activity_dates' => $activity_dates,
    'activity_counts' => $activity_counts
]);