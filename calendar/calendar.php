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

$user_id = $_SESSION['id_no'] ?? null;
$userType = '';
$user_org = null;

if (!$user_id) {
    die("Not logged in.");
}

$id_no = $_SESSION['id_no'] ?? '';
$stmt = $conn->prepare("
    SELECT name FROM officer WHERE id_no = ?
    UNION
    SELECT name FROM adviser WHERE id_no = ?
    LIMIT 1
");

$stmt->bind_param("ss", $id_no, $id_no);
$stmt->execute();
$result = $stmt->get_result();

$name = null;
if ($row = $result->fetch_assoc()) {
    $name = $row['name'];
}

// Try officer first
$stmt = $conn->prepare("SELECT organization FROM officer WHERE id_no = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($user_org);
if ($stmt->fetch()) {
    $userType = 'officer';
}
$stmt->close();

// If not officer, check adviser
if (empty($user_org)) {
    $stmt = $conn->prepare("SELECT organization FROM adviser WHERE id_no = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $stmt->bind_result($user_org);
    if ($stmt->fetch()) {
        $userType = 'adviser';
    }
    $stmt->close();
}

$homeLink = ($userType === 'adviser') ? '/officerDashboardCopy/adviser.php' : '/officerDashboardCopy/GMITSofficer.php';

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
if (!empty($user_org)) {
    $stmt2 = $conn->prepare("
        SELECT event_name AS title, event_date AS start, event_location AS location, 'Organizational' AS type
        FROM organizational_events
        WHERE status = 'approved' AND organization = ?
    ");
    $stmt2->bind_param("s", $user_org);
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"/>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <link rel="stylesheet" href="calendar.css">
    <link rel="stylesheet" href="/userHomeCopy/UserHome/css/nav.css">
</head>
<body>
    <header class="top-nav">
        <div class="top-nav-left">
            <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="top-logo">
        </div>

        <div class="top-nav-right">
            <div class="profile-info">
                <h3><?php echo htmlspecialchars($id_no); ?></h3>
                <h1><?php echo htmlspecialchars($name); ?></h1>
            </div>
        </div>
    </header>
    <nav>
        <div class="nav-center">
            <a href="<?php echo htmlspecialchars($homeLink); ?>"><i class="fa-solid fa-house"></i><span>Home</span></a>
            <a href="/officerDashboardCopy/GMITSmembers.php"><i class="fa-solid fa-user-group"></i><span>Members</span></a>
            <a href="/orgportal/upload_pdf.php"><i class="fa-solid fa-bullseye"></i><span>AOP</span></a>
            <a href="/officerDashboardCopy/archives/archive.php"><i class="fa-solid fa-archive"></i><span>Archives</span></a>
            <a href="/officerDashboardCopy/calendar/calendar.php"><i class="fa-solid fa-calendar-days"></i><span>Calendar</span></a>
        </div>
    </nav>

    <div class="main-content">
        <div id="calendar"></div>
    </div>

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

</body>
</html>
