<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    header("Location: login.php");
    exit();
}

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'orgportal';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id_no = $_SESSION['id_no'];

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

$userType = '';
$organization = '';

$orgQuery = $conn->prepare("SELECT organization FROM officer WHERE id_no = ?");
$orgQuery->bind_param("s", $id_no);
$orgQuery->execute();
$orgQuery->bind_result($organization);
if ($orgQuery->fetch()) {
    $userType = 'officer';
}
$orgQuery->close();

if (empty($organization)) {
    $orgQuery = $conn->prepare("SELECT organization FROM adviser WHERE id_no = ?");
    $orgQuery->bind_param("s", $id_no);
    $orgQuery->execute();
    $orgQuery->bind_result($organization);
    if ($orgQuery->fetch()) {
        $userType = 'adviser';
    }
    $orgQuery->close();
}

if (empty($organization)) {
    die("Error: Organization not found for this user.");
}

$orgDetails = null;

$stmt = $conn->prepare("SELECT org_name, org_description, org_logo, org_course, org_code 
                        FROM dtp_organization 
                        WHERE org_status = 'approved' AND org_code = ?");
$stmt->bind_param("s", $organization);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $orgDetails = $result->fetch_assoc();
}

$stmt->close();

$homeLink = ($userType === 'adviser') ? '/officerDashboardCopy/adviser.php' : '/officerDashboardCopy/GMITSofficer.php';

$organization = $_SESSION['organization']; // or however you store org name

$activeTotal = 0;
$q = $conn->prepare("SELECT COUNT(*) FROM user_organizations WHERE status='approved' AND organization_name=?");
$q->bind_param("s", $organization);
$q->execute();
$q->bind_result($activeTotal);
$q->fetch();
$q->close();

// Active members by year
$firstYear = $secondYear = $thirdYear = $fourthYear = 0;

$q = $conn->prepare("SELECT user_year, COUNT(*) 
                     FROM user_organizations 
                     WHERE status='approved' AND organization_name=? 
                     GROUP BY user_year");
$q->bind_param("s", $organization);
$q->execute();
$result = $q->get_result();

while ($row = $result->fetch_assoc()) {
    switch ($row['user_year']) {
        case "1ST": $firstYear = $row['COUNT(*)']; break;
        case "2ND": $secondYear = $row['COUNT(*)']; break;
        case "3RD": $thirdYear = $row['COUNT(*)']; break;
        case "4TH": $fourthYear = $row['COUNT(*)']; break;
    }
}
$q->close();

$leftTotal = 0;
$q = $conn->prepare("SELECT COUNT(*) FROM left_members WHERE organization_name=?");
$q->bind_param("s", $organization);
$q->execute();
$q->bind_result($leftTotal);
$q->fetch();
$q->close();

// LEFT members by year
$leftFirst = $leftSecond = $leftThird = $leftFourth = 0;

$q = $conn->prepare("SELECT user_year, COUNT(*) 
                     FROM left_members 
                     WHERE organization_name=? 
                     GROUP BY user_year");
$q->bind_param("s", $organization);
$q->execute();
$result = $q->get_result();

while ($row = $result->fetch_assoc()) {
    switch ($row['user_year']) {
        case "1ST": $leftFirst = $row['COUNT(*)']; break;
        case "2ND": $leftSecond = $row['COUNT(*)']; break;
        case "3RD": $leftThird = $row['COUNT(*)']; break;
        case "4TH": $leftFourth = $row['COUNT(*)']; break;
    }
}
$q->close();

$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

$months = [
    "January" => 0, "February" => 0, "March" => 0, "April" => 0,
    "May" => 0, "June" => 0, "July" => 0, "August" => 0,
    "September" => 0, "October" => 0, "November" => 0, "December" => 0
];

$eventQuery = "
    SELECT DATE_FORMAT(event_date, '%M') AS month_name, COUNT(*) AS total_events
    FROM organizational_events
    WHERE organization = ?
    AND YEAR(event_date) = ?
    AND status = 'approved'
    GROUP BY MONTH(event_date)
    ORDER BY MONTH(event_date)
";

$stmt = $conn->prepare($eventQuery);
$stmt->bind_param("si", $organization, $selectedYear);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $months[$row['month_name']] = intval($row['total_events']);
}

$eventMonths = array_keys($months);
$eventCounts = array_values($months);

?>
</html><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organization Status</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/org-status.css">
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

        <?php if ($orgDetails): ?>
        <div class="org-card">
            
            <div class="org-card-left">
                <img src="../userHomeCopy/UserHome/<?php echo $orgDetails['org_logo']; ?>" alt="Organization Logo">

            </div>

            <div class="org-card-right">
                <h2><?php echo $orgDetails['org_name']; ?></h2>
                <p class="org-description"><?php echo $orgDetails['org_description']; ?></p>

                <div class="org-meta">
                    <span><strong>Abbreviation:</strong> <?php echo $orgDetails['org_code']; ?></span>
                    <span><strong>Course:</strong> <?php echo $orgDetails['org_course']; ?></span>
                </div>
            </div>

        </div>
        <?php endif; ?>

        <div class="stats-grid">

            <div class="stat-box">
                <p>Total Active Members</p>
                <h2><?php echo $activeTotal; ?></h2>
            </div>

            <div class="stat-box">
                <p>Total Members Who Left</p>
                <h2><?php echo $leftTotal; ?></h2>
            </div>

            <div class="stat-box">
                <p>Total Events Created This Year (<?php echo $selectedYear; ?>)</p>
                <h2><?php echo array_sum($eventCounts); ?></h2>
            </div>
        </div>

        <div class="chart-wrapper">
            <div class="chart-box">
                <h3>Organization Activity Trend (Events per Month)</h3>

                <form method="GET" class="year-form">
                    <label>Select Year:</label>
                    <select name="year" onchange="this.form.submit()">
                        <?php
                        for ($y = date("Y"); $y >= date("Y") - 5; $y--) {
                            $selected = ($selectedYear == $y) ? "selected" : "";
                            echo "<option value='$y' $selected>$y</option>";
                        }
                        ?>
                    </select>
                </form>

                <canvas id="eventsTrendChart"></canvas>
            </div>
        </div>

    </div>

    <script>
        function home() {
            let userType = "<?php echo $userType; ?>";

            if (userType === "adviser") {
                window.location.href = "/officerDashboardCopy/adviser.php";
            } else {
                window.location.href = "/officerDashboardCopy/GMITSofficer.php";
            }
        }

        const months = <?php echo json_encode($eventMonths); ?>;
        const eventCounts = <?php echo json_encode($eventCounts); ?>;

        new Chart(document.getElementById("eventsTrendChart"), {
            type: "line",
            data: {
                labels: months,
                datasets: [{
                    label: "Events Created",
                    data: eventCounts,
                    borderColor: "maroon",
                    backgroundColor: "rgba(150,0,0,0.3)",
                    borderWidth: 3,
                    pointRadius: 5,
                    pointBackgroundColor: "maroon",
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    </script>


</body>
</html>
