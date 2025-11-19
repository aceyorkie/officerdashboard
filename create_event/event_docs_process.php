<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$db = 'practice_db';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

require_once '../notification.php';

session_start();
$officer_id = $_SESSION['id_no'] ?? null;
$officer_name = "";

// Fetch officer name
if ($officer_id) {
    $orgConn = new mysqli('localhost', 'root', '', 'orgportal');
    $stmt = $orgConn->prepare("SELECT name FROM officer WHERE id_no = ?");
    $stmt->bind_param("i", $officer_id);
    $stmt->execute();
    $stmt->bind_result($officer_name);
    $stmt->fetch();
    $stmt->close();
    $orgConn->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Create event record with actual columns
    $newEvent = $conn->prepare("INSERT INTO event_master (created_at) VALUES (NOW())");
    $newEvent->execute();
    $event_id = $conn->insert_id;  
    $newEvent->close();

    // Selected signatories
    $adviser_id     = $_POST['adviser_id'] ?? null;
    $programhead_id = $_POST['programhead_id'] ?? null;
    $dean_id        = $_POST['dean_id'] ?? null;
    $vp_id          = $_POST['vp_id'] ?? null;
    $osa_id         = $_POST['osa_id'] ?? null;

    $request_id = $officer_id;

    $eventid = $event_id;

    // 🗂 DOCUMENT TYPES
    $doc_types = [
        "Cover Letter",
        "Activity Proposal",
        "Financial Due Diligence",
        "Letter of withdrawal",
        "Documentation Report",
        "Minutes of Meeting"
    ];

    // ❗ FILE UPLOADS
    $upload_dir = "docs/$eventid";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    foreach ($_FILES['docs']['tmp_name'] as $i => $tmp_name) {
        if (!$tmp_name) continue;

        $file_name = basename($_FILES['docs']['name'][$i]);
        $target = "$upload_dir/$file_name";
        move_uploaded_file($tmp_name, $target);

        $doc_type = $doc_types[$i];

        // Avoid duplicates
        $check = $conn->prepare("SELECT COUNT(*) FROM event_document_files WHERE request_id = ? AND event_id = ? AND file_name = ?");
        $check->bind_param("iis", $request_id, $event_id, $file_name);
        $check->execute();
        $check->bind_result($exists);
        $check->fetch();
        $check->close();

        if ($exists == 0) {
            $stmt = $conn->prepare("
                INSERT INTO event_document_files 
                (event_id, request_id, file_name, file_path, doc_type, event_type, event_name)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "iisssss",
                $event_id,
                $request_id,
                $file_name,
                $target,
                $doc_type,
                $_POST['doc_purpose'],
                $_POST['event_name']
            );
            $stmt->execute();
            $stmt->close();
        }
    }


    $checkSig = $conn->prepare("SELECT COUNT(*) FROM event_signature_flow WHERE request_id = ?");
    $checkSig->bind_param("i", $request_id);
    $checkSig->execute();
    $checkSig->bind_result($sigCount);
    $checkSig->fetch();
    $checkSig->close();

    if ($sigCount == 0) {

        $orgConn = new mysqli('localhost', 'root', '', 'orgportal');
        $president_id = null;

        $pres = $orgConn->prepare("SELECT id_no FROM officer WHERE position = 'President' LIMIT 1");
        $pres->execute();
        $pres->bind_result($president_id);
        $pres->fetch();
        $pres->close();

        $orgConn->close();

        // Define order
        $roles = ['President', 'Adviser', 'Program Head', 'Dean', 'VP', 'OSA'];

        // Remove Program Head if institutional
        if ($_POST['doc_purpose'] === 'Institutional') {
            unset($roles[array_search('Program Head', $roles)]);
        }

        // Role → ID mapping
        $roleIDs = [
            'President' => $president_id,
            'Adviser' => $adviser_id,
            'Program Head' => $programhead_id,
            'Dean' => $dean_id,
            'VP' => $vp_id,
            'OSA' => $osa_id
        ];

        // Insert signature steps - FIXED
        foreach (array_values($roles) as $index => $role) {
            $signatory_id = $roleIDs[$role] ?? null;

            if ($role === 'President') {
                if ($officer_id == $signatory_id) {
                    $status = 'signed';
                } else {
                    $status = 'pending';
                }
            } else {
                $status = 'waiting';
            }

            $order = $index + 1;

            if ($signatory_id) {
                $stmt2 = $conn->prepare("
                    INSERT INTO event_signature_flow 
                    (event_id, request_id, role, sequence_order, status, signatory_id)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt2->bind_param(
                    "iisisi", 
                    $event_id, 
                    $request_id, 
                    $role, 
                    $order, 
                    $status, 
                    $signatory_id
                );

            } else {
                $stmt2 = $conn->prepare("
                    INSERT INTO event_signature_flow 
                    (event_id, request_id, role, sequence_order, status)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt2->bind_param("iisis", $event_id, $request_id, $role, $order, $status);
            }

            $stmt2->execute();
            $stmt2->close();
        }
    } 
    $signatories = [
        'Adviser' => $adviser_id,
        'Program Head' => $programhead_id,
        'Dean' => $dean_id,
        'VP' => $vp_id,
        'OSA' => $osa_id
    ];

    foreach ($signatories as $role => $id) {
        if ($id && $officer_name) {
            sendNotification($id, $role, $request_id, $officer_name, $event_id);
        }
    }
    if (!empty($_POST['doc_type']) && $_POST['doc_type'] === 'Event') {

        if (
            !empty($_POST['event_name']) &&
            !empty($_POST['event_loc']) &&
            !empty($_POST['event_time']) &&
            !empty($_POST['event_date'])
        ) {

            $db = new mysqli('localhost', 'root', '', 'orgportal');

            $event_name  = $_POST['event_name'];
            $event_loc   = $_POST['event_loc'];
            $event_time  = $_POST['event_time'];
            $event_date  = $_POST['event_date'];
            $event_course = $_POST['event_course'];
            $event_org    = $_POST['event_org'];
            $purpose      = $_POST['doc_purpose'];

            if ($purpose === "Institutional") {

                $check = $db->prepare("SELECT COUNT(*) FROM institutional_events WHERE event_name = ?");
                $check->bind_param("s", $event_name);
                $check->execute();
                $check->bind_result($exists);
                $check->fetch();
                $check->close();

                if ($exists == 0) {
                    $stmt = $db->prepare("
                        INSERT INTO institutional_events
                        ( event_id, request_id, event_name, event_location, event_time, event_date, event_course, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    $stmt->bind_param(
                        "iisssss",
                        $event_id,
                        $request_id,
                        $event_name,
                        $event_loc,
                        $event_time,
                        $event_date,
                        $event_course
                    );
                    $stmt->execute();
                    $stmt->close();
                }

            } else { // ORGANIZATIONAL

                $check = $db->prepare("SELECT COUNT(*) FROM organizational_events WHERE event_name = ?");
                $check->bind_param("s", $event_name);
                $check->execute();
                $check->bind_result($exists);
                $check->fetch();
                $check->close();

                if ($exists == 0) {
                    $stmt = $db->prepare("
                        INSERT INTO organizational_events
                        (event_id, request_id, event_name, event_location, event_time, event_date, event_course, organization, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    $stmt->bind_param(
                        "iissssss",
                        $event_id,
                        $request_id,
                        $event_name,
                        $event_loc,
                        $event_time,
                        $event_date,
                        $event_course,
                        $event_org
                    );
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $db->close();
        }
    }
}
?>
