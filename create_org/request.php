<?php
session_start();

if (!isset($_SESSION['id_no'])) {
  header("Location: adviser_login.php");
  exit();
}

// Adviser login DB
$adviserDb = new mysqli('localhost', 'root', '', 'orgportal');
if ($adviserDb->connect_error) {
  die("Connection failed (adviser): " . $adviserDb->connect_error);
}

$id_no = $adviserDb->real_escape_string($_SESSION['id_no']);
$adviserSql = "SELECT id_no, name, department FROM adviser WHERE id_no = '$id_no'";
$adviserResult = $adviserDb->query($adviserSql);
$adviser = $adviserResult->fetch_assoc();
$adviserDb->close();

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

// Step 1: Get org_code based on the latest request_id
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

// Step 2: Fetch org details if org_code found
$orgData = null;
if ($orgCode) {
    // Try to fetch from dtp_organization (Academic)
    $orgDetailsSql = "SELECT org_name, org_code, org_description, org_course, org_logo FROM dtp_organization WHERE org_code = ?";
    $stmt = $orgDb->prepare($orgDetailsSql);
    $stmt->bind_param("s", $orgCode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $orgData = $result->fetch_assoc();
    } else {
        // If not found, try nonacad_organization (Non-Academic)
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
    </form>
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
</body>
</html>

<?php $signatoryDb->close(); ?>
