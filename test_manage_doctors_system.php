<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Manage Doctors System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
        }
        h1 {
            color: #667eea;
            margin-bottom: 30px;
            text-align: center;
        }
        .check-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .check-section h2 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 20px;
        }
        .check-item {
            padding: 10px 15px;
            margin: 8px 0;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .check-item.pass {
            background: #d4edda;
            border-left: 4px solid #28a745;
        }
        .check-item.fail {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
        }
        .status {
            font-weight: bold;
            padding: 5px 15px;
            border-radius: 5px;
        }
        .status.pass {
            background: #28a745;
            color: white;
        }
        .status.fail {
            background: #dc3545;
            color: white;
        }
        .summary {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            text-align: center;
        }
        .summary.fail {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            margin: 10px 5px;
            font-weight: bold;
        }
        .btn:hover {
            background: #5568d3;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 14px;
            margin-top: 10px;
        }
        .feature-list {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .feature-list h3 {
            color: #0c5460;
            margin-bottom: 10px;
        }
        .feature-list ul {
            color: #0c5460;
            line-height: 2;
            padding-left: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Manage Doctors System - Test Report</h1>
        
        <?php
        $allPassed = true;
        $checks = [];
        
        // Check 1: API file exists
        echo '<div class="check-section">';
        echo '<h2>📁 File Structure Checks</h2>';
        
        $apiFile = 'admin/manageDoctorsAPI.php';
        if (file_exists($apiFile)) {
            echo '<div class="check-item pass">';
            echo '<span>✓ manageDoctorsAPI.php exists</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ manageDoctorsAPI.php NOT found</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        $manageFile = 'admin/manageDoctors.php';
        if (file_exists($manageFile)) {
            echo '<div class="check-item pass">';
            echo '<span>✓ manageDoctors.php exists</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ manageDoctors.php NOT found</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        echo '</div>';
        
        // Check 2: Database files
        echo '<div class="check-section">';
        echo '<h2>🗄️ Database Checks</h2>';
        
        $doctorsFile = 'database/doctors.xml';
        if (file_exists($doctorsFile)) {
            echo '<div class="check-item pass">';
            echo '<span>✓ doctors.xml exists</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
            
            // Check if writable
            if (is_writable($doctorsFile)) {
                echo '<div class="check-item pass">';
                echo '<span>✓ doctors.xml is writable</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
            } else {
                echo '<div class="check-item fail">';
                echo '<span>✗ doctors.xml is NOT writable</span>';
                echo '<span class="status fail">FAIL</span>';
                echo '</div>';
                $allPassed = false;
            }
            
            // Validate XML
            $xml = @simplexml_load_file($doctorsFile);
            if ($xml !== false) {
                echo '<div class="check-item pass">';
                echo '<span>✓ doctors.xml is valid XML</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
                
                $doctorCount = count($xml->doctor);
                echo '<div class="check-item pass">';
                echo '<span>✓ Current doctors in database: ' . $doctorCount . '</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
            } else {
                echo '<div class="check-item fail">';
                echo '<span>✗ doctors.xml has invalid XML structure</span>';
                echo '<span class="status fail">FAIL</span>';
                echo '</div>';
                $allPassed = false;
            }
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ doctors.xml NOT found</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        $usersFile = 'database/users.xml';
        if (file_exists($usersFile)) {
            echo '<div class="check-item pass">';
            echo '<span>✓ users.xml exists</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
            
            if (is_writable($usersFile)) {
                echo '<div class="check-item pass">';
                echo '<span>✓ users.xml is writable</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
            } else {
                echo '<div class="check-item fail">';
                echo '<span>✗ users.xml is NOT writable</span>';
                echo '<span class="status fail">FAIL</span>';
                echo '</div>';
                $allPassed = false;
            }
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ users.xml NOT found</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        // Check backup directory writability
        if (is_writable('database')) {
            echo '<div class="check-item pass">';
            echo '<span>✓ database folder is writable (for backups)</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ database folder is NOT writable</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        echo '</div>';
        
        // Check 3: PHP Functions
        echo '<div class="check-section">';
        echo '<h2>🔧 PHP Functions Check</h2>';
        
        if (function_exists('password_hash')) {
            echo '<div class="check-item pass">';
            echo '<span>✓ password_hash() available</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ password_hash() NOT available</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        if (class_exists('DOMDocument')) {
            echo '<div class="check-item pass">';
            echo '<span>✓ DOMDocument class available</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ DOMDocument class NOT available</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        if (function_exists('simplexml_load_file')) {
            echo '<div class="check-item pass">';
            echo '<span>✓ simplexml functions available</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ simplexml functions NOT available</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allPassed = false;
        }
        
        echo '</div>';
        
        // Features
        echo '<div class="feature-list">';
        echo '<h3>✨ New Features Added:</h3>';
        echo '<ul>';
        echo '<li><strong>Add Doctor:</strong> Create new doctor with email & password, automatically creates user account</li>';
        echo '<li><strong>Edit Doctor:</strong> Update name, specialization, and room number</li>';
        echo '<li><strong>Delete Doctor:</strong> Remove doctor and associated user account</li>';
        echo '<li><strong>Toggle Status:</strong> Switch between available/unavailable</li>';
        echo '<li><strong>Auto Backup:</strong> Automatic backup before every change</li>';
        echo '<li><strong>Rollback Safety:</strong> Auto-restore on error</li>';
        echo '<li><strong>Modern UI:</strong> Modal dialogs, animations, responsive design</li>';
        echo '<li><strong>Real-time Updates:</strong> AJAX calls without page reload</li>';
        echo '<li><strong>Input Validation:</strong> Email format, required fields, duplicate check</li>';
        echo '</ul>';
        echo '</div>';
        
        // Summary
        if ($allPassed) {
            echo '<div class="summary">';
            echo '<h2>✅ ALL SYSTEMS GO!</h2>';
            echo '<p style="margin: 15px 0;">The Manage Doctors system is ready to use. All checks passed!</p>';
            echo '<a href="admin/manageDoctors.php" class="btn">🚀 Open Manage Doctors</a>';
            echo '<a href="admin/dashboard.php" class="btn" style="background: #6c757d;">📊 Admin Dashboard</a>';
            echo '</div>';
        } else {
            echo '<div class="summary fail">';
            echo '<h2>⚠️ SOME CHECKS FAILED</h2>';
            echo '<p style="margin: 15px 0;">Please fix the issues above before using the system.</p>';
            echo '</div>';
        }
        ?>
        
        <div style="margin-top: 30px; padding: 20px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 8px;">
            <h3 style="color: #856404; margin-bottom: 10px;">📝 Usage Instructions:</h3>
            <ol style="color: #856404; line-height: 2; padding-left: 20px;">
                <li>Login as admin (admin@test.com / admin123)</li>
                <li>Go to Admin Dashboard → Manage Doctors</li>
                <li>Click "Add New Doctor" to create a new doctor</li>
                <li>Use Edit button to modify doctor details</li>
                <li>Use Toggle button to change availability status</li>
                <li>Use Delete button to remove a doctor (with confirmation)</li>
            </ol>
        </div>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="index.php" class="btn" style="background: #6c757d;">← Back to Home</a>
        </div>
    </div>
</body>
</html>
