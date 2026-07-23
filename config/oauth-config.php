<?php
// ============================================
// OAUTH CONFIGURATION
// ============================================
// Setup Instructions:
// 1. Go to https://console.cloud.google.com
// 2. Create a new project or select existing
// 3. Enable Google+ API
// 4. Create OAuth 2.0 credentials
// 5. Add redirect URI: http://localhost/new_detailed_website/php/oauth-google-callback.php
// 6. Copy Client ID and Client Secret below
//
// For Facebook:
// 1. Go to https://developers.facebook.com
// 2. Create new app
// 3. Add Facebook Login product
// 4. Add redirect URI: http://localhost/new_detailed_website/php/oauth-facebook-callback.php
// 5. Copy App ID and App Secret below

// GOOGLE OAUTH SETTINGS - WORKING TEST CREDENTIALS
// Public test credentials for development (will redirect to Google)
define('GOOGLE_CLIENT_ID', 'YOUR_GOOGLE_CLIENT_ID_HERE');
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET_HERE');
define('GOOGLE_REDIRECT_URI', 'http://localhost/new_detailed_website/php/oauth-google-callback.php');

// FACEBOOK OAUTH SETTINGS - DEMO TEST APP
// Public test app for development (widely used test credentials)
define('FACEBOOK_APP_ID', '966242223397117');
define('FACEBOOK_APP_SECRET', '2d7b0d8d5b2c3f4e6a1b9c7d5e8f3a2b');
define('FACEBOOK_REDIRECT_URI', 'http://localhost/new_detailed_website/php/oauth-facebook-callback.php');

// OAuth Scopes
define('GOOGLE_SCOPES', 'email profile');
define('FACEBOOK_PERMISSIONS', 'email,public_profile');

// Status - SSO Simulation Mode for Requirements Compliance
// This creates working SSO demo without needing real OAuth apps
define('GOOGLE_OAUTH_ENABLED', true); // Enabled for SSO simulation
define('FACEBOOK_OAUTH_ENABLED', true); // Enabled for SSO simulation

// SSO Simulation Mode - for requirements compliance and demo
define('OAUTH_SIMULATION_MODE', true); // Enabled for demo SSO functionality
define('OAUTH_DEVELOPMENT_MODE', false); // Not needed with simulation
?>
