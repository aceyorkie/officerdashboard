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

$sql = "SELECT id_no, name, department, year, course, position, organization, profile_image FROM officer WHERE id_no='$id_no'";
$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

$db_practice = 'practice_db';
$conn_practice = new mysqli($host, $user, $password, $db_practice);

if ($conn_practice->connect_error) {
    die("Connection failed to practice_db: " . $conn_practice->connect_error);
}

$sql_unread = "SELECT COUNT(*) AS unread_count 
               FROM notifications 
               WHERE recipient_id = '$id_no' 
               AND status = 'unread'";
$result_unread = $conn_practice->query($sql_unread);

$unread_count = 0;
if ($result_unread && $result_unread->num_rows > 0) {
    $row_unread = $result_unread->fetch_assoc();
    $unread_count = $row_unread['unread_count'];
}

// Close both connections
$conn_practice->close();


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OFFICER</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/officerStyle.css">
    <style>
        #membersContainer {
            position: fixed;
            top: 30%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: white;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            width: 40%;
        }
        table, th, td {
            border: 1px solid black;
            border-collapse: collapse;
            text-align: left;
        }
        th, td {
            border-color: maroon;
        }
        .profile-container {
             font-family: "Poppins", sans-serif;
            padding: 50px 20px 20px;
            text-align: center;
            max-width: 920px;
            margin: 0 auto;
            width: 500%;
            top: 0%;
        }
        h1, h3 {
            margin: 0; 
            padding: 0; 
        }

        h1 {
            font-family: "Poppins", sans-serif;
            color: maroon;
            text-align: left;
            font-size: 30px;
        }
        .profile-img {
            width: 120px;
            height: 120px;
            margin-left: 30px;
            margin-top: 10px;
            margin-right: 20px;
            border-radius: 50%;
            box-shadow: 0 4px 8px 2px rgba(71, 71, 71, 0.2);
            object-fit: cover;
        }
        .color{
        background-image: linear-gradient(to right, #DACE4E 10%, #BC0000 90%);
        -webkit-background-clip: text;
        color: transparent;
        }
        #postcontainer {
            position: fixed;
            display: none;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            width: 90%;
            max-width: 400px;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            z-index: 20;
            text-align: center;
            font-family: "Poppins", sans-serif;
        }

        #postcontainer p {
            margin-bottom: 20px;
            margin-top: 10px;
            font-size: 20px;
            color: maroon;
            font-weight: bold;
        }

        #postcontainer input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 1em;
            font-family: "Poppins", sans-serif;
            box-sizing: border-box;
        }

        .textarea{
            width: 100%;
            padding: 0px;
            border-radius: 25px;
            resize: none;
            color: black;
            height: 90px;
            border: 1px solid #41414166;
            background-color: transparent;
            font-family: inherit;
            font-size: 15px;
            padding-top: 10px;
            margin-bottom: 10px;
        }

        .submit-button {
            padding: 10px 15px;
            margin-left: 335px;
            margin-bottom: 10px;
            font-size: 10px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-family: "Poppins", sans-serif;
            transition: background-color 0.3s, color 0.3s;
            background-color: maroon;
            color: white;
            width: 130px;
            height:40px;
            margin-top:10px;
        }

        .submit-button:hover {
            background-color: darkred;
            color: white;
        }


        .cancel-button {
            position: absolute;
            margin-top: 30px;
            margin-right: 30px;
            top: -10px; 
            right: -10px; 
            width: 40px; 
            height: 40px; 
            background-color: #ccc;
            color: rgb(255, 255, 255);
            font-size: 18px;
            font-weight: bold;
            border: none;
            border-radius: 50%; 
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.3s, color 0.3s;
        }

        .cancel-button:hover {
            background-color: #999;
            color: white;
        }

        #officerPostsContainer {
            margin: 20px auto;
            padding: 20px;
            max-width: 800px;
            border-radius: 8px;
            font-family: "Roboto", sans-serif;
            color: #333;
            background-color: #f9f9f9;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        #postsList .post {
            margin-bottom: 15px;
            padding: 15px;
            border-left: 5px solid maroon;
            background-color: #fff;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        #postsList .post h4{
            margin-bottom: 10px;
            margin-top: 5px;
            font-size: 30px;
            color: maroon;
        }

        #postsList .post p {
            margin-top: 10px;
            margin-bottom: 10px;
            font-size: 18px;
            flex-grow: 1;
        }

        #postsList .delete-button {
            font-family: "Roboto", sans-serif;
            padding: 5px 10px;
            background-color: gray;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            margin-right: 10px;
            margin-left: 10px;
            transition: background-color 0.3s;
        }

        #postsList .delete-button:hover {
            background-color: darkred;
        }

        .view-joiners-button {
            padding: 5px 10px;
            color: maroon;
            border: 1px solid maroon;
            border-radius: 5px;
            cursor: pointer;
            text-align: center;
            transition: background-color 0.3s, color 0.3s;
        }

        .view-joiners-button:hover {
            background-color: maroon;
            color: white;
        }

        .body-container {
            display: flex;
            flex-direction: row;
            justify-content: center;    
            align-items: flex-start;
            gap: 20px;
            max-width: 1000px;
            margin: 10px auto;
            padding: 20px;
            box-sizing: border-box;
        }
        .box-container-main {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .box-container {
            flex: 0 0 20%;              
            background-color: maroon;
            border-radius: 30px;
            min-height: 190px;   
            width: 290px;      
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            color: white;
            font-family: "Poppins", sans-serif;
            text-align: left;
            
        }
        .title-with-arrow {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 0;
            padding: 20px;
            font-size: 14px;

        }
        .box-container h4{
            font-family: "Poppins", sans-serif;
            color: white;
            margin-bottom: 5px;
            font-size: 14px;
            font-weight: 100;
        }
        .box-container div{
            padding-left: 20px;
            margin-top: 40px;
            width: 80px;
            margin-bottom: 20px;
            font-size: 30px;
            line-height: 30px;
            font-weight: 700;

        }
        .box-container2{
            flex: 0 0 20%;              
            background-color: maroon;
            border-radius: 30px;
            min-height: 190px;   
            width: 290px;      
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            color: white;
            font-family: "Poppins", sans-serif;
            font-size: 30px;
            text-align: left;
            display: flex;
            align-items: flex-end;
        }
        .box-container2 p{
            padding-left: 20px;
        }

        .post-container {
            flex: 0 0 60%;              
            background-color: #ffffff;
            padding: 20px;
            border-radius: 30px;
            min-height: 150px;         
            box-shadow: 0 4px 8px 2px rgba(71, 71, 71, 0.2);
        }

        .title-with-arrow .arrow-icon {
            font-size: 20px;     
        }

        .create-post {
            display: flex;
            align-items: center;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }

        .post-input {
            flex: 1;
            border: none;
            border-radius: 20px;
            background-color:rgba(234, 63, 63, 0.16);
            padding: 20px;
            outline: none;
        }

        .actions-container {
            display: flex;
            justify-content: center;
            margin-top: 10px;
        }

        .actions-container button {
            background-color: #e4e6eb;
            border: none;
            color: #050505;
            padding: 10px 15px;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .actions-container button:hover {
            background-color: #d8d9da;
        }
        .grid-container2 {
            background-color: white;
            display: flex;
            align-items: center;
            gap: 20px;
            height: 220px;
            padding: 20px;
            border-radius: 30px;
            box-shadow: 0 4px 8px 2px rgba(71, 71, 71, 0.2);
            cursor: pointer;
            transition: 0.5s;
        }

        .profile-name h3 {
            font-family: "Poppins", sans-serif;
            color: black;
            text-align: left;
            font-size: 15px;
            font-weight: 400;
        }
        /* Flex row for the + box and title input */
        .upload-title-row {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .upload-box {
            width: 100px;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: #888;
            background-color: #f2f2f2;
            border: 2px dashed #ccc;
            border-radius: 25px;
            cursor: pointer;
            transition: background-color 0.3s, color 0.3s;
            overflow: hidden;
        }

        .upload-box:hover {
            background-color: #e0e0e0;
            color: #555;
        }

        .upload-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 25px;
        }

        #TitleInput {
            flex: 1;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            height: 80px;
            border-radius: 25px;
            background-color: rgba(128, 0, 0, 0.1);
            color: #333;
        }
        #location{
            flex: 1;
            padding: 10px;
            font-size: 16px;
            border: 1px solid gray;
            height: 20px;
            width: 130px;
            border-radius: 25px;
            margin-bottom: 10px;
            color: #333;
        }
        #from{
            flex: 1;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            height: 20px;
            width: 115px;
            border-radius: 25px;
            background-color: rgb(220, 219, 219); 
            color: #333;
        }
        #to{
            flex: 1;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            height: 20px;
            width: 115px;
            border-radius: 25px;
            background-color: rgb(220, 219, 219); 
            color: #333;
        }
        #Time{
            flex: 1;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            height: 20px;
            width: 115px;
            border-radius: 25px;
            background-color: rgb(220, 219, 219); 
            color: #333;
        }
        input[type="date"]:not(:focus):invalid {
        color: transparent;
        }
        input[type="date"]:focus {
            color: black;
        }
    
        input::placeholder {
            color: gray;
            font-size: 10px;
            opacity: 0.7; 
            font-family: "Poppins", sans-serif;
        }

        textarea::placeholder {
            color: gray;
            font-size: 10px;
            opacity: 0.7; 
            font-family: "Poppins", sans-serif;
            padding: 10px;
        }
        .custom-line {
            border: none;
            height: 1px;
            background-color: rgb(189, 189, 189);
            margin: 0;
            margin-top: 10px
        }
        .dropdown-container {
            display: flex;
            margin-top:10px;

        }
        .type-dropdown{
            margin-top: 5px
        }
        .post-type-select {
            border: none;
            background: transparent url("data:image/svg+xml;utf8,<svg fill='gray' height='16' viewBox='0 0 24 24' width='16' xmlns='http://www.w3.org/2000/svg'><path d='M7 10l5 5 5-5z'/></svg>") no-repeat right center;
            padding-right: 20px;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            cursor: pointer;
            font-size: 10px;
            font-family: "Poppins", sans-serif;
        }
        .type-text{
            font-family: "Poppins", sans-serif;
            color: black;
            text-align: left;
            font-size: 17px;
            line-height: 20px;
            margin-top: 5px;
            font-weight: 600;
        }

             .notif-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            width: 320px;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 1000;
            max-height: 400px;
            overflow-y: auto;
            transition: all 0.2s ease-in-out;
        }

        .notif-header {
            font-weight: bold;
            padding: 10px;
            border-bottom: 1px solid #eee;
            background-color: #f8f9fa;
        }

        .notif-list a {
            display: block;
            padding: 10px 12px;
            text-decoration: none;
            color: #333;
            border-bottom: 1px solid #eee;
        }

        .notif-list a:hover {
            background: #f1f1f1;
        }

        .notif-list small {
            color: #999;
        }

        .list-group-item-warning {
            background-color: #fff8e1;
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav-left">
          <img src="greetings/umdc-logo.png" alt="Logo" class="logo">
        </div>
        <div class="nav-center">
            <a href="/officerDashboardCopy/GMITSofficer.php">Home</a>
            <a href="/officerDashboardCopy/GMITSmembers.php">Members</a>
            <a href="/officerDashboardCopy/archives/archive.php">Archives</a>
            <a href="/officerDashboardCopy/about/about.php">About</a>
            <a href="/officerDashboardCopy/calendar/calendar.php">Calendar</a>
        </div>
        <div class="nav-right" style="position: relative;">
            <button class="button" onclick="notification()" style="position: relative;">
                <svg viewBox="0 0 448 512" class="bell" width="24" height="24">
                    <path d="M224 0c-17.7 0-32 14.3-32 32V49.9C119.5 61.4 64 124.2 
                    64 200v33.4c0 45.4-15.5 89.5-43.8 124.9L5.3 377
                    c-5.8 7.2-6.9 17.1-2.9 25.4S14.8 416 24 416H424
                    c9.2 0 17.6-5.3 21.6-13.6s2.9-18.2-2.9-25.4l-14.9-18.6
                    C399.5 322.9 384 278.8 384 233.4V200c0-75.8-55.5-138.6
                    -128-150.1V32c0-17.7-14.3-32-32-32zm0 96h8c57.4 0 104 
                    46.6 104 104v33.4c0 47.9 13.9 94.6 39.7 134.6H72.3
                    C98.1 328 112 281.3 112 233.4V200c0-57.4 46.6-104 
                    104-104h8zm64 352H224 160c0 17 6.7 33.3 18.7 45.3
                    s28.3 18.7 45.3 18.7s33.3-6.7 45.3-18.7
                    s18.7-28.3 18.7-45.3z"/>
                </svg>

                <?php if ($unread_count > 0): ?>
                    <span class="notif-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </button>

            <div id="notif-dropdown" class="notif-dropdown" style="display: none;">
                <div class="notif-header">Notifications</div>
                <div id="notif-list" class="notif-list">Loading...</div>
            </div>
        </div>
    </nav>

    <div class="profile-container">
        <?php
            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();
                $organization = htmlspecialchars($row['organization']);

                $name = htmlspecialchars($row['name']);
                $profileImage = !empty($row['profile_image']) 
                    ? 'uploads/' . htmlspecialchars($row['profile_image']) 
                    : 'uploads/default.jpg';
                $id_no = htmlspecialchars($row['id_no']);
                $department = htmlspecialchars($row['department']);
                $course = htmlspecialchars($row['course']);
                $position = htmlspecialchars($row['position']);
                
                echo "
                    <div class='grid-container2'>
                        <form id='uploadForm' action='upload.php' method='post' enctype='multipart/form-data'>
                            <label for='profileInput'>
                                <img src='$profileImage' alt='Profile Picture' class='profile-img' 
                                style='cursor: pointer; border-radius: 50%; width: 150px; height: 150px; object-fit: cover;'>
                            </label>
                            <input type='file' id='profileInput' name='profile_image' style='display: none;' onchange='document.getElementById(\"uploadForm\").submit();'>
                        </form>

                        <div class='profile-name'>
                            <h3 style='font-weight: 800'>$id_no</h3>
                            <h1>$name</h1>
                            <h3>$organization $position</h3>
                            <h3>$department</h3>
                        </div>
                    </div>
                </div>
                ";

            } else {
                echo "<p>User not found.</p>";
            }
        ?>

    </div>

    
    <div class="body-container">
        <?php
        $officer = $result->fetch_assoc();
        $org = isset($_SESSION['organization']) ? trim($_SESSION['organization']) : null;
        $orgStatus = null;

        if (!empty($org) && strtolower($org) !== 'no organization') {
            $stmt = $conn->prepare("SELECT org_status FROM dtp_organization WHERE org_code = ?");
            $stmt->bind_param("s", $org);
            $stmt->execute();
            $stmt->bind_result($orgStatus);
            $stmt->fetch();
            $stmt->close();

            if (!$orgStatus) {
                $stmt = $conn->prepare("SELECT org_status FROM nonacad_organization WHERE org_code = ?");
                $stmt->bind_param("s", $org);
                $stmt->execute();
                $stmt->bind_result($orgStatus);
                $stmt->fetch();
                $stmt->close();
            }
        }

        if (empty($org) || strtolower($org) === 'no organization') {
            $displayText = 'Create Organization';
            $link = '/officerDashboardCopy/create_org/submit_docs.php';
        } elseif (strtolower($orgStatus) === 'pending') {
            $displayText = 'Renew Organization';
            $link = '/officerDashboardCopy/create_org/submit_docs.php';
        } else {
            $displayText = $org;
            $link = 'Org_community.php';
        }

        $conn->close();
        ?>

        <div class="box-container-main">
            <div class="box-container" onclick="create_event()">
                <h4 class='title-with-arrow'>
                    <span class='text'>To create an event, click here.</span>  
                    <span class='arrow-icon'>&#8599;</span>              
                </h4>
                <div>Create Event</div>
            </div>

            <div class="box-container2" onclick="window.location.href='<?php echo htmlspecialchars($link); ?>'" style="cursor: pointer;">
            <p><strong class='organization'><?php echo htmlspecialchars($displayText); ?></strong></p>
            </div>
        </div>

        <div class="post-container">
            <div class="upload-title-row">
                <input type="file" id="ImageInput" accept="image/*" style="display: none;" />
                <label for="ImageInput" class="upload-box" id="UploadBox">+</label>

                <input type="text" id="TitleInput" placeholder="Add title">
            </div>

            <textarea class="textarea" name="textarea" id="textarea" rows="10" cols="50" placeholder="Event Description"></textarea>
            <input class="location" type="text" id="location" placeholder="Location">
            <input class="Durationfrom" type="date" id="from" placeholder="From">
            <input class="Durationto" type="date" id="to" placeholder="To">
            <input class="Durationtime" type="time" id="Time" placeholder="Time">
            <hr class="custom-line">
            <div class="dropdown-container"> 
                <div class="type-dropdown">
                    <h3 class="type-text">Type of post</h3>
                    <select id="PostTypeSelect" class="post-type-select">
                    <option value="">Select Post Type</option>
                    <option value="announcement">Announcement</option>
                    <option value="recruitment">Recruitment</option>
                    </select> 
                </div>
                <button class="submit-button" onclick="submitPost()">Submit</button>
            </div>
        </div>
    </div>

    <h1 style="margin-left: 390px">Your <span class="color">Posts</span></h1>
        <div id="officerPostsContainer">
            
            <div id="postsList"></div>
        </div>        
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
            window.location.href = 'GMITSofficer.php'; 
        }
        function members() {
            // let organization = "<?php echo $organization; ?>";
            
            // if (organization === "GMITS") {
            //     window.location.href = "GMITSmembers.php";
            // } else if (organization === "PGITS") {
            //     window.location.href = "PGITSmembers.php";
            // }
            window.location.href = 'GMITSmembers.php';
        }
        function profile() {
            window.location.href = 'officerProfile.php'; 
        }
        function archives() {
            window.location.href = 'archives/archive.php';
        }
        function create_event() {
            window.location.href = 'create_event/create_event.php'
        }
        function calendar() {
            window.location.href = 'calendar/calendar.php';
        }
        const imageInput = document.getElementById("ImageInput");
        const uploadBox = document.getElementById("UploadBox");

        imageInput.addEventListener("change", function () {
        const file = imageInput.files[0];

            if (file && file.type.startsWith("image/")) {
                const reader = new FileReader();

                reader.onload = function (e) {
                uploadBox.innerHTML = `<img src="${e.target.result}" alt="Selected Image">`;
                };

                reader.readAsDataURL(file);
            }
        });
        function submitPost() {
            const title = document.getElementById('TitleInput').value.trim();
            const content = document.getElementById('textarea').value.trim();
            const imageInput = document.getElementById('ImageInput').files[0];
            const type = document.getElementById('PostTypeSelect').value;
            const location = document.getElementById('location').value.trim();
            const fromDate = document.getElementById('from').value.trim();
            const toDate = document.getElementById('to').value.trim();
            const time = document.getElementById('Time').value.trim();

            if (!type) {
                alert('Please select a post type.');
                return;
            }

            if (title && content && location && fromDate && toDate && time) {
                const formData = new FormData();
                formData.append('type', type);
                formData.append('title', title);
                formData.append('content', content);
                formData.append('location', location);
                formData.append('from', fromDate);
                formData.append('to', toDate);
                formData.append('time', time);
                formData.append('organization', 'GMITS');

                if (imageInput) {
                    formData.append('image', imageInput);
                }

                fetch('submitPost.php', {
                    method: 'POST',
                    body: formData,
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeJoinContainer();
                        loadOfficerPosts();
                    } else {
                        console.error('Error:', data.message);
                        alert(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
            } else {
                alert('Please fill out all fields.');
            }
        }
        
        function submitAnnouncement() {
            submitPost('announcement');
        }

        function submitRecruitment() {
            submitPost('recruitment');
        }
        document.addEventListener('DOMContentLoaded', () => {
            loadOfficerPosts();

            function loadOfficerPosts() {
                fetch('fetchofficerpost.php')
                    .then(response => response.json())
                    .then(data => {
                        const postsList = document.getElementById('postsList');
                        postsList.innerHTML = '';

                        if (data.success) {
                            data.posts.forEach(post => {
                                const postElement = document.createElement('div');
                                postElement.classList.add('post');

                                let postContent = `
                                    <div>
                                        <h4>${post.title}</h4>
                                        <p>${post.content}</p>
                                        ${post.image ? `<img src="uploads/${post.image}" alt="Post Image" style="max-width:100%; height:auto;">` : ''}
                                        <p><strong>Status:</strong> ${post.status}</p>
                                    </div>
                                `;

                                
                                if (post.type === 'recruitment') {
                                    postContent += `
                                        <button class="view-joiners-button" onclick="viewJoiners(${post.id})">View Joiners</button>
                                    `;
                                }

                                
                                postContent += `
                                    <button class="delete-button" onclick="deletePost(${post.id})">Delete</button>
                                `;

                                postElement.innerHTML = postContent;
                                postsList.appendChild(postElement);
                            });
                        } else {
                            postsList.innerHTML = '<p>No posts available.</p>';
                        }
                    })
                    .catch(error => console.error('Error fetching posts:', error));
            }

            // Function to handle the "View Joiners" button click
            function viewJoiners(postId) {
                // Navigate to the viewJoiners page with the post ID
                window.location.href = `viewJoiners.php?postId=${postId}`;
            }
        });


        function deletePost(postId) {
            if (confirm('Are you sure you want to delete this post?')) {
                fetch('deletePost.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ postId: postId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        loadOfficerPosts();
                    } else {
                        console.error('Error:', data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

    </script>

    <script>
        function notification() {
            const dropdown = document.getElementById('notif-dropdown');
            dropdown.style.display = (dropdown.style.display === 'none' || dropdown.style.display === '') ? 'block' : 'none';

            if (dropdown.style.display === 'block') {
                // Fetch notifications via AJAX
                fetch('/officerDashboardCopy/officer_notification.php')
                    .then(response => response.text())
                    .then(data => {
                        document.getElementById('notif-list').innerHTML = data;
                    })
                    .catch(err => {
                        document.getElementById('notif-list').innerHTML = '<div style="padding:10px;">Failed to load notifications.</div>';
                    });
            }
        }

        // Optional: close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notif-dropdown');
            const button = document.querySelector('.button');
            if (!dropdown.contains(e.target) && !button.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    </script>

</body>
</html>
