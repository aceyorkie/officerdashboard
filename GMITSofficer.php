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

$sql = "SELECT id_no, name, department, year, course, position, organization, profile_image 
        FROM officer WHERE id_no='$id_no'";

$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

$row = $result->fetch_assoc();

if (!$row) {
    die("User not found.");
}

require_once 'phpqrcode/qrlib.php';

$qrDir = 'qrcodes/';
if (!file_exists($qrDir)) {
    mkdir($qrDir, 0777, true);
}

$qrData = "ID: " . $row['id_no'] . "\nName: " . $row['name'] . "\nCourse: " . $row['course'];

$qrFile = $qrDir . $row['id_no'] . '.png';

if (!file_exists($qrFile)) {
    QRcode::png($qrData, $qrFile, QR_ECLEVEL_L, 6);
}

$organization = trim($row['organization']);   // actual org
$name = htmlspecialchars($row['name']);
$profileImage = !empty($row['profile_image']) ? 'uploads/' . htmlspecialchars($row['profile_image']) : 'uploads/default.jpg';
$id_no = htmlspecialchars($row['id_no']);
$department = htmlspecialchars($row['department']);
$course = htmlspecialchars($row['course']);
$position = htmlspecialchars($row['position']);

$db_practice = 'practice_db';
$conn_practice = new mysqli($host, $user, $password, $db_practice);

// 🔔 Unread notifications
$sql_unread = "SELECT COUNT(*) AS unread_count 
               FROM notifications 
               WHERE recipient_id = '$id_no' AND status = 'unread'";

$result_unread = $conn_practice->query($sql_unread);
$unread_count = ($result_unread && $result_unread->num_rows > 0)
                ? $result_unread->fetch_assoc()['unread_count']
                : 0;

// 🔴 Unread rejection alerts (NOW USING status)
$sql_alerts_unread = "SELECT COUNT(*) AS unread_alerts
                      FROM alerts
                      WHERE user_id = '$id_no' AND status = 'unread'";

$result_alerts_unread = $conn->query($sql_alerts_unread);
$alerts_unread = ($result_alerts_unread && $result_alerts_unread->num_rows > 0)
                 ? $result_alerts_unread->fetch_assoc()['unread_alerts']
                 : 0;

// ✅ Combined total
$total_unread = $unread_count + $alerts_unread;


$conn_practice->close();

$orgStatus = null;

if (!empty($organization) && strtolower($organization) !== 'no organization') {

    $stmt = $conn->prepare("SELECT org_id, org_status FROM dtp_organization WHERE org_code = ?");
    $stmt->bind_param("s", $organization);
    $stmt->execute();
    $stmt->bind_result($org_id, $orgStatus);
    $stmt->fetch();
    $stmt->close();

    if (!$orgStatus) {
        $stmt = $conn->prepare("SELECT org_id, org_status FROM nonacad_organization WHERE org_code = ?");
        $stmt->bind_param("s", $organization);
        $stmt->execute();
        $stmt->bind_result($org_id, $orgStatus);
        $stmt->fetch();
        $stmt->close();
    }

    if (!$orgStatus) {
        $stmt = $conn->prepare(
            "SELECT org_id, dept_status 
             FROM department 
             WHERE dept_code = ?"
        );
        $stmt->bind_param("s", $organization);
        $stmt->execute();
        $stmt->bind_result($org_id, $orgStatus);
        $stmt->fetch();
        $stmt->close();
    }
}

if (empty($organization) || strtolower($organization) === 'no organization') {

    $displayText = 'Create or Re-new Organization';
    $link = '/officerDashboardCopy/create_org/submit_docs.php';

} elseif (strtolower($orgStatus) === 'pending') {

    $displayText = 'Monitor Document Status';
    $link = '/officerDashboardCopy/create_org/docs_status.php?org_id=' . urlencode($org_id);

} else {

    $displayText = $organization;
    $link = 'Org_status.php';
}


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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"/>
    <link rel="stylesheet" href="css/officerStyle.css">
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

                    <?php if ($total_unread > 0): ?>
                        <span class="notif-badge"><?php echo $total_unread; ?></span>
                    <?php endif; ?>
                </button>

                <div id="notif-dropdown" class="notif-dropdown" style="display: none;">
                    <div class="notif-header">Notifications</div>
                    <div id="notif-list" class="notif-list">Loading...</div>
            </div>
        </div>
    </header>
    <nav>
        <div class="nav-center">
            <a href="/officerDashboardCopy/GMITSofficer.php"><i class="fa-solid fa-house"></i><span>Home</span></a>
            <a href="/officerDashboardCopy/GMITSmembers.php"><i class="fa-solid fa-user-group"></i><span>Members</span></a>
            <a href="/orgportal/upload_pdf.php"><i class="fa-solid fa-bullseye"></i><span>AOP</span></a>
            <a href="/officerDashboardCopy/archives/archive.php"><i class="fa-solid fa-archive"></i><span>Archives</span></a>
            <a href="/officerDashboardCopy/calendar/calendar.php"><i class="fa-solid fa-calendar-days"></i><span>Calendar</span></a>
        </div>
    </nav>

    <div class="main-content">

        <div class="profile-container">
            <div class='grid-container2'>
                <div style="display: flex; align-items: center; gap: 20px;">
                    <form id='uploadForm' action='upload.php' method='post' enctype='multipart/form-data'>
                        <label for='profileInput'>
                            <img src='<?php echo $profileImage; ?>' class='profile-img'
                                style='cursor: pointer; border-radius: 50%; width: 120px; height: 120px; object-fit: cover;'>
                        </label>
                        <input type='file' id='profileInput' name='profile_image' style='display: none;' onchange='document.getElementById("uploadForm").submit();'>
                    </form>

                    <div class="profile-name" style="position: relative; display: flex; align-items: center; gap: 10px;">
                        <div>
                            <h3 style='font-weight: 800'><?php echo $id_no; ?></h3>
                            <h1><?php echo $name; ?></h1>
                            <h3><?php echo $organization . " " . $position; ?></h3>
                        </div>

                        <svg class="settings-icon" onclick="openSettingsModal()" 
                            style="width: 28px; height: 28px; cursor: pointer; margin-left: 10px;" 
                            viewBox="0 0 512 512" fill="#444">
                            <path d="M487.4 315.7l-42.5-24.5c2.6-14.1 2.6-28.7 0-42.8l42.5-24.5c7.7-4.4 11-14 7.7-22.2l-45.3-96.7c-3.8-8.1-13-12.1-21.4-9.3l-49.3 16.9c-10.9-9-23-16.4-36.1-22l-7.4-52.1C333.3 8.3 324.1 0 313.1 0h-114c-11 0-20.2 8.3-21.4 19.2l-7.4 52.1c-13.1 5.6-25.2 13-36.1 22L85 63.7c-8.3-2.8-17.6 1.2-21.4 9.3L18.3 169.7c-3.3 8.2 0 17.8 7.7 22.2l42.5 24.5c-2.6 14.1-2.6 28.7 0 42.8l-42.5 24.5c-7.7 4.4-11 14-7.7 22.2l45.3 96.7c3.8 8.1 13 12.1 21.4 9.3l49.3-16.9c10.9 9 23 16.4 36.1 22l7.4 52.1c1.2 10.9 10.4 19.2 21.4 19.2h114c11 0 20.2-8.3 21.4-19.2l7.4-52.1c13.1-5.6 25.2-13 36.1-22l49.3 16.9c8.3 2.8 17.6-1.2 21.4-9.3l45.3-96.7c3.1-8.2-.2-17.8-7.9-22.2zM256 336c-44.1 0-80-35.9-80-80s35.9-80 80-80 80 35.9 80 80-35.9 80-80 80z"/>
                        </svg>
                    </div>
                </div>

                <div class='qr-code'>
                    <img src="qrcodes/<?php echo htmlspecialchars($row['id_no']); ?>.png" 
                    style="width:120px;" 
                    alt="QR Code">
                </div>
            </div>
        </div>

        <div id="settingsModal" class="settings-modal-overlay">
            <div class="settings-modal-box">
                <h2>Settings</h2>

                <button class="settings-btn">About</button>
                <button class="settings-btn" onclick="logout()">Log out</button>
                <button class="settings-cancel-btn" onclick="closeSettingsModal()">Cancel</button>
            </div>
        </div>

        <div class="body-container">

            <div class="box-container-main">
                <div class="box-container" onclick="create_event()">
                    <h4 class='title-with-arrow'>
                        <span class='text'>To create an event, click here.</span>  
                        <span class='arrow-icon'>&#8599;</span>              
                    </h4>
                    <div>Create Event</div>
                </div>

                <div class="box-container" onclick="openPostModal()">
                    <h4 class='title-with-arrow'>
                        <span class='text'>Create a new post.</span>  
                        <span class='arrow-icon'>&#8599;</span>
                    </h4>
                    <div>Create Post</div>
                </div>

                <div class="box-container2" onclick="window.location.href='<?php echo htmlspecialchars($link); ?>'" style="cursor: pointer;">
                    <div>
                    <p><strong><?php echo htmlspecialchars($displayText); ?></strong></p>  
                    </div> 
                </div>
            </div>

            <div id="postModal" class="modal-overlay">
                <div class="modal-box">

                    <button class="close-btn" onclick="closePostModal()">×</button>

                    <h2 style="margin-bottom: 15px;">Create Post</h2>

                    <div class="upload-title-row">
                        <input type="file" id="ImageInput" accept="image/*" style="display: none;" />
                        <label for="ImageInput" class="upload-box" id="UploadBox">+</label>
                        <input type="text" id="TitleInput" placeholder="Add title">
                    </div>

                    <textarea class="textarea" id="textarea" placeholder="Event Description"></textarea>

                    <div class="details-row">
                        <input class="location" type="text" id="location" placeholder="Location">
                        <input class="Durationfrom" type="date" id="from">
                        <input class="Durationto" type="date" id="to">
                        <input class="Durationtime" type="time" id="Time">
                    </div>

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
        </div>

        <div class="line-separator">
            <h1 class="section-title">
                Your
                <span class="color">Posts</span>
            </h1>

            <h3 class="subtitle">
                Manage your announcements and recruitment posts here.
            </h3>
        </div>

        <div id="officerPostsContainer">
            <div id="postsList"></div>
        </div>    

        <div id="joinersModal" class="joiners-modal-overlay">
            <div class="joiners-modal-box">

                <div class="joiners-modal-header">
                    <h2>Join Requests</h2>
                    <button class="joiners-close-btn" onclick="closeJoinersModal()">×</button>
                </div>

                <div id="joinersList" class="joiners-modal-content">
                    Loading...
                </div>

            </div>
        </div>

    </div> <!-- End of main-content -->

    <script>
        function home() {
            window.location.href = 'GMITSofficer.php';
        }
        function members() {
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

        function openPostModal() {
            document.getElementById("postModal").style.display = "flex";
        }

        function closePostModal() {
            document.getElementById("postModal").style.display = "none";
        }

        function logout() {
            window.location.href = "logout.php";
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

        const currentOrganization = <?php echo json_encode($organization); ?>;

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
                formData.append('organization', currentOrganization);

                if (imageInput) formData.append('image', imageInput);

                fetch('submitPost.php', {
                    method: 'POST',
                    body: formData,
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        loadOfficerPosts();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => console.error("Submit error:", err));
            } else {
                alert('Please fill out all fields.');
            }
        }

        function submitAnnouncement() { submitPost('announcement'); }
        function submitRecruitment() { submitPost('recruitment'); }

        function loadOfficerPosts() {
            fetch("fetchofficerpost.php")
                .then(res => res.json())
                .then(data => {
                    const postsList = document.getElementById('postsList');
                    postsList.innerHTML = "";

                    if (!data.success) {
                        postsList.innerHTML = "<p>No posts available.</p>";
                        return;
                    }

                    data.posts.forEach(post => {
                        const postDiv = document.createElement("div");
                        postDiv.classList.add("post", post.type);

                        postDiv.innerHTML = `
                            ${post.image ? `<img src="uploads/${post.image}" class="post-image";">` : ""}

                            <h4>${post.title}</h4>

                            <p>${post.content}</p>

                            <div class="post-details">
                                <div>
                                    <div class="details1">Location:</div>
                                    <span>${post.location || "N/A"}</span>
                                </div>
                                <div>
                                    <div class="details2">Event date:</div>
                                    <span>${post.from_date || "N/A"} - ${post.to_date || "N/A"}</span>
                                </div>
                                <div>
                                    <div class="details3">Time:</div>
                                    <span>${post.event_time || "N/A"}</span>
                                </div>
                            </div>

                            <p class="post-status"><strong>Status:</strong> ${post.status}</p>

                            <div class="post-buttons">
                                ${post.type === "recruitment" 
                                    ? `<button onclick="viewJoiners(${post.id})" class="view-joiners-button" data-post-id="${post.id}">View Joiners</button>`
                                    : ""
                                }
                                <button onclick="deletePost(${post.id})" class="delete-button">Delete</button>
                            </div>
                        `;

                        postsList.appendChild(postDiv);
                    });
                })
                .catch(err => {
                    console.error("Error loading posts:", err);
                    document.getElementById('postsList').innerHTML = "<p>Error loading posts.</p>";
                });
        }

        function viewJoiners(postId) {
            const modal = document.getElementById("joinersModal");
            const list = document.getElementById("joinersList");

            modal.style.display = "flex";
            list.innerHTML = "Loading...";

            fetch("php/fetch_joiners.php?post_id=" + postId)
            .then(res => res.json())
            .then(data => {
                if (!data.success || data.joiners.length === 0) {
                    list.innerHTML = "<p>No joiners yet.</p>";
                    return;
                }

                let html = `
                    <table style="width:100%; border-collapse: collapse;">
                        <tr style="background:#eee;">
                            <th>Name</th>
                            <th>Year</th>
                            <th>Course</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                `;

                data.joiners.forEach(j => {
                    html += `
                        <tr>
                            <td>${j.name}</td>
                            <td>${j.year}</td>
                            <td>${j.course}</td>
                            <td>${j.status}</td>
                            <td>
                                <button class="approve-btn" onclick="approveJoiner(${j.id})">Approve</button>
                                <button class="decline-btn" onclick="declineJoiner(${j.id})">Decline</button>
                            </td>
                        </tr>
                    `;
                });

                html += "</table>";

                list.innerHTML = html;
            })
            .catch(err => {
                list.innerHTML = "<p>Error loading joiners.</p>";
                console.error(err);
            });
        }

        function closeJoinersModal() {
            document.getElementById("joinersModal").style.display = "none";
        }

        function approveJoiner(activityId) {
            updateJoinerStatus(activityId, "approved");
        }

        function declineJoiner(activityId) {
            updateJoinerStatus(activityId, "declined");
        }

        function updateJoinerStatus(activityId, newStatus) {
            fetch("php/update_joiner_status.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    id: activityId,
                    status: newStatus
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    // Reload joiners list after update
                    const postId = document
                        .querySelector(".view-joiners-button.active")
                        ?.dataset.postId;

                    // Simple reload of modal content
                    const modal = document.getElementById("joinersModal");
                    modal.style.display = "none"; // close, then reopen
                    setTimeout(() => viewJoiners(data.post_id), 100);
                } else {
                    alert("Failed: " + data.message);
                }
            })
            .catch(err => console.error("Update error:", err));
        }

        function deletePost(postId) {
            if (!confirm('Are you sure you want to delete this post?')) return;

            fetch('deletePost.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ postId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    loadOfficerPosts();
                } else {
                    console.error('Delete error:', data.message);
                }
            })
            .catch(err => console.error("Delete error:", err));
        }

        /* -------------------------------------
        RUN WHEN PAGE LOADS
        --------------------------------------*/
        document.addEventListener('DOMContentLoaded', loadOfficerPosts);
    </script>

    <script>
        function notification() {
            const dropdown = document.getElementById('notif-dropdown');
            dropdown.style.display = (dropdown.style.display === 'none' || dropdown.style.display === '') ? 'block' : 'none';

            if (dropdown.style.display === 'block') {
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

        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notif-dropdown');
            const button = document.querySelector('.button');
            if (!dropdown.contains(e.target) && !button.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    </script>

    <script>
        function openSettingsModal() {
            document.getElementById("settingsModal").style.display = "flex";
        }

        function closeSettingsModal() {
            document.getElementById("settingsModal").style.display = "none";
        }

        // Close when clicking outside
        document.addEventListener("click", function(e) {
            const modal = document.getElementById("settingsModal");
            const box = document.querySelector(".settings-modal-box");

            if (e.target === modal && !box.contains(e.target)) {
                closeSettingsModal();
            }
        });
    </script>

</body>
</html>
