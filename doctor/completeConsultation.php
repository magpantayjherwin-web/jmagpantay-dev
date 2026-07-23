<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$queueId = $_POST['queue_id'] ?? '';

if (empty($queueId)) {
    echo json_encode(['success' => false, 'message' => 'Queue ID required']);
    exit;
}

$queueFile = '../database/queue.xml';

if (!file_exists($queueFile)) {
    echo json_encode(['success' => false, 'message' => 'Queue not found']);
    exit;
}

$dom = new DOMDocument();
$dom->load($queueFile);
$dom->formatOutput = true;

$xpath = new DOMXPath($dom);
$items = $xpath->query("//item[@id='$queueId']");

if ($items->length === 0) {
    echo json_encode(['success' => false, 'message' => 'Queue item not found']);
    exit;
}

$item = $items->item(0);
$statusNode = $item->getElementsByTagName('status')->item(0);
$statusNode->nodeValue = 'completed';

// Add consultation end time for duration calculation
date_default_timezone_set('Asia/Manila');
$endTimeNode = $item->getElementsByTagName('end_time')->item(0);
if (!$endTimeNode) {
    $endTimeNode = $dom->createElement('end_time');
    $item->appendChild($endTimeNode);
}
$endTimeNode->nodeValue = date('Y-m-d H:i:s');

$dom->save($queueFile);

echo json_encode(['success' => true, 'message' => 'Consultation completed successfully']);
?>
