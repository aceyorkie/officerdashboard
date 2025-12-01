<?php
session_start();
if (!isset($_SESSION['id_no'])) {
    header("Location: officerLogin.php");
    exit();
}

$student_id = $_SESSION['id_no'];

$orgConn = new mysqli('localhost', 'root', '', 'orgportal');
if ($orgConn->connect_error) die("Connection failed (orgportal): " . $orgConn->connect_error);

$practice = new mysqli('localhost', 'root', '', 'practice_db');
if ($practice->connect_error) die("Connection failed (practice_db): " . $practice->connect_error);

$request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;
if ($request_id <= 0) {
    die("Invalid request_id. Access denied.");
}

$officerName = $signaturePath = $officerRole = "";
$stmt = $orgConn->prepare("SELECT name, signature, position FROM officer WHERE id_no = ? LIMIT 1");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
if ($res) {
    $officerName   = $res['name'] ?? '';
    $signaturePath = $res['signature'] ?? '';
    $officerRole   = $res['position'] ?? '';
}
$stmt->close();

$dean = $orgConn->query("SELECT id_no, name, signature FROM dean LIMIT 1")->fetch_assoc() ?: [];
$vp   = $orgConn->query("SELECT id_no, name, signature FROM vp LIMIT 1")->fetch_assoc() ?: [];
$osa  = $orgConn->query("SELECT id_no, name, signature FROM osa LIMIT 1")->fetch_assoc() ?: [];

$docStmt = $practice->prepare("
    SELECT doc_type, file_path, org_code, request_type, organization_type
    FROM document_files
    WHERE request_id = ?
");
$docStmt->bind_param("i", $request_id);
$docStmt->execute();
$docRes = $docStmt->get_result();

$documents = [];
$org_code = $requestType = $organizationType = null;
while ($r = $docRes->fetch_assoc()) {
    $documents[] = $r;
    // capture available org info from any row
    if (empty($org_code) && !empty($r['org_code'])) $org_code = $r['org_code'];
    if (empty($requestType) && !empty($r['request_type'])) $requestType = $r['request_type'];
    if (empty($organizationType) && !empty($r['organization_type'])) $organizationType = $r['organization_type'];
}
$docStmt->close();

/* ---------- Load signature flow for this request ---------- */
$sigStmt = $practice->prepare("SELECT role, signatory_id, status, sequence_order, signed_at FROM signature_flow WHERE request_id = ? ORDER BY sequence_order ASC");
$sigStmt->bind_param("i", $request_id);
$sigStmt->execute();
$sigRes = $sigStmt->get_result();

$signatureFlow = []; // role => row
while ($row = $sigRes->fetch_assoc()) {
    $signatureFlow[$row['role']] = $row;
}
$sigStmt->close();

/* ---------- Helper to fetch signer details (name + signature) ---------- */
function fetchSigner($role, $signatory_id, $orgConn) {
    $out = ['name' => '', 'signature' => '', 'id' => $signatory_id];
    if (empty($signatory_id)) return $out;

    // Choose table depending on role
    $tbl = null;
    if (in_array($role, ['President', 'VP', 'OSA'])) {
        // President is in officer, VP and OSA are single-row tables already loaded
        if ($role === 'President') $tbl = 'officer';
    } elseif ($role === 'Adviser') {
        $tbl = 'adviser';
    } elseif ($role === 'Program Head' || $role === 'ProgramHead' || $role === 'ProgramHead') {
        $tbl = 'programhead';
    } elseif ($role === 'Dean') {
        $tbl = 'dean';
    }

    if ($tbl) {
        $stmt = $orgConn->prepare("SELECT name, signature FROM {$tbl} WHERE id_no = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $signatory_id);
            $stmt->execute();
            $f = $stmt->get_result()->fetch_assoc();
            if ($f) {
                $out['name'] = $f['name'] ?? '';
                $out['signature'] = $f['signature'] ?? '';
            }
            $stmt->close();
        }
    }

    // For VP / OSA / Dean we may use single-row variables from outer scope (handled below)
    return $out;
}

/* ---------- Build signatory view objects ---------- */
$roles_ordered = ['President', 'Adviser', 'Program Head', 'Dean', 'VP', 'OSA'];
$signers = [];
foreach ($roles_ordered as $role) {
    $entry = [
        'role' => $role,
        'status' => $signatureFlow[$role]['status'] ?? null,
        'signatory_id' => $signatureFlow[$role]['signatory_id'] ?? null,
        'signed_at' => $signatureFlow[$role]['signed_at'] ?? null,
        'sequence' => $signatureFlow[$role]['sequence_order'] ?? null,
        'name' => '',
        'signature' => ''
    ];

    // Fill names/signatures
    if ($role === 'Dean' && !empty($dean)) {
        $entry['name'] = $dean['name'] ?? '';
        $entry['signature'] = $dean['signature'] ?? '';
    } elseif ($role === 'VP' && !empty($vp)) {
        $entry['name'] = $vp['name'] ?? '';
        $entry['signature'] = $vp['signature'] ?? '';
    } elseif ($role === 'OSA' && !empty($osa)) {
        $entry['name'] = $osa['name'] ?? '';
        $entry['signature'] = $osa['signature'] ?? '';
    } else {
        if (!empty($entry['signatory_id'])) {
            $found = fetchSigner($role, $entry['signatory_id'], $orgConn);
            $entry['name'] = $found['name'];
            $entry['signature'] = $found['signature'];
        }
    }

    $signers[$role] = $entry;
}

/* ---------- Load organization details by org_code ---------- */
$orgData = null;
if (!empty($org_code)) {
    // First check academic dtp_organization
    $stmt = $orgConn->prepare("SELECT org_name, org_code, org_description, org_course, org_logo FROM dtp_organization WHERE org_code = ? LIMIT 1");
    $stmt->bind_param("s", $org_code);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $orgData = $res->fetch_assoc();
    } else {
        // fallback to nonacad_organization
        $stmt = $orgConn->prepare("SELECT org_name, org_code, org_description, org_logo FROM nonacad_organization WHERE org_code = ? LIMIT 1");
        $stmt->bind_param("s", $org_code);
        $stmt->execute();
        $res2 = $stmt->get_result();
        if ($res2 && $res2->num_rows > 0) {
            $orgData = $res2->fetch_assoc();
        }
        if (isset($stmt) && $stmt) $stmt->close();
    }
    if (isset($stmt) && $stmt) $stmt->close();
}

$orgConn->close();
$practice->close();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Officer - Accreditation Request</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
  <script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
  <link rel="stylesheet" href="/officerDashboardCopy/officer/css/e-v-o.css">
  <style>
    /* small styling adjustments for sign cards */
    .signatory-card { display:inline-block; width:160px; padding:12px; margin:8px; border:1px solid #ddd; border-radius:8px; vertical-align:top; text-align:center; }
    .sign-box img { max-width:120px; height:auto; display:block; margin:0 auto 6px; }
    .no-sign { color:#aaa; font-size:14px; }
    .doc-list table { width:100%; border-collapse:collapse; }
    .doc-list td, .doc-list th { padding:6px; border-bottom:1px solid #eee; }
    #docPreview { min-height:200px; border:1px solid #ddd; padding:12px; background:#fafafa; }
  </style>
</head>
<body>
  <nav>
    <div class="nav-left"><img src="/officerDashboardCopy/greetings/umdc-logo.png" alt="Logo" class="logo"></div>
    <div class="nav-center">
      <a href="#home" onclick="home()">Home</a>
      <a href="GMITSmembers.php">Members</a>
      <a href="#about" onclick="about()">About</a>
    </div>
    <div class="nav-right"><a href="#profile" onclick="profile()">Profile</a></div>
  </nav>

  <div class="main-container">
    <h2>Accreditation / Re-accreditation Request — <?php echo htmlspecialchars($orgData['org_name'] ?? 'Preview'); ?></h2>

    <div class="Documents-box">
      <form id="officerForm" method="POST" action="submit_drawn_documents.php" enctype="multipart/form-data">
        <input type="hidden" id="request_id" name="request_id" value="<?= htmlspecialchars($request_id) ?>">
        <input type="hidden" name="role" id="role_input" value="President">

        <div class="org-details-flex">
          <div class="org-logo-upload">
            <?php if (!empty($orgData['org_logo'])): ?>
              <img src="/officerDashboardCopy/create_org/<?php echo htmlspecialchars($orgData['org_logo']); ?>" alt="Organization Logo" class="logo-preview-img" style="max-width:120px;">
            <?php else: ?>
              <div class="logo-preview-box"><span class="plus-sign">+</span></div>
            <?php endif; ?>
          </div>

          <div class="org-fields">
            <input type="text" name="org_name" placeholder="Organization Name" value="<?php echo htmlspecialchars($orgData['org_name'] ?? ''); ?>" readonly>
            <input type="text" name="org_code" placeholder="Organization Code" value="<?php echo htmlspecialchars($orgData['org_code'] ?? $org_code); ?>" readonly>
            <textarea name="org_description" placeholder="Organization Description" readonly><?php echo htmlspecialchars($orgData['org_description'] ?? ''); ?></textarea>
            <input type="text" name="org_course" placeholder="Course/Department" value="<?php echo htmlspecialchars($orgData['org_course'] ?? ''); ?>" readonly>
            <input type="text" name="request_type" placeholder="Request Type" value="<?php echo htmlspecialchars($requestType ?? ''); ?>" readonly>
            <input type="text" name="organization_type" placeholder="Organization Type" value="<?php echo htmlspecialchars($organizationType ?? ''); ?>" readonly>
          </div>
        </div>

        <div class="flex-container" style="display:flex; gap:18px;">
          <div class="doc-list" id="docList" style="flex:1; max-width:360px;">
            <table>
              <thead><tr><th>Type</th><th>Action</th></tr></thead>
              <tbody>
              <?php if (empty($documents)): ?>
                <tr><td colspan="2">No documents found for this request.</td></tr>
              <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($doc['doc_type']); ?></td>
                    <td><button type="button" onclick="loadPreview('<?php echo addslashes($doc['file_path']); ?>')">View</button></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="preview-container" style="flex:2;">
            <div id="docPreview"><p style="color:#888">Select a document to preview and (if you are President) sign/annotate it here.</p></div>
          </div>
        </div>

        <div style="margin-top:18px;">
          <h4>Signatories / Progress</h4>
          <div class="select-approvers">
            <?php foreach ($signers as $roleName => $s): ?>
              <div class="signatory-card">
                <div class="sign-box">
                  <?php if (!empty($s['signature']) && $s['status'] === 'signed'): ?>
                    <img src="<?php echo htmlspecialchars($s['signature']); ?>" alt="signature">
                  <?php else: ?>
                    <div class="no-sign"><?php echo ($s['status'] === 'signed') ? 'Signed' : 'No Signature'; ?></div>
                  <?php endif; ?>
                </div>

                <div class="sign-info">
                  <?php if (!empty($s['name'])): ?>
                    <strong><?php echo htmlspecialchars($s['name']); ?></strong><br>
                  <?php else: ?>
                    <input type="text" value="<?php echo ($roleName === 'President' && $officerRole === 'President') ? htmlspecialchars($officerName) : ''; ?>" readonly>
                  <?php endif; ?>

                  <input type="hidden" name="<?php echo strtolower(str_replace(' ', '_', $roleName)); ?>_id" value="<?php echo htmlspecialchars($s['signatory_id']); ?>">
                  <div class="role"><?php echo htmlspecialchars($roleName); ?></div>
                  <div style="font-size:12px;color:#666;"><?php echo htmlspecialchars($s['status'] ?? 'pending'); ?><?php echo !empty($s['signed_at']) ? " — " . htmlspecialchars($s['signed_at']) : ''; ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div style="margin-top:18px;">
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
/* ---------- PDF preview + annotate client code ---------- */
let currentPDFPath = null;
let canvasRefs = {}; // page => canvas
let annotationsStore = {}; // path => { page: dataURL }

function loadPreview(path) {
  currentPDFPath = path;
  canvasRefs = {};
  const container = document.getElementById('docPreview');
  container.innerHTML = '';

  const ext = path.split('.').pop().toLowerCase();
  if (ext === 'pdf') {
    pdfjsLib.getDocument(path).promise.then(pdf => {
      container.innerHTML = '';
      for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
        pdf.getPage(pageNum).then(page => {
          const scale = 1.0;
          const viewport = page.getViewport({ scale });

          const wrapper = document.createElement('div');
          wrapper.style.position = 'relative';
          wrapper.style.marginBottom = '12px';

          const pdfCanvas = document.createElement('canvas');
          pdfCanvas.width = viewport.width;
          pdfCanvas.height = viewport.height;
          wrapper.appendChild(pdfCanvas);

          const drawCanvas = document.createElement('canvas');
          drawCanvas.width = viewport.width;
          drawCanvas.height = viewport.height;
          drawCanvas.style.position = 'absolute';
          drawCanvas.style.top = '0';
          drawCanvas.style.left = '0';
          drawCanvas.style.cursor = 'crosshair';
          drawCanvas.style.zIndex = 2;
          wrapper.appendChild(drawCanvas);

          container.appendChild(wrapper);

          const ctx = pdfCanvas.getContext('2d');
          page.render({ canvasContext: ctx, viewport }).promise.then(() => {
            const dctx = drawCanvas.getContext('2d');
            let drawing = false;
            drawCanvas.addEventListener('mousedown', () => { drawing = true; dctx.beginPath(); });
            drawCanvas.addEventListener('mouseup', () => { drawing = false; dctx.beginPath(); });
            drawCanvas.addEventListener('mouseout', () => { drawing = false; dctx.beginPath(); });
            drawCanvas.addEventListener('mousemove', (e) => {
              if (!drawing) return;
              const rect = drawCanvas.getBoundingClientRect();
              const x = (e.clientX - rect.left) * (drawCanvas.width / rect.width);
              const y = (e.clientY - rect.top) * (drawCanvas.height / rect.height);
              dctx.lineWidth = 2;
              dctx.lineCap = 'round';
              dctx.strokeStyle = '#000';
              dctx.lineTo(x, y);
              dctx.stroke();
              dctx.beginPath();
              dctx.moveTo(x, y);
            });

            // restore saved annotations if any
            const saved = annotationsStore[path] && annotationsStore[path][pageNum];
            if (saved) {
              const img = new Image();
              img.onload = () => dctx.drawImage(img, 0, 0, drawCanvas.width, drawCanvas.height);
              img.src = saved;
            }

            canvasRefs[pageNum] = drawCanvas;
          });
        });
      }
    }).catch(err => {
      document.getElementById('docPreview').innerHTML = '<p style="color:#c00">Failed to load PDF.</p>';
      console.error(err);
    });
  } else {
    document.getElementById('docPreview').innerHTML = `<img src="${path}" style="max-width:100%;">`;
  }
}

/* ---------- Submit annotated PDF (President only) ---------- */
document.getElementById('submitBtn')?.addEventListener('click', async () => {
  if ('<?= addslashes($officerRole) ?>' !== 'President') {
    alert('Only the President may sign here.');
    return;
  }
  if (!currentPDFPath) { alert('No document selected.'); return; }

  // collect canvases into annotationsStore for currentPDFPath
  if (!annotationsStore[currentPDFPath]) annotationsStore[currentPDFPath] = {};
  Object.entries(canvasRefs).forEach(([page, canvas]) => {
    annotationsStore[currentPDFPath][page] = canvas.toDataURL();
  });

  // Merge annotations into PDF using PDF-LIB
  try {
    const existingPdfBytes = await fetch(currentPDFPath).then(r => r.arrayBuffer());
    const pdfDoc = await PDFLib.PDFDocument.load(existingPdfBytes);

    for (const [pageNumStr, dataURL] of Object.entries(annotationsStore[currentPDFPath] || {})) {
      const pageIndex = parseInt(pageNumStr, 10) - 1;
      if (pageIndex < 0 || pageIndex >= pdfDoc.getPageCount()) continue;
      const pngBytes = await (await fetch(dataURL)).arrayBuffer();
      const pngImage = await pdfDoc.embedPng(pngBytes);
      const page = pdfDoc.getPage(pageIndex);
      const { width, height } = page.getSize();
      page.drawImage(pngImage, { x:0, y:0, width, height });
    }

    const finalPdfBytes = await pdfDoc.save();
    const finalBlob = new Blob([finalPdfBytes], { type: 'application/pdf' });

    const fd = new FormData();
    fd.append('request_id', document.getElementById('request_id').value);
    fd.append('role', 'President');
    fd.append('original_path', currentPDFPath);
    fd.append('final_pdf', finalBlob, (currentPDFPath.split('/').pop() || 'annotated.pdf'));

    const res = await fetch('submit_drawn_documents.php', { method: 'POST', body: fd });
    const json = await res.json().catch(() => null);
    if (!res.ok) { alert('Submit failed'); console.error('submit error', res.status, json); return; }
    if (json && json.status === 'success') {
      alert('Document(s) submitted successfully.');
      // reload to show updated signatures/status
      setTimeout(()=> location.reload(), 700);
    } else {
      alert('Server returned an error. See console.');
      console.log(json);
    }
  } catch (err) {
    console.error(err);
    alert('Error preparing submission: ' + err.message);
  }
});

/* ---------- Reject handler (President OR role with permission) ---------- */
document.getElementById('rejectBtn')?.addEventListener('click', function(){
  if (!confirm('Reject and reset submitted documents?')) return;
  const reqId = document.getElementById('request_id').value;
  fetch('reject_documents.php', {
    method:'POST',
    body: new URLSearchParams({ request_id: reqId })
  })
  .then(r => r.text())
  .then(txt => { alert(txt); location.reload(); })
  .catch(err => { console.error(err); alert('Failed to reject'); });
});
</script>
</body>
</html>
