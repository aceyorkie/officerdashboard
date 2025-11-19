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
$sql1 = "SELECT id, event_name, event_location, event_date, event_time, event_course 
         FROM institutional_events 
         WHERE status = 'approved'";
$result1 = $conn->query($sql1);
if ($result1 && $result1->num_rows > 0) {
    while ($row = $result1->fetch_assoc()) {
        $institutional[] = $row;
    }
}

$organizational = [];

if ($officer_org) {
    $stmt2 = $conn->prepare("
        SELECT id, event_name, event_location, event_date, event_time, event_course, organization
        FROM organizational_events 
        WHERE status = 'approved' AND organization = ?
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
  <link rel="stylesheet" href="create_event.css">
</head>
<style>
.approved-events {
  font-family: poppins, sans-serif;
  width: 90%;
  margin: 30px auto;
}

.event-table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 40px;
}

.event-table th, .event-table td {
  font-family: poppins, sans-serif;
  border: 1px solid #ddd;
  padding: 8px;
  text-align: center;
}

.event-table th {
  background-color: maroon;
  color: white;
}


</style>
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
    <h2>Approved Institutional Events</h2>
    <?php if (!empty($institutional)): ?>
      <table class="event-table">
        <tr>
          <th>Event Name</th>
          <th>Location</th>
          <th>Date</th>
          <th>Time</th>
        </tr>
        <?php foreach ($institutional as $event): ?>
          <tr onclick="window.location.href='/officerDashboardCopy/attendance/attendance.php?event_id=<?= urlencode($event['id']) ?>&type=institutional'" style="cursor:pointer;">
            <td><?= htmlspecialchars($event['event_name']) ?></td>
            <td><?= htmlspecialchars($event['event_location']) ?></td>
            <td><?= htmlspecialchars($event['event_date']) ?></td>
            <td><?= htmlspecialchars($event['event_time']) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php else: ?>
      <p>No approved institutional events yet.</p>
    <?php endif; ?>

    <h2>Approved Organizational Events</h2>
    <?php if (!empty($organizational)): ?>
      <table class="event-table">
        <tr>
          <th>Event Name</th>
          <th>Location</th>
          <th>Date</th>
          <th>Time</th>
          <th>Course</th>
        </tr>
        <?php foreach ($organizational as $event): ?>
          <tr onclick="window.location.href='/officerDashboardCopy/attendance/attendance.php?event_id=<?= urlencode($event['id']) ?>&type=organizational'" style="cursor:pointer;">
            <td><?= htmlspecialchars($event['event_name']) ?></td>
            <td><?= htmlspecialchars($event['event_location']) ?></td>
            <td><?= htmlspecialchars($event['event_date']) ?></td>
            <td><?= htmlspecialchars($event['event_time']) ?></td>
            <td><?= htmlspecialchars($event['event_course']) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php else: ?>
      <p>No approved organizational events yet.</p>
    <?php endif; ?>
  </div>

  <script>
    function event_btn() {
      window.location.href = 'event_docs.php';
    }
  </script>
</body>
</html>
