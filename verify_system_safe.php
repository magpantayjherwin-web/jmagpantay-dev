<?php
/**
 * System Safety Verification Script
 * Checks all components before applying the fix
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Verification</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
        }
        h1 {
            color: #667eea;
            margin-bottom: 30px;
            font-size: 28px;
        }
        .check-item {
            background: #f8f9fa;
            padding: 15px 20px;
            margin: 10px 0;
            border-radius: 10px;
            border-left: 4px solid #ccc;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .check-item.pass {
            background: #d4edda;
            border-left-color: #28a745;
        }
        .check-item.fail {
            background: #f8d7da;
            border-left-color: #dc3545;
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
            margin-top: 30px;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .summary.safe {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }
        .summary.unsafe {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 15px 30px;
            border-radius: 10px;
            text-decoration: none;
            margin: 10px 5px;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        .section {
            margin: 30px 0;
        }
        .section h2 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 20px;
        }
        .detail {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 System Safety Verification</h1>
        
        <?php
        $allChecks = [];
        
        // Check 1: Database file exists
        echo '<div class="section">';
        echo '<h2>Database Checks</h2>';
        
        $usersFile = 'database/users.xml';
        if (file_exists($usersFile)) {
            echo '<div class="check-item pass">';
            echo '<span>✓ users.xml file exists</span>';
            echo '<span class="status pass">PASS</span>';
            echo '</div>';
            $allChecks[] = true;
        } else {
            echo '<div class="check-item fail">';
            echo '<span>✗ users.xml file NOT found</span>';
            echo '<span class="status fail">FAIL</span>';
            echo '</div>';
            $allChecks[] = false;
        }
        
        // Check 2: XML is valid
        if (file_exists($usersFile)) {
            $xml = @simplexml_load_file($usersFile);
            if ($xml !== false) {
                echo '<div class="check-item pass">';
                echo '<span>✓ XML structure is valid</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
                $allChecks[] = true;
                
                // Check 3: Count users
                $userCount = count($xml->user);
                echo '<div class="check-item pass">';
                echo '<span>✓ Found ' . $userCount . ' user accounts</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
                $allChecks[] = true;
                
                // Check 4: Admin exists
                $adminExists = false;
                $adminVerified = false;
                foreach ($xml->user as $user) {
                    if ((string)$user->email === 'admin@test.com' && (string)$user->role === 'admin') {
                        $adminExists = true;
                        $adminVerified = ((string)$user->verified === 'yes');
                        break;
                    }
                }
                
                if ($adminExists) {
                    echo '<div class="check-item pass">';
                    echo '<span>✓ Admin account exists (admin@test.com)</span>';
                    echo '<span class="status pass">PASS</span>';
                    echo '</div>';
                    $allChecks[] = true;
                } else {
                    echo '<div class="check-item fail">';
                    echo '<span>✗ Admin account NOT found</span>';
                    echo '<span class="status fail">FAIL</span>';
                    echo '</div>';
                    $allChecks[] = false;
                }
                
                // Check 5: Admin verified
                if ($adminVerified) {
                    echo '<div class="check-item pass">';
                    echo '<span>✓ Admin account is verified</span>';
                    echo '<span class="status pass">PASS</span>';
                    echo '</div>';
                    $allChecks[] = true;
                } else {
                    echo '<div class="check-item fail">';
                    echo '<span>✗ Admin account not verified</span>';
                    echo '<span class="status fail">FAIL</span>';
                    echo '</div>';
                    $allChecks[] = false;
                }
                
            } else {
                echo '<div class="check-item fail">';
                echo '<span>✗ XML structure is corrupted</span>';
                echo '<span class="status fail">FAIL</span>';
                echo '</div>';
                $allChecks[] = false;
            }
        }
        
        echo '</div>';
        
        // Check 6: PHP Files
        echo '<div class="section">';
        echo '<h2>PHP Component Checks</h2>';
        
        $phpFiles = [
            'php/login.php' => 'Login system',
            'php/checkSession.php' => 'Session handler',
            'admin/dashboard.php' => 'Admin dashboard',
            'index.php' => 'Main page'
        ];
        
        foreach ($phpFiles as $file => $desc) {
            if (file_exists($file)) {
                echo '<div class="check-item pass">';
                echo '<span>✓ ' . $desc . '</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
                $allChecks[] = true;
            } else {
                echo '<div class="check-item fail">';
                echo '<span>✗ ' . $desc . ' missing</span>';
                echo '<span class="status fail">FAIL</span>';
                echo '</div>';
                $allChecks[] = false;
            }
        }
        
        echo '</div>';
        
        // Check 7: File permissions
        echo '<div class="section">';
        echo '<h2>File Permission Checks</h2>';
        
        if (file_exists($usersFile)) {
            if (is_writable($usersFile)) {
                echo '<div class="check-item pass">';
                echo '<span>✓ users.xml is writable</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
                $allChecks[] = true;
            } else {
                echo '<div class="check-item fail">';
                echo '<span>✗ users.xml is NOT writable</span>';
                echo '<span class="status fail">FAIL</span>';
                echo '</div>';
                $allChecks[] = false;
            }
            
            if (is_writable('database')) {
                echo '<div class="check-item pass">';
                echo '<span>✓ database folder is writable (for backup)</span>';
                echo '<span class="status pass">PASS</span>';
                echo '</div>';
                $allChecks[] = true;
            } else {
                echo '<div class="check-item fail">';
                echo '<span>✗ database folder is NOT writable</span>';
                echo '<span class="status fail">FAIL</span>';
                echo '</div>';
                $allChecks[] = false;
            }
        }
        
        echo '</div>';
        
        // Final Summary
        $passCount = array_sum($allChecks);
        $totalCount = count($allChecks);
        $allPass = ($passCount === $totalCount);
        
        echo '<div class="summary ' . ($allPass ? 'safe' : 'unsafe') . '">';
        if ($allPass) {
            echo '<h2>✅ ALL CHECKS PASSED (' . $passCount . '/' . $totalCount . ')</h2>';
            echo '<p style="margin: 15px 0;">System is safe to proceed with admin password fix.</p>';
            echo '<a href="fix_admin_web.php" class="btn">🔧 Proceed to Fix Admin Password</a>';
        } else {
            echo '<h2>⚠️ SOME CHECKS FAILED (' . $passCount . '/' . $totalCount . ' passed)</h2>';
            echo '<p style="margin: 15px 0;">Please resolve the issues above before proceeding.</p>';
        }
        echo '<a href="index.php" class="btn" style="background: #6c757d;">← Back to Home</a>';
        echo '</div>';
        ?>
        
    </div>
</body>
</html>
