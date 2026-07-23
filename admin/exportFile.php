<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$type = $_GET['type'] ?? '';
$validTypes = ['users', 'doctors', 'queue', 'notes', 'survey', 'newsletter'];

if (!in_array($type, $validTypes)) {
    die('Invalid file type');
}

$filename = $type . '.xml';
$filepath = '../database/' . $filename;

if (!file_exists($filepath)) {
    die('File not found');
}

header('Content-Type: application/xml');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));

readfile($filepath);
exit;
?>
