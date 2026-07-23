<?php
session_start();

// Check if doctor is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    header('HTTP/1.1 403 Forbidden');
    exit('Unauthorized access');
}

// Get doctor's ID from session
$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

// Get export type
$type = $_GET['type'] ?? 'all';

// Load doctor info
$doctorsFile = '../database/doctors.xml';
$doctorsXml = simplexml_load_file($doctorsFile);
$doctorId = null;

foreach ($doctorsXml->doctor as $doctor) {
    if ((string)$doctor->user_id === $userId) {
        $doctorId = (string)$doctor['id'];
        $doctorInfo = [
            'id' => $doctorId,
            'name' => (string)$doctor->name,
            'specialization' => (string)$doctor->specialization,
            'room_number' => (string)$doctor->room_number,
            'status' => (string)$doctor->status
        ];
        break;
    }
}

if (!$doctorId) {
    exit('Doctor record not found');
}

// Initialize export data
$exportData = [
    'export_date' => date('Y-m-d H:i:s'),
    'doctor' => $doctorInfo
];

// Export Notes (only this doctor's notes)
if ($type === 'notes' || $type === 'all') {
    $notesFile = '../database/notes.xml';
    $usersFile = '../database/users.xml';
    $myNotes = [];
    
    if (file_exists($notesFile)) {
        $notesXml = simplexml_load_file($notesFile);
        $usersXml = file_exists($usersFile) ? simplexml_load_file($usersFile) : null;
        
        // Notes database uses <entry> tag, not <note>
        foreach ($notesXml->entry as $entry) {
            if ((string)$entry->doctor_id === $doctorId) {
                // Get patient name from users.xml
                $patientName = 'Unknown';
                $patientId = (string)$entry->user_id;
                
                if ($usersXml) {
                    foreach ($usersXml->user as $user) {
                        if ((string)$user['id'] === $patientId) {
                            $patientName = (string)$user->name;
                            break;
                        }
                    }
                }
                
                $myNotes[] = [
                    'id' => (string)$entry['id'],
                    'patient_id' => $patientId,
                    'patient_name' => $patientName,
                    'notes' => (string)$entry->note, // Field is 'note' not 'notes'
                    'timestamp' => (string)$entry->timestamp
                ];
            }
        }
    }
    
    $exportData['notes'] = $myNotes;
    $exportData['notes_count'] = count($myNotes);
}

// Export Queue History (only this doctor's queue)
if ($type === 'queue' || $type === 'all') {
    $queueFile = '../database/queue.xml';
    $usersFile = '../database/users.xml';
    $myQueue = [];
    
    if (file_exists($queueFile) && file_exists($usersFile)) {
        $queueXml = simplexml_load_file($queueFile);
        $usersXml = simplexml_load_file($usersFile);
        
        foreach ($queueXml->item as $item) {
            if ((string)$item->doctor_id === $doctorId) {
                // Get patient name
                $patientName = 'Unknown';
                $patientId = (string)$item->user_id;
                
                foreach ($usersXml->user as $user) {
                    if ((string)$user['id'] === $patientId) {
                        $patientName = (string)$user->name;
                        break;
                    }
                }
                
                $myQueue[] = [
                    'id' => (string)$item['id'],
                    'queue_number' => (string)$item->queue_number,
                    'patient_id' => $patientId,
                    'patient_name' => $patientName,
                    'status' => (string)$item->status,
                    'timestamp' => (string)$item->timestamp
                ];
            }
        }
    }
    
    $exportData['queue_history'] = $myQueue;
    $exportData['queue_count'] = count($myQueue);
}

// Export Statistics (only this doctor's stats)
if ($type === 'all') {
    $totalPatients = 0;
    $waiting = 0;
    $inConsultation = 0;
    $completed = 0;
    
    if (isset($myQueue)) {
        $totalPatients = count($myQueue);
        foreach ($myQueue as $queue) {
            switch ($queue['status']) {
                case 'waiting':
                    $waiting++;
                    break;
                case 'in-consultation':
                    $inConsultation++;
                    break;
                case 'completed':
                    $completed++;
                    break;
            }
        }
    }
    
    $exportData['statistics'] = [
        'total_patients' => $totalPatients,
        'waiting' => $waiting,
        'in_consultation' => $inConsultation,
        'completed' => $completed,
        'notes_count' => $exportData['notes_count'] ?? 0
    ];
}

// Set appropriate filename
$filename = '';
switch ($type) {
    case 'notes':
        $filename = 'my_notes_' . date('Y-m-d') . '.xml';
        break;
    case 'queue':
        $filename = 'my_queue_history_' . date('Y-m-d') . '.xml';
        break;
    default:
        $filename = 'my_data_' . date('Y-m-d') . '.xml';
}

// Create XML document
$xml = new DOMDocument('1.0', 'UTF-8');
$xml->formatOutput = true;

// Root element
$root = $xml->createElement('export');
$root->setAttribute('date', $exportData['export_date']);
$xml->appendChild($root);

// Doctor info
$doctorNode = $xml->createElement('doctor');
$doctorNode->setAttribute('id', $exportData['doctor']['id']);
$doctorNode->appendChild($xml->createElement('name', htmlspecialchars($exportData['doctor']['name'])));
$doctorNode->appendChild($xml->createElement('specialization', htmlspecialchars($exportData['doctor']['specialization'])));
$doctorNode->appendChild($xml->createElement('room_number', htmlspecialchars($exportData['doctor']['room_number'])));
$doctorNode->appendChild($xml->createElement('status', htmlspecialchars($exportData['doctor']['status'])));
$root->appendChild($doctorNode);

// Export Notes
if (isset($exportData['notes'])) {
    $notesNode = $xml->createElement('notes');
    $notesNode->setAttribute('count', $exportData['notes_count']);
    
    foreach ($exportData['notes'] as $note) {
        $noteItem = $xml->createElement('note');
        $noteItem->setAttribute('id', $note['id']);
        $noteItem->appendChild($xml->createElement('patient_id', htmlspecialchars($note['patient_id'])));
        $noteItem->appendChild($xml->createElement('patient_name', htmlspecialchars($note['patient_name'])));
        $noteItem->appendChild($xml->createElement('notes', htmlspecialchars($note['notes'])));
        $noteItem->appendChild($xml->createElement('timestamp', htmlspecialchars($note['timestamp'])));
        $notesNode->appendChild($noteItem);
    }
    
    $root->appendChild($notesNode);
}

// Export Queue History
if (isset($exportData['queue_history'])) {
    $queueNode = $xml->createElement('queue_history');
    $queueNode->setAttribute('count', $exportData['queue_count']);
    
    foreach ($exportData['queue_history'] as $queue) {
        $queueItem = $xml->createElement('queue');
        $queueItem->setAttribute('id', $queue['id']);
        $queueItem->appendChild($xml->createElement('queue_number', htmlspecialchars($queue['queue_number'])));
        $queueItem->appendChild($xml->createElement('patient_id', htmlspecialchars($queue['patient_id'])));
        $queueItem->appendChild($xml->createElement('patient_name', htmlspecialchars($queue['patient_name'])));
        $queueItem->appendChild($xml->createElement('status', htmlspecialchars($queue['status'])));
        $queueItem->appendChild($xml->createElement('timestamp', htmlspecialchars($queue['timestamp'])));
        $queueNode->appendChild($queueItem);
    }
    
    $root->appendChild($queueNode);
}

// Export Statistics
if (isset($exportData['statistics'])) {
    $statsNode = $xml->createElement('statistics');
    $statsNode->appendChild($xml->createElement('total_patients', $exportData['statistics']['total_patients']));
    $statsNode->appendChild($xml->createElement('waiting', $exportData['statistics']['waiting']));
    $statsNode->appendChild($xml->createElement('in_consultation', $exportData['statistics']['in_consultation']));
    $statsNode->appendChild($xml->createElement('completed', $exportData['statistics']['completed']));
    $statsNode->appendChild($xml->createElement('notes_count', $exportData['statistics']['notes_count']));
    $root->appendChild($statsNode);
}

// Send headers for download
header('Content-Type: application/xml');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Output XML
echo $xml->saveXML();
?>
