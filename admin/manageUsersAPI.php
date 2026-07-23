<?php
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$usersFile = '../database/users.xml';
$doctorsFile = '../database/doctors.xml';

// Validate files exist
if (!file_exists($usersFile)) {
    echo json_encode(['success' => false, 'message' => 'Database files not found']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_all':
            getAllUsers($usersFile);
            break;
        
        case 'add':
            addUser($usersFile);
            break;
        
        case 'edit':
            editUser($usersFile);
            break;
        
        case 'delete':
            deleteUser($usersFile, $doctorsFile);
            break;
        
        case 'toggle_verified':
            toggleVerified($usersFile);
            break;
        
        case 'reset_password':
            resetPassword($usersFile);
            break;
        
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function getAllUsers($usersFile) {
    $xml = simplexml_load_file($usersFile);
    $users = [];
    
    foreach ($xml->user as $user) {
        $users[] = [
            'id' => (string)$user['id'],
            'name' => (string)$user->name,
            'email' => (string)$user->email,
            'role' => (string)$user->role,
            'verified' => (string)$user->verified
        ];
    }
    
    // Sort users by ID numerically for proper sequential order
    usort($users, function($a, $b) {
        return (int)$a['id'] - (int)$b['id'];
    });
    
    echo json_encode(['success' => true, 'users' => $users]);
}

function addUser($usersFile) {
    // Validate input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? 'patient');
    
    if (empty($name) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    // Validate role (only patient or admin, NOT doctor - use Manage Doctors for that)
    if (!in_array($role, ['patient', 'admin'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid role. Use Manage Doctors to add doctors.']);
        return;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Create backup
    $backupFile = $usersFile . '.backup.' . date('Y-m-d_His');
    copy($usersFile, $backupFile);
    
    try {
        // Load XML
        $xml = simplexml_load_file($usersFile);
        
        // Check if email already exists
        foreach ($xml->user as $user) {
            if ((string)$user->email === $email) {
                echo json_encode(['success' => false, 'message' => 'Email already exists']);
                return;
            }
        }
        
        // Generate new user ID
        $maxId = 0;
        foreach ($xml->user as $user) {
            $userId = (int)$user['id'];
            if ($userId > $maxId) $maxId = $userId;
        }
        $newId = $maxId + 1;
        
        // Add new user
        $newUser = $xml->addChild('user');
        $newUser->addAttribute('id', $newId);
        $newUser->addChild('name', htmlspecialchars($name));
        $newUser->addChild('email', htmlspecialchars($email));
        $newUser->addChild('password', password_hash($password, PASSWORD_DEFAULT));
        $newUser->addChild('role', htmlspecialchars($role));
        $newUser->addChild('verified', 'yes');
        $newUser->addChild('verification_code', '');
        
        // Save with proper formatting
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($usersFile)) {
            echo json_encode([
                'success' => true,
                'message' => 'User added successfully',
                'user_id' => $newId
            ]);
        } else {
            copy($backupFile, $usersFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save data']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $usersFile);
        throw $e;
    }
}

function editUser($usersFile) {
    $userId = $_POST['user_id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($userId) || empty($name) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Create backup
    $backupFile = $usersFile . '.backup.' . date('Y-m-d_His');
    copy($usersFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($usersFile);
        $userFound = false;
        
        // Check if email is taken by another user
        foreach ($xml->user as $user) {
            if ((string)$user->email === $email && (string)$user['id'] !== $userId) {
                echo json_encode(['success' => false, 'message' => 'Email already in use by another user']);
                return;
            }
        }
        
        // Update user
        foreach ($xml->user as $user) {
            if ((string)$user['id'] === $userId) {
                $user->name = htmlspecialchars($name);
                $user->email = htmlspecialchars($email);
                $userFound = true;
                break;
            }
        }
        
        if (!$userFound) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        // Save with proper formatting
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($usersFile)) {
            echo json_encode(['success' => true, 'message' => 'User updated successfully']);
        } else {
            copy($backupFile, $usersFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $usersFile);
        throw $e;
    }
}

function deleteUser($usersFile, $doctorsFile) {
    $userId = $_POST['user_id'] ?? '';
    
    if (empty($userId)) {
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        return;
    }
    
    // Prevent deleting current admin
    if ($userId === $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
        return;
    }
    
    // Create backups
    $backupFile = $usersFile . '.backup.' . date('Y-m-d_His');
    copy($usersFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($usersFile);
        $userFound = false;
        $userRole = '';
        
        // Find user and check role
        foreach ($xml->user as $user) {
            if ((string)$user['id'] === $userId) {
                $userRole = (string)$user->role;
                break;
            }
        }
        
        // If doctor, prevent deletion (should use Manage Doctors)
        if ($userRole === 'doctor') {
            echo json_encode(['success' => false, 'message' => 'Cannot delete doctor accounts here. Use "Manage Doctors" instead.']);
            return;
        }
        
        // Delete user - Convert to DOMDocument for proper node deletion
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        $xpath = new DOMXPath($dom);
        $userNodes = $xpath->query("//user[@id='$userId']");
        
        if ($userNodes->length > 0) {
            $userNode = $userNodes->item(0);
            $userNode->parentNode->removeChild($userNode);
            $userFound = true;
        }
        
        if (!$userFound) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        // Save the updated XML (DOM is already prepared above)
        if ($dom->save($usersFile)) {
            echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        } else {
            copy($backupFile, $usersFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $usersFile);
        throw $e;
    }
}

function toggleVerified($usersFile) {
    $userId = $_POST['user_id'] ?? '';
    
    if (empty($userId)) {
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        return;
    }
    
    // Create backup
    $backupFile = $usersFile . '.backup.' . date('Y-m-d_His');
    copy($usersFile, $backupFile);
    
    try {
        $xml = simplexml_load_file($usersFile);
        $userFound = false;
        
        foreach ($xml->user as $user) {
            if ((string)$user['id'] === $userId) {
                $currentStatus = (string)$user->verified;
                $newStatus = ($currentStatus === 'yes') ? 'no' : 'yes';
                $user->verified = $newStatus;
                $userFound = true;
                break;
            }
        }
        
        if (!$userFound) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        // Save
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($usersFile)) {
            echo json_encode(['success' => true, 'message' => 'Verification status updated']);
        } else {
            copy($backupFile, $usersFile);
            echo json_encode(['success' => false, 'message' => 'Failed to save changes']);
        }
        
    } catch (Exception $e) {
        copy($backupFile, $usersFile);
        throw $e;
    }
}

function resetPassword($usersFile) {
    $userId = $_POST['user_id'] ?? '';
    $newPassword = trim($_POST['new_password'] ?? '');
    
    if (empty($userId) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'User ID and new password are required']);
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
        $xml = simplexml_load_file($usersFile);
        $userFound = false;
        
        foreach ($xml->user as $user) {
            if ((string)$user['id'] === $userId) {
                $user->password = password_hash($newPassword, PASSWORD_DEFAULT);
                $userFound = true;
                break;
            }
        }
        
        if (!$userFound) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        // Save
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        
        if ($dom->save($usersFile)) {
            echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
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
