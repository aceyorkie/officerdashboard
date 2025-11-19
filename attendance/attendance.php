<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'orgportal';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

$event_id = $_GET['event_id'] ?? null;
$type = $_GET['type'] ?? null;

$existing_attendance = [];
if ($event_id) {
    $stmt = $conn->prepare("SELECT student_id, student_name, course, time_in, time_out FROM attendance WHERE event_id = ? ORDER BY time_in DESC");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $existing_attendance[] = $row;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>QR Attendance Scanner</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
  <link rel="stylesheet" href="attendance.css">
  <style>
    body {
      font-family: poppins, sans-serif;
      background: #f8f8f8;
      text-align: center;
    }
  </style>
</head>
<body>
    <nav>
        <div class="nav-left">
            <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="logo">
        </div>
        <div class="nav-center">
            <a href="/officerDashboardCopy/GMITSofficer.php">Home</a>
            <a href="/officerDashboardCopy/GMITSmembers.php">Members</a>
            <a href="/officerDashboardCopy/archives/archive.php">Archives</a>
            <a href="/officerDashboardCopy/about/about.php">About</a>
            <a href="/officerDashboardCopy/calendar/calendar.php">Calendar</a>
        </div>
        <div class="nav-right">
            <a href="#profile" onclick="profile()">Profile</a>
        </div>
    </nav>

    <h2>QR Attendance Scanner</h2>
    <p>Event ID: <?= htmlspecialchars($event_id) ?> (<?= htmlspecialchars($type) ?>)</p>

    <div id="reader"></div>

    <h3>Scanned Attendance</h3>
    <table id="attendance-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Course</th>
            <th>Time In</th>
            <th>Time Out</th>
        </tr>
        </thead>
        <tbody>
        <!-- ✅ Display existing attendance from database -->
        <?php if (!empty($existing_attendance)): ?>
            <?php foreach ($existing_attendance as $attendee): ?>
            <tr>
                <td><?= htmlspecialchars($attendee['student_id']) ?></td>
                <td><?= htmlspecialchars($attendee['student_name']) ?></td>
                <td><?= htmlspecialchars($attendee['course']) ?></td>
                <td><?= htmlspecialchars(date("h:i A", strtotime($attendee['time_in']))) ?></td>
                <td>
                    <?php 
                        if ($attendee['time_out'] === 'Pending' || $attendee['time_out'] === null) {
                            echo 'Pending';
                        } else {
                            echo htmlspecialchars(date("h:i A", strtotime($attendee['time_out'])));
                        }
                    ?>
                </td>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="4">No attendees yet</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <script>
        function onScanSuccess(decodedText, decodedResult) {
        console.log(`Code scanned = ${decodedText}`);

        const lines = decodedText.split('\n');
        const id = lines[0]?.replace('ID: ', '').trim();
        const name = lines[1]?.replace('Name: ', '').trim();
        const course = lines[2]?.replace('Course: ', '').trim();

        if (id && name && course) {
            fetch('save_attendance.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `student_id=${encodeURIComponent(id)}&student_name=${encodeURIComponent(name)}&course=${encodeURIComponent(course)}&event_id=<?= $event_id ?>`
        })
        .then(res => res.text())
        .then(response => {
            console.log(response);

            const now = new Date().toLocaleTimeString();

            if (response === 'timein_success') {
                alert(`${name} has timed in.`);
                const row = `<tr><td>${id}</td><td>${name}</td><td>${course}</td><td>${now}</td><td>Pending</td></tr>`;
                document.querySelector('#attendance-table tbody').insertAdjacentHTML('afterbegin', row);

            } else if (response === 'timeout_success') {
                alert(`${name} has timed out.`);
                location.reload();

            } else if (response === 'Already completed attendance') {
                alert(`${name} already completed attendance.`);
            } else {
                alert(response);
            }
        });
        } else {
            alert('Invalid QR format');
        }
        }

        const html5QrCode = new Html5Qrcode("reader");
        Html5Qrcode.getCameras().then(devices => {
        if (devices && devices.length) {
            html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: 250 },
            onScanSuccess
            );
        }
        });
    </script>

</body>
</html>
