<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Password Fix</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #667eea;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .result {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }
        .info {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            color: #0c5460;
        }
        .credentials {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .credentials h3 {
            color: #856404;
            margin-bottom: 15px;
        }
        .cred-item {
            display: flex;
            margin: 10px 0;
            font-size: 16px;
        }
        .cred-label {
            font-weight: bold;
            width: 100px;
            color: #856404;
        }
        .cred-value {
            color: #333;
            font-family: 'Courier New', monospace;
        }
        .btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        ul {
            list-style: none;
            padding-left: 0;
        }
        ul li {
            padding: 8px 0;
            padding-left: 25px;
            position: relative;
        }
        ul li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Admin Password Fix Tool</h1>
        <p class="subtitle">Safe password reset for admin account</p>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_password'])) {
    
    echo '<div class="result">';
    
    // Step 1: Backup
    $usersFile = 'database/users.xml';
    $backupFile = 'database/users.xml.backup.' . date('Y-m-d_His');
    
    if (!file_exists($usersFile)) {
        echo '<div class="error"><strong>❌ ERROR:</strong> users.xml not found!</div>';
        echo '</div>';
        exit;
    }
    
    copy($usersFile, $backupFile);
    echo '<ul><li>Backup created: ' . basename($backupFile) . '</li>';
    
    // Step 2: Load XML
    $xml = simplexml_load_file($usersFile);
    if (!$xml) {
        echo '<li class="error">Failed to load XML!</li></ul></div>';
        exit;
    }
    echo '<li>XML loaded successfully</li>';
    
    // Step 3: Generate new hash
    $newPassword = 'admin123';
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    echo '<li>New hash generated for "admin123"</li>';
    
    // Step 4: Update admin user
    $updated = false;
    foreach ($xml->user as $user) {
        if ((string)$user->email === 'admin@test.com' && (string)$user->role === 'admin') {
            $user->password = $newHash;
            $updated = true;
            echo '<li>Admin user found and updated</li>';
            break;
        }
    }
    
    if (!$updated) {
        echo '<li class="error">Admin user not found!</li></ul></div>';
        exit;
    }
    
    // Step 5: Verify password
    if (!password_verify('admin123', $newHash)) {
        echo '<li class="error">Password verification failed!</li></ul></div>';
        exit;
    }
    echo '<li>Password verification test PASSED</li>';
    
    // Step 6: Save XML
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    
    if ($dom->save($usersFile)) {
        echo '<li>Changes saved successfully</li></ul>';
        
        echo '<div class="success" style="margin-top: 20px;">';
        echo '<h3>✅ SUCCESS!</h3>';
        echo '<p>Admin password has been reset successfully!</p>';
        echo '</div>';
        
        echo '<div class="credentials">';
        echo '<h3>🔐 Login Credentials</h3>';
        echo '<div class="cred-item"><span class="cred-label">Email:</span><span class="cred-value">admin@test.com</span></div>';
        echo '<div class="cred-item"><span class="cred-label">Password:</span><span class="cred-value">admin123</span></div>';
        echo '<div class="cred-item"><span class="cred-label">Role:</span><span class="cred-value">Admin</span></div>';
        echo '</div>';
        
        echo '<div class="info">';
        echo '<strong>ℹ️ Note:</strong> All other accounts (doctors and patients) remain unchanged with password "password"';
        echo '</div>';
        
        echo '<div style="text-align: center; margin-top: 30px;">';
        echo '<a href="index.php" class="btn">Go to Login Page</a>';
        echo '<button onclick="deleteThisFile()" class="btn btn-danger">Delete This Tool</button>';
        echo '</div>';
        
    } else {
        copy($backupFile, $usersFile);
        echo '<li class="error">Failed to save. Backup restored.</li></ul>';
    }
    
    echo '</div>';
    
} else {
    // Show initial form
    ?>
    <div class="warning">
        <strong>⚠️ Important:</strong> This will reset the admin password to "admin123". A backup will be created automatically.
    </div>
    
    <div class="info">
        <h3>This tool will:</h3>
        <ul>
            <li>Create a backup of users.xml</li>
            <li>Update admin password to "admin123"</li>
            <li>Keep all other accounts unchanged</li>
            <li>Verify the password works before saving</li>
        </ul>
    </div>
    
    <form method="POST" style="text-align: center; margin-top: 30px;">
        <button type="submit" name="fix_password" class="btn">🔧 Fix Admin Password Now</button>
    </form>
    
    <script>
        function deleteThisFile() {
            if (confirm('Are you sure you want to delete this fix tool? This action cannot be undone.')) {
                fetch('fix_admin_web.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'delete_self=1'
                }).then(() => {
                    alert('Tool deleted successfully!');
                    window.location.href = 'index.php';
                });
            }
        }
    </script>
    <?php
}

// Self-delete functionality
if (isset($_POST['delete_self'])) {
    @unlink(__FILE__);
    exit('deleted');
}
?>
    </div>
</body>
</html>
