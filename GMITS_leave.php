<?php
session_start();

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id_no = $_SESSION['id_no'];
$stmt = $conn->prepare("SELECT name FROM officer WHERE id_no = ?");
$stmt->bind_param("s", $id_no);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$name = $row['name'];

// Make sure organization is available in session
if (!isset($_SESSION['organization'])) {
    die("Organization not found in session.");
}

$organization_name = $_SESSION['organization']; 

// Fetch pending leave requests for logged-in officer's organization
$query = "SELECT * FROM leave_requests WHERE status = 'pending' AND organization = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $organization_name);
$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Leave Requests</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Montserrat:wght@400;600&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/leave.css">
    <link rel="stylesheet" href="/userHomeCopy/UserHome/css/nav.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
        <h1>Leave Requests</h1>
        
        <?php if ($requests->num_rows > 0): ?>
            <?php while ($row = $requests->fetch_assoc()): ?>
                <div class="request">
                    <p><strong>Name:</strong> <?= htmlspecialchars($row['name']) ?></p>
                    <p><strong>Reason:</strong> <?= htmlspecialchars($row['reason']) ?></p>
                    <button onclick="approveRequest(<?= $row['id'] ?>)">Approve</button>
                    <button onclick="rejectRequest(<?= $row['id'] ?>)">Reject</button>
                </div>
                <hr>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="no-requests">No pending leave requests for your organization.</p>
        <?php endif; ?>

    </div>
    
<script>
function approveRequest(id) {
    fetch(`process_request.php?id=${id}&action=approve`)
        .then(res => res.text())
        .then(data => { alert(data); location.reload(); });
}

function rejectRequest(id) {
    fetch(`process_request.php?id=${id}&action=reject`)
        .then(res => res.text())
        .then(data => { alert(data); location.reload(); });
}
</script>

</body>
</html>

<?php
$conn->close();
?>
