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
$notes = $_POST['notes'] ?? '';

if (empty($queueId) || empty($notes)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

// Get doctor ID
$doctorsFile = '../database/doctors.xml';
$doctorsXml = simplexml_load_file($doctorsFile);
$doctorId = null;

foreach ($doctorsXml->doctor as $doctor) {
    if ((string)$doctor->user_id === $_SESSION['user_id']) {
        $doctorId = (string)$doctor['id'];
        break;
    }
}

// Get queue info
$queueFile = '../database/queue.xml';
$queueXml = simplexml_load_file($queueFile);
$userId = null;

foreach ($queueXml->item as $item) {
    if ((string)$item['id'] === $queueId) {
        $userId = (string)$item->user_id;
        break;
    }
}

$notesFile = '../database/notes.xml';

$dom = new DOMDocument();
if (file_exists($notesFile)) {
    $dom->load($notesFile);
} else {
    $root = $dom->createElement('notes');
    $dom->appendChild($root);
}
$dom->formatOutput = true;

$root = $dom->documentElement;

// Get next entry ID
$xpath = new DOMXPath($dom);
$entries = $xpath->query("//entry");
$nextId = $entries->length + 1;

$entry = $dom->createElement('entry');
$entry->setAttribute('id', $nextId);

$queueIdNode = $dom->createElement('queue_id', $queueId);
$doctorIdNode = $dom->createElement('doctor_id', $doctorId);
$userIdNode = $dom->createElement('user_id', $userId);
$noteNode = $dom->createElement('note', htmlspecialchars($notes));
$timestampNode = $dom->createElement('timestamp', date('Y-m-d H:i:s'));

$entry->appendChild($queueIdNode);
$entry->appendChild($doctorIdNode);
$entry->appendChild($userIdNode);
$entry->appendChild($noteNode);
$entry->appendChild($timestampNode);

$root->appendChild($entry);
$dom->save($notesFile);

echo json_encode(['success' => true, 'message' => 'Notes saved successfully']);
?>
