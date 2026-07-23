<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['loggedIn' => false, 'queues' => []]);
    exit;
}

$queueFile = '../database/queue.xml';
$doctorsFile = '../database/doctors.xml';
$usersFile = '../database/users.xml';

if (!file_exists($queueFile)) {
    echo json_encode(['loggedIn' => true, 'queues' => []]);
    exit;
}

$queueXml = simplexml_load_file($queueFile);
$doctorsXml = simplexml_load_file($doctorsFile);
$usersXml = simplexml_load_file($usersFile);

$queues = [];

foreach ($queueXml->item as $item) {
    if ((string)$item->status === 'completed') {
        continue;
    }
    
    $doctorId = (string)$item->doctor_id;
    $userId = (string)$item->user_id;
    
    // Get doctor info
    $doctorName = '';
    $roomNumber = '';
    foreach ($doctorsXml->doctor as $doctor) {
        if ((string)$doctor['id'] === $doctorId) {
            $doctorName = (string)$doctor->name;
            $roomNumber = (string)$doctor->room_number;
            break;
        }
    }
    
    // Get patient name
    $patientName = '';
    foreach ($usersXml->user as $user) {
        if ((string)$user['id'] === $userId) {
            $patientName = (string)$user->name;
            break;
        }
    }
    
    $queues[] = [
        'id' => (string)$item['id'],
        'queue_number' => (string)$item->queue_number,
        'patient_name' => $patientName,
        'doctor_name' => $doctorName,
        'room_number' => $roomNumber,
        'status' => (string)$item->status,
        'timestamp' => (string)$item->timestamp
    ];
}

echo json_encode(['loggedIn' => true, 'queues' => $queues]);
?>
