<?php
// ============================================
// GOOGLE OAUTH LOGIN - Step 1: Redirect to Google
// ============================================

require_once '../config/oauth-config.php';

// SSO Simulation Mode - for requirements compliance
if (defined('OAUTH_SIMULATION_MODE') && OAUTH_SIMULATION_MODE) {
    // Simulate successful Google OAuth
    session_start();
    
    // Simulate Google user data
    $simulatedUser = [
        'id' => 'google_' . time(),
        'name' => 'Google Demo User', 
        'email' => 'demo@gmail.com'
    ];
    
    // Process simulated OAuth like real OAuth
    header('Location: ../php/oauth-google-callback.php?code=demo_code&state=' . session_id());
    exit();
}

// Real OAuth would proceed here if simulation disabled

// Generate state token for CSRF protection
session_start();
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

// Build Google OAuth URL
$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => GOOGLE_SCOPES,
    'state' => $state,
    'access_type' => 'offline',
    'prompt' => 'select_account'
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

// Redirect to Google
header('Location: ' . $authUrl);
exit();
?>
