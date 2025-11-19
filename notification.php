<?php

$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "practice_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function sendNotification($recipient_id, $recipient_role, $request_id, $officer_name, $event_id = null) {
    global $conn;

    $logPath = "C:/xampp/htdocs/officerDashboardCopy/notif_debug.log";
    $log = "📣 sendNotification CALLED\n";
    $log .= "DEBUG >>> Recipient ID: $recipient_id | Role: $recipient_role | Request: $request_id | Event: $event_id | Officer: $officer_name\n";

    // Check if notification already exists
    if ($event_id === null) {
        $check = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE recipient_id = ? AND recipient_role = ? AND request_id = ? AND event_id IS NULL");
        $check->bind_param("isi", $recipient_id, $recipient_role, $request_id);
    } else {
        $check = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE recipient_id = ? AND recipient_role = ? AND request_id = ? AND event_id = ?");
        $check->bind_param("isii", $recipient_id, $recipient_role, $request_id, $event_id);
    }
    
    $check->execute();
    $check->bind_result($exists);
    $check->fetch();
    $check->close();

    $log .= "Already exists? $exists\n";

    if ($exists == 0) {
        $message = "Officer $officer_name submitted documents for request #$request_id.";
        
        if ($event_id === null) {
            $stmt = $conn->prepare("INSERT INTO notifications (recipient_id, recipient_role, request_id, event_id, message, status) VALUES (?, ?, ?, NULL, ?, 'unread')");
            $stmt->bind_param("isis", $recipient_id, $recipient_role, $request_id, $message);
        } else {
            $stmt = $conn->prepare("INSERT INTO notifications (recipient_id, recipient_role, request_id, event_id, message, status) VALUES (?, ?, ?, ?, ?, 'unread')");
            $stmt->bind_param("isiis", $recipient_id, $recipient_role, $request_id, $event_id, $message);
        }

        if ($stmt->execute()) {
            $log .= "✅ Notification inserted successfully.\n";
        } else {
            $log .= "❌ Insert error: " . $stmt->error . "\n";
        }
        $stmt->close();
    } else {
        $log .= "⏩ Skipped, already exists.\n";
    }

    file_put_contents($logPath, $log . "\n", FILE_APPEND);
}


function sendRoleNotification($recipient_role, $request_id, $officer_name, $event_id = null) {
    global $conn;

    $logPath = "C:/xampp/htdocs/officerDashboardCopy/notif_debug.log";
    $log = "📣 sendRoleNotification CALLED\n";
    $log .= "DEBUG >>> Role: $recipient_role | Request: $request_id | Event: $event_id | Officer: $officer_name\n";

    // Check if role-based notification exists
    if ($event_id === null) {
        $check = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE recipient_id IS NULL AND recipient_role = ? AND request_id = ? AND event_id IS NULL");
        $check->bind_param("si", $recipient_role, $request_id);
    } else {
        $check = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE recipient_id IS NULL AND recipient_role = ? AND request_id = ? AND event_id = ?");
        $check->bind_param("sii", $recipient_role, $request_id, $event_id);
    }
    
    $check->execute();
    $check->bind_result($exists);
    $check->fetch();
    $check->close();

    $log .= "Already exists? $exists\n";

    if ($exists == 0) {
        $message = "Officer $officer_name submitted documents for request #$request_id.";
        
        if ($event_id === null) {
            $stmt = $conn->prepare("INSERT INTO notifications (recipient_id, recipient_role, request_id, event_id, message, status) VALUES (NULL, ?, ?, NULL, ?, 'unread')");
            $stmt->bind_param("sis", $recipient_role, $request_id, $message);
        } else {
            $stmt = $conn->prepare("INSERT INTO notifications (recipient_id, recipient_role, request_id, event_id, message, status) VALUES (NULL, ?, ?, ?, ?, 'unread')");
            $stmt->bind_param("siis", $recipient_role, $request_id, $event_id, $message);
        }

        if ($stmt->execute()) {
            $log .= "✅ Role notification inserted.\n";
        } else {
            $log .= "❌ Insert error: " . $stmt->error . "\n";
        }
        $stmt->close();
    } else {
        $log .= "⏩ Skipped, already exists.\n";
    }

    file_put_contents($logPath, $log . "\n", FILE_APPEND);
}
?>