<?php
session_start();

if (!isset($_SESSION['id_no'])) {
    header("Location: officer_login.php");
    exit();
}

$officer_id = $_SESSION['id_no'];

$orgDb = new mysqli("localhost", "root", "", "orgportal");
if ($orgDb->connect_error) die("DB Error: " . $orgDb->connect_error);

$query = $orgDb->prepare("
    SELECT name, organization FROM officer WHERE id_no = ?
    UNION
    SELECT name, organization FROM adviser WHERE id_no = ?
    LIMIT 1
");

$query->bind_param("ss", $officer_id, $officer_id);
$query->execute();
$result = $query->get_result();
$data = $result->fetch_assoc();
$query->close();

$name = $data['name'] ?? null;
$organization = $data['organization'] ?? null;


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

// 🔴 Fetch rejection comment if rejected
$rejectionComment = null;
$rejectedByRole = null;
$rejectedAt = null;

if (!empty($eventDetails['status']) && $eventDetails['status'] === 'rejected') {
    $rejStmt = $orgDb->prepare("
        SELECT role, comment, rejected_at
        FROM event_rejections
        WHERE request_id = ? AND event_id = ?
        ORDER BY rejected_at DESC
        LIMIT 1
    ");
    $rejStmt->bind_param("ii", $request_id, $event_id);
    $rejStmt->execute();
    $rejStmt->bind_result($rejectedByRole, $rejectionComment, $rejectedAt);
    $rejStmt->fetch();
    $rejStmt->close();
}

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
    <link rel="stylesheet" href="/userHomeCopy/UserHome/css/nav.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf-lib/1.17.1/pdf-lib.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <header class="top-nav">
        <div class="top-nav-left">
            <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="top-logo">
        </div>

        <div class="top-nav-right">
            <div class="profile-info">
                <h3><?php echo htmlspecialchars($officer_id); ?></h3>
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

            <?php if ($rejectionComment): ?>
                <div class="rejection-box">
                    <div class="rejection-header">
                        <h3>Document Rejected</h3>
                    </div>

                    <div class="rejection-meta">
                        <span><strong>Rejected by:</strong> <?= htmlspecialchars($rejectedByRole) ?></span>
                        <?php if ($rejectedAt): ?>
                            <span class="rejection-date">
                                <?= date("M d, Y h:i A", strtotime($rejectedAt)) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="rejection-message">
                        <?= nl2br(htmlspecialchars($rejectionComment)) ?>
                    </div>
                </div>
            <?php endif; ?>

            <button onclick="generateSignedPDF()" class="print-btn">
                Print Signed PDF
            </button>
        </div>
    </div>

    <script>
        let currentPDFPath = null;

        function loadPDF(path) {
            currentPDFPath = path;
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

    <script>
    async function generateSignedPDF() {

        if (!currentPDFPath) {
            alert("Please select a document first.");
            return;
        }

        // Load original uploaded PDF
        const existingPdfBytes = await fetch(currentPDFPath).then(res => res.arrayBuffer());
        const pdfDoc = await PDFLib.PDFDocument.load(existingPdfBytes);

        // Add a new blank page for signatures
        const sigPage = pdfDoc.addPage([595, 842]); // A4 size
        const font = await pdfDoc.embedFont(PDFLib.StandardFonts.Helvetica);

        const signatures = document.querySelectorAll(".signatory-box");

        // Title
        sigPage.drawText("SIGNATORY PANEL", {
            x: 200,
            y: 800,
            size: 18,
            font
        });

        // Starting position
        let x = 50;
        let y = 720;

        for (let sigBox of signatures) {

            const imgTag = sigBox.querySelector(".signature-placeholder img");
            const nameTag = sigBox.querySelector(".input-group input");
            const roleTag = sigBox.querySelector(".input-group h4");

            const name = nameTag ? nameTag.value : "Unknown";
            const role = roleTag ? roleTag.innerText : "Role";

            // Only signed
            if (!imgTag) continue;

            // Embed signature image
            const signatureBytes = await fetch(imgTag.src).then(res => res.arrayBuffer());
            const signatureImage = await pdfDoc.embedPng(signatureBytes);

            const sigWidth = 130;
            const sigHeight = (signatureImage.height / signatureImage.width) * sigWidth;

            // Draw signature image
            sigPage.drawImage(signatureImage, {
                x: x,
                y: y,
                width: sigWidth,
                height: sigHeight
            });

            // Draw name
            sigPage.drawText(name, {
                x: x,
                y: y - 18,
                size: 12,
                font
            });

            // Draw role
            sigPage.drawText(role, {
                x: x,
                y: y - 35,
                size: 11,
                font
            });

            // Move right for next signature
            x += 180;

            // If row full, move to next line
            if (x > 500) {
                x = 50;
                y -= 150;
            }
        }

        // Save final PDF
        const pdfBytes = await pdfDoc.save();
        const blob = new Blob([pdfBytes], { type: "application/pdf" });
        const url = URL.createObjectURL(blob);

        const win = window.open(url, "_blank");
        win.onload = () => win.print();
    }
    </script>


</body>
</html>
