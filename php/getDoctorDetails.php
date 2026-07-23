<?php
header('Content-Type: application/json');

$doctorId = $_GET['id'] ?? '';

if (empty($doctorId)) {
    echo json_encode(['error' => 'Doctor ID required']);
    exit;
}

$doctorsFile = '../database/doctors.xml';
if (!file_exists($doctorsFile)) {
    echo json_encode(['error' => 'Database not found']);
    exit;
}

$xml = simplexml_load_file($doctorsFile);

foreach ($xml->doctor as $doctor) {
    if ((string)$doctor['id'] === $doctorId) {
        echo json_encode([
            'id' => (string)$doctor['id'],
            'name' => (string)$doctor->name,
            'specialization' => (string)$doctor->specialization,
            'room_number' => (string)$doctor->room_number,
            'status' => (string)$doctor->status,
            'photo' => (string)$doctor->photo ?: 'default-doctor.svg'
        ]);
        exit;
    }
}

echo json_encode(['error' => 'Doctor not found']);
?>
