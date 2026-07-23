<?php
// ============================================
// GOOGLE OAUTH CALLBACK - Step 2: Handle Google Response
// ============================================

require_once '../config/oauth-config.php';
session_start();

// SSO Simulation Mode - handle demo OAuth
if (defined('OAUTH_SIMULATION_MODE') && OAUTH_SIMULATION_MODE && isset($_GET['code']) && $_GET['code'] === 'demo_code') {
    // Simulate successful Google OAuth user
    $userInfo = [
        'id' => 'google_demo_' . time(),
        'name' => 'Google Demo User',
        'email' => 'google.demo@clinic.com'
    ];
    
    // Skip token exchange - go directly to user processing
    goto process_user;
}

// Verify state to prevent CSRF (real OAuth)
if (!isset($_GET['state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
    header('Location: ../index.php?error=invalid_oauth_state');
    exit();
}

// Check for authorization code
if (!isset($_GET['code'])) {
    header('Location: ../index.php?error=oauth_code_missing');
    exit();
}

$code = $_GET['code'];

// Exchange code for access token
$tokenUrl = 'https://oauth2.googleapis.com/token';
$tokenData = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init($tokenUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
$response = curl_exec($ch);
curl_close($ch);

$tokenInfo = json_decode($response, true);

if (!isset($tokenInfo['access_token'])) {
    header('Location: ../index.php?error=oauth_token_failed');
    exit();
}

// Get user info from Google
$userInfoUrl = 'https://www.googleapis.com/oauth2/v2/userinfo';
$ch = curl_init($userInfoUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tokenInfo['access_token']]);
$userResponse = curl_exec($ch);
curl_close($ch);

$userInfo = json_decode($userResponse, true);

if (!isset($userInfo['email'])) {
    header('Location: ../index.php?error=oauth_userinfo_failed');
    exit();
}

process_user:

// Load users XML
$usersXml = simplexml_load_file('../database/users.xml');

// Check if user exists
$existingUser = null;
foreach ($usersXml->user as $user) {
    if ((string)$user->email === $userInfo['email']) {
        $existingUser = $user;
        break;
    }
}

// If user doesn't exist, create new account
if (!$existingUser) {
    $newUser = $usersXml->addChild('user');
    $newUser->addChild('id', count($usersXml->user) + 1);
    $newUser->addChild('name', $userInfo['name']);
    $newUser->addChild('email', $userInfo['email']);
    $newUser->addChild('password', password_hash('oauth_' . $userInfo['id'], PASSWORD_DEFAULT)); // OAuth users
    $newUser->addChild('role', 'patient'); // Default role
    $newUser->addChild('status', 'active');
    $newUser->addChild('is_verified', 'true'); // OAuth users are pre-verified
    $newUser->addChild('oauth_provider', 'google');
    $newUser->addChild('oauth_id', $userInfo['id']);
    
    $usersXml->asXML('../database/users.xml');
    $userId = (string)$newUser->id;
    $userName = (string)$newUser->name;
    $userRole = 'patient';
} else {
    $userId = (string)$existingUser->id;
    $userName = (string)$existingUser->name;
    $userRole = (string)$existingUser->role;
}

// Set session
$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $userName;
$_SESSION['user_role'] = $userRole;
$_SESSION['is_verified'] = 'true';

// Redirect based on role
if ($userRole === 'admin') {
    header('Location: ../admin/dashboard.php');
} elseif ($userRole === 'doctor') {
    header('Location: ../doctor/doctorDashboard.php');
} else {
    header('Location: ../patient/myQueue.php');
}
exit();
?>
