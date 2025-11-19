<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    header("Location: officerLogin.php");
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

$id_no = $conn->real_escape_string($_SESSION['id_no']);

$sql = "SELECT id_no, name, department, year, course, position, organization FROM officer WHERE id_no='$id_no'";
$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile Page</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900&display=swap" rel="stylesheet">
    <style>
        html, body {
            margin: 0;
            padding: 0;
        }
        nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 20px;
            font-family: "Roboto", serif;
            position: relative;
            z-index: 1;
        }
        .nav-left .logo {
            height: 40px;
        }
        .nav-center {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            justify-content: center;
        }
        .nav-center a,
        .nav-right a {
            color: rgb(0, 0, 0);
            text-decoration: none;
            margin: 0 15px;
        }
        .nav-right a:hover, .nav-center a:hover {
            color: #7b0000;
        }
        body {
            background-color: #ffffff;
        }
        .profile-container {
            font-family: "Montserrat", sans-serif;
            text-align: center;
            max-width: 750px;
            margin: 0 auto;
            width: 400%;
        }
        h1 {
            font-family: "Montserrat", sans-serif;
            margin-bottom: 10px;
            color: #B33838;
        }
        p {
            font-family: "Montserrat", sans-serif;
            margin: 8px 0;
            color: #555;
            font-size: 20px;
        }
        
        .grid-container {
            display: grid;
            grid-template-columns: 200px 200px 200px;
            gap: 20px;
            padding: 20px;
            margin-top: 20px;
            justify-content: center;
        }
        .grid-item {
            display: flex;
            align-items: flex-end;
            margin-top: 40px;
            color: #7b0000;
            font-family: "Inter", serif;
            font-weight: 900;
            font-size: 40px;
            text-align: left;
            height: 150px;
            border-radius: 8px;
            box-shadow: 0 4px 8px 2px rgba(71, 71, 71, 0.2),0 4px 8px 2px rgba(71, 71, 71, 0.2);
            padding-bottom: 10px;
            padding-right: 20px;
            padding-left: 10px;
            cursor: pointer;
            transition: 0.5s;

        }
        .grid-item:hover {
            transform: translateY(-20px);
        }
        footer {
            background-color: maroon;
            color: white;
            margin-top: 400px;
            padding: 50px;
            display: flex;
            justify-content: space-between;
            align-items: center; 
            position: relative;
        }

        .footer-left {
            display: flex;
            align-items: center; 
        }

        .footer-left p {
            text-align: center;
            font-family: "Montserrat", sans-serif;
            font-size: 14px;
            margin-left: 30px;
            color: white;
            
        }

        .footer-right {
            display: flex;
            justify-content: flex-end;
            gap: 30px;
        }

        .footer-right a {
            text-decoration: none;
            text-align: right;
            font-family: "Montserrat", sans-serif;
            color: white;
        }

        .footer-content .logo {
            height: 40px;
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
            <a href="#about" onclick="about()">About</a>
        </div>
        <div class="nav-right">
            <a href="#" onclick="confirmLogout()">Log Out</a>
        </div>
    </nav>
    
    <div class="profile-container">
    <?php
    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        $organization = htmlspecialchars($row['organization']);

        echo "<p>" . htmlspecialchars($row['organization']) . "</p>";
        echo "<h3>". htmlspecialchars($row['position']) . "</h3>";
        echo "<h1>" . htmlspecialchars($row['name']) . "</h1>";
        echo "<p>" . htmlspecialchars($row['department']) . "</p>";
        echo "<p style='font-size: 25px;'><span>" . htmlspecialchars($row['year']) . " YEAR</span> <span>" . htmlspecialchars($row['course']) . "</span></p>";
    } else {
        echo "<p>User not found.</p>";
    }
    ?>
    </div>

    <footer>
        <div class="footer-left">
           <p>&copy; 2024 AJNova Platforms. All rights reserved.</p>
        </div>
        <div class="footer-content">
             <img src="greetings/footerlogo.png" alt="Logo" class="logo">  
        </div>
        <div class="footer-right">
            <a href="#home" onclick="home()">Home</a>
            <a href="#organizations" onclick="org()">Organizations</a>
            <a href="#about" onclick="about()">About</a>
            <a href="#profile" onclick="profile()">Profile</a>
        </div>
    </footer>

    <script>
        function home() {
            let organization = "<?php echo $organization; ?>";

            if (organization === "GMITS") {
                window.location.href = "GMITSofficer.php";
            } else if (organization === "PGITS") {
                window.location.href = "PGITSofficer.php";
            } else if (organization === "UFTS") {
                window.location.href = "UFTISofficer.php";
            } else {
                alert("No page available for this course.");
            }
        }
        function about() {
            window.location.href = 'About.html'; 
        }
        function confirmLogout() {
            if (confirm("Are you sure you want to log out?")) {
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>
