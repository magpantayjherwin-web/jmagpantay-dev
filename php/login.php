<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'patient';

// Load users XML
$usersFile = '../database/users.xml';
if (!file_exists($usersFile)) {
    echo json_encode(['success' => false, 'message' => 'Database not found']);
    exit;
}

$xml = simplexml_load_file($usersFile);
$userFound = false;

foreach ($xml->user as $user) {
    if ((string)$user->email === $email && (string)$user->role === $role) {
        $userFound = true;
        
        // Check if email is verified
        if ((string)$user->verified !== 'yes') {
            echo json_encode(['success' => false, 'message' => 'Please verify your email first']);
            exit;
        }
        
        // Verify password
        if (password_verify($password, (string)$user->password)) {
            // Set session
            $_SESSION['user_id'] = (string)$user['id'];
            $_SESSION['user_name'] = (string)$user->name;
            $_SESSION['user_email'] = (string)$user->email;
            $_SESSION['user_role'] = (string)$user->role;
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful!',
                'role' => (string)$user->role
            ]);
            exit;
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid password']);
            exit;
        }
    }
}

if (!$userFound) {
    echo json_encode(['success' => false, 'message' => 'User not found or role mismatch']);
}
?>
