<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    echo json_encode(['error' => 'Unauthorized']);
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

if (!$doctorId) {
    echo json_encode(['error' => 'Doctor not found']);
    exit;
}

// Count patients
$queueFile = '../database/queue.xml';
$notesFile = '../database/notes.xml';

$waiting = 0;
$inConsultation = 0;
$completedToday = 0;
$totalNotes = 0;

if (file_exists($queueFile)) {
    $queueXml = simplexml_load_file($queueFile);
    $today = date('Y-m-d');
    
    foreach ($queueXml->item as $item) {
        if ((string)$item->doctor_id === $doctorId) {
            if ((string)$item->status === 'waiting') {
                $waiting++;
            } elseif ((string)$item->status === 'in-consultation') {
                $inConsultation++;
            } elseif ((string)$item->status === 'completed') {
                $timestamp = (string)$item->timestamp;
                if (strpos($timestamp, $today) === 0) {
                    $completedToday++;
                }
            }
        }
    }
}

if (file_exists($notesFile)) {
    $notesXml = simplexml_load_file($notesFile);
    foreach ($notesXml->entry as $entry) {
        if ((string)$entry->doctor_id === $doctorId) {
            $totalNotes++;
        }
    }
}

echo json_encode([
    'waiting' => $waiting,
    'in_consultation' => $inConsultation,
    'completed_today' => $completedToday,
    'total_notes' => $totalNotes
]);
?>
