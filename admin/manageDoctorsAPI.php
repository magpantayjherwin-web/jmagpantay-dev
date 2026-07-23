<?php
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$doctorsFile = '../database/doctors.xml';
$usersFile = '../database/users.xml';

// Validate files exist
if (!file_exists($doctorsFile) || !file_exists($usersFile)) {
    echo json_encode(['success' => false, 'message' => 'Database files not found']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_all':
            getAllDoctors($doctorsFile);
            break;
        
        case 'add':
            addDoctor($doctorsFile, $usersFile);
            break;
        
        case 'edit':
            editDoctor($doctorsFile);
            break;
        
        case 'delete':
            deleteDoctor($doctorsFile, $usersFile);
            break;
        
        case 'toggle_status':
            toggleStatus($doctorsFile);
            break;
        
        case 'reset_password':
            resetDoctorPassword($doctorsFile, $usersFile);
            break;
        
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function getAllDoctors($doctorsFile) {
    $xml = simplexml_load_file($doctorsFile);
    $doctors = [];
    
    foreach ($xml->doctor as $doctor) {
        $doctors[] = [
            'id' => (string)$doctor['id'],
            'user_id' => (string)$doctor->user_id,
            'name' => (string)$doctor->name,
            'specialization' => (string)$doctor->specialization,
            'room_number' => (string)$doctor->room_number,
            'status' => (string)$doctor->status
        ];
    }
    
    echo json_encode(['success' => true, 'doctors' => $doctors]);
}

function addDoctor($doctorsFile, $usersFile) {
    // Validate input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $room_number = trim($_POST['room_number'] ?? '');
    
    if (empty($name) || empty($email) || empty($password) || empty($specialization) || empty($room_number)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Create backup
    $backupFile = $doctorsFile . '.backup.' . date('Y-m-d_His');
    copy($doctorsFile, $backupFile);
    
    $userBackupFile = $usersFile . '.backup.' . date('Y-m-d_His');
    copy($usersFile, $userBackupFile);
    
    try {
        // Load XML files
        $doctorsXml = simplexml_load_file($doctorsFile);
        $usersXml = simplexml_load_file($usersFile);
        
        // Check if email already exists in users
        foreach ($usersXml->user as $user) {
            if ((string)$user->email === $email) {
                echo json_encode(['success' => false, 'message' => 'Email already exists']);
                return;
            }
        }
        
        // Generate new user ID
        $maxUserId = 0;
        foreach ($usersXml->user as $user) {
            $userId = (int)$user['id'];
            if ($userId > $maxUserId) $maxUserId = $userId;
        }
        $newUserId = $maxUserId + 1;
        
        // Generate new doctor ID
        $maxDoctorId = 0;
        foreach ($doctorsXml->doctor as $doctor) {
            $doctorId = (int)$doctor['id'];
            if ($doctorId > $maxDoctorId) $maxDoctorId = $doctorId;
        }
        $newDoctorId = $maxDoctorId + 1;
        
        // Add to users.xml
        $newUser = $usersXml->addChild('user');
        $newUser->addAttribute('id', $newUserId);
        $newUser->addChild('name', htmlspecialchars($name));
        $newUser->addChild('email', htmlspecialchars($email));
        $newUser->addChild('password', password_hash($password, PASSWORD_DEFAULT));
        $newUser->addChild('role', 'doctor');
        $newUser->addChild('verified', 'yes');
        $newUser->addChild('verification_code', '');
        
        // Add to doctors.xml
        $newDoctor = $doctorsXml->addChild('doctor');
        $newDoctor->addAttribute('id', $newDoctorId);
        $newDoctor->addChild('user_id', $newUserId);
        $newDoctor->addChild('name', htmlspecialchars($name));
        $newDoctor->addChild('specialization', htmlspecialchars($specialization));
        $newDoctor->addChild('room_number', htmlspecialchars($room_number));
        $newDoctor->addChild('status', 'available');
        $newDoctor->addChild('photo', 'doctor_' . $newDoctorId . '.jpg');
        
        // Save with proper formatting
        $userDom = new DOMDocument('1.0', 'UTF-8');
        $userDom->preserveWhiteSpace = false;
        $userDom->formatOutput = true;
        $userDom->loadXML($usersXml->asXML());
        
        $doctorDom = new DOMDocument('1.0', 'UTF-8');
        $doctorDom->preserveWhiteSpace = false;
        $doctorDom->formatOutput = true;
        $doctorDom->loadXML($doctorsXml->asXML());
        
        if ($userDom->save($usersFile) && $doctorDom->save($doctorsFile)) {
            echo json_encode([
                'success' => true,
                'message' => 'Doctor added successfully',
                'doctor_id' => $newDoctorId,
                'user_id' => $newUserId
            ]);
        } else {
            // Rollback
            copy($backupFile, $doctorsFile);
            copy($userBackupFile, $usersFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save data']);
        }
        
    } catch (Exception $e) {
        // Rollback on error
        copy($backupFile, $doctorsFile);
        copy($userBackupFile, $usersFile);
        throw $e;
    }
}

function editDoctor($doctorsFile) {
    $doctorId = $_POST['doctor_id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $room_number = trim($_POST['room_number'] ?? '');
    
    if (empty($doctorId) || empty($name) || empty($specialization) || empty($room_number)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    // Create backup
    $backupFile = $doctorsFile . '.backup.' . date('Y-m-d_His');
    copy($doctorsFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($doctorsFile);
        $doctorFound = false;
        
        foreach ($xml->doctor as $doctor) {
            if ((string)$doctor['id'] === $doctorId) {
                $doctor->name = htmlspecialchars($name);
                $doctor->specialization = htmlspecialchars($specialization);
                $doctor->room_number = htmlspecialchars($room_number);
                $doctorFound = true;
                break;
            }
        }
        
        if (!$doctorFound) {
            echo json_encode(['success' => false, 'message' => 'Doctor not found']);
            return;
        }
        
        // Save with proper formatting
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($doctorsFile)) {
            echo json_encode(['success' => true, 'message' => 'Doctor updated successfully']);
        } else {
            copy($backupFile, $doctorsFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $doctorsFile);
        throw $e;
    }
}

function deleteDoctor($doctorsFile, $usersFile) {
    $doctorId = $_POST['doctor_id'] ?? '';
    
    if (empty($doctorId)) {
        echo json_encode(['success' => false, 'message' => 'Doctor ID is required']);
        return;
    }
    
    // Create backups
    $backupFile = $doctorsFile . '.backup.' . date('Y-m-d_His');
    copy($doctorsFile, $backupFile);
    
    $userBackupFile = $usersFile . '.backup.' . date('Y-m-d_His');
    copy($usersFile, $userBackupFile);
    
    try {
        // Load doctors using DOMDocument for proper deletion
        $doctorDom = new DOMDocument();
        $doctorDom->load($doctorsFile);
        $doctorDom->formatOutput = true;
        
        $xpath = new DOMXPath($doctorDom);
        $doctorNodes = $xpath->query("//doctor[@id='$doctorId']");
        
        if ($doctorNodes->length === 0) {
            echo json_encode(['success' => false, 'message' => 'Doctor not found']);
            return;
        }
        
        // Get user_id before deleting
        $doctorNode = $doctorNodes->item(0);
        $userIdNode = $doctorNode->getElementsByTagName('user_id')->item(0);
        $userId = $userIdNode ? $userIdNode->nodeValue : null;
        
        // Remove doctor node
        $doctorNode->parentNode->removeChild($doctorNode);
        
        // Save doctors file
        if (!$doctorDom->save($doctorsFile)) {
            copy($backupFile, $doctorsFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save doctors file']);
            return;
        }
        
        // Remove associated user account if exists
        if ($userId && $userId != '0') {
            $userDom = new DOMDocument();
            $userDom->load($usersFile);
            $userDom->formatOutput = true;
            
            $userXpath = new DOMXPath($userDom);
            $userNodes = $userXpath->query("//user[@id='$userId']");
            
            if ($userNodes->length > 0) {
                $userNode = $userNodes->item(0);
                $userNode->parentNode->removeChild($userNode);
                $userDom->save($usersFile);
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Doctor deleted successfully']);
        
    } catch (Exception $e) {
        copy($backupFile, $doctorsFile);
        copy($userBackupFile, $usersFile);
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function toggleStatus($doctorsFile) {
    $doctorId = $_POST['doctor_id'] ?? '';
    
    if (empty($doctorId)) {
        echo json_encode(['success' => false, 'message' => 'Doctor ID is required']);
        return;
    }
    
    // Create backup
    $backupFile = $doctorsFile . '.backup.' . date('Y-m-d_His');
    copy($doctorsFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($doctorsFile);
        $doctorFound = false;
        
        foreach ($xml->doctor as $doctor) {
            if ((string)$doctor['id'] === $doctorId) {
                $currentStatus = (string)$doctor->status;
                $newStatus = ($currentStatus === 'available') ? 'unavailable' : 'available';
                $doctor->status = $newStatus;
                $doctorFound = true;
                break;
            }
        }
        
        if (!$doctorFound) {
            echo json_encode(['success' => false, 'message' => 'Doctor not found']);
            return;
        }
        
        // Save with proper formatting
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($doctorsFile)) {
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } else {
            copy($backupFile, $doctorsFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $doctorsFile);
        throw $e;
    }
}

function resetDoctorPassword($doctorsFile, $usersFile) {
    $doctorId = $_POST['doctor_id'] ?? '';
    $newPassword = trim($_POST['new_password'] ?? '');
    
    if (empty($doctorId) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'Doctor ID and new password are required']);
        return;
    }
    
    if (strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        return;
    }
    
    // Create backup
    $backupFile = $usersFile . '.backup.' . date('Y-m-d_His');
    copy($usersFile, $backupFile);
    
    try {
        // Load doctors.xml to get user_id
        $doctorsXml = simplexml_load_file($doctorsFile);
        $userId = null;
        
        foreach ($doctorsXml->doctor as $doctor) {
            if ((string)$doctor['id'] === $doctorId) {
                $userId = (string)$doctor->user_id;
                break;
            }
        }
        
        if (!$userId || $userId === '0') {
            echo json_encode(['success' => false, 'message' => 'Doctor has no user account']);
            return;
        }
        
        // Load users.xml and update password
        $usersXml = simplexml_load_file($usersFile);
        $userFound = false;
        
        foreach ($usersXml->user as $user) {
            if ((string)$user['id'] === $userId) {
                $user->password = password_hash($newPassword, PASSWORD_DEFAULT);
                $userFound = true;
                break;
            }
        }
        
        if (!$userFound) {
            echo json_encode(['success' => false, 'message' => 'User account not found']);
            return;
        }
        
        // Save
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($usersXml->asXML());
        
        if ($dom->save($usersFile)) {
            echo json_encode(['success' => true, 'message' => 'Doctor password reset successfully']);
        } else {
            copy($backupFile, $usersFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $usersFile);
        throw $e;
    }
}
?>
