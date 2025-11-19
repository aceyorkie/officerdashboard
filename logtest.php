<?php
$logPath = "C:/xampp/htdocs/officerDashboardCopy/notif_debug.log";
file_put_contents($logPath, "✅ TEST WRITE FROM logtest.php\n", FILE_APPEND);
echo "Check log file!";
?>
