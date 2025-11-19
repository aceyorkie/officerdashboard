<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'orgportal';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}


$officer_id = $_SESSION['id_no'] ?? null;
$officer_org = null;

if ($officer_id) {
    $stmt = $conn->prepare("SELECT organization FROM officer WHERE id_no = ?");
    $stmt->bind_param("i", $officer_id);
    $stmt->execute();
    $stmt->bind_result($officer_org);
    $stmt->fetch();
    $stmt->close();
}


$institutional = [];
$sql1 = "SELECT event_name AS title, event_date AS start, event_location AS location, 'Institutional' AS type 
         FROM institutional_events 
         WHERE status = 'approved'";
$result1 = $conn->query($sql1);
while ($row = $result1->fetch_assoc()) {
    $row['color'] = '#800000'; 
    $institutional[] = $row;
}

$organizational = [];
if (!empty($officer_org)) {
    $stmt2 = $conn->prepare("
        SELECT event_name AS title, event_date AS start, event_location AS location, 'Organizational' AS type
        FROM organizational_events
        WHERE status = 'approved' AND organization = ?
    ");
    $stmt2->bind_param("s", $officer_org);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    while ($row = $result2->fetch_assoc()) {
        $row['color'] = '#b03060';
        $organizational[] = $row;
    }
    $stmt2->close();
}

$conn->close();

$events = array_merge($institutional, $organizational);

if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode($events);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Event Calendar</title>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
        <link rel="stylesheet" href="calendar.css">
        <style>
            body {
                font-family: 'Poppins', sans-serif;
                background: #f9f9f9;
                margin: 0;
                padding: 20px;
            }
            #calendar {
                max-width: 90%;
                margin: 40px auto;
                background: white;
                padding: 20px;
                border-radius: 15px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.1);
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
        <h1 style="text-align:center;color:maroon;">Event Calendar</h1>
        <div id="calendar"></div>


        <script>
            document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                themeSystem: 'standard',
                events: 'calendar.php?json=1',
                eventClick: function(info) {
                const e = info.event.extendedProps;
                alert(
                    `📌 ${info.event.title}\nType: ${e.type}\nLocation: ${e.location}\nDate: ${info.event.start.toLocaleDateString()}`
                );
                },
                headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,listWeek'
                },
                height: 'auto'
            });

            calendar.render();
            });
        </script>
    
    </body>=
</html>
