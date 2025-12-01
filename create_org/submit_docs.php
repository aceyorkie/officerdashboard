<?php
session_start();
if (!isset($_SESSION['id_no'])) {
  header("Location: officerLogin.php");
  exit();
}

$student_id = $_SESSION['id_no'];

$conn = new mysqli('localhost', 'root', '', 'orgportal');
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

/* Load officer info */
$stmt = $conn->prepare("SELECT name, signature, position FROM officer WHERE id_no = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$officerName = $result ? $result['name'] : '';
$signaturePath = $result ? $result['signature'] : '';
$officerRole = $result ? $result['position'] : '';
$stmt->close();

/* Check if officer already has a signature */
$checkSig = $conn->prepare("SELECT signature FROM officer WHERE id_no = ?");
$checkSig->bind_param("s", $student_id);
$checkSig->execute();
$sigResult = $checkSig->get_result()->fetch_assoc();
$hasSignature = !empty($sigResult['signature']);
$checkSig->close();

/* Load static signatories */
$dean = $conn->query("SELECT id_no, name FROM dean LIMIT 1")->fetch_assoc();
$vp   = $conn->query("SELECT id_no, name FROM vp LIMIT 1")->fetch_assoc();
$osa  = $conn->query("SELECT id_no, name FROM osa LIMIT 1")->fetch_assoc();

$mysqli = new mysqli('localhost', 'root', '', 'practice_db');
if ($mysqli->connect_error) {
  die("Connection failed: " . $mysqli->connect_error);
}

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

$signFlows = [
    'President'     => ['signed' => false, 'name' => '', 'signature' => '', 'date' => ''],
    'Adviser'       => ['signed' => false, 'name' => '', 'signature' => '', 'date' => ''],
    'Program Head'  => ['signed' => false, 'name' => '', 'signature' => '', 'date' => ''],
    'Dean'          => ['signed' => false, 'name' => '', 'signature' => '', 'date' => ''],
    'VP'            => ['signed' => false, 'name' => '', 'signature' => '', 'date' => ''],
    'OSA'           => ['signed' => false, 'name' => '', 'signature' => '', 'date' => '']
];

$flowQuery = $mysqli->prepare("
    SELECT role, signatory_id, status, signed_at
    FROM signature_flow
    WHERE request_id = ?
");
$flowQuery->bind_param("i", $student_id);
$flowQuery->execute();
$flowResult = $flowQuery->get_result();

while ($r = $flowResult->fetch_assoc()) {
    $role = $r['role'];

    if (!isset($signFlows[$role])) continue;

    if ($r['status'] === 'signed') {
        $signFlows[$role]['signed'] = true;
        $signFlows[$role]['date'] = $r['signed_at'];

        // Fetch name + signature from orgportal DB
        $signID = $r['signatory_id'];

        if ($role === 'President') {
            $q = $conn->prepare("SELECT name, signature FROM officer WHERE id_no=? LIMIT 1");
        } elseif ($role === 'Adviser') {
            $q = $conn->prepare("SELECT name, signature FROM adviser WHERE id_no=? LIMIT 1");
        } elseif ($role === 'Program Head') {
            $q = $conn->prepare("SELECT name, signature FROM programhead WHERE id_no=? LIMIT 1");
        } elseif ($role === 'Dean') {
            $q = $conn->prepare("SELECT name, signature FROM dean WHERE id_no=? LIMIT 1");
        } elseif ($role === 'VP') {
            $q = $conn->prepare("SELECT name, signature FROM vp WHERE id_no=? LIMIT 1");
        } elseif ($role === 'OSA') {
            $q = $conn->prepare("SELECT name, signature FROM osa WHERE id_no=? LIMIT 1");
        }

        $q->bind_param("s", $signID);
        $q->execute();
        $info = $q->get_result()->fetch_assoc();
        $q->close();

        if ($info) {
            $signFlows[$role]['name'] = $info['name'];
            $signFlows[$role]['signature'] = $info['signature'];
        }
    }
}
$flowQuery->close();

/* ---------------------------------------------------------
   LOAD ORGANIZATION DETAILS USING org_code
--------------------------------------------------------- */

$mysqli = new mysqli("localhost", "root", "", "practice_db");
if ($mysqli->connect_error) {
    die("Practice DB connection failed: " . $mysqli->connect_error);
}

$request_id = $student_id;  // Officer ID = request_id
$org_code = null;
$requestType = null;
$organizationType = null;

/* Step 1 — Get org_code + type from document_files */
$stmt = $mysqli->prepare("
    SELECT org_code, request_type, organization_type 
    FROM document_files 
    WHERE request_id = ? 
    LIMIT 1
");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$stmt->bind_result($org_code, $requestType, $organizationType);
$stmt->fetch();
$stmt->close();

/* If no org_code yet → fields stay blank */
$org_name = "";
$org_description = "";
$org_course = "";
$org_logo = "";

/* ---------------------------------------------------------
   Step 2 — If org_code exists, load from correct table
--------------------------------------------------------- */
if (!empty($org_code)) {

    $orgConn = new mysqli("localhost", "root", "", "orgportal");

    // Try ACADEMIC first
    $stmt = $orgConn->prepare("
        SELECT org_name, org_code, org_description, org_course, org_logo 
        FROM dtp_organization 
        WHERE org_code = ? 
        LIMIT 1
    ");
    $stmt->bind_param("s", $org_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $org_name = $row["org_name"];
        $org_description = $row["org_description"];
        $org_course = $row["org_course"];
        $org_logo = $row["org_logo"];
    } else {
        // Try NON-ACADEMIC
        $stmt = $orgConn->prepare("
            SELECT org_name, org_code, org_description, org_logo 
            FROM nonacad_organization 
            WHERE org_code = ? 
            LIMIT 1
        ");
        $stmt->bind_param("s", $org_code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $org_name = $row["org_name"];
            $org_description = $row["org_description"];
            $org_course = "N/A (Non-Academic)";
            $org_logo = $row["org_logo"];
        }
    }
    $stmt->close();
    $orgConn->close();
}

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
            <?php if (!empty($org_logo)): ?>
            <img src="/officerDashboardCopy/create_org/<?php echo $orgData['org_logo']; ?>" alt="Organization Logo" class="logo-preview-img">
            <?php else: ?>
                <div class="logo-preview-box"><span class="plus-sign">+</span></div>
            <?php endif; ?>
          </div>
          <input type="file" name="org_logo" id="org_logo" accept="image/*" hidden>
        </div>

        <div class="org-fields">
          <input type="text" name="org_name" value="<?= htmlspecialchars($org_name) ?>" required>
          <input type="text" name="org_code" value="<?= htmlspecialchars($org_code) ?>" required readonly>
          <textarea name="org_description" required><?= htmlspecialchars($org_description) ?></textarea>
          <input type="text" name="org_course" value="<?= htmlspecialchars($org_course) ?>" required>
          <input type="text" name="request_type" value="<?= htmlspecialchars($requestType) ?>" readonly>
          <input type="text" name="organization_type" value="<?= htmlspecialchars($organizationType) ?>" readonly>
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
          <div class="signatory-grid">
              <!-- PRESIDENT CARD -->
              <div class="signatory-card">
                  <div class="sign-box">
                      <?php if ($signFlows['President']['signed']): ?>
                          <img src="<?= $signFlows['President']['signature'] ?>" alt="Signature">
                      <?php elseif ($officerRole === 'President' && $signaturePath): ?>
                          <img src="<?= $signaturePath ?>" alt="Signature">
                      <?php else: ?>
                          <span class="no-sign">No Signature</span>
                      <?php endif; ?>
                  </div>

                  <div class="sign-info">
                      <?php if ($signFlows['President']['signed']): ?>
                          <h3><?= $signFlows['President']['name'] ?></h3>
                          <small>Signed: <?= $signFlows['President']['date'] ?></small>

                      <?php elseif ($officerRole === 'President'): ?>
                          <h3><?= $officerName ?></h3>
                          <input type="hidden" name="president_id" value="<?= $student_id ?>">

                      <?php else: ?>
                          <input list="presidentList" id="president_name" name="president_name" placeholder="Select President">
                          <input type="hidden" id="president_id" name="president_id">
                          <datalist id="presidentList"></datalist>
                      <?php endif; ?>

                      <p class="role">President</p>
                  </div>
              </div>


              <!-- ADVISER CARD -->
              <div class="signatory-card">
                  <div class="sign-box">
                      <?php if ($signFlows['Adviser']['signed']): ?>
                          <img src="<?= $signFlows['Adviser']['signature'] ?>" alt="Signature">
                      <?php else: ?>
                          <span class="no-sign">No Signature</span>
                      <?php endif; ?>
                  </div>

                  <div class="sign-info">
                      <?php if ($signFlows['Adviser']['signed']): ?>
                          <h3><?= $signFlows['Adviser']['name'] ?></h3>
                          <small>Signed: <?= $signFlows['Adviser']['date'] ?></small>
                      <?php else: ?>
                          <input list="adviserList" id="adviser_name" name="adviser_name" placeholder="Select Adviser">
                          <input type="hidden" id="adviser_id" name="adviser_id">
                          <datalist id="adviserList"></datalist>
                      <?php endif; ?>

                      <p class="role">Adviser</p>
                  </div>
              </div>

              <!-- PROGRAM HEAD CARD -->
              <div class="signatory-card">
                  <div class="sign-box">
                      <?php if ($signFlows['Program Head']['signed']): ?>
                          <img src="<?= $signFlows['Program Head']['signature'] ?>" alt="Signature">
                      <?php else: ?>
                          <span class="no-sign">No Signature</span>
                      <?php endif; ?>
                  </div>

                  <div class="sign-info">
                      <?php if ($signFlows['Program Head']['signed']): ?>
                          <h3><?= $signFlows['Program Head']['name'] ?></h3>
                          <small>Signed: <?= $signFlows['Program Head']['date'] ?></small>
                      <?php else: ?>
                          <input list="programheadList" id="programhead_name" name="programhead_name" placeholder="Select Program Head">
                          <input type="hidden" id="programhead_id" name="programhead_id">
                          <datalist id="programheadList"></datalist>
                      <?php endif; ?>

                      <p class="role">Program Head</p>
                  </div>
              </div>

              <!-- DEAN CARD -->
              <div class="signatory-card">
                  <div class="sign-box">
                      <?php if ($signFlows['Dean']['signed']): ?>
                          <img src="<?= $signFlows['Dean']['signature'] ?>" alt="Signature">
                      <?php else: ?>
                          <span class="no-sign">No Signature</span>
                      <?php endif; ?>
                  </div>

                  <div class="sign-info">
                      <?php if ($signFlows['Dean']['signed']): ?>
                          <h3><?= $signFlows['Dean']['name'] ?></h3>
                          <small>Signed: <?= $signFlows['Dean']['date'] ?></small>
                      <?php else: ?>
                          <input type="text" value="<?= $dean['name'] ?>" readonly>
                          <input type="hidden" name="dean_id" value="<?= $dean['id_no'] ?>">
                      <?php endif; ?>

                      <p class="role">Dean</p>
                  </div>
              </div>

              <!-- VP CARD -->
              <div class="signatory-card">
                  <div class="sign-box">
                      <?php if ($signFlows['VP']['signed']): ?>
                          <img src="<?= $signFlows['VP']['signature'] ?>" alt="Signature">
                      <?php else: ?>
                          <span class="no-sign">No Signature</span>
                      <?php endif; ?>
                  </div>

                  <div class="sign-info">
                      <?php if ($signFlows['VP']['signed']): ?>
                          <h3><?= $signFlows['VP']['name'] ?></h3>
                          <small>Signed: <?= $signFlows['VP']['date'] ?></small>
                      <?php else: ?>
                          <input type="text" value="<?= $vp['name'] ?>" readonly>
                          <input type="hidden" name="vp_id" value="<?= $vp['id_no'] ?>">
                      <?php endif; ?>

                      <p class="role">VP</p>
                  </div>
              </div>

              <!-- OSA CARD -->
              <div class="signatory-card">
                  <div class="sign-box">
                      <?php if ($signFlows['OSA']['signed']): ?>
                          <img src="<?= $signFlows['OSA']['signature'] ?>" alt="Signature">
                      <?php else: ?>
                          <span class="no-sign">No Signature</span>
                      <?php endif; ?>
                  </div>

                  <div class="sign-info">
                      <?php if ($signFlows['OSA']['signed']): ?>
                          <h3><?= $signFlows['OSA']['name'] ?></h3>
                          <small>Signed: <?= $signFlows['OSA']['date'] ?></small>
                      <?php else: ?>
                          <input type="text" value="<?= $osa['name'] ?>" readonly>
                          <input type="hidden" name="osa_id" value="<?= $osa['id_no'] ?>">
                      <?php endif; ?>

                      <p class="role">OSA</p>
                  </div>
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

  document.getElementById("adviser_name").addEventListener("input", function(e) {

      let q = this.value;
      if (q.length < 2) return;

      fetch("/officerDashboardCopy/search_advisers.php?q=" + encodeURIComponent(q))
      .then(r => r.json())
      .then(data => {
          let list = document.getElementById("adviserList");
          list.innerHTML = "";
          adviserMap = {};

          data.forEach(a => {
              let opt = document.createElement("option");
              opt.value = a.name;
              list.appendChild(opt);
              adviserMap[a.name] = a.id;
          });

          if (adviserMap[this.value]) {
              document.getElementById("adviser_id").value = adviserMap[this.value];
          }
      });
  });

  document.getElementById("adviser_name").addEventListener("blur", function() {
      if (adviserMap[this.value]) {
          document.getElementById("adviser_id").value = adviserMap[this.value];
      } else {
          this.value = "";
          document.getElementById("adviser_id").value = "";
          alert("Please select an Adviser from the suggestions.");
      }
  });

  let phMap = {};

  document.getElementById("programhead_name").addEventListener("input", function() {

      let q = this.value;
      if (q.length < 2) return;

      fetch("/officerDashboardCopy/search_programhead.php?q=" + encodeURIComponent(q))
      .then(r => r.json())
      .then(data => {
          let list = document.getElementById("programheadList");
          list.innerHTML = "";
          phMap = {};

          data.forEach(p => {
              let opt = document.createElement("option");
              opt.value = p.name;
              list.appendChild(opt);
              phMap[p.name] = p.id;
          });

          if (phMap[this.value]) {
              document.getElementById("programhead_id").value = phMap[this.value];
          }
      });
  });

  document.getElementById("programhead_name").addEventListener("blur", function() {
      if (phMap[this.value]) {
          document.getElementById("programhead_id").value = phMap[this.value];
      } else {
          this.value = "";
          document.getElementById("programhead_id").value = "";
          alert("Please select a Program Head from the suggestions.");
      }
  });


  let presidentInput = document.getElementById("president_name");
  let presidentMap = {};

  if (presidentInput && !presidentInput.readOnly) {

      presidentInput.addEventListener("input", function() {
          let q = this.value;
          if (q.length < 2) return;
          fetch("/officerDashboardCopy/search_president.php?q=" + encodeURIComponent(q))
          .then(r => r.json())
          .then(data => {
              let list = document.getElementById("presidentList");
              list.innerHTML = "";
              presidentMap = {};
              data.forEach(p => {
                  let opt = document.createElement("option");
                  opt.value = p.name;
                  list.appendChild(opt);
                  presidentMap[p.name] = p.id;
              });
          });
      });

      // Set ID on change
      presidentInput.addEventListener("change", function() {
          document.getElementById("president_id").value = presidentMap[this.value] || "";
      });

      // Force valid selection
      presidentInput.addEventListener("blur", function() {
          if (!presidentMap[this.value]) {
              this.value = "";
              document.getElementById("president_id").value = "";
              alert("Please select the President from the suggestions.");
          }
      });
  }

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

    // FIX: Use built-in FormData(form) to capture ALL fields
    const formData = new FormData(form);

    // Override doc_type and doc_purpose for safety
    formData.set("doc_type",
        document.querySelector("input[name='doc_type']:checked")?.value || ""
    );
    formData.set("doc_purpose",
        document.querySelector("input[name='doc_purpose']:checked")?.value || ""
    );

    // Override signatories to ensure correct IDs
    formData.set("president_id", document.getElementById("president_id")?.value || "");
    formData.set("adviser_id", document.getElementById("adviser_id")?.value || "");
    formData.set("programhead_id", document.getElementById("programhead_id")?.value || "");
    formData.set("dean_id", document.querySelector("input[name='dean_id']")?.value || "");
    formData.set("vp_id", document.querySelector("input[name='vp_id']")?.value || "");
    formData.set("osa_id", document.querySelector("input[name='osa_id']")?.value || "");

    // Remove original docs to avoid duplicates
    formData.delete("docs[]");

    // FIX: Only target the 6 document inputs
    const docInputs = document.querySelectorAll('input[name="docs[]"]');

    for (let i = 0; i < selectedPDFs.length; i++) {

        const pdf = selectedPDFs[i];
        const drawings = drawingsMap[pdf?.url];

        if (pdf && drawings && drawings.some(Boolean)) {
            await new Promise(resolve => {
                mergeDrawingsIntoPDF(pdf.url, drawings, mergedBlob => {
                    const file = new File([mergedBlob], pdf.name, { type: 'application/pdf' });
                    formData.append("docs[]", file);
                    resolve();
                });
            });
        } else {
            const input = docInputs[i]; // ← FIXED HERE
            if (input && input.files[0]) {
                formData.append("docs[]", input.files[0]);
            }
        }
    }

    fetch(form.action, {
        method: "POST",
        body: formData
    })
    .then(r => r.text())
    .then(res => {
        alert(res);
        console.log(res);
    })
    .catch(err => {
        alert("Submission failed");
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

  <script>
    document.addEventListener("DOMContentLoaded", () => {

        const hasSignature = <?php echo (!empty($signaturePath)) ? 'true' : 'false'; ?>;

        const modal = document.getElementById('signatureModal');
        const canvas = document.getElementById('signaturePad');
        const ctx = canvas.getContext('2d');
        const clearBtn = document.getElementById('clearBtn');
        const saveBtn = document.getElementById('saveSignatureBtn');
        const uploadInput = document.getElementById('uploadSignature');
        let drawing = false;

        // Show modal if officer has no signature
        if (!hasSignature) modal.style.display = 'flex';

        // DRAWING EVENTS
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
