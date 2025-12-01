<?php
session_start();
if (!isset($_SESSION['id_no'])) {
  header("Location: officerLogin.php");
  exit();
}

$student_id = $_SESSION['id_no'];

$orgConn = new mysqli('localhost', 'root', '', 'orgportal');
if ($orgConn->connect_error) {
  die("Connection failed (orgportal): " . $orgConn->connect_error);
}

/* Load officer info */
$stmt = $orgConn->prepare("SELECT name, signature, position FROM officer WHERE id_no = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$officerName = $result ? $result['name'] : '';
$signaturePath = $result ? $result['signature'] : '';
$officerRole = $result ? $result['position'] : '';
$stmt->close();

/* Load static signatories */
$dean = $orgConn->query("SELECT id_no, name FROM dean LIMIT 1")->fetch_assoc();
$vp   = $orgConn->query("SELECT id_no, name FROM vp LIMIT 1")->fetch_assoc();
$osa  = $orgConn->query("SELECT id_no, name FROM osa LIMIT 1")->fetch_assoc();

$event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
if ($event_id <= 0) {
    die("Invalid event_id");
}

/* Get request_id from practice_db signature flow (same approach as adviser file) */
$practice = new mysqli('localhost', 'root', '', 'practice_db');
if ($practice->connect_error) {
    die("Connection failed (practice_db): " . $practice->connect_error);
}

$getRequestId = $practice->prepare("SELECT request_id FROM event_signature_flow WHERE event_id = ? LIMIT 1");
$getRequestId->bind_param("i", $event_id);
$getRequestId->execute();
$getRequestId->bind_result($request_id);
$getRequestId->fetch();
$getRequestId->close();

if (!$request_id) {
    die("Invalid access: missing request_id for event_id " . htmlspecialchars($event_id));
}

/* Get whether President already signed (so we can show the signed signature if present) */
$presQuery = $practice->prepare("SELECT signatory_id, status FROM event_signature_flow WHERE event_id = ? AND role = 'President' LIMIT 1");
$presQuery->bind_param("i", $event_id);
$presQuery->execute();
$presResult = $presQuery->get_result()->fetch_assoc();
$presQuery->close();

$presidentSigned = false;
$presidentSignedName = "";
$presidentSignedID = "";
$presidentSignedSignature = "";

if ($presResult && $presResult['status'] === 'signed') {
    $presidentSigned = true;
    $presidentSignedID = $presResult['signatory_id'];

    // fetch president details from orgportal
    $getPres = $orgConn->prepare("SELECT name, signature FROM officer WHERE id_no = ?");
    $getPres->bind_param("s", $presidentSignedID);
    $getPres->execute();
    $fetchPres = $getPres->get_result()->fetch_assoc();
    if ($fetchPres) {
        $presidentSignedName = $fetchPres['name'];
        $presidentSignedSignature = $fetchPres['signature'];
    }
    $getPres->close();
}

/* Get event documents to display in list (we will also use a JSON endpoint to fetch list for JS) */
$docStmt = $practice->prepare("\n    SELECT doc_type, file_path, event_type, event_name\n    FROM event_document_files\n    WHERE request_id = ? AND event_id = ?\n");
$docStmt->bind_param("ii", $request_id, $event_id);
$docStmt->execute();
$docRes = $docStmt->get_result();

$eventDocs = [];
$organizationType = null;
$eventName = '';
if ($docRes && $docRes->num_rows > 0) {
    while ($r = $docRes->fetch_assoc()) {
        $eventDocs[] = $r;
        $organizationType = $r['event_type'] ?? $organizationType;
        $eventName = $r['event_name'] ?? $eventName;
    }
}

$docStmt->close();

/* GET Adviser and Program Head chosen for this event */
$chosenQuery = $practice->prepare("\n    SELECT role, signatory_id \n    FROM event_signature_flow \n    WHERE event_id = ? AND request_id = ?\n");
$chosenQuery->bind_param("ii", $event_id, $request_id);
$chosenQuery->execute();
$chosenRes = $chosenQuery->get_result();

$chosenAdviser = null;
$chosenProgramHead = null;

while ($row = $chosenRes->fetch_assoc()) {
    if ($row["role"] === "Adviser")      $chosenAdviser = $row["signatory_id"];
    if ($row["role"] === "Program Head") $chosenProgramHead = $row["signatory_id"];
}
$chosenQuery->close();

/* Get adviser details */
$adviserData = ["name" => "", "id" => ""];
if ($chosenAdviser) {
    $adb = new mysqli("localhost", "root", "", "orgportal");
    if (!$adb->connect_error) {
        $stmt = $adb->prepare("SELECT name FROM adviser WHERE id_no = ?");
        $stmt->bind_param("i", $chosenAdviser);
        $stmt->execute();
        $stmt->bind_result($nm);
        if ($stmt->fetch()) {
            $adviserData["name"] = $nm;
            $adviserData["id"] = $chosenAdviser;
        }
        $stmt->close();
    }
    $adb->close();
}

/* Get Program Head details (table name: programhead) */
$phData = ["name" => "", "id" => ""];
if ($chosenProgramHead) {
    $phdb = new mysqli("localhost", "root", "", "orgportal");
    if (!$phdb->connect_error) {
        $stmt = $phdb->prepare("SELECT name FROM programhead WHERE id_no = ?");
        $stmt->bind_param("i", $chosenProgramHead);
        $stmt->execute();
        $stmt->bind_result($nm);
        if ($stmt->fetch()) {
            $phData["name"] = $nm;
            $phData["id"] = $chosenProgramHead;
        }
        $stmt->close();
    }
    $phdb->close();
}

$eventDetails = null;

$orgDb = new mysqli('localhost', 'root', '', 'orgportal');
if ($orgDb->connect_error) {
    die("Connection failed (orgportal): " . $orgDb->connect_error);
}

if ($organizationType === 'Institutional') {
    $sql = "SELECT * FROM institutional_events WHERE request_id = ? AND event_id = ? LIMIT 1";
} else {
    $sql = "SELECT * FROM organizational_events WHERE request_id = ? AND event_id = ? LIMIT 1";
}

$stmt = $orgDb->prepare($sql);
$stmt->bind_param("ii", $request_id, $event_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res && $res->num_rows > 0) {
    $eventDetails = $res->fetch_assoc();
}

$stmt->close();
$orgDb->close();


?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Officer - Event Request</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
  <script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
  <link rel="stylesheet" href="/officerDashboardCopy/officer/css/e-v-o.css">

</head>
<body>
  <nav>
    <div class="nav-left">
      <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="logo">
    </div>
    <div class="nav-center">
      <a href="#home" onclick="home()">Home</a>
      <a href="GMITSmembers.php">Members</a>
      <a href="#about" onclick="about()">About</a>
    </div>
    <div class="nav-right">
      <a href="#profile" onclick="profile()">Profile</a>
    </div>
  </nav>

  <div class="main-container">
    <h2>Event Request — <?php echo htmlspecialchars($eventName ?: 'Preview'); ?></h2>

    <div class="Documents-box">
      <form id="officerForm" method="POST" action="submit_event_drawn_documents.php" enctype="multipart/form-data">
        <input type="hidden" id="request_id" name="request_id" value="<?= htmlspecialchars($request_id) ?>">
        <input type="hidden" id="event_id" name="event_id" value="<?= htmlspecialchars($event_id) ?>">
        <input type="hidden" name="role" value="President">

        <div class="org-details-flex">
          <div class="org-fields">
            <input type="text" name="event_name" placeholder="Event Name" value="<?php echo htmlspecialchars($eventDetails['event_name'] ?? ''); ?>" readonly>
            <input type="text" name="event_location" placeholder="Event Location" value="<?php echo htmlspecialchars($eventDetails['event_location'] ?? ''); ?>" readonly>
            <input type="time" name="event_time" placeholder="Event Time" value="<?php echo htmlspecialchars($eventDetails['event_time'] ?? ''); ?>" readonly>
            <input type="date" name="event_date" placeholder="Event Date" value="<?php echo htmlspecialchars($eventDetails['event_date'] ?? ''); ?>" readonly>
            <input type="text" name="event_course" placeholder="Course/Department" value="<?php echo htmlspecialchars($eventDetails['event_course'] ?? ''); ?>" readonly>
            <input type="text" name="organization_type" placeholder="Organization Type" value="<?php echo strtoupper($organizationType ?? ''); ?>" readonly>
          </div>
        </div>

        <div class="flex-container">
          <div class="doc-list" id="docList">
            <table>
              <thead><tr><th>Type</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($eventDocs as $doc): ?>
                  <tr>
                    <td><?= htmlspecialchars($doc['doc_type']) ?></td>
                    <td><button type="button" onclick="loadPreview(<?= $request_id ?>, <?= $event_id ?>)">View</button></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="preview-container">
            <div id="docPreview"><p style="color:#888">Select a document to preview and (if you are President) sign/annotate it here.</p></div>
          </div>
        </div>

        <div class="select-approvers-wrapper">
          <h4 style="margin:10px 0 6px 0;">Signatories</h4>
          <div class="select-approvers">
            <!-- PRESIDENT card -->
            <div class="signatory-card">
              <div class="sign-box" id="president-sign-box">
                <?php if ($presidentSigned && !empty($presidentSignedSignature)): ?>
                  <img src="<?= htmlspecialchars($presidentSignedSignature) ?>" alt="President signature">
                <?php elseif ($officerRole === 'President' && !empty($signaturePath)): ?>
                  <img src="<?= htmlspecialchars($signaturePath) ?>" alt="Your signature">
                <?php else: ?>
                  <span>No Signature</span>
                <?php endif; ?>
              </div>

              <div class="sign-info" style="width:100%;">
                <input list="presidentList" id="president_name" name="president_name" placeholder="President"
                  value="<?= $presidentSigned ? htmlspecialchars($presidentSignedName) : (($officerRole === 'President') ? htmlspecialchars($officerName) : '') ?>"
                  <?= ($presidentSigned || $officerRole !== 'President') ? 'readonly' : '' ?> autocomplete="off">
                <input type="hidden" id="president_id" name="president_id"
                  value="<?= $presidentSigned ? htmlspecialchars($presidentSignedID) : (($officerRole === 'President') ? htmlspecialchars($student_id) : '') ?>">
                <datalist id="presidentList"></datalist>
                <div class="role">President</div>
              </div>
            </div>

            <!-- ADVISER card -->
            <div class="signatory-card">
              <div class="sign-box" id="adviser-sign-box"><span>No Signature</span>
              </div>
              <div class="sign-info" style="width:100%;">
                <input list="adviserList" id="adviser_name" name="adviser_name" placeholder="Select Adviser" autocomplete="off" value="<?= htmlspecialchars($adviserData['name']) ?>">
                <input type="hidden" id="adviser_id" name="adviser_id" value="<?= htmlspecialchars($adviserData['id']) ?>">
                <datalist id="adviserList"></datalist>
                <div class="role">Adviser</div>
              </div>
            </div>

            <!-- PROGRAM HEAD card -->
            <div class="signatory-card">
              <div class="sign-box" id="ph-sign-box"><span>No Signature</span></div>
              <div class="sign-info" style="width:100%;">
                <input list="programheadList" id="programhead_name" name="programhead_name" placeholder="Select Program Head" autocomplete="off" value="<?= htmlspecialchars($phData['name']) ?>">
                <input type="hidden" id="programhead_id" name="programhead_id" value="<?= htmlspecialchars($phData['id']) ?>">
                <datalist id="programheadList"></datalist>
                <div class="role">Program Head</div>
              </div>
            </div>

            <!-- DEAN -->
            <div class="signatory-card">
              <div class="sign-box"><span>No Signature</span></div>
              <div class="sign-info" style="width:100%;">
                <input type="text" value="<?= htmlspecialchars($dean['name'] ?? '') ?>" readonly>
                <input type="hidden" id="dean_id" name="dean_id" value="<?= htmlspecialchars($dean['id_no'] ?? '') ?>">
                <div class="role">Dean</div>
              </div>
            </div>

            <!-- OSA -->
            <div class="signatory-card">
              <div class="sign-box"><span>No Signature</span></div>
              <div class="sign-info" style="width:100%;">
                <input type="text" value="<?= htmlspecialchars($osa['name'] ?? '') ?>" readonly>
                <input type="hidden" id="osa_id" name="osa_id" value="<?= htmlspecialchars($osa['id_no'] ?? '') ?>">
                <div class="role">OSA</div>
              </div>
            </div>

            <!-- VP -->
            <div class="signatory-card">
              <div class="sign-box"><span>No Signature</span></div>
              <div class="sign-info" style="width:100%;">
                <input type="text" value="<?= htmlspecialchars($vp['name'] ?? '') ?>" readonly>
                <input type="hidden" id="vp_id" name="vp_id" value="<?= htmlspecialchars($vp['id_no'] ?? '') ?>">
                <div class="role">VP</div>
              </div>
            </div>

          </div>
        </div>

        <div class="button-row">
          <?php if ($officerRole === 'President'): ?>
            <button type="button" id="submitBtn" class="btn primary">Sign & Submit</button>
          <?php else: ?>
            <button type="button" class="btn primary" disabled>Sign & Submit (President only)</button>
          <?php endif; ?>
          <button type="button" id="rejectBtn" class="btn danger">Reject Documents</button>
        </div>
      </form>
    </div>
  </div>

<script>
/* ---------- Document list/preview + annotation ---------- */
let currentPDFPath = null;
let canvasRefs = {}; // pageNumber => canvas
let annotationsStore = {}; // path => { pageNum: dataURL }

function loadPreview(requestId, eventId) {
  console.log("Loading documents for:", requestId, eventId);

  fetch("view_event_documents.php?request_id=" + requestId + "&event_id=" + eventId + "&signatory_id=0")
  .then(res => res.json())
  .then(data => {
    console.log("Loaded docs:", data);

    if (!Array.isArray(data) || data.length === 0) {
      document.getElementById("docPreview").innerHTML ="<p style='color:#888'>No documents found.</p>";
      return;
    }

    let tableHTML = `<table><thead><tr><th>Type</th><th>Action</th></tr></thead><tbody>`;

    data.forEach(doc => {
      let safePath = doc.file_path.replace(/"/g, "&quot;");
      tableHTML += `
        <tr>
          <td>${doc.doc_type}</td>
          <td>
            <button type="button" onclick="previewDoc('${safePath}')">View</button>
          </td>
        </tr>
      `;
    });
    tableHTML += "</tbody></table>";

    document.getElementById("docList").innerHTML = tableHTML;
    document.getElementById("docPreview").innerHTML = "<p style='color:#888'>Select a document to preview it here.</p>";
  })
  .catch(err => {
    console.error("Error loading docs:", err);
    alert("Failed to load documents.");
  });
}


function previewDoc(path) {
  if (currentPDFPath && Object.keys(canvasRefs).length) {
    if (!annotationsStore[currentPDFPath]) annotationsStore[currentPDFPath] = {};
    Object.entries(canvasRefs).forEach(([page, canvas]) => {
      annotationsStore[currentPDFPath][page] = canvas.toDataURL();
    });
  }

  currentPDFPath = path;
  canvasRefs = {};
  const container = document.getElementById('docPreview');
  container.innerHTML = '';

  const ext = path.split('.').pop().toLowerCase();
  if (ext === 'pdf') {
    pdfjsLib.getDocument({ url: path }).promise.then(pdf => {
      for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
        pdf.getPage(pageNum).then(page => {
          const scale = 1.2;
          const viewport = page.getViewport({ scale });

          const wrapper = document.createElement('div');
          wrapper.style.position = 'relative';
          wrapper.style.marginBottom = '18px';

          const pdfCanvas = document.createElement('canvas');
          pdfCanvas.width = viewport.width;
          pdfCanvas.height = viewport.height;
          wrapper.appendChild(pdfCanvas);

          const drawCanvas = document.createElement('canvas');
          drawCanvas.width = viewport.width;
          drawCanvas.height = viewport.height;
          drawCanvas.style.position = 'absolute';
          drawCanvas.style.left = 0;
          drawCanvas.style.top = 0;
          drawCanvas.style.zIndex = 2;
          drawCanvas.style.cursor = 'crosshair';
          wrapper.appendChild(drawCanvas);

          container.appendChild(wrapper);

          const renderContext = { canvasContext: pdfCanvas.getContext('2d'), viewport };
          page.render(renderContext).promise.then(() => {
            const ctx = drawCanvas.getContext('2d');
            let drawing = false;
            drawCanvas.addEventListener('mousedown', (e) => { drawing = true; ctx.beginPath(); });
            drawCanvas.addEventListener('mouseup', () => { drawing = false; ctx.beginPath(); });
            drawCanvas.addEventListener('mouseout', () => { drawing = false; ctx.beginPath(); });
            drawCanvas.addEventListener('mousemove', (e) => {
              if (!drawing) return;
              const rect = drawCanvas.getBoundingClientRect();
              const x = (e.clientX - rect.left) * (drawCanvas.width / rect.width);
              const y = (e.clientY - rect.top) * (drawCanvas.height / rect.height);
              ctx.lineWidth = 2;
              ctx.lineCap = 'round';
              ctx.strokeStyle = '#000';
              ctx.lineTo(x, y);
              ctx.stroke();
              ctx.beginPath();
              ctx.moveTo(x, y);
            });

            const saved = annotationsStore[path] && annotationsStore[path][pageNum];
            if (saved) {
              const img = new Image();
              img.onload = () => ctx.drawImage(img,0,0, drawCanvas.width, drawCanvas.height);
              img.src = saved;
            }

            canvasRefs[pageNum] = drawCanvas;
          });
        });
      }
    }).catch(err => {
      container.innerHTML = '<p style="color:#c00">Failed to load PDF.</p>';
      console.error(err);
    });
  } else {
    container.innerHTML = `<img src="${path}" style="max-width:100%;">`;
  }
}

/* ---------- Submit annotated PDFs to server (President only) ---------- */
document.getElementById('submitBtn')?.addEventListener('click', async () => {
  if ('<?= addslashes($officerRole) ?>' !== 'President') {
    alert('Only the President may sign here.');
    return;
  }

  if (!currentPDFPath) {
    alert('No document selected.');
    return;
  }

  const pageCanvases = annotationsStore[currentPDFPath] ?? {};
  Object.entries(canvasRefs).forEach(([page, c]) => { pageCanvases[page] = c.toDataURL(); });

  if (Object.keys(pageCanvases).length === 0) {
    if (!confirm('No annotations found. Do you still want to submit (will record signature only)?')) return;
  }

  try {
    const existingPdfBytes = await fetch(currentPDFPath).then(r => r.arrayBuffer());
    const pdfDoc = await PDFLib.PDFDocument.load(existingPdfBytes);

    for (const [pageNumStr, dataURL] of Object.entries(pageCanvases)) {
      const pngBytes = await (await fetch(dataURL)).arrayBuffer();
      const pngImage = await pdfDoc.embedPng(pngBytes);
      const pageIndex = parseInt(pageNumStr,10) - 1;
      if (pageIndex < 0 || pageIndex >= pdfDoc.getPageCount()) continue;
      const page = pdfDoc.getPage(pageIndex);
      const { width, height } = page.getSize();
      page.drawImage(pngImage, { x:0, y:0, width: width, height: height });
    }

    const finalPdfBytes = await pdfDoc.save();
    const finalBlob = new Blob([finalPdfBytes], { type: 'application/pdf' });

    const fd = new FormData();
    fd.append('request_id', document.getElementById('request_id').value);
    fd.append('event_id', document.getElementById('event_id').value);
    fd.append('role', 'President');
    fd.append('original_path', currentPDFPath);
    fd.append('final_pdf', finalBlob, (currentPDFPath.split('/').pop() || 'annotated.pdf'));

    const presId = document.getElementById('president_id').value;
    if (presId) fd.append('president_id', presId);

    const res = await fetch('submit_event_drawn_documents.php', { method: 'POST', body: fd });
    const json = await res.json().catch(() => null);
    if (!res.ok) { alert('Submit failed'); console.error('submit error', res.status, json); return; }
    if (json && json.status === 'success') {
      alert('Document(s) submitted successfully.');
      annotationsStore = {}; canvasRefs = {}; currentPDFPath = null;
      document.getElementById('docPreview').innerHTML = '<p style="color:#888">Select a document to preview it here.</p>';
      setTimeout(()=>location.reload(),800);
    } else {
      alert('Server returned an error. Check console for details.'); console.log(json);
    }
  } catch (err) {
    console.error(err); alert('Error while preparing submission: ' + err.message);
  }
});

/* ---------- Reject button ---------- */
document.getElementById('rejectBtn')?.addEventListener('click', function(){
  if (!confirm('Reject and reset submitted documents?')) return;
  const reqId = document.getElementById('request_id').value;
  const evtId = document.getElementById('event_id').value;
  fetch('reject_documents.php', {
    method:'POST',
    body: new URLSearchParams({ request_id: reqId, event_id: evtId })
  })
  .then(r => r.text())
  .then(txt => { alert(txt); location.reload(); })
  .catch(err => { console.error(err); alert('Failed to reject'); });
});

loadDocsList();
</script>
</body>
</html>
<?php
$practice->close();
$orgConn->close();
?>
