<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "practice_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/**************************************
 * NOTIFICATION FOR SPECIFIC PERSON
 **************************************/
function sendNotification(
    $recipient_id,
    $recipient_role,
    $request_id,
    $submitter_name,
    $submitter_role,
    $org_id = null,
    $event_id = null
) {
    global $conn;

    /* ---- TYPE SAFETY ---- */
    $recipient_id = (int)$recipient_id;
    $request_id   = (int)$request_id;
    $event_id     = $event_id !== null ? (int)$event_id : null;
    $org_id       = $org_id !== null ? (int)$org_id : null;

    error_log("sendNotification() ENTERED");
    error_log("Recipient ID: $recipient_id | Role: $recipient_role | Request: $request_id | Event: " . ($event_id ?? 'NULL'));

    /* ---- EXISTS CHECK ---- */
    if ($event_id === null) {

        $check = $conn->prepare("
            SELECT COUNT(*) 
            FROM notifications
            WHERE recipient_id = ?
              AND recipient_role = ?
              AND request_id = ?
              AND org_id = ?
              AND event_id IS NULL
        ");

        if (!$check) {
            error_log("Prepare failed (exists check): " . $conn->error);
            return;
        }

        $check->bind_param("isii", $recipient_id, $recipient_role, $request_id, $org_id);

    } else {

        $check = $conn->prepare("
            SELECT COUNT(*) 
            FROM notifications
            WHERE recipient_id = ?
              AND recipient_role = ?
              AND request_id = ?
              AND event_id = ?
        ");

        if (!$check) {
            error_log("Prepare failed (exists check): " . $conn->error);
            return;
        }

        $check->bind_param("isii", $recipient_id, $recipient_role, $request_id, $event_id);
    }

    $check->execute();
    $check->bind_result($exists);
    $check->fetch();
    $check->close();

    if ($exists > 0) {
        error_log("Notification already exists — SKIPPED");
        return;
    }

    /* ---- INSERT ---- */
    $message = "$submitter_role $submitter_name submitted documents for request #$request_id.";

    if ($event_id === null) {

        $stmt = $conn->prepare("
            INSERT INTO notifications
            (recipient_id, recipient_role, request_id, org_id, event_id, message, status)
            VALUES (?, ?, ?, ?, NULL, ?, 'unread')
        ");

        if (!$stmt) {
            error_log("Prepare failed (insert): " . $conn->error);
            return;
        }

        $stmt->bind_param("isiis", $recipient_id, $recipient_role, $request_id, $org_id, $message);

    } else {

        $stmt = $conn->prepare("
            INSERT INTO notifications
            (recipient_id, recipient_role, request_id, event_id, message, status)
            VALUES (?, ?, ?, ?, ?, 'unread')
        ");

        if (!$stmt) {
            error_log("Prepare failed (insert): " . $conn->error);
            return;
        }

        $stmt->bind_param("isiss", $recipient_id, $recipient_role, $request_id, $event_id, $message);
    }

    if (!$stmt->execute()) {
        error_log("Notification insert FAILED: " . $stmt->error);
    } else {
        error_log("Notification inserted successfully");
    }

    $stmt->close();
}

/**************************************
 * NOTIFICATION FOR ROLE (Dean/VP/OSA)
 **************************************/
function sendRoleNotification($recipient_role, $request_id, $officer_name, $org_id = null, $event_id = null) {
    global $conn;

    $request_id = (int)$request_id;
    $event_id   = $event_id !== null ? (int)$event_id : null;
    $org_id     = $org_id !== null ? (int)$org_id : null;

    error_log("sendRoleNotification() ENTERED | Role: $recipient_role");

    if ($event_id === null) {

        $check = $conn->prepare("
            SELECT COUNT(*)
            FROM notifications
            WHERE recipient_id IS NULL
              AND recipient_role = ?
              AND request_id = ?
              AND event_id IS NULL
        ");

        $check->bind_param("si", $recipient_role, $request_id);

    } else {

        $check = $conn->prepare("
            SELECT COUNT(*)
            FROM notifications
            WHERE recipient_id IS NULL
              AND recipient_role = ?
              AND request_id = ?
              AND event_id = ?
        ");

        $check->bind_param("sii", $recipient_role, $request_id, $event_id);
    }

    $check->execute();
    $check->bind_result($exists);
    $check->fetch();
    $check->close();

    if ($exists > 0) {
        error_log("Role notification already exists — SKIPPED");
        return;
    }

    $message = "Officer $officer_name submitted documents for request #$request_id.";

    if ($event_id === null) {

        $stmt = $conn->prepare("
            INSERT INTO notifications
            (recipient_id, recipient_role, request_id, org_id, event_id, message, status)
            VALUES (NULL, ?, ?, ?, NULL, ?, 'unread')
        ");

        $stmt->bind_param("siis", $recipient_role, $request_id, $org_id, $message);

    } else {

        $stmt = $conn->prepare("
            INSERT INTO notifications
            (recipient_id, recipient_role, request_id, event_id, message, status)
            VALUES (NULL, ?, ?, ?, ?, 'unread')
        ");

        $stmt->bind_param("siis", $recipient_role, $request_id, $event_id, $message);
    }

    if (!$stmt->execute()) {
        error_log("Role notification insert FAILED: " . $stmt->error);
    } else {
        error_log("Role notification inserted");
    }

    $stmt->close();
}
