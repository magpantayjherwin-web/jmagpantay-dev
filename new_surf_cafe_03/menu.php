<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT * FROM menu_items ORDER BY category, name");
$items = $stmt->fetchAll();
$grouped = [];
foreach ($items as $item) {
    $grouped[$item['category']][] = $item;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Bat Cave Cafe</title>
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
                    <a href="menu.php" class="nav-btn active">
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

    <section class="page-header">
        <div class="container">
            <div class="page-header-icon">
                <i data-lucide="utensils"></i>
            </div>
            <h1>Our Menu</h1>
            <p>Fuel your study sessions with quality coffee and snacks</p>
        </div>
    </section>

    <section class="content-section">
        <div class="container">
            <?php foreach ($grouped as $category => $items): ?>
            <div class="menu-category">
                <h2>
                    <i data-lucide="chef-hat" class="category-icon"></i>
                    <?= htmlspecialchars($category) ?>
                </h2>
                <div class="menu-grid">
                    <?php foreach ($items as $item): ?>
                    <div class="menu-item-card">
                        <div class="menu-item-icon">
                            <i data-lucide="circle"></i>
                        </div>
                        <div class="menu-item-content">
                            <h3><?= htmlspecialchars($item['name']) ?></h3>
                            <p class="menu-price">₱<?= number_format($item['price_php'], 2) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Malvar Bat Cave Cafe</p>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>

