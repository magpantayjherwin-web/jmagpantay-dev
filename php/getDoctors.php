<?php
header('Content-Type: application/json');

$doctorsFile = '../database/doctors.xml';
if (!file_exists($doctorsFile)) {
    echo json_encode([]);
    exit;
}

$xml = simplexml_load_file($doctorsFile);
$doctors = [];

foreach ($xml->doctor as $doctor) {
    $doctors[] = [
        'id' => (string)$doctor['id'],
        'name' => (string)$doctor->name,
        'specialization' => (string)$doctor->specialization,
        'room_number' => (string)$doctor->room_number,
        'status' => (string)$doctor->status,
        'photo' => (string)$doctor->photo ?: 'default-doctor.svg'
    ];
}

echo json_encode($doctors);
?>
