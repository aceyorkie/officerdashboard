<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    header("Location: officerLogin.php");
    exit();
}

$officer_id = $_SESSION['id_no'];

$orgportal = new mysqli("localhost", "root", "", "orgportal");

if ($orgportal->connect_error) {
    die("Connection failed (orgportal)");
}

$id_no = $_SESSION['id_no'];

$stmt = $orgportal->prepare("
    SELECT name FROM officer WHERE id_no = ?
    UNION
    SELECT name FROM adviser WHERE id_no = ?
    LIMIT 1
");

$userType = '';
$organization = '';

$orgQuery = $orgportal->prepare("SELECT organization FROM officer WHERE id_no = ?");
$orgQuery->bind_param("s", $id_no);
$orgQuery->execute();
$orgQuery->bind_result($organization);
if ($orgQuery->fetch()) {
    $userType = 'officer';
}
$orgQuery->close();

if (empty($organization)) {
    $orgQuery = $orgportal->prepare("SELECT organization FROM adviser WHERE id_no = ?");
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

$stmt->bind_param("ss", $id_no, $id_no);
$stmt->execute();
$result = $stmt->get_result();

$name = null;
if ($row = $result->fetch_assoc()) {
    $name = $row['name'];
}

$stmt = $orgportal->prepare(
    "SELECT organization FROM officer WHERE id_no = ?"
);
$stmt->bind_param("s", $officer_id);
$stmt->execute();
$stmt->bind_result($org_code);
$stmt->fetch();
$stmt->close();

$stmt = $orgportal->prepare(
    "SELECT organization FROM adviser WHERE id_no = ?"
);
$stmt->bind_param("s", $officer_id);
$stmt->execute();
$stmt->bind_result($org_code);
$stmt->fetch();
$stmt->close();

if (empty($org_code)) {
    die("No organization found for this officer.");
}

$conn = new mysqli("localhost", "root", "", "practice_db");
if ($conn->connect_error) {
    die("Connection failed (practice_db)");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archive</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"/>
    <link rel="stylesheet" href="/userHomeCopy/UserHome/css/nav.css">
    <link rel="stylesheet" href="/officerDashboardCopy/archives/archive.css">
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

        <h2>Accreditation & Re-Accreditation</h2>

        <input class="search" type="text" id="accredSearch" placeholder="Search accreditation documents...">


        <table class="archive-table" id="accredTable">
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Type</th>
                    <th>Request</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "
                SELECT file_name, file_path, doc_type, uploaded_at, request_type
                FROM document_files
                WHERE org_code = ?
                AND request_type IN ('Accreditation', 'Re-Accreditation')
                ORDER BY uploaded_at DESC
                ";

                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $org_code);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 0) {
                    echo '<tr><td colspan="5">No archived documents found.</td></tr>';
                }

                while ($row = $result->fetch_assoc()):
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['file_name']) ?></td>
                    <td><?= htmlspecialchars($row['doc_type']) ?></td>
                    <td><?= htmlspecialchars($row['request_type']) ?></td>
                    <td><?= date("M d, Y", strtotime($row['uploaded_at'])) ?></td>
                    <td>
                        <?php
                        $baseUrl = "http://localhost/officerDashboardCopy/create_org/";
                        $fileUrl = $baseUrl . ltrim($row['file_path'], '/');
                        ?>
                        <a href="<?= htmlspecialchars($fileUrl) ?>" target="_blank">View</a>
                    </td>
                </tr>
                <?php endwhile; ?>

            </tbody>
        </table>

        <div class="pagination" id="accredPagination"></div>

        <h2>Events Archive</h2>

        <input class="search" type="text" id="eventSearch" placeholder="Search events...">

        <select class="filter" id="eventTypeFilter">
            <option value="">All Event Types</option>
            <option value="Institutional">Institutional</option>
            <option value="Organizational">Organizational</option>
        </select>

        <table class="archive-table" id="eventTable">
            <thead>
                <tr>
                    <th>Event Name</th>
                    <th>Event Type</th>
                    <th>Document</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "
                SELECT 
                    edf.file_name,
                    edf.file_path,
                    edf.uploaded_at,
                    ev.event_name,
                    ev.event_type
                FROM practice_db.event_document_files edf
                INNER JOIN (
                    SELECT 
                        event_id,
                        event_name,
                        organization,
                        'Institutional' AS event_type
                    FROM orgportal.institutional_events
                    WHERE status = 'approved'

                    UNION ALL

                    SELECT 
                        event_id,
                        event_name,
                        organization,
                        'Organizational' AS event_type
                    FROM orgportal.organizational_events
                    WHERE status = 'approved'
                ) ev ON ev.event_id = edf.event_id
                WHERE ev.organization = ?
                ORDER BY edf.uploaded_at DESC
                ";


                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $org_code);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 0) {
                    echo '<tr><td colspan="5">No archived event documents found.</td></tr>';
                }

                while ($row = $result->fetch_assoc()):
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['event_name']) ?></td>
                    <td><?= htmlspecialchars($row['event_type']) ?></td>
                    <td><?= htmlspecialchars($row['file_name']) ?></td>
                    <td><?= date("M d, Y", strtotime($row['uploaded_at'])) ?></td>
                    <td>
                        <?php
                        $baseUrl = "http://localhost/officerDashboardCopy/create_event/";
                        $fileUrl = $baseUrl . ltrim($row['file_path'], '/');
                        ?>
                        <a href="<?= htmlspecialchars($fileUrl) ?>" target="_blank">View</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="pagination" id="eventPagination"></div>

    </div>

    <script>
        function filterTable(inputId, tableId) {
            const input = document.getElementById(inputId).value.toLowerCase();
            const rows = document.querySelectorAll(`#${tableId} tbody tr`);

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.classList.toggle("filtered-out", !text.includes(input));
            });
        }

        // Accreditation search
        document.getElementById("accredSearch").addEventListener("keyup", () => {
            filterTable("accredSearch", "accredTable");
        });

        // Events search
        document.getElementById("eventSearch").addEventListener("keyup", () => {
            filterTable("eventSearch", "eventTable");
        });

        // Event type filter
        document.getElementById("eventTypeFilter").addEventListener("change", function () {
            const type = this.value.toLowerCase();
            const rows = document.querySelectorAll("#eventTable tbody tr");

            rows.forEach(row => {
                const eventType = row.cells[1].innerText.toLowerCase();
                row.classList.toggle("filtered-out", type && eventType !== type);
            });
        });
    </script>

<script>
function paginateTable(tableId, paginationId, rowsPerPage = 5) {
    const table = document.getElementById(tableId);
    const pagination = document.getElementById(paginationId);
    const rows = Array.from(table.querySelectorAll("tbody tr"));

    let currentPage = 1;

    function getVisibleRows() {
        return rows.filter(row => !row.classList.contains("filtered-out"));
    }

    function renderPage(page) {
        const visibleRows = getVisibleRows();
        const start = (page - 1) * rowsPerPage;
        const end = start + rowsPerPage;

        rows.forEach(row => row.style.display = "none");

        visibleRows.slice(start, end).forEach(row => {
            row.style.display = "";
        });

        renderPagination(visibleRows.length, page);
    }

    function renderPagination(totalRows, page) {
        pagination.innerHTML = "";
        const totalPages = Math.ceil(totalRows / rowsPerPage);

        if (totalPages <= 1) return;

        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement("button");
            btn.textContent = i;
            btn.classList.toggle("active", i === page);
            btn.onclick = () => {
                currentPage = i;
                renderPage(i);
            };
            pagination.appendChild(btn);
        }
    }

    renderPage(currentPage);

    return () => {
        currentPage = 1;
        renderPage(currentPage);
    };
}
</script>


    <script>
        const resetAccredPagination = paginateTable("accredTable", "accredPagination", 5);
        const resetEventPagination  = paginateTable("eventTable", "eventPagination", 5);

        // Re-paginate when searching
        document.getElementById("accredSearch").addEventListener("keyup", resetAccredPagination);
        document.getElementById("eventSearch").addEventListener("keyup", resetEventPagination);

        // Re-paginate when filtering
        document.getElementById("eventTypeFilter").addEventListener("change", resetEventPagination);
    </script>


</body>
</html>