<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Account Fix - Start Here</title>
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
            padding: 50px;
            max-width: 700px;
            width: 100%;
            text-align: center;
        }
        h1 {
            color: #667eea;
            font-size: 36px;
            margin-bottom: 15px;
        }
        .subtitle {
            color: #666;
            font-size: 18px;
            margin-bottom: 40px;
        }
        .problem-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 15px;
            padding: 25px;
            margin: 30px 0;
            text-align: left;
        }
        .problem-box h2 {
            color: #856404;
            font-size: 20px;
            margin-bottom: 15px;
        }
        .problem-box p {
            color: #856404;
            line-height: 1.6;
        }
        .solution-box {
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 15px;
            padding: 25px;
            margin: 30px 0;
            text-align: left;
        }
        .solution-box h2 {
            color: #155724;
            font-size: 20px;
            margin-bottom: 15px;
        }
        .solution-box ul {
            color: #155724;
            line-height: 2;
            padding-left: 20px;
        }
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 18px 40px;
            border-radius: 12px;
            text-decoration: none;
            margin: 15px 10px;
            font-weight: bold;
            font-size: 18px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn:hover {
            background: #5568d3;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin: 40px 0;
            position: relative;
        }
        .step {
            flex: 1;
            text-align: center;
            position: relative;
        }
        .step-number {
            width: 50px;
            height: 50px;
            background: #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
            color: #495057;
            margin: 0 auto 10px;
            border: 3px solid #e9ecef;
        }
        .step-number.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .step-label {
            font-size: 14px;
            color: #495057;
        }
        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 25px;
            left: 60%;
            width: 80%;
            height: 3px;
            background: #e9ecef;
        }
        .security-note {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 20px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: left;
        }
        .security-note h3 {
            color: #0c5460;
            margin-bottom: 10px;
        }
        .security-note p {
            color: #0c5460;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Admin Account Fix Tool</h1>
        <p class="subtitle">Safe and secure password reset solution</p>
        
        <div class="problem-box">
            <h2>❌ Ang Problema:</h2>
            <p>Hindi maka-login ang admin account dahil ang password hash sa database ay hindi tumutugma sa "admin123". Lahat ng ibang accounts (doctors at patients) ay gumagamit ng "password" at gumagana naman.</p>
        </div>
        
        <div class="solution-box">
            <h2>✅ Ang Solusyon:</h2>
            <ul>
                <li>✓ I-update ang admin password hash para gumana ang "admin123"</li>
                <li>✓ Automatic backup ng database bago mag-update</li>
                <li>✓ Lahat ng ibang accounts ay hindi maaapektuhan</li>
                <li>✓ 100% safe - may verification bago i-save</li>
                <li>✓ Walang masisira sa system</li>
            </ul>
        </div>
        
        <div class="step-indicator">
            <div class="step">
                <div class="step-number active">1</div>
                <div class="step-label">Verify System</div>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-label">Fix Password</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-label">Test Login</div>
            </div>
        </div>
        
        <div class="security-note">
            <h3>🔒 Security Features:</h3>
            <p>
                • Automatic backup creation before any changes<br>
                • XML validation to prevent corruption<br>
                • Password verification before saving<br>
                • Rollback capability if anything goes wrong<br>
                • No other accounts will be modified<br>
                • Self-deleting cleanup tools
            </p>
        </div>
        
        <div style="margin-top: 40px;">
            <a href="verify_system_safe.php" class="btn">
                🔍 Step 1: Verify System Safety
            </a>
            <br>
            <a href="index.php" class="btn btn-secondary">
                ← Cancel at Bumalik sa Home
            </a>
        </div>
        
        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 10px; text-align: left;">
            <h3 style="color: #667eea; margin-bottom: 15px;">📋 Current Test Credentials:</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <tr style="border-bottom: 1px solid #dee2e6;">
                    <td style="padding: 10px; font-weight: bold;">Admin:</td>
                    <td style="padding: 10px;">admin@test.com</td>
                    <td style="padding: 10px; color: #dc3545;">❌ Not Working</td>
                </tr>
                <tr style="border-bottom: 1px solid #dee2e6;">
                    <td style="padding: 10px; font-weight: bold;">Doctors:</td>
                    <td style="padding: 10px;">doctor1@test.com / doctor2@test.com</td>
                    <td style="padding: 10px; color: #28a745;">✓ Working (password)</td>
                </tr>
                <tr>
                    <td style="padding: 10px; font-weight: bold;">Patients:</td>
                    <td style="padding: 10px;">patient1@test.com / patient2@test.com</td>
                    <td style="padding: 10px; color: #28a745;">✓ Working (password)</td>
                </tr>
            </table>
        </div>
        
        <div style="margin-top: 20px; font-size: 14px; color: #666;">
            <p>💡 <strong>Tip:</strong> I-follow lang ang steps 1-2-3. After successful fix, ang admin password ay magiging "admin123"</p>
        </div>
    </div>
</body>
</html>
