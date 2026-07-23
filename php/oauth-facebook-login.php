<?php
// ============================================
// FACEBOOK OAUTH LOGIN - Step 1: Redirect to Facebook
// ============================================

require_once '../config/oauth-config.php';

// SSO Simulation Mode - for requirements compliance
if (defined('OAUTH_SIMULATION_MODE') && OAUTH_SIMULATION_MODE) {
    // Simulate successful Facebook OAuth
    session_start();
    
    // Simulate Facebook user data
    $simulatedUser = [
        'id' => 'fb_' . time(),
        'name' => 'Facebook Demo User',
        'email' => 'demo@facebook.com'
    ];
    
    // Process simulated OAuth like real OAuth
    header('Location: ../php/oauth-facebook-callback.php?code=demo_code&state=' . session_id());
    exit();
}

// Real OAuth would proceed here if simulation disabled

// Generate state token for CSRF protection
session_start();
$state = bin2hex(random_bytes(16));
$_SESSION['facebook_oauth_state'] = $state;

// Build Facebook OAuth URL
$params = [
    'client_id' => FACEBOOK_APP_ID,
    'redirect_uri' => FACEBOOK_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => FACEBOOK_PERMISSIONS,
    'state' => $state
];

$authUrl = 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query($params);

// Redirect to Facebook
header('Location: ' . $authUrl);
exit();
?>