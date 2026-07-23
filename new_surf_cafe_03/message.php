<?php
// ═══════════════════════════════════════════════════════════════════
// BAT CAVE CAFE - MESSAGE PAGE (COMPLETE)
// Displays success, error, warning, or info messages
// ═══════════════════════════════════════════════════════════════════

$title = isset($_GET['title']) ? htmlspecialchars($_GET['title']) : 'Message';
$message = isset($_GET['message']) ? $_GET['message'] : 'No message provided.';
$type = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : 'info';
$backUrl = isset($_GET['back']) ? htmlspecialchars($_GET['back']) : 'index.php';

// Determine icon and class based on message type
$iconName = 'info';
$class = 'info';

if ($type === 'success') {
    $iconName = 'check-circle';
    $class = 'success';
} elseif ($type === 'error') {
    $iconName = 'x-circle';
    $class = 'error';
} elseif ($type === 'warning') {
    $iconName = 'alert-triangle';
    $class = 'warning';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - Bat Cave Cafe</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
   <script src="assets/js/lucide/lucide.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">
                    <i data-lucide="coffee" class="icon-brand"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-title">Bat Cave Cafe</span>
                    <span class="logo-subtitle">Malvar, Batangas</span>
                </div>
            </div>
            <ul class="nav-menu">
                <li>
                    <a href="index.php" class="nav-btn">
                        <i data-lucide="home" class="nav-icon"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li>
                    <a href="menu.php" class="nav-btn">
                        <i data-lucide="utensils" class="nav-icon"></i>
                        <span>Menu</span>
                    </a>
                </li>
                <li>
                    <a href="booking.php" class="nav-btn">
                        <i data-lucide="calendar-check" class="nav-icon"></i>
                        <span>Book Now</span>
                    </a>
                </li>
                <li>
                    <a href="admin/" class="nav-btn nav-btn-admin">
                        <i data-lucide="shield" class="nav-icon"></i>
                        <span>Admin</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <section class="message-section">
        <div class="container">
            <div class="message-box message-<?= $class ?> animate-in">
                <div class="message-icon-large">
                    <i data-lucide="<?= $iconName ?>"></i>
                </div>
                <h1><?= $title ?></h1>
                <div class="message-content"><?= $message ?></div>
                <div class="message-actions">
                    <a href="<?= $backUrl ?>" class="btn btn-primary">
                        <i data-lucide="arrow-left" class="btn-icon"></i>
                        <span>Go Back</span>
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i data-lucide="home" class="btn-icon"></i>
                        <span>Home</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2025 Malvar Bat Cave Cafe. All rights reserved.</p>
                <p>Near Batangas State University Malvar Campus</p>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>

