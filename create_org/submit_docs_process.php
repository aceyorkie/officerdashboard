<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "practice_db");
if ($conn->connect_error) die("DB error: " . $conn->connect_error);

require_once "../notification.php";

session_start();
$officer_id = $_SESSION['id_no'] ?? null;
if (!$officer_id) die("Not authenticated");

$officer_name = "";
$officerRole = "";

$org = new mysqli("localhost","root","","orgportal");
$stmt = $org->prepare("SELECT name, position FROM officer WHERE id_no = ?");
$stmt->bind_param("i",$officer_id);
$stmt->execute();
$stmt->bind_result($officer_name, $officerRole);
$stmt->fetch();
$stmt->close();
$org->close();

$org_id = time();
$request_id = $officer_id;

$adviser_id      = $_POST["adviser_id"]      ?? null;
$programhead_id  = $_POST["programhead_id"]  ?? null;
$org_code        = $_POST["org_code"]        ?? null;
$doc_type        = $_POST["doc_type"]        ?? null;
$doc_purpose     = $_POST["doc_purpose"]     ?? null;

$doc_types = [
    "Application Letter",
    "Constitution and By-laws",
    "List of Officers and Members",
    "Advisorship Letter",
    "Annual Operational Plan",
    "Additional Document"
];

$upload_dir = "docs/" . $request_id;
if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

if (!empty($_FILES['docs']['tmp_name'])) {
    foreach ($_FILES['docs']['tmp_name'] as $i => $tmp) {

        if (!$tmp) continue;

        $file_name = basename($_FILES['docs']['name'][$i]);
        $safe_name = time() . "_" . preg_replace("/[^a-zA-Z0-9_\.-]/","_",$file_name);
        $target = $upload_dir . "/" . $safe_name;

        move_uploaded_file($tmp, $target);

        $docLabel = $doc_types[$i];

        /* FIXED CHECK (use saved filename) */
        $q = $conn->prepare("SELECT COUNT(*) FROM document_files WHERE org_id=? AND file_name=?");
        $q->bind_param("is",$org_id,$safe_name);
        $q->execute();
        $q->bind_result($exists);
        $q->fetch();
        $q->close();

        if ($exists == 0) {
            $stmt = $conn->prepare("
                INSERT INTO document_files 
                (request_id, org_id, file_name, file_path, doc_type, org_code, request_type, organization_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iissssss",
                $request_id,
                $org_id,
                $safe_name,
                $target,
                $docLabel,
                $org_code,
                $doc_type,
                $doc_purpose
            );
            $stmt->execute();
            $stmt->close();
        }
    }
}

/* SIGNATURE FLOW */
$check = $conn->prepare("SELECT COUNT(*) FROM signature_flow WHERE request_id=?");
$check->bind_param("i",$request_id);
$check->execute();
$check->bind_result($c);
$check->fetch();
$check->close();

if ($c == 0) {
    $dean_id = $_POST["dean_id"] ?? null;
    $vp_id   = $_POST["vp_id"] ?? null;
    $osa_id  = $_POST["osa_id"] ?? null;

    if ($doc_purpose === "Academic" || $doc_purpose === "Department") {
        $roles = [
            ["President",     null],
            ["Adviser",       $adviser_id],
            ["Program Head",  $programhead_id],
            ["Dean",          $dean_id],
            ["VP",            $vp_id],
            ["OSA",           $osa_id]
        ];
    } else {
        $roles = [
            ["President",     null],
            ["Adviser",       $adviser_id],
            ["Dean",          $dean_id],
            ["VP",            $vp_id],
            ["OSA",           $osa_id]
        ];
    }

    foreach ($roles as $i => [$role, $signId]) {

        $seq = $i + 1;

        if ($role === "President") {
            if ($officerRole === "President") {
                $status = "signed";
                $signed_at = date("Y-m-d H:i:s");
                $signId = $officer_id;
            } else {
                $status = "pending";
                $signed_at = null;
                sendRoleNotification("President", $request_id, $officer_name);
            }

            $stmt = $conn->prepare("
                INSERT INTO signature_flow 
                (request_id, org_id, role, sequence_order, status, signatory_id, signed_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iisssis",
                $request_id,
                $org_id,
                $role,
                $seq,
                $status,
                $signId,
                $signed_at
            );
            $stmt->execute();
            $stmt->close();
            continue;
        }

        $status = ($i == 1) ? "pending" : "waiting";

        $stmt = $conn->prepare("
            INSERT INTO signature_flow 
            (request_id, org_id, role, sequence_order, status, signatory_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iisssi",
            $request_id,
            $org_id,
            $role,
            $seq,
            $status,
            $signId
        );

        $stmt->execute();
        $stmt->close();
    }
}

if (!empty($adviser_id))
    sendNotification($adviser_id, "Adviser", $request_id, $officer_name, $org_id);

if (
    ($doc_purpose === "Academic" || $doc_purpose === "Department")
    && !empty($programhead_id)
) {
    sendNotification($programhead_id, "Program Head", $request_id, $officer_name, $org_id);
}

if (!empty($dean_id))
    sendNotification($dean_id, "Dean", $request_id, $officer_name, $org_id);

if (!empty($vp_id))
    sendNotification($vp_id, "VP", $request_id, $officer_name, $org_id);

if (!empty($osa_id))
    sendNotification($osa_id, "OSA", $request_id, $officer_name, $org_id);

if ($doc_type === "Accreditation" || $doc_type === "Re-Accreditation") {

    $org_name = $_POST['org_name'] ?? '';
    $org_desc = $_POST['org_description'] ?? '';
    $org_course = $_POST['org_course'] ?? '';
    $org_department = $_POST['org_department'] ?? '';

    if ($org_name && $org_code && $org_desc) {

        $logo_path = null;

        if (!empty($_FILES['org_logo']['tmp_name'])) {
            $logo = $_FILES['org_logo'];
            $safe_logo = "org_logos/" . time() . "_" . basename($logo['name']);
            move_uploaded_file($logo['tmp_name'], $safe_logo);
            $logo_path = $safe_logo;
        }

        $db = new mysqli("localhost","root","","orgportal");

        if ($doc_purpose === "Academic") {
            $stmt = $db->prepare("
                INSERT INTO dtp_organization
                (org_id, org_code, org_name, org_description, org_course, org_department, org_logo, org_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("issssss", $org_id, $org_code,$org_name,$org_desc,$org_course,$org_department,$logo_path);
        } elseif ($doc_purpose === "Non-Academic") {
            $stmt = $db->prepare("
                INSERT INTO nonacad_organization
                (org_id, org_code, org_name, org_description, org_logo, org_status)
                VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("issss",$org_id, $org_code,$org_name,$org_desc,$logo_path);
        } elseif ($doc_purpose === "Department") {
            $stmt = $db->prepare("
                INSERT INTO department
                (org_id, dept_code, dept_name, dept_description, dept_logo, dept_status)
                VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->bind_param("issss", $org_id, $org_code,$org_name, $org_desc, $logo_path );
        }
        $stmt->execute();
        $stmt->close();

        $updateOfficer = $db->prepare("
            UPDATE officer
            SET organization = ?
            WHERE id_no = ?
        ");
        $updateOfficer->bind_param("si", $org_code, $officer_id);
        $updateOfficer->execute();
        $updateOfficer->close();

        $db->close();
    }
}

echo "Documents submitted successfully.";
exit;

?>
