<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$queueId = $_POST['queue_id'] ?? '';
$status = $_POST['status'] ?? '';

if (empty($queueId) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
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
$statusNode->nodeValue = $status;

$dom->save($queueFile);

echo json_encode(['success' => true, 'message' => 'Queue updated successfully']);
?>
