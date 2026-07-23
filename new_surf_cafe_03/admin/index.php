<?php
// ═══════════════════════════════════════════════════════════════════
// BAT CAVE CAFE - ADMIN LOGIN (WITH PASSWORD TOGGLE)
// ═══════════════════════════════════════════════════════════════════

session_start();

// FIXED: Use ../ to go up one level to root folder
require_once '../config.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Login successful
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                
                // Ensure session is written before redirect
                session_write_close();
                
                // Redirect to dashboard
                header('Location: dashboard.php', true, 303);
                exit;
            } else {
                $error = 'Invalid username or password';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = 'System error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Bat Cave Cafe</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/lucide/lucide.min.js"></script>
    
    <!-- Password Toggle Styling -->
    <style>
        .password-wrapper {
            position: relative;
            width: 100%;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent);
            transition: all 0.3s;
            border-radius: 6px;
        }
        
        .password-toggle:hover {
            background: rgba(217, 160, 102, 0.1);
        }
        
        .password-toggle svg {
            width: 20px;
            height: 20px;
        }
    </style>
</head>


<?php
// TEST: Check if Lucide file exists
$lucidePath = __DIR__ . '/../assets/js/lucide/lucide.min.js';
if (file_exists($lucidePath)) {
    echo "<!-- Lucide file found at: $lucidePath -->";
} else {
    echo "<!-- ERROR: Lucide file NOT FOUND at: $lucidePath -->";
    echo "<!-- Please download lucide.min.js to assets/js/lucide/ -->";
}
?>



<body>
    <div class="login-container">
        <div class="login-card animate-in">
            <div class="logo-center">
                <div class="login-logo-icon">
                    <i data-lucide="shield-check"></i>
                </div>
            </div>
            <h2>Admin Login</h2>
            <p class="login-subtitle">Access the administrative panel</p>
            
            <?php if ($error): ?>
            <div class="alert alert-error animate-shake">
                <i data-lucide="alert-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label>
                        <i data-lucide="user"></i>
                        Username
                    </label>
                    <input type="text" name="username" required autofocus autocomplete="off" placeholder="Enter username" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>
                
                <!-- Password field with toggle -->
                <div class="form-group">
                    <label>
                        <i data-lucide="lock"></i>
                        Password
                    </label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" required autocomplete="new-password" placeholder="Enter password">
                        <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
                            <i data-lucide="eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i data-lucide="log-in" class="btn-icon"></i>
                    <span>Login</span>
                </button>
            </form>
            
            <div class="login-footer">
                <p class="note">
                    <i data-lucide="info"></i>
                    Default credentials: admin / admin123
                </p>
                <p>
                    <a href="../index.php">
                        <i data-lucide="arrow-left"></i>
                        Back to site
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Password toggle functionality
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglePassword');
        const eyeIcon = document.getElementById('eyeIcon');
        
        toggleButton.addEventListener('click', function() {
            // Toggle password visibility
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Change icon
            if (type === 'text') {
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            
            // Re-initialize Lucide icons to update the icon
            lucide.createIcons();
        });
    </script>
</body>
</html>
