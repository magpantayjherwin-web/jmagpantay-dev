<?php
session_start();
header('Content-Type: application/json');

// Check if doctor is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get doctor's user ID
$userId = $_SESSION['user_id'];

// Get new status from POST
$newStatus = $_POST['status'] ?? '';

// Validate status
if (!in_array($newStatus, ['available', 'unavailable'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

// Load doctors.xml
$doctorsFile = '../database/doctors.xml';

if (!file_exists($doctorsFile)) {
    echo json_encode(['success' => false, 'message' => 'Database not found']);
    exit;
}

// Create backup
$backupFile = $doctorsFile . '.backup.' . date('Y-m-d_His');
copy($doctorsFile, $backupFile);

try {
    $xml = simplexml_load_file($doctorsFile);
    $doctorFound = false;
    
    // Find this doctor's record by user_id (not doctor id!)
    foreach ($xml->doctor as $doctor) {
        if ((string)$doctor->user_id === $userId) {
            // Update status
            $doctor->status = $newStatus;
            $doctorFound = true;
            break;
        }
    }
    
    if (!$doctorFound) {
        echo json_encode(['success' => false, 'message' => 'Doctor record not found']);
        exit;
    }
    
    // Save with proper formatting
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    
    if ($dom->save($doctorsFile)) {
        echo json_encode([
            'success' => true,
            'message' => 'Status updated to ' . $newStatus,
            'new_status' => $newStatus
        ]);
    } else {
        // Restore backup on failure
        copy($backupFile, $doctorsFile);
        echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
    }
    
} catch (Exception $e) {
    // Restore backup on error
    if (file_exists($backupFile)) {
        copy($backupFile, $doctorsFile);
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
