<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id_no'])) {
  echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
  exit();
}

$org = new mysqli("localhost", "root", "", "orgportal");
if ($org->connect_error) {
  echo json_encode(['status' => 'error', 'message' => 'DB error']);
  exit();
}

$conn = new mysqli("localhost", "root", "", "practice_db");
if ($conn->connect_error) {
  echo json_encode(['status' => 'error', 'message' => 'DB error']);
  exit();
}

$request_id = $_POST['request_id'] ?? null;
$event_id   = $_POST['event_id'] ?? null;
$role       = $_POST['role'] ?? '';
$comment    = trim($_POST['comment'] ?? '');
$rejector   = $_SESSION['id_no'];

if (!$request_id || !$event_id || !$comment) {
  echo json_encode(['status' => 'error', 'message' => 'Missing data']);
  exit();
}

// 🔔 FIND EVENT SENDER (BASED ON ACTUAL TABLE STRUCTURE)
$officer_id = null;
$organization = null;

/**
 * 1️⃣ Try Institutional Events
 */
$getInstOrg = $org->prepare("
  SELECT organization
  FROM institutional_events
  WHERE request_id = ? AND event_id = ?
  LIMIT 1
");
$getInstOrg->bind_param("ii", $request_id, $event_id);
$getInstOrg->execute();
$getInstOrg->bind_result($organization);
$getInstOrg->fetch();
$getInstOrg->close();

/**
 * 2️⃣ Try Organizational Events if not found
 */
if (!$organization) {
  $getOrgEvent = $org->prepare("
    SELECT organization
    FROM organizational_events
    WHERE request_id = ? AND event_id = ?
    LIMIT 1
  ");
  $getOrgEvent->bind_param("ii", $request_id, $event_id);
  $getOrgEvent->execute();
  $getOrgEvent->bind_result($organization);
  $getOrgEvent->fetch();
  $getOrgEvent->close();
}

/**
 * 3️⃣ Find PRESIDENT of that organization
 */
if ($organization) {
  $getPresident = $org->prepare("
    SELECT id_no
    FROM officer
    WHERE organization = ? AND position = 'President'
    LIMIT 1
  ");
  $getPresident->bind_param("s", $organization);
  $getPresident->execute();
  $getPresident->bind_result($officer_id);
  $getPresident->fetch();
  $getPresident->close();
}

/**
 * 4️⃣ Fallback: President from signature flow
 */
if (!$officer_id) {
  $getPresidentFallback = $conn->prepare("
    SELECT signatory_id
    FROM event_signature_flow
    WHERE request_id = ? AND event_id = ? AND role = 'President'
    LIMIT 1
  ");
  $getPresidentFallback->bind_param("ii", $request_id, $event_id);
  $getPresidentFallback->execute();
  $getPresidentFallback->bind_result($officer_id);
  $getPresidentFallback->fetch();
  $getPresidentFallback->close();
}

$stmt = $org->prepare("
  INSERT INTO event_rejections 
  (request_id, event_id, role, rejected_by, comment)
  VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param("iisss", $request_id, $event_id, $role, $rejector, $comment);
$stmt->execute();
$stmt->close();


$reset = $conn->prepare("
  UPDATE event_signature_flow
  SET status = 'rejected'
  WHERE request_id = ? AND event_id = ?
");
$reset->bind_param("ii", $request_id, $event_id);
$reset->execute();
$reset->close();

$updateInstitutional = $org->prepare("
  UPDATE institutional_events
  SET status = 'rejected'
  WHERE request_id = ? AND event_id = ?
");
$updateInstitutional->bind_param("ii", $request_id, $event_id);
$updateInstitutional->execute();
$updateInstitutional->close();

/**
 * 4️⃣ Update Organizational Events status
 */
$updateOrganizational = $org->prepare("
  UPDATE organizational_events
  SET status = 'rejected'
  WHERE request_id = ? AND event_id = ?
");
$updateOrganizational->bind_param("ii", $request_id, $event_id);
$updateOrganizational->execute();
$updateOrganizational->close();

// 🔔 SEND NOTIFICATION IF RECIPIENT EXISTS
if ($officer_id) {
  $notifTitle = "Event Request Rejected";
  $notifMessage = "Your event request has been rejected by the {$role}. Please review the comments and revise your submission.";
  $notifLink = "/officerDashboardCopy/create_event/event_status.php?event_id=" . $event_id;

  $notifStmt = $org->prepare("
    INSERT INTO alerts (user_id, title, message, link)
    VALUES (?, ?, ?, ?)
  ");
  $notifStmt->bind_param("ssss", $officer_id, $notifTitle, $notifMessage, $notifLink);
  $notifStmt->execute();
  $notifStmt->close();
}

echo json_encode(['status' => 'success']);
