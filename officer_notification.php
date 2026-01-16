<?php
session_start();
if (!isset($_SESSION['id_no'])) {
    echo "<div style='padding:10px;'>Not logged in.</div>";
    exit;
}

$officer_id = $_SESSION['id_no'];

$conn = new mysqli("localhost", "root", "", "practice_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$org = new mysqli("localhost", "root", "", "orgportal");
if ($org->connect_error) {
    die("Connection failed: " . $org->connect_error);
}

$alertStmt = $org->prepare("
    SELECT 
        id,
        user_id,
        title,
        message,
        link,
        status,
        created_at
    FROM alerts
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$alertStmt->bind_param("s", $officer_id);
$alertStmt->execute();
$alertResult = $alertStmt->get_result();

if (isset($_GET['alert_id'])) {

    $alert_id = intval($_GET['alert_id']);

    // Mark alert as read
    $markAlert = $org->prepare("
        UPDATE alerts
        SET status = 'read'
        WHERE id = ? AND user_id = ?
    ");
    $markAlert->bind_param("ii", $alert_id, $officer_id);
    $markAlert->execute();
    $markAlert->close();

    // Redirect to stored link
    $getLink = $org->prepare("
        SELECT link FROM alerts
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");
    $getLink->bind_param("ii", $alert_id, $officer_id);
    $getLink->execute();
    $getLink->bind_result($link);
    $getLink->fetch();
    $getLink->close();

    if ($link) {
        header("Location: $link");
        exit();
    }
}

if (isset($_GET['event_id'])) {

    $event_id = intval($_GET['event_id']);

    // Mark as read
    $updateStmt = $conn->prepare("
        UPDATE notifications 
        SET status='read' 
        WHERE recipient_id=? AND event_id=?
    ");
    $updateStmt->bind_param("ii", $officer_id, $event_id);
    $updateStmt->execute();
    $updateStmt->close();

    // Check if the event is an event-request type
    if ($event_id !== null && $event_id !== 0) {

        $checkEvent = $conn->prepare("
            SELECT event_id FROM event_signature_flow 
            WHERE event_id=? LIMIT 1
        ");
        $checkEvent->bind_param("i", $event_id);
        $checkEvent->execute();
        $res = $checkEvent->get_result();

        if ($res && $res->num_rows > 0) {
            // Officer should view the event request page
            header("Location: /officerDashboardCopy/officer/event_request_officer.php?event_id=$event_id");
            exit();
        }

        $checkEvent->close();
    }

    // Otherwise → organization request
    header("Location: /officerDashboardCopy/create_org/request_officer.php?event_id=$event_id");
    exit();
}

$stmt = $conn->prepare("
    SELECT * FROM notifications 
    WHERE recipient_id=? 
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $officer_id);
$stmt->execute();
$result = $stmt->get_result();

$allRows = [];

// alerts (rejections)
while ($a = $alertResult->fetch_assoc()) {
    $a['source'] = 'alert';
    $allRows[] = $a;
}

// notifications (existing)
while ($n = $result->fetch_assoc()) {
    $n['source'] = 'notification';
    $allRows[] = $n;
}

// sort by date DESC
usort($allRows, function ($x, $y) {
    return strtotime($y['created_at']) - strtotime($x['created_at']);
});

if (!empty($allRows)) {

    foreach ($allRows as $row) {

        $event_id = ($row['source'] === 'notification')? $row['event_id']: null;
        $created_at = htmlspecialchars($row['created_at']);

        $badge = "<span class='badge bg-secondary'>Notice</span>";
        $title = "Unknown Request";
        $message = "You have a new request.";

        /* ========== REJECTION FROM alerts TABLE ========== */
        if ($row['source'] === 'alert') {
            $badge = "<span class='badge bg-danger'>Rejected</span>";
            $message = htmlspecialchars($row['message']);
            $event_id = null; // alerts use direct link
        }

        /* ========== CHECK EVENT REQUEST ========== */
        if (!empty($event_id)) {

            $checkEvent = $conn->prepare("
                SELECT event_name FROM event_document_files 
                WHERE event_id=? LIMIT 1
            ");
            $checkEvent->bind_param("i", $event_id);
            $checkEvent->execute();
            $eventRes = $checkEvent->get_result();

            if ($eventRes && $eventRes->num_rows > 0) {
                $event = $eventRes->fetch_assoc();
                $title = htmlspecialchars($event['event_name']);
                $badge = "<span class='badge bg-success'>Event</span>";
                $message = "Your event request <strong>$title</strong> has an update.";
            } else {

                /* ========== CHECK ORGANIZATION REQUEST ========== */
                $checkOrg = $conn->prepare("
                    SELECT org_code FROM document_files 
                    WHERE event_id=? LIMIT 1
                ");
                $checkOrg->bind_param("i", $event_id);
                $checkOrg->execute();
                $orgRes = $checkOrg->get_result();

                if ($orgRes && $orgRes->num_rows > 0) {
                    $org = $orgRes->fetch_assoc();
                    $title = htmlspecialchars($org['org_code']);
                    $badge = "<span class='badge bg-primary'>Organization</span>";
                    $message = "Your organization request <strong>$title</strong> has an update.";
                }
                $checkOrg->close();
            }
            $checkEvent->close();
        }

        $itemClass = (
            ($row['source'] === 'notification' && ($row['status'] ?? '') === 'unread') ||
            ($row['source'] === 'alert' && ($row['status'] ?? 'unread') === 'unread')
            ) ? 'notif-item unread' : 'notif-item';

        $link = ($row['source'] === 'alert')
            ? "officer_notification.php?alert_id={$row['id']}"
            : "officer_notification.php?event_id={$event_id}";

        echo "
        <a href='{$link}' class='{$itemClass}'>
            {$badge} {$message}<br>
            <small class='text-muted'>{$created_at}</small>
        </a>
        ";

    }

    } else {
        echo "<div style='padding:10px;'>No notifications found.</div>";
    }

$stmt->close();
$conn->close();
$alertStmt->close();
?>
