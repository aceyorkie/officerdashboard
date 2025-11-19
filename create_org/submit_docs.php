<?php
session_start();
if (!isset($_SESSION['id_no'])) {
  header("Location: officerLogin.php");
  exit();
}
$student_id = $_SESSION['id_no'];

$mysqli = new mysqli('localhost', 'root', '', 'practice_db');

$uploadedFiles = array_fill(0, 6, null);  
$docTypes = [
  "Application Letter",
  "Constitution and By-laws",
  "List of Officers and Members",
  "Advisorship Letter",
  "Annual Operational Plan",
  "Additional Document"
];

$query = $mysqli->prepare("SELECT doc_type, file_path FROM document_files WHERE request_id = ?");
$query->bind_param("i", $student_id);
$query->execute();
$result = $query->get_result();
while ($row = $result->fetch_assoc()) {
  $index = array_search($row['doc_type'], $docTypes);
  if ($index !== false) {
    $uploadedFiles[$index] = $row['file_path'];
  }
}
$query->close();

$progress = 0;

$stmt = $mysqli->prepare("SELECT role, status FROM signature_flow WHERE request_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$roleProgressMap = [
  'Adviser' => 20,
  'Program Head' => 40,
  'Dean' => 60,
  'VP' => 80,
  'OSA' => 100,
];

$highestSigned = 0;

while ($row = $result->fetch_assoc()) {
  $role = $row['role'];
  $status = $row['status'];
  if ($status === 'signed' && isset($roleProgressMap[$role])) {
    $highestSigned = max($highestSigned, $roleProgressMap[$role]);
  }
}
$stmt->close();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Officer Document Submission</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/officerDashboardCopy/create_org/Documents.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/pdf-lib/dist/pdf-lib.min.js"></script>
</head>
<body>
  <nav>
    <div class="nav-left">
      <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="logo">
    </div>
    <div class="nav-center">
      <a href="#home" onclick="home()">Home</a>
      <!-- <a href="members.php?organization=GMITS">Members</a> -->
      <a href="#members" onclick="members()">Members</a>
      <a href="#about" onclick="about()">About</a>
    </div>
    <div class="nav-right">
      <a href="#profile" onclick="profile()">Profile</a>
    </div>
  </nav>

  <h2>Student Organization for Accreditation and Re-accreditation</h2>

  <div class="Documents">
    <div class="download-container">
      <a href="/officerDashboardCopy/create_org/downlodable-zip/Accreditation_Re-accreditation_Documents.zip" download class="download-button">
        Download ZIP
      </a>
    </div>

    <form method="POST" action="/officerDashboardCopy/create_org/submit_docs_process.php" enctype="multipart/form-data" id="docForm">
      <input type="hidden" name="request_id" value="<?php echo $student_id; ?>">
      
      <div class="org-details-flex">
        <div class="org-logo-upload">
          <label for="org_logo">Upload Logo (optional):</label>
          <div class="logo-preview-box" id="logoPreviewBox">
            <span class="plus-sign">+</span>
            <img id="logoPreview" alt="Logo Preview">
          </div>
          <input type="file" name="org_logo" id="org_logo" accept="image/*" hidden>
        </div>

        <div class="org-fields">
          <input type="text" name="org_name" placeholder="Organization Name" required>
          <input type="text" name="org_code" placeholder="Organization Code" required>
          <textarea name="org_description" placeholder="Organization Description" required></textarea>
          <input type="text" name="org_course" placeholder="Course/Department">
        </div>
      </div>

      <div class="doc-viewer-wrapper">
        <div class="doc-table-wrapper">
          <table class="doc-upload">
            <thead>
              <tr>
                <th>Documents</th>
                <th>
                  <h4 style="margin: 0%">Upload 
                    <span style="font-size:8px; font-weight: 200;">(Only PDF files are allowed for upload.)</span>
                  </h4>
                </th>
                <th>Status</th>
              </tr>
            </thead>

            <?php
            $docLabels = [
              "Application Letter",
              "Constitution and By-laws",
              "List of Officers and Members",
              "Advisorship Letter",
              "Annual Operational Plan",
              "Additional Document"
            ];

            foreach ($docLabels as $index => $label) {
              $rowClass = $index % 2 === 0 ? 'colored' : '';
              $existingPath = $uploadedFiles[$index] ?? null;
              $fileName = $existingPath ? basename($existingPath) : 'No file chosen';
              $fileUrl = $existingPath ? '/officerDashboardCopy/create_org/' . ltrim($existingPath, '/') : '';
                          
              echo "<tr class='$rowClass'>
                <td>$label</td>
                <td>
                  <div class='custom-file-wrapper'>
                    <label class='custom-file-label' for='file_upload$index'>📎 Choose File</label>
                    <input type='file' name='docs[]' id='file_upload$index' accept='application/pdf'>
                    <span class='file-name'>$fileName</span>
                    <input type='hidden' name='existing_docs[]' value='$fileUrl'>
                  </div>
                </td>
                <td>
                  <div style='width: 100px; background: #eee; border-radius: 4px;'>
                    <div style='width: " . $highestSigned . "%; background: yellow; height: 10px; border-radius: 4px;'></div>
                  </div>
                  <small>" . $highestSigned . "%</small>
                </td>
              </tr>";
            }
            ?>
          </table>
          <div class="select-approvers">
            <div class="input-group">
              <input list="adviserList" id="adviser_name" name="adviser_name" placeholder="Select adviser" required autocomplete="off">
              <input type="hidden" id="adviser_id" name="adviser_id">
              <datalist id="adviserList"></datalist>
            </div>

            <div class="input-group">
              <input list="programheadList" id="programhead_name" name="programhead_name" placeholder="Select programhead" required autocomplete="off">
              <input type="hidden" id="programhead_id" name="programhead_id">
              <datalist id="programheadList"></datalist>
            </div>  
          </div>

          <div class="doc-category">
            <label><strong>Document Type:</strong></label><br>
            <label><input type="radio" name="doc_type" value="Accreditation" required> Accreditation</label><br>
            <label><input type="radio" name="doc_type" value="Re-accreditation"> Re-accreditation</label>
          </div>

          <div class="doc-category">
            <label><strong>Organization Type:</strong></label><br>
            <label><input type="radio" name="doc_purpose" value="Academic" required> Academic</label><br>
            <label><input type="radio" name="doc_purpose" value="Non-Academic"> Non-Academic</label>
          </div>
        </div>

        <div class="pdf-preview" id="pdfPreview">
          <div class="pdf-nav">
            <button onclick="prevPDF()">⬅ Prev</button>
            <span id="pdfName" style="font-family: Poppins;">No PDF Loaded</span>
            <button onclick="nextPDF()">Next ➡</button>
          </div>
          <div id="pdfViewerWrapper">
            <canvas id="pdfCanvas" style="z-index: 1;"></canvas>
            <canvas id="drawCanvas" style="z-index: 2;"></canvas>
          </div>
        </div>
      </div>

      <button type="submit">Submit Documents</button>
      <button type="button" id="doneBtn">Done</button>

    </form>    
  </div>

  <footer>
    <div class="footer-left">
      <p>&copy; 2024 AJNova Platforms. All rights reserved.</p>
    </div>
    <div class="footer-content">
      <img src="/officerDashboardCopy/greetings/footerlogo.png" alt="Logo" class="logo">  
    </div>
    <div class="footer-right">
      <a href="#home" onclick="home()">Home</a>
      <a href="#organizations" onclick="org()">Organizations</a>
      <a href="#about" onclick="about()">About</a>
      <a href="#profile" onclick="profile()">Profile</a>
    </div>
  </footer>

  <script>
    let adviserMap = {}; 

    document.getElementById('adviser_name').addEventListener('input', function () {
      const query = this.value;
      if (query.length < 2) return;

      fetch('/officerDashboardCopy/search_advisers.php?q=' + encodeURIComponent(query))
      .then(response => response.json())
      .then(data => {
          const datalist = document.getElementById('adviserList');
          datalist.innerHTML = '';
          adviserMap = {};

          data.forEach(adviser => {
              const option = document.createElement('option');
              option.value = adviser.name;
              datalist.appendChild(option);
              adviserMap[adviser.name] = adviser.id;
          });
      })
      .catch(err => console.error("Autocomplete fetch error:", err));
    });
    document.getElementById('adviser_name').addEventListener('change', function () {
        const selectedName = this.value;
        const adviserId = adviserMap[selectedName];
        document.getElementById('adviser_id').value = adviserMap[selectedName] || '';
    });
  </script>

  <script>
    let programheadMap = {}; 

    document.getElementById('programhead_name').addEventListener('input', function () {
      const query = this.value;
      if (query.length < 2) return;

      fetch('/officerDashboardCopy/search_programhead.php?q=' + encodeURIComponent(query))
      .then(response => response.json())
      .then(data => {
          const datalist = document.getElementById('programheadList');
          datalist.innerHTML = '';
          programheadMap = {};

          data.forEach(programhead => {
              const option = document.createElement('option');
              option.value = programhead.name;
              datalist.appendChild(option);
              programheadMap[programhead.name] = programhead.id;
          });
      })
      .catch(err => console.error("Autocomplete fetch error:", err));
    });
    document.getElementById('programhead_name').addEventListener('change', function () {
        const selectedName = this.value;
        const programheadId = programheadMap[selectedName];
        document.getElementById('programhead_id').value = programheadMap[selectedName] || '';
    });
  </script>

  <script>
    const pdfWrapper = document.getElementById('pdfViewerWrapper');
    const pdfNameEl = document.getElementById('pdfName');

    let selectedPDFs = [];
    let currentIndex = 0;
    let pdfDoc = null;
    let pages = [];
    let dpr = window.devicePixelRatio || 1;
    let drawingsMap = {}; 

    function loadPDF(url, index) {
      pdfjsLib.getDocument(url).promise.then(doc => {
        pdfDoc = doc;
        pages = [];
        pdfWrapper.innerHTML = ''; 
        drawingsMap[url] = drawingsMap[url] || [];

        const containerWidth = pdfWrapper.clientWidth;
        const qualityScale = 2.0; 

        for (let pageNum = 1; pageNum <= doc.numPages; pageNum++) {
          doc.getPage(pageNum).then(page => {
            const unscaledViewport = page.getViewport({ scale: 1 });
            const scale = (containerWidth / unscaledViewport.width) * qualityScale;
            const viewport = page.getViewport({ scale });

            const pdfCanvas = document.createElement('canvas');
            const pdfCtx = pdfCanvas.getContext('2d');

            pdfCanvas.width = viewport.width;
            pdfCanvas.height = viewport.height;
            pdfCanvas.style.width = `${viewport.width / qualityScale}px`;
            pdfCanvas.style.height = `${viewport.height / qualityScale}px`;

            const drawCanvas = document.createElement('canvas');
            drawCanvas.width = viewport.width;
            drawCanvas.height = viewport.height;
            drawCanvas.style.width = pdfCanvas.style.width;
            drawCanvas.style.height = pdfCanvas.style.height;
            drawCanvas.style.position = 'absolute';
            drawCanvas.style.top = pdfCanvas.offsetTop + 'px';
            drawCanvas.style.left = pdfCanvas.offsetLeft + 'px';
            drawCanvas.classList.add('draw-canvas');

            drawCanvas.setAttribute('data-page', pageNum - 1);
            drawCanvas.style.zIndex = '10';

            const canvasContainer = document.createElement('div');
            canvasContainer.style.position = 'relative';
            canvasContainer.style.marginBottom = '10px';
            canvasContainer.appendChild(pdfCanvas);
            canvasContainer.appendChild(drawCanvas);

            pdfWrapper.appendChild(canvasContainer);

            page.render({ canvasContext: pdfCtx, viewport: viewport });

            const drawingData = drawingsMap[url][pageNum - 1];
            if (drawingData) {
              const img = new Image();
              img.onload = () => {
                const ctx = drawCanvas.getContext('2d');
                ctx.drawImage(img, 0, 0);
              };
              img.src = drawingData;
            }
            setupDrawing(drawCanvas, url, pageNum - 1);
          });
        }
      });
    }

    function setupDrawing(canvas, fileUrl, pageIndex) {
      const ctx = canvas.getContext('2d');
      let isDrawing = false;
      let lastX = 0, lastY = 0;

      canvas.onmousedown = function (e) {
        isDrawing = true;
        const rect = canvas.getBoundingClientRect();
        lastX = (e.clientX - rect.left);
        lastY = (e.clientY - rect.top);
      };

      canvas.onmousemove = function (e) {
        if (!isDrawing) return;
        const rect = canvas.getBoundingClientRect();
        const x = (e.clientX - rect.left);
        const y = (e.clientY - rect.top);
        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        ctx.lineTo(x, y);
        ctx.strokeStyle = "black";
        ctx.lineWidth = 2;
        ctx.stroke();
        lastX = x;
        lastY = y;
      };

      canvas.onmouseup = function () {
        isDrawing = false;
        saveDrawing(canvas, fileUrl, pageIndex);
      };

      canvas.onmouseleave = function () {
        if (isDrawing) {
          isDrawing = false;
          saveDrawing(canvas, fileUrl, pageIndex);
        }
      };
    }

    function saveDrawing(canvas, fileUrl, pageIndex) {
      const dataUrl = canvas.toDataURL();
      if (!drawingsMap[fileUrl]) drawingsMap[fileUrl] = [];
      drawingsMap[fileUrl][pageIndex] = dataUrl;
    }

    document.querySelectorAll('.custom-file-wrapper input[type="file"]').forEach((input, idx) => {
      input.addEventListener('change', () => {
        const file = input.files[0];

        // ✅ Update the file name display
        const fileNameSpan = input.closest('.custom-file-wrapper').querySelector('.file-name');
        fileNameSpan.textContent = file ? file.name : 'No file chosen';

        // ✅ Load PDF preview
        if (file && file.type === 'application/pdf') {
          const url = URL.createObjectURL(file);
          selectedPDFs[idx] = { url: url, name: file.name };
          currentIndex = idx;
          updatePDFViewer();
        }
      });
    });

    function updatePDFViewer() {
      const file = selectedPDFs[currentIndex];
      if (!file) return;
      pdfNameEl.textContent = file.name;
      loadPDF(file.url, currentIndex);
    }

    function prevPDF() {
      if (currentIndex > 0) {
        currentIndex--;
        updatePDFViewer();
      }
    }

    function nextPDF() {
      if (currentIndex < selectedPDFs.length - 1) {
        currentIndex++;
        updatePDFViewer();
      }
    }
  </script>

  <script>
    async function mergeDrawingsIntoPDF(pdfBlobUrl, drawings, callback) {
      const pdfBytes = await fetch(pdfBlobUrl).then(res => res.arrayBuffer());
      const pdfDoc = await PDFLib.PDFDocument.load(pdfBytes);
      const pages = pdfDoc.getPages();

      for (let i = 0; i < pages.length; i++) {
        if (!drawings[i]) continue;

        const img = await fetch(drawings[i])
          .then(res => res.blob())
          .then(blob => blob.arrayBuffer());

        const pngImage = await pdfDoc.embedPng(img);
        const { width, height } = pages[i].getSize();

        pages[i].drawImage(pngImage, {
          x: 0,
          y: 0,
          width,
          height,
        });
      }

      const newPdfBytes = await pdfDoc.save();
      const newPdfBlob = new Blob([newPdfBytes], { type: 'application/pdf' });
      callback(newPdfBlob);
    }
  </script>

  <script>
    document.getElementById("docForm").addEventListener("submit", async function (e) {
      e.preventDefault();

      const form = e.target;
      const formData = new FormData(form);

      // For each selected PDF file
      for (let i = 0; i < selectedPDFs.length; i++) {
        const pdf = selectedPDFs[i];
        const drawings = drawingsMap[pdf.url];

        if (drawings && drawings.some(Boolean)) {
          await new Promise(resolve => {
            mergeDrawingsIntoPDF(pdf.url, drawings, mergedBlob => {
              const file = new File([mergedBlob], pdf.name, { type: 'application/pdf' });
              formData.append('docs[]', file, file.name);
              resolve();
            });
          });
        } else {
          const originalInput = document.querySelectorAll('input[type="file"]')[i];
          if (originalInput && originalInput.files[0]) {
            formData.append('docs[]', originalInput.files[0]);
          }
        }
      }

      fetch(form.action, {
        method: "POST",
        body: formData
      }).then(response => response.text())
        .then(result => {
          alert("Submitted successfully!");
          console.log(result);
        })
        .catch(err => {
          alert("Submission failed!");
          console.error(err);
        });
    });
  </script>

  <script>
    document.getElementById('doneBtn').addEventListener('click', function () {
        if (confirm("Are you sure you want to clear this submission?")) {
            fetch('clear_officer_docs.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'officer_id=<?php echo $student_id; ?>'
            })
            .then(response => response.text())
            .then(data => {
                console.log(data); // For debugging
                location.reload(); // Reload page after clearing
            })
            .catch(err => console.error(err));
        }
    });
  </script>

  <script>
    window.addEventListener("DOMContentLoaded", () => {
      const savedDocs = document.querySelectorAll('input[name="existing_docs[]"]');
      selectedPDFs = Array.from({ length: 6 }, () => null);  // initialize all 6

      savedDocs.forEach((hiddenInput, idx) => {
        let url = hiddenInput.value.trim();
        if (url && !url.startsWith("/")) {
          url = "/" + url;
        }
        if (url && url.endsWith(".pdf")) {
          selectedPDFs[idx] = { url, name: url.split("/").pop() };
        }
      });

      const first = selectedPDFs.findIndex(pdf => pdf && pdf.url);
      if (first !== -1) {
        currentIndex = first;
        updatePDFViewer();
      } else {
        document.getElementById("pdfName").textContent = "No PDF Loaded";
        document.getElementById("pdfViewerWrapper").innerHTML = "";
      }
    });
  </script>

  <script>
    const logoBox = document.getElementById('logoPreviewBox');
    const logoInput = document.getElementById('org_logo');
    const previewImg = document.getElementById('logoPreview');
    const plus = document.querySelector('.plus-sign');

    logoBox.addEventListener('click', () => {
      logoInput.click(); // open file selector
    });

    logoInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (file && file.type.startsWith('image/')) {
        previewImg.src = URL.createObjectURL(file);
        previewImg.style.display = 'block';
        plus.style.opacity = 0;
      } else {
        previewImg.style.display = 'none';
        plus.style.opacity = 1;
      }
    });
  </script>
</body>
</html>
