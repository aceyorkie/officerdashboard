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
$stmt->bind_param("i", $student_id);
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
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Event Document Submission</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
       <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/officerDashboardCopy/create_event/css/Documents.css">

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

<h2>Event Documents Submission</h2>

<div class="Documents">
  <div class="download-container">
    <a href="/officerDashboardCopy/create_event/downlodable-zip/Event_Documents.zip" download class="download-button">
      Download ZIP
    </a>
  </div>

  <form method="POST" action="/officerDashboardCopy/create_event/event_docs_process.php" enctype="multipart/form-data" id="docForm">
    <input type="hidden" name="request_id" value="<?php echo $student_id; ?>">

    <div class="org-details-flex">
      <div class="org-fields">
        <input type="text" name="event_name" placeholder="Event/Activity" required>
        <input type="text" name="event_loc" placeholder="Location" required>
        <input type="time" name="event_time" required>
        <input type="date" name="event_date" required>
        <input type="text" name="event_course" placeholder="Course/Department">
        <input type="text" name="event_org" placeholder="Organization (if applicable)">
        <input type="hidden" name="doc_type" value="Event">
      </div>
    </div>

    <!-- FILE UPLOAD TABLE -->
    <table class="doc-upload">
      <thead>
        <tr>
          <th>Documents</th>
          <th>Upload (PDF)</th>
        </tr>
      </thead>

      <?php
      $docLabels = [
        "Cover Letter",
        "Activity Proposal",
        "Financial Due Diligence",
        "Letter of Withdrawal",
        "Documentation Report",
        "Minutes of Meeting"
      ];

      foreach ($docLabels as $i => $label) {
        echo "
        <tr>
          <td>$label</td>
          <td>
            <div class='custom-file-wrapper'>
              <label class='custom-file-label' for='file$i'>📎 Choose File</label>
              <input type='file' id='file$i' name='docs[]' accept='application/pdf' required>
              <span class='file-name'>No file chosen</span>
            </div>
          </td>
        </tr>";
      }
      ?>
    </table>

    <!-- EVENT TYPE -->
    <div class="doc-category">
        <label><strong>Event Type:</strong></label>

        <div class="event-type-options">

            <label class="event-type-card">
                <input type="radio" name="doc_purpose" value="Institutional" required>
                <span class="event-type-text">Institutional</span>
            </label>

            <label class="event-type-card">
                <input type="radio" name="doc_purpose" value="Organizational">
                <span class="event-type-text">Organizational</span>
            </label>

        </div>
    </div>

    <!-- SIGNATORIES -->
    <h4>Select Signatories</h4>

    <div class="signatory-grid">
        <!-- PRESIDENT CARD -->
        <div class="signatory-card">
            <div class="sign-box">
                <?php if ($officerRole === 'President' && $signaturePath): ?>
                    <img src="<?= $signaturePath ?>" alt="Signature">
                <?php else: ?>
                    <span class="no-sign">No Signature</span>
                <?php endif; ?>
            </div>

            <div class="sign-info">

                <?php if ($officerRole === 'President'): ?>

                    <!-- Show President Name -->
                    <h3><?= $officerName ?></h3>
                    <input type="hidden" name="president_id" value="<?= $student_id ?>">

                <?php else: ?>

                    <!-- Show Autocomplete Input -->
                    <input list="presidentList" 
                          id="president_name" 
                          name="president_name" 
                          placeholder="Select President"
                          autocomplete="off">

                    <input type="hidden" id="president_id" name="president_id">
                    <datalist id="presidentList"></datalist>

                <?php endif; ?>

                <p class="role">President</p>
            </div>
        </div>


        <!-- ADVISER CARD -->
        <div class="signatory-card">
            <div class="sign-box"><span class="no-sign">No Signature</span></div>
            <div class="sign-info">
                <input list="adviserList" id="adviser_name" name="adviser_name" placeholder="Select Adviser">
                <input type="hidden" id="adviser_id" name="adviser_id">
                <datalist id="adviserList"></datalist>
                <p class="role">Adviser</p>
            </div>
        </div>

        <!-- PROGRAM HEAD CARD -->
        <div class="signatory-card">
            <div class="sign-box"><span class="no-sign">No Signature</span></div>
            <div class="sign-info">
                <input list="programheadList" id="programhead_name" name="programhead_name" placeholder="Select Program Head">
                <input type="hidden" id="programhead_id" name="programhead_id">
                <datalist id="programheadList"></datalist>
                <p class="role">Program Head</p>
            </div>
        </div>

        <!-- DEAN CARD -->
        <div class="signatory-card">
            <div class="sign-box"><span class="no-sign">No Signature</span></div>
            <div class="sign-info">
                <input type="text" value="<?= $dean['name'] ?>" readonly>
                <input type="hidden" name="dean_id" value="<?= $dean['id_no'] ?>">
                <p class="role">Dean</p>
            </div>
        </div>

        <!-- OSA CARD -->
        <div class="signatory-card">
            <div class="sign-box"><span class="no-sign">No Signature</span></div>
            <div class="sign-info">
                <input type="text" value="<?= $osa['name'] ?>" readonly>
                <input type="hidden" name="osa_id" value="<?= $osa['id_no'] ?>">
                <p class="role">OSA</p>
            </div>
        </div>

        <!-- VP CARD -->
        <div class="signatory-card">
            <div class="sign-box"><span class="no-sign">No Signature</span></div>
            <div class="sign-info">
                <input type="text" value="<?= $vp['name'] ?>" readonly>
                <input type="hidden" name="vp_id" value="<?= $vp['id_no'] ?>">
                <p class="role">VP</p>
            </div>
        </div>

    </div>


    <button type="submit" style="margin-top:15px;">Submit Documents</button>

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

<!-- UPDATE FILE NAME DISPLAY -->
<script>
document.querySelectorAll("input[type='file']").forEach(input => {
  input.addEventListener("change", function() {
    let span = this.closest(".custom-file-wrapper").querySelector(".file-name");
    span.textContent = this.files[0] ? this.files[0].name : "No file chosen";
  });
});
</script>

<!-- SIGNATURE CLICK -->
<script>
function triggerFileInput(role) {
  document.getElementById(role + "_file").click();
}
</script>

<!-- AUTOCOMPLETE SCRIPTS -->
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
