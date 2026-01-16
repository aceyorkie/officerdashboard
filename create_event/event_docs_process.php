<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/event_error.log');

session_start();
$submitter_id = null;
$submitter_role = null;

if (isset($_SESSION['id_no'])) {
    $submitter_id = $_SESSION['id_no'];
    $submitter_role = 'Officer';
}

if (isset($_SESSION['adviser_id'])) {
    $submitter_id = $_SESSION['adviser_id'];
    $submitter_role = 'Adviser';
}

if (!$submitter_id || !$submitter_role) {
    header("Location: ../officerLogin.php");
    exit();
}

/* DATABASE CONNECTIONS */
$conn = new mysqli('localhost', 'root', '', 'practice_db');
if ($conn->connect_error) die("practice_db Connection failed.");

$orgConn = new mysqli('localhost', 'root', '', 'orgportal');
if ($orgConn->connect_error) die("orgportal Connection failed.");

require_once '../notification.php';

/* GET OFFICER NAME */
$submitter_name = '';

if ($submitter_role === 'Officer') {
    $stmt = $orgConn->prepare("SELECT name FROM officer WHERE id_no = ?");
} else {
    $stmt = $orgConn->prepare("SELECT name FROM adviser WHERE id_no = ?");
}

$stmt->bind_param("s", $submitter_id);
$stmt->execute();
$stmt->bind_result($submitter_name);
$stmt->fetch();
$stmt->close();

error_log("Submitter Name: " . ($submitter_name ?: 'EMPTY'));

/* PROCESS FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* 1️⃣ CREATE EVENT MASTER ENTRY */
    $master = $conn->prepare("INSERT INTO event_master (created_at) VALUES (NOW())");
    $master->execute();
    $event_id = $conn->insert_id;
    $master->close();

    error_log("Event created with ID: $event_id");

    /* SIGNATORIES (read from submitted form) */
    $president_id_submitted = $_POST['president_id'] ?? null; // new
    $adviser_id     = $_POST['adviser_id'] ?? null;
    $programhead_id = $_POST['programhead_id'] ?? null;
    $dean_id        = $_POST['dean_id'] ?? null;
    $vp_id          = $_POST['vp_id'] ?? null;
    $osa_id         = $_POST['osa_id'] ?? null;

    $request_id = $_POST['request_id'];

    /* DOCUMENT TYPES */
    $doc_types = [
        "Cover Letter",
        "Activity Proposal",
        "Financial Due Diligence",
        "Letter of withdrawal",
        "Documentation Report",
        "Minutes of Meeting"
    ];

    /* 4️⃣ FILE UPLOAD */
    $upload_dir = "docs/$event_id";
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

    if (!empty($_FILES['docs']['tmp_name']) && is_array($_FILES['docs']['tmp_name'])) {
        foreach ($_FILES['docs']['tmp_name'] as $i => $tmp_name) {
            if (!$tmp_name) continue;

            $original_name = basename($_FILES['docs']['name'][$i]);
            $clean_name = time() . "_" . preg_replace("/[^A-Za-z0-9._-]/", "_", $original_name);
            $target = "$upload_dir/$clean_name";
            move_uploaded_file($tmp_name, $target);

            $doc_type = $doc_types[$i] ?? 'Document';

            $insertDoc = $conn->prepare("
                INSERT INTO event_document_files 
                (event_id, request_id, file_name, file_path, doc_type, event_type, event_name)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $insertDoc->bind_param(
                "iisssss",
                $event_id,
                $request_id,
                $clean_name,
                $target,
                $doc_type,
                $_POST['doc_purpose'],
                $_POST['event_name']
            );
            $insertDoc->execute();
            $insertDoc->close();
        }
    }

    /* 5️⃣ SIGNATURE FLOW CREATION (fixed & respects submitted president_id) */
    $check = $conn->prepare("
        SELECT COUNT(*) 
        FROM event_signature_flow 
        WHERE request_id = ? AND event_id = ?
    ");
    $check->bind_param("ii", $request_id, $event_id);
    $check->execute();
    $check->bind_result($existsFlow);
    $check->fetch();
    $check->close();

    if ($existsFlow == 0) {
        /* FIND PRESIDENT from DB as fallback */
        $president_id_db = null;
        $pres = $orgConn->prepare("SELECT id_no FROM officer WHERE position = 'President' LIMIT 1");
        $pres->execute();
        $pres->bind_result($president_id_db);
        $pres->fetch();
        $pres->close();

        /* Prefer the submitted president_id if provided */
        $president_id = (!empty($president_id_submitted) ? $president_id_submitted : $president_id_db);

        /* ROLE ORDER */
        $roles = ['President', 'Adviser', 'Program Head', 'Dean', 'VP', 'OSA'];

        /* Remove Program Head for Institutional */
        if (isset($_POST['doc_purpose']) && $_POST['doc_purpose'] === "Institutional") {
            $roles = array_diff($roles, ['Program Head']);
        }

        /* Re-index to guarantee consecutive indices */
        $roles = array_values($roles);

        /* Role -> ID mapping (use selected president if any) */
        $roleID = [
            "President" => $president_id,
            "Adviser" => $adviser_id,
            "Program Head" => $programhead_id,
            "Dean" => $dean_id,
            "VP" => $vp_id,
            "OSA" => $osa_id
        ];

        /* Use an explicit order counter */
        $order = 1;

        foreach ($roles as $role) {
            $sign_id = $roleID[$role] ?? null;

            $status = ($role === "President" && $sign_id == $submitter_id) ? "signed" : "pending";

            if ($sign_id) {
                $stmt = $conn->prepare("
                    INSERT INTO event_signature_flow 
                    (event_id, request_id, role, sequence_order, status, signatory_id)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("issisi",
                    $event_id, $request_id, $role,
                    $order, $status, $sign_id
                );
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO event_signature_flow 
                    (event_id, request_id, role, sequence_order, status)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("iisis",
                    $event_id, $request_id, $role,
                    $order, $status
                );
            }

            if (!$stmt) {
                error_log("Prepare failed (signature insert): " . $conn->error);
            } else {
                if (!$stmt->execute()) {
                    error_log("Execute failed (signature insert): " . $stmt->error);
                }
                $stmt->close();
            }

            $order++;
        }
    }

    /* SEND NOTIFICATIONS — include President if selected */
    $rolesToNotify = [
        "President" => ($president_id_submitted ?? null),
        "Adviser" => $adviser_id,
        "Program Head" => $programhead_id,
        "Dean" => $dean_id,
        "VP" => $vp_id,
        "OSA" => $osa_id
    ];

    // foreach ($rolesToNotify as $role => $id) {

    //     if ($id == $submitter_id) {
    //         continue;
    //     }
    //     if (!empty($id) && !empty($submitter_name)) {
    //         sendNotification(
    //             $id,
    //             $role,
    //             $request_id,
    //             $submitter_name,
    //             $submitter_role,
    //             null,
    //             $event_id
    //         );
    //     }
    // }

    error_log("---- NOTIFICATION LOOP START ----");

    foreach ($rolesToNotify as $role => $id) {

        error_log("Role: $role | Target ID: " . ($id ?? 'NULL'));

        if (empty($id)) {
            error_log("SKIPPED — empty target ID");
            continue;
        }

        if ((string)$id === (string)$submitter_id) {
            error_log("SKIPPED self notification");
            continue;
        }

        if (empty($submitter_name)) {
            error_log("SKIPPED — empty submitter name");
            continue;
        }

        error_log("CALLING sendNotification()");

        sendNotification(
            $id,
            $role,
            (int)$request_id,
            $submitter_name,
            $submitter_role,
            null,
            (int)$event_id
        );
    }

    error_log("---- NOTIFICATION LOOP END ----");

    /* STORE EVENT INFO */
    $db = $orgConn;
    $purpose = $_POST['doc_purpose'] ?? '';

    if ($purpose === "Institutional") {
        $insert = $db->prepare("
            INSERT INTO institutional_events
            (event_id, request_id, event_name, event_location, event_time, event_date, event_course, organization, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $insert->bind_param(
            "iissssss",
            $event_id, $request_id,
            $_POST['event_name'], $_POST['event_loc'],
            $_POST['event_time'], $_POST['event_date'], $_POST['event_course'], $_POST['event_org']
        );
    } else {
        $insert = $db->prepare("
            INSERT INTO organizational_events
            (event_id, request_id, event_name, event_location, event_time, event_date, event_course, organization, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $insert->bind_param(
            "iissssss",
            $event_id, $request_id,
            $_POST['event_name'], $_POST['event_loc'],
            $_POST['event_time'], $_POST['event_date'],
            $_POST['event_course'], $_POST['event_org']
        );
    }

    $insert->execute();
    $insert->close();
}

$conn->close();
$orgConn->close();

/* REDIRECT */
header("Location: event_docs.php?success=1");
exit();
?>
