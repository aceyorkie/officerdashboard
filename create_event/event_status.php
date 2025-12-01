<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    header("Location: officer_login.php");
    exit();
}

$officer_id = $_SESSION['id_no'];

$orgDb = new mysqli("localhost", "root", "", "orgportal");
if ($orgDb->connect_error) die("DB Error: " . $orgDb->connect_error);

$officerQuery = $orgDb->prepare("SELECT name, organization FROM officer WHERE id_no = ?");
$officerQuery->bind_param("s", $officer_id);
$officerQuery->execute();
$officerData = $officerQuery->get_result()->fetch_assoc();
$officerQuery->close();

$officerName = $officerData["name"];

$event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
if ($event_id <= 0) die("Invalid event_id");

$practice = new mysqli("localhost", "root", "", "practice_db");
if ($practice->connect_error) die("DB Error: " . $practice->connect_error);

$getRequest = $practice->prepare("SELECT request_id FROM event_signature_flow WHERE event_id = ? LIMIT 1");
$getRequest->bind_param("i", $event_id);
$getRequest->execute();
$getRequest->bind_result($request_id);
$getRequest->fetch();
$getRequest->close();

if (!$request_id) die("No request found");

$docQuery = $practice->prepare("
    SELECT doc_type, file_path, event_type, event_name
    FROM event_document_files
    WHERE request_id = ? AND event_id = ?
");
$docQuery->bind_param("ii", $request_id, $event_id);
$docQuery->execute();
$docsResult = $docQuery->get_result();

$documents = [];
$eventType = "";
$eventName = "";
while ($row = $docsResult->fetch_assoc()) {
    $documents[] = $row;
    $eventType = $row["event_type"];
    $eventName = $row["event_name"];
}
$docQuery->close();

$eventDetails = null;
if ($eventType === "Institutional") {
    $eventSql = "SELECT * FROM institutional_events WHERE event_id = ? LIMIT 1";
} else {
    $eventSql = "SELECT * FROM organizational_events WHERE event_id = ? LIMIT 1";
}

$eventStmt = $orgDb->prepare($eventSql);
$eventStmt->bind_param("i", $event_id);
$eventStmt->execute();
$eventDetails = $eventStmt->get_result()->fetch_assoc();
$eventStmt->close();

$signSql = $practice->prepare("
    SELECT role, signatory_id, status, signed_at
    FROM event_signature_flow
    WHERE event_id = ?
");
$signSql->bind_param("i", $event_id);
$signSql->execute();
$signResult = $signSql->get_result();

$sign = [];
while ($row = $signResult->fetch_assoc()) {
    $sign[$row['role']] = $row;
}
$signSql->close();

function getRoleTable($role) {
    switch ($role) {
        case "President": return "officer";
        case "Adviser": return "adviser";
        case "Program Head": return "programhead";
        case "Dean": return "dean";
        case "OSA": return "osa";
        case "VP":
        case "VP Director": return "vp";
        default: return null;
    }
}

function getNameByRole($role, $idno) {
    $table = getRoleTable($role);
    if (!$table) return "Unknown";

    $db = new mysqli("localhost", "root", "", "orgportal");
    $stmt = $db->prepare("SELECT name FROM $table WHERE id_no = ?");
    $stmt->bind_param("s", $idno);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $db->close();
    return $res ? $res['name'] : "Unknown";
}

function getSignatureForRole($role, $idno) {
    $table = getRoleTable($role);
    if (!$table) return null;

    $db = new mysqli("localhost", "root", "", "orgportal");
    $stmt = $db->prepare("SELECT signature FROM $table WHERE id_no = ?");
    $stmt->bind_param("s", $idno);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $db->close();
    return $res ? $res['signature'] : null;
}

?>
<!DOCTYPE html>
<html>
<head>
<title>Event Status</title>
<link rel="stylesheet" href="/officerDashboardCopy/create_event/css/event_status.css">

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>

</head>

<body>
<nav>
    <div class="nav-left">
        <img src="/officerDashboardCopy/greetings/umdc-logo.png" class="logo">
    </div>
    <div class="nav-center">
        <a>Home</a>
        <a>Members</a>
        <a>Events</a>
        <a>About</a>
    </div>
    <div class="nav-right">
        <a>Profile</a>
    </div>
</nav>

<div class="main-container">

<h2>Event Status Overview</h2>

<div class="org-details-flex">
    <div class="org-fields">

        <div class="field-group">
            <label>Event Name</label>
            <input type="text" value="<?= $eventDetails['event_name'] ?>" readonly>
        </div>

        <div class="field-group">
            <label>Location</label>
            <input type="text" value="<?= $eventDetails['event_location'] ?>" readonly>
        </div>

        <div class="field-group">
            <label>Time</label>
            <input type="time" value="<?= $eventDetails['event_time'] ?>" readonly>
        </div>

        <div class="field-group">
            <label>Date</label>
            <input type="date" value="<?= $eventDetails['event_date'] ?>" readonly>
        </div>

        <div class="field-group">
            <label>Course / Department</label>
            <input type="text" value="<?= $eventDetails['event_course'] ?>" readonly>
        </div>

        <div class="field-group">
            <label>Event Type</label>
            <input type="text" value="<?= strtoupper($eventType) ?>" readonly>
        </div>

    </div>
</div>

<div class="flex-container">

    <div id="docList" class="doc-list">
        <?php foreach ($documents as $doc): ?>
            <div class="doc-item" onclick="loadPDF('<?= $doc['file_path'] ?>')">
                <?= htmlspecialchars($doc['doc_type']) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="docPreview" class="preview-container">
        <p style="color:#777;">Click a document to preview</p>
    </div>

</div>

<!-- SIGNATORY PROGRESS -->
<div class="select-approvers-wrapper">
<h4>Signatory Progress</h4>

<div class="select-approvers">

<?php
// Default order
$roles = ["President","Adviser","Program Head","Dean","OSA","VP"];

// Hide Program Head if institutional
if (strtolower($eventType) === "institutional") {
    $roles = ["President","Adviser","Dean","OSA","VP"];
}

foreach ($roles as $role):

    $s = $sign[$role] ?? null;

    $signed = ($s && $s["status"] === "signed");
    $signatory_id = $s["signatory_id"] ?? null;

    // Signature image
    $signature = $signed ? getSignatureForRole($role, $signatory_id) : null;

    // Signatory name
    $signedName = $signed ? getNameByRole($role, $signatory_id) : "Pending";

    // Date signed
    $dateSigned = $signed ? date("M d, Y h:i A", strtotime($s["signed_at"])) : "Not yet signed";
?>
<div class="signatory-box">

    <div class="signature-placeholder <?= $signed ? 'signed' : 'not-signed' ?>">
        <?php if ($signature): ?>
            <img src="<?= htmlspecialchars($signature) ?>">
        <?php else: ?>
            <span>Not Signed</span>
        <?php endif; ?>
    </div>

    <div class="input-group">
        <input type="text" value="<?= htmlspecialchars($signedName) ?>" readonly>
        <small><?= $dateSigned ?></small>
        <h4><?= htmlspecialchars($role) ?></h4>
    </div>

</div>
<?php endforeach; ?>

</div>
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
                const ctx = canvas.getContext("2d");
                canvas.height = viewport.height;
                canvas.width = viewport.width;
                container.appendChild(canvas);

                page.render({canvasContext:ctx, viewport});
            });
        }
    });
}
</script>

</body>
</html>
