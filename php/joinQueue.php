<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SESSION['user_role'] !== 'patient') {
    echo json_encode(['success' => false, 'message' => 'Only patients can join the queue']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$doctorId = $_POST['doctor_id'] ?? '';
$userId = $_SESSION['user_id'];

if (empty($doctorId)) {
    echo json_encode(['success' => false, 'message' => 'Doctor ID required']);
    exit;
}

// Check if user already in queue (only check for active queues)
$queueFile = '../database/queue.xml';
if (file_exists($queueFile)) {
    $queueXml = simplexml_load_file($queueFile);
    foreach ($queueXml->item as $item) {
        if ((string)$item->user_id === $userId && 
            ((string)$item->status === 'waiting' || (string)$item->status === 'in-consultation')) {
            echo json_encode(['success' => false, 'message' => 'You are already in a queue']);
            exit;
        }
    }
}

// Get doctor info
$doctorsFile = '../database/doctors.xml';
$doctorsXml = simplexml_load_file($doctorsFile);
$doctorName = '';

foreach ($doctorsXml->doctor as $doctor) {
    if ((string)$doctor['id'] === $doctorId) {
        $doctorName = (string)$doctor->name;
        break;
    }
}

// Calculate next queue number for this doctor based on ACTIVE queues only
$queueNumber = 1;
if (file_exists($queueFile)) {
    $dom = new DOMDocument();
    $dom->load($queueFile);
    
    $xpath = new DOMXPath($dom);
    $items = $xpath->query("//item[doctor_id='$doctorId']");
    
    $maxActiveQueueNumber = 0;
    foreach ($items as $item) {
        $status = $item->getElementsByTagName('status')->item(0)->nodeValue;
        // Only count active queues (waiting or in-consultation)
        if ($status === 'waiting' || $status === 'in-consultation') {
            $qNum = (int)$item->getElementsByTagName('queue_number')->item(0)->nodeValue;
            if ($qNum > $maxActiveQueueNumber) {
                $maxActiveQueueNumber = $qNum;
            }
        }
    }
    $queueNumber = $maxActiveQueueNumber + 1;
} else {
    // Create queue file if doesn't exist
    $dom = new DOMDocument('1.0', 'UTF-8');
    $root = $dom->createElement('queue');
    $dom->appendChild($root);
    $dom->save($queueFile);
}

// Add to queue
$dom = new DOMDocument();
$dom->load($queueFile);
$dom->formatOutput = true;

$root = $dom->documentElement;

// Get next item ID (find the highest existing ID + 1)
$xpath = new DOMXPath($dom);
$items = $xpath->query("//item");
$maxId = 0;
foreach ($items as $existingItem) {
    $currentId = (int)$existingItem->getAttribute('id');
    if ($currentId > $maxId) {
        $maxId = $currentId;
    }
}
$nextId = $maxId + 1;

$item = $dom->createElement('item');
$item->setAttribute('id', $nextId);

$userIdNode = $dom->createElement('user_id', $userId);
$doctorIdNode = $dom->createElement('doctor_id', $doctorId);
$queueNumberNode = $dom->createElement('queue_number', $queueNumber);
$statusNode = $dom->createElement('status', 'waiting');
// Set timezone to Philippine time for accurate timestamp
date_default_timezone_set('Asia/Manila');
$currentTimestamp = date('Y-m-d H:i:s');
$timestampNode = $dom->createElement('timestamp', $currentTimestamp);

$item->appendChild($userIdNode);
$item->appendChild($doctorIdNode);
$item->appendChild($queueNumberNode);
$item->appendChild($statusNode);
$item->appendChild($timestampNode);

$root->appendChild($item);
$dom->save($queueFile);

echo json_encode([
    'success' => true,
    'message' => "Successfully joined queue! Your queue number is #$queueNumber",
    'queue_number' => $queueNumber,
    'doctor_name' => $doctorName
]);
?>
