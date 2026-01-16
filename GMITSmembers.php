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

$homeLink = ($userType === 'adviser') ? '/officerDashboardCopy/adviser.php' : '/officerDashboardCopy/GMITSofficer.php';

$deptTotalQuery = "
    SELECT COUNT(*) 
    FROM student 
    WHERE department = ?
";

$deptYearQuery = "
    SELECT year, COUNT(*) AS year_count
    FROM student
    WHERE department = ?
    GROUP BY year
";

$deptTotalStmt = $conn->prepare($deptTotalQuery);
$deptTotalStmt->bind_param("s", $organization);
$deptTotalStmt->execute();
$deptTotalStmt->bind_result($deptTotalStudents);
$deptTotalStmt->fetch();
$deptTotalStmt->close();

$deptYearStmt = $conn->prepare($deptYearQuery);
$deptYearStmt->bind_param("s", $organization);
$deptYearStmt->execute();
$deptYearResult = $deptYearStmt->get_result();

$deptFirstYear = $deptSecondYear = $deptThirdYear = $deptFourthYear = 0;

while ($row = $deptYearResult->fetch_assoc()) {
    switch (strtoupper($row['year'])) {
        case '1ST':
        case '1ST YEAR':
            $deptFirstYear = $row['year_count'];
            break;

        case '2ND':
        case '2ND YEAR':
            $deptSecondYear = $row['year_count'];
            break;

        case '3RD':
        case '3RD YEAR':
            $deptThirdYear = $row['year_count'];
            break;

        case '4TH':
        case '4TH YEAR':
            $deptFourthYear = $row['year_count'];
            break;
    }
}

$deptYearStmt->close();

$totalMembersQuery = "SELECT COUNT(*) AS total_members FROM user_organizations WHERE status = 'approved' AND organization_name = ?";
$yearQuery = "SELECT user_year, COUNT(*) AS year_count FROM user_organizations WHERE status = 'approved' AND organization_name = ? GROUP BY user_year";
$pendingQuery = "SELECT id, user_id, username, user_year, joined_at FROM user_organizations WHERE status = 'pending' AND organization_name = ?";
$approvedQuery = "SELECT id, user_id, username, user_year, joined_at FROM user_organizations WHERE status = 'approved' AND organization_name = ?";

$totalStmt = $conn->prepare($totalMembersQuery);
$totalStmt->bind_param("s", $organization);
$totalStmt->execute();
$totalStmt->bind_result($totalMembers);
$totalStmt->fetch();
$totalStmt->close();

$yearStmt = $conn->prepare($yearQuery);
$yearStmt->bind_param("s", $organization);
$yearStmt->execute();
$yearResult = $yearStmt->get_result();

$firstYear = $secondYear = $thirdYear = $fourthYear = 0;

while ($row = $yearResult->fetch_assoc()) {
    switch ($row['user_year']) {
        case '1ST': $firstYear = $row['year_count']; break;
        case '2ND': $secondYear = $row['year_count']; break;
        case '3RD': $thirdYear = $row['year_count']; break;
        case '4TH': $fourthYear = $row['year_count']; break;
    }
}
$yearStmt->close();

$firstYear  += $deptFirstYear;
$secondYear += $deptSecondYear;
$thirdYear  += $deptThirdYear;
$fourthYear += $deptFourthYear;

$totalMembers += $deptTotalStudents;

$pendingStmt = $conn->prepare($pendingQuery);
$pendingStmt->bind_param("s", $organization);
$pendingStmt->execute();
$pendingResult = $pendingStmt->get_result();

$recordsPerPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $recordsPerPage;

$countQuery = $conn->prepare("SELECT COUNT(*) AS total FROM user_organizations WHERE status='approved' AND organization_name=?");
$countQuery->bind_param("s", $organization);
$countQuery->execute();
$countQuery->bind_result($totalApproved);
$countQuery->fetch();
$countQuery->close();

$totalPages = ceil($totalApproved / $recordsPerPage);

$approvedQuery = "
    (
        SELECT 
            id,
            user_id,
            username,
            user_year,
            joined_at
        FROM user_organizations
        WHERE status = 'approved'
          AND organization_name = ?
    )
    UNION ALL
    (
        SELECT
            student.id,
            student.id_no AS user_id,
            student.name AS username,
            student.year AS user_year,
            student.created_at AS joined_at
        FROM student
        WHERE student.department = ?
          AND student.id_no NOT IN (
              SELECT user_id 
              FROM user_organizations 
              WHERE organization_name = ?
          )
    )
    LIMIT $offset, $recordsPerPage
";


$approvedStmt = $conn->prepare($approvedQuery);
$approvedStmt->bind_param("sss", $organization, $organization, $organization);
$approvedStmt->execute();
$approvedResult = $approvedStmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/memberstyle.css">
    <link rel="stylesheet" href="/userHomeCopy/UserHome/css/nav.css">
</head>
<body>
    <header class="top-nav">
        <div class="top-nav-left">
            <img src="greetings/umdc-logo.png" alt="Logo" class="top-logo">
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

        <!-- <h1 class="orgname">Organization Members</h1>
        <h3 class="text">Effectively manage members while tracking their progress and activities.</h3> -->

        <div class="year-stats-grid">
            <div class="year-card">
                <p>1st Year</p>
                <h2><?php echo $firstYear; ?></h2>
                <span>Total number of 1st Year</span>
            </div>

            <div class="year-card">
                <p>2nd Year</p>
                <h2><?php echo $secondYear; ?></h2>
                <span>Total number of 2nd Year</span>
            </div>

            <div class="year-card">
                <p>3rd Year</p>
                <h2><?php echo $thirdYear; ?></h2>
                <span>Total number of 3rd Year</span>
            </div>

            <div class="year-card">
                <p>4th Year</p>
                <h2><?php echo $fourthYear; ?></h2>
                <span>Total number of 4th Year</span>
            </div>

            <div class="year-card">
                <p>Total</p>
                <h2><?php echo $totalMembers; ?></h2>
                <span>Total number of members</span>
            </div>

            <a href="GMITS_leave.php" class="year-card request-card">
                <p>Requests</p>
            </a>

        </div>

        <h3 class="approve">Pending Join Request</h3>
        <div id="membersContainer">
            <?php if ($pendingResult->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Year</th>
                            <th>Joined At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $pendingResult->fetch_assoc()): ?>
                            <tr data-id="<?php echo $row['id']; ?>">
                                <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['user_year']); ?></td>
                                <td><?php echo htmlspecialchars($row['joined_at']); ?></td> 
                                <td>
                                    <button onclick="updateStatus(<?php echo $row['id']; ?>, 'approved')">Approve</button>
                                    <button onclick="updateStatus(<?php echo $row['id']; ?>, 'rejected')">Reject</button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text_secondary">No pending requests.</p>
            <?php endif; ?>
        </div>
        
        <h3 class="approve">Approved Members</h3>
        <div id="membersContainer">
        <?php if ($approvedResult->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Year</th>
                        <th>Joined At</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $approvedResult->fetch_assoc()): ?>
                        <?php
                        // GET attendance count
                        $attStmt = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ?");
                        $attStmt->bind_param("s", $row['user_id']);
                        $attStmt->execute();
                        $attStmt->bind_result($attendanceCount);
                        $attStmt->fetch();
                        $attStmt->close();

                        // GET activity count
                        $actStmt = $conn->prepare("SELECT COUNT(*) FROM user_activity WHERE id_no = ?");
                        $actStmt->bind_param("s", $row['user_id']);
                        $actStmt->execute();
                        $actStmt->bind_result($activityCount);
                        $actStmt->fetch();
                        $actStmt->close();

                        // Compute participation
                        $totalParticipation = $attendanceCount + $activityCount;

                        // Determine status
                        if ($totalParticipation >= 10) {
                            $status = "Active";
                        } elseif ($totalParticipation >= 3) {
                            $status = "Occasional";
                        } else {
                            $status = "Inactive";
                        }
                        ?>
                        <tr class="member-row" data-user_id="<?php echo $row['user_id']; ?>">
                            <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['user_year']); ?></td>
                            <td><?php echo htmlspecialchars($row['joined_at']); ?></td> 
                            <td>
                                <span class="status-badge 
                                    <?php 
                                        echo ($status === 'Active') ? 'status-active' : 
                                            (($status === 'Occasional') ? 'status-occasional' : 'status-inactive');
                                    ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p class="text_secondary">No approved members yet.</p>
            <?php endif; ?> 

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>">&laquo; Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" 
                        class="<?php echo ($i == $page) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="memberModal" class="modal">
            <div class="modal-content">

                <div class="modal-header">
                    <h2>Member Status</h2>
                    <span class="close">&times;</span>
                </div>

                <div class="modal-grid">

                    <div class="modal-info">
                        <p><strong>Name:</strong> <span id="nameValue"></span></p>
                        <p><strong>Total Attendance:</strong> <span id="attendanceValue"></span></p>
                        <p><strong>Total Activity Logs:</strong> <span id="activityValue"></span></p>
                    </div>

                    <div class="chart-grid">
                        <div class="chart-card">
                            <h3>Attendance Over Time</h3>
                            <canvas id="attendanceChart"></canvas>
                        </div>

                        <div class="chart-card">
                            <h3>Activity Count Over Time</h3>
                            <canvas id="activityChart"></canvas>
                        </div>
                    </div>

                    <div id="descriptiveAnalytics" class="analytics-card"></div>

                </div>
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
        function archives() {
            window.location.href = 'archives/archive.php';
        }
        function updateStatus(id, status) {
            fetch('update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}&status=${status}`
            })
            .then(response => response.text())
            .then(data => {
                alert(data);
                if (status === 'rejected') {
                    const row = document.querySelector(`tr[data-id='${id}']`);
                    if (row) row.remove();
                } else if (status === 'approved') {
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        }
    </script>

    <script>
        let attendanceChart, activityChart;

        document.querySelectorAll(".member-row").forEach(row => {
            row.addEventListener("click", function () {
                let userId = this.dataset.user_id;
                document.getElementById("memberModal").style.display = "block";

                fetch("php/member_analytics.php?user_id=" + userId)
                .then(res => res.json())
                .then(data => {
                    let aDates = data.attendance_dates;
                    let aCounts = data.attendance_counts;
                    let actDates = data.activity_dates;
                    let actCounts = data.activity_counts;

                    let attendanceSummary = "";
                    if (aDates.length > 0) {
                        let firstAttend = aDates[0];
                        let lastAttend = aDates[aDates.length - 1];
                        let totalAttend = aDates.length;

                        let trend = "stable";
                        if (aCounts.length >= 2) {
                            let diff = aCounts[aCounts.length - 1] - aCounts[0];
                            if (diff > 0) trend = "increasing";
                            else if (diff < 0) trend = "decreasing";
                        }

                        attendanceSummary = `
                            This member attended a total of <strong>${totalAttend}</strong> session${totalAttend > 1 ? "s" : ""}, 
                            beginning on <strong>${firstAttend}</strong> and most recently attending on <strong>${lastAttend}</strong>, 
                            with a <strong>${trend}</strong> attendance trend.
                        `;
                    } else {
                        attendanceSummary = `This member has no recorded attendance.`;
                    }

                    let activitySummary = "";
                    if (actDates.length > 0) {
                        let firstAct = actDates[0];
                        let lastAct = actDates[actDates.length - 1];
                        let totalActivity = actCounts.length;

                        let actTrend = "stable";
                        if (actCounts.length >= 2) {
                            let diff = actCounts[actCounts.length - 1] - actCounts[0];
                            if (diff > 0) actTrend = "increasing";
                            else if (diff < 0) actTrend = "decreasing";
                        }

                        activitySummary = `
                            Their activity logs began on <strong>${firstAct}</strong> and most recently occurred on <strong>${lastAct}</strong>, 
                            totaling <strong>${totalActivity}</strong> active day${totalActivity > 1 ? "s" : ""} with a 
                            <strong>${actTrend}</strong> activity pattern.
                        `;
                    } else {
                        activitySummary = `No activity logs are recorded.`;
                    }

                    let totalAttend = aDates.length;
                    let totalActivity = actDates.length;

                    let engagementScore = totalAttend + totalActivity;

                    let engagementText = "";

                    if (engagementScore >= 12) {
                        engagementText = "highly active and consistently engaged";
                    } else if (engagementScore >= 6) {
                        engagementText = "moderately engaged with regular participation";
                    } else if (engagementScore >= 3) {
                        engagementText = "somewhat active but not consistently engaged";
                    } else if (engagementScore >= 1) {
                        engagementText = "minimally engaged with very limited activity";
                    } else {
                        engagementText = "inactive with no recorded participation";
                    }

                    document.getElementById("descriptiveAnalytics").innerHTML = `
                        <h3 style="margin-bottom:10px; font-size:18px; font-weight:600;">Description</h3>

                        <p style="line-height:1.6; font-size:15px;">
                            ${attendanceSummary} ${activitySummary}
                            <br><br>
                            Overall, this member appears <strong>${engagementText}</strong>.
                        </p>
                    `;

                    document.getElementById("nameValue").textContent = data.username;
                    document.getElementById("attendanceValue").textContent = data.total_attendance;
                    document.getElementById("activityValue").textContent = data.total_activity;

                    if (attendanceChart) attendanceChart.destroy();
                    if (activityChart) activityChart.destroy();

                    let ctx1 = document.getElementById("attendanceChart").getContext("2d");
                    attendanceChart = new Chart(ctx1, {
                        type: 'bar',
                        data: {
                            labels: data.attendance_dates,
                            datasets: [{
                                label: 'Attendance Over Time',
                                data: data.attendance_counts,
                                backgroundColor: "rgba(150,0,0,0.3)"
                            }]
                        }
                    });

                    let ctx2 = document.getElementById("activityChart").getContext("2d");
                    activityChart = new Chart(ctx2, {
                        type: 'line',
                        data: {
                            labels: data.activity_dates,
                            datasets: [{
                                label: 'Activity Count Over Time',
                                data: data.activity_counts,
                                backgroundColor: "rgba(150,0,0,0.3)"
                            }]
                        }
                    });
                });
            });
        });

        document.querySelector(".close").onclick = () => {
            document.getElementById("memberModal").style.display = "none";
        };

        window.onclick = (event) => {
            if (event.target === document.getElementById("memberModal")) {
                document.getElementById("memberModal").style.display = "flex";
            }
        };
    </script>

</body>
</html>
