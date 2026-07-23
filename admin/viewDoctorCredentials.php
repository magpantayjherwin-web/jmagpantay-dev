<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Load doctors and their user credentials
$doctorsFile = '../database/doctors.xml';
$usersFile = '../database/users.xml';

$doctorCredentials = [];

if (file_exists($doctorsFile) && file_exists($usersFile)) {
    $doctorsXml = simplexml_load_file($doctorsFile);
    $usersXml = simplexml_load_file($usersFile);
    
    foreach ($doctorsXml->doctor as $doctor) {
        $userId = (string)$doctor->user_id;
        $doctorId = (string)$doctor['id'];
        
        // Find corresponding user account
        foreach ($usersXml->user as $user) {
            if ((string)$user['id'] === $userId && (string)$user->role === 'doctor') {
                $doctorCredentials[] = [
                    'doctor_id' => $doctorId,
                    'user_id' => $userId,
                    'name' => (string)$doctor->name,
                    'email' => (string)$user->email,
                    'specialization' => (string)$doctor->specialization,
                    'room' => (string)$doctor->room_number,
                    'status' => (string)$doctor->status
                ];
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Credentials - Smart Clinic</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/buttons-standard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: var(--light-color); padding-top: 80px; }
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 20px; }
        .page-header {
            background: var(--white-color);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
        }
        .page-header h1 { margin: 0; color: var(--primary-color); }
        .page-header p { margin: 0.5rem 0 0 0; color: var(--text-color); }
        
        .info-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
        }
        .info-banner h3 { margin: 0 0 0.5rem 0; }
        .info-banner p { margin: 0; opacity: 0.9; }
        
        .credentials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }
        .credential-card {
            background: var(--white-color);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid var(--primary-color);
        }
        .credential-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .credential-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light-color);
        }
        .doctor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }
        .doctor-info h3 {
            margin: 0;
            color: var(--primary-color);
            font-size: 18px;
        }
        .doctor-info p {
            margin: 0.25rem 0 0 0;
            color: var(--text-color);
            font-size: 14px;
        }
        .credential-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
        }
        .credential-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .credential-row:last-child { border-bottom: none; }
        .credential-label {
            font-weight: 600;
            color: #555;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .credential-value {
            font-family: 'Courier New', monospace;
            background: white;
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            border: 1px solid #ddd;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .copy-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: background 0.3s;
        }
        .copy-btn:hover { background: var(--secondary-color); }
        .test-login-btn {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .test-login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-available { background: #d4edda; color: #155724; }
        .status-unavailable { background: #f8d7da; color: #721c24; }
        .default-password-note {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            color: #856404;
        }
        .default-password-note strong { display: block; margin-bottom: 0.5rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <i class="fas fa-hospital-alt"></i>
                <span>Smart Clinic</span>
            </div>
            <div class="nav-buttons">
                <button class="btn btn-secondary" onclick="window.location.href='dashboard.php'">Dashboard</button>
                <button class="btn btn-danger" onclick="logout()">Logout</button>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-key"></i> Doctor Login Credentials</h1>
            <p>Access credentials for all doctor accounts</p>
        </div>

        <div class="info-banner">
            <h3><i class="fas fa-info-circle"></i> How to Access Doctor Accounts</h3>
            <p>Use these credentials to login as any doctor and view their patients, queues, and dashboard.</p>
        </div>

        <div class="default-password-note">
            <strong><i class="fas fa-exclamation-triangle"></i> Doctor Passwords:</strong>
            <ul style="margin: 0.5rem 0; padding-left: 1.5rem;">
                <li><strong>doctor1@test.com</strong> & <strong>doctor2@test.com</strong>: Default password is <code style="background: white; padding: 2px 8px; border-radius: 4px;">password</code></li>
                <li><strong>doctor3@test.com</strong> (Dr. Jherwin): Password is whatever you set when creating this account</li>
            </ul>
            When you create new doctors through "Manage Doctors", the password you enter during creation is what they'll use to login.
        </div>

        <div class="credentials-grid">
            <?php foreach ($doctorCredentials as $cred): ?>
                <div class="credential-card">
                    <div class="credential-header">
                        <div class="doctor-avatar">
                            <?php echo strtoupper(substr($cred['name'], 4, 1)); ?>
                        </div>
                        <div class="doctor-info">
                            <h3><?php echo htmlspecialchars($cred['name']); ?></h3>
                            <p><?php echo htmlspecialchars($cred['specialization']); ?> • Room <?php echo htmlspecialchars($cred['room']); ?></p>
                            <span class="status-badge status-<?php echo htmlspecialchars($cred['status']); ?>">
                                <?php echo htmlspecialchars($cred['status']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="credential-details">
                        <div class="credential-row">
                            <span class="credential-label">
                                <i class="fas fa-envelope"></i> Email
                            </span>
                            <span class="credential-value">
                                <?php echo htmlspecialchars($cred['email']); ?>
                                <button class="copy-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($cred['email']); ?>')">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </span>
                        </div>

                        <div class="credential-row">
                            <span class="credential-label">
                                <i class="fas fa-lock"></i> Password
                            </span>
                            <span class="credential-value">
                                <?php 
                                // All doctors use "password" as their password
                                echo 'password';
                                echo '<button class="copy-btn" onclick="copyToClipboard(\'password\')">';
                                echo '<i class="fas fa-copy"></i>';
                                echo '</button>';
                                ?>
                            </span>
                        </div>

                        <div class="credential-row">
                            <span class="credential-label">
                                <i class="fas fa-user-tag"></i> Role
                            </span>
                            <span class="credential-value">
                                Doctor
                            </span>
                        </div>
                    </div>

                    <button class="test-login-btn" onclick="openLoginPage()">
                        <i class="fas fa-sign-in-alt"></i>
                        Go to Login Page
                    </button>
                    
                    <div style="margin-top: 0.5rem; padding: 0.5rem; background: #e3f2fd; border-radius: 6px; font-size: 12px; color: #1565c0; text-align: center;">
                        <i class="fas fa-info-circle"></i> Copy credentials above, then login as Doctor
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($doctorCredentials)): ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; background: white; border-radius: 12px;">
                    <i class="fas fa-user-md" style="font-size: 4rem; color: #ccc; margin-bottom: 1rem;"></i>
                    <h3>No Doctors Found</h3>
                    <p>Add doctors through "Manage Doctors" to see their credentials here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                // Show temporary success message
                const btn = event.target.closest('.copy-btn');
                const originalHTML = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>';
                btn.style.background = '#28a745';
                setTimeout(() => {
                    btn.innerHTML = originalHTML;
                    btn.style.background = '';
                }, 2000);
            });
        }

        function openLoginPage() {
            // Open login page in new tab
            window.open('../index.php', '_blank');
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }
    </script>
</body>
</html>
