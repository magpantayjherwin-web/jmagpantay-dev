<?php
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$queueFile = '../database/queue.xml';
$doctorsFile = '../database/doctors.xml';
$usersFile = '../database/users.xml';

// Validate files exist
if (!file_exists($queueFile)) {
    echo json_encode(['success' => false, 'message' => 'Queue database not found']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_all':
            getAllQueues($queueFile, $doctorsFile, $usersFile);
            break;
        
        case 'update_status':
            updateQueueStatus($queueFile);
            break;
        
        case 'cancel_queue':
            cancelQueue($queueFile);
            break;
        
        case 'clear_completed':
            clearCompleted($queueFile);
            break;
        
        case 'delete_queue':
            deleteQueue($queueFile);
            break;
        
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function getAllQueues($queueFile, $doctorsFile, $usersFile) {
    $queueXml = simplexml_load_file($queueFile);
    $doctorsXml = file_exists($doctorsFile) ? simplexml_load_file($doctorsFile) : null;
    $usersXml = file_exists($usersFile) ? simplexml_load_file($usersFile) : null;
    
    $queues = [];
    
    foreach ($queueXml->item as $item) {
        $doctorId = (string)$item->doctor_id;
        $userId = (string)$item->user_id;
        
        $doctorName = 'Unknown Doctor';
        if ($doctorsXml) {
            foreach ($doctorsXml->doctor as $doctor) {
                if ((string)$doctor['id'] === $doctorId) {
                    $doctorName = (string)$doctor->name;
                    break;
                }
            }
        }
        
        $patientName = 'Unknown Patient';
        if ($usersXml) {
            foreach ($usersXml->user as $user) {
                if ((string)$user['id'] === $userId) {
                    $patientName = (string)$user->name;
                    break;
                }
            }
        }
        
        $queues[] = [
            'id' => (string)$item['id'],
            'queue_number' => (string)$item->queue_number,
            'patient_name' => $patientName,
            'patient_id' => $userId,
            'doctor_name' => $doctorName,
            'doctor_id' => $doctorId,
            'status' => (string)$item->status,
            'timestamp' => (string)$item->timestamp
        ];
    }
    
    echo json_encode(['success' => true, 'queues' => $queues]);
}

function updateQueueStatus($queueFile) {
    $queueId = $_POST['queue_id'] ?? '';
    $newStatus = $_POST['status'] ?? '';
    
    if (empty($queueId) || empty($newStatus)) {
        echo json_encode(['success' => false, 'message' => 'Queue ID and status are required']);
        return;
    }
    
    // Validate status
    $validStatuses = ['waiting', 'in-consultation', 'completed', 'cancelled'];
    if (!in_array($newStatus, $validStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        return;
    }
    
    // Create backup
    $backupFile = $queueFile . '.backup.' . date('Y-m-d_His');
    copy($queueFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($queueFile);
        $queueFound = false;
        
        foreach ($xml->item as $item) {
            if ((string)$item['id'] === $queueId) {
                $item->status = $newStatus;
                $queueFound = true;
                break;
            }
        }
        
        if (!$queueFound) {
            echo json_encode(['success' => false, 'message' => 'Queue not found']);
            return;
        }
        
        // Save with proper formatting
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($queueFile)) {
            echo json_encode(['success' => true, 'message' => 'Queue status updated successfully']);
        } else {
            copy($backupFile, $queueFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $queueFile);
        throw $e;
    }
}

function cancelQueue($queueFile) {
    $queueId = $_POST['queue_id'] ?? '';
    
    if (empty($queueId)) {
        echo json_encode(['success' => false, 'message' => 'Queue ID is required']);
        return;
    }
    
    // Create backup
    $backupFile = $queueFile . '.backup.' . date('Y-m-d_His');
    copy($queueFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($queueFile);
        $queueFound = false;
        
        foreach ($xml->item as $item) {
            if ((string)$item['id'] === $queueId) {
                $item->status = 'cancelled';
                $queueFound = true;
                break;
            }
        }
        
        if (!$queueFound) {
            echo json_encode(['success' => false, 'message' => 'Queue not found']);
            return;
        }
        
        // Save with proper formatting
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($queueFile)) {
            echo json_encode(['success' => true, 'message' => 'Queue cancelled successfully']);
        } else {
            copy($backupFile, $queueFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $queueFile);
        throw $e;
    }
}

function deleteQueue($queueFile) {
    $queueId = $_POST['queue_id'] ?? '';
    
    if (empty($queueId)) {
        echo json_encode(['success' => false, 'message' => 'Queue ID is required']);
        return;
    }
    
    // Create backup
    $backupFile = $queueFile . '.backup.' . date('Y-m-d_His');
    copy($queueFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($queueFile);
        $queueFound = false;
        
        // Delete queue
        foreach ($xml->item as $index => $item) {
            if ((string)$item['id'] === $queueId) {
                unset($xml->item[$index]);
                $queueFound = true;
                break;
            }
        }
        
        if (!$queueFound) {
            echo json_encode(['success' => false, 'message' => 'Queue not found']);
            return;
        }
        
        // Save
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($queueFile)) {
            echo json_encode(['success' => true, 'message' => 'Queue deleted successfully']);
        } else {
            copy($backupFile, $queueFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $queueFile);
        throw $e;
    }
}

function clearCompleted($queueFile) {
    // Create backup
    $backupFile = $queueFile . '.backup.' . date('Y-m-d_His');
    copy($queueFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($queueFile);
        $deletedCount = 0;
        
        // Remove all completed and cancelled queues
        $itemsToKeep = [];
        foreach ($xml->item as $item) {
            $status = (string)$item->status;
            if ($status !== 'completed' && $status !== 'cancelled') {
                $itemsToKeep[] = $item;
            } else {
                $deletedCount++;
            }
        }
        
        if ($deletedCount === 0) {
            echo json_encode(['success' => false, 'message' => 'No completed or cancelled queues to clear']);
            return;
        }
        
        // Rebuild XML with only active queues
        $newXml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><queue></queue>');
        foreach ($itemsToKeep as $item) {
            $newItem = $newXml->addChild('item');
            $newItem->addAttribute('id', (string)$item['id']);
            $newItem->addChild('queue_number', (string)$item->queue_number);
            $newItem->addChild('user_id', (string)$item->user_id);
            $newItem->addChild('doctor_id', (string)$item->doctor_id);
            $newItem->addChild('status', (string)$item->status);
            $newItem->addChild('timestamp', (string)$item->timestamp);
        }
        
        // Save
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($newXml->asXML());
        
        if ($dom->save($queueFile)) {
            echo json_encode([
                'success' => true,
                'message' => "Cleared $deletedCount completed/cancelled queue(s)",
                'deleted_count' => $deletedCount
            ]);
        } else {
            copy($backupFile, $queueFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $queueFile);
        throw $e;
    }
}
?>
