<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    header("Location: officer_login.php");
    exit();
}

$user_id = $_SESSION['id_no'];

/* -----------------------------
   DB CONNECTIONS
------------------------------ */
$practice = new mysqli("localhost", "root", "", "practice_db");
$orgportal = new mysqli("localhost", "root", "", "orgportal");

if ($practice->connect_error || $orgportal->connect_error) {
    die("Database connection failed");
}

/* -----------------------------
   GET request_id
------------------------------ */
$org_id = intval($_GET['org_id'] ?? 0);
if ($org_id <= 0) {
    die("Invalid org_id");
}

$query = $orgportal->prepare("
    SELECT name, organization FROM officer WHERE id_no = ?
    UNION
    SELECT name, organization FROM adviser WHERE id_no = ?
    LIMIT 1
");

$query->bind_param("ss", $user_id, $user_id);
$query->execute();
$result = $query->get_result();
$data = $result->fetch_assoc();
$query->close();

$name = $data['name'] ?? null;
$organization = $data['organization'] ?? null;

/* Get latest request_id for this org */
$stmt = $practice->prepare("
    SELECT request_id
    FROM document_files
    WHERE org_id = ?
    ORDER BY request_id DESC
    LIMIT 1
");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$stmt->bind_result($request_id);
$stmt->fetch();
$stmt->close();

if (!$request_id) {
    die("No document request found for this organization.");
}

/* -----------------------------
   FETCH DOCUMENTS
------------------------------ */
$docStmt = $practice->prepare("
    SELECT doc_type, file_path, org_code, request_type, organization_type
    FROM document_files
    WHERE request_id = ?
");
$docStmt->bind_param("i", $request_id);
$docStmt->execute();
$docRes = $docStmt->get_result();

$documents = [];
$org_code = $requestType = $orgType = null;

while ($row = $docRes->fetch_assoc()) {
    $documents[] = $row;
    $org_code = $row['org_code'];
    $requestType = $row['request_type'];
    $orgType = $row['organization_type'];
}
$docStmt->close();

/* -----------------------------
   FETCH SIGNATORY FLOW
------------------------------ */
$signStmt = $practice->prepare("
    SELECT role, signatory_id, status, signed_at
    FROM signature_flow
    WHERE request_id = ?
    ORDER BY sequence_order
");
$signStmt->bind_param("i", $request_id);
$signStmt->execute();
$signRes = $signStmt->get_result();

$signatories = [];
while ($row = $signRes->fetch_assoc()) {
    $signatories[$row['role']] = $row;
}
$signStmt->close();

/* -----------------------------
   HELPERS
------------------------------ */
function roleTable($role) {
    return match ($role) {
        "President" => "officer",
        "Adviser" => "adviser",
        "Program Head" => "adviser",
        "Dean" => "dean",
        "VP" => "vp",
        "OSA" => "osa",
        default => null
    };
}

function getNameAndSignature($db, $role, $id) {
    $table = roleTable($role);
    if (!$table || !$id) return [null, null];

    $stmt = $db->prepare("SELECT name, signature FROM $table WHERE id_no = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return [$res['name'] ?? null, $res['signature'] ?? null];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Document Status</title>
    <link rel="stylesheet" href="/officerDashboardCopy/create_event/css/event_status.css">
    <link rel="stylesheet" href="/userHomeCopy/UserHome/css/nav.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<header class="top-nav">
    <div class="top-nav-left">
        <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="top-logo">
    </div>

    <div class="top-nav-right">
        <div class="profile-info">
            <h3><?php echo htmlspecialchars($user_id); ?></h3>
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

        <h2>Document Status Overview</h2>

        <div class="flex-container">

            <div class="doc-list">
                <?php foreach ($documents as $doc): ?>
                    <div class="doc-item" onclick="loadPDF('<?= $doc['file_path'] ?>')">
                        <?= htmlspecialchars($doc['doc_type']) ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="docPreview" class="preview-container">
                <p>Select a document to preview</p>
            </div>

        </div>

        <h3>Signatory Progress</h3>

        <div class="select-approvers">

            <?php
            $roles = ["President", "Adviser", "Dean", "VP", "OSA"];

            if ($orgType === "Academic" || $orgType === "Department") {
                $roles = ["President", "Adviser", "Program Head", "Dean", "VP", "OSA"];
            }

            foreach ($roles as $role):

                $s = $signatories[$role] ?? null;
                $signed = ($s && $s['status'] === 'signed');

                $name = "Pending";
                $signature = null;
                $date = "Not signed";

                if ($signed) {
                    [$name, $signature] = getNameAndSignature(
                        $orgportal,
                        $role,
                        $s['signatory_id']
                    );
                    $date = !empty($s['signed_at'])
                    ? date("M d, Y h:i A", strtotime($s['signed_at']))
                    : "Not signed";
                }
            ?>
            <div class="signatory-box">
                <div class="signature-placeholder <?= $signed ? 'signed' : 'pending' ?>">
                    <?php if ($signature): ?>
                        <img src="<?= htmlspecialchars($signature) ?>">
                    <?php else: ?>
                        <span>Pending</span>
                    <?php endif; ?>
                </div>

                <div class="input-group">
                    <input type="text" value="<?= htmlspecialchars($name) ?>" readonly>
                    <small><?= $date ?></small>
                    <h4><?= $role ?></h4>
                </div>
            </div>
        <?php endforeach; ?>

    </div>

</div>

<script>
function loadPDF(path) {
    pdfjsLib.getDocument(path).promise.then(pdf => {
        const container = document.getElementById("docPreview");
        container.innerHTML = "";
        for (let i = 1; i <= pdf.numPages; i++) {
            pdf.getPage(i).then(page => {
                const viewport = page.getViewport({scale:1});
                const canvas = document.createElement("canvas");
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                container.appendChild(canvas);
                page.render({
                    canvasContext: canvas.getContext("2d"),
                    viewport
                });
            });
        }
    });
}
</script>

</body>
</html>
