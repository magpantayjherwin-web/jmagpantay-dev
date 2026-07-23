<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$doctorId = $_GET['doctor_id'] ?? '';

if (empty($doctorId)) {
    echo json_encode(['error' => 'Doctor ID required']);
    exit;
}

$queueFile = '../database/queue.xml';
$usersFile = '../database/users.xml';

if (!file_exists($queueFile)) {
    echo json_encode(['patients' => []]);
    exit;
}

$queueXml = simplexml_load_file($queueFile);
$usersXml = simplexml_load_file($usersFile);

$patients = [];

foreach ($queueXml->item as $item) {
    if ((string)$item->doctor_id === $doctorId && (string)$item->status !== 'completed') {
        $userId = (string)$item->user_id;
        
        // Get patient name
        $patientName = '';
        foreach ($usersXml->user as $user) {
            if ((string)$user['id'] === $userId) {
                $patientName = (string)$user->name;
                break;
            }
        }
        
        $patients[] = [
            'id' => (string)$item['id'],
            'queue_number' => (string)$item->queue_number,
            'patient_name' => $patientName,
            'status' => (string)$item->status,
            'timestamp' => (string)$item->timestamp,
            'start_time' => (string)$item->start_time ?? null
        ];
    }
}

// Sort by queue number
usort($patients, function($a, $b) {
    return (int)$a['queue_number'] - (int)$b['queue_number'];
});

echo json_encode(['patients' => $patients]);
?>
