<?php
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$newsletterFile = '../database/newsletter.xml';

// Validate file exists
if (!file_exists($newsletterFile)) {
    echo json_encode(['success' => false, 'message' => 'Newsletter database not found']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_all':
            getAllSubscribers($newsletterFile);
            break;
        
        case 'delete':
            deleteSubscriber($newsletterFile);
            break;
        
        case 'bulk_delete':
            bulkDelete($newsletterFile);
            break;
        
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function getAllSubscribers($newsletterFile) {
    $xml = simplexml_load_file($newsletterFile);
    $subscribers = [];
    
    foreach ($xml->email as $email) {
        $subscribers[] = [
            'id' => (string)$email['id'],
            'address' => (string)$email->address,
            'timestamp' => (string)$email->timestamp
        ];
    }
    
    echo json_encode(['success' => true, 'subscribers' => $subscribers]);
}

function deleteSubscriber($newsletterFile) {
    $subscriberId = $_POST['subscriber_id'] ?? '';
    
    if (empty($subscriberId)) {
        echo json_encode(['success' => false, 'message' => 'Subscriber ID is required']);
        return;
    }
    
    // Create backup
    $backupFile = $newsletterFile . '.backup.' . date('Y-m-d_His');
    copy($newsletterFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($newsletterFile);
        $subscriberFound = false;
        
        // Delete subscriber - Convert to DOMDocument for proper node deletion
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        $xpath = new DOMXPath($dom);
        $emailNodes = $xpath->query("//email[@id='$subscriberId']");
        
        if ($emailNodes->length > 0) {
            $emailNode = $emailNodes->item(0);
            $emailNode->parentNode->removeChild($emailNode);
            $subscriberFound = true;
        }
        
        if (!$subscriberFound) {
            echo json_encode(['success' => false, 'message' => 'Subscriber not found']);
            return;
        }
        
        if ($dom->save($newsletterFile)) {
            echo json_encode(['success' => true, 'message' => 'Subscriber removed successfully']);
        } else {
            copy($backupFile, $newsletterFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $newsletterFile);
        throw $e;
    }
}

function bulkDelete($newsletterFile) {
    $subscriberIdsJson = $_POST['subscriber_ids'] ?? '';
    $subscriberIds = json_decode($subscriberIdsJson, true);
    
    if (empty($subscriberIds) || !is_array($subscriberIds)) {
        echo json_encode(['success' => false, 'message' => 'Subscriber IDs array is required']);
        return;
    }
    
    // Create backup
    $backupFile = $newsletterFile . '.backup.' . date('Y-m-d_His');
    copy($newsletterFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($newsletterFile);
        $deletedCount = 0;
        
        // Delete multiple subscribers - Convert to DOMDocument for proper node deletion
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        $xpath = new DOMXPath($dom);
        $deletedCount = 0;
        
        // Delete each subscriber by ID
        foreach ($subscriberIds as $subscriberId) {
            $emailNodes = $xpath->query("//email[@id='$subscriberId']");
            if ($emailNodes->length > 0) {
                $emailNode = $emailNodes->item(0);
                $emailNode->parentNode->removeChild($emailNode);
                $deletedCount++;
            }
        }
        
        if ($deletedCount === 0) {
            echo json_encode(['success' => false, 'message' => 'No subscribers found to delete']);
            return;
        }
        
        if ($dom->save($newsletterFile)) {
            echo json_encode([
                'success' => true,
                'message' => "Removed $deletedCount subscriber(s) successfully",
                'deleted_count' => $deletedCount
            ]);
        } else {
            copy($backupFile, $newsletterFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $newsletterFile);
        throw $e;
    }
}
?>
