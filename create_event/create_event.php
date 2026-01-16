<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db1 = 'orgportal';
$conn = new mysqli($host, $user, $pass, $db1);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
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


$user_id = $_SESSION['id_no'] ?? null;
$user_org = null;
$userType = 'officer'; // default

if ($user_id) {
    $stmt = $conn->prepare("SELECT organization FROM officer WHERE id_no = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($user_org);
    $stmt->fetch();
    $stmt->close();

    $user_org = trim((string)$user_org);
    if ($user_org === '' || strtolower($user_org) === 'no organization') {
        $stmt = $conn->prepare("SELECT organization FROM adviser WHERE id_no = ? LIMIT 1");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $stmt->bind_result($adviser_org);
        $stmt->fetch();
        $stmt->close();
        $adviser_org = trim((string)$adviser_org);
        if ($adviser_org !== '' && strtolower($adviser_org) !== 'no organization') {
            $user_org = $adviser_org;
            $userType = 'adviser';
        }
    } else {
        $userType = 'officer';
    }
}

$homeLink = ($userType === 'adviser') ? '/officerDashboardCopy/adviser.php' : '/officerDashboardCopy/GMITSofficer.php';

$institutional = [];

if ($user_org) {
    $stmt1 = $conn->prepare("
        SELECT id, event_name, event_location, event_date, event_time, event_course, organization, event_id, status
        FROM institutional_events
        WHERE organization = ?
    ");
    $stmt1->bind_param("s", $user_org);
    $stmt1->execute();
    $result1 = $stmt1->get_result();

    if ($result1 && $result1->num_rows > 0) {
        while ($row = $result1->fetch_assoc()) {
            $institutional[] = $row;
        }
    }
    $stmt1->close();
}


$organizational = [];

if ($user_org) {
$stmt2 = $conn->prepare("
    SELECT id, event_name, event_location, event_date, event_time, event_course, organization, event_id, status
    FROM organizational_events 
    WHERE organization = ?
");
    $stmt2->bind_param("s", $user_org);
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

        <div class="page-header">
            <div class="page-title">
                <h1>Events</h1>
            </div>

            <div class="create-container" onclick="event_btn()">
                <button class="create-main">
                    <i class="fa-solid fa-plus"></i>
                    <span>Create Event</span>
                </button>
            </div>
        </div>

        <div class="event-controls">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input 
                    type="text" 
                    id="eventSearch" 
                    placeholder="Search events..."
                >
            </div>

            <div class="filter-buttons">
                <button class="filter-btn active" data-status="all">All</button>
                <button class="filter-btn" data-status="approved">Approved</button>
                <button class="filter-btn" data-status="pending">Pending</button>
                <button class="filter-btn" data-status="rejected">Rejected</button>
            </div>
        </div>

        <!-- ✅ Display approved events -->
        <div class="approved-events skeleton-wrapper">
            <div class="event-grid skeleton-grid">
                <?php for ($i = 0; $i < 6; $i++): ?>
                    <div class="event-card skeleton-card">
                        <div class="skeleton skeleton-title"></div>
                        <div class="skeleton skeleton-row"></div>
                        <div class="skeleton skeleton-row"></div>
                        <div class="skeleton skeleton-row short"></div>
                        <div class="skeleton skeleton-badge"></div>
                        <div class="skeleton skeleton-buttons"></div>
                    </div>
                <?php endfor; ?>
            </div>
            <div class="real-content hidden">
                <h2>Institutional Events</h2>
                <div class="empty-state" id="institutionalEmpty">
                    <i class="fa-regular fa-calendar-xmark"></i>
                    <h3>No institutional events yet</h3>
                    <p>Create an event to get started.</p>
                </div>
                <div class="event-grid" id="institutionalGrid">
                    <?php foreach ($institutional as $event): ?>
                        <div class="event-card" data-status="<?= strtolower($event['status']) ?>" data-title="<?= htmlspecialchars(strtolower($event['event_name'])) ?>"data-location="<?= htmlspecialchars(strtolower($event['event_location'])) ?>">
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
                <div class="empty-state" id="organizationalEmpty">
                    <i class="fa-regular fa-calendar-xmark"></i>
                    <h3>No organizational events yet</h3>
                    <p>Create an event to get started.</p>
                </div>
                <div class="event-grid" id="organizationalGrid">
                    <?php foreach ($organizational as $event): ?>
                        <div class="event-card" data-status="<?= strtolower($event['status']) ?>" data-title="<?= htmlspecialchars(strtolower($event['event_name'])) ?>"data-location="<?= htmlspecialchars(strtolower($event['event_location'])) ?>">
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
        </div>
    </div>

    <script>
        function event_btn() {
        window.location.href = 'event_docs.php';
        }
    </script>

    <script>
        let skeletonTimer;
        let skeletonShown = false;

        // Start 300ms timer
        skeletonTimer = setTimeout(() => {
            const skeleton = document.querySelector(".skeleton-grid");
            if (skeleton) {
                skeleton.classList.add("show");
                skeletonShown = true;
            }
        }, 300);

        // When page is fully loaded
        window.addEventListener("load", () => {
            clearTimeout(skeletonTimer);

            const skeleton = document.querySelector(".skeleton-grid");
            const realContent = document.querySelector(".real-content");

            if (realContent) {
                realContent.classList.remove("hidden");
            }

            if (skeleton) {
                skeleton.style.opacity = "0";
                setTimeout(() => skeleton.remove(), 250);
            }
        });
    </script>

    <script>
const searchInput = document.getElementById("eventSearch");
const filterButtons = document.querySelectorAll(".filter-btn");

function filterEvents() {
    const searchValue = searchInput.value.toLowerCase();
    const activeStatus = document.querySelector(".filter-btn.active").dataset.status;

    document.querySelectorAll(".event-card").forEach(card => {
        const title = card.dataset.title || "";
        const location = card.dataset.location || "";
        const status = card.dataset.status || "";

        const matchesSearch =
            title.includes(searchValue) ||
            location.includes(searchValue);

        const matchesStatus =
            activeStatus === "all" || status === activeStatus;

        if (matchesSearch && matchesStatus) {
            card.style.display = "block";
        } else {
            card.style.display = "none";
        }
    });
}

/* Search input */
searchInput.addEventListener("input", filterEvents);

/* Filter buttons */
filterButtons.forEach(btn => {
    btn.addEventListener("click", () => {
        filterButtons.forEach(b => b.classList.remove("active"));
        btn.classList.add("active");
        filterEvents();
    });
});
</script>

<script>
function updateEmptyStates() {
    const institutionalCards =
        document.querySelectorAll("#institutionalGrid .event-card");

    const organizationalCards =
        document.querySelectorAll("#organizationalGrid .event-card");

    const institutionalVisible =
        Array.from(institutionalCards).some(card =>
            card.style.display !== "none"
        );

    const organizationalVisible =
        Array.from(organizationalCards).some(card =>
            card.style.display !== "none"
        );

    document.getElementById("institutionalEmpty").style.display =
        institutionalVisible ? "none" : "block";

    document.getElementById("organizationalEmpty").style.display =
        organizationalVisible ? "none" : "block";
}

/* Run after page load */
window.addEventListener("load", updateEmptyStates);

/* Run after search/filter */
searchInput.addEventListener("input", updateEmptyStates);
filterButtons.forEach(btn =>
    btn.addEventListener("click", updateEmptyStates)
);
</script>




</body>
</html>
