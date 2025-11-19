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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adviser_id = isset($_POST['adviser_id']) ? (int)$_POST['adviser_id'] : null;
    $programhead_id = isset($_POST['programhead_id']) ? (int)$_POST['programhead_id'] : null;

    session_start();
    $officer_id = isset($_SESSION['id_no']) ? (int)$_SESSION['id_no'] : null;
    $officer_name = '';

    if ($officer_id) {
        $orgConn = new mysqli('localhost', 'root', '', 'orgportal');
        if ($orgConn->connect_error) {
            die("Connection to orgportal failed: " . $orgConn->connect_error);
        }

        $stmt = $orgConn->prepare("SELECT name FROM officer WHERE id_no = ?");
        $stmt->bind_param("i", $officer_id);
        $stmt->execute();
        $stmt->bind_result($officer_name);
        $stmt->fetch();
        $stmt->close();
        $orgConn->close();
    }


    $request_id = $officer_id;

    $doc_types = [
        'Application Letter',
        'Constitution and By-laws',
        'List of Officers and Members',
        'Advisorship Letter',
        'Annual Operational Plan',
        'Additional Document'
    ];
    $upload_dir = 'docs/' . $request_id;
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    foreach ($_FILES['docs']['tmp_name'] as $i => $tmp_name) {
        $file_name = basename($_FILES['docs']['name'][$i]);
        $target = $upload_dir . '/' . $file_name;
        move_uploaded_file($tmp_name, $target);

        $doc_type = $doc_types[$i];

        $check = $conn->prepare("SELECT COUNT(*) FROM document_files WHERE request_id = ? AND file_name = ?");
        $check->bind_param("is", $request_id, $file_name);
        $check->execute();
        $check->bind_result($exists);
        $check->fetch();
        $check->close();

        if ($exists == 0) {
            $org_code = $_POST['org_code'];
            $submitted_doc_type = $_POST['doc_type'] ?? null;  
            $submitted_purpose = $_POST['doc_purpose'] ?? null;  

            $stmt = $conn->prepare("INSERT INTO document_files (request_id, file_name, file_path, doc_type, org_code, request_type, organization_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssss", $request_id, $file_name, $target, $doc_type, $org_code, $submitted_doc_type, $submitted_purpose);

            $stmt->execute();
            $stmt->close();
        }
    }


    $checkSig = $conn->prepare("SELECT COUNT(*) FROM signature_flow WHERE request_id = ?");
    $checkSig->bind_param("i", $request_id);
    $checkSig->execute();
    $checkSig->bind_result($sigCount);
    $checkSig->fetch();
    $checkSig->close();

    if ($sigCount == 0) {
        $roles = ['Adviser', 'Program Head', 'Dean', 'VP', 'OSA'];
        foreach ($roles as $index => $role) {
            $status = $index === 0 ? 'pending' : 'waiting';
            $order = $index + 1;

            if ($role === 'Adviser') {
                $stmt2 = $conn->prepare("INSERT INTO signature_flow (request_id, role, sequence_order, status, signatory_id) VALUES (?, ?, ?, ?, ?)");
                $stmt2->bind_param("isisi", $request_id, $role, $order, $status, $adviser_id);
            } elseif ($role === 'Program Head') {
                $stmt2 = $conn->prepare("INSERT INTO signature_flow (request_id, role, sequence_order, status, signatory_id) VALUES (?, ?, ?, ?, ?)");
                $stmt2->bind_param("isisi", $request_id, $role, $order, $status, $programhead_id);
            } else {
                $stmt2 = $conn->prepare("INSERT INTO signature_flow (request_id, role, sequence_order, status) VALUES (?, ?, ?, ?)");
                $stmt2->bind_param("isis", $request_id, $role, $order, $status);
            }

            $stmt2->execute();
            $stmt2->close();
        }
    }

   ;

    file_put_contents("C:/xampp/htdocs/officerDashboardCopy/notif_debug.log", "🔍 adviser_id=$adviser_id | officer_id=$officer_id | officer_name=$officer_name\n", FILE_APPEND);

    if ($adviser_id && $officer_id && $officer_name) {
        sendNotification($adviser_id, 'Adviser', $request_id, $officer_name);
    }
    if ($programhead_id && $officer_id && $officer_name) {
        sendNotification($programhead_id, 'Program Head', $request_id, $officer_name);
    }
    $roles_only = ['Dean', 'VP', 'OSA'];
    foreach ($roles_only as $role_only) {
        sendRoleNotification($role_only, $request_id, $officer_name);
    }

    echo "Documents submitted and signature flow initialized.";

    if (!empty($_POST['doc_type']) && $_POST['doc_type'] === 'Accreditation') {

        if (
            !empty($_POST['org_name']) &&
            !empty($_POST['org_code']) &&
            !empty($_POST['org_description']) &&
            !empty($_POST['doc_purpose'])
        ) {
            $org_name = $_POST['org_name'];
            $org_code = $_POST['org_code'];
            $org_description = $_POST['org_description'];
            $org_course = $_POST['org_course'] ?? null;
            $doc_purpose = $_POST['doc_purpose'];
            $org_logo_path = null;

            if (isset($_FILES['org_logo']) && $_FILES['org_logo']['error'] === UPLOAD_ERR_OK) {
                $logo_tmp = $_FILES['org_logo']['tmp_name'];
                $logo_name = basename($_FILES['org_logo']['name']);
                $logo_dir = 'org_logos/';
                if (!file_exists($logo_dir)) {
                    mkdir($logo_dir, 0777, true);
                }
                $org_logo_path = $logo_dir . time() . '_' . $logo_name;
                move_uploaded_file($logo_tmp, $org_logo_path);
            }

            $org_db = new mysqli('localhost', 'root', '', 'orgportal');
            if ($org_db->connect_error) {
                die("Connection to orgportal failed: " . $org_db->connect_error);
            }

            if ($doc_purpose === 'Academic') {
                $checkOrg = $org_db->prepare("SELECT COUNT(*) FROM dtp_organization WHERE org_code = ?");
                $checkOrg->bind_param("s", $org_code);
                $checkOrg->execute();
                $checkOrg->bind_result($org_exists);
                $checkOrg->fetch();
                $checkOrg->close();

                if ($org_exists == 0) {
                    $stmtOrg = $org_db->prepare("
                        INSERT INTO dtp_organization 
                        (org_code, org_name, org_description, org_course, org_logo, org_status) 
                        VALUES (?, ?, ?, ?, ?, 'pending')
                    ");
                    $stmtOrg->bind_param("sssss", $org_code, $org_name, $org_description, $org_course, $org_logo_path);
                    $stmtOrg->execute();
                    $stmtOrg->close();
                } else {
                    echo "<script>alert('Organization code already exists in Academic.');</script>";
                }

                } elseif ($doc_purpose === 'Non-Academic') {
                    $checkOrg = $org_db->prepare("SELECT COUNT(*) FROM nonacad_organization WHERE org_code = ?");
                    $checkOrg->bind_param("s", $org_code);
                    $checkOrg->execute();
                    $checkOrg->bind_result($org_exists);
                    $checkOrg->fetch();
                    $checkOrg->close();

                if ($org_exists == 0) {
                    $stmtOrg = $org_db->prepare("
                        INSERT INTO nonacad_organization 
                        (org_code, org_name, org_description, org_logo, org_status) 
                        VALUES (?, ?, ?, ?, 'pending')
                    ");
                    $stmtOrg->bind_param("ssss", $org_code, $org_name, $org_description, $org_logo_path);
                    $stmtOrg->execute();
                    $stmtOrg->close();
                } else {
                    echo "<script>alert('Organization code already exists in Non-Academic.');</script>";
                }
            }

            $org_db->close();
        }

    } else {

}


}
?>

