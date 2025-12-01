<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db1 = 'orgportal';
$conn = new mysqli($host, $user, $pass, $db1);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

session_start();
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
$sql1 = "SELECT id, event_name, event_location, event_date, event_time, event_course, event_id, status 
         FROM institutional_events";
$result1 = $conn->query($sql1);
if ($result1 && $result1->num_rows > 0) {
    while ($row = $result1->fetch_assoc()) {
        $institutional[] = $row;
    }
}

$organizational = [];

if ($officer_org) {
$stmt2 = $conn->prepare("
    SELECT id, event_name, event_location, event_date, event_time, event_course, organization, event_id, status
    FROM organizational_events 
    WHERE organization = ?
");
    $stmt2->bind_param("s", $officer_org);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    if ($result2 && $result2->num_rows > 0) {
        while ($row = $result2->fetch_assoc()) {
            $organizational[] = $row;
        }
    }
    $stmt2->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Event</title>
  <link rel="stylesheet" href="/officerDashboardCopy/create_event/css/create_event.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
  <nav>
    <div class="nav-left">
      <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="logo">
    </div>
    <div class="nav-center">
      <a href="#home" onclick="home()">Home</a>
      <a href="GMITSmembers.php">Members</a>
      <a href="#about" onclick="about()">About</a>
    </div>
    <div class="nav-right">
      <a href="#profile" onclick="profile()">Profile</a>
    </div>
  </nav>

  <div class="create-container" onclick="event_btn()">
      <button class="create-main">
         <h3>Create event +</h3> 
      </button>
  </div>

  <!-- ✅ Display approved events -->
  <div class="approved-events">
    <h2>Institutional Events</h2>
    <div class="event-grid">
    <?php foreach ($institutional as $event): ?>
      <div class="event-card">
        <h3><?= htmlspecialchars($event['event_name']) ?></h3>

        <div class="event-row">
            <i class="fa-solid fa-location-dot"></i>
            <?= htmlspecialchars($event['event_location']) ?>
        </div>

        <div class="event-row">
            <i class="fa-solid fa-calendar-days"></i>
            <?= htmlspecialchars($event['event_date']) ?>
        </div>

        <div class="event-row">
            <i class="fa-solid fa-clock"></i>
            <?= htmlspecialchars($event['event_time']) ?>
        </div>

        <p class="event-status <?= strtolower($event['status']) ?>"><?= htmlspecialchars($event['status']) ?></p>

          <div class="card-buttons">
              <button onclick="window.location.href='/officerDashboardCopy/attendance/attendance.php?event_id=<?= $event['id'] ?>&type=institutional'">
                  Attendance
              </button>
              <button onclick="window.location.href='event_status.php?event_id=<?= $event['event_id'] ?>&type=institutional'">
                  View Documents
              </button>
          </div>
      </div>
    <?php endforeach; ?>
    </div>

    <h2>Organizational Events</h2>
    <div class="event-grid">
    <?php foreach ($organizational as $event): ?>
        <div class="event-card">
            <h3><?= htmlspecialchars($event['event_name']) ?></h3>

            <div class="event-row">
                <i class="fa-solid fa-location-dot"></i>
                <?= htmlspecialchars($event['event_location']) ?>
            </div>

            <div class="event-row">
                <i class="fa-solid fa-calendar-days"></i>
                <?= htmlspecialchars($event['event_date']) ?>
            </div>

            <div class="event-row">
                <i class="fa-solid fa-clock"></i>
                <?= htmlspecialchars($event['event_time']) ?>
            </div>


            <p class="event-status <?= strtolower($event['status']) ?>"> <?= htmlspecialchars($event['status']) ?></p>


            <div class="card-buttons">
                <button onclick="window.location.href='/officerDashboardCopy/attendance/attendance.php?event_id=<?= $event['event_id'] ?>&type=organizational'">
                    Attendance
                </button>
                <button onclick="window.location.href='event_status.php?event_id=<?= $event['event_id'] ?>&type=organizational'">
                    View Documents
                </button>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
  </div>

  <script>
    function event_btn() {
      window.location.href = 'event_docs.php';
    }
  </script>
</body>
</html>
