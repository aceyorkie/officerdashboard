<?php
session_start();

if (!isset($_SESSION['id_no'])) {
  header("Location: adviser_login.php");
  exit();
}

$adviser_id = $_SESSION['id_no'];

$adviserDb = new mysqli('localhost', 'root', '', 'orgportal');
if ($adviserDb->connect_error) {
  die("Connection failed (adviser): " . $adviserDb->connect_error);
}

$checkSig = $adviserDb->prepare("SELECT signature FROM adviser WHERE id_no = ?");
$checkSig->bind_param("i", $adviser_id);
$checkSig->execute();
$sigResult = $checkSig->get_result()->fetch_assoc();
$adviserSignature = !empty($sigResult['signature']) ? $sigResult['signature'] : null;
$checkSig->close();

$id_no = $adviser_id; 
$adviserSql = "SELECT id_no, name, department, signature FROM adviser WHERE id_no = ?";
$adviserStmt = $adviserDb->prepare($adviserSql);
$adviserStmt->bind_param("i", $id_no);
$adviserStmt->execute();
$adviserResult = $adviserStmt->get_result();
$adviser = $adviserResult->fetch_assoc();
$adviserStmt->close();

$dean_query = "SELECT id_no, name FROM dean LIMIT 1";
$dean_result = $adviserDb->query($dean_query);
$dean = $dean_result->fetch_assoc();

$vp_query = "SELECT id_no, name FROM vp LIMIT 1";
$vp_result = $adviserDb->query($vp_query);
$vp = $vp_result->fetch_assoc();

$osa_query = "SELECT id_no, name FROM osa LIMIT 1";
$osa_result = $adviserDb->query($osa_query);
$osa = $osa_result->fetch_assoc();

$practice = new mysqli("localhost", "root", "", "practice_db");
if ($practice->connect_error) {
    die("Practice DB connection failed: " . $practice->connect_error);
}

$org_id = $_GET['org_id'] ?? null;

if (!$org_id) {
    die("Invalid access: missing org_id");
}

$getRequest = $practice->prepare("
    SELECT request_id
    FROM document_files
    WHERE org_id = ?
    ORDER BY request_id DESC
    LIMIT 1
");
$getRequest->bind_param("i", $org_id);
$getRequest->execute();
$getRequest->bind_result($request_id);
$getRequest->fetch();
$getRequest->close();

if (!$request_id) {
    die("No documents found for this organization.");
}

$presQuery = $practice->prepare("SELECT signatory_id, status FROM signature_flow WHERE request_id = ? AND role = 'President' LIMIT 1");
$presQuery->bind_param("i", $request_id);
$presQuery->execute();
$presResult = $presQuery->get_result()->fetch_assoc();
$presQuery->close();

$presidentSigned = false;
$presidentSignedName = "";
$presidentSignedID = "";
$presidentSignedSignature = "";

if ($presResult && $presResult['status'] === 'signed') {
    $presidentSigned = true;
    $presidentID = $presResult['signatory_id'];

    // Load details from orgportal
    $org = new mysqli("localhost", "root", "", "orgportal");
    $getPres = $org->prepare("SELECT name, signature FROM officer WHERE id_no = ?");
    $getPres->bind_param("s", $presidentID);
    $getPres->execute();
    $fetchPres = $getPres->get_result()->fetch_assoc();

    if ($fetchPres) {
        $presidentSignedName = $fetchPres['name'];
        $presidentSignedID = $presidentID;
        $presidentSignedSignature = $fetchPres['signature'];
    }

    $getPres->close();
    $org->close();
}

$orgDb = new mysqli('localhost', 'root', '', 'orgportal');
if ($orgDb->connect_error) {
    die("Connection failed (orgportal): " . $orgDb->connect_error);
}

$orgQuery = $practice->prepare("
    SELECT org_code, request_type, organization_type
    FROM document_files
    WHERE org_id = ?
    LIMIT 1
");
$orgQuery->bind_param("i", $org_id);
$orgQuery->execute();
$orgInfo = $orgQuery->get_result()->fetch_assoc();
$orgQuery->close();

$orgCode          = $orgInfo['org_code'] ?? null;
$requestType      = $orgInfo['request_type'] ?? null;
$organizationType = $orgInfo['organization_type'] ?? null;

$orgData = null;

if ($orgCode) {

  if ($organizationType === 'Academic') {

    // Academic org → dtp_organization
    $stmt = $orgDb->prepare("
        SELECT org_name, org_code, org_description, org_course, org_logo
        FROM dtp_organization
        WHERE org_code = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $orgCode);

  } elseif ($organizationType === "Non-Academic"){

      // Non-academic org → nonacad_organization
      $stmt = $orgDb->prepare("
          SELECT org_name, org_code, org_description, org_logo
          FROM nonacad_organization
          WHERE org_code = ?
          LIMIT 1
      ");
      $stmt->bind_param("s", $orgCode);
  } elseif ($organizationType === "Department") {
    $stmt = $orgDb->prepare("
        SELECT dept_name AS org_name, dept_code AS org_code, 
               dept_description AS org_description, dept_logo AS org_logo 
        FROM department 
        WHERE dept_code = ?
    ");
    $stmt->bind_param("s", $orgCode);
  }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $orgData = $result->fetch_assoc();
    }

    $stmt->close();
}

$currentRole = "Adviser";

$roleCheck = $practice->prepare("
    SELECT role 
    FROM signature_flow 
    WHERE request_id = ? AND signatory_id = ? AND status = 'pending'
    ORDER BY sequence_order ASC
    LIMIT 1
");
$roleCheck->bind_param("ii", $request_id, $adviser_id);
$roleCheck->execute();
$roleCheck->bind_result($nextRole);
$roleCheck->fetch();
$roleCheck->close();

if (!empty($nextRole)) {
    $currentRole = $nextRole;
}

$adviserSigned = false;
$adviserIsCurrent = false;
$adviserFinalSignature = "";
$adviserPreviewSignature = "";
$adviserSignedName = "";

$advFlow = $practice->prepare("
    SELECT status, signatory_id
    FROM signature_flow
    WHERE request_id = ? AND role = 'Adviser'
    LIMIT 1
");
$advFlow->bind_param("i", $request_id);
$advFlow->execute();
$advRow = $advFlow->get_result()->fetch_assoc();
$advFlow->close();

if ($advRow) {

    // Load the ACTUAL adviser assigned in signature_flow
    $advUserStmt = $orgDb->prepare("
        SELECT name, signature
        FROM adviser
        WHERE id_no = ?
        LIMIT 1
    ");
    $advUserStmt->bind_param("i", $advRow['signatory_id']);
    $advUserStmt->execute();
    $advUserStmt->bind_result($adviserSignedName, $adviserPreviewSignature);
    $advUserStmt->fetch();
    $advUserStmt->close();

    if ($advRow['status'] === 'signed') {
        $adviserSigned = true;
        $adviserFinalSignature = $adviserPreviewSignature;
    }

    if (
        $advRow['status'] === 'pending' &&
        $advRow['signatory_id'] == $adviser_id &&
        $currentRole === 'Adviser'
    ) {
        $adviserIsCurrent = true;
    }
}

$programHeadName = "";
$programHeadID   = "";

if ($organizationType === "Academic" || $organizationType === "Department") {

    $phQuery = $practice->prepare("
        SELECT signatory_id 
        FROM signature_flow 
        WHERE request_id = ? AND role = 'Program Head'
        LIMIT 1
    ");
    $phQuery->bind_param("i", $request_id);
    $phQuery->execute();
    $phQuery->bind_result($ph_id);
    $phQuery->fetch();
    $phQuery->close();

    if (!empty($ph_id)) {
        $phStmt = $orgDb->prepare("SELECT name FROM adviser WHERE id_no = ?");
        $phStmt->bind_param("i", $ph_id);
        $phStmt->execute();
        $phStmt->bind_result($name);

        if ($phStmt->fetch()) {
            $programHeadName = $name;
            $programHeadID   = $ph_id;
        }
        $phStmt->close();
    }
}

$programHeadSigned = false;
$programHeadIsCurrent = false;
$programHeadFinalSignature = "";
$programHeadPreviewSignature = "";

$phFlow = $practice->prepare("
    SELECT status, signatory_id
    FROM signature_flow
    WHERE request_id = ? AND role = 'Program Head'
    LIMIT 1
");
$phFlow->bind_param("i", $request_id);
$phFlow->execute();
$phRow = $phFlow->get_result()->fetch_assoc();
$phFlow->close();

if ($phRow) {
    // Always fetch preview signature from adviser table
    if (!empty($phRow['signatory_id'])) {
        $sigStmt = $orgDb->prepare("
            SELECT signature 
            FROM adviser 
            WHERE id_no = ?
        ");
        $sigStmt->bind_param("i", $phRow['signatory_id']);
        $sigStmt->execute();
        $sigStmt->bind_result($programHeadPreviewSignature);
        $sigStmt->fetch();
        $sigStmt->close();
    }

    if ($phRow['status'] === 'signed') {
        $programHeadSigned = true;
        $programHeadFinalSignature = $programHeadPreviewSignature;
    }

    if ($phRow['status'] === 'pending' && $phRow['signatory_id'] == $adviser_id && $currentRole === 'Program Head') {
        $programHeadIsCurrent = true;
    }
}

$orgDb->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Adviser Signatory Dashboard</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@2.3.2/dist/signature_pad.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
    <script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
    <link rel="stylesheet" href="/officerDashboardCopy/create_org/request.css">
</head>
<style>
  #docPreview {
    max-height: 600px;  
    overflow-y: auto; 
    padding: 10px;
    border: 1px solid #ccc;
    background: #f9f9f9;
  }

  #docPreview canvas {
    display: block;
    margin-bottom: 20px;
    max-width: 100%;
  }
</style>

<body>
  <nav>
    <div class="nav-left">
      <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="logo">
    </div>
    <div class="nav-center">
      <a href="#home" onclick="home()">Home</a>
      <a href="#members" onclick="members()">Members</a>
      <a href="#requests" onclick="requests()">Requests</a>
      <a href="#about" onclick="about()">About</a>
    </div>
    <div class="nav-right">
      <a href="#profile" onclick="profile()">Profile</a>
    </div>
  </nav>

  <div class="main-container">
    <h2 class="title-request"><?php echo $orgData['org_name'] ?? ''; ?> <?php echo $requestType ?? ''; ?></h2>

    <div class="Documents-box">
      <input type="hidden" id="request_id" value="<?php echo $request_id; ?>">

      <form method="POST" action="submit_drawn_documents.php" enctype="multipart/form-data" id="adviserForm">
        <input type="hidden" name="request_id" id="form_request_id" value="<?php echo $request_id; ?>">
        <input type="hidden" name="role" value="<?= htmlspecialchars($currentRole) ?>">
        <div class="org-details-flex">
          <div class="org-logo-upload">
            <?php if (!empty($orgData['org_logo'])): ?>
              <img src="/officerDashboardCopy/create_org/<?php echo $orgData['org_logo']; ?>" alt="Organization Logo" class="logo-preview-img">
            <?php else: ?>
              <div class="logo-preview-box"><span class="plus-sign">+</span></div>
            <?php endif; ?>
          </div>

          <div class="org-fields">
            <div class="form-group">
              <label for="org_name">Organization Name</label>
              <input type="text" name="org_name" placeholder="Organization Name" required value="<?php echo $orgData['org_name'] ?? ''; ?>" readonly>
            </div>
            <div class="form-group">
              <label for="org_code">Organization Abbreviation Name</label>
              <input type="text" name="org_code" placeholder="Organization Code" required value="<?php echo $orgData['org_code'] ?? ''; ?>" readonly>
            </div>
            <div class="form-group">
              <label for="org_description">Organization Description</label>
              <textarea name="org_description" placeholder="Organization Description" required readonly><?php echo $orgData['org_description'] ?? ''; ?></textarea>
            </div>
            <div class="form-group">
              <label for="org_course">Course</label>
              <input type="text" name="org_course" placeholder="Course/Department" required value="<?php echo $orgData['org_course'] ?? ''; ?>" readonly>
            </div>
            <div class="form-group">
              <label for="request_type">Request</label>
              <input type="text" name="request_type" placeholder="Request Type" value="<?php echo $requestType ?? ''; ?>" readonly>
            </div>
            <div class="form-group">
              <label for="organization_type">Organization Type</label>
              <input type="text" name="organization_type" placeholder="Organization Type" value="<?php echo $organizationType ?? ''; ?>" readonly>
            </div>
            
          </div>
        </div>

        <div class="flex-container">
          <div id="docList" class="doc-list"></div>
          <div id="docPreview" class="preview-container">
            <p style="color: #888;">Select a document to preview it here.</p>
          </div>
        </div>

        <div class="select-approvers-wrapper">
          <h4 style="font-family:Poppins;margin:10px 0;">Select Signatories</h4>
          <div class="select-approvers">
            <!-- president -->
            <div class="signatory-card">
                <div class="signature-placeholder" id="president-signature-box"
                    onclick="<?= $presidentSigned ? '' : "triggerFileInput('president')" ?>">

                    <?php if ($presidentSigned && !empty($presidentSignedSignature)): ?>
                        <img src="<?= htmlspecialchars($presidentSignedSignature) ?>">
                    
                    <?php elseif ($officerRole === 'President' && !empty($signaturePath)): ?>
                        <img src="<?= htmlspecialchars($signaturePath) ?>">
      
                    <?php else: ?>
                        <span>+</span>
                    <?php endif; ?>
                    <input type="file" id="president_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'president')" <?= $presidentSigned ? 'disabled' : '' ?>>
                </div>

                <div class="sign-info" style="width:100%;">
                    <input list="presidentList" id="president_name" name="president_name" placeholder="Select President"autocomplete="off" value="<?= $presidentSigned ? htmlspecialchars($presidentSignedName) : ($officerRole === 'President' ? htmlspecialchars($officerName) : '') ?>" <?= ($presidentSigned || $officerRole === 'President') ? 'readonly' : '' ?>>
                    <input type="hidden" id="president_id"name="president_id" value="<? $presidentSigned ? htmlspecialchars($presidentSignedID) : ($officerRole === 'President' ? htmlspecialchars($student_id) : '') ?>">
                    <datalist id="presidentList"></datalist>
                    <div class="role">President</div>
                </div>
            </div>
            <!-- adviser-->
            <div class="signatory-card">
              <div class="signature-placeholder">
              <?php if ($adviserSigned): ?>
                  <img src="<?= htmlspecialchars($adviserFinalSignature) ?>" alt="Adviser Signature">

              <?php elseif ($adviserIsCurrent && !empty($adviserPreviewSignature)): ?>
                  <img src="<?= htmlspecialchars($adviserPreviewSignature) ?>" alt="Adviser Preview Signature">

              <?php else: ?>
                  <span>Pending</span>
              <?php endif; ?>
              </div>
              <div class="sign-info" style="width:100%;">
                <input type="text" 
                      id="adviser_name" 
                      name="adviser_name" 
                      placeholder="Select Adviser" 
                      autocomplete="off"
                      value="<?php echo htmlspecialchars($adviserSignedName); ?>"
                      readonly>
                <input type="hidden" 
                      id="adviser_id" 
                      name="adviser_id" 
                      value="<?php echo htmlspecialchars($adviser['id_no']); ?>">
                <datalist id="adviserList"></datalist>
                <div class="role">Adviser</div>
              </div>
            </div>
            <!-- program head-->
            <div class="signatory-card">
              <div class="signature-placeholder">
              <?php if ($programHeadSigned): ?>
                  <img src="<?= htmlspecialchars($programHeadFinalSignature) ?>" alt="Program Head Signature">

              <?php elseif ($programHeadIsCurrent && !empty($programHeadPreviewSignature)): ?>
                  <img src="<?= htmlspecialchars($programHeadPreviewSignature) ?>" alt="Program Head Preview Signature">

              <?php else: ?>
                  <span>Pending</span>
              <?php endif; ?>
              </div>
              <div class="sign-info" style="width:100%;">
                <input list="programheadList" 
                  id="programhead_name" 
                  name="programhead_name" 
                  placeholder="Select Program Head" 
                  autocomplete="off"
                  value="<?= htmlspecialchars($programHeadName) ?>"
                  <?= !empty($programHeadName) ? 'readonly' : '' ?>>

                <input type="hidden" 
                  id="programhead_id" 
                  name="programhead_id" 
                  value="<?= htmlspecialchars($programHeadID) ?>">

                <datalist id="programheadList"></datalist>
                <div class="role">Program Head</div>
              </div>
            </div>
            <!-- dean -->
            <div class="signatory-card">
              <div class="signature-placeholder" onclick="triggerFileInput('dean')">
                <span>Pending</span>
                <input type="file" id="dean_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'dean')">
              </div>

              <div class="sign-info" style="width:100%;">
                <input  type="text" id="dean_name" name="dean_name" value="<?php echo htmlspecialchars($dean['name']); ?>" readonly>
                <input type="hidden" id="dean_id" name="dean_id" value="<?php echo htmlspecialchars($dean['id_no']); ?>">
                <div class="role">Dean</div>
              </div>
            </div>
            <!-- vp -->
            <div class="signatory-card">
              <div class="signature-placeholder" onclick="triggerFileInput('vp')">
                <span>Pending</span>
                <input type="file" id="vp_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'vp')">
              </div>
              <div class="sign-info" style="width:100%;">
                <input  type="text" id="vp_name" name="vp_name" value="<?php echo htmlspecialchars($vp['name']); ?>" readonly>
                <input type="hidden" id="vp_id" name="vp_id" value="<?php echo htmlspecialchars($vp['id_no']); ?>">
                <datalist id="vpList"></datalist>
                <div class="role">Branch Director</div>
              </div>
            </div>
            <!-- osa -->
            <div class="signatory-card">
              <div class="signature-placeholder" onclick="triggerFileInput('osa')">
                <span>Pending</span>
                <input type="file" id="osa_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'osa')">
              </div>
              <div class="sign-info" style="width:100%;">
                <input  type="text" id="osa_name" name="osa_name" value="<?php echo htmlspecialchars($osa['name']); ?>" readonly>
                <input type="hidden" id="osa_id" name="osa_id" value="<?php echo htmlspecialchars($osa['id_no']); ?>">
                <datalist id="osaList"></datalist>
                <div class="role">OSA</div>
              </div>
            </div>
          </div>
        </div>
        <div class="button-row">
          <button type="button" id="submitBtn" class="btn primary">Approve & Sign Documents</button>
          <button type="button" id="rejectBtn" class="btn primary" style="background:#e74c3c;color:#fff;">Reject Documents</button>
        </div>
      </form>
    </div>
  </div>

  <div id="signatureModal" class="modal">
    <div class="modal-content">
      <h2>Register Your Signature</h2>
      <p>Please draw or upload your signature to continue.</p>

      <canvas id="signaturePad" width="400" height="200"></canvas>
      <br>
      <button id="clearBtn">Clear</button>
      <button id="saveSignatureBtn">Save Signature</button>
      <hr>
      <label>Or upload signature image:</label>
      <input type="file" id="uploadSignature" accept="image/*">
    </div>
  </div>

  <script>
    let canvasRefs = {};  // pageNum => canvas
    let annotationsStore = {}; // path => { pageNum: imageDataURL }

    function loadDocs() {
      const reqId = document.getElementById("request_id").value;
      const signatoryId = "<?php echo htmlspecialchars($adviser['id_no']); ?>";
      document.getElementById("form_request_id").value = reqId;
      const orgId = "<?php echo $org_id; ?>";
      fetch("view_documents.php?org_id=" + orgId + "&signatory_id=" + signatoryId)
      .then(res => res.json())
      .then(data => {
        const list = document.getElementById("docList");
        if (!data.length) return list.innerHTML = "<p>No documents found.</p>";
        let html = "<table><tr><th>Type</th><th>Action</th></tr>";
        data.forEach(doc => {
          html += `<tr>
          <td>${doc.doc_type}</td>
          <td><button type="button" onclick="previewDoc('${doc.file_path}')">View</button></td>
          </tr>`;
        });
        list.innerHTML = html + "</table>";
        document.getElementById("docPreview").innerHTML = "";
      })
      .catch(err => {
        console.error(err);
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
      const container = document.getElementById("docPreview");
      container.innerHTML = "";

      const ext = path.split(".").pop().toLowerCase();
      if (ext === "pdf") {
        pdfjsLib.getDocument(path).promise.then(pdf => {
          for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
            pdf.getPage(pageNum).then(page => {
              const scale = 1;
              const viewport = page.getViewport({
                scale,
                rotation: page.rotate || 0
              });

              const wrapper = document.createElement("div");
              wrapper.style.position = "relative";
              wrapper.style.marginBottom = "20px";

              const pdfCanvas = document.createElement("canvas");
              pdfCanvas.width = viewport.width;
              pdfCanvas.height = viewport.height;
              wrapper.appendChild(pdfCanvas);

              const drawCanvas = document.createElement("canvas");
              drawCanvas.width = viewport.width;
              drawCanvas.height = viewport.height;
              drawCanvas.style.width = viewport.width + "px";
              drawCanvas.style.height = viewport.height + "px"; 
              Object.assign(drawCanvas.style, {
                position: "absolute",
                top: 0,
                left: 0,
                zIndex: 2,
                cursor: "crosshair"
              });
              wrapper.appendChild(drawCanvas);
              container.appendChild(wrapper);

              page.render({ canvasContext: pdfCanvas.getContext("2d"), viewport });

              const ctx = drawCanvas.getContext("2d");
              let drawing = false;
              drawCanvas.addEventListener("mousedown", () => {
                drawing = true;
                ctx.beginPath();
              });
              drawCanvas.addEventListener("mouseup", () => drawing = false);
              drawCanvas.addEventListener("mouseout", () => drawing = false);
              drawCanvas.addEventListener("mousemove", e => {
                if (!drawing) return;
                const rect = drawCanvas.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                ctx.lineWidth = 2;
                ctx.lineCap = "round";
                ctx.strokeStyle = "#000000ff";
                ctx.lineTo(x, y);
                ctx.stroke();
                ctx.beginPath();
                ctx.moveTo(x, y);
              });

              const savedData = annotationsStore[path]?.[pageNum];
              if (savedData) {
                const img = new Image();
                img.onload = () => ctx.drawImage(img, 0, 0);
                img.src = savedData;
              }

              canvasRefs[pageNum] = drawCanvas;
            });
          }
        }).catch(err => {
          console.error(err);
          container.innerHTML = "<p>Failed to load PDF.</p>";
        });
      } else {
        container.innerHTML = `<img src="${path}" style="max-width:100%;">`;
      }
    }

    let currentPDFPath = null;

    document.getElementById("submitBtn").addEventListener("click", async () => {
      const requestId = document.getElementById("request_id").value;

      for (const [path, pageCanvases] of Object.entries(annotationsStore)) {
        const existingPdfBytes = await fetch(path).then(res => res.arrayBuffer());
        const pdfDoc = await PDFLib.PDFDocument.load(existingPdfBytes);

        for (const [pageNumStr, dataUrl] of Object.entries(pageCanvases)) {
          const pngImageBytes = await fetch(dataUrl).then(res => res.arrayBuffer());
          const pngImage = await pdfDoc.embedPng(pngImageBytes);
          const page = pdfDoc.getPage(parseInt(pageNumStr) - 1);

          const { width, height } = page.getSize();
          page.drawImage(pngImage, {
            x: 0,
            y: 0,
            width: width,
            height: height
          });
        }

        const finalPdfBytes = await pdfDoc.save();
        const finalBlob = new Blob([finalPdfBytes], { type: "application/pdf" });

        const formData = new FormData();
        formData.append("request_id", requestId);
        formData.append("role", "<?= htmlspecialchars($currentRole) ?>");
        formData.append("original_path", path);
        formData.append("final_pdf", finalBlob, path.split('/').pop());

        await fetch("submit_drawn_documents.php", {
          method: "POST",
          body: formData
        });
      }

      alert("All documents submitted!");
      loadDocs();
      document.getElementById("docPreview").innerHTML = "";
    });


    window.onload = loadDocs;
    async function submitDrawnDocuments() {
      const requestId = document.getElementById("request_id").value;
      const formData = new FormData();
      formData.append("request_id", requestId);
      formData.append("role", "<?= htmlspecialchars($currentRole) ?>");

      if (!currentPDFPath || Object.keys(canvasRefs).length === 0) {
        alert("No annotations to save.");
        return;
      }

      const existingPdfBytes = await fetch(currentPDFPath).then(res => res.arrayBuffer());
      const pdfDoc = await PDFLib.PDFDocument.load(existingPdfBytes);

      for (const [pageNumStr, canvas] of Object.entries(canvasRefs)) {
        const pageNum = parseInt(pageNumStr) - 1;
        const pngDataUrl = canvas.toDataURL("image/png");
        const pngImageBytes = await fetch(pngDataUrl).then(res => res.arrayBuffer());
        const pngImage = await pdfDoc.embedPng(pngImageBytes);

        const page = pdfDoc.getPage(pageNum);
        const { width, height } = page.getSize();
        const pngDims = pngImage.scale(1);

        page.drawImage(pngImage, {
          x: 0,
          y: 0,
          width: pngDims.width,
          height: pngDims.height,
        });
      }

      const finalPdfBytes = await pdfDoc.save();

      // Convert PDF to Blob and send to server
      const finalBlob = new Blob([finalPdfBytes], { type: "application/pdf" });
      formData.append("final_pdf", finalBlob, "annotated.pdf");

      fetch("submit_drawn_documents.php", {
        method: "POST",
        body: formData
      })
      .then(res => res.text())
      .then(msg => {
        alert(msg);
        loadDocs(); // Refresh list
        document.getElementById("docPreview").innerHTML = "";
      })
      .catch(err => {
        console.error("Upload failed", err);
        alert("Failed to submit annotated document.");
      });
    }

    document.getElementById("rejectBtn").addEventListener("click", function() {
      if (!confirm("Are you sure you want to reject and reset all submitted documents for this request?")) return;
      const requestId = document.getElementById("request_id").value;
      fetch("reject_documents.php", {
        method: "POST",
        body: new URLSearchParams({ request_id: requestId })
      })
        .then(res => res.text())
        .then(msg => {
          alert(msg);
          loadDocs();
          document.getElementById("docPreview").innerHTML = "";
        })
        .catch(err => {
          alert("Failed to reject documents.");
          console.error(err);
        });
    });
  </script>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const hasSignature = <?php echo (!empty($adviser['signature'])) ? 'true' : 'false'; ?>; 
      const modal = document.getElementById('signatureModal');
      const canvas = document.getElementById('signaturePad');
      const ctx = canvas.getContext('2d');
      const clearBtn = document.getElementById('clearBtn');
      const saveBtn = document.getElementById('saveSignatureBtn');
      const uploadInput = document.getElementById('uploadSignature');
      let drawing = false;

      if (!hasSignature) modal.style.display = 'flex';

      // Drawing events
      canvas.addEventListener('mousedown', () => drawing = true);
      canvas.addEventListener('mouseup', () => drawing = false);
      canvas.addEventListener('mouseleave', () => drawing = false);
      canvas.addEventListener('mousemove', draw);

      function draw(e) {
        if (!drawing) return;
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.strokeStyle = 'black';
        ctx.lineTo(e.offsetX, e.offsetY);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(e.offsetX, e.offsetY);
      }

      clearBtn.addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
      });

      saveBtn.addEventListener('click', () => {
        const signatureData = canvas.toDataURL("image/png");
        saveSignature(signatureData);
      });

      uploadInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
          const reader = new FileReader();
          reader.onload = function(e) {
            saveSignature(e.target.result);
          };
          reader.readAsDataURL(file);
        }
      });

      function saveSignature(dataURL) {
        fetch('/officerDashboardCopy/create_event/save_signature.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams({ signature: dataURL })
        })
        .then(res => res.text())
        .then(response => {
          alert(response);
          modal.style.display = 'none';
          location.reload();
        })
        .catch(err => alert("Error saving signature: " + err));
      }
    });
  </script>
</body>
</html>

