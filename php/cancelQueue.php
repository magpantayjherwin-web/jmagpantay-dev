<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$userId = $_SESSION['user_id'];
$queueFile = '../database/queue.xml';

if (!file_exists($queueFile)) {
    echo json_encode(['success' => false, 'message' => 'No queue found']);
    exit;
}

$dom = new DOMDocument();
$dom->load($queueFile);
$dom->formatOutput = true;

$xpath = new DOMXPath($dom);
$items = $xpath->query("//item[user_id='$userId' and (status='waiting' or status='in-consultation')]");

if ($items->length === 0) {
    echo json_encode(['success' => false, 'message' => 'No active queue found']);
    exit;
}

foreach ($items as $item) {
    $item->parentNode->removeChild($item);
}

$dom->save($queueFile);

echo json_encode(['success' => true, 'message' => 'Queue cancelled successfully']);
?>
