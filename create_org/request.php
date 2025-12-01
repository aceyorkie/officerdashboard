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

$request_id = $_GET['request_id'] ?? null;

if (!$request_id) {
    die("Invalid access: missing request_id");
}

$getLatest = $practice->prepare("
    SELECT request_id 
    FROM document_files 
    WHERE request_id = ?
    LIMIT 1
");
$getLatest->bind_param("i", $request_id);
$getLatest->execute();
$getLatest->bind_result($found);
$getLatest->fetch();
$getLatest->close();

if (!$found) {
    die("No accreditation files found for request_id " . htmlspecialchars($request_id));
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

$signatoryDb = new mysqli('localhost', 'root', '', 'practice_db');
if ($signatoryDb->connect_error) {
  die("Connection failed (signatureflow): " . $signatoryDb->connect_error);
}

$latestRequestSql = "SELECT request_id FROM signature_flow WHERE role = 'Adviser' AND signatory_id = '$id_no' ORDER BY id DESC LIMIT 1";
$latestRequestResult = $signatoryDb->query($latestRequestSql);
$latestRequestId = $latestRequestResult && $latestRequestResult->num_rows > 0
  ? $latestRequestResult->fetch_assoc()['request_id']
  : null;

$orgDb = new mysqli('localhost', 'root', '', 'orgportal');
if ($orgDb->connect_error) {
  die("Connection failed (orgportal): " . $orgDb->connect_error);
}

$orgCodeSql = "SELECT org_code FROM document_files WHERE request_id = '$latestRequestId' LIMIT 1";
$orgCodeResult = $signatoryDb->query($orgCodeSql);
$orgCode = null;

if ($orgCodeResult && $orgCodeResult->num_rows > 0) {
  $orgCode = $orgCodeResult->fetch_assoc()['org_code'];
}

$docDetailsSql = "SELECT org_code, request_type, organization_type FROM document_files WHERE request_id = '$latestRequestId' LIMIT 1";
$docDetailsResult = $signatoryDb->query($docDetailsSql);

$orgCode = null;
$requestType = null;
$organizationType = null;

if ($docDetailsResult && $docDetailsResult->num_rows > 0) {
  $docDetails = $docDetailsResult->fetch_assoc();
  $orgCode = $docDetails['org_code'];
  $requestType = $docDetails['request_type'];
  $organizationType = $docDetails['organization_type'];
}

$orgData = null;
if ($orgCode) {
    $orgDetailsSql = "SELECT org_name, org_code, org_description, org_course, org_logo FROM dtp_organization WHERE org_code = ?";
    $stmt = $orgDb->prepare($orgDetailsSql);
    $stmt->bind_param("s", $orgCode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $orgData = $result->fetch_assoc();
    } else {
        $orgDetailsSql = "SELECT org_name, org_code, org_description, org_logo FROM nonacad_organization WHERE org_code = ?";
        $stmt = $orgDb->prepare($orgDetailsSql);
        $stmt->bind_param("s", $orgCode);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $orgData = $result->fetch_assoc();
        }
    }

    $stmt->close();
}

$orgDb = new mysqli('localhost', 'root', '', 'orgportal');
if ($orgDb->connect_error) {
    die("Connection failed (orgportal): " . $orgDb->connect_error);
}

$orgQuery = $practice->prepare("
    SELECT DISTINCT org_code, request_type, organization_type
    FROM document_files 
    WHERE request_id = ?
    LIMIT 1
");
$orgQuery->bind_param("i", $request_id);
$orgQuery->execute();
$orgInfo = $orgQuery->get_result()->fetch_assoc();
$orgQuery->close();

$org_code = $orgInfo['org_code'] ?? null;
$requestType = $orgInfo['request_type'] ?? null;       
$organizationType = $orgInfo['organization_type'] ?? null;  

$programHeadName = "";
$programHeadID   = "";

if ($organizationType === "Academic") {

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
        $phStmt = $orgDb->prepare("SELECT name FROM programhead WHERE id_no = ?");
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
    max-height: 600px;        /* Adjust the height as needed */
    overflow-y: auto;         /* Enables vertical scrolling */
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
    <h2>Welcome Adviser: <?php echo htmlspecialchars($adviser['name']); ?></h2>

    <input type="hidden" id="request_id" value="<?php echo $latestRequestId; ?>">

    <form method="POST" action="submit_drawn_documents.php" enctype="multipart/form-data" id="adviserForm">
      <input type="hidden" name="request_id" id="form_request_id" value="<?php echo $latestRequestId; ?>">
      <input type="hidden" name="role" value="Adviser">
      <div class="org-details-flex">
        <div class="org-logo-upload">
          <?php if (!empty($orgData['org_logo'])): ?>
            <img src="/officerDashboardCopy/create_org/<?php echo $orgData['org_logo']; ?>" alt="Organization Logo" class="logo-preview-img">
          <?php else: ?>
            <div class="logo-preview-box"><span class="plus-sign">+</span></div>
          <?php endif; ?>
        </div>

        <div class="org-fields">
          <input type="text" name="org_name" placeholder="Organization Name" required value="<?php echo $orgData['org_name'] ?? ''; ?>" readonly>
          <input type="text" name="org_code" placeholder="Organization Code" required value="<?php echo $orgData['org_code'] ?? ''; ?>" readonly>
          <textarea name="org_description" placeholder="Organization Description" required readonly><?php echo $orgData['org_description'] ?? ''; ?></textarea>
          <input type="text" name="org_course" placeholder="Course/Department" required value="<?php echo $orgData['org_course'] ?? ''; ?>" readonly>

          <input type="text" name="request_type" placeholder="Request Type" value="<?php echo $requestType ?? ''; ?>" readonly>
          <input type="text" name="organization_type" placeholder="Organization Type" value="<?php echo $organizationType ?? ''; ?>" readonly>
        </div>
      </div>

      <div class="flex-container">
        <div id="docList" class="doc-list"></div>
        <div id="docPreview" class="preview-container">
          <p style="color: #888;">Select a document to preview it here.</p>
        </div>
      </div>

      <button type="button" id="submitBtn">Submit Documents</button>
      <button type="button" id="rejectBtn" style="background:#e74c3c;color:#fff;">Reject Documents</button>

      <div class="select-approvers-wrapper">
        <h4 style="font-family:Poppins;margin:10px 0;">Select Signatories</h4>
        <div class="select-approvers">
          <!-- president -->
          <div class="signatory-box">
              <div class="signature-placeholder" id="president-signature-box"
                  onclick="<?= $presidentSigned ? '' : "triggerFileInput('president')" ?>">

                  <?php if ($presidentSigned && !empty($presidentSignedSignature)): ?>
                      <!-- SHOW SIGNED PRESIDENT SIGNATURE -->
                      <img src="<?= htmlspecialchars($presidentSignedSignature) ?>" style="width:100px; height:auto; display:block; margin:auto;">
                  
                  <?php elseif ($officerRole === 'President' && !empty($signaturePath)): ?>
                      <img src="<?= htmlspecialchars($signaturePath) ?>" style="width:100px; height:auto; display:block; margin:auto;">
    
                  <?php else: ?>
                      <span>+</span>
                  <?php endif; ?>
                  <input type="file" id="president_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'president')" <?= $presidentSigned ? 'disabled' : '' ?>>
              </div>

              <div class="input-group">
                  <input list="presidentList" id="president_name" name="president_name" placeholder="Select President"autocomplete="off" value="<?= $presidentSigned ? htmlspecialchars($presidentSignedName) : ($officerRole === 'President' ? htmlspecialchars($officerName) : '') ?>" <?= ($presidentSigned || $officerRole === 'President') ? 'readonly' : '' ?>>
                  <input type="hidden" id="president_id"name="president_id" value="<? $presidentSigned ? htmlspecialchars($presidentSignedID) : ($officerRole === 'President' ? htmlspecialchars($student_id) : '') ?>">
                  <datalist id="presidentList"></datalist>
              </div>
          </div>
          <!-- adviser-->
          <div class="signatory-box">
            <div class="signature-placeholder" id="adviser-signature-box" onclick="triggerFileInput('adviser')">
              <?php if (!empty($adviser['signature'])): ?>
                <img src="<?php echo htmlspecialchars($adviser['signature']); ?>" alt="Signature" style="width:100px; height:auto; display:block; margin:auto;">
              <?php else: ?>
                <span>+</span>
              <?php endif; ?>
              <input type="file" id="adviser_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'adviser')">
            </div>
            <div class="input-group">
              <input type="text" 
                    id="adviser_name" 
                    name="adviser_name" 
                    placeholder="Select Adviser" 
                    autocomplete="off"
                    value="<?php echo htmlspecialchars($adviser['name']); ?>"
                    readonly>
              <input type="hidden" 
                    id="adviser_id" 
                    name="adviser_id" 
                    value="<?php echo htmlspecialchars($adviser['id_no']); ?>">
              <h4>Adviser</h4>
              <datalist id="adviserList"></datalist>
            </div>
          </div>
          <!-- program head-->
          <div class="signatory-box">
            <div class="signature-placeholder" onclick="triggerFileInput('programhead')">
              <span>+</span>
              <input type="file" id="ph_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'programhead')">
            </div>
            <div class="input-group">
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
            </div>
          </div>
          <!-- dean -->
          <div class="signatory-box">
            <div class="signature-placeholder" onclick="triggerFileInput('dean')">
              <span>+</span>
              <input type="file" id="dean_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'dean')">
            </div>

            <div class="input-group">
              <input  type="text" id="dean_name" name="dean_name" value="<?php echo htmlspecialchars($dean['name']); ?>" readonly>
              <input type="hidden" id="dean_id" name="dean_id" value="<?php echo htmlspecialchars($dean['id_no']); ?>">
              <h4>Dean</h4>
            </div>
          </div>
          <!-- vp -->
          <div class="signatory-box">
            <div class="signature-placeholder" onclick="triggerFileInput('vp')">
              <span>+</span>
              <input type="file" id="vp_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'vp')">
            </div>
            <div class="input-group">
              <input  type="text" id="vp_name" name="vp_name" value="<?php echo htmlspecialchars($vp['name']); ?>" readonly>
              <input type="hidden" id="vp_id" name="vp_id" value="<?php echo htmlspecialchars($vp['id_no']); ?>">
              <h4>VP Director</h4>
              <datalist id="vpList"></datalist>
            </div>
          </div>
          <!-- osa -->
          <div class="signatory-box">
            <div class="signature-placeholder" onclick="triggerFileInput('osa')">
              <span>+</span>
              <input type="file" id="osa_file" accept="image/*" style="display:none" onchange="previewSignature(this, 'osa')">
            </div>
            <div class="input-group">
              <input  type="text" id="osa_name" name="osa_name" value="<?php echo htmlspecialchars($osa['name']); ?>" readonly>
              <input type="hidden" id="osa_id" name="osa_id" value="<?php echo htmlspecialchars($osa['id_no']); ?>">
              <datalist id="osaList"></datalist>
            </div>
          </div>

        </div>
      </div>
    </form>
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
      fetch("view_documents.php?request_id=" + reqId + "&signatory_id=" + signatoryId)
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
        formData.append("role", "Adviser");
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
      formData.append("role", "Adviser");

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

<?php $signatoryDb->close(); ?>
