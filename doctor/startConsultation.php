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

// Get doctor details from doctors.xml
$doctorsFile = '../database/doctors.xml';
$doctorsXml = simplexml_load_file($doctorsFile);
$doctorId = null;

foreach ($doctorsXml->doctor as $doctor) {
    if ((string)$doctor->user_id === $_SESSION['user_id']) {
        $doctorId = (string)$doctor['id'];
        break;
    }
}

if (!$doctorId) {
    echo json_encode(['success' => false, 'message' => 'Doctor not found']);
    exit;
}

// Check if this doctor already has a patient in consultation
$activeConsultations = $xpath->query("//item[doctor_id='$doctorId' and status='in-consultation']");

if ($activeConsultations->length > 0) {
    $activePatient = $activeConsultations->item(0);
    $queueNumber = (string)$activePatient->getElementsByTagName('queue_number')->item(0)->nodeValue;
    echo json_encode(['success' => false, 'message' => "You already have Queue #$queueNumber in consultation. Please complete the current consultation first."]);
    exit;
}

$items = $xpath->query("//item[@id='$queueId']");

if ($items->length === 0) {
    echo json_encode(['success' => false, 'message' => 'Queue item not found']);
    exit;
}

$item = $items->item(0);

// Verify this queue item belongs to this doctor
$itemDoctorId = (string)$item->getElementsByTagName('doctor_id')->item(0)->nodeValue;
if ($itemDoctorId !== $doctorId) {
    echo json_encode(['success' => false, 'message' => 'You are not authorized to start consultation for this patient']);
    exit;
}

// Verify the patient is in waiting status
$currentStatus = (string)$item->getElementsByTagName('status')->item(0)->nodeValue;
if ($currentStatus !== 'waiting') {
    echo json_encode(['success' => false, 'message' => "Cannot start consultation. Patient status is: $currentStatus"]);
    exit;
}

// Double-check no active consultations before proceeding (race condition protection)
$activeConsultations = $xpath->query("//item[doctor_id='$doctorId' and status='in-consultation']");
if ($activeConsultations->length > 0) {
    $activePatient = $activeConsultations->item(0);
    $queueNumber = (string)$activePatient->getElementsByTagName('queue_number')->item(0)->nodeValue;
    echo json_encode(['success' => false, 'message' => "You already have Queue #$queueNumber in consultation. Please complete the current consultation first."]);
    exit;
}

$statusNode = $item->getElementsByTagName('status')->item(0);
$statusNode->nodeValue = 'in-consultation';

// Add consultation start time for timer functionality
date_default_timezone_set('Asia/Manila');
$startTimeNode = $item->getElementsByTagName('start_time')->item(0);
if (!$startTimeNode) {
    $startTimeNode = $dom->createElement('start_time');
    $item->appendChild($startTimeNode);
}
$startTimeNode->nodeValue = date('Y-m-d H:i:s');

$dom->save($queueFile);

echo json_encode(['success' => true, 'message' => 'Consultation started']);
?>
