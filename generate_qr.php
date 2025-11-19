<?php
require_once 'phpqrcode/qrlib.php';

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    die('Invalid request.');
}

$id = intval($_GET['id']);
$type = $_GET['type']; // 'institutional' or 'organizational'

// You can encode a custom URL or event details
$url = "http://localhost/orgportal/view_event.php?type=$type&id=$id";

// Set file path for caching
$filename = "qrcodes/{$type}_{$id}.png";

// Generate folder if not exists
if (!file_exists('qrcodes')) {
    mkdir('qrcodes', 0777, true);
}

// Generate the QR
QRcode::png($url, $filename, QR_ECLEVEL_L, 5);

header('Content-Type: image/png');
readfile($filename);
?>
