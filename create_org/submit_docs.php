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

$stmt = $conn->prepare("SELECT name, signature, position FROM officer WHERE id_no = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$officerName = $result ? $result['name'] : '';
$signaturePath = $result ? $result['signature'] : '';
$officerRole = $result ? $result['position'] : '';
$stmt->close();

$checkSig = $conn->prepare("SELECT signature FROM officer WHERE id_no = ?");
$checkSig->bind_param("s", $student_id);
$checkSig->execute();
$sigResult = $checkSig->get_result()->fetch_assoc();
$hasSignature = !empty($sigResult['signature']);
$checkSig->close();

$dean = $conn->query("SELECT id_no, name FROM dean LIMIT 1")->fetch_assoc();
$vp   = $conn->query("SELECT id_no, name FROM vp LIMIT 1")->fetch_assoc();
$osa  = $conn->query("SELECT id_no, name FROM osa LIMIT 1")->fetch_assoc();

$mysqli = new mysqli('localhost', 'root', '', 'practice_db');
if ($mysqli->connect_error) {
  die("Connection failed: " . $mysqli->connect_error);
}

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

    $signID = $r['signatory_id'];

    if ($role === 'President') {
        $q = $conn->prepare("SELECT name, signature FROM officer WHERE id_no=? LIMIT 1");
    } elseif ($role === 'Adviser') {
        $q = $conn->prepare("SELECT name, signature FROM adviser WHERE id_no=? LIMIT 1");
    } elseif ($role === 'Program Head') {
        $q = $conn->prepare("SELECT name, signature FROM adviser WHERE id_no=? LIMIT 1");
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
</head>
<body>
  <nav>
    <div class="nav-left">
      <img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="logo">
    </div>
    <div class="nav-center">
      <a href="/officerDashboardCopy/GMITSofficer.php">Home</a>
      <a href="/officerDashboardCopy/GMITSmembers.php">Members</a>
      <a href="/officerDashboardCopy/archives/archive.php">Archives</a>
      <a href="/officerDashboardCopy/about/about.php">About</a>
      <a href="/officerDashboardCopy/calendar/calendar.php">Calendar</a>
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
          <input type="text" name="org_code" placeholder="Abbreviation Name" required>
          <textarea name="org_description" placeholder="Organization Description" required></textarea>
          <input type="text" name="org_course" placeholder="Course">
          <input type="text" name="org_department" placeholder="Department">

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
              $fileName = 'No file chosen';
              $fileUrl  = '';

              echo "<tr class='$rowClass'>
                <td>$label</td>
                <td>
                  <div class='custom-file-wrapper'>
                    <label class='custom-file-label' for='file_upload$index'>📎 Choose File</label>
                    <input type='file' name='docs[]' id='file_upload$index' accept='application/pdf'>
                    <span class='file-name'>$fileName</span>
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
        </div>
      </div>

      <div class="doc-meta-wrapper">
        <div class="doc-category">
          <label><strong>Document Type:</strong></label><br>
          <label><input type="radio" name="doc_type" value="Accreditation" required> Accreditation</label><br>
          <label><input type="radio" name="doc_type" value="Re-accreditation"> Re-accreditation</label>
        </div>

        <div class="doc-category">
          <label><strong>Organization Type:</strong></label><br>
          <label><input type="radio" name="doc_purpose" value="Academic" required> Academic</label>
          <label><input type="radio" name="doc_purpose" value="Non-Academic"> Non-Academic</label>
          <label><input type="radio" name="doc_purpose" value="Department"> Department</label>
        </div>
    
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
                <input list="adviserList" id="programhead_name" name="programhead_name" placeholder="Select Program Head">
                <input type="hidden" id="programhead_id" name="programhead_id">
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
      </div>
      <button type="submit">Submit Documents</button>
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

    fetch("/officerDashboardCopy/search_advisers.php?q=" + encodeURIComponent(q))
    .then(r => r.json())
    .then(data => {
      let list = document.getElementById("adviserList");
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

      presidentInput.addEventListener("change", function() {
        document.getElementById("president_id").value = presidentMap[this.value] || "";
      });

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
  document.getElementById("docForm").addEventListener("submit", function (e) {
      e.preventDefault();

      const form = e.target;
      const formData = new FormData(form);

      fetch(form.action, {
          method: "POST",
          body: formData
      })
      .then(r => r.text())
      .then(res => {
          alert("Documents submitted successfully!");

          // Reset form
          form.reset();

          // Reset filenames
          document.querySelectorAll('.file-name').forEach(span => {
              span.textContent = 'No file chosen';
          });

          // Reset logo preview
          const previewImg = document.getElementById('logoPreview');
          const plus = document.querySelector('.plus-sign');
          if (previewImg) {
              previewImg.src = "";
              previewImg.style.display = "none";
          }
          if (plus) plus.style.opacity = 1;

          window.scrollTo({ top: 0, behavior: 'smooth' });
      })
      .catch(err => {
          alert("Submission failed");
          console.error(err);
      });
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
