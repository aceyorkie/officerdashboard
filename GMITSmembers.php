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


// Determine if the logged-in user is an officer or adviser
$userType = '';
$organization = '';

// Try officer first
$orgQuery = $conn->prepare("SELECT organization FROM officer WHERE id_no = ?");
$orgQuery->bind_param("s", $id_no);
$orgQuery->execute();
$orgQuery->bind_result($organization);
if ($orgQuery->fetch()) {
    $userType = 'officer';
}
$orgQuery->close();

// If not officer, check if adviser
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

// If organization still empty, stop
if (empty($organization)) {
    die("Error: Organization not found for this user.");
}

// Get position (for display or role-based logic)
$positionQuery = $conn->prepare("SELECT position FROM adviser WHERE id_no = ?");
$positionQuery->bind_param("s", $id_no);
$positionQuery->execute();
$positionQuery->bind_result($position);
$positionQuery->fetch();
$positionQuery->close();

// SQL Queries
$totalMembersQuery = "SELECT COUNT(*) AS total_members FROM user_organizations WHERE status = 'approved' AND organization_name = ?";
$yearQuery = "SELECT user_year, COUNT(*) AS year_count FROM user_organizations WHERE status = 'approved' AND organization_name = ? GROUP BY user_year";
$pendingQuery = "SELECT id, user_id, username, user_year, joined_at FROM user_organizations WHERE status = 'pending' AND organization_name = ?";
$approvedQuery = "SELECT id, user_id, username, user_year, joined_at FROM user_organizations WHERE status = 'approved' AND organization_name = ?";

// Total Members
$totalStmt = $conn->prepare($totalMembersQuery);
$totalStmt->bind_param("s", $organization);
$totalStmt->execute();
$totalStmt->bind_result($totalMembers);
$totalStmt->fetch();
$totalStmt->close();

// Year Breakdown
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

// Pending Members
$pendingStmt = $conn->prepare($pendingQuery);
$pendingStmt->bind_param("s", $organization);
$pendingStmt->execute();
$pendingResult = $pendingStmt->get_result();

// Approved Members
$approvedStmt = $conn->prepare($approvedQuery);
$approvedStmt->bind_param("s", $organization);
$approvedStmt->execute();
$approvedResult = $approvedStmt->get_result();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GMITS Members</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="memberstyle.css">
    <style>
        
.grid-container {
    margin-left: 70px;
    margin-bottom: 50px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px; 
    width: 90%;  
}
.card {
    text-decoration: none;
    position: relative;
    border-radius: 10px;
    padding: 8px; 
    text-align: left;
    box-shadow: 0 4px 8px 2px rgba(71, 71, 71, 0.2),0 4px 8px 2px rgba(71, 71, 71, 0.2);
    background-color: #fff;
    height: 20vh;
    width: 100%; 
    cursor: pointer;
    transition: 0.5s;
}
.card:hover {
    transform: translateY(-20px);
  }
.card::after {
    content: '\2197';
    position: absolute;
    top: 10px;
    right: 10px;
    font-size: 20px;
    color: rgb(1, 1, 1);
}
.card h2 {
    margin-left: 10px;
    font-family: "Roboto", serif;
    margin-top: 40px;
    font-size: 40px; 
    color: #b33;
}
.card p {
    width: 120px;
    margin-left: 10px;
    font-family: "Roboto", serif;
    margin-top: 8px;
    font-size: 15px; 
    color: #555;
}
    </style>
</head>
<body>
    <nav>
        <div class="nav-left">
            <img src="greetings/umdc-logo.png" alt="Logo" class="logo">
        </div>
        <div class="nav-center">
            <a href="#home" onclick="home()">Home</a>
            <a href="GMITSmembers.php">Members</a>
            <a href="#archives" onclick="archives()">Archives</a>
            <a href="about.php">About</a>
        </div>
        <div class="nav-right">
            <a href="officerProfile.php">Profile</a>
        </div>
    </nav>

    <h1 class="orgname">Members of GMITS</h1>
    <h3 class="text">Effectively manage members while tracking their progress and activities.</h3>
    
    <div class="grid-container">
        <!-- Total number of Members -->
        <a class="card" style="background-color: maroon;">
          <p style="color: white;">Total number of Members</p>
          <h2 style="color: white;"><?php echo $totalMembers; ?></h2>
        </a>
        <!-- Total number of First Year -->
        <a class="card">
          <p>Total number of First Year</p>
          <h2><?php echo $firstYear; ?></h2>
        </a>
        <!-- Total number of Second Year -->
        <a class="card">
          <p>Total number of Second Year</p>
          <h2><?php echo $secondYear; ?></h2>
        </a>
        <!-- Total number of Third Year -->
        <a class="card">
          <p>Total number of Third Year</p>
          <h2><?php echo $thirdYear; ?></h2>
        </a>
        <!-- Total number of Fourth Year -->
        <a class="card">
          <p>Total number of Fourth Year</p>
          <h2><?php echo $fourthYear; ?></h2>
        </a>
        <a href="GMITS_leave.php" class="card">
          <p>Check for Leave Requests</p>
          <h2>Requests</h2>
        </a>
    </div>

    <h3 class="approve">Pending Requests for GMITS</h3>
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
                <p class="text_secondary">No pending requests for GMITS.</p>
            <?php endif; ?>
    </div>
    

    
    <h3 class="approve">Approved GMITS Members</h3>
    <div id="membersContainer">
       <?php if ($approvedResult->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Year</th>
                    <th>Joined At</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $approvedResult->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['user_year']); ?></td>
                        <td><?php echo htmlspecialchars($row['joined_at']); ?></td> 
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text_secondary">No approved members for GMITS yet.</p>
    <?php endif; ?> 
    </div>
    

    <script>
        function home() {
            let position = "<?php echo $position; ?>";
            
            if (position === "Adviser") {
                window.location.href = "adviser.php";
            } else {
                window.location.href = "GMITSofficer.php";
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
</body>
</html>
