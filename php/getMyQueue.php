<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$userId = $_SESSION['user_id'];
$queueFile = '../database/queue.xml';
$doctorsFile = '../database/doctors.xml';

if (!file_exists($queueFile)) {
    echo json_encode(['success' => false, 'message' => 'No queue found']);
    exit;
}

$queueXml = simplexml_load_file($queueFile);
$doctorsXml = simplexml_load_file($doctorsFile);

foreach ($queueXml->item as $item) {
    if ((string)$item->user_id === $userId && 
        ((string)$item->status === 'waiting' || (string)$item->status === 'in-consultation')) {
        $doctorId = (string)$item->doctor_id;
        
        // Get doctor info
        $doctorName = '';
        $specialization = '';
        $roomNumber = '';
        foreach ($doctorsXml->doctor as $doctor) {
            if ((string)$doctor['id'] === $doctorId) {
                $doctorName = (string)$doctor->name;
                $specialization = (string)$doctor->specialization;
                $roomNumber = (string)$doctor->room_number;
                break;
            }
        }
        
        // Count people ahead and get current consultation info
        $peopleAhead = 0;
        $myQueueNumber = (int)$item->queue_number;
        $currentConsultation = null;
        $waitingAhead = 0;
        
        foreach ($queueXml->item as $checkItem) {
            // Count waiting patients with lower queue number
            if ((string)$checkItem->doctor_id === $doctorId && 
                (string)$checkItem->status === 'waiting' &&
                (int)$checkItem->queue_number < $myQueueNumber) {
                $waitingAhead++;
                $peopleAhead++;
            }
            
            // Get current consultation info for same doctor
            if ((string)$checkItem->doctor_id === $doctorId && 
                (string)$checkItem->status === 'in-consultation') {
                $peopleAhead++;
                $currentConsultation = [
                    'queue_number' => (string)$checkItem->queue_number,
                    'start_time' => (string)$checkItem->start_time,
                    'patient_name' => 'Patient #' . (string)$checkItem->queue_number
                ];
            }
        }
        
        // Calculate real-time estimated wait
        $estimatedWait = 0;
        $currentConsultationTimeLeft = 0;
        
        // Special case: if this patient is currently in consultation
        if ((string)$item->status === 'in-consultation') {
            $myStartTime = (string)$item->start_time;
            if (!empty($myStartTime)) {
                date_default_timezone_set('Asia/Manila');
                $startTime = new DateTime($myStartTime);
                $currentTime = new DateTime();
                $interval = $currentTime->diff($startTime);
                $consultationDuration = ($interval->h * 60) + $interval->i;
                
                // For the patient in consultation, show how long they've been in consultation
                $estimatedWait = 0; // They're currently being served
                $currentConsultationTimeLeft = max(0, 15 - $consultationDuration);
            }
        } else if ($currentConsultation && !empty($currentConsultation['start_time'])) {
            // Set timezone to match the one used in startConsultation.php
            date_default_timezone_set('Asia/Manila');
            
            // Calculate how long current consultation has been running
            $startTime = new DateTime($currentConsultation['start_time']);
            $currentTime = new DateTime();
            $interval = $currentTime->diff($startTime);
            
            // Convert to total minutes (hours * 60 + minutes)
            $consultationDuration = ($interval->h * 60) + $interval->i;
            
            // Assume 15 minutes per consultation, calculate time left
            $timePerConsultation = 15;
            $currentConsultationTimeLeft = max(0, $timePerConsultation - $consultationDuration);
            
            // If consultation has exceeded 15 minutes, still show some minimum time
            if ($currentConsultationTimeLeft === 0 && $consultationDuration >= $timePerConsultation) {
                $currentConsultationTimeLeft = 2; // Minimum 2 minutes buffer
            }
            
            // Total wait = time left for current + waiting people ahead * 15 min
            $estimatedWait = $currentConsultationTimeLeft + ($waitingAhead * $timePerConsultation);
            
            // Ensure estimated wait is never less than current consultation time left
            $estimatedWait = max($estimatedWait, $currentConsultationTimeLeft);
        } else {
            // No current consultation, just waiting people * 15 min
            $estimatedWait = max($waitingAhead * 15, 0);
        }
        
        // Final safety check - estimated wait should never be negative
        $estimatedWait = max($estimatedWait, 0);
        
        echo json_encode([
            'success' => true,
            'queue' => [
                'id' => (string)$item['id'],
                'queue_number' => (string)$item->queue_number,
                'doctor_name' => $doctorName,
                'specialization' => $specialization,
                'room_number' => $roomNumber,
                'status' => (string)$item->status,
                'timestamp' => (string)$item->timestamp,
                'people_ahead' => $peopleAhead,
                'waiting_ahead' => $waitingAhead,
                'estimated_wait' => round($estimatedWait),
                'current_consultation' => $currentConsultation,
                'current_consultation_time_left' => round($currentConsultationTimeLeft)
            ]
        ]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'No active queue found']);
?>
